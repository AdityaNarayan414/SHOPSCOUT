<?php
require_once '../includes/db.php';
require_once '../includes/security.php';
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "shopkeeper") { header("Location: " . BASE_URL . "login.php"); exit; }

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 mb-20 animate-fade-in">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
                <i class="fa-solid fa-bullhorn text-primary"></i> Promotions
            </h1>
            <p class="text-gray-500 mt-2">Manage discounts, coupons, and flash sales.</p>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-2xl p-12 text-center shadow-sm border border-gray-200 dark:border-gray-700">
        <div class="w-24 h-24 bg-indigo-50 dark:bg-indigo-900/30 text-primary dark:text-indigo-400 rounded-full flex items-center justify-center mx-auto mb-6 text-4xl">
            <i class="fa-solid fa-tags"></i>
        </div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Promotions Engine Coming Soon</h2>
        <p class="text-gray-500 max-w-md mx-auto">We are building an advanced promotion engine that will allow you to create custom discount codes, run flash sales, and bundle products together.</p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
