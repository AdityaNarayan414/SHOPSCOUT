<?php
require_once '../includes/db.php';
require_once '../includes/security.php';
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "shopkeeper") { header("Location: ../login.php"); exit; }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'shopkeeper') {
    header("Location: ../login.php");
    exit;
}

// Get Shop ID
$stmt = $pdo->prepare("SELECT id FROM shops WHERE owner_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$shop = $stmt->fetch();
if (!$shop) { header("Location: shop_setup.php"); exit; }
$shop_id = $shop['id'];

$error = '';
$success = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforce_csrf();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $title = trim($_POST['title']);
        $cat_id = $_POST['category_id'];
        $price = $_POST['price'];
        $desc = trim($_POST['description']);
        $stock = (int)$_POST['stock'];
        $image = trim($_POST['image_url']);
        
        if($action === 'add') {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("INSERT INTO products (shop_id, category_id, title, description, price) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$shop_id, $cat_id, $title, $desc, $price]);
                $pid = $pdo->lastInsertId();
                
                $stmtInv = $pdo->prepare("INSERT INTO inventory (product_id, stock_quantity) VALUES (?, ?)");
                $stmtInv->execute([$pid, $stock]);
                
                if(!empty($image)) {
                    $stmtImg = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");
                    $stmtImg->execute([$pid, $image]);
                }
                $pdo->commit();
                $success = "Product added successfully.";
            } catch(Exception $e) {
                $pdo->rollBack();
                $error = "Failed to add product: " . $e->getMessage();
            }
        } else {
            // Edit
            $pid = $_POST['product_id'];
            $stmt = $pdo->prepare("UPDATE products SET category_id=?, title=?, description=?, price=? WHERE id=? AND shop_id=?");
            $stmt->execute([$cat_id, $title, $desc, $price, $pid, $shop_id]);
            
            $stmtInv = $pdo->prepare("UPDATE inventory SET stock_quantity=? WHERE product_id=?");
            $stmtInv->execute([$stock, $pid]);
            
            if(!empty($image)) {
                $pdo->prepare("DELETE FROM product_images WHERE product_id=?")->execute([$pid]);
                $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)")->execute([$pid, $image]);
            }
            $success = "Product updated.";
        }
    } elseif ($action === 'delete') {
        $pid = $_POST['product_id'];
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND shop_id = ?");
        $stmt->execute([$pid, $shop_id]);
        $success = "Product deleted.";
    }
}

// Fetch Products
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, i.stock_quantity, 
    (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN inventory i ON p.id = i.product_id
    WHERE p.shop_id = ? 
    ORDER BY p.id DESC
");
$stmt->execute([$shop_id]);
$products = $stmt->fetchAll();

// Fetch categories for form
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 mb-20 animate-fade-in">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
                <i class="fa-solid fa-boxes-packing text-primary"></i> Inventory Management
            </h1>
        </div>
        <a href="dashboard.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-medium">Dashboard</a>
    </div>

    <?php if ($success): ?><div class="bg-green-50 text-green-600 p-4 rounded-xl mb-6 font-bold"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="bg-red-50 text-red-600 p-4 rounded-xl mb-6 font-bold"><?= $error ?></div><?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Add/Edit Form -->
        <div class="lg:col-span-1">
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-sm border border-gray-200 dark:border-gray-700 sticky top-24">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-6">Add New Product</h3>
                <form action="products.php" method="POST" class="space-y-4">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="add">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Title</label>
                        <input type="text" name="title" required class="w-full mt-1 px-3 py-2 border rounded-lg dark:bg-slate-900 dark:border-gray-600 outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Price (₹)</label>
                            <input type="number" step="0.01" name="price" required class="w-full mt-1 px-3 py-2 border rounded-lg dark:bg-slate-900 dark:border-gray-600 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Stock Qty</label>
                            <input type="number" name="stock" required class="w-full mt-1 px-3 py-2 border rounded-lg dark:bg-slate-900 dark:border-gray-600 outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Category</label>
                        <select name="category_id" class="w-full mt-1 px-3 py-2 border rounded-lg dark:bg-slate-900 dark:border-gray-600 outline-none">
                            <?php foreach($categories as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= $c['name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Image URL</label>
                        <input type="url" name="image_url" class="w-full mt-1 px-3 py-2 border rounded-lg dark:bg-slate-900 dark:border-gray-600 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Description</label>
                        <textarea name="description" rows="3" class="w-full mt-1 px-3 py-2 border rounded-lg dark:bg-slate-900 dark:border-gray-600 outline-none"></textarea>
                    </div>
                    
                    <button type="submit" class="w-full bg-primary text-white font-bold py-3 rounded-xl hover:bg-primary-hover transition-colors">Save Product</button>
                </form>
            </div>
        </div>

        <!-- Product List -->
        <div class="lg:col-span-2">
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 dark:bg-slate-700 text-gray-500 dark:text-gray-400 text-sm">
                        <tr>
                            <th class="p-4">Product</th>
                            <th class="p-4">Price / Stock</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach($products as $p): ?>
                            <tr>
                                <td class="p-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 bg-gray-100 rounded overflow-hidden">
                                            <?php if($p['image_url']) echo "<img src='{$p['image_url']}' class='w-full h-full object-cover'>"; ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($p['title']) ?></p>
                                            <p class="text-xs text-primary"><?= htmlspecialchars($p['category_name']) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4">
                                    <p class="font-bold">₹<?= number_format($p['price'], 2) ?></p>
                                    <p class="text-xs <?= $p['stock_quantity'] < 5 ? 'text-red-500 font-bold' : 'text-gray-500' ?>"><?= $p['stock_quantity'] ?> in stock</p>
                                </td>
                                <td class="p-4 text-right">
                                    <form action="products.php" method="POST" onsubmit="return confirm('Delete this product?');">
                                        <?php csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                        <button type="submit" class="text-red-500 hover:bg-red-50 p-2 rounded"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if(empty($products)) echo "<tr><td colspan='3' class='p-8 text-center text-gray-500'>No products added yet.</td></tr>"; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
