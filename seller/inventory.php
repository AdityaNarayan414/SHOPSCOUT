<?php
require_once '../includes/db.php';
require_once '../includes/security.php';
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "shopkeeper") { header("Location: " . BASE_URL . "login.php"); exit; }

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT id FROM shops WHERE owner_id = ?");
$stmt->execute([$user_id]);
$shop = $stmt->fetch();
if (!$shop) { header("Location: shop_setup.php"); exit; }
$shop_id = $shop['id'];

// Handle quick stock update
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_stock') {
    enforce_csrf();
    $pid = $_POST['product_id'];
    $new_stock = (int)$_POST['stock_quantity'];
    
    $stmt = $pdo->prepare("UPDATE inventory i JOIN products p ON i.product_id = p.id SET i.stock_quantity = ? WHERE i.product_id = ? AND p.shop_id = ?");
    $stmt->execute([$new_stock, $pid, $shop_id]);
    $success = "Stock updated successfully.";
}

// Fetch Inventory Data
$stmt = $pdo->prepare("
    SELECT p.id as product_id, p.title, p.price, i.stock_quantity, c.name as category_name
    FROM products p
    JOIN inventory i ON p.id = i.product_id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.shop_id = ?
    ORDER BY i.stock_quantity ASC
");
$stmt->execute([$shop_id]);
$inventory = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 mb-20 animate-fade-in">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
                <i class="fa-solid fa-warehouse text-primary"></i> Inventory
            </h1>
            <p class="text-gray-500 mt-2">Manage your product stock levels.</p>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="bg-green-50 text-green-600 p-4 rounded-xl mb-6 font-bold flex items-center gap-2 border border-green-200">
            <i class="fa-solid fa-check-circle"></i> <?= $success ?>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-50 dark:bg-slate-700 text-gray-500 dark:text-gray-400 text-sm">
                <tr>
                    <th class="p-4">Product</th>
                    <th class="p-4">Category</th>
                    <th class="p-4">Current Stock</th>
                    <th class="p-4">Status</th>
                    <th class="p-4 text-right">Quick Update</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                <?php foreach($inventory as $item): ?>
                    <tr>
                        <td class="p-4 font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($item['title']) ?></td>
                        <td class="p-4 text-sm text-gray-500"><?= htmlspecialchars($item['category_name']) ?></td>
                        <td class="p-4 font-bold <?= $item['stock_quantity'] < 10 ? 'text-red-600' : 'text-gray-900 dark:text-white' ?>">
                            <?= $item['stock_quantity'] ?>
                        </td>
                        <td class="p-4">
                            <?php if($item['stock_quantity'] <= 0): ?>
                                <span class="bg-red-100 text-red-800 text-xs font-bold px-2 py-1 rounded-full">Out of Stock</span>
                            <?php elseif($item['stock_quantity'] < 10): ?>
                                <span class="bg-yellow-100 text-yellow-800 text-xs font-bold px-2 py-1 rounded-full">Low Stock</span>
                            <?php else: ?>
                                <span class="bg-green-100 text-green-800 text-xs font-bold px-2 py-1 rounded-full">Healthy</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-4 text-right">
                            <form action="inventory.php" method="POST" class="flex items-center justify-end gap-2">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="action" value="update_stock">
                                <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                <input type="number" name="stock_quantity" value="<?= $item['stock_quantity'] ?>" min="0" class="w-20 px-2 py-1 border rounded dark:bg-slate-900 dark:border-gray-600 outline-none text-center">
                                <button type="submit" class="bg-primary text-white px-3 py-1 rounded font-bold hover:bg-primary-hover transition-colors text-sm">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if(empty($inventory)): ?>
                    <tr><td colspan="5" class="p-8 text-center text-gray-500">No products found in inventory.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
