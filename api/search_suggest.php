<?php
require_once '../includes/db.php';
header('Content-Type: application/json');

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'product'; // 'product' or 'shop'

if (empty($q)) {
    echo json_encode([]);
    exit;
}

$results = [];

if ($mode === 'product') {
    // We only need the top 5 distinct matching product names to show as suggestions
    $stmt = $pdo->prepare("
        SELECT DISTINCT title 
        FROM products 
        WHERE title LIKE ? AND availability = 1 
        ORDER BY LENGTH(title) ASC 
        LIMIT 6
    ");
    $stmt->execute(["%$q%"]);
    $products = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($products as $p) {
        $results[] = [
            'type' => 'product',
            'text' => $p,
            'url' => "search.php?type=product&q=" . urlencode($p)
        ];
    }
} else {
    // Mode is shop
    $stmt = $pdo->prepare("
        SELECT id, name 
        FROM shops 
        WHERE name LIKE ? 
        ORDER BY LENGTH(name) ASC 
        LIMIT 6
    ");
    $stmt->execute(["%$q%"]);
    $shops = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($shops as $s) {
        $results[] = [
            'type' => 'shop',
            'text' => $s['name'],
            'url' => "shop.php?id=" . $s['id']
        ];
    }
}

echo json_encode($results);
?>
