<?php
/**
 * admin/stock.php
 * Tables used: `products`, `stock_logs`, `warehouses`, `inventory_batches`, `inventory_movements`, `activity_logs`
 * Enterprise Stock Management Module:
 * - Boxes Remaining, Boxes Sold, Low Stock Alerts, Out Of Stock Alerts
 * - Purchase Entry (Restock Inward) & Manual Adjustments
 * - Complete Stock History Ledger & CSV Stock Report Download
 */
require_once __DIR__ . '/auth.php';
require_admin();
$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'staff');
$msg = '';
$err = '';

function admin_stock_record_movement($conn, $product_id, $warehouse_id, $batch_id, $movement_type, $quantity, $before, $after, $note, $actor, $related_warehouse_id = null) {
    $stmt = $conn->prepare(
        "INSERT INTO `inventory_movements`
            (`product_id`,`warehouse_id`,`batch_id`,`related_warehouse_id`,`movement_type`,`quantity`,`stock_before`,`stock_after`,`reference_note`,`created_by`)
         VALUES (?,?,?,?,?,?,?,?,?,?)"
    );
    if (!$stmt) throw new RuntimeException('Could not prepare inventory movement history.');
    $stmt->bind_param('iiiisiiiss', $product_id, $warehouse_id, $batch_id, $related_warehouse_id, $movement_type, $quantity, $before, $after, $note, $actor);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Could not record inventory movement history.');
    }
    $stmt->close();
}

function admin_stock_add_batch($conn, $product_id, $warehouse_id, $quantity, $batch_code, $rack, $shelf, $expiry_date, $supplier, $actor, $movement_type, $note) {
    $warehouse_stmt = $conn->prepare("SELECT `id` FROM `warehouses` WHERE `id` = ? AND `status` = 'active' LIMIT 1");
    if (!$warehouse_stmt) throw new RuntimeException('Could not prepare warehouse lookup.');
    $warehouse_stmt->bind_param('i', $warehouse_id);
    if (!$warehouse_stmt->execute() || !$warehouse_stmt->get_result()->fetch_assoc()) {
        $warehouse_stmt->close();
        throw new RuntimeException('Select an active warehouse.');
    }
    $warehouse_stmt->close();

    $find = $conn->prepare(
        "SELECT `id`,`quantity` FROM `inventory_batches`
         WHERE `warehouse_id` = ? AND `product_id` = ? AND `batch_code` = ? LIMIT 1 FOR UPDATE"
    );
    if (!$find) throw new RuntimeException('Could not prepare inventory batch lookup.');
    $find->bind_param('iis', $warehouse_id, $product_id, $batch_code);
    if (!$find->execute()) {
        $find->close();
        throw new RuntimeException('Could not load the inventory batch.');
    }
    $batch = $find->get_result()->fetch_assoc();
    $find->close();

    if ($batch) {
        $batch_id = intval($batch['id']);
        $before = intval($batch['quantity']);
        $after = $before + $quantity;
        $update = $conn->prepare(
            "UPDATE `inventory_batches`
             SET `quantity` = ?, `rack` = COALESCE(?, `rack`), `shelf` = COALESCE(?, `shelf`),
                 `expiry_date` = COALESCE(?, `expiry_date`), `supplier_name` = COALESCE(?, `supplier_name`)
             WHERE `id` = ?"
        );
        if (!$update) throw new RuntimeException('Could not prepare inventory batch update.');
        $update->bind_param('issssi', $after, $rack, $shelf, $expiry_date, $supplier, $batch_id);
        if (!$update->execute()) {
            $update->close();
            throw new RuntimeException('Could not update the inventory batch.');
        }
        $update->close();
    } else {
        $before = 0;
        $after = $quantity;
        $insert = $conn->prepare(
            "INSERT INTO `inventory_batches`
                (`product_id`,`warehouse_id`,`batch_code`,`rack`,`shelf`,`quantity`,`expiry_date`,`supplier_name`,`created_by`)
             VALUES (?,?,?,?,?,?,?,?,?)"
        );
        if (!$insert) throw new RuntimeException('Could not prepare inventory batch creation.');
        $insert->bind_param('iisssisss', $product_id, $warehouse_id, $batch_code, $rack, $shelf, $quantity, $expiry_date, $supplier, $actor);
        if (!$insert->execute()) {
            $insert->close();
            throw new RuntimeException('Could not create the inventory batch.');
        }
        $batch_id = intval($insert->insert_id);
        $insert->close();
    }

    admin_stock_record_movement($conn, $product_id, $warehouse_id, $batch_id, $movement_type, $quantity, $before, $after, $note, $actor);
}

