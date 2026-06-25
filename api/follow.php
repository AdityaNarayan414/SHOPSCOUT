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
    $shop_id = (int)$_POST['shop_id'];
    
    // Check if already following
    $stmt = $pdo->prepare("SELECT id FROM followers WHERE follower_id = ? AND shop_id = ?");
    $stmt->execute([$user_id, $shop_id]);
    
    if ($stmt->fetch()) {
        // Unfollow
        $pdo->prepare("DELETE FROM followers WHERE follower_id = ? AND shop_id = ?")->execute([$user_id, $shop_id]);
        echo json_encode(['success' => true, 'action' => 'unfollowed']);
    } else {
        // Follow
        $pdo->prepare("INSERT INTO followers (follower_id, shop_id) VALUES (?, ?)")->execute([$user_id, $shop_id]);
        
        // Notify shopkeeper
        $stmtOwner = $pdo->prepare("SELECT owner_id, name FROM shops WHERE id = ?");
        $stmtOwner->execute([$shop_id]);
        $owner = $stmtOwner->fetch();
        if($owner) {
            $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)")
                ->execute([$owner['owner_id'], "New Follower", "{$_SESSION['user_name']} started following {$owner['name']}!", "system"]);
        }
        
        echo json_encode(['success' => true, 'action' => 'followed']);
    }
}
?>
