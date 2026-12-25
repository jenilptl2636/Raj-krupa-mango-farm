<?php
/**
 * api/check_delivery.php
 * Tables used: `delivery_areas`
 * Checks home delivery availability, transit days, and shipping fee by PIN code or city name.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';

$query = trim((string)($_GET['query'] ?? $_POST['query'] ?? ''));
if ($query === '') {
    echo json_encode([
        'success' => false,
        'available' => false,
        'message_en' => 'Please enter a PIN code or City name to check delivery.',
        'message_gu' => 'કૃપા કરીને ડિલિવરી તપાસવા માટે પિન કોડ અથવા શહેરનું નામ દાખલ કરો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$conn = get_db_connection();
$area = null;

if ($conn) {
    $stmt = $conn->prepare("SELECT * FROM `delivery_areas` WHERE `pincode` = ? AND `is_active` = 1 LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('s', $query);
        $stmt->execute();
        $area = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }

    if (!$area) {
        $like = '%' . $query . '%';
        $stmt2 = $conn->prepare("SELECT * FROM `delivery_areas` WHERE `city_name` LIKE ? AND `is_active` = 1 ORDER BY id ASC LIMIT 1");
        if ($stmt2) {
            $stmt2->bind_param('s', $like);
            $stmt2->execute();
            $area = $stmt2->get_result()->fetch_assoc();
            $stmt2->close();
        }
    }
}

if ($area) {
    $charge = floatval($area['delivery_charge'] ?? 0);
    $charge_en = $charge <= 0 ? 'FREE Delivery' : '₹' . number_format($charge, 2);
    $charge_gu = $charge <= 0 ? 'મફત ડિલિવરી' : '₹' . to_gu_digits(number_format($charge, 2));
    $days_raw = trim((string)($area['estimated_days'] ?? '2-3 Days'));
    $days_gu = to_gu_digits(strtr($days_raw, [
        'Same Day / 1 Day' => 'તે જ દિવસે / ૧ દિવસ',
        'Same Day' => 'તે જ દિવસે',
        'Days' => 'દિવસ',
        'Day' => 'દિવસ'
    ]));

    echo json_encode([
        'success' => true,
        'available' => true,
        'city_name' => $area['city_name'],
        'pincode' => $area['pincode'] ?? '',
        'pincode_gu' => to_gu_digits($area['pincode'] ?? ''),
        'estimated_days' => $days_raw,
        'estimated_days_gu' => $days_gu,
        'delivery_charge' => $charge,
        'charge_text_en' => $charge_en,
        'charge_text_gu' => $charge_gu,
        'message_en' => "✅ Delivery available in {$area['city_name']} ({$area['pincode']})! Transit: {$days_raw}. Charge: {$charge_en}.",
        'message_gu' => "✅ {$area['city_name']} (" . to_gu_digits($area['pincode']) . ") માં હોમ ડિલિવરી ઉપલબ્ધ છે! સમય: {$days_gu}. ચાર્જ: {$charge_gu}."
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

echo json_encode([
    'success' => true,
    'available' => false,
    'query' => $query,
    'message_en' => "❌ Home delivery is currently unavailable for '{$query}'. Contact farm support for bulk courier.",
    'message_gu' => "❌ માફ કરશો! '{$query}' વિસ્તારમાં હાલમાં હોમ ડિલિવરી ઉપલબ્ધ નથી."
], JSON_UNESCAPED_UNICODE);
