<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/security.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'shopkeeper') {
    header("Location: " . BASE_URL . "login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShopScout Seller Central</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#1e3a8a', // Darker blue for business feel
                        'primary-hover': '#1e40af',
                        accent: '#F59E0B'
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100 text-gray-900 dark:bg-slate-900 dark:text-gray-100 flex h-screen overflow-hidden font-sans">

    <!-- Desktop Sidebar -->
    <aside class="w-64 bg-slate-800 text-white flex flex-col h-full shadow-2xl hidden md:flex flex-shrink-0 relative z-20">
        <div class="p-6 border-b border-slate-700 flex items-center gap-3">
            <i class="fa-solid fa-store text-2xl text-accent"></i>
            <h1 class="text-xl font-bold tracking-wide">Seller Central</h1>
        </div>
        
        <div class="px-6 py-4 border-b border-slate-700">
            <p class="text-xs text-slate-400 font-medium uppercase tracking-wider mb-1">Logged in as</p>
            <p class="font-bold truncate"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Shopkeeper') ?></p>
        </div>

        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
            <?php
            $current_page = basename($_SERVER['PHP_SELF']);
            $nav_items = [
                ['url' => 'dashboard.php', 'icon' => 'fa-chart-pie', 'label' => 'Dashboard'],
                ['url' => 'orders.php', 'icon' => 'fa-box-open', 'label' => 'Orders'],
                ['url' => 'products.php', 'icon' => 'fa-tags', 'label' => 'Products'],
                ['url' => 'inventory.php', 'icon' => 'fa-warehouse', 'label' => 'Inventory'],
                ['url' => 'chats.php', 'icon' => 'fa-comments', 'label' => 'Customer Chats'],
                ['url' => 'analytics.php', 'icon' => 'fa-chart-line', 'label' => 'Analytics'],
                ['url' => 'promotions.php', 'icon' => 'fa-bullhorn', 'label' => 'Promotions'],
                ['url' => 'payments.php', 'icon' => 'fa-wallet', 'label' => 'Payments'],
                ['url' => 'store.php', 'icon' => 'fa-gear', 'label' => 'Store Settings'],
            ];

            foreach ($nav_items as $item) {
                $active = ($current_page === $item['url']) ? 'bg-primary text-white shadow-md' : 'text-slate-300 hover:bg-slate-700 hover:text-white';
                echo '<a href="' . $item['url'] . '" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-all ' . $active . '">
                        <i class="fa-solid ' . $item['icon'] . ' w-5 text-center"></i>
                        <span class="font-medium">' . $item['label'] . '</span>
                      </a>';
            }
            ?>
        </nav>

        <div class="p-4 border-t border-slate-700">
            <a href="<?= BASE_URL ?>logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-red-400 hover:bg-red-900/30 hover:text-red-300 transition-colors w-full font-medium">
                <i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> Logout
            </a>
        </div>
    </aside>

    <!-- Mobile Header -->
    <header class="md:hidden bg-slate-800 text-white p-4 flex justify-between items-center fixed top-0 w-full z-50 shadow-md">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-store text-accent"></i>
            <h1 class="text-lg font-bold">Seller Central</h1>
        </div>
        <button id="mobileMenuBtn" class="text-slate-300 hover:text-white text-2xl">
            <i class="fa-solid fa-bars"></i>
        </button>
    </header>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col h-full overflow-hidden relative pt-16 md:pt-0">
        <!-- Topbar for extra actions (Desktop) -->
        <div class="h-16 bg-white dark:bg-slate-800 border-b border-gray-200 dark:border-slate-700 flex justify-between items-center px-6 hidden md:flex z-10 shadow-sm">
            <div class="flex items-center gap-4">
                <button class="text-gray-500 hover:text-primary transition-colors">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
                <div class="relative">
                    <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" placeholder="Search orders, products..." class="pl-10 pr-4 py-2 border border-gray-300 dark:border-slate-600 rounded-full bg-gray-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary text-sm w-64">
                </div>
            </div>
            <div class="flex items-center gap-5">
                <button id="themeToggle" class="text-gray-500 dark:text-gray-400 hover:text-primary transition-colors w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 dark:bg-slate-700">
                    <i class="fa-solid fa-moon dark:hidden"></i>
                    <i class="fa-solid fa-sun hidden dark:block"></i>
                </button>
                <a href="notifications.php" class="text-gray-500 hover:text-primary transition-colors relative">
                    <i class="fa-solid fa-bell text-xl"></i>
                    <span class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 text-white text-[10px] font-bold flex items-center justify-center rounded-full">3</span>
                </a>
                <div class="flex items-center gap-2 border-l border-gray-200 dark:border-slate-700 pl-5">
                    <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center text-white font-bold">
                        <?= strtoupper(substr($_SESSION['user_name'] ?? 'S', 0, 1)) ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Scrollable Area -->
        <main class="flex-1 overflow-y-auto bg-gray-50 dark:bg-slate-900 p-4 md:p-8">