function admin_stock_deduct_batches($conn, $product_id, $quantity, $movement_type, $note, $actor) {
    $stmt = $conn->prepare(
        "SELECT b.`id`,b.`warehouse_id`,b.`quantity`
         FROM `inventory_batches` b
         INNER JOIN `warehouses` w ON w.`id` = b.`warehouse_id`
         WHERE b.`product_id` = ? AND b.`quantity` > 0 AND w.`status` = 'active'
         ORDER BY w.`is_default` DESC,(b.`expiry_date` IS NULL) ASC,
                  b.`expiry_date` ASC,b.`received_at` ASC,b.`id` ASC
         FOR UPDATE"
    );
    if (!$stmt) throw new RuntimeException('Could not prepare inventory batch deduction.');
    $stmt->bind_param('i', $product_id);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Could not lock inventory batches.');
    }
    $batches = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $available = 0;
    foreach ($batches as $batch) $available += intval($batch['quantity']);
    if ($available < $quantity) return false;

    $remaining = $quantity;
    foreach ($batches as $batch) {
        if ($remaining <= 0) break;
        $before = intval($batch['quantity']);
        $deducted = min($before, $remaining);
        $after = $before - $deducted;
        $batch_id = intval($batch['id']);
        $warehouse_id = intval($batch['warehouse_id']);
        $update = $conn->prepare("UPDATE `inventory_batches` SET `quantity` = ? WHERE `id` = ? AND `quantity` = ?");
        if (!$update) throw new RuntimeException('Could not prepare inventory batch deduction.');
        $update->bind_param('iii', $after, $batch_id, $before);
        if (!$update->execute() || $update->affected_rows !== 1) {
            $update->close();
            throw new RuntimeException('Inventory batch changed during stock deduction.');
        }
        $update->close();
        admin_stock_record_movement($conn, $product_id, $warehouse_id, $batch_id, $movement_type, -$deducted, $before, $after, $note, $actor);
        $remaining -= $deducted;
    }
    return $remaining === 0;
}

function admin_stock_transfer_batches($conn, $product_id, $source_id, $destination_id, $quantity, $destination_rack, $destination_shelf, $note, $actor) {
    if ($source_id === $destination_id) throw new RuntimeException('Choose two different warehouses.');
    $warehouse_stmt = $conn->prepare(
        "SELECT `id` FROM `warehouses` WHERE `id` IN (?,?) AND `status` = 'active' FOR UPDATE"
    );
    if (!$warehouse_stmt) throw new RuntimeException('Could not prepare warehouse transfer lookup.');
    $warehouse_stmt->bind_param('ii', $source_id, $destination_id);
    if (!$warehouse_stmt->execute() || $warehouse_stmt->get_result()->num_rows !== 2) {
        $warehouse_stmt->close();
        throw new RuntimeException('Both transfer warehouses must be active.');
    }
    $warehouse_stmt->close();

    $source_stmt = $conn->prepare(
        "SELECT `id`,`batch_code`,`rack`,`shelf`,`quantity`,`expiry_date`,`supplier_name`,`received_at`
         FROM `inventory_batches`
         WHERE `product_id` = ? AND `warehouse_id` = ? AND `quantity` > 0
         ORDER BY (`expiry_date` IS NULL) ASC,`expiry_date` ASC,`received_at` ASC,`id` ASC
         FOR UPDATE"
    );
    if (!$source_stmt) throw new RuntimeException('Could not prepare source batch lookup.');
    $source_stmt->bind_param('ii', $product_id, $source_id);
    if (!$source_stmt->execute()) {
        $source_stmt->close();
        throw new RuntimeException('Could not lock source warehouse batches.');
    }
    $source_batches = $source_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $source_stmt->close();
    $available = 0;
    foreach ($source_batches as $batch) $available += intval($batch['quantity']);
    if ($available < $quantity) return false;

    $remaining = $quantity;
    foreach ($source_batches as $source_batch) {
        if ($remaining <= 0) break;
        $source_batch_id = intval($source_batch['id']);
        $source_before = intval($source_batch['quantity']);
        $moved = min($source_before, $remaining);
        $source_after = $source_before - $moved;
        $source_update = $conn->prepare("UPDATE `inventory_batches` SET `quantity` = ? WHERE `id` = ? AND `quantity` = ?");
        if (!$source_update) throw new RuntimeException('Could not prepare source batch transfer.');
        $source_update->bind_param('iii', $source_after, $source_batch_id, $source_before);
        if (!$source_update->execute() || $source_update->affected_rows !== 1) {
            $source_update->close();
            throw new RuntimeException('Source batch changed during warehouse transfer.');
        }
        $source_update->close();

        $batch_code = (string)$source_batch['batch_code'];
        $destination_stmt = $conn->prepare(
            "SELECT `id`,`quantity` FROM `inventory_batches`
             WHERE `warehouse_id` = ? AND `product_id` = ? AND `batch_code` = ? LIMIT 1 FOR UPDATE"
        );
        if (!$destination_stmt) throw new RuntimeException('Could not prepare destination batch lookup.');
        $destination_stmt->bind_param('iis', $destination_id, $product_id, $batch_code);
        if (!$destination_stmt->execute()) {
            $destination_stmt->close();
            throw new RuntimeException('Could not lock destination batch.');
        }
        $destination_batch = $destination_stmt->get_result()->fetch_assoc();
        $destination_stmt->close();
        $destination_before = intval($destination_batch['quantity'] ?? 0);
        $destination_after = $destination_before + $moved;

        if ($destination_batch) {
            $destination_batch_id = intval($destination_batch['id']);
            $destination_update = $conn->prepare(
                "UPDATE `inventory_batches` SET `quantity` = ?, `rack` = COALESCE(?,`rack`),
                    `shelf` = COALESCE(?,`shelf`) WHERE `id` = ?"
            );
            if (!$destination_update) throw new RuntimeException('Could not prepare destination batch update.');
            $destination_update->bind_param('issi', $destination_after, $destination_rack, $destination_shelf, $destination_batch_id);
            if (!$destination_update->execute()) {
                $destination_update->close();
                throw new RuntimeException('Could not update destination batch.');
            }
            $destination_update->close();
        } else {
            $rack = $destination_rack !== null ? $destination_rack : $source_batch['rack'];
            $shelf = $destination_shelf !== null ? $destination_shelf : $source_batch['shelf'];
            $expiry = $source_batch['expiry_date'];
            $supplier = $source_batch['supplier_name'];
            $received_at = $source_batch['received_at'];
            $created_by = $actor;
            $destination_insert = $conn->prepare(
                "INSERT INTO `inventory_batches`
                    (`product_id`,`warehouse_id`,`batch_code`,`rack`,`shelf`,`quantity`,`expiry_date`,`supplier_name`,`received_at`,`created_by`)
                 VALUES (?,?,?,?,?,?,?,?,?,?)"
            );
            if (!$destination_insert) throw new RuntimeException('Could not prepare destination batch creation.');
            $destination_insert->bind_param('iisssissss', $product_id, $destination_id, $batch_code, $rack, $shelf, $moved, $expiry, $supplier, $received_at, $created_by);
            if (!$destination_insert->execute()) {
                $destination_insert->close();
                throw new RuntimeException('Could not create destination inventory batch.');
            }
            $destination_batch_id = intval($destination_insert->insert_id);
            $destination_insert->close();
        }

        $transfer_note = $note . ' (' . $source_id . ' -> ' . $destination_id . ')';
        admin_stock_record_movement($conn, $product_id, $source_id, $source_batch_id, 'transfer_out', -$moved, $source_before, $source_after, $transfer_note, $actor, $destination_id);
        admin_stock_record_movement($conn, $product_id, $destination_id, $destination_batch_id, 'transfer_in', $moved, $destination_before, $destination_after, $transfer_note, $actor, $source_id);
        $remaining -= $moved;
    }
    return $remaining === 0;
}

