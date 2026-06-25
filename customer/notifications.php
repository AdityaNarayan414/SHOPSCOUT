<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Mark all as read
if (isset($_POST['mark_read'])) {
    enforce_csrf();
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$user_id]);
    header("Location: notifications.php");
    exit;
}

// Fetch notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 animate-fade-in mb-20">
    <div class="flex justify-between items-end mb-8 border-b border-gray-200 dark:border-gray-700 pb-4">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
                <i class="fa-solid fa-bell text-primary"></i> Notifications
            </h1>
        </div>
        <form action="notifications.php" method="POST">
            <?php csrf_field(); ?>
            <button type="submit" name="mark_read" class="text-sm font-medium text-primary hover:text-primary-hover flex items-center gap-1 bg-indigo-50 dark:bg-slate-800 px-3 py-1.5 rounded-lg transition-colors">
                <i class="fa-solid fa-check-double"></i> Mark all as read
            </button>
        </form>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <?php if(count($notifications) > 0): ?>
            <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                <?php foreach($notifications as $n): ?>
                    <?php
                        $icon = 'fa-bell text-blue-500';
                        $bg = 'bg-blue-100 dark:bg-blue-900/30';
                        if ($n['type'] === 'order') { $icon = 'fa-box text-orange-500'; $bg = 'bg-orange-100 dark:bg-orange-900/30'; }
                        if ($n['type'] === 'alert') { $icon = 'fa-triangle-exclamation text-red-500'; $bg = 'bg-red-100 dark:bg-red-900/30'; }
                        if ($n['type'] === 'system') { $icon = 'fa-robot text-purple-500'; $bg = 'bg-purple-100 dark:bg-purple-900/30'; }
                    ?>
                    <li class="p-4 hover:bg-gray-50 dark:hover:bg-slate-700/50 transition-colors flex gap-4 <?= $n['is_read'] ? 'opacity-60' : '' ?>">
                        <div class="w-12 h-12 rounded-full <?= $bg ?> flex items-center justify-center text-xl flex-shrink-0 mt-1">
                            <i class="fa-solid <?= $icon ?>"></i>
                        </div>
                        <div class="flex-1">
                            <h4 class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                <?= htmlspecialchars($n['title']) ?>
                                <?php if(!$n['is_read']): ?><span class="w-2 h-2 rounded-full bg-primary inline-block"></span><?php endif; ?>
                            </h4>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1"><?= htmlspecialchars($n['message']) ?></p>
                            <p class="text-xs text-gray-400 mt-2"><i class="fa-regular fa-clock"></i> <?= date('M d, g:i A', strtotime($n['created_at'])) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="text-center py-16">
                <div class="w-20 h-20 bg-gray-100 dark:bg-slate-700 rounded-full flex items-center justify-center text-gray-400 text-3xl mx-auto mb-4">
                    <i class="fa-regular fa-bell-slash"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">You're all caught up!</h3>
                <p class="text-gray-500">No new notifications at the moment.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
