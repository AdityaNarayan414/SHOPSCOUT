<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

$cat_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch Category Details
$category_name = 'All Products';
if ($cat_id > 0) {
    $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
    $stmt->execute([$cat_id]);
    $cat = $stmt->fetch();
    if ($cat) $category_name = $cat['name'];
}

// User location for distance
$user_lat = $_SESSION['user_lat'] ?? 28.6139;
$user_lng = $_SESSION['user_lng'] ?? 77.2090;

// Filtering & Sorting Parameters
$search = $_GET['q'] ?? '';
$sort = $_GET['sort'] ?? 'newest';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$shop_id = $_GET['shop_id'] ?? '';
$rating_filter = $_GET['rating'] ?? '';
$radius = $_GET['radius'] ?? '';
$availability = $_GET['availability'] ?? '';
$view = $_GET['view'] ?? 'grid';

// Build Query
$query = "SELECT p.*, s.name as shop_name, s.latitude, s.longitude, c.name as category_name,
    (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url,
    (SELECT average_rating FROM ratings WHERE target_id = p.id AND type='product') as rating,
    ( 6371 * acos( cos( radians($user_lat) ) * cos( radians( s.latitude ) ) * cos( radians( s.longitude ) - radians($user_lng) ) + sin( radians($user_lat) ) * sin( radians( s.latitude ) ) ) ) AS distance
    FROM products p 
    JOIN shops s ON p.shop_id = s.id 
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE 1=1";
$params = [];

if ($cat_id > 0) {
    $query .= " AND p.category_id = ?";
    $params[] = $cat_id;
}
if (!empty($search)) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($min_price !== '') {
    $query .= " AND p.price >= ?";
    $params[] = (float)$min_price;
}
if ($max_price !== '') {
    $query .= " AND p.price <= ?";
    $params[] = (float)$max_price;
}
if ($shop_id !== '') {
    $query .= " AND p.shop_id = ?";
    $params[] = (int)$shop_id;
}
if ($availability !== '') {
    if ($availability === '1') $query .= " AND p.availability = 1";
    if ($availability === '0') $query .= " AND p.availability = 0";
}
if ($radius !== '') {
    $query .= " HAVING distance <= ?";
    $params[] = (float)$radius;
}

// Post-HAVING filters need to be handled carefully, but since rating is a subquery, we can wrap the whole thing if needed.
// Actually, MySQL allows HAVING with aliases.
if ($rating_filter !== '') {
    $query .= ($radius !== '' ? " AND" : " HAVING") . " rating >= ?";
    $params[] = (float)$rating_filter;
}

// Sorting
switch ($sort) {
    case 'price_asc': $query .= " ORDER BY p.price ASC"; break;
    case 'price_desc': $query .= " ORDER BY p.price DESC"; break;
    case 'distance': $query .= " ORDER BY distance ASC"; break;
    case 'rating': $query .= " ORDER BY rating DESC"; break;
    default: $query .= " ORDER BY p.id DESC"; break; // newest
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Fetch shops for filter
$shops = $pdo->query("SELECT id, name FROM shops ORDER BY name")->fetchAll();

require_once 'includes/header.php';
?>

<div class="bg-gray-50 dark:bg-slate-900 min-h-screen py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Breadcrumb & Title -->
        <div class="mb-6">
            <nav class="flex text-sm text-gray-500 mb-2">
                <a href="home.php" class="hover:text-primary">Home</a>
                <span class="mx-2">/</span>
                <span class="text-gray-900 dark:text-white font-medium"><?= htmlspecialchars($category_name) ?></span>
            </nav>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($category_name) ?></h1>
                
                <!-- View Toggles & Sort Mobile -->
                <div class="flex items-center gap-3">
                    <form method="GET" class="flex items-center gap-2">
                        <?php foreach($_GET as $k => $v) if($k !== 'view') echo '<input type="hidden" name="'.htmlspecialchars($k).'" value="'.htmlspecialchars($v).'">'; ?>
                        <button type="submit" name="view" value="grid" class="p-2 rounded-lg <?= $view==='grid'?'bg-primary text-white':'bg-white text-gray-500 dark:bg-slate-800' ?> border border-gray-200 dark:border-gray-700 shadow-sm"><i class="fa-solid fa-border-all"></i></button>
                        <button type="submit" name="view" value="list" class="p-2 rounded-lg <?= $view==='list'?'bg-primary text-white':'bg-white text-gray-500 dark:bg-slate-800' ?> border border-gray-200 dark:border-gray-700 shadow-sm"><i class="fa-solid fa-list"></i></button>
                    </form>
                </div>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row gap-8">
            
            <!-- Sidebar Filters -->
            <aside class="w-full lg:w-64 flex-shrink-0">
                <form method="GET" action="category.php" class="bg-white dark:bg-slate-800 rounded-2xl p-5 shadow-sm border border-gray-200 dark:border-gray-700 space-y-6">
                    <input type="hidden" name="id" value="<?= $cat_id ?>">
                    <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">

                    <div class="flex justify-between items-center mb-2">
                        <h3 class="font-bold text-gray-900 dark:text-white"><i class="fa-solid fa-filter mr-2"></i> Filters</h3>
                        <a href="category.php?id=<?= $cat_id ?>" class="text-xs text-primary hover:underline">Clear All</a>
                    </div>

                    <!-- Search -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Search</label>
                        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Keywords..." class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-slate-700 dark:text-white shadow-sm focus:border-primary focus:ring-primary text-sm">
                    </div>

                    <!-- Sort -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Sort By</label>
                        <select name="sort" class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-slate-700 dark:text-white shadow-sm focus:border-primary focus:ring-primary text-sm">
                            <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest Arrivals</option>
                            <option value="price_asc" <?= $sort==='price_asc'?'selected':'' ?>>Price: Low to High</option>
                            <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price: High to Low</option>
                            <option value="distance" <?= $sort==='distance'?'selected':'' ?>>Distance: Nearest</option>
                            <option value="rating" <?= $sort==='rating'?'selected':'' ?>>Highest Rated</option>
                        </select>
                    </div>

                    <!-- Price Range -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Price Range (₹)</label>
                        <div class="flex items-center gap-2">
                            <input type="number" name="min_price" value="<?= htmlspecialchars($min_price) ?>" placeholder="Min" class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-slate-700 dark:text-white shadow-sm focus:border-primary focus:ring-primary text-sm">
                            <span class="text-gray-400">-</span>
                            <input type="number" name="max_price" value="<?= htmlspecialchars($max_price) ?>" placeholder="Max" class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-slate-700 dark:text-white shadow-sm focus:border-primary focus:ring-primary text-sm">
                        </div>
                    </div>

                    <!-- Shop -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Local Shop</label>
                        <select name="shop_id" class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-slate-700 dark:text-white shadow-sm focus:border-primary focus:ring-primary text-sm">
                            <option value="">All Shops</option>
                            <?php foreach($shops as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= $shop_id==$s['id']?'selected':'' ?>><?= htmlspecialchars($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Radius -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Distance Radius</label>
                        <select name="radius" class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-slate-700 dark:text-white shadow-sm focus:border-primary focus:ring-primary text-sm">
                            <option value="">Any Distance</option>
                            <option value="5" <?= $radius==='5'?'selected':'' ?>>Within 5 km</option>
                            <option value="10" <?= $radius==='10'?'selected':'' ?>>Within 10 km</option>
                            <option value="20" <?= $radius==='20'?'selected':'' ?>>Within 20 km</option>
                        </select>
                    </div>

                    <!-- Rating -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Minimum Rating</label>
                        <select name="rating" class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-slate-700 dark:text-white shadow-sm focus:border-primary focus:ring-primary text-sm">
                            <option value="">Any Rating</option>
                            <option value="4" <?= $rating_filter==='4'?'selected':'' ?>>4 Stars & Up</option>
                            <option value="3" <?= $rating_filter==='3'?'selected':'' ?>>3 Stars & Up</option>
                        </select>
                    </div>

                    <!-- Availability -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Availability</label>
                        <div class="space-y-2">
                            <label class="flex items-center gap-2">
                                <input type="radio" name="availability" value="" <?= $availability===''?'checked':'' ?> class="text-primary focus:ring-primary">
                                <span class="text-sm text-gray-600 dark:text-gray-400">All Items</span>
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="radio" name="availability" value="1" <?= $availability==='1'?'checked':'' ?> class="text-primary focus:ring-primary">
                                <span class="text-sm text-gray-600 dark:text-gray-400">In Stock Only</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-primary hover:bg-primary-hover text-white font-bold py-3 rounded-xl transition-colors mt-4">
                        Apply Filters
                    </button>
                </form>
            </aside>

            <!-- Product Grid/List -->
            <main class="flex-1">
                <div class="mb-4 text-sm text-gray-500 dark:text-gray-400">
                    Showing <?= count($products) ?> results
                </div>

                <?php if(empty($products)): ?>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl p-12 text-center shadow-sm border border-gray-200 dark:border-gray-700">
                        <div class="w-20 h-20 bg-gray-100 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fa-solid fa-box-open text-3xl text-gray-400"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-2">No products found</h2>
                        <p class="text-gray-500 dark:text-gray-400">Try adjusting your filters or search query.</p>
                    </div>
                <?php else: ?>
                    
                    <?php if($view === 'grid'): ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php foreach($products as $p): ?>
                                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all hover-scale flex flex-col group relative">
                                    <div class="relative h-48 overflow-hidden bg-gray-100 dark:bg-slate-700 block">
                                        <?php if($p['image_url']): ?>
                                            <img src="<?= htmlspecialchars($p['image_url']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                        <?php else: ?>
                                            <div class="w-full h-full flex items-center justify-center text-gray-400">
                                                <i class="fa-solid fa-image text-3xl"></i>
                                            </div>
                                        <?php endif; ?>
                                        <?php if(!$p['availability']): ?>
                                            <div class="absolute inset-0 bg-white/60 dark:bg-slate-900/60 flex items-center justify-center">
                                                <span class="bg-red-500 text-white font-bold px-3 py-1 rounded-full text-sm">Out of Stock</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="p-5 flex-1 flex flex-col">
                                        <div class="flex justify-between items-start mb-2">
                                            <div class="text-[10px] sm:text-xs font-bold text-primary uppercase tracking-wider"><?= htmlspecialchars($p['category_name'] ?? 'General') ?></div>
                                            <div class="flex items-center text-xs font-bold text-yellow-500">
                                                <i class="fa-solid fa-star mr-1"></i> <?= number_format($p['rating'] ?: 0, 1) ?>
                                            </div>
                                        </div>
                                        <h3 class="text-base font-bold text-gray-900 dark:text-white line-clamp-2 mb-1"><a href="product.php?id=<?= $p['id'] ?>" class="hover:text-primary"><?= htmlspecialchars($p['title']) ?></a></h3>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-3"><i class="fa-solid fa-store mr-1"></i> <?= htmlspecialchars($p['shop_name']) ?> <span class="ml-2"><i class="fa-solid fa-location-dot mr-1"></i><?= number_format($p['distance'], 1) ?> km</span></p>
                                        
                                        <div class="mt-auto flex items-center justify-between">
                                            <p class="text-xl font-black text-gray-900 dark:text-white">₹<?= number_format($p['price'], 2) ?></p>
                                            <button onclick="addToCart(<?= $p['id'] ?>)" <?= !$p['availability'] ? 'disabled' : '' ?> class="w-10 h-10 rounded-xl <?= $p['availability'] ? 'bg-indigo-50 dark:bg-slate-700 text-primary hover:bg-primary hover:text-white' : 'bg-gray-100 text-gray-400 cursor-not-allowed' ?> transition-colors flex items-center justify-center shadow-sm">
                                                <i class="fa-solid fa-cart-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: // List View ?>
                        <div class="flex flex-col gap-4">
                            <?php foreach($products as $p): ?>
                                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm hover:shadow-md border border-gray-100 dark:border-gray-700 overflow-hidden flex flex-col sm:flex-row transition-all hover-scale relative">
                                    <div class="relative w-full sm:w-48 h-48 sm:h-auto bg-gray-100 dark:bg-slate-700 flex-shrink-0 block">
                                        <?php if($p['image_url']): ?>
                                            <img src="<?= htmlspecialchars($p['image_url']) ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <div class="w-full h-full flex items-center justify-center text-gray-400">
                                                <i class="fa-solid fa-image text-3xl"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="p-5 flex-1 flex flex-col sm:flex-row">
                                        <div class="flex-1">
                                            <div class="text-xs font-bold text-primary uppercase tracking-wider mb-1"><?= htmlspecialchars($p['category_name'] ?? 'General') ?></div>
                                            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2"><a href="product.php?id=<?= $p['id'] ?>" class="hover:text-primary"><?= htmlspecialchars($p['title']) ?></a></h3>
                                            <p class="text-sm text-gray-600 dark:text-gray-300 line-clamp-2 mb-3"><?= htmlspecialchars($p['description']) ?></p>
                                            <p class="text-sm text-gray-500 dark:text-gray-400"><i class="fa-solid fa-store mr-1"></i> <?= htmlspecialchars($p['shop_name']) ?> <span class="ml-3"><i class="fa-solid fa-location-dot mr-1"></i><?= number_format($p['distance'], 1) ?> km</span></p>
                                        </div>
                                        <div class="sm:w-32 sm:ml-6 mt-4 sm:mt-0 flex flex-col items-start sm:items-end justify-between border-t sm:border-t-0 sm:border-l border-gray-100 dark:border-gray-700 pt-4 sm:pt-0 sm:pl-6">
                                            <div class="flex items-center text-sm font-bold text-yellow-500 mb-2">
                                                <i class="fa-solid fa-star mr-1"></i> <?= number_format($p['rating'] ?: 0, 1) ?>
                                            </div>
                                            <p class="text-2xl font-black text-gray-900 dark:text-white mb-4">₹<?= number_format($p['price'], 2) ?></p>
                                            <button onclick="addToCart(<?= $p['id'] ?>)" <?= !$p['availability'] ? 'disabled' : '' ?> class="w-full py-2 px-4 rounded-xl <?= $p['availability'] ? 'bg-primary text-white hover:bg-primary-hover' : 'bg-gray-100 text-gray-400 cursor-not-allowed' ?> transition-colors font-bold shadow-sm">
                                                <?= $p['availability'] ? 'Add to Cart' : 'Out of Stock' ?>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>
            </main>

        </div>
    </div>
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