// Export CSV Stock Report
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $conn) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="raj_krupa_stock_report_' . date('Ymd_His') . '.csv"');
    header('Cache-Control: no-store, private');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['ID', 'Product Name', 'Category', 'Pack Weight', 'Price (INR)', 'Boxes Remaining', 'Boxes Sold', 'Status']);
    $res = mysqli_query($conn, "SELECT * FROM `products` WHERE `is_deleted` = 0 ORDER BY `id` ASC");
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $st_label = intval($r['stock']) <= 0 ? 'OUT OF STOCK' : (intval($r['stock']) <= 25 ? 'LOW STOCK' : 'IN STOCK');
            fputcsv($out, [$r['id'], $r['name_en'], $r['category'], $r['weight'], $r['price'], $r['stock'], $r['sold_count'], $st_label]);
        }
    }
    fclose($out);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid CSRF security token.';
    } else {
        $act = $_POST['action'] ?? '';
        $pid = intval($_POST['product_id'] ?? 0);
        $actor = $_SESSION['admin_user'] ?? 'staff';
        if ($act === 'add_warehouse') {
            if (!is_admin()) {
                $err = 'Only Admin, Super Admin, or Farm Owner can create a warehouse.';
            } else {
                $name = trim((string)($_POST['warehouse_name'] ?? ''));
                $code = strtoupper(trim((string)($_POST['warehouse_code'] ?? '')));
                $location = trim((string)($_POST['warehouse_location'] ?? ''));
                if ($name === '' || strlen($name) > 120 || !preg_match('/^[A-Z0-9_-]{2,30}$/', $code) || strlen($location) > 255) {
                    $err = 'Enter a warehouse name, a 2-30 character code, and a valid optional location.';
                } else {
                    $insert = $conn->prepare("INSERT INTO `warehouses` (`name`,`code`,`location`,`created_by`) VALUES (?,?,?,?)");
                    if (!$insert) {
                        $err = 'Could not prepare warehouse creation.';
                    } else {
                        $insert->bind_param('ssss', $name, $code, $location, $actor);
                        if ($insert->execute()) {
                            log_activity('Warehouse Created', "Created warehouse {$name} ({$code})");
                            $msg = "Warehouse '{$name}' created.";
                        } else {
                            $err = 'Warehouse could not be created. Check that its name and code are unique.';
                        }
                        $insert->close();
                    }
                }
            }
        } elseif ($act === 'transfer_stock' && !is_admin()) {
            $err = 'Only Admin, Super Admin, or Farm Owner can transfer warehouse stock.';
        } elseif ($pid <= 0 || !in_array($act, ['purchase_entry', 'stock_out', 'adjust_stock', 'transfer_stock'], true)) {
            $err = 'Invalid inventory update request.';
        } elseif (!$conn->begin_transaction()) {
            $err = 'Could not begin the inventory update. Please retry.';
        } else {
            try {
                $product_stmt = $conn->prepare("SELECT `name_en`,`stock` FROM `products` WHERE `id` = ? AND `is_deleted` = 0 LIMIT 1 FOR UPDATE");
                if (!$product_stmt) throw new RuntimeException('Could not prepare product inventory lookup.');
                $product_stmt->bind_param('i', $pid);
                if (!$product_stmt->execute()) throw new RuntimeException('Could not lock product inventory.');
                $product = $product_stmt->get_result()->fetch_assoc();
                $product_stmt->close();
                if (!$product) throw new RuntimeException('Product not found.');

                $before = intval($product['stock']);
                $note = trim((string)($_POST['reference_note'] ?? ''));
                if ($note === '') $note = 'Inventory update by ' . $actor;
                $delta = 0;

                if ($act === 'transfer_stock') {
                    $source_id = intval($_POST['source_warehouse_id'] ?? 0);
                    $destination_id = intval($_POST['destination_warehouse_id'] ?? 0);
                    $quantity = intval($_POST['quantity'] ?? 0);
                    $destination_rack = trim((string)($_POST['destination_rack'] ?? ''));
                    $destination_shelf = trim((string)($_POST['destination_shelf'] ?? ''));
                    if ($quantity < 1 || $quantity > 100000 || strlen($destination_rack) > 50 || strlen($destination_shelf) > 50) {
                        throw new RuntimeException('Enter a valid transfer quantity and destination rack/shelf.');
                    }
                    if (!admin_stock_transfer_batches(
                        $conn,
                        $pid,
                        $source_id,
                        $destination_id,
                        $quantity,
                        $destination_rack ?: null,
                        $destination_shelf ?: null,
                        $note,
                        $actor
                    )) {
                        throw new RuntimeException('Not enough available stock in the source warehouse.');
                    }
                    $after = $before;
                } elseif ($act === 'purchase_entry') {
                    $quantity = intval($_POST['quantity'] ?? 0);
                    $unit_cost = floatval($_POST['unit_cost'] ?? 0);
                    $supplier = trim((string)($_POST['supplier_name'] ?? ''));
                    $warehouse_id = intval($_POST['warehouse_id'] ?? 0);
                    $batch_code = trim((string)($_POST['batch_code'] ?? ''));
                    $rack = trim((string)($_POST['rack'] ?? ''));
                    $shelf = trim((string)($_POST['shelf'] ?? ''));
                    $expiry_input = trim((string)($_POST['expiry_date'] ?? ''));
                    $expiry_date = null;
                    if ($expiry_input !== '') {
                        $date = DateTime::createFromFormat('!Y-m-d', $expiry_input);
                        if (!$date || $date->format('Y-m-d') !== $expiry_input) throw new RuntimeException('Enter a valid batch expiry date.');
                        $expiry_date = $expiry_input;
                    }
                    if ($quantity < 1 || $quantity > 100000 || $unit_cost < 0 || !is_finite($unit_cost)) {
                        throw new RuntimeException('Enter a valid positive quantity and non-negative unit cost.');
                    }
                    if ($batch_code === '') $batch_code = 'IN-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
                    if (strlen($batch_code) > 80 || strlen($rack) > 50 || strlen($shelf) > 50 || strlen($supplier) > 150) {
                        throw new RuntimeException('Batch, rack, shelf, or supplier information is too long.');
                    }
                    admin_stock_add_batch($conn, $pid, $warehouse_id, $quantity, $batch_code, $rack ?: null, $shelf ?: null, $expiry_date, $supplier ?: null, $actor, 'stock_in', $note);
                    $delta = $quantity;
                    $after = $before + $delta;
                    $log = $conn->prepare(
                        "INSERT INTO `stock_logs`
                            (`product_id`,`change_type`,`quantity_change`,`stock_before`,`stock_after`,`unit_cost`,`supplier_name`,`reference_note`,`created_by`)
                         VALUES (?,'purchase',?,?,?,?,?,?,?)"
                    );
                    if (!$log) throw new RuntimeException('Could not prepare stock-in ledger entry.');
                    $log->bind_param('iiiidsss', $pid, $delta, $before, $after, $unit_cost, $supplier, $note, $actor);
                    if (!$log->execute()) throw new RuntimeException('Could not record stock-in ledger entry.');
                    $log->close();
                } elseif ($act === 'stock_out') {
                    $quantity = intval($_POST['quantity'] ?? 0);
                    if ($quantity < 1 || $quantity > 100000) throw new RuntimeException('Enter a valid stock-out quantity.');
                    if (!admin_stock_deduct_batches($conn, $pid, $quantity, 'stock_out', $note, $actor)) {
                        throw new RuntimeException('Not enough available stock across active warehouses.');
                    }
                    $delta = -$quantity;
                    $after = $before + $delta;
                    $log = $conn->prepare(
                        "INSERT INTO `stock_logs`
                            (`product_id`,`change_type`,`quantity_change`,`stock_before`,`stock_after`,`reference_note`,`created_by`)
                         VALUES (?,'sale',?,?,?,?,?)"
                    );
                    if (!$log) throw new RuntimeException('Could not prepare stock-out ledger entry.');
                    $log->bind_param('iiiiss', $pid, $delta, $before, $after, $note, $actor);
                    if (!$log->execute()) throw new RuntimeException('Could not record stock-out ledger entry.');
                    $log->close();
                } else {
                    $new_stock = intval($_POST['new_stock'] ?? -1);
                    if ($new_stock < 0 || $new_stock > 100000000) throw new RuntimeException('Enter a valid non-negative stock count.');
                    $delta = $new_stock - $before;
                    if ($delta > 0) {
                        $warehouse_stmt = $conn->prepare("SELECT `id` FROM `warehouses` WHERE `status` = 'active' ORDER BY `is_default` DESC,`id` ASC LIMIT 1");
                        if (!$warehouse_stmt || !$warehouse_stmt->execute()) {
                            if ($warehouse_stmt) $warehouse_stmt->close();
                            throw new RuntimeException('Could not find an active warehouse for stock adjustment.');
                        }
                        $warehouse = $warehouse_stmt->get_result()->fetch_assoc();
                        $warehouse_stmt->close();
                        if (!$warehouse) throw new RuntimeException('No active warehouse is available.');
                        $batch_code = 'ADJ-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
                        admin_stock_add_batch($conn, $pid, intval($warehouse['id']), $delta, $batch_code, null, null, null, null, $actor, 'adjustment_in', $note);
                    } elseif ($delta < 0 && !admin_stock_deduct_batches($conn, $pid, abs($delta), 'adjustment_out', $note, $actor)) {
                        throw new RuntimeException('Adjustment exceeds available batch stock.');
                    }
                    $after = $new_stock;
                    $log = $conn->prepare(
                        "INSERT INTO `stock_logs`
                            (`product_id`,`change_type`,`quantity_change`,`stock_before`,`stock_after`,`reference_note`,`created_by`)
                         VALUES (?,'adjustment',?,?,?,?,?)"
                    );
                    if (!$log) throw new RuntimeException('Could not prepare stock adjustment ledger entry.');
                    $log->bind_param('iiiiss', $pid, $delta, $before, $after, $note, $actor);
                    if (!$log->execute()) throw new RuntimeException('Could not record stock adjustment.');
                    $log->close();
                }

                if ($act !== 'transfer_stock') {
                    $after = $before + $delta;
                    $product_update = $conn->prepare("UPDATE `products` SET `stock` = ?, `is_available` = CASE WHEN ? > 0 THEN 1 ELSE `is_available` END WHERE `id` = ?");
                    if (!$product_update) throw new RuntimeException('Could not prepare product stock update.');
                    $product_update->bind_param('iii', $after, $after, $pid);
                    if (!$product_update->execute()) throw new RuntimeException('Could not update product stock.');
                    $product_update->close();
                }

                if (!$conn->commit()) throw new RuntimeException('Could not commit inventory changes.');
                if ($act === 'transfer_stock') {
                    log_activity('Warehouse Stock Transfer', "Transferred {$quantity} boxes of {$product['name_en']} from warehouse #{$source_id} to #{$destination_id}");
                    $msg = "{$quantity} boxes of {$product['name_en']} transferred to the destination warehouse.";
                } else {
                    log_activity('Inventory Updated', "Product {$product['name_en']} stock changed from {$before} to {$after} by {$actor}");
                    $msg = "Inventory updated for {$product['name_en']}: {$before} to {$after} boxes.";
                }
            } catch (Throwable $ex) {
                $conn->rollback();
                error_log('Admin inventory update failed for product #' . $pid . ': ' . $ex->getMessage());
                $err = $ex->getMessage();
            }
        }
    }
}

