<?php
$base_url = "http://localhost/NEWSHOPSCOUT";

$ch = curl_init();
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
$cookie_file = __DIR__ . '/test_cookies.txt';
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
    $location = preg_match('/^Location:\s*([^\r\n]+)/mi', $header, $matches) ? trim($matches[1]) : "";
    return ['status' => $status, 'body' => $body, 'location' => $location];
}

echo "| Feature                   | Result |\n";
echo "|---------------------------|--------|\n";

try {
    $cust_email = "cust_" . time() . "@test.com";
    $res = make_request("$base_url/register.php");
    $csrf = extract_csrf($res['body']);
    make_request("$base_url/register.php", "POST", ["name" => "Test Cust", "email" => $cust_email, "password" => "password", "role" => "customer", "csrf_token" => $csrf]);
    
    $res = make_request("$base_url/login.php");
    $csrf = extract_csrf($res['body']);
    make_request("$base_url/login.php", "POST", ["email" => $cust_email, "password" => "password", "csrf_token" => $csrf]);

    $res = make_request("$base_url/customer/location.php", "POST", ["action" => "manual", "address" => "Test Address", "csrf_token" => $csrf]);
    if ($res['status'] == 302 && strpos($res['location'], 'home.php') !== false) { print_result("Save Location", "PASS"); } else { print_result("Save Location", "FAIL"); }

    $res = make_request("$base_url/customer/search.php?q=test");
    if ($res['status'] == 200) { print_result("Search Product", "PASS"); } else { print_result("Search Product", "FAIL"); }

    $ch2 = curl_init();
    curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch2, CURLOPT_HEADER, true);
    $cookie_file2 = __DIR__ . '/test_cookies2.txt';
    curl_setopt($ch2, CURLOPT_COOKIEJAR, $cookie_file2);
    curl_setopt($ch2, CURLOPT_COOKIEFILE, $cookie_file2);
    curl_setopt($ch2, CURLOPT_FOLLOWLOCATION, false);

    function make_seller_request($url, $method = 'GET', $data = []) {
        global $ch2;
        curl_setopt($ch2, CURLOPT_URL, $url);
        if ($method === 'POST') { curl_setopt($ch2, CURLOPT_POST, true); curl_setopt($ch2, CURLOPT_POSTFIELDS, http_build_query($data)); } else { curl_setopt($ch2, CURLOPT_POST, false); }
        $response = curl_exec($ch2);
        $header_size = curl_getinfo($ch2, CURLINFO_HEADER_SIZE);
        $header = substr($response, 0, $header_size);
        $body = substr($response, $header_size);
        $status = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        $location = preg_match('/^Location:\s*([^\r\n]+)/mi', $header, $matches) ? trim($matches[1]) : "";
        return ['status' => $status, 'body' => $body, 'location' => $location];
    }

    $seller_email = "seller_" . time() . "@test.com";
    $res = make_seller_request("$base_url/register.php");
    $csrf2 = extract_csrf($res['body']);
    make_seller_request("$base_url/register.php", "POST", ["name" => "Test Seller", "email" => $seller_email, "password" => "password", "role" => "shopkeeper", "csrf_token" => $csrf2]);
    $res = make_seller_request("$base_url/login.php");
    $csrf2 = extract_csrf($res['body']);
    make_seller_request("$base_url/login.php", "POST", ["email" => $seller_email, "password" => "password", "csrf_token" => $csrf2]);

    $res = make_seller_request("$base_url/seller/shop_setup.php");
    $csrf2 = extract_csrf($res['body']);
    make_seller_request("$base_url/seller/shop_setup.php", "POST", ["name" => "Test Shop", "address" => "123 Test St", "description" => "Test", "phone" => "1234567890", "hours" => "9-5", "delivery" => "1", "csrf_token" => $csrf2]);

    $res = make_seller_request("$base_url/seller/products.php");
    $csrf2 = extract_csrf($res['body']);
    $res = make_seller_request("$base_url/seller/products.php", "POST", ["action" => "add", "title" => "Test Product", "price" => "100", "stock" => "50", "category_id" => "1", "description" => "Test Desc", "image_url" => "", "csrf_token" => $csrf2]);
    if (in_array($res['status'], [200, 302])) { print_result("Add Product", "PASS"); } else { print_result("Add Product", "FAIL"); }

    $res = make_seller_request("$base_url/seller/products.php");
    preg_match('/name="product_id"\s+value="(\d+)"/', $res['body'], $m);
    $product_id = $m ? $m[1] : 1;

    $res = make_seller_request("$base_url/seller/store.php");
    $csrf2 = extract_csrf($res['body']);
    $res = make_seller_request("$base_url/seller/store.php", "POST", ["update_shop" => "1", "name" => "Updated Shop", "address" => "123 St", "description" => "Test", "phone" => "123", "opening_hours" => "9-5", "delivery_available" => "on", "csrf_token" => $csrf2]);
    if (in_array($res['status'], [200, 302])) { print_result("Update Shop Profile", "PASS"); } else { print_result("Update Shop Profile", "FAIL"); }

    $res = make_seller_request("$base_url/seller/orders.php");
    if ($res['status'] == 200) { print_result("Open Orders", "PASS"); } else { print_result("Open Orders", "FAIL"); }

    $res = make_request("$base_url/customer/product.php?id=$product_id");
    $csrf = extract_csrf($res['body']);
    if ($res['status'] == 200) { print_result("Open Product", "PASS"); } else { print_result("Open Product", "FAIL"); }

    $res = make_request("$base_url/api/cart_action.php", "POST", ["action" => "add", "product_id" => $product_id, "quantity" => 1, "csrf_token" => $csrf, "ajax" => 1]);
    if ($res['status'] == 200 && strpos($res['body'], 'success') !== false) { print_result("Add To Cart", "PASS"); } else { print_result("Add To Cart", "FAIL"); }

    $res = make_request("$base_url/customer/cart.php");
    $csrf = extract_csrf($res['body']);
    preg_match('/name="cart_id"\s+value="(\d+)"/', $res['body'], $m);
    $cart_id = $m ? $m[1] : 1;

    $res = make_request("$base_url/api/cart_action.php", "POST", ["action" => "update", "cart_id" => $cart_id, "quantity" => 2, "csrf_token" => $csrf]);
    if ($res['status'] == 302 && strpos($res['location'], 'cart.php') !== false) { print_result("Increase Quantity", "PASS"); } else { print_result("Increase Quantity", "FAIL"); }

    $res = make_request("$base_url/api/cart_action.php", "POST", ["action" => "update", "cart_id" => $cart_id, "quantity" => 1, "csrf_token" => $csrf]);
    if ($res['status'] == 302 && strpos($res['location'], 'cart.php') !== false) { print_result("Decrease Quantity", "PASS"); } else { print_result("Decrease Quantity", "FAIL"); }

    $res = make_request("$base_url/customer/checkout.php", "POST", ["place_order" => "1", "address" => "123 Main St", "payment_method" => "Cash on Delivery", "csrf_token" => $csrf]);
    if ($res['status'] == 302 && strpos($res['location'], 'order_success.php') !== false) { print_result("Checkout", "PASS"); } else { print_result("Checkout", "FAIL (Location: {$res['location']})"); }

    // Re-add to cart for removing
    make_request("$base_url/api/cart_action.php", "POST", ["action" => "add", "product_id" => $product_id, "quantity" => 1, "csrf_token" => $csrf, "ajax" => 1]);
    $res = make_request("$base_url/customer/cart.php");
    $csrf = extract_csrf($res['body']);
    preg_match('/name="cart_id"\s+value="(\d+)"/', $res['body'], $m);
    $cart_id = $m ? $m[1] : 1;
    $res = make_request("$base_url/api/cart_action.php", "POST", ["action" => "remove", "cart_id" => $cart_id, "csrf_token" => $csrf]);
    if ($res['status'] == 302 && strpos($res['location'], 'cart.php') !== false) { print_result("Remove Item", "PASS"); } else { print_result("Remove Item", "FAIL"); }

    $res = make_request("$base_url/customer/product.php?id=$product_id");
    preg_match('/shop\.php\?id=(\d+)/', $res['body'], $m);
    $shop_id = $m ? $m[1] : 1;
    $res = make_request("$base_url/customer/shop.php?id=$shop_id");
    if ($res['status'] == 200) { print_result("Visit Shop", "PASS"); } else { print_result("Visit Shop", "FAIL"); }

    $res = make_seller_request("$base_url/seller/orders.php");
    $csrf2 = extract_csrf($res['body']);
    preg_match('/name="order_id"\s+value="(\d+)"/', $res['body'], $m);
    $order_id = $m ? $m[1] : 1;
    $res = make_seller_request("$base_url/seller/orders.php", "POST", ["action" => "update_status", "order_id" => $order_id, "status" => "Shipped", "csrf_token" => $csrf2]);
    if (in_array($res['status'], [200, 302])) { print_result("Update Order Status", "PASS"); } else { print_result("Update Order Status", "FAIL"); }

    $res = make_seller_request("$base_url/seller/products.php");
    $csrf2 = extract_csrf($res['body']);
    $res = make_seller_request("$base_url/seller/products.php", "POST", ["action" => "delete", "product_id" => $product_id, "csrf_token" => $csrf2]);
    if (in_array($res['status'], [200, 302])) { print_result("Delete Product", "PASS"); } else { print_result("Delete Product", "FAIL"); }

} catch(Exception $e) {
    echo "Test failed: " . $e->getMessage() . "\n";
}

@unlink($cookie_file);
@unlink($cookie_file2);
?>
