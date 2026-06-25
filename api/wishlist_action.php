<?php
require_once '../includes/db.php';
require_once '../includes/security.php';
session_start();

enforce_csrf(); // Ensure all POSTs have valid CSRF token

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    die(json_encode(['error' => 'Please login first']));
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

if ($action === 'toggle') {
    // Check if product exists
    $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    if (!$stmt->fetch()) {
        die(json_encode(['error' => 'Product not found']));
    }

    $stmtCheck = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmtCheck->execute([$user_id, $product_id]);
    $exists = $stmtCheck->fetch();

    if ($exists) {
        $stmtDel = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmtDel->execute([$user_id, $product_id]);
        echo json_encode(['success' => true, 'status' => 'removed']);
    } else {
        $stmtAdd = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $stmtAdd->execute([$user_id, $product_id]);
        echo json_encode(['success' => true, 'status' => 'added']);
    }
} elseif ($action === 'remove') {
    $wishlist_id = isset($_POST['wishlist_id']) ? (int)$_POST['wishlist_id'] : 0;
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE id = ? AND user_id = ?");
    $stmt->execute([$wishlist_id, $user_id]);
    header("Location: ../customer/wishlist.php");
    exit;
} else {
    die(json_encode(['error' => 'Invalid action']));
}
