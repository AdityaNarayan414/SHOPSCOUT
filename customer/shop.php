<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? 'customer';

// Fetch Shop & Calculate Distance
$user_lat = $_SESSION['current_location']['lat'] ?? 0;
$user_lng = $_SESSION['current_location']['lng'] ?? 0;

if ($user_lat && $user_lng) {
    $stmt = $pdo->prepare("
        SELECT s.*, u.name as owner_name, 
        (6371 * acos(cos(radians(?)) * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(?)) + sin(radians(?)) * sin(radians(s.latitude)))) AS distance
        FROM shops s 
        JOIN users u ON s.owner_id = u.id 
        WHERE s.id = ?
    ");
    $stmt->execute([$user_lat, $user_lng, $user_lat, $id]);
} else {
    $stmt = $pdo->prepare("SELECT s.*, u.name as owner_name, NULL as distance FROM shops s JOIN users u ON s.owner_id = u.id WHERE s.id = ?");
    $stmt->execute([$id]);
}
$shop = $stmt->fetch();

if (!$shop) { header("Location: home.php"); exit; }

// Fetch Rating
$stmtRating = $pdo->prepare("SELECT average_rating, total_reviews FROM ratings WHERE target_id = ? AND type='shop'");
$stmtRating->execute([$id]);
$rating = $stmtRating->fetch();
$avg_rating = $rating['average_rating'] ?? 0;
$total_reviews = $rating['total_reviews'] ?? 0;

// Fetch Follow Status
$is_following = false;
if ($user_id) {
    $stmtCheck = $pdo->prepare("SELECT user_id FROM followers WHERE user_id = ? AND shop_id = ?");
    $stmtCheck->execute([$user_id, $id]);
    $is_following = (bool)$stmtCheck->fetch();
}

// Fetch Follower Count
$follower_count = $pdo->query("SELECT COUNT(*) FROM followers WHERE shop_id = $id")->fetchColumn();

