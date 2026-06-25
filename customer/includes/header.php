<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/security.php';

// Route enforcement
if (isset($_SESSION['role']) && $_SESSION['role'] === 'shopkeeper') {
    header("Location: ../seller/dashboard.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$user_id = $_SESSION['user_id'] ?? null;
$cart_count = 0;
$unread_notifications = 0;

if ($user_id) {
    require_once '../includes/db.php';
    $stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $cart_count = $stmt->fetchColumn() ?: 0;
    
    $stmtNotif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmtNotif->execute([$user_id]);
    $unread_notifications = $stmtNotif->fetchColumn() ?: 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShopScout - Hyperlocal Shopping</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#4F46E5',
                        'primary-hover': '#4338ca',
                        accent: '#F59E0B'
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50 text-gray-900 dark:bg-slate-900 dark:text-gray-100 flex flex-col min-h-screen">

    <nav class="bg-white dark:bg-slate-800 shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <!-- Logo & Location -->
                <div class="flex items-center">
                    <a href="home.php" class="flex-shrink-0 flex items-center gap-2">
                        <div class="w-10 h-10 bg-primary rounded-xl flex items-center justify-center text-white font-bold text-xl shadow-lg">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <span class="font-extrabold text-2xl tracking-tight text-gray-900 dark:text-white hidden sm:block">Shop<span class="text-primary">Scout</span></span>
                    </a>
                    
                    <!-- Location Selector -->
                    <a href="location.php" class="ml-6 px-3 py-1.5 bg-gray-100 dark:bg-slate-700 rounded-lg flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-slate-600 transition-colors hidden md:flex cursor-pointer">
                        <i class="fa-solid fa-location-crosshairs text-primary"></i>
                        <span class="truncate max-w-[150px] font-medium" id="headerLocationText">
                            <?= $_SESSION['current_location']['address'] ?? 'Select Location' ?>
                        </span>
                    </a>
                </div>

                <!-- Global Search -->
                <div class="flex-1 max-w-2xl px-4 flex items-center hidden lg:flex">
                    <form action="search.php" method="GET" class="w-full relative group">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fa-solid fa-magnifying-glass text-gray-400 group-focus-within:text-primary transition-colors"></i>
                        </div>
                        <input type="text" name="q" placeholder="Search products, categories, or shops..." 
                               class="block w-full pl-10 pr-24 py-2 border border-gray-300 dark:border-slate-600 rounded-full leading-5 bg-gray-50 dark:bg-slate-900 text-gray-900 dark:text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition-all sm:text-sm">
                        
                        <div class="absolute inset-y-0 right-1 flex items-center">
                            <a href="image_search.php" title="Search by Image" class="p-1.5 mr-1 text-gray-400 hover:text-primary transition-colors">
                                <i class="fa-solid fa-camera"></i>
                            </a>
                            <select name="type" class="h-full py-0 pl-2 pr-7 border-transparent bg-transparent text-gray-500 sm:text-sm rounded-r-full focus:ring-0 cursor-pointer">
                                <option value="product">Products</option>
                                <option value="shop">Shops</option>
                            </select>
                        </div>
                    </form>
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-4">
                    
                    <!-- Theme Toggle -->
                    <button id="themeToggle" class="text-gray-500 dark:text-gray-400 hover:text-primary transition-colors w-10 h-10 flex items-center justify-center rounded-full bg-gray-100 dark:bg-slate-700">
                        <i class="fa-solid fa-moon dark:hidden"></i>
                        <i class="fa-solid fa-sun hidden dark:block"></i>
                    </button>

                    <?php if ($user_id): ?>
                        <a href="notifications.php" class="text-gray-500 hover:text-primary transition-colors relative w-10 h-10 flex items-center justify-center rounded-full bg-gray-100 dark:bg-slate-700">
                            <i class="fa-solid fa-bell"></i>
                            <?php if($unread_notifications > 0): ?>
                                <span class="absolute top-0 right-0 inline-flex items-center justify-center px-1.5 py-0.5 text-xs font-bold leading-none text-white transform translate-x-1/4 -translate-y-1/4 bg-red-600 rounded-full"><?= $unread_notifications ?></span>
                            <?php endif; ?>
                        </a>

                        <a href="cart.php" class="text-gray-500 hover:text-primary transition-colors relative w-10 h-10 flex items-center justify-center rounded-full bg-gray-100 dark:bg-slate-700">
                            <i class="fa-solid fa-cart-shopping"></i>
                            <span id="cartCountBadge" class="absolute top-0 right-0 inline-flex items-center justify-center px-1.5 py-0.5 text-xs font-bold leading-none text-white transform translate-x-1/4 -translate-y-1/4 bg-red-600 rounded-full <?php echo $cart_count > 0 ? '' : 'hidden'; ?>"><?= $cart_count ?></span>
                        </a>
                        
                        <!-- User Dropdown -->
                        <div class="relative ml-2" id="userMenuContainer">
                            <button id="userMenuBtn" class="flex text-sm border-2 border-transparent rounded-full focus:outline-none focus:border-primary transition duration-150 ease-in-out">
                                <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-primary to-purple-500 flex items-center justify-center text-white font-bold shadow-md">
                                    <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                                </div>
                            </button>
                            <div id="userMenu" class="hidden origin-top-right absolute right-0 mt-2 w-56 rounded-xl shadow-lg py-1 bg-white dark:bg-slate-800 ring-1 ring-black ring-opacity-5 focus:outline-none">
                                <div class="px-4 py-3 border-b border-gray-100 dark:border-slate-700">
                                    <p class="text-sm leading-5 font-medium text-gray-900 dark:text-white truncate"><?= htmlspecialchars($_SESSION['user_name']) ?></p>
                                    <p class="text-xs leading-5 text-gray-500 dark:text-gray-400 truncate">Customer Account</p>
                                </div>
                                <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-700 hover:text-primary transition-colors"><i class="fa-solid fa-user mr-2 w-4"></i> My Profile</a>
                                <a href="wishlist.php" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-700 hover:text-primary transition-colors"><i class="fa-solid fa-heart mr-2 w-4"></i> Wishlist</a>
                                <a href="orders.php" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-700 hover:text-primary transition-colors"><i class="fa-solid fa-box mr-2 w-4"></i> My Orders</a>
                                <a href="../logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors border-t border-gray-100 dark:border-slate-700"><i class="fa-solid fa-arrow-right-from-bracket mr-2 w-4"></i> Sign out</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="../login.php" class="text-gray-600 dark:text-gray-300 hover:text-primary font-medium text-sm">Login</a>
                        <a href="../register.php" class="bg-primary hover:bg-primary-hover text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors shadow-md hidden sm:block">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Secondary Navigation Menu -->
            <div class="hidden md:flex items-center space-x-6 py-2 border-t border-gray-100 dark:border-slate-700 text-sm font-medium text-gray-600 dark:text-gray-300">
                <a href="home.php" class="hover:text-primary transition-colors">Home</a>
                <a href="category.php" class="hover:text-primary transition-colors">Categories</a>
                <a href="cart.php" class="hover:text-primary transition-colors">Cart</a>
                <a href="wishlist.php" class="hover:text-primary transition-colors">Wishlist</a>
                <a href="orders.php" class="hover:text-primary transition-colors">My Orders</a>
                <a href="profile.php" class="hover:text-primary transition-colors">Profile</a>
                <?php if ($user_id): ?>
                <a href="../logout.php" class="text-red-500 hover:text-red-600 transition-colors ml-auto">Logout</a>
                <?php endif; ?>
            </div>
            
            <!-- Mobile Search Bar (visible only on small screens) -->
            <div class="pb-3 lg:hidden flex gap-2">
                <form action="search.php" method="GET" class="flex-1 relative">
                    <input type="text" name="q" placeholder="Search..." class="w-full pl-10 pr-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-gray-50 dark:bg-slate-900 focus:ring-primary focus:border-primary text-sm dark:text-white">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gray-400"></i>
                    <input type="hidden" name="type" value="product">
                </form>
                <a href="image_search.php" class="w-10 h-10 bg-gray-100 dark:bg-slate-700 rounded-lg flex items-center justify-center text-gray-600 dark:text-gray-300 hover:text-primary">
                    <i class="fa-solid fa-camera"></i>
                </a>
            </div>
        </div>
    </nav>
