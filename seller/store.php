<?php
require_once '../includes/db.php';
require_once '../includes/security.php';
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "shopkeeper") { header("Location: ../login.php"); exit; }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'shopkeeper') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch the shop owned by this user
$stmt = $pdo->prepare("SELECT * FROM shops WHERE owner_id = ? LIMIT 1");
$stmt->execute([$user_id]);
$shop = $stmt->fetch();

if (!$shop) {
    die("You don't have a shop registered. Please contact the administrator.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_shop'])) {
    enforce_csrf();
    
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    $opening_hours = trim($_POST['opening_hours']);
    $delivery_available = isset($_POST['delivery_available']) ? 1 : 0;
    
    if (empty($name) || empty($address)) {
        $error = "Shop name and address are required.";
    } else {
        $stmtUpdate = $pdo->prepare("UPDATE shops SET name = ?, description = ?, address = ?, phone = ?, opening_hours = ?, delivery_available = ? WHERE id = ?");
        if ($stmtUpdate->execute([$name, $description, $address, $phone, $opening_hours, $delivery_available, $shop['id']])) {
            $success = "Shop details updated successfully.";
            
            // Refresh shop data
            $stmt->execute([$user_id]);
            $shop = $stmt->fetch();
        } else {
            $error = "Failed to update shop details.";
        }
    }
}

require_once 'includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 animate-fade-in mb-20">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
                <i class="fa-solid fa-store text-primary"></i> Shop Settings
            </h1>
            <p class="text-gray-500 dark:text-gray-400 mt-2">Manage your shop's profile and preferences.</p>
        </div>
        <a href="dashboard.php" class="bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-gray-300 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
            Back to Dashboard
        </a>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-50 text-red-600 p-4 rounded-xl mb-6 font-bold flex items-center">
            <i class="fa-solid fa-triangle-exclamation mr-2 text-xl"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="bg-green-50 text-green-600 p-4 rounded-xl mb-6 font-bold flex items-center">
            <i class="fa-solid fa-check-circle mr-2 text-xl"></i> <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-6 md:p-8">
        <form action="store.php" method="POST" class="space-y-6">
            <?php csrf_field(); ?>
            <input type="hidden" name="update_shop" value="1">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Shop Name</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($shop['name']) ?>" required
                        class="w-full px-4 py-3 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-primary focus:border-primary outline-none dark:text-white transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Phone Number</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars($shop['phone'] ?? '') ?>"
                        class="w-full px-4 py-3 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-primary focus:border-primary outline-none dark:text-white transition-colors">
                </div>
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Description</label>
                <textarea name="description" rows="4" 
                    class="w-full px-4 py-3 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-primary focus:border-primary outline-none dark:text-white transition-colors"><?= htmlspecialchars($shop['description'] ?? '') ?></textarea>
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Address</label>
                <input type="text" name="address" value="<?= htmlspecialchars($shop['address']) ?>" required
                    class="w-full px-4 py-3 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-primary focus:border-primary outline-none dark:text-white transition-colors">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Opening Hours</label>
                    <input type="text" name="opening_hours" value="<?= htmlspecialchars($shop['opening_hours'] ?? '9:00 AM - 9:00 PM') ?>"
                        class="w-full px-4 py-3 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-primary focus:border-primary outline-none dark:text-white transition-colors">
                </div>
                
                <div class="flex items-center pt-8">
                    <label class="flex items-center cursor-pointer">
                        <div class="relative">
                            <input type="checkbox" name="delivery_available" class="sr-only" <?= $shop['delivery_available'] ? 'checked' : '' ?>>
                            <div class="block bg-gray-200 dark:bg-gray-600 w-14 h-8 rounded-full transition-colors"></div>
                            <div class="dot absolute left-1 top-1 bg-white w-6 h-6 rounded-full transition-transform transform"></div>
                        </div>
                        <div class="ml-3 text-gray-700 dark:text-gray-300 font-bold">
                            Delivery Available
                        </div>
                    </label>
                </div>
            </div>
            
            <div class="pt-6 border-t border-gray-100 dark:border-gray-700">
                <button type="submit" class="w-full bg-primary hover:bg-primary-hover text-white font-bold py-4 px-8 rounded-xl shadow-lg transition-colors hover-scale text-lg">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<style>
input:checked ~ .block {
    background-color: var(--color-primary);
}
input:checked ~ .dot {
    transform: translateX(100%);
}
</style>

<?php require_once 'includes/footer.php'; ?>
