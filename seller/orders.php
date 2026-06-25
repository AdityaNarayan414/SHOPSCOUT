<?php
require_once '../includes/db.php';
require_once '../includes/security.php';
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "shopkeeper") { header("Location: ../login.php"); exit; }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'shopkeeper') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get Shop ID
$stmt = $pdo->prepare("SELECT id FROM shops WHERE owner_id = ?");
$stmt->execute([$user_id]);
$shop = $stmt->fetch();

if (!$shop) {
    header("Location: profile.php");
    exit;
}
$shop_id = $shop['id'];

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    enforce_csrf();
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];
    
    // Verify order belongs to shop
    $stmtCheck = $pdo->prepare("SELECT user_id FROM orders WHERE id = ? AND shop_id = ?");
    $stmtCheck->execute([$order_id, $shop_id]);
    $orderData = $stmtCheck->fetch();
    
    if ($orderData) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $order_id]);
        
        // Notify Customer
        $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
        $stmtNotif->execute([$orderData['user_id'], "Order Update", "Your order #$order_id is now $new_status.", "order"]);
    }
    
    header("Location: shop_orders.php");
    exit;
}

// Fetch all orders for this shop
$stmt = $pdo->prepare("
    SELECT o.*, u.name as customer_name, u.phone as customer_phone, p.payment_method, p.payment_status 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.shop_id = ? 
    ORDER BY o.created_at DESC
");
$stmt->execute([$shop_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$status_options = ['Pending', 'Accepted', 'Packed', 'Shipped', 'Out For Delivery', 'Delivered', 'Cancelled'];

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 animate-fade-in mb-20">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
                <i class="fa-solid fa-clipboard-list text-primary"></i> Order Management
            </h1>
            <p class="text-gray-500 dark:text-gray-400 mt-2">Manage customer orders and update tracking status.</p>
        </div>
        <a href="dashboard.php" class="bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-gray-300 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
            Back to Dashboard
        </a>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-700/50 border-b border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 text-sm uppercase tracking-wider">
                        <th class="p-4 font-bold">Order Details</th>
                        <th class="p-4 font-bold">Customer</th>
                        <th class="p-4 font-bold">Items</th>
                        <th class="p-4 font-bold">Payment</th>
                        <th class="p-4 font-bold">Status Update</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    <?php foreach($orders as $order): ?>
                        <?php
                            $stmtItems = $pdo->prepare("SELECT oi.quantity, p.title FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
                            $stmtItems->execute([$order['id']]);
                            $items = $stmtItems->fetchAll();
                        ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/30 transition-colors">
                            <td class="p-4 align-top">
                                <p class="font-bold text-gray-900 dark:text-white">#<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></p>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1"><?= date('M d, g:i A', strtotime($order['created_at'])) ?></p>
                                <p class="text-primary font-bold mt-2">₹<?= number_format($order['total_amount'], 2) ?></p>
                            </td>
                            <td class="p-4 align-top">
                                <p class="font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($order['customer_name']) ?></p>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1"><i class="fa-solid fa-phone mr-1"></i> <?= htmlspecialchars($order['customer_phone'] ?? 'N/A') ?></p>
                                <p class="text-xs text-gray-500 dark:text-gray-500 mt-2 max-w-[200px] bg-gray-100 dark:bg-slate-900 p-2 rounded line-clamp-3">
                                    <i class="fa-solid fa-location-dot mr-1 text-gray-400"></i> <?= htmlspecialchars($order['delivery_address']) ?>
                                </p>
                            </td>
                            <td class="p-4 align-top">
                                <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-1">
                                    <?php foreach($items as $i): ?>
                                        <li class="line-clamp-1 border-b border-gray-100 dark:border-gray-700 pb-1 mb-1">
                                            <span class="font-bold text-gray-900 dark:text-white mr-1"><?= $i['quantity'] ?>x</span> <?= htmlspecialchars($i['title']) ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td class="p-4 align-top">
                                <div class="inline-block px-2 py-1 rounded text-xs font-bold bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-gray-300 mb-2">
                                    <?= htmlspecialchars($order['payment_method']) ?>
                                </div>
                                <div>
                                    <?php if($order['payment_status'] === 'Completed'): ?>
                                        <span class="text-green-500 text-sm font-bold"><i class="fa-solid fa-circle-check mr-1"></i> Paid</span>
                                    <?php else: ?>
                                        <span class="text-orange-500 text-sm font-bold"><i class="fa-solid fa-clock mr-1"></i> Pending</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="p-4 align-top">
                                <form action="orders.php" method="POST" class="flex flex-col gap-2">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <select name="status" class="bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 text-gray-900 dark:text-white text-sm rounded-lg focus:ring-primary focus:border-primary block w-full p-2.5 outline-none">
                                        <?php foreach($status_options as $opt): ?>
                                            <option value="<?= $opt ?>" <?= $order['status'] === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="update_status" class="bg-primary hover:bg-primary-hover text-white text-xs font-bold py-2 px-3 rounded-lg transition-colors w-full text-center">
                                        Update & Notify
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if(empty($orders)): ?>
                        <tr>
                            <td colspan="5" class="p-8 text-center text-gray-500 dark:text-gray-400">
                                <div class="text-4xl mb-2"><i class="fa-solid fa-clipboard-check"></i></div>
                                No orders received yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
