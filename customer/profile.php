<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user profile
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Customer Analytics Dashboard
// 1. Total Orders & Spending
$stmtStats = $pdo->prepare("SELECT COUNT(*) as total_orders, SUM(total_amount) as total_spent FROM orders WHERE user_id = ? AND status != 'Cancelled'");
$stmtStats->execute([$user_id]);
$stats = $stmtStats->fetch();

// 2. Monthly Spending Data (For Chart.js)
$stmtChart = $pdo->prepare("
    SELECT DATE_FORMAT(created_at, '%b') as month, SUM(total_amount) as spent 
    FROM orders 
    WHERE user_id = ? AND status != 'Cancelled' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY created_at ASC
");
$stmtChart->execute([$user_id]);
$chart_data = $stmtChart->fetchAll(PDO::FETCH_ASSOC);

$months = [];
$spending = [];
foreach ($chart_data as $row) {
    $months[] = $row['month'];
    $spending[] = $row['spent'];
}

// 3. Saved Locations
$stmtLoc = $pdo->prepare("SELECT * FROM locations WHERE user_id = ?");
$stmtLoc->execute([$user_id]);
$locations = $stmtLoc->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 animate-fade-in mb-20">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
            <i class="fa-solid fa-user-circle text-primary"></i> My Profile
        </h1>
        <p class="text-gray-500 dark:text-gray-400 mt-2">Manage your account and view your shopping analytics.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Profile Details -->
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex items-center gap-4 mb-6 pb-6 border-b border-gray-100 dark:border-gray-700">
                    <div class="w-16 h-16 rounded-full bg-gradient-to-br from-indigo-100 to-purple-100 text-primary flex items-center justify-center text-2xl font-bold">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($user['name']) ?></h2>
                        <span class="text-xs font-bold uppercase tracking-wider text-primary bg-indigo-50 dark:bg-slate-700 px-2 py-0.5 rounded"><?= htmlspecialchars($user['role']) ?></span>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="text-xs text-gray-500 dark:text-gray-400 font-bold uppercase">Email</label>
                        <p class="text-sm font-medium text-gray-900 dark:text-white"><?= htmlspecialchars($user['email']) ?></p>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 dark:text-gray-400 font-bold uppercase">Phone</label>
                        <p class="text-sm font-medium text-gray-900 dark:text-white"><?= htmlspecialchars($user['phone'] ?? 'Not set') ?></p>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 dark:text-gray-400 font-bold uppercase">Default Address</label>
                        <p class="text-sm font-medium text-gray-900 dark:text-white line-clamp-2"><?= htmlspecialchars($user['address'] ?? 'Not set') ?></p>
                    </div>
                </div>
            </div>

            <!-- Saved Locations -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-map-location-dot text-gray-400"></i> Saved Locations
                </h3>
                <?php if(count($locations) > 0): ?>
                    <ul class="space-y-3">
                        <?php foreach($locations as $loc): ?>
                            <li class="flex items-start gap-3 p-3 bg-gray-50 dark:bg-slate-900 rounded-lg">
                                <i class="fa-solid fa-location-dot text-primary mt-1"></i>
                                <div>
                                    <p class="text-sm font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($loc['label']) ?></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?= htmlspecialchars($loc['address']) ?></p>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-sm text-gray-500">No saved locations. Add them in the <a href="location.php" class="text-primary hover:underline">location page</a>.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Analytics Dashboard -->
        <div class="lg:col-span-2 space-y-6">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Customer Analytics</h2>
            
            <div class="grid grid-cols-2 gap-4 sm:gap-6">
                <div class="bg-gradient-to-br from-indigo-500 to-purple-600 rounded-2xl p-6 text-white shadow-md hover-scale">
                    <div class="flex justify-between items-start mb-4">
                        <div class="p-2 bg-white/20 rounded-lg"><i class="fa-solid fa-box-open text-xl"></i></div>
                    </div>
                    <p class="text-indigo-100 text-sm font-medium">Total Orders</p>
                    <h3 class="text-3xl font-black mt-1"><?= $stats['total_orders'] ?? 0 ?></h3>
                </div>

                <div class="bg-gradient-to-br from-green-500 to-teal-600 rounded-2xl p-6 text-white shadow-md hover-scale">
                    <div class="flex justify-between items-start mb-4">
                        <div class="p-2 bg-white/20 rounded-lg"><i class="fa-solid fa-indian-rupee-sign text-xl"></i></div>
                    </div>
                    <p class="text-green-100 text-sm font-medium">Total Spending</p>
                    <h3 class="text-3xl font-black mt-1">₹<?= number_format($stats['total_spent'] ?? 0, 2) ?></h3>
                </div>
            </div>

            <!-- Spending Trends Chart -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-6">Spending Trends (Last 6 Months)</h3>
                <?php if(empty($months)): ?>
                    <div class="text-center py-10 text-gray-500">Not enough data to display chart. Place some orders!</div>
                <?php else: ?>
                    <div class="h-64">
                        <canvas id="spendingChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Quick Actions -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <a href="my_orders.php" class="flex flex-col items-center justify-center p-4 bg-white dark:bg-slate-800 border border-gray-200 dark:border-gray-700 rounded-xl hover:border-primary transition-colors hover-scale">
                    <i class="fa-solid fa-boxes-stacked text-2xl text-primary mb-2"></i>
                    <span class="text-sm font-medium">My Orders</span>
                </a>
                <a href="wishlist.php" class="flex flex-col items-center justify-center p-4 bg-white dark:bg-slate-800 border border-gray-200 dark:border-gray-700 rounded-xl hover:border-primary transition-colors hover-scale">
                    <i class="fa-solid fa-heart text-2xl text-red-500 mb-2"></i>
                    <span class="text-sm font-medium">Wishlist</span>
                </a>
                <a href="notifications.php" class="flex flex-col items-center justify-center p-4 bg-white dark:bg-slate-800 border border-gray-200 dark:border-gray-700 rounded-xl hover:border-primary transition-colors hover-scale">
                    <i class="fa-solid fa-bell text-2xl text-yellow-500 mb-2"></i>
                    <span class="text-sm font-medium">Alerts</span>
                </a>
                <?php if($_SESSION['role'] === 'shopkeeper'): ?>
                <a href="dashboard.php" class="flex flex-col items-center justify-center p-4 bg-indigo-50 dark:bg-slate-700 border border-indigo-100 dark:border-gray-600 rounded-xl hover:border-primary transition-colors hover-scale">
                    <i class="fa-solid fa-store text-2xl text-primary mb-2"></i>
                    <span class="text-sm font-medium text-primary dark:text-indigo-300">Shop Panel</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if(!empty($months)): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('spendingChart').getContext('2d');
    const isDark = document.documentElement.classList.contains('dark');
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($months) ?>,
            datasets: [{
                label: 'Amount Spent (₹)',
                data: <?= json_encode($spending) ?>,
                backgroundColor: '#2563EB',
                borderRadius: 4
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
                    grid: { color: isDark ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.05)' },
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
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
