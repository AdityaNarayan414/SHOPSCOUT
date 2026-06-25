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
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

if ($action === 'add') {
    // Check if product exists
    $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ? AND availability = 1");
    $stmt->execute([$product_id]);
    if (!$stmt->fetch()) {
        if (isset($_POST['ajax'])) {
            die(json_encode(['error' => 'Product not available']));
        } else {
            header("Location: ../customer/product.php?id=$product_id&error=NotAvailable");
            exit;
        }
    }

    // Upsert into cart
    $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + ?");
    if ($stmt->execute([$user_id, $product_id, $quantity, $quantity])) {
        // Return cart count for badge update
        $stmt2 = $pdo->query("SELECT SUM(quantity) as count FROM cart WHERE user_id = $user_id");
        $count = $stmt2->fetch()['count'] ?: 0;
        
        if (isset($_POST['ajax'])) {
            echo json_encode(['success' => true, 'cart_count' => $count]);
        } else {
            header("Location: ../customer/cart.php");
        }
    } else {
        if (isset($_POST['ajax'])) {
            echo json_encode(['error' => 'Failed to add to cart']);
        } else {
            header("Location: ../customer/product.php?id=$product_id&error=Failed");
        }
    }
    exit;
}
elseif ($action === 'update') {
    $cart_id = (int)$_POST['cart_id'];
    if ($quantity > 0) {
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$quantity, $cart_id, $user_id]);
    } else {
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->execute([$cart_id, $user_id]);
    }
    
    // Return cart total info for AJAX updates
    $stmt2 = $pdo->query("SELECT SUM(quantity) as count FROM cart WHERE user_id = $user_id");
    $count = $stmt2->fetch()['count'] ?: 0;
    
    if (isset($_POST['ajax'])) {
        echo json_encode(['success' => true, 'cart_count' => $count]);
        exit;
    }
    header("Location: ../customer/cart.php");
}
elseif ($action === 'remove') {
    $cart_id = (int)$_POST['cart_id'];
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $user_id]);
    if (isset($_POST['ajax'])) {
        $stmt2 = $pdo->query("SELECT SUM(quantity) as count FROM cart WHERE user_id = $user_id");
        echo json_encode(['success' => true, 'cart_count' => $stmt2->fetch()['count'] ?: 0]);
        exit;
    }
    header("Location: ../customer/cart.php");
}
elseif ($action === 'move_to_wishlist') {
    $cart_id = (int)$_POST['cart_id'];
    
    $stmt = $pdo->prepare("SELECT product_id FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $user_id]);
    $cart_item = $stmt->fetch();
    
    if ($cart_item) {
        $product_id = $cart_item['product_id'];
        $stmt_wish = $pdo->prepare("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $stmt_wish->execute([$user_id, $product_id]);
        $stmt_del = $pdo->prepare("DELETE FROM cart WHERE id = ?");
        $stmt_del->execute([$cart_id]);
    }
    if (isset($_POST['ajax'])) {
        $stmt2 = $pdo->query("SELECT SUM(quantity) as count FROM cart WHERE user_id = $user_id");
        echo json_encode(['success' => true, 'cart_count' => $stmt2->fetch()['count'] ?: 0]);
        exit;
    }
    header("Location: ../customer/cart.php");
}
elseif ($action === 'add_to_wishlist') {
    $stmt_wish = $pdo->prepare("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)");
    if ($stmt_wish->execute([$user_id, $product_id])) {
        if (isset($_POST['ajax'])) {
            echo json_encode(['success' => true]);
        } else {
            header("Location: ../customer/product.php?id=$product_id&success=Wishlisted");
        }
    } else {
        if (isset($_POST['ajax'])) {
            echo json_encode(['error' => 'Failed to add to wishlist']);
        } else {
            header("Location: ../customer/product.php?id=$product_id&error=Failed");
        }
    }
    exit;
}
elseif ($action === 'save_for_later') {
    $cart_id = (int)$_POST['cart_id'];
    
    $stmt = $pdo->prepare("SELECT product_id FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $user_id]);
    $cart_item = $stmt->fetch();
    
    if ($cart_item) {
        $product_id = $cart_item['product_id'];
        $stmt_save = $pdo->prepare("INSERT IGNORE INTO saved_for_later (user_id, product_id) VALUES (?, ?)");
        $stmt_save->execute([$user_id, $product_id]);
        $stmt_del = $pdo->prepare("DELETE FROM cart WHERE id = ?");
        $stmt_del->execute([$cart_id]);
    }
    if (isset($_POST['ajax'])) {
        $stmt2 = $pdo->query("SELECT SUM(quantity) as count FROM cart WHERE user_id = $user_id");
        echo json_encode(['success' => true, 'cart_count' => $stmt2->fetch()['count'] ?: 0]);
        exit;
    }
    header("Location: ../customer/cart.php");
}
elseif ($action === 'move_to_cart_from_saved') {
    $saved_id = (int)$_POST['saved_id'];
    
    $stmt = $pdo->prepare("SELECT product_id FROM saved_for_later WHERE id = ? AND user_id = ?");
    $stmt->execute([$saved_id, $user_id]);
    $saved_item = $stmt->fetch();
    
    if ($saved_item) {
        $product_id = $saved_item['product_id'];
        $stmt_cart = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE quantity = quantity + 1");
        $stmt_cart->execute([$user_id, $product_id]);
        $stmt_del = $pdo->prepare("DELETE FROM saved_for_later WHERE id = ?");
        $stmt_del->execute([$saved_id]);
    }
    header("Location: ../customer/cart.php");
}
elseif ($action === 'clear') {
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    header("Location: ../customer/cart.php");
}
?>
