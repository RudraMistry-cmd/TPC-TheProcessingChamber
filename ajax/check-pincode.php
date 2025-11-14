<?php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

$resp = ['deliverable' => false, 'shipping_cost' => 0.00, 'cod_available' => false, 'state' => '', 'city' => ''];
$pincode = trim($_GET['pincode'] ?? '');
if ($pincode === '') { echo json_encode($resp); exit; }
try {
    $pstmt = $pdo->prepare('SELECT dp.*, s.name as state_name FROM delivery_pincodes dp LEFT JOIN states s ON dp.state_id = s.id WHERE dp.pincode = ? LIMIT 1');
    $pstmt->execute([$pincode]);
    $pinfo = $pstmt->fetch(PDO::FETCH_ASSOC);
    if ($pinfo && $pinfo['is_active']) {
        $resp['deliverable'] = true;
        $resp['shipping_cost'] = isset($pinfo['shipping_cost']) && $pinfo['shipping_cost'] !== null ? floatval($pinfo['shipping_cost']) : 0.00;
        $resp['cod_available'] = !empty($pinfo['cod_available']) ? true : false;
        $resp['state'] = $pinfo['state_name'] ?? '';
        $resp['city'] = $pinfo['city'] ?? '';
    }
} catch (Exception $e) {
    // ignore and return defaults
}

echo json_encode($resp);