// Fetch Products
$stmtProducts = $pdo->prepare("
    SELECT p.*, c.name as category_name,
    (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url,
    (SELECT average_rating FROM ratings WHERE target_id = p.id AND type='product') as rating
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.shop_id = ? AND p.availability = 1
");
$stmtProducts->execute([$id]);
$products = $stmtProducts->fetchAll();

// Fetch Shop Reviews
$stmtReviews = $pdo->prepare("SELECT r.*, u.name as reviewer_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.target_id = ? AND r.type='shop' ORDER BY r.created_at DESC LIMIT 10");
$stmtReviews->execute([$id]);
$reviews = $stmtReviews->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 animate-fade-in mb-20">
    
    <!-- Shop Header -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl shadow-md border border-gray-100 dark:border-gray-700 overflow-hidden mb-8">
        <!-- Banner -->
        <div class="h-48 md:h-64 bg-gray-200 dark:bg-slate-700 relative">
            <img src="<?= htmlspecialchars($shop['image_url'] ?? '') ?>" class="w-full h-full object-cover opacity-80" onerror="this.src=''; this.className='hidden';">
            <div class="absolute inset-0 bg-gradient-to-t from-black/80 to-transparent"></div>
            
            <div class="absolute bottom-0 left-0 w-full p-6 md:p-8 flex items-end gap-6">
                <!-- Logo -->
                <div class="w-24 h-24 md:w-32 md:h-32 rounded-2xl bg-white dark:bg-slate-800 shadow-xl border-4 border-white dark:border-slate-800 overflow-hidden flex-shrink-0 flex items-center justify-center text-4xl text-gray-300">
                    <?php if(!empty($shop['image_url'])): ?>
                        <img src="<?= htmlspecialchars($shop['image_url']) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <i class="fa-solid fa-store"></i>
                    <?php endif; ?>
                </div>
                
                <!-- Shop Info -->
                <div class="text-white flex-1 pb-2">
                    <h1 class="text-3xl md:text-5xl font-black mb-2 tracking-tight"><?= htmlspecialchars($shop['name']) ?></h1>
                    <p class="text-sm md:text-base text-gray-300 line-clamp-2 max-w-2xl mb-2"><?= htmlspecialchars($shop['description'] ?? 'Welcome to our local shop.') ?></p>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                        <?php if($avg_rating > 0): ?>
                            <div class="flex items-center text-yellow-400 bg-black/30 px-2 py-1 rounded backdrop-blur-sm font-bold">
                                <i class="fa-solid fa-star mr-1"></i> <?= number_format($avg_rating, 1) ?> <span class="text-gray-300 font-normal ml-1">(<?= $total_reviews ?> reviews)</span>
                            </div>
                        <?php else: ?>
                            <span class="text-gray-300 bg-black/30 px-2 py-1 rounded backdrop-blur-sm">New Shop</span>
                        <?php endif; ?>
                        
                        <?php if($shop['distance'] !== null): ?>
                            <span class="flex items-center gap-1 text-gray-200 bg-black/30 px-2 py-1 rounded backdrop-blur-sm"><i class="fa-solid fa-location-dot"></i> <?= number_format($shop['distance'], 1) ?> km away</span>
                        <?php endif; ?>
                        <span class="flex items-center gap-1 text-gray-200 bg-black/30 px-2 py-1 rounded backdrop-blur-sm"><i class="fa-solid fa-clock"></i> <?= htmlspecialchars($shop['opening_hours'] ?? '9:00 AM - 9:00 PM') ?></span>
                        <span class="flex items-center gap-1 text-gray-200 bg-black/30 px-2 py-1 rounded backdrop-blur-sm"><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($shop['phone'] ?? 'N/A') ?></span>
                        <span class="flex items-center gap-1 text-gray-200 bg-black/30 px-2 py-1 rounded backdrop-blur-sm <?= $shop['delivery_available'] ? 'text-green-400' : 'text-orange-400' ?>">
                            <?= $shop['delivery_available'] ? '<i class="fa-solid fa-truck"></i> Delivery Available' : '<i class="fa-solid fa-person-walking-luggage"></i> Pickup Only' ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Action Bar -->
        <div class="bg-white dark:bg-slate-800 px-6 py-4 border-t border-gray-100 dark:border-gray-700 flex flex-wrap justify-between items-center gap-4">
            <div class="flex items-center gap-6 text-sm">
                <div>
                    <span class="font-bold text-gray-900 dark:text-white text-lg" id="followerCount"><?= $follower_count ?></span>
                    <span class="text-gray-500">Followers</span>
                </div>
                <div class="h-8 w-px bg-gray-200 dark:bg-gray-700"></div>
                <div>
                    <span class="font-bold text-gray-900 dark:text-white text-lg"><?= count($products) ?></span>
                    <span class="text-gray-500">Products</span>
                </div>
            </div>
            
            <div class="flex gap-3 w-full sm:w-auto">
                <?php if ($role === 'customer'): ?>
                    <button id="followBtn" onclick="toggleFollow(<?= $shop['id'] ?>)" class="flex-1 sm:flex-none px-6 py-3 rounded-xl font-bold shadow-md transition-all flex justify-center items-center gap-2 <?= $is_following ? 'bg-gray-200 dark:bg-slate-700 text-gray-800 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-slate-600' : 'bg-primary text-white hover:bg-primary-hover hover-scale' ?>">
                        <?php if($is_following): ?>
                            <i class="fa-solid fa-check"></i> Following
                        <?php else: ?>
                            <i class="fa-solid fa-user-plus"></i> Follow Shop
                        <?php endif; ?>
                    </button>
                    <a href="chat.php?shop_id=<?= $shop['id'] ?>" class="flex-1 sm:flex-none bg-indigo-50 hover:bg-indigo-100 dark:bg-slate-700 dark:hover:bg-slate-600 text-primary dark:text-indigo-300 font-bold py-3 px-6 rounded-xl transition-colors flex justify-center items-center gap-2">
                        <i class="fa-solid fa-comment-dots"></i> Chat
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Products (Zomato Style) -->
    <div class="flex flex-col md:flex-row gap-8">
        <!-- Sidebar Categories -->
        <div class="w-full md:w-1/4">
            <div class="sticky top-24 bg-white dark:bg-slate-800 rounded-2xl p-4 border border-gray-100 dark:border-gray-700 shadow-sm">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2"><i class="fa-solid fa-bars text-primary"></i> Categories</h3>
                <ul class="space-y-2">
                    <?php 
                    $categories_in_shop = [];
                    foreach($products as $p) {
                        $cat = $p['category_name'] ?: 'Uncategorized';
                        $categories_in_shop[$cat] = ($categories_in_shop[$cat] ?? 0) + 1;
                    }
                    foreach($categories_in_shop as $cat => $count): 
                    ?>
                        <li>
                            <a href="#cat-<?= md5($cat) ?>" class="flex justify-between items-center px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-slate-700 hover:text-primary transition-colors font-medium">
                                <?= htmlspecialchars($cat) ?>
                                <span class="text-xs bg-gray-100 dark:bg-slate-700 px-2 py-0.5 rounded-full text-gray-500"><?= $count ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                
                <hr class="my-6 border-gray-100 dark:border-gray-700">
                
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2"><i class="fa-solid fa-star text-yellow-500"></i> Shop Reviews</h3>
                <?php if(empty($reviews)): ?>
                    <p class="text-sm text-gray-500">No reviews yet.</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach($reviews as $r): ?>
                            <div class="text-sm border-b border-gray-100 dark:border-gray-700 pb-3 last:border-0 last:pb-0">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($r['reviewer_name']) ?></span>
                                    <div class="text-yellow-400 text-[10px]">
                                        <?php for($i=1; $i<=5; $i++) echo $i <= $r['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star text-gray-300"></i>'; ?>
                                    </div>
                                </div>
                                <p class="text-gray-600 dark:text-gray-400 line-clamp-3"><?= htmlspecialchars($r['comment']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($role === 'customer'): ?>
                    <a href="review.php?type=shop&id=<?= $shop['id'] ?>" class="block w-full text-center mt-4 text-sm font-bold text-primary hover:underline">Write a Review</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Product List -->
        <div class="w-full md:w-3/4 space-y-8">
            <?php if(empty($products)): ?>
                <div class="text-center py-12 bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-gray-700">
                    <i class="fa-solid fa-box-open text-4xl text-gray-300 mb-3"></i>
                    <p class="text-gray-500">No products listed by this shop yet.</p>
                </div>
            <?php else: ?>
                <?php 
                // Group products by category
                $grouped = [];
                foreach($products as $p) {
                    $cat = $p['category_name'] ?: 'Uncategorized';
                    $grouped[$cat][] = $p;
                }
                
                foreach($grouped as $cat => $items):
                ?>
                    <div id="cat-<?= md5($cat) ?>" class="scroll-mt-24">
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4"><?= htmlspecialchars($cat) ?></h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <?php foreach($items as $p): ?>
                                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden flex flex-col hover-scale group relative">
                                    <div class="relative h-40 overflow-hidden bg-gray-100 dark:bg-slate-700 block">
                                        <?php if($p['image_url']): ?>
                                            <img src="<?= htmlspecialchars($p['image_url']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                        <?php else: ?>
                                            <div class="w-full h-full flex items-center justify-center text-gray-400"><i class="fa-solid fa-image text-3xl"></i></div>
                                        <?php endif; ?>
                                        <a href="product.php?id=<?= $p['id'] ?>" class="absolute inset-0"></a>
                                    </div>
                                    <div class="p-4 flex-1 flex flex-col relative z-10">
                                        <div class="flex justify-between items-start mb-1">
                                            <h3 class="text-base font-bold text-gray-900 dark:text-white line-clamp-1"><a href="product.php?id=<?= $p['id'] ?>" class="hover:text-primary transition-colors before:absolute before:inset-0"><?= htmlspecialchars($p['title']) ?></a></h3>
                                            <?php if($p['rating']): ?>
                                                <div class="flex items-center text-yellow-500 text-[10px] font-bold bg-yellow-50 dark:bg-yellow-900/20 px-1.5 py-0.5 rounded">
                                                    <i class="fa-solid fa-star mr-1"></i> <?= number_format($p['rating'], 1) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="flex items-center justify-between mt-auto pt-3 relative z-20">
                                            <span class="text-lg font-black text-gray-900 dark:text-white">₹<?= number_format($p['price'], 2) ?></span>
                                            <?php if ($role === 'customer'): ?>
                                                <button onclick="addToCart(<?= $p['id'] ?>)" class="bg-indigo-50 hover:bg-primary dark:bg-slate-700 hover:dark:bg-primary text-primary hover:text-white font-bold py-2 px-4 rounded-xl transition-colors shadow-sm text-sm flex items-center gap-2">
                                                    <i class="fa-solid fa-plus"></i> Add
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function addToCart(productId) {
    const csrfToken = '<?= $_SESSION['csrf_token'] ?? '' ?>';
    fetch('../api/cart_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=add&product_id=${productId}&quantity=1&csrf_token=${csrfToken}&ajax=1`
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

function toggleFollow(shopId) {
    fetch('../api/follow.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `shop_id=${shopId}&csrf_token=<?= $_SESSION['csrf_token'] ?>`
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            const btn = document.getElementById('followBtn');
            const count = document.getElementById('followerCount');
            if(data.action === 'followed') {
                btn.className = 'flex-1 sm:flex-none px-6 py-3 rounded-xl font-bold shadow-md transition-all flex justify-center items-center gap-2 bg-gray-200 dark:bg-slate-700 text-gray-800 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-slate-600';
                btn.innerHTML = '<i class="fa-solid fa-check"></i> Following';
                count.innerText = parseInt(count.innerText) + 1;
            } else {
                btn.className = 'flex-1 sm:flex-none px-6 py-3 rounded-xl font-bold shadow-md transition-all flex justify-center items-center gap-2 bg-primary text-white hover:bg-primary-hover hover-scale';
                btn.innerHTML = '<i class="fa-solid fa-user-plus"></i> Follow Shop';
                count.innerText = parseInt(count.innerText) - 1;
            }
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
