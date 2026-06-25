<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$type = isset($_GET['type']) ? $_GET['type'] : 'product'; // 'product' or 'shop'
$category = isset($_GET['category']) ? $_GET['category'] : '';

// Get user location context
$user_lat = $_SESSION['current_location']['lat'] ?? 28.6139;
$user_lng = $_SESSION['current_location']['lng'] ?? 77.2090;

/**
 * Helper to calculate distance in km using Haversine formula
 */
function calculate_distance($lat1, $lon1, $lat2, $lon2) {
    if (!$lat1 || !$lon1 || !$lat2 || !$lon2) return null;
    $earth_radius = 6371; // km
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * asin(sqrt($a));
    return $earth_radius * $c;
}

$results = [];
$is_fallback = false;

if ($type === 'shop') {
    // SEARCH BY SHOP
    $sql = "SELECT s.*, 
            (SELECT average_rating FROM ratings WHERE target_id = s.id AND type='shop') as rating,
            (SELECT COUNT(*) FROM reviews WHERE target_id = s.id AND type='shop') as review_count
            FROM shops s WHERE 1=1";
    $params = [];
    
    if (!empty($q)) {
        $exact_q = "%$q%";
        $sql .= " AND (s.name LIKE ? OR s.category LIKE ? OR s.description LIKE ?)";
        $params[] = $exact_q;
        $params[] = $exact_q;
        $params[] = $exact_q;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $shops = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($shops as &$shop) {
        $shop['distance'] = calculate_distance($user_lat, $user_lng, $shop['latitude'], $shop['longitude']);
        $shop['rating'] = $shop['rating'] ?? 0;
    }
    
    // Sort by distance
    usort($shops, function($a, $b) use ($user_lat) {
        if ($user_lat && $a['distance'] !== null && $b['distance'] !== null) {
            return $a['distance'] <=> $b['distance'];
        }
        return $b['rating'] <=> $a['rating'];
    });
    
    $results = $shops;
    
} else {
    // SEARCH BY PRODUCT
    $sql = "SELECT p.*, s.name as shop_name, s.address as shop_address, s.latitude, s.longitude, s.delivery_available,
            (SELECT average_rating FROM ratings WHERE target_id = p.id AND type='product') as rating,
            (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url,
            c.name as category_name,
            (SELECT SUM(stock_quantity) FROM inventory WHERE product_id = p.id) as total_stock
            FROM products p 
            JOIN shops s ON p.shop_id = s.id 
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE 1=1";
    $params = [];

    if (!empty($q)) {
        $exact_q = "%$q%";
        $sql .= " AND (p.title LIKE ? OR p.description LIKE ? OR p.brand LIKE ? OR c.name LIKE ?)";
        $params[] = $exact_q;
        $params[] = $exact_q;
        $params[] = $exact_q;
        $params[] = $exact_q;
    }
    
    if (!empty($category)) {
        $cat_q = "%$category%";
        $sql .= " AND (c.name LIKE ? OR p.title LIKE ?)";
        $params[] = $cat_q;
        $params[] = $cat_q;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fallback if 0 results
    if (count($products) === 0 && !empty($q)) {
        $is_fallback = true;
        // Fetch popular items nearby instead
        $sql_fallback = "SELECT p.*, s.name as shop_name, s.address as shop_address, s.latitude, s.longitude, s.delivery_available,
            (SELECT average_rating FROM ratings WHERE target_id = p.id AND type='product') as rating,
            (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url,
            c.name as category_name,
            (SELECT SUM(stock_quantity) FROM inventory WHERE product_id = p.id) as total_stock
            FROM products p 
            JOIN shops s ON p.shop_id = s.id 
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.availability = 1
            ORDER BY RAND() LIMIT 8";
        $stmt_fallback = $pdo->query($sql_fallback);
        $products = $stmt_fallback->fetchAll(PDO::FETCH_ASSOC);
    }
    
    foreach ($products as &$prod) {
        $prod['distance'] = calculate_distance($user_lat, $user_lng, $prod['latitude'], $prod['longitude']);
        $prod['rating'] = $prod['rating'] ?? 0;
    }
    
    // Sort by distance primarily
    if (!$is_fallback) {
        usort($products, function($a, $b) use ($user_lat) {
            if ($user_lat && $a['distance'] !== null && $b['distance'] !== null) {
                return $a['distance'] <=> $b['distance'];
            }
            return $b['id'] <=> $a['id'];
        });
    }
    
    $results = $products;
}

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 animate-fade-in mb-20">
    
    <?php if($is_fallback): ?>
        <div class="mb-8 p-6 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-2xl flex items-start gap-4">
            <div class="w-12 h-12 bg-yellow-100 dark:bg-yellow-800/50 rounded-full flex items-center justify-center flex-shrink-0 text-yellow-600 dark:text-yellow-500 text-xl">
                <i class="fa-solid fa-face-frown-open"></i>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-1">No exact match found for "<?= htmlspecialchars($q) ?>"</h2>
                <p class="text-gray-600 dark:text-gray-400">But don't worry! We've found some popular alternatives from shops near you that you might like.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="mb-6 flex justify-between items-end bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <?php if($type === 'shop'): ?>
                        <i class="fa-solid fa-store text-primary"></i> Shop Results
                    <?php else: ?>
                        <i class="fa-solid fa-box text-primary"></i> Product Results
                    <?php endif; ?>
                </h1>
                <p class="text-gray-500 dark:text-gray-400 mt-1">
                    <?php if(!empty($q)): ?>
                        Searching for "<span class="text-primary font-medium"><?= htmlspecialchars($q) ?></span>"
                    <?php else: ?>
                        Showing all <?= $type === 'shop' ? 'shops' : 'products' ?>
                    <?php endif; ?>
                </p>
            </div>
            <div class="hidden md:block text-sm font-medium text-gray-500 bg-gray-100 dark:bg-slate-700 px-3 py-1 rounded-full">
                <?= count($results) ?> found
            </div>
        </div>
    <?php endif; ?>

    <?php if(count($results) > 0): ?>
        <?php if($type === 'product'): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach($results as $p): ?>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden flex flex-col hover-scale group relative">
                        <div class="relative h-48 overflow-hidden bg-gray-100 dark:bg-slate-700">
                            <?php if($p['image_url']): ?>
                                <img src="<?= htmlspecialchars($p['image_url']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-gray-400"><i class="fa-solid fa-image text-4xl"></i></div>
                            <?php endif; ?>
                            
                            <?php if(!$p['availability']): ?>
                                <div class="absolute inset-0 bg-white/60 dark:bg-slate-900/60 flex items-center justify-center">
                                    <span class="bg-red-500 text-white font-bold px-3 py-1 rounded-full text-sm">Out of Stock</span>
                                </div>
                            <?php elseif($p['total_stock'] !== null && $p['total_stock'] < 10): ?>
                                <span class="absolute top-2 left-2 bg-yellow-500 text-white text-xs font-bold px-2 py-1 rounded-full shadow-sm">Low Stock (<?= $p['total_stock'] ?>)</span>
                            <?php else: ?>
                                <span class="absolute top-2 left-2 bg-green-500 text-white text-xs font-bold px-2 py-1 rounded-full shadow-sm">In Stock</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="p-5 flex-1 flex flex-col">
                            <div class="flex justify-between items-start mb-2">
                                <div class="text-xs font-bold text-primary uppercase tracking-wider"><?= htmlspecialchars($p['category_name'] ?? 'General') ?></div>
                                <div class="flex items-center text-yellow-500 text-xs font-bold">
                                    <i class="fa-solid fa-star mr-1"></i> <?= number_format($p['rating'] ?: 0, 1) ?>
                                </div>
                            </div>
                            
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white line-clamp-2 mb-1">
                                <a href="product.php?id=<?= $p['id'] ?>" class="hover:text-primary transition-colors"><?= htmlspecialchars($p['title']) ?></a>
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-3"><i class="fa-solid fa-store mr-1 text-gray-400"></i> <?= htmlspecialchars($p['shop_name']) ?> <span class="ml-2"><i class="fa-solid fa-location-dot mr-1"></i><?= number_format($p['distance'], 1) ?> km</span></p>
                            
                            <div class="mb-3">
                                <?php if ($p['delivery_available'] == 1): ?>
                                    <span class="bg-green-100 text-green-800 text-[10px] font-bold px-2 py-0.5 rounded-full border border-green-200"><i class="fa-solid fa-truck"></i> Delivery</span>
                                <?php else: ?>
                                    <span class="bg-orange-100 text-orange-800 text-[10px] font-bold px-2 py-0.5 rounded-full border border-orange-200"><i class="fa-solid fa-store"></i> Pickup Only</span>
                                <?php endif; ?>
                            </div>

                            <div class="mt-auto flex items-center justify-between">
                                <span class="text-2xl font-black text-gray-900 dark:text-white">₹<?= number_format($p['price'], 2) ?></span>
                                <button onclick="addToCart(<?= $p['id'] ?>)" <?= !$p['availability'] ? 'disabled' : '' ?> class="w-10 h-10 rounded-xl <?= $p['availability'] ? 'bg-indigo-50 dark:bg-slate-700 text-primary hover:bg-primary hover:text-white' : 'bg-gray-100 text-gray-400 cursor-not-allowed' ?> transition-colors flex items-center justify-center shadow-sm">
                                    <i class="fa-solid fa-cart-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach($results as $shop): ?>
                    <a href="shop.php?id=<?= $shop['id'] ?>" class="block bg-white dark:bg-slate-800 rounded-2xl shadow-sm hover:shadow-md border border-gray-200 dark:border-gray-700 p-6 transition-all hover-scale group">
                        <div class="flex flex-col md:flex-row gap-6 items-start md:items-center">
                            <div class="w-20 h-20 rounded-full bg-gradient-to-br from-indigo-100 to-purple-100 dark:from-slate-700 dark:to-slate-600 flex items-center justify-center flex-shrink-0 border-2 border-white dark:border-slate-800 shadow-md">
                                <i class="fa-solid fa-store text-3xl text-primary"></i>
                            </div>
                            <div class="flex-1">
                                <div class="flex justify-between items-start">
                                    <h3 class="text-xl font-bold text-gray-900 dark:text-white group-hover:text-primary transition-colors"><?= htmlspecialchars($shop['name']) ?></h3>
                                    <div class="flex items-center bg-green-50 dark:bg-green-900/30 text-green-600 px-2 py-1 rounded text-sm font-bold">
                                        <i class="fa-solid fa-star mr-1 text-yellow-400"></i> <?= number_format($shop['rating'] ?: 0, 1) ?>
                                        <span class="text-gray-500 text-xs ml-1 font-normal">(<?= $shop['review_count'] ?>)</span>
                                    </div>
                                </div>
                                <p class="text-gray-500 dark:text-gray-400 mt-2 flex items-center text-sm">
                                    <i class="fa-solid fa-map-location-dot mr-2"></i> <?= htmlspecialchars($shop['address']) ?>
                                </p>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <?php if($shop['delivery_available'] == 1): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 border border-green-200"><i class="fa-solid fa-truck mr-1"></i> Delivery Available</span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800 border border-orange-200"><i class="fa-solid fa-store mr-1"></i> Pickup Only</span>
                                    <?php endif; ?>
                                    
                                    <?php if($shop['distance'] !== null): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">
                                            <i class="fa-solid fa-location-arrow mr-1"></i> <?= number_format($shop['distance'], 1) ?> km away
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="mt-4 md:mt-0 flex-shrink-0">
                                <span class="inline-block bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white px-6 py-3 rounded-xl font-medium group-hover:bg-primary group-hover:text-white transition-colors">
                                    Visit Shop <i class="fa-solid fa-arrow-right ml-2"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
function addToCart(productId) {
    const csrfToken = '<?= $_SESSION['csrf_token'] ?? '' ?>';
    fetch('../api/cart_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=add&product_id=${productId}&quantity=1&csrf_token=${csrfToken}`
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            const badge = document.getElementById('cart-badge');
            if(badge) {
                badge.innerText = data.cart_count;
                badge.classList.remove('hidden');
                badge.classList.add('animate-bounce');
                setTimeout(() => badge.classList.remove('animate-bounce'), 1000);
            }
            const toast = document.createElement('div');
            toast.className = 'fixed bottom-4 right-4 bg-gray-900 text-white px-6 py-3 rounded-lg shadow-xl z-50 animate-fade-in flex items-center gap-3';
            toast.innerHTML = '<i class="fa-solid fa-circle-check text-green-400"></i> Added to cart!';
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('opacity-0', 'transition-opacity');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        } else {
            alert(data.error || 'Error adding to cart');
        }
    })
    .catch(err => console.error(err));
}
</script>

<?php require_once 'includes/footer.php'; ?>
