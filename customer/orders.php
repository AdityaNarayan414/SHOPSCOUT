<?php
require_once '../includes/db.php';
require_once '../includes/security.php';
if (isset($_SESSION["role"]) && $_SESSION["role"] === "shopkeeper") { header("Location: ../seller/dashboard.php"); exit; }

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch all orders
$stmt = $pdo->prepare("
    SELECT o.*, s.name as shop_name, p.payment_method, p.payment_status 
    FROM orders o 
    JOIN shops s ON o.shop_id = s.id 
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.user_id = ? 
    ORDER BY o.created_at DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper for status timeline mapping
$status_steps = ['Pending', 'Accepted', 'Packed', 'Shipped', 'Out For Delivery', 'Delivered'];

require_once 'includes/header.php';
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 animate-fade-in mb-20">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
            <i class="fa-solid fa-box-open text-primary"></i> My Orders
        </h1>
        <p class="text-gray-500 dark:text-gray-400 mt-2">Track, return, or buy things again.</p>
    </div>

    <?php if (count($orders) > 0): ?>
        <div class="space-y-6">
            <?php foreach ($orders as $order): ?>
                <?php
                    // Fetch items for this order
                    $stmtItems = $pdo->prepare("
                        SELECT oi.*, p.title, 
                        (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url 
                        FROM order_items oi 
                        JOIN products p ON oi.product_id = p.id 
                        WHERE oi.order_id = ?
                    ");
                    $stmtItems->execute([$order['id']]);
                    $items = $stmtItems->fetchAll();
                    
                    $current_status_index = array_search($order['status'], $status_steps);
                    if ($current_status_index === false) $current_status_index = -1; // For cancelled
                ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
                    <!-- Order Header -->
                    <div class="bg-gray-50 dark:bg-slate-700 px-6 py-4 border-b border-gray-200 dark:border-gray-600 flex flex-wrap justify-between items-center gap-4 text-sm">
                        <div class="flex gap-8">
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 uppercase text-xs font-bold mb-1">Order Placed</p>
                                <p class="text-gray-900 dark:text-white font-medium"><?= date('d M Y', strtotime($order['created_at'])) ?></p>
                            </div>
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 uppercase text-xs font-bold mb-1">Total</p>
                                <p class="text-gray-900 dark:text-white font-medium">₹<?= number_format($order['total_amount'], 2) ?></p>
                            </div>
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 uppercase text-xs font-bold mb-1">Dispatching Shop</p>
                                <p class="text-primary font-medium hover:underline"><a href="shop.php?id=<?= $order['shop_id'] ?>"><?= htmlspecialchars($order['shop_name']) ?></a></p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-gray-500 dark:text-gray-400 uppercase text-xs font-bold mb-1">Order #</p>
                            <p class="text-gray-900 dark:text-white font-medium"><?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></p>
                        </div>
                    </div>

                    <div class="p-6">
                        <div class="flex flex-col lg:flex-row gap-8">
                            
                            <!-- Items List -->
                            <div class="flex-1 space-y-4">
                                <?php foreach($items as $item): ?>
                                    <div class="flex gap-4">
                                        <div class="w-20 h-20 bg-gray-100 dark:bg-slate-700 rounded-lg overflow-hidden flex-shrink-0 border border-gray-200 dark:border-gray-600">
                                            <?php if($item['image_url']): ?>
                                                <img src="<?= htmlspecialchars($item['image_url']) ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <div class="w-full h-full flex items-center justify-center text-gray-400"><i class="fa-solid fa-image"></i></div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-gray-900 dark:text-white line-clamp-2"><a href="product.php?id=<?= $item['product_id'] ?>" class="hover:text-primary transition-colors"><?= htmlspecialchars($item['title']) ?></a></h4>
                                            <p class="text-gray-500 text-sm mt-1">Qty: <?= $item['quantity'] ?> × ₹<?= number_format($item['price'], 2) ?></p>
                                            
                                            <?php if($order['status'] === 'Delivered'): ?>
                                                <a href="review.php?product_id=<?= $item['product_id'] ?>" class="inline-block mt-2 text-xs font-bold text-accent hover:text-yellow-600 transition-colors">
                                                    <i class="fa-solid fa-star"></i> Write a product review
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Tracking Timeline (Amazon Style) -->
                            <div class="lg:w-1/3 border-t lg:border-t-0 lg:border-l border-gray-200 dark:border-gray-700 pt-6 lg:pt-0 lg:pl-6">
                                <h3 class="font-bold text-gray-900 dark:text-white mb-4 text-lg">
                                    <?php if($order['status'] === 'Cancelled'): ?>
                                        <span class="text-red-500"><i class="fa-solid fa-circle-xmark mr-1"></i> Cancelled</span>
                                    <?php else: ?>
                                        Status: <span class="text-primary"><?= $order['status'] ?></span>
                                    <?php endif; ?>
                                </h3>
                                
                                <?php if($order['status'] !== 'Cancelled'): ?>
                                    <div class="relative">
                                        <!-- Vertical Line -->
                                        <div class="absolute left-3 top-2 bottom-2 w-0.5 bg-gray-200 dark:bg-slate-700 z-0"></div>
                                        
                                        <div class="space-y-6 relative z-10">
                                            <?php foreach($status_steps as $index => $step): ?>
                                                <?php 
                                                    $is_completed = $index <= $current_status_index;
                                                    $is_current = $index == $current_status_index;
                                                    
                                                    $dot_color = $is_completed ? 'bg-green-500 border-green-500' : 'bg-white dark:bg-slate-800 border-gray-300 dark:border-gray-600';
                                                    $text_color = $is_completed ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-500';
                                                    $font_weight = $is_current ? 'font-bold' : 'font-medium';
                                                ?>
                                                <div class="flex items-start gap-4">
                                                    <div class="w-6 h-6 rounded-full border-2 <?= $dot_color ?> flex items-center justify-center flex-shrink-0 mt-0.5 transition-colors">
                                                        <?php if($is_completed): ?>
                                                            <i class="fa-solid fa-check text-white text-[10px]"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <p class="<?= $text_color ?> <?= $font_weight ?> text-sm"><?= $step ?></p>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-20 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="w-24 h-24 bg-gray-100 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fa-solid fa-box-open text-4xl text-gray-400"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">No orders found</h3>
            <p class="text-gray-500 dark:text-gray-400 max-w-md mx-auto mb-8">You haven't placed any orders yet. Start exploring local shops!</p>
            <a href="search.php" class="inline-flex items-center justify-center px-6 py-3 border border-transparent text-base font-medium rounded-xl text-white bg-primary hover:bg-primary-hover transition-colors shadow-sm">
                Start Shopping
            </a>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
