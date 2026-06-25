<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$order_ids = $_SESSION['last_orders'] ?? [];
if (empty($order_ids)) {
    header("Location: home.php");
    exit;
}

// Fetch order details for the receipt
$inClause = implode(',', array_fill(0, count($order_ids), '?'));
$stmt = $pdo->prepare("
    SELECT o.id, o.status, o.total_amount, s.name as shop_name, o.created_at, p.transaction_id, p.payment_method
    FROM orders o
    JOIN shops s ON o.shop_id = s.id
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.id IN ($inClause) AND o.user_id = ?
");
$params = $order_ids;
$params[] = $_SESSION['user_id'];
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16 text-center animate-fade-in mb-20">
    <div class="w-24 h-24 bg-green-100 dark:bg-green-900/30 text-green-500 rounded-full flex items-center justify-center text-5xl mx-auto mb-6 shadow-inner">
        <i class="fa-solid fa-check"></i>
    </div>
    
    <h1 class="text-4xl font-extrabold text-gray-900 dark:text-white mb-4">Order Placed Successfully!</h1>
    <p class="text-lg text-gray-500 dark:text-gray-400 mb-8">Thank you for shopping local. Your order has been sent to the shopkeeper(s).</p>
    
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-6 mb-8 inline-block text-left w-full max-w-2xl">
        <h3 class="font-bold text-gray-900 dark:text-white mb-4 border-b border-gray-100 dark:border-gray-700 pb-2">Order Details</h3>
        
        <div class="space-y-6">
            <?php foreach($orders as $order): ?>
                <div class="bg-gray-50 dark:bg-slate-900 rounded-xl p-4 border border-gray-100 dark:border-gray-700">
                    <div class="flex justify-between items-start mb-3">
                        <div>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">Order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></span>
                            <span class="block text-xs text-gray-500">Sold by: <?= htmlspecialchars($order['shop_name']) ?></span>
                            <?php if($order['transaction_id']): ?>
                                <span class="block text-xs text-indigo-600 dark:text-indigo-400 mt-1 font-mono"><i class="fa-solid fa-receipt mr-1"></i> TXN ID: <?= htmlspecialchars($order['transaction_id']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-right flex flex-col gap-2">
                            <span class="font-black text-gray-900 dark:text-white block">₹<?= number_format($order['total_amount'], 2) ?></span>
                            <a href="orders.php" class="text-xs bg-primary/10 text-primary font-bold px-3 py-1.5 rounded-lg hover:bg-primary hover:text-white transition-colors">
                                Track Order
                            </a>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between text-sm">
                        <div class="text-green-600 dark:text-green-400 font-medium">
                            <i class="fa-solid fa-truck-fast mr-2"></i> Expected Delivery: Today by 8:00 PM
                        </div>
                        <div class="text-gray-500 text-xs font-bold uppercase">
                            <?= htmlspecialchars($order['payment_method']) ?>
                        </div>
                    
                    <?php
                    // Fetch items for this order
                    $stmtItems = $pdo->prepare("SELECT oi.quantity, p.title FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
                    $stmtItems->execute([$order['id']]);
                    $items = $stmtItems->fetchAll();
                    ?>
                    <ul class="mt-3 space-y-1 text-xs text-gray-600 dark:text-gray-400 border-t border-gray-200 dark:border-gray-600 pt-2">
                        <?php foreach($items as $it): ?>
                            <li><?= $it['quantity'] ?>x <?= htmlspecialchars($it['title']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="flex flex-col sm:flex-row justify-center gap-4">
        <a href="orders.php" class="bg-gray-900 dark:bg-slate-700 hover:bg-gray-800 dark:hover:bg-slate-600 text-white font-bold py-3 px-8 rounded-xl shadow transition-colors">
            Track All Orders
        </a>
        <a href="home.php" class="bg-primary hover:bg-primary-hover text-white font-bold py-3 px-8 rounded-xl shadow transition-colors">
            Continue Shopping
        </a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
