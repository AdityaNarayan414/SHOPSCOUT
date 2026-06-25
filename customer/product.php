<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch Product Details with delivery info
$stmt = $pdo->prepare("
    SELECT p.*, s.name as shop_name, s.address as shop_address, s.latitude, s.longitude, s.delivery_available, s.contact_number as phone, c.name as category_name,
    (SELECT average_rating FROM ratings WHERE target_id = p.id AND type='product') as rating,
    (SELECT total_reviews FROM ratings WHERE target_id = p.id AND type='product') as review_count,
    (SELECT SUM(stock_quantity) FROM inventory WHERE product_id = p.id) as total_stock
    FROM products p 
    JOIN shops s ON p.shop_id = s.id 
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

$role = $_SESSION['role'] ?? 'customer';

if (!$product) {
    header("Location: home.php");
    exit;
}

$user_lat = $_SESSION['current_location']['lat'] ?? 28.6139;
$user_lng = $_SESSION['current_location']['lng'] ?? 77.2090;

function calculate_distance($lat1, $lon1, $lat2, $lon2) {
    if (!$lat1 || !$lon1 || !$lat2 || !$lon2) return null;
    $earth_radius = 6371; // km
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * asin(sqrt($a));
    return $earth_radius * $c;
}
$product['distance'] = calculate_distance($user_lat, $user_lng, $product['latitude'], $product['longitude']);

// Fetch images
$stmt = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = ?");
$stmt->execute([$id]);
$images = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Price Comparison Engine (Find same product title in other shops)
// Using broader LIKE matching for better comparisons
$exact_title = preg_replace('/[^a-zA-Z0-9\s]/', '', $product['title']);
$first_word = explode(' ', $exact_title)[0] ?? $product['title'];

$stmt = $pdo->prepare("
    SELECT p.id, p.price, s.name as shop_name, s.latitude, s.longitude, s.delivery_available,
    (SELECT average_rating FROM ratings WHERE target_id = s.id AND type='shop') as shop_rating
    FROM products p
    JOIN shops s ON p.shop_id = s.id
    WHERE p.title LIKE ? AND p.id != ? AND p.availability = 1
");
$stmt->execute(['%' . $first_word . '%', $id]);
// Check if wishlisted
$is_wishlisted = false;
if (isset($_SESSION['user_id'])) {
    $stmtWish = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmtWish->execute([$_SESSION['user_id'], $id]);
    $is_wishlisted = (bool)$stmtWish->fetch();
}

$comparisons = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($comparisons as &$comp) {
    $comp['distance'] = calculate_distance($user_lat, $user_lng, $comp['latitude'], $comp['longitude']);
}

// Sort: Lowest Price primarily, Nearest Shop secondarily
usort($comparisons, function($a, $b) {
    if ($a['price'] == $b['price']) {
        return $a['distance'] <=> $b['distance'];
    }
    return $a['price'] <=> $b['price'];
});

// Take top 5 after sorting
$comparisons = array_slice($comparisons, 0, 5);

// Fetch Reviews
$stmtReviews = $pdo->prepare("SELECT r.*, u.name as reviewer_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.target_id = ? AND r.type='product' ORDER BY r.created_at DESC");
$stmtReviews->execute([$id]);
$reviews = $stmtReviews->fetchAll(PDO::FETCH_ASSOC);

// Fetch Q&A Comments
$stmtComments = $pdo->prepare("SELECT c.*, u.name as user_name, u.role FROM comments c JOIN users u ON c.user_id = u.id WHERE c.product_id = ? AND c.parent_id IS NULL ORDER BY c.created_at DESC");
$stmtComments->execute([$id]);
$comments = $stmtComments->fetchAll(PDO::FETCH_ASSOC);

// Fetch Related / Recommended Products
// 1. First try to get products in the same category from the same or nearby shops
$stmtRelated = $pdo->prepare("
    SELECT p.*, s.name as shop_name, s.latitude, s.longitude, c.name as category_name,
    (SELECT average_rating FROM ratings WHERE target_id = p.id AND type='product') as rating
    FROM products p
    JOIN shops s ON p.shop_id = s.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.category_id = ? AND p.id != ? AND p.availability = 1
");
$stmtRelated->execute([$product['category_id'], $id]);
$related_products = $stmtRelated->fetchAll(PDO::FETCH_ASSOC);

foreach ($related_products as &$rp) {
    $rp['distance'] = calculate_distance($user_lat, $user_lng, $rp['latitude'], $rp['longitude']);
}

// Sort related by distance and limit to 4
usort($related_products, function($a, $b) {
    return ($a['distance'] ?? 999) <=> ($b['distance'] ?? 999);
});
$related_products = array_slice($related_products, 0, 4);

// --- AI PRICE PREDICTION GENERATION (FAKE DEMO) ---
// Use product ID to seed the random generator so it stays consistent per product
srand($product['id'] * 1000); 
$trend_direction = rand(1, 3); // 1: drop, 2: increase, 3: stable
$percentage = rand(2, 10);
$confidence = rand(78, 98);

$historical_prices = [];
$labels = [];
$base_price = $product['price'];
for($i=4; $i>=1; $i--) {
    $labels[] = date('M d', strtotime("-$i days"));
    $historical_prices[] = $base_price + rand((int)floor(-($base_price*0.05)), (int)ceil($base_price*0.05)); // slight fluctuations
}
$labels[] = 'Today';
$historical_prices[] = $base_price;

// Predict next 2 days
for($i=1; $i<=2; $i++) {
    $labels[] = "Pred $i";
    if ($trend_direction === 1) { // Drop
        $historical_prices[] = $base_price - ($base_price * ($percentage / 100));
    } elseif ($trend_direction === 2) { // Increase
        $historical_prices[] = $base_price + ($base_price * ($percentage / 100));
    } else { // Stable
        $historical_prices[] = $base_price + rand(-5, 5);
    }
}

$prediction_data = [
    'labels' => $labels,
    'data' => $historical_prices
];

if ($trend_direction === 1) {
    $advice_msg = "Prices are predicted to drop by $percentage% next week. If you're not in a hurry, consider waiting.";
    $advice_color = "text-green-800 dark:text-green-300";
    $bg_color = "bg-green-50 dark:bg-green-900/20";
    $icon_color = "text-green-600";
} elseif ($trend_direction === 2) {
    $advice_msg = "Price expected to increase by $percentage%. Buy now before local demand pushes the price higher.";
    $advice_color = "text-red-800 dark:text-red-300";
    $bg_color = "bg-red-50 dark:bg-red-900/20";
    $icon_color = "text-red-600";
} else {
    $advice_msg = "Price likely to remain stable. It is a good time to purchase.";
    $advice_color = "text-blue-800 dark:text-blue-300";
    $bg_color = "bg-blue-50 dark:bg-blue-900/20";
    $icon_color = "text-blue-600";
}

// reset rand
srand();
require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 mb-20 animate-fade-in">
    <!-- Breadcrumbs -->
    <nav class="flex mb-6 text-sm text-gray-500 dark:text-gray-400">
        <ol class="flex items-center space-x-2">
            <li><a href="home.php" class="hover:text-primary">Home</a></li>
            <li><span class="mx-2">/</span></li>
            <li><a href="search.php?category=<?= urlencode($product['category_name']) ?>" class="hover:text-primary"><?= htmlspecialchars($product['category_name']) ?></a></li>
            <li><span class="mx-2">/</span></li>
            <li class="text-gray-900 dark:text-gray-200 font-medium truncate max-w-[200px]"><?= htmlspecialchars($product['title']) ?></li>
        </ol>
    </nav>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
        <!-- Images -->
        <div class="space-y-4">
            <div class="aspect-w-4 aspect-h-3 rounded-2xl overflow-hidden bg-gray-100 dark:bg-slate-800 border border-gray-200 dark:border-gray-700 relative">
                <?php if(!empty($images)): ?>
                    <img src="<?= htmlspecialchars($images[0]) ?>" id="mainImage" class="w-full h-full object-cover">
                <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center">
                        <i class="fa-solid fa-image text-6xl text-gray-300"></i>
                    </div>
                <?php endif; ?>
                <button onclick="toggleWishlist(<?= $id ?>, this)" class="absolute top-4 right-4 w-10 h-10 bg-white/90 dark:bg-slate-800/90 rounded-full shadow flex items-center justify-center transition-colors <?= $is_wishlisted ? 'text-red-500 hover:text-red-600' : 'text-gray-400 hover:text-red-500' ?>">
                    <i class="fa-solid fa-heart"></i>
                </button>
            </div>
            <?php if(count($images) > 1): ?>
                <div class="flex gap-4 overflow-x-auto pb-2">
                    <?php foreach($images as $img): ?>
                        <div class="w-20 h-20 rounded-xl overflow-hidden cursor-pointer border-2 border-transparent hover:border-primary flex-shrink-0" onclick="document.getElementById('mainImage').src=this.querySelector('img').src">
                            <img src="<?= htmlspecialchars($img) ?>" class="w-full h-full object-cover">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Details -->
        <div>
            <div class="mb-1 text-xs font-bold text-gray-500 uppercase tracking-wider">
                BRAND: <span class="text-primary"><?= htmlspecialchars($product['brand'] ?? 'Generic') ?></span>
            </div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-2"><?= htmlspecialchars($product['title']) ?></h1>
            
            <div class="flex items-center gap-4 mb-4">
                <div class="flex items-center">
                    <div class="flex text-yellow-400">
                        <?php for($i=1; $i<=5; $i++) echo $i <= round($product['rating']?:0) ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star text-gray-300"></i>'; ?>
                    </div>
                    <span class="ml-2 text-sm text-primary font-medium hover:underline cursor-pointer"><?= $product['review_count'] ?> reviews</span>
                </div>
                <div class="text-sm text-gray-500 dark:text-gray-400">|</div>
                <a href="shop.php?id=<?= $product['shop_id'] ?>" class="text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-primary transition-colors flex items-center">
                    <i class="fa-solid fa-store mr-1 text-gray-400"></i> <?= htmlspecialchars($product['shop_name']) ?>
                </a>
                <div class="text-sm text-gray-500 dark:text-gray-400">|</div>
                <a href="review.php?type=shop&id=<?= $product['shop_id'] ?>" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-600 px-2 py-1 rounded transition-colors"><i class="fa-solid fa-pen"></i> Review Shop</a>
            </div>

            <div class="flex flex-wrap gap-2 mb-6">
                <?php if(!$product['availability']): ?>
                    <span class="bg-red-100 text-red-800 text-xs font-bold px-3 py-1 rounded-full dark:bg-red-900/30 dark:text-red-300"><i class="fa-solid fa-xmark mr-1"></i> Out of Stock</span>
                <?php elseif($product['total_stock'] !== null && $product['total_stock'] < 10): ?>
                    <span class="bg-yellow-100 text-yellow-800 text-xs font-bold px-3 py-1 rounded-full dark:bg-yellow-900/30 dark:text-yellow-300"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Low Stock (<?= $product['total_stock'] ?> left)</span>
                <?php else: ?>
                    <span class="bg-green-100 text-green-800 text-xs font-bold px-3 py-1 rounded-full dark:bg-green-900/30 dark:text-green-300"><i class="fa-solid fa-check mr-1"></i> In Stock (<?= $product['total_stock'] ?>)</span>
                <?php endif; ?>

                <?php if($product['delivery_available']): ?>
                    <span class="bg-blue-100 text-blue-800 text-xs font-bold px-3 py-1 rounded-full dark:bg-blue-900/30 dark:text-blue-300"><i class="fa-solid fa-truck mr-1"></i> Delivery Available</span>
                <?php else: ?>
                    <span class="bg-gray-100 text-gray-800 text-xs font-bold px-3 py-1 rounded-full dark:bg-slate-700 dark:text-gray-300"><i class="fa-solid fa-person-walking mr-1"></i> Pickup Only</span>
                <?php endif; ?>
                
                <?php if($product['distance'] !== null): ?>
                    <span class="bg-purple-100 text-purple-800 text-xs font-bold px-3 py-1 rounded-full dark:bg-purple-900/30 dark:text-purple-300"><i class="fa-solid fa-location-dot mr-1"></i> <?= number_format($product['distance'], 1) ?> km away</span>
                <?php endif; ?>
            </div>

            <div class="bg-gray-50 dark:bg-slate-800 rounded-2xl p-6 border border-gray-100 dark:border-gray-700 mb-6">
                <div class="text-sm text-gray-500 dark:text-gray-400 font-medium uppercase tracking-wider mb-1">Price</div>
                <!-- Price and Badges -->
                <div class="mb-8 pb-8 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-end justify-between mb-4">
                        <div class="flex items-center gap-4">
                            <span class="text-4xl font-black text-gray-900 dark:text-white">₹<?= number_format($product['price'], 2) ?></span>
                            <?php if ($product['delivery_available'] == 1): ?>
                                <span class="bg-green-100 text-green-800 text-xs font-bold px-3 py-1 rounded-full flex items-center shadow-sm border border-green-200"><i class="fa-solid fa-truck mr-1"></i> Delivery Available</span>
                            <?php else: ?>
                                <span class="bg-orange-100 text-orange-800 text-xs font-bold px-3 py-1 rounded-full flex items-center shadow-sm border border-orange-200"><i class="fa-solid fa-store mr-1"></i> Pickup Only</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <?php if($role === 'customer'): ?>
                <div class="space-y-3">
                    <form id="cartForm" action="../api/cart_action.php" method="POST" class="hidden">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <input type="hidden" name="quantity" value="1" id="cartQuantity">
                    </form>
                    
                    <form id="wishlistForm" action="../api/cart_action.php" method="POST" class="hidden">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="action" value="add_to_wishlist">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    </form>
                    
                    <div class="flex gap-3">
                        <button onclick="document.getElementById('cartForm').submit()" class="flex-1 bg-primary hover:bg-primary-hover text-white font-bold py-3 px-4 rounded-xl shadow-lg transition-colors hover-scale flex justify-center items-center gap-2 <?= !$product['availability'] ? 'opacity-50 cursor-not-allowed' : '' ?>" <?= !$product['availability'] ? 'disabled' : '' ?>>
                            <i class="fa-solid fa-cart-plus"></i> Add to Cart
                        </button>
                        <button onclick="document.getElementById('cartForm').submit()" class="flex-1 bg-accent hover:bg-yellow-600 text-white font-bold py-3 px-4 rounded-xl shadow-lg transition-colors hover-scale flex justify-center items-center gap-2 <?= !$product['availability'] ? 'opacity-50 cursor-not-allowed' : '' ?>" <?= !$product['availability'] ? 'disabled' : '' ?>>
                            <i class="fa-solid fa-bolt"></i> Buy Now
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <a href="tel:<?= htmlspecialchars($product['phone'] ?? '') ?>" class="bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-900 dark:text-white font-bold py-3 px-4 rounded-xl transition-colors flex justify-center items-center gap-2">
                            <i class="fa-solid fa-phone text-green-500"></i> Call Shop
                        </a>
                        <a href="chat.php?shop_id=<?= $product['shop_id'] ?>" class="bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-900 dark:text-white font-bold py-3 px-4 rounded-xl transition-colors flex justify-center items-center gap-2">
                            <i class="fa-solid fa-comment-dots text-primary"></i> Chat
                        </a>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-3">
                        <button onclick="document.getElementById('wishlistForm').submit()" class="bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-900 dark:text-white font-bold py-3 px-4 rounded-xl transition-colors flex justify-center items-center gap-2">
                            <i class="fa-solid fa-heart text-red-500"></i> Wishlist
                        </button>
                        <a href="explore_map.php?product_id=<?= $product['id'] ?>" class="bg-indigo-50 dark:bg-indigo-900/20 hover:bg-indigo-100 dark:hover:bg-indigo-900/40 text-primary font-bold py-3 px-4 rounded-xl transition-colors flex justify-center items-center gap-2 text-center">
                            <i class="fa-solid fa-map-location-dot"></i> View on Map
                        </a>
                    </div>
                </div>
                <?php else: ?>
                <div class="bg-indigo-50 dark:bg-slate-700 p-4 rounded-xl border border-indigo-100 dark:border-slate-600 text-center">
                    <p class="text-sm text-gray-600 dark:text-gray-300"><i class="fa-solid fa-store mr-1 text-primary"></i> You are viewing this product as a Shopkeeper. Purchasing features are disabled.</p>
                </div>
                <?php endif; ?>
            </div>

            <div class="prose dark:prose-invert max-w-none text-sm text-gray-600 dark:text-gray-400">
                <h3 class="text-gray-900 dark:text-white font-bold mb-2">Description</h3>
                <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
            </div>
        </div>
    </div>

    <!-- AI Features Section (Price Comparison & Prediction) -->
    <div class="mt-16 grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- Price Comparison Engine -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                <i class="fa-solid fa-scale-balanced text-primary"></i> Local Price Comparison
            </h3>
            
            <?php if(count($comparisons) > 0): ?>
                <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                    <li class="py-3 flex justify-between items-center bg-indigo-50 dark:bg-slate-700 -mx-6 px-6 border-l-4 border-primary">
                        <div>
                            <p class="font-bold text-gray-900 dark:text-white text-sm">This Shop (<?= htmlspecialchars($product['shop_name']) ?>)</p>
                            <div class="flex items-center gap-2 text-xs mt-1">
                                <span class="text-gray-500">Current Selection</span>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="font-bold text-primary block text-lg">₹<?= number_format($product['price'], 2) ?></span>
                        </div>
                    </li>
                    <?php foreach($comparisons as $comp): ?>
                        <li class="py-3 flex justify-between items-center group hover:bg-gray-50 dark:hover:bg-slate-700/50 -mx-6 px-6 transition-colors">
                            <div>
                                <a href="product.php?id=<?= $comp['id'] ?>" class="font-bold text-sm text-gray-900 dark:text-white group-hover:text-primary transition-colors flex items-center gap-1">
                                    <?= htmlspecialchars($comp['shop_name']) ?>
                                    <?php if($comp['shop_rating']): ?>
                                        <span class="text-yellow-500 text-[10px] ml-1"><i class="fa-solid fa-star"></i> <?= number_format($comp['shop_rating'], 1) ?></span>
                                    <?php endif; ?>
                                </a>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500 mt-1">
                                    <?php if($comp['distance'] !== null): ?>
                                        <span><i class="fa-solid fa-location-dot text-gray-400"></i> <?= number_format($comp['distance'], 1) ?> km</span>
                                    <?php endif; ?>
                                    <?php if($comp['delivery_available']): ?>
                                        <span class="text-blue-600 dark:text-blue-400"><i class="fa-solid fa-truck"></i> Delivery</span>
                                    <?php else: ?>
                                        <span><i class="fa-solid fa-person-walking text-gray-400"></i> Pickup</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="font-black <?= $comp['price'] < $product['price'] ? 'text-green-600' : 'text-gray-900 dark:text-gray-200' ?> text-base">
                                    ₹<?= number_format($comp['price'], 2) ?>
                                </span>
                                <?php if($comp['price'] < $product['price']): ?>
                                    <span class="block text-[10px] text-green-600 font-bold">Cheaper!</span>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="text-center py-6">
                    <div class="w-12 h-12 bg-gray-100 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-3 text-gray-400 text-xl">
                        <i class="fa-solid fa-shop-slash"></i>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 font-medium">No other nearby shops are selling this exact item right now.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- AI Price Prediction (Chart.js) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-1 flex items-center gap-2">
                <i class="fa-solid fa-wand-magic-sparkles text-accent"></i> AI Price Prediction
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">Confidence Score: <span class="font-bold text-primary"><?= $confidence ?>%</span></p>
            
            <div class="h-48">
                <canvas id="priceChart"></canvas>
            </div>
            
            <div class="mt-4 p-3 <?= $bg_color ?> rounded-lg flex items-start gap-3">
                <i class="fa-solid fa-lightbulb <?= $icon_color ?> mt-0.5"></i>
                <p class="text-xs <?= $advice_color ?>">
                    <strong>Smart Advice:</strong> <?= $advice_msg ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Reviews & Q&A Section -->
    <div class="mt-16 bg-white dark:bg-slate-800 rounded-3xl shadow-sm border border-gray-200 dark:border-gray-700 p-8">
        <!-- Tabs -->
        <div class="border-b border-gray-200 dark:border-gray-700 mb-8 flex gap-8 text-lg font-bold">
            <button class="pb-4 text-primary border-b-2 border-primary" id="tabReviewsBtn" onclick="document.getElementById('tabReviews').classList.remove('hidden'); document.getElementById('tabQA').classList.add('hidden'); this.classList.add('text-primary', 'border-primary'); this.classList.remove('text-gray-500'); document.getElementById('tabQABtn').classList.remove('text-primary', 'border-primary'); document.getElementById('tabQABtn').classList.add('text-gray-500', 'border-transparent');">
                Customer Reviews (<?= count($reviews) ?>)
            </button>
            <button class="pb-4 text-gray-500 border-b-2 border-transparent hover:text-gray-700 transition-colors" id="tabQABtn" onclick="document.getElementById('tabQA').classList.remove('hidden'); document.getElementById('tabReviews').classList.add('hidden'); this.classList.add('text-primary', 'border-primary'); this.classList.remove('text-gray-500'); document.getElementById('tabReviewsBtn').classList.remove('text-primary', 'border-primary'); document.getElementById('tabReviewsBtn').classList.add('text-gray-500', 'border-transparent');">
                Q&A (<?= count($comments) ?>)
            </button>
        </div>

        <!-- Reviews Tab -->
        <div id="tabReviews">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white">What people are saying</h3>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="review.php?type=product&id=<?= $id ?>" class="bg-primary hover:bg-primary-hover text-white font-bold py-2 px-6 rounded-lg transition-colors">Write a Review</a>
                <?php endif; ?>
            </div>
            
            <?php if(count($reviews) > 0): ?>
                <div class="space-y-6">
                    <?php foreach($reviews as $r): ?>
                        <div class="bg-gray-50 dark:bg-slate-700/50 p-6 rounded-2xl border border-gray-100 dark:border-gray-600">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <p class="font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($r['reviewer_name']) ?></p>
                                    <div class="flex text-yellow-400 text-sm mt-1">
                                        <?php for($i=1; $i<=5; $i++) echo $i <= $r['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star text-gray-300"></i>'; ?>
                                    </div>
                                </div>
                                <span class="text-xs text-gray-500"><i class="fa-regular fa-clock"></i> <?= date('M d, Y', strtotime($r['created_at'])) ?></span>
                            </div>
                            <?php if(!empty($r['comment'])): ?>
                                <p class="text-gray-700 dark:text-gray-300 text-sm italic">"<?= nl2br(htmlspecialchars($r['comment'])) ?>"</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <p class="text-gray-500 mb-4">No reviews yet. Be the first to review!</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Q&A Tab -->
        <div id="tabQA" class="hidden">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-6">Have a question? Ask the shop!</h3>
            
            <?php if(isset($_SESSION['user_id'])): ?>
                <form id="qaForm" class="mb-8" onsubmit="postComment(event, null)">
                    <div class="flex gap-4">
                        <input type="text" id="qaInput" class="flex-1 px-4 py-3 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-primary outline-none dark:text-white" placeholder="Ask about delivery, size, warranty..." required>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-6 rounded-xl transition-colors whitespace-nowrap">Ask Question</button>
                    </div>
                </form>
            <?php else: ?>
                <p class="mb-8 text-sm text-gray-500"><a href="login.php" class="text-primary hover:underline">Log in</a> to ask a question.</p>
            <?php endif; ?>

            <?php if(count($comments) > 0): ?>
                <div class="space-y-6">
                    <?php foreach($comments as $c): ?>
                        <div class="border-b border-gray-100 dark:border-gray-700 pb-6 last:border-0 last:pb-0">
                            <div class="flex gap-3">
                                <div class="w-10 h-10 rounded-full bg-indigo-100 text-primary flex items-center justify-center font-bold flex-shrink-0">
                                    <?= strtoupper(substr($c['user_name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="font-bold text-gray-900 dark:text-white text-sm"><?= htmlspecialchars($c['user_name']) ?></span>
                                        <?php if($c['role'] === 'shopkeeper'): ?><span class="text-[10px] bg-primary text-white px-2 py-0.5 rounded font-bold uppercase tracking-wider">Shop</span><?php endif; ?>
                                        <span class="text-xs text-gray-400">· <?= date('M d, Y', strtotime($c['created_at'])) ?></span>
                                    </div>
                                    <p class="text-gray-700 dark:text-gray-300 text-sm mb-3"><?= nl2br(htmlspecialchars($c['content'])) ?></p>
                                    
                                    <!-- Fetch Replies -->
                                    <?php
                                        $stmtReplies = $pdo->prepare("SELECT c.*, u.name as user_name, u.role FROM comments c JOIN users u ON c.user_id = u.id WHERE c.parent_id = ? ORDER BY c.created_at ASC");
                                        $stmtReplies->execute([$c['id']]);
                                        $replies = $stmtReplies->fetchAll(PDO::FETCH_ASSOC);
                                    ?>
                                    <?php if(count($replies) > 0): ?>
                                        <div class="mt-4 space-y-4 pl-4 border-l-2 border-gray-100 dark:border-gray-700">
                                            <?php foreach($replies as $r): ?>
                                                <div class="flex gap-3">
                                                    <div class="w-8 h-8 rounded-full bg-gray-200 dark:bg-slate-700 text-gray-600 dark:text-gray-300 flex items-center justify-center font-bold flex-shrink-0 text-xs">
                                                        <?= strtoupper(substr($r['user_name'], 0, 1)) ?>
                                                    </div>
                                                    <div>
                                                        <div class="flex items-center gap-2 mb-1">
                                                            <span class="font-bold text-gray-900 dark:text-white text-xs"><?= htmlspecialchars($r['user_name']) ?></span>
                                                            <?php if($r['role'] === 'shopkeeper'): ?><span class="text-[9px] bg-primary text-white px-1.5 py-0.5 rounded font-bold uppercase tracking-wider">Shop</span><?php endif; ?>
                                                            <span class="text-[10px] text-gray-400">· <?= date('M d, Y', strtotime($r['created_at'])) ?></span>
                                                        </div>
                                                        <p class="text-gray-700 dark:text-gray-300 text-xs"><?= nl2br(htmlspecialchars($r['content'])) ?></p>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] === 'shopkeeper'): ?>
                                    <button onclick="document.getElementById('replyForm<?= $c['id'] ?>').classList.toggle('hidden')" class="text-xs font-bold text-primary hover:underline mt-2">Reply</button>
                                    <form id="replyForm<?= $c['id'] ?>" class="hidden mt-3 flex gap-2" onsubmit="postComment(event, <?= $c['id'] ?>)">
                                        <input type="text" id="replyInput<?= $c['id'] ?>" class="flex-1 px-3 py-1.5 text-sm bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-primary outline-none dark:text-white" placeholder="Write a reply..." required>
                                        <button type="submit" class="bg-gray-900 hover:bg-gray-800 text-white font-bold px-4 rounded-lg text-sm transition-colors">Reply</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <p class="text-gray-500">No questions asked yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <!-- Related Products -->
    <?php if(count($related_products) > 0): ?>
    <div class="mt-16 mb-8">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6 flex items-center gap-2">
            <i class="fa-solid fa-sparkles text-accent"></i> Recommended For You
        </h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">
            <?php foreach($related_products as $p): ?>
                <?php 
                // Fetch image for related product
                $stmtImg = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = ? LIMIT 1");
                $stmtImg->execute([$p['id']]);
                $img = $stmtImg->fetchColumn();
                ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all hover-scale flex flex-col group">
                    <div class="relative h-40 overflow-hidden bg-gray-100 dark:bg-slate-700">
                        <?php if($img): ?>
                            <img src="<?= htmlspecialchars($img) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-gray-400"><i class="fa-solid fa-image text-3xl"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="p-4 flex-1 flex flex-col relative z-10">
                        <div class="text-xs font-bold text-primary uppercase tracking-wider mb-1"><?= htmlspecialchars($p['category_name']) ?></div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white line-clamp-2 mb-1"><a href="product.php?id=<?= $p['id'] ?>" class="before:absolute before:inset-0"><?= htmlspecialchars($p['title']) ?></a></h3>
                        <p class="text-xs text-gray-500 mb-2 truncate"><i class="fa-solid fa-store mr-1 text-gray-400"></i> <?= htmlspecialchars($p['shop_name']) ?></p>
                        <p class="text-lg font-black text-gray-900 dark:text-white mt-auto">₹<?= number_format($p['price'], 2) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
function postComment(e, parentId) {
    e.preventDefault();
    const input = document.getElementById('qaInput');
    const content = input.value;
    
    fetch('../api/comments.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `product_id=<?= $id ?>&parent_id=${parentId || ''}&content=${encodeURIComponent(content)}&csrf_token=<?= $_SESSION['csrf_token'] ?>`
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            location.reload();
        } else {
            alert(data.error);
        }
    });
}

function toggleWishlist(productId, btn) {
    fetch('../api/wishlist_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=toggle&product_id=${productId}&csrf_token=<?= $_SESSION['csrf_token'] ?>`
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            if(data.status === 'added') {
                btn.classList.remove('text-gray-400');
                btn.classList.add('text-red-500');
            } else {
                btn.classList.remove('text-red-500');
                btn.classList.add('text-gray-400');
            }
        } else {
            alert(data.error);
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('priceChart').getContext('2d');
    const isDark = document.documentElement.classList.contains('dark');
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($prediction_data['labels']) ?>,
            datasets: [{
                label: 'Price Trend',
                data: <?= json_encode($prediction_data['data']) ?>,
                borderColor: '#2563EB',
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: function(context) {
                    var index = context.dataIndex;
                    return index >= 4 ? '#F59E0B' : '#2563EB'; // Highlight prediction dots
                }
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
                    beginAtZero: false,
                    grid: { color: isDark ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.05)' },
                    ticks: { color: isDark ? '#9ca3af' : '#6b7280' }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: isDark ? '#9ca3af' : '#6b7280', font: { size: 10 } }
                }
            }
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
