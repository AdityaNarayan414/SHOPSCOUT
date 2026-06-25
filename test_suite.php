<?php
// Simple End-to-End Test Suite for ShopScout
$base_url = "http://localhost/NEWSHOPSCOUT/";

function test_url($url, $name) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // Ignore SSL if any, follow redirects
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    $html = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    echo "Testing $name ($url)... ";
    if ($httpcode == 200 && !empty($html)) {
        echo "OK\n";
        return $html;
    } else {
        echo "FAILED (HTTP $httpcode)\n";
        return false;
    }
}

// 1. Test Homepage
$home = test_url($base_url . "index.php", "Homepage");

// 2. Test Search by Product
$search_product = test_url($base_url . "search.php?q=tech&type=product", "Search Product (tech)");

// 3. Test Search by Shop
$search_shop = test_url($base_url . "search.php?q=tech&type=shop", "Search Shop (tech)");

// 4. Test Category Search
$search_cat = test_url($base_url . "search.php?category=Furniture", "Category Search (Furniture)");

// 5. Test Product Page (Assuming ID 1 exists, let's fetch an ID from DB first)
require_once 'includes/db.php';
$stmt = $pdo->query("SELECT id FROM products LIMIT 1");
$pid = $stmt->fetchColumn();
if ($pid) {
    $product_html = test_url($base_url . "product.php?id=$pid", "Product Page (ID: $pid)");
    // Check if expected sections exist
    if (strpos($product_html, "BRAND:") !== false) echo "  - Brand found\n"; else echo "  - Brand MISSING\n";
    if (strpos($product_html, "Add to Cart") !== false) echo "  - Add to Cart found\n"; else echo "  - Add to Cart MISSING\n";
} else {
    echo "No products found in DB to test Product Page.\n";
}

// 6. Test Shop Page
$stmt = $pdo->query("SELECT id FROM shops LIMIT 1");
$sid = $stmt->fetchColumn();
if ($sid) {
    $shop_html = test_url($base_url . "shop.php?id=$sid", "Shop Page (ID: $sid)");
    if (strpos($shop_html, "Followers") !== false) echo "  - Followers found\n"; else echo "  - Followers MISSING\n";
} else {
    echo "No shops found in DB to test Shop Page.\n";
}

// 7. Test Add to Cart API (requires session, mock one)
$ch = curl_init($base_url . "api/cart_action.php");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'action' => 'add',
    'product_id' => $pid,
    'quantity' => 1,
    'ajax' => 1
]));
// Set a fake cookie for session (this might fail CSRF or Login check)
// Actually cart_action requires login. Let's just test if it returns a 401 JSON.
$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "Testing Add to Cart API... ";
if (strpos($response, 'Please login first') !== false || $httpcode == 401) {
    echo "OK (Correctly rejected unauthorized request)\n";
} else {
    echo "FAILED ($response)\n";
}

echo "Tests complete.\n";