$products = [];
$history = [];
$batches = [];
$movements = [];
$warehouses = [];
$all_warehouses = [];
$totals = ['remaining' => 0, 'sold' => 0, 'low' => 0, 'out' => 0];

if ($conn) {
    $wres = mysqli_query($conn, "SELECT `id`,`name`,`code`,`location`,`is_default`,`status` FROM `warehouses` ORDER BY `is_default` DESC,`name` ASC");
    if ($wres) {
        while ($wr = mysqli_fetch_assoc($wres)) {
            $all_warehouses[] = $wr;
            if ($wr['status'] === 'active') $warehouses[] = $wr;
        }
    }

    $pres = mysqli_query($conn, "SELECT * FROM `products` WHERE `is_deleted` = 0 ORDER BY `stock` ASC, `id` ASC");
    if ($pres) {
        while ($r = mysqli_fetch_assoc($pres)) {
            $products[] = $r;
            $stk = intval($r['stock']);
            $totals['remaining'] += $stk;
            $totals['sold'] += intval($r['sold_count']);
            if ($stk <= 0 || intval($r['is_available']) === 0) $totals['out']++;
            elseif ($stk <= 25) $totals['low']++;
        }
    }

    $hres = mysqli_query($conn, "SELECT s.*, p.name_en FROM `stock_logs` s LEFT JOIN `products` p ON p.id = s.product_id ORDER BY s.id DESC LIMIT 60");
    if ($hres) while ($hr = mysqli_fetch_assoc($hres)) $history[] = $hr;

    $bres = mysqli_query(
        $conn,
        "SELECT b.*,p.name_en,w.name AS warehouse_name
         FROM `inventory_batches` b
         INNER JOIN `products` p ON p.id = b.product_id
         INNER JOIN `warehouses` w ON w.id = b.warehouse_id
         WHERE b.quantity > 0
         ORDER BY (b.expiry_date IS NULL) ASC,b.expiry_date ASC,b.received_at ASC,b.id ASC
         LIMIT 200"
    );
    if ($bres) while ($br = mysqli_fetch_assoc($bres)) $batches[] = $br;

    $mres = mysqli_query(
        $conn,
        "SELECT m.*,p.name_en,w.name AS warehouse_name,rw.name AS related_warehouse_name
         FROM `inventory_movements` m
         INNER JOIN `products` p ON p.id = m.product_id
         INNER JOIN `warehouses` w ON w.id = m.warehouse_id
         LEFT JOIN `warehouses` rw ON rw.id = m.related_warehouse_id
         ORDER BY m.id DESC
         LIMIT 100"
    );
    if ($mres) while ($mr = mysqli_fetch_assoc($mres)) $movements[] = $mr;
}

