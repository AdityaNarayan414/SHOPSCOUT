<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// Admin Dashboard Metrics
$metrics = [
    'users' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn(),
    'shops' => $pdo->query("SELECT COUNT(*) FROM shops")->fetchColumn(),
    'orders' => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'revenue' => $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status = 'Delivered'")->fetchColumn() ?? 0
];

// Top Shops by Order Volume
$stmtTopShops = $pdo->query("
    SELECT s.name, COUNT(o.id) as order_count, SUM(o.total_amount) as revenue
    FROM shops s
    LEFT JOIN orders o ON s.id = o.shop_id
    GROUP BY s.id
    ORDER BY order_count DESC
    LIMIT 5
");
$topShops = $stmtTopShops->fetchAll(PDO::FETCH_ASSOC);

// Chart Data (Platform Revenue Last 6 Months)
$stmtChart = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%b') as month, SUM(total_amount) as revenue 
    FROM orders 
    WHERE status = 'Delivered' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY created_at ASC
");
$chart_data = $stmtChart->fetchAll(PDO::FETCH_ASSOC);
$months = [];
$revenues = [];
foreach ($chart_data as $row) {
    $months[] = $row['month'];
    $revenues[] = $row['revenue'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShopScout Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #F8FAFC; }
    </style>
</head>
<body class="text-gray-900 flex h-screen overflow-hidden">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col transition-all duration-300">
        <div class="h-16 flex items-center px-6 border-b border-slate-800">
            <a href="../index.php" class="text-xl font-bold flex items-center gap-2 text-white hover:text-indigo-400">
                <i class="fa-solid fa-store"></i> ShopScout <span class="text-xs bg-red-500 px-2 py-0.5 rounded-full ml-1">ADMIN</span>
            </a>
        </div>
        <div class="flex-1 overflow-y-auto py-4">
            <nav class="space-y-1 px-3">
                <a href="#" class="flex items-center px-3 py-2.5 bg-indigo-600 rounded-lg text-white font-medium">
                    <i class="fa-solid fa-gauge-high w-6 text-indigo-200"></i> Dashboard
                </a>
                <a href="#" class="flex items-center px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white font-medium transition-colors">
                    <i class="fa-solid fa-users w-6 text-slate-400"></i> Users
                </a>
                <a href="#" class="flex items-center px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white font-medium transition-colors">
                    <i class="fa-solid fa-shop w-6 text-slate-400"></i> Shops
                </a>
                <a href="#" class="flex items-center px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white font-medium transition-colors">
                    <i class="fa-solid fa-box-open w-6 text-slate-400"></i> Orders
                </a>
                <a href="#" class="flex items-center px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white font-medium transition-colors">
                    <i class="fa-solid fa-flag w-6 text-slate-400"></i> Reports
                </a>
            </nav>
        </div>
        <div class="p-4 border-t border-slate-800">
            <a href="../logout.php" class="flex items-center px-3 py-2 rounded-lg text-red-400 hover:bg-slate-800 transition-colors">
                <i class="fa-solid fa-sign-out-alt w-6"></i> Logout
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-10">
            <h1 class="text-2xl font-bold text-slate-800">Platform Overview</h1>
            <div class="flex items-center gap-4">
                <button class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-bell text-xl"></i></button>
                <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold">A</div>
            </div>
        </header>

        <div class="p-8">
            <!-- Metric Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center">
                    <div class="w-12 h-12 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xl mr-4">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500">Total Users</p>
                        <p class="text-2xl font-bold text-gray-900"><?= number_format($metrics['users']) ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center">
                    <div class="w-12 h-12 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-xl mr-4">
                        <i class="fa-solid fa-store"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500">Active Shops</p>
                        <p class="text-2xl font-bold text-gray-900"><?= number_format($metrics['shops']) ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center">
                    <div class="w-12 h-12 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center text-xl mr-4">
                        <i class="fa-solid fa-box"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500">Total Orders</p>
                        <p class="text-2xl font-bold text-gray-900"><?= number_format($metrics['orders']) ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center">
                    <div class="w-12 h-12 rounded-lg bg-green-50 text-green-600 flex items-center justify-center text-xl mr-4">
                        <i class="fa-solid fa-indian-rupee-sign"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500">Platform Revenue</p>
                        <p class="text-2xl font-bold text-gray-900">₹<?= number_format($metrics['revenue']) ?></p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Revenue Chart -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-lg font-bold text-slate-800 mb-6">Revenue Growth</h2>
                    <div class="h-72">
                        <canvas id="adminChart"></canvas>
                    </div>
                </div>

                <!-- Top Shops List -->
                <div class="lg:col-span-1 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-lg font-bold text-slate-800 mb-6">Top Performing Shops</h2>
                    <ul class="space-y-4">
                        <?php foreach($topShops as $index => $shop): ?>
                            <li class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center text-xs font-bold">
                                        #<?= $index + 1 ?>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-900 line-clamp-1"><?= htmlspecialchars($shop['name']) ?></p>
                                        <p class="text-xs text-gray-500"><?= number_format($shop['order_count']) ?> orders</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-green-600">₹<?= number_format($shop['revenue'] ?? 0) ?></p>
                                </div>
                            </li>
                        <?php endforeach; ?>
                        <?php if(empty($topShops)): ?>
                            <li class="text-gray-500 text-sm">No shop data available yet.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            
            <!-- AI Demand Heatmap (Simulated text for admin) -->
            <div class="mt-8 bg-gradient-to-r from-indigo-600 to-purple-600 rounded-xl shadow-sm p-6 text-white">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-lg font-bold mb-2 flex items-center gap-2">
                            <i class="fa-solid fa-map"></i> Global Demand Heatmap Insights
                        </h2>
                        <p class="text-indigo-100 max-w-2xl text-sm">Our AI systems have detected a 120% spike in search queries for "Umbrellas" and "Raincoats" in Sector 42. Consider notifying local shops to update inventory.</p>
                    </div>
                    <button class="bg-white text-indigo-600 px-4 py-2 rounded-lg font-medium text-sm hover:bg-gray-50 transition-colors shadow-sm">Send Bulk Alert</button>
                </div>
            </div>

        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('adminChart').getContext('2d');
            
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($months) ?>,
                    datasets: [{
                        label: 'Gross Platform Revenue (₹)',
                        data: <?= json_encode($revenues) ?>,
                        backgroundColor: '#4F46E5', // Indigo 600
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
                            grid: { color: 'rgba(0,0,0,0.05)' },
                        },
                        x: {
                            grid: { display: false },
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>
