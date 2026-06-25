<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$type = isset($_GET['type']) ? $_GET['type'] : (isset($_POST['type']) ? $_POST['type'] : 'product');
$target_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['target_id']) ? (int)$_POST['target_id'] : 0);
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($type !== 'product' && $type !== 'shop') {
    header("Location: home.php");
    exit;
}

// Fetch Target Details
if ($type === 'product') {
    $stmt = $pdo->prepare("SELECT title as name, (SELECT image_url FROM product_images WHERE product_id = products.id LIMIT 1) as image_url FROM products WHERE id = ?");
} else {
    $stmt = $pdo->prepare("SELECT name, '' as image_url FROM shops WHERE id = ?");
}
$stmt->execute([$target_id]);
$target = $stmt->fetch();

if (!$target) {
    header("Location: home.php");
    exit;
}

// Check if user has already reviewed this
$stmtCheck = $pdo->prepare("SELECT id FROM reviews WHERE user_id = ? AND target_id = ? AND type = ?");
$stmtCheck->execute([$user_id, $target_id, $type]);
$existingReview = $stmtCheck->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforce_csrf();
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);

    // Handle Image Upload
    $image_url = null;
    if (isset($_FILES['review_image']) && $_FILES['review_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/reviews/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $ext = pathinfo($_FILES['review_image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        if (move_uploaded_file($_FILES['review_image']['tmp_name'], $upload_dir . $filename)) {
            $image_url = $upload_dir . $filename;
        }
    }

    if ($rating < 1 || $rating > 5) {
        $error = "Please select a valid rating between 1 and 5 stars.";
    } elseif ($existingReview) {
        $error = "You have already reviewed this item.";
    } else {
        $pdo->beginTransaction();
        try {
            // Insert Review
            $stmtInsert = $pdo->prepare("INSERT INTO reviews (target_id, type, user_id, rating, comment, image_url) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtInsert->execute([$target_id, $type, $user_id, $rating, $comment, $image_url]);
            
            // Update average rating in ratings table
            $stmtAvg = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(id) as total FROM reviews WHERE target_id = ? AND type = ?");
            $stmtAvg->execute([$target_id, $type]);
            $stats = $stmtAvg->fetch();
            
            $stmtUpsert = $pdo->prepare("INSERT INTO ratings (target_id, type, average_rating, total_reviews) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE average_rating = ?, total_reviews = ?");
            $stmtUpsert->execute([$target_id, $type, $stats['avg_rating'], $stats['total'], $stats['avg_rating'], $stats['total']]);
            
            $pdo->commit();
            $success = "Thank you! Your review has been submitted.";
            $existingReview = true;
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "An error occurred while submitting your review.";
        }
    }
}

require_once 'includes/header.php';
?>

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 animate-fade-in mb-20">
    <div class="bg-white dark:bg-slate-800 rounded-3xl shadow-xl border border-gray-100 dark:border-gray-700 p-8">
        
        <div class="flex items-center gap-6 mb-8 border-b border-gray-100 dark:border-gray-700 pb-8">
            <div class="w-24 h-24 rounded-xl bg-gray-100 dark:bg-slate-700 overflow-hidden border border-gray-200 dark:border-gray-600 flex-shrink-0">
                <?php if($target['image_url']): ?>
                    <img src="<?= htmlspecialchars($target['image_url']) ?>" class="w-full h-full object-cover">
                <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center text-gray-400">
                        <i class="fa-solid <?= $type === 'shop' ? 'fa-store' : 'fa-image' ?> text-3xl"></i>
                    </div>
                <?php endif; ?>
            </div>
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white mb-1">Write a Review</h1>
                <p class="text-gray-500 dark:text-gray-400">
                    <a href="<?= $type === 'product' ? 'product.php?id='.$target_id : 'shop.php?id='.$target_id ?>" class="text-primary hover:underline font-medium">
                        <?= htmlspecialchars($target['name']) ?>
                    </a>
                </p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="bg-green-50 text-green-600 p-4 rounded-xl mb-6 font-bold flex items-center">
                <i class="fa-solid fa-check-circle mr-2 text-xl"></i> <?= $success ?>
            </div>
            <a href="<?= $type === 'product' ? 'product.php?id='.$target_id : 'shop.php?id='.$target_id ?>" class="inline-block bg-primary hover:bg-primary-hover text-white font-bold py-3 px-6 rounded-xl transition-colors">Go Back</a>
        <?php elseif ($existingReview): ?>
            <div class="bg-blue-50 text-blue-600 p-4 rounded-xl mb-6 font-bold flex items-center">
                <i class="fa-solid fa-info-circle mr-2 text-xl"></i> You have already reviewed this item.
            </div>
            <a href="<?= $type === 'product' ? 'product.php?id='.$target_id : 'shop.php?id='.$target_id ?>" class="inline-block bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-3 px-6 rounded-xl transition-colors">Go Back</a>
        <?php else: ?>
            
            <?php if ($error): ?>
                <div class="bg-red-50 text-red-600 p-3 rounded-lg text-sm mb-6 font-medium"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="review.php" method="POST" enctype="multipart/form-data" class="space-y-6">
                <?php csrf_field(); ?>
                <input type="hidden" name="target_id" value="<?= $target_id ?>">
                <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Overall Rating</label>
                    <div class="flex flex-row-reverse justify-end items-center gap-1 text-4xl text-gray-300 peer group">
                        <input type="radio" id="star5" name="rating" value="5" class="peer/5 hidden" required />
                        <label for="star5" class="cursor-pointer hover:text-yellow-400 peer-checked/5:text-yellow-400 peer-checked/5:!text-yellow-400"><i class="fa-solid fa-star"></i></label>
                        <input type="radio" id="star4" name="rating" value="4" class="peer/4 hidden" />
                        <label for="star4" class="cursor-pointer hover:text-yellow-400 peer-checked/4:text-yellow-400 peer-checked/5:text-yellow-400 peer-hover/5:text-yellow-400"><i class="fa-solid fa-star"></i></label>
                        <input type="radio" id="star3" name="rating" value="3" class="peer/3 hidden" />
                        <label for="star3" class="cursor-pointer hover:text-yellow-400 peer-checked/3:text-yellow-400 peer-checked/4:text-yellow-400 peer-checked/5:text-yellow-400 peer-hover/4:text-yellow-400 peer-hover/5:text-yellow-400"><i class="fa-solid fa-star"></i></label>
                        <input type="radio" id="star2" name="rating" value="2" class="peer/2 hidden" />
                        <label for="star2" class="cursor-pointer hover:text-yellow-400 peer-checked/2:text-yellow-400 peer-checked/3:text-yellow-400 peer-checked/4:text-yellow-400 peer-checked/5:text-yellow-400 peer-hover/3:text-yellow-400 peer-hover/4:text-yellow-400 peer-hover/5:text-yellow-400"><i class="fa-solid fa-star"></i></label>
                        <input type="radio" id="star1" name="rating" value="1" class="peer/1 hidden" />
                        <label for="star1" class="cursor-pointer hover:text-yellow-400 peer-checked/1:text-yellow-400 peer-checked/2:text-yellow-400 peer-checked/3:text-yellow-400 peer-checked/4:text-yellow-400 peer-checked/5:text-yellow-400 peer-hover/2:text-yellow-400 peer-hover/3:text-yellow-400 peer-hover/4:text-yellow-400 peer-hover/5:text-yellow-400"><i class="fa-solid fa-star"></i></label>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Add a written review (Optional)</label>
                    <textarea name="comment" rows="4" placeholder="What did you like or dislike?" class="w-full px-4 py-3 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-primary outline-none dark:text-white transition-colors"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Add Photo (Optional)</label>
                    <input type="file" name="review_image" accept="image/*" class="w-full px-4 py-2 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-primary outline-none dark:text-white transition-colors">
                </div>

                <button type="submit" class="w-full bg-primary hover:bg-primary-hover text-white font-bold py-4 rounded-xl shadow-lg transition-colors hover-scale text-lg">
                    Submit Review
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
