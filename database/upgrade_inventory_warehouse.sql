SET NAMES utf8mb4;

ALTER TABLE `products`
    ADD COLUMN IF NOT EXISTS `sub_category` varchar(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `brand` varchar(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `variant_group` varchar(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `sku` varchar(40) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `barcode` varchar(80) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `is_best_seller` tinyint(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `is_trending` tinyint(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `nutrition` text DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `storage_instructions` text DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `shelf_life` varchar(120) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `origin` varchar(150) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `farmer_information` text DEFAULT NULL;

UPDATE `products`
SET `sku` = CONCAT('RKM-', LPAD(`id`, 6, '0')),
    `barcode` = CONCAT('RKM-', LPAD(`id`, 6, '0'))
WHERE `sku` IS NULL OR `sku` = '' OR `barcode` IS NULL OR `barcode` = '';

CREATE UNIQUE INDEX IF NOT EXISTS `uniq_products_sku` ON `products` (`sku`);
CREATE UNIQUE INDEX IF NOT EXISTS `uniq_products_barcode` ON `products` (`barcode`);

ALTER TABLE `orders`
    ADD COLUMN IF NOT EXISTS `inventory_confirmed_at` datetime DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `inventory_released_at` datetime DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `inventory_refunded_at` datetime DEFAULT NULL;

CREATE TABLE IF NOT EXISTS `warehouses` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(120) NOT NULL,
    `code` varchar(30) NOT NULL,
    `location` varchar(255) DEFAULT NULL,
    `is_default` tinyint(1) NOT NULL DEFAULT 0,
    `status` enum('active','inactive') NOT NULL DEFAULT 'active',
    `created_by` varchar(60) NOT NULL DEFAULT 'System',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_warehouse_name` (`name`),
    UNIQUE KEY `uniq_warehouse_code` (`code`),
    KEY `idx_warehouse_status_default` (`status`,`is_default`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `warehouses` (`name`,`code`,`location`,`is_default`,`status`)
VALUES ('Main Farm Warehouse','MAIN','Jashapur (Gir), Talala, Gujarat',1,'active')
ON DUPLICATE KEY UPDATE `is_default` = 1, `status` = 'active';

CREATE TABLE IF NOT EXISTS `inventory_batches` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `product_id` int(11) NOT NULL,
    `warehouse_id` int(11) NOT NULL,
    `batch_code` varchar(80) NOT NULL,
    `rack` varchar(50) DEFAULT NULL,
    `shelf` varchar(50) DEFAULT NULL,
    `quantity` int(11) NOT NULL DEFAULT 0,
    `expiry_date` date DEFAULT NULL,
    `supplier_name` varchar(150) DEFAULT NULL,
    `received_at` datetime NOT NULL DEFAULT current_timestamp(),
    `created_by` varchar(60) NOT NULL DEFAULT 'System',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_inventory_batch` (`warehouse_id`,`product_id`,`batch_code`),
    KEY `idx_inventory_product_qty` (`product_id`,`quantity`),
    KEY `idx_inventory_warehouse_qty` (`warehouse_id`,`quantity`),
    KEY `idx_inventory_expiry` (`expiry_date`),
    CONSTRAINT `fk_inventory_batches_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_inventory_batches_warehouse`
        FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @rkm_main_warehouse_id = (
    SELECT `id` FROM `warehouses` WHERE `code` = 'MAIN' LIMIT 1
);

INSERT INTO `inventory_batches`
    (`product_id`,`warehouse_id`,`batch_code`,`quantity`,`received_at`,`created_by`)
SELECT p.`id`, @rkm_main_warehouse_id, CONCAT('OPENING-', p.`id`),
       GREATEST(p.`stock`,0), p.`created_at`, 'System Opening Balance'
FROM `products` p
WHERE NOT EXISTS (
    SELECT 1 FROM `inventory_batches` b
    WHERE b.`product_id` = p.`id`
      AND b.`warehouse_id` = @rkm_main_warehouse_id
      AND b.`batch_code` = CONCAT('OPENING-', p.`id`)
);

CREATE TABLE IF NOT EXISTS `inventory_movements` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `product_id` int(11) NOT NULL,
    `warehouse_id` int(11) NOT NULL,
    `batch_id` int(11) DEFAULT NULL,
    `related_warehouse_id` int(11) DEFAULT NULL,
    `order_id` int(11) DEFAULT NULL,
    `movement_type` enum(
        'opening','stock_in','stock_out','adjustment_in','adjustment_out',
        'transfer_in','transfer_out','order_reserve','order_release','refund_restock'
    ) NOT NULL,
    `quantity` int(11) NOT NULL,
    `stock_before` int(11) NOT NULL,
    `stock_after` int(11) NOT NULL,
    `reference_note` varchar(255) DEFAULT NULL,
    `created_by` varchar(60) NOT NULL DEFAULT 'System',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_inventory_movements_product_date` (`product_id`,`created_at`),
    KEY `idx_inventory_movements_warehouse_date` (`warehouse_id`,`created_at`),
    KEY `idx_inventory_movements_order` (`order_id`),
    KEY `idx_inventory_movements_type` (`movement_type`),
    CONSTRAINT `fk_inventory_movements_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_inventory_movements_warehouse`
        FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_inventory_movements_batch`
        FOREIGN KEY (`batch_id`) REFERENCES `inventory_batches` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_inventory_movements_related_warehouse`
        FOREIGN KEY (`related_warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_inventory_movements_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `inventory_movements`
    (`product_id`,`warehouse_id`,`batch_id`,`movement_type`,`quantity`,`stock_before`,`stock_after`,`reference_note`,`created_by`)
SELECT b.`product_id`, b.`warehouse_id`, b.`id`, 'opening', b.`quantity`, 0, b.`quantity`,
       'Opening balance migrated from products.stock', 'System Opening Balance'
FROM `inventory_batches` b
WHERE b.`batch_code` = CONCAT('OPENING-', b.`product_id`)
  AND NOT EXISTS (
      SELECT 1 FROM `inventory_movements` m
      WHERE m.`product_id` = b.`product_id`
        AND m.`batch_id` = b.`id`
        AND m.`movement_type` = 'opening'
  );

CREATE TABLE IF NOT EXISTS `order_inventory_reservations` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `order_id` int(11) NOT NULL,
    `product_id` int(11) NOT NULL,
    `warehouse_id` int(11) NOT NULL,
    `batch_id` int(11) NOT NULL,
    `quantity` int(11) NOT NULL,
    `status` enum('reserved','confirmed','released','refunded') NOT NULL DEFAULT 'reserved',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_order_inventory_allocation` (`order_id`,`product_id`,`batch_id`),
    KEY `idx_order_inventory_status` (`order_id`,`status`),
    KEY `idx_order_inventory_batch` (`batch_id`,`status`),
    CONSTRAINT `fk_order_inventory_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_order_inventory_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_order_inventory_warehouse`
        FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_order_inventory_batch`
        FOREIGN KEY (`batch_id`) REFERENCES `inventory_batches` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