render_admin_header('Stock & Inventory Control', 'stock');
?>

<div class="space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-card rounded-2xl p-5"><div class="text-xs text-stone-400">Boxes Remaining</div><div class="text-3xl font-black text-emerald-400 mt-1"><?= $totals['remaining']; ?></div></div>
        <div class="glass-card rounded-2xl p-5"><div class="text-xs text-stone-400">Total Boxes Sold</div><div class="text-3xl font-black text-gold-400 mt-1"><?= $totals['sold']; ?></div></div>
        <div class="glass-card rounded-2xl p-5 border border-amber-500/30"><div class="text-xs text-stone-400">Low Stock Alerts (&le; 25)</div><div class="text-3xl font-black text-amber-400 mt-1"><?= $totals['low']; ?></div></div>
        <div class="glass-card rounded-2xl p-5 border border-red-500/30"><div class="text-xs text-stone-400">Out of Stock Alerts</div><div class="text-3xl font-black text-red-400 mt-1"><?= $totals['out']; ?></div></div>
    </div>

    <!-- Purchase Entry (Stock In), Stock Out & Manual Adjustment -->
    <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-4 gap-6">
        <div class="glass-card rounded-3xl p-6 space-y-4">
            <h2 class="text-base font-black text-white flex items-center gap-2"><i class="fa-solid fa-truck-ramp-box text-emerald-400"></i> Stock In (Purchase / Harvest)</h2>
            <form method="POST" action="stock.php<?= e($as_param); ?>" class="space-y-3 text-xs">
                <?= csrf_field(); ?>
                <input type="hidden" name="action" value="purchase_entry">
                <select name="product_id" required class="rkm-input w-full px-3.5 py-2.5">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= intval($p['id']); ?>"><?= e($p['name_en'] . ' (Current: ' . intval($p['stock']) . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="grid grid-cols-2 gap-3">
                    <input type="number" name="quantity" min="1" required placeholder="Boxes In *" class="rkm-input px-3.5 py-2.5">
                    <input type="number" step="0.01" name="unit_cost" placeholder="Cost/Box (₹)" class="rkm-input px-3.5 py-2.5">
                    <select name="warehouse_id" required class="rkm-input px-3.5 py-2.5">
                        <?php foreach ($warehouses as $warehouse): ?>
                            <option value="<?= intval($warehouse['id']); ?>"><?= e($warehouse['name'] . ($warehouse['is_default'] ? ' (Default)' : '')); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <input type="text" name="batch_code" maxlength="80" placeholder="Batch Code (auto-generated if blank)" class="rkm-input w-full px-3.5 py-2.5">
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="rack" maxlength="50" placeholder="Rack" class="rkm-input px-3.5 py-2.5">
                    <input type="text" name="shelf" maxlength="50" placeholder="Shelf" class="rkm-input px-3.5 py-2.5">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="date" name="expiry_date" aria-label="Batch expiry date" class="rkm-input px-3.5 py-2.5">
                    <input type="text" name="supplier_name" maxlength="150" placeholder="Supplier / Harvest source" class="rkm-input px-3.5 py-2.5">
                </div>
                <input type="text" name="reference_note" placeholder="Challan / Batch Harvest Note" class="rkm-input w-full px-3.5 py-2.5">
                <button type="submit" class="gold-btn w-full py-3 text-xs">Record Stock In</button>
            </form>
        </div>

        <div class="glass-card rounded-3xl p-6 space-y-4">
            <h2 class="text-base font-black text-white flex items-center gap-2"><i class="fa-solid fa-dolly text-amber-400"></i> Stock Out (Dispatch / Wastage)</h2>
            <form method="POST" action="stock.php<?= e($as_param); ?>" class="space-y-3 text-xs">
                <?= csrf_field(); ?>
                <input type="hidden" name="action" value="stock_out">
                <select name="product_id" required class="rkm-input w-full px-3.5 py-2.5">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= intval($p['id']); ?>"><?= e($p['name_en'] . ' (Current: ' . intval($p['stock']) . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="quantity" min="1" required placeholder="Boxes Out *" class="rkm-input w-full px-3.5 py-2.5">
                <input type="text" name="reference_note" required placeholder="Batch Out Reason (Offline Sale / Spoilage) *" class="rkm-input w-full px-3.5 py-2.5">
                <button type="submit" class="w-full py-3 rounded-xl bg-amber-600/20 border border-amber-500/40 text-amber-300 font-bold hover:bg-amber-600 hover:text-onyx-950 transition text-xs">Deduct Stock Out</button>
            </form>
        </div>

        <div class="glass-card rounded-3xl p-6 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-black text-white flex items-center gap-2"><i class="fa-solid fa-sliders text-gold-400"></i> Stock Correction</h2>
                <a href="stock.php<?= e($as_param . '&export=csv'); ?>" class="px-2.5 py-1.5 rounded-xl bg-emerald-600/20 border border-emerald-500/40 text-emerald-300 text-[11px] font-bold shrink-0">
                    <i class="fa-solid fa-file-csv mr-1"></i>CSV
                </a>
            </div>
            <form method="POST" action="stock.php<?= e($as_param); ?>" class="space-y-3 text-xs">
                <?= csrf_field(); ?>
                <input type="hidden" name="action" value="adjust_stock">
                <select name="product_id" required class="rkm-input w-full px-3.5 py-2.5">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= intval($p['id']); ?>"><?= e($p['name_en'] . ' (Current: ' . intval($p['stock']) . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="new_stock" min="0" required placeholder="New Exact Stock Count *" class="rkm-input w-full px-3.5 py-2.5">
                <input type="text" name="reference_note" required placeholder="Reason (e.g., Damaged crates, Physical count) *" class="rkm-input w-full px-3.5 py-2.5">
                <button type="submit" class="w-full py-3 rounded-xl bg-onyx-850 border border-gold-500/40 text-gold-300 font-bold hover:bg-gold-500 hover:text-onyx-950 transition text-xs">Save Adjustment</button>
            </form>
        </div>

        <div class="glass-card rounded-3xl p-6 space-y-4">
            <h2 class="text-base font-black text-white flex items-center gap-2"><i class="fa-solid fa-right-left text-sky-400"></i> Warehouse Transfer</h2>
            <form method="POST" action="stock.php<?= e($as_param); ?>" class="space-y-3 text-xs">
                <?= csrf_field(); ?>
                <input type="hidden" name="action" value="transfer_stock">
                <select name="product_id" required class="rkm-input w-full px-3.5 py-2.5">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= intval($p['id']); ?>"><?= e($p['name_en']); ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="grid grid-cols-2 gap-3">
                    <select name="source_warehouse_id" required class="rkm-input px-3.5 py-2.5">
                        <?php foreach ($warehouses as $warehouse): ?>
                            <option value="<?= intval($warehouse['id']); ?>"><?= e('From: ' . $warehouse['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="destination_warehouse_id" required class="rkm-input px-3.5 py-2.5">
                        <?php foreach ($warehouses as $warehouse): ?>
                            <option value="<?= intval($warehouse['id']); ?>"><?= e('To: ' . $warehouse['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <input type="number" name="quantity" min="1" max="100000" required placeholder="Boxes to transfer *" class="rkm-input w-full px-3.5 py-2.5">
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="destination_rack" maxlength="50" placeholder="Destination rack" class="rkm-input px-3.5 py-2.5">
                    <input type="text" name="destination_shelf" maxlength="50" placeholder="Destination shelf" class="rkm-input px-3.5 py-2.5">
                </div>
                <input type="text" name="reference_note" required placeholder="Transfer reference / reason *" class="rkm-input w-full px-3.5 py-2.5">
                <button type="submit" class="w-full py-3 rounded-xl bg-sky-600/20 border border-sky-500/40 text-sky-300 font-bold hover:bg-sky-600 hover:text-white transition text-xs">Transfer Batches</button>
            </form>
        </div>
    </div>

    <?php if (is_admin()): ?>
    <div class="glass-card rounded-3xl p-6 space-y-4">
        <h2 class="text-base font-black text-white"><i class="fa-solid fa-warehouse text-gold-400 mr-2"></i> Add Warehouse</h2>
        <form method="POST" action="stock.php<?= e($as_param); ?>" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="add_warehouse">
            <input type="text" name="warehouse_name" maxlength="120" required placeholder="Warehouse name *" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="warehouse_code" maxlength="30" required placeholder="Unique code (e.g. TALALA-2) *" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="warehouse_location" maxlength="255" placeholder="Location" class="rkm-input px-3.5 py-2.5">
            <button type="submit" class="gold-btn py-2.5">Create Warehouse</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <h3 class="text-sm font-black text-white mb-3">Warehouse List</h3>
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-stone-800 text-stone-400 uppercase">
                    <th class="py-2 pr-4">Name / Code</th>
                    <th class="py-2 pr-4">Location</th>
                    <th class="py-2 pr-4">Status</th>
                    <th class="py-2 text-right">Default</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800/70">
                <?php foreach ($all_warehouses as $warehouse): ?>
                <tr>
                    <td class="py-3 pr-4 font-bold text-white"><?= e($warehouse['name']); ?><div class="text-[10px] text-stone-500 font-mono"><?= e($warehouse['code']); ?></div></td>
                    <td class="py-3 pr-4 text-stone-400"><?= e($warehouse['location'] ?: '—'); ?></td>
                    <td class="py-3 pr-4 <?= $warehouse['status'] === 'active' ? 'text-emerald-300' : 'text-stone-500'; ?>"><?= e(ucfirst($warehouse['status'])); ?></td>
                    <td class="py-3 text-right"><?= $warehouse['is_default'] ? '<span class="text-gold-300 font-bold">Yes</span>' : '<span class="text-stone-500">No</span>'; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Live Inventory Status Table -->
    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <h3 class="text-sm font-black text-white mb-3">Live Product Inventory Report</h3>
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-stone-800 text-stone-400 uppercase">
                    <th class="py-2 pr-4">Product</th>
                    <th class="py-2 pr-4">Pack</th>
                    <th class="py-2 pr-4">Boxes Remaining</th>
                    <th class="py-2 pr-4">Boxes Sold</th>
                    <th class="py-2 text-right">Alert Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800/70">
                <?php foreach ($products as $p):
                    $stk = intval($p['stock']);
                    $badge = $stk <= 0 ? 'bg-red-500/20 text-red-300' : ($stk <= 25 ? 'bg-amber-500/20 text-amber-300' : 'bg-emerald-500/20 text-emerald-300');
                    $lbl = $stk <= 0 ? 'OUT OF STOCK' : ($stk <= 25 ? 'LOW STOCK ALERT' : 'HEALTHY');
                ?>
                <tr>
                    <td class="py-3 pr-4 font-bold text-white"><?= e($p['name_en']); ?></td>
                    <td class="py-3 pr-4 text-stone-400"><?= e($p['weight']); ?></td>
                    <td class="py-3 pr-4 font-black text-white"><?= $stk; ?></td>
                    <td class="py-3 pr-4 font-bold text-gold-400"><?= intval($p['sold_count']); ?></td>
                    <td class="py-3 text-right"><span class="px-2.5 py-0.5 rounded-full text-[10px] font-black <?= $badge; ?>"><?= $lbl; ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <h3 class="text-sm font-black text-white mb-3">Warehouse Batch Inventory &amp; Expiry</h3>
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-stone-800 text-stone-400 uppercase">
                    <th class="py-2 pr-4">Product / Batch</th>
                    <th class="py-2 pr-4">Warehouse</th>
                    <th class="py-2 pr-4">Rack / Shelf</th>
                    <th class="py-2 pr-4">Quantity</th>
                    <th class="py-2 pr-4">Expiry</th>
                    <th class="py-2">Supplier</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800/70">
                <?php if (empty($batches)): ?>
                    <tr><td colspan="6" class="py-6 text-center text-stone-500">No active inventory batches found.</td></tr>
                <?php else: foreach ($batches as $batch):
                    $expired = !empty($batch['expiry_date']) && $batch['expiry_date'] < date('Y-m-d');
                ?>
                <tr>
                    <td class="py-3 pr-4 font-bold text-white"><?= e($batch['name_en']); ?><div class="text-[10px] text-stone-500 font-mono"><?= e($batch['batch_code']); ?></div></td>
                    <td class="py-3 pr-4 text-stone-300"><?= e($batch['warehouse_name']); ?></td>
                    <td class="py-3 pr-4 text-stone-400"><?= e(trim(($batch['rack'] ?? '') . ' / ' . ($batch['shelf'] ?? ''), ' /')); ?></td>
                    <td class="py-3 pr-4 font-black text-white"><?= intval($batch['quantity']); ?></td>
                    <td class="py-3 pr-4 <?= $expired ? 'text-red-300 font-bold' : 'text-stone-400'; ?>"><?= e($batch['expiry_date'] ?: 'Not set'); ?><?= $expired ? ' · EXPIRED' : ''; ?></td>
                    <td class="py-3 text-stone-400"><?= e($batch['supplier_name'] ?: '—'); ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <h3 class="text-sm font-black text-white mb-3">Batch Movement Ledger</h3>
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-stone-800 text-stone-400 uppercase">
                    <th class="py-2 pr-4">Date</th>
                    <th class="py-2 pr-4">Product / Batch</th>
                    <th class="py-2 pr-4">Movement</th>
                    <th class="py-2 pr-4">Warehouse</th>
                    <th class="py-2 pr-4">Qty / Batch Balance</th>
                    <th class="py-2 pr-4">Reference</th>
                    <th class="py-2 text-right">Actor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800/70">
                <?php if (empty($movements)): ?>
                    <tr><td colspan="7" class="py-6 text-center text-stone-500">No batch movements recorded.</td></tr>
                <?php else: foreach ($movements as $movement): ?>
                <tr>
                    <td class="py-2.5 pr-4 text-stone-400"><?= e($movement['created_at']); ?></td>
                    <td class="py-2.5 pr-4 font-bold text-white"><?= e($movement['name_en']); ?><div class="text-[10px] text-stone-500 font-mono">Batch #<?= intval($movement['batch_id'] ?? 0); ?></div></td>
                    <td class="py-2.5 pr-4 uppercase font-bold text-gold-300"><?= e($movement['movement_type']); ?></td>
                    <td class="py-2.5 pr-4 text-stone-300">
                        <?= e($movement['warehouse_name']); ?>
                        <?php if (!empty($movement['related_warehouse_name'])): ?><div class="text-[10px] text-stone-500">Related: <?= e($movement['related_warehouse_name']); ?></div><?php endif; ?>
                    </td>
                    <td class="py-2.5 pr-4 font-mono"><?= (intval($movement['quantity']) > 0 ? '+' : '') . intval($movement['quantity']); ?> / <?= intval($movement['stock_before']); ?> &rarr; <?= intval($movement['stock_after']); ?></td>
                    <td class="py-2.5 pr-4 text-stone-300"><?= e($movement['reference_note'] ?: '—'); ?></td>
                    <td class="py-2.5 text-right text-stone-400"><?= e($movement['created_by']); ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Stock History (`stock_logs`) -->
    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <h3 class="text-sm font-black text-white mb-3">Stock Movement History</h3>
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-stone-800 text-stone-400 uppercase">
                    <th class="py-2 pr-4">Date</th>
                    <th class="py-2 pr-4">Product</th>
                    <th class="py-2 pr-4">Type</th>
                    <th class="py-2 pr-4">Qty Change</th>
                    <th class="py-2 pr-4">Before &rarr; After</th>
                    <th class="py-2 pr-4">Notes / Supplier</th>
                    <th class="py-2 text-right">Actor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800/70">
                <?php if (empty($history)): ?>
                    <tr><td colspan="7" class="py-6 text-center text-stone-500">No stock movement entries recorded yet.</td></tr>
                <?php else: foreach ($history as $h): ?>
                <tr>
                    <td class="py-2.5 pr-4 text-stone-400"><?= e($h['created_at']); ?></td>
                    <td class="py-2.5 pr-4 font-bold text-white"><?= e($h['name_en'] ?? ('Product #' . $h['product_id'])); ?></td>
                    <td class="py-2.5 pr-4 uppercase font-bold text-gold-300"><?= e($h['change_type']); ?></td>
                    <td class="py-2.5 pr-4 font-black <?= intval($h['quantity_change']) >= 0 ? 'text-emerald-400' : 'text-red-400'; ?>"><?= (intval($h['quantity_change']) >= 0 ? '+' : '') . intval($h['quantity_change']); ?></td>
                    <td class="py-2.5 pr-4 font-mono"><?= intval($h['stock_before']); ?> &rarr; <?= intval($h['stock_after']); ?></td>
                    <td class="py-2.5 pr-4 text-stone-300"><?= e(trim(($h['supplier_name'] ? $h['supplier_name'] . ' — ' : '') . $h['reference_note'])); ?></td>
                    <td class="py-2.5 text-right text-stone-400"><?= e($h['created_by']); ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_admin_footer(); ?>
