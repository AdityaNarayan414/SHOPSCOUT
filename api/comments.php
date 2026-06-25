<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    die(json_encode(['error' => 'Unauthorized']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        http_response_code(403);
        die(json_encode(['error' => 'Invalid CSRF token']));
    }
    
    $user_id = $_SESSION['user_id'];
    $product_id = (int)$_POST['product_id'];
    $parent_id = isset($_POST['parent_id']) && !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $content = trim($_POST['content']);
    
    if (empty($content)) {
        die(json_encode(['error' => 'Comment cannot be empty']));
    }
    
    // Insert comment
    $stmt = $pdo->prepare("INSERT INTO comments (product_id, user_id, parent_id, content) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$product_id, $user_id, $parent_id, $content])) {
        // Notify shop owner if it's a top-level comment
        if (!$parent_id) {
            $stmtOwner = $pdo->prepare("SELECT s.owner_id, p.title FROM products p JOIN shops s ON p.shop_id = s.id WHERE p.id = ?");
            $stmtOwner->execute([$product_id]);
            $owner = $stmtOwner->fetch();
            if($owner && $owner['owner_id'] != $user_id) {
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)")
                    ->execute([$owner['owner_id'], "New Question on Product", "Someone asked a question about {$owner['title']}.", "system"]);
            }
        }
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Database error']);
    }
}
?>
