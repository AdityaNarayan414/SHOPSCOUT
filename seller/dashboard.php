<?php
require_once '../includes/db.php';
require_once '../includes/security.php';
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "shopkeeper") { header("Location: ../login.php"); exit; }

$user_id = $_SESSION['user_id'];

// Check if shop is setup
$stmt = $pdo->prepare("SELECT * FROM shops WHERE owner_id = ?");
$stmt->execute([$user_id]);
$shop = $stmt->fetch();

if (!$shop) {
    header("Location: shop_setup.php");
    exit;
}
$shop_id = $shop['id'];

// Analytics Data (Simulated for Demo or pulled from DB if exists)
$stmtRevenue = $pdo->prepare("SELECT SUM(total_amount) as revenue, COUNT(id) as total_orders FROM orders WHERE shop_id = ? AND status != 'Cancelled'");
$stmtRevenue->execute([$shop_id]);
$stats = $stmtRevenue->fetch();

$stmtProducts = $pdo->prepare("SELECT COUNT(id) as active_products FROM products WHERE shop_id = ? AND availability = 1");
$stmtProducts->execute([$shop_id]);
$active_products = $stmtProducts->fetchColumn();

// 7-day Sales Chart
$stmtChart = $pdo->prepare("
    SELECT DATE(created_at) as date, SUM(total_amount) as daily_sales 
    FROM orders 
    WHERE shop_id = ? AND status != 'Cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");
$stmtChart->execute([$shop_id]);
$sales_data = $stmtChart->fetchAll(PDO::FETCH_ASSOC);

// Fill missing days with 0 for the last 7 days
$dates = [];
$sales = [];
for($i=6; $i>=0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $dates[] = date('D', strtotime($d)); // Mon, Tue, etc.
    
    $found = false;
    foreach($sales_data as $row) {
        if($row['date'] == $d) {
            $sales[] = $row['daily_sales'];
            $found = true;
            break;
        }
    }
    if(!$found) $sales[] = 0;
}

// Low Stock Alerts
$stmtLowStock = $pdo->prepare("
    SELECT p.id, p.title, i.stock_quantity 
    FROM products p 
    JOIN inventory i ON p.id = i.product_id 
    WHERE p.shop_id = ? AND i.stock_quantity < 10
    ORDER BY i.stock_quantity ASC LIMIT 5
");
$stmtLowStock->execute([$shop_id]);
$low_stock_items = $stmtLowStock->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<div class="animate-fade-in">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
                Overview
            </h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Here's what's happening at <?= htmlspecialchars($shop['name']) ?> today.</p>
        </div>
        <div class="flex gap-2">
            <a href="products.php" class="bg-indigo-50 dark:bg-slate-800 text-primary dark:text-indigo-300 px-4 py-2 rounded-lg font-medium hover:bg-indigo-100 dark:hover:bg-slate-700 transition-colors hidden sm:inline-block border border-indigo-100 dark:border-slate-700 shadow-sm">
                <i class="fa-solid fa-plus mr-1"></i> Add Product
            </a>
            <a href="orders.php" class="bg-primary hover:bg-primary-hover text-white px-4 py-2 rounded-lg font-medium transition-colors shadow-sm">
                View Orders
            </a>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 p-6 flex flex-col justify-between">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <p class="text-sm font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total Revenue</p>
                    <p class="text-3xl font-black text-gray-900 dark:text-white mt-1">₹<?= number_format($stats['revenue'] ?? 0, 2) ?></p>
                </div>
                <div class="w-12 h-12 rounded-lg bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-indian-rupee-sign"></i>
                </div>
            </div>
            <p class="text-sm text-green-600 font-medium"><i class="fa-solid fa-arrow-trend-up mr-1"></i> +12.5% from last week</p>
        </div>
        
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 p-6 flex flex-col justify-between">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <p class="text-sm font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total Orders</p>
                    <p class="text-3xl font-black text-gray-900 dark:text-white mt-1"><?= $stats['total_orders'] ?? 0 ?></p>
                </div>
                <div class="w-12 h-12 rounded-lg bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-box-open"></i>
                </div>
            </div>
            <p class="text-sm text-blue-600 font-medium"><i class="fa-solid fa-arrow-trend-up mr-1"></i> +5 new today</p>
        </div>
        
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 p-6 flex flex-col justify-between">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <p class="text-sm font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Active Products</p>
                    <p class="text-3xl font-black text-gray-900 dark:text-white mt-1"><?= $active_products ?></p>
                </div>
                <div class="w-12 h-12 rounded-lg bg-purple-100 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-tags"></i>
                </div>
            </div>
            <a href="products.php" class="text-sm text-purple-600 font-medium hover:underline">Manage Catalog &rarr;</a>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 p-6 flex flex-col justify-between">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <p class="text-sm font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Customers</p>
                    <p class="text-3xl font-black text-gray-900 dark:text-white mt-1">24</p> <!-- Simulated -->
                </div>
                <div class="w-12 h-12 rounded-lg bg-orange-100 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
            <p class="text-sm text-gray-500 font-medium">Unique buyers</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Sales Chart -->
        <div class="lg:col-span-2 bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">Revenue Analytics</h2>
                <select class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-sm rounded-lg px-3 py-1 outline-none">
                    <option>Last 7 Days</option>
                    <option>This Month</option>
                    <option>This Year</option>
                </select>
            </div>
            <div class="h-64">
                <canvas id="salesChart"></canvas>
            </div>
        </div>

        <!-- Smart Inventory Prediction & Low Stock -->
        <div class="lg:col-span-1 space-y-6">
            
            <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-red-200 dark:border-red-900/30 p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center text-red-500">
                    <i class="fa-solid fa-bell mr-2"></i> Low Stock Alerts
                </h3>
                <?php if(count($low_stock_items) > 0): ?>
                    <ul class="space-y-3">
                        <?php foreach($low_stock_items as $item): ?>
                            <li class="flex justify-between items-center bg-red-50 dark:bg-red-900/10 p-3 rounded-lg border border-red-100 dark:border-red-900/30">
                                <div>
                                    <p class="font-medium text-gray-900 dark:text-white text-sm line-clamp-1"><?= htmlspecialchars($item['title']) ?></p>
                                    <p class="text-xs text-red-600 dark:text-red-400 mt-1">Only <?= $item['stock_quantity'] ?> left</p>
                                </div>
                                <a href="inventory.php?product_id=<?= $item['id'] ?>" class="text-xs bg-red-100 dark:bg-red-900/50 text-red-700 dark:text-red-300 px-3 py-1.5 rounded-md font-bold hover:bg-red-200 transition-colors">Restock</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="text-center py-6">
                        <div class="w-12 h-12 rounded-full bg-green-100 text-green-500 flex items-center justify-center mx-auto mb-3 text-xl"><i class="fa-solid fa-check"></i></div>
                        <p class="text-sm text-gray-600 dark:text-gray-400 font-medium">All inventory levels are healthy.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Demand Heatmap Insight (Simulated AI) -->
            <div class="bg-gradient-to-br from-indigo-900 to-slate-900 rounded-xl shadow-sm border border-indigo-800 p-6 text-white relative overflow-hidden">
                <div class="absolute -right-10 -top-10 text-indigo-800/30 text-9xl"><i class="fa-solid fa-brain"></i></div>
                <h3 class="text-lg font-bold mb-4 relative z-10 flex items-center gap-2">
                    <i class="fa-solid fa-wand-magic-sparkles text-accent"></i> AI Business Insights
                </h3>
                <div class="relative z-10 space-y-3 text-sm text-indigo-100">
                    <div class="bg-white/10 p-3 rounded-lg backdrop-blur-sm border border-white/5">
                        <span class="block text-accent font-bold mb-1">Trending Near You</span>
                        Searches for "Wireless Earbuds" have increased by 40% in your 5km radius over the last 48 hours.
                    </div>
                    <div class="bg-white/10 p-3 rounded-lg backdrop-blur-sm border border-white/5">
                        <span class="block text-accent font-bold mb-1">Stock Prediction</span>
                        Based on current sales velocity, your most popular product will run out in 3 days.
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('salesChart').getContext('2d');
    const isDark = document.documentElement.classList.contains('dark');
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($dates) ?>,
            datasets: [{
                label: 'Revenue (₹)',
                data: <?= json_encode($sales) ?>,
                borderColor: '#1e3a8a',
                backgroundColor: 'rgba(30, 58, 138, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#1e3a8a',
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)' },
                    ticks: { color: isDark ? '#9ca3af' : '#6b7280' }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: isDark ? '#9ca3af' : '#6b7280' }
                }
            }
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
