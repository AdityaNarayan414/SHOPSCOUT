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

// Fetch payments specifically for this shop's orders
$stmt = $pdo->prepare("
    SELECT ph.*, o.total_amount 
    FROM payment_history ph
    JOIN orders o ON ph.order_id = o.id
    WHERE o.shop_id = ?
    ORDER BY ph.created_at DESC
");
$stmt->execute([$shop_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 mb-20 animate-fade-in">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
                <i class="fa-solid fa-wallet text-primary"></i> Payments & Settlements
            </h1>
            <p class="text-gray-500 mt-2">Track your revenue and payment settlements.</p>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-50 dark:bg-slate-700 text-gray-500 dark:text-gray-400 text-sm">
                <tr>
                    <th class="p-4">Transaction ID</th>
                    <th class="p-4">Order ID</th>
                    <th class="p-4">Amount</th>
                    <th class="p-4">Method</th>
                    <th class="p-4">Status</th>
                    <th class="p-4">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                <?php foreach($payments as $payment): ?>
                    <tr>
                        <td class="p-4 font-mono text-sm text-gray-900 dark:text-white"><?= htmlspecialchars($payment['transaction_id']) ?></td>
                        <td class="p-4 text-primary font-bold">#<?= htmlspecialchars($payment['order_id']) ?></td>
                        <td class="p-4 font-bold">₹<?= number_format($payment['amount'], 2) ?></td>
                        <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?= htmlspecialchars($payment['payment_method']) ?></td>
                        <td class="p-4">
                            <?php if($payment['status'] === 'Completed'): ?>
                                <span class="bg-green-100 text-green-800 text-xs font-bold px-2 py-1 rounded-full"><i class="fa-solid fa-check mr-1"></i> Completed</span>
                            <?php else: ?>
                                <span class="bg-yellow-100 text-yellow-800 text-xs font-bold px-2 py-1 rounded-full"><i class="fa-solid fa-clock mr-1"></i> Pending</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-4 text-sm text-gray-500"><?= date('M j, Y g:i A', strtotime($payment['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if(empty($payments)): ?>
                    <tr><td colspan="6" class="p-8 text-center text-gray-500">No payment history found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
