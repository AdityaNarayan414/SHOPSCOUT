<?php
$base_url = "http://localhost/NEWSHOPSCOUT";
$ch = curl_init();
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
$cookie_file = __DIR__ . '/verify_cookies.txt';
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie_file);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie_file);

function print_result($feature, $result) {
    echo "| " . str_pad($feature, 25) . " | " . $result . " |\n";
}

function extract_csrf($html) {
    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $matches)) {
        return $matches[1];
    }
    return "";
}

function make_request($url, $method = 'GET', $data = []) {
    global $ch;
    curl_setopt($ch, CURLOPT_URL, $url);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    } else {
        curl_setopt($ch, CURLOPT_POST, false);
    }
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $response = curl_exec($ch);
    $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $header = substr($response, 0, $header_size);
    $body = substr($response, $header_size);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    return ['status' => $status, 'body' => $body];
}

echo "==================================================\n";
echo "MANDATORY PROOF\n";
echo "==================================================\n";
echo "| Issue                     | Result |\n";
echo "|---------------------------|--------|\n";

try {
    $cust_email = "verify_" . time() . "@test.com";
    $res = make_request("$base_url/register.php");
    $csrf = extract_csrf($res['body']);
    make_request("$base_url/register.php", "POST", ["name" => "Verify Cust", "email" => $cust_email, "password" => "password", "role" => "customer", "csrf_token" => $csrf]);
    
    $res = make_request("$base_url/login.php");
    $csrf = extract_csrf($res['body']);
    make_request("$base_url/login.php", "POST", ["email" => $cust_email, "password" => "password", "csrf_token" => $csrf]);

    require_once 'includes/db.php';
    $shop = $pdo->query("SELECT id FROM shops LIMIT 1")->fetch();
    $shop_id = $shop ? $shop['id'] : 1;
    $res = make_request("$base_url/customer/shop.php?id=$shop_id");
    
    if ($res['status'] == 200 && strpos($res['body'], 'Fatal error') === false && strpos($res['body'], 'SQLSTATE') === false) {
        print_result("Shop Page", "PASS");
    } else {
        print_result("Shop Page", "FAIL");
    }

    $product = $pdo->query("SELECT id FROM products LIMIT 1")->fetch();
    $product_id = $product ? $product['id'] : 1;
    $res = make_request("$base_url/customer/product.php?id=$product_id");
    $csrf = extract_csrf($res['body']);
    
    if (strpos($res['body'], 'Deprecated:') === false && strpos($res['body'], 'Warning:') === false && strpos($res['body'], 'Notice:') === false) {
        print_result("No Deprecated Warnings", "PASS");
    } else {
        print_result("No Deprecated Warnings", "FAIL");
    }

    if (strpos($res['body'], 'AI Price Prediction') !== false && strpos($res['body'], 'Smart Advice') !== false) {
        print_result("AI Prediction Visible", "PASS");
    } else {
        print_result("AI Prediction Visible", "FAIL");
    }

    $navHtml = $res['body'];
    $has_wishlist = strpos($navHtml, 'wishlist.php') !== false;
    $has_orders = strpos($navHtml, 'orders.php') !== false;
    $has_logout = strpos($navHtml, 'logout.php') !== false;

    if ($has_wishlist) print_result("Wishlist Menu Visible", "PASS"); else print_result("Wishlist Menu Visible", "FAIL");
    if ($has_orders) print_result("My Orders Menu Visible", "PASS"); else print_result("My Orders Menu Visible", "FAIL");
    if ($has_logout) print_result("Logout Button Visible", "PASS"); else print_result("Logout Button Visible", "FAIL");

    $res = make_request("$base_url/api/wishlist_action.php", "POST", ["action" => "toggle", "product_id" => $product_id, "csrf_token" => $csrf]);
    $res = make_request("$base_url/customer/wishlist.php");
    if ($res['status'] == 200 && strpos($res['body'], 'product.php?id=' . $product_id) !== false) {
        print_result("Wishlist Page Works", "PASS");
    } else {
        print_result("Wishlist Page Works", "FAIL");
    }

    $res = make_request("$base_url/customer/orders.php");
    if ($res['status'] == 200 && strpos($res['body'], 'My Orders') !== false) {
        print_result("Orders Page Works", "PASS");
    } else {
        print_result("Orders Page Works", "FAIL");
    }
} catch(Exception $e) {}
@unlink($cookie_file);
