<?php
/**
 * The Processing Chamber
 * Path: admin/search_items.php
 * Purpose: AJAX endpoint used by admin pickers to search products and accessories.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!function_exists('isAdmin') || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$q = trim($_GET['q'] ?? '');
$out = [];
try {
    if ($q !== '') {
        // search products
        $stmt = $pdo->prepare("SELECT id, name, image FROM products WHERE name LIKE ? LIMIT 10");
        $like = "%" . $q . "%";
        $stmt->execute([$like]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[] = ['id' => $r['id'], 'type' => 'product', 'label' => $r['name'], 'value' => 'p:'.$r['id'], 'image' => $r['image'] ?? null];
        }
        // search accessories
        try {
            $ast = $pdo->prepare("SELECT id, name, image FROM accessory_products WHERE name LIKE ? LIMIT 10");
            $ast->execute([$like]);
            foreach ($ast->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $out[] = ['id' => $r['id'], 'type' => 'accessory', 'label' => $r['name'], 'value' => 'a:'.$r['id'], 'image' => $r['image'] ?? null];
            }
        } catch (Exception $e) {
            // ignore if accessories table absent
        }
    }
    echo json_encode($out);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}



