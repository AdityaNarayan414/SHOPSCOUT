<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch Wishlist Items
$stmt = $pdo->prepare("
    SELECT w.id as wishlist_id, p.*, c.name as category_name, s.name as shop_name,
    (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url,
    (SELECT average_rating FROM ratings WHERE target_id = p.id AND type='product') as rating
    FROM wishlist w
    JOIN products p ON w.product_id = p.id
    LEFT JOIN categories c ON p.category_id = c.id
    JOIN shops s ON p.shop_id = s.id
    WHERE w.user_id = ?
");
$stmt->execute([$user_id]);
$wishlist = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 animate-fade-in mb-20">
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-black text-gray-900 dark:text-white mb-2">My Wishlist</h1>
            <p class="text-gray-500 dark:text-gray-400">Save products you love for later.</p>
        </div>
        <div class="text-2xl font-bold text-gray-400 dark:text-gray-500">
            <?= count($wishlist) ?> Item<?= count($wishlist) !== 1 ? 's' : '' ?>
        </div>
    </div>

    <?php if(empty($wishlist)): ?>
        <div class="text-center py-20 bg-white dark:bg-slate-800 rounded-3xl shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="w-24 h-24 bg-gray-50 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-6 text-gray-300 dark:text-gray-500 text-4xl shadow-inner">
                <i class="fa-solid fa-heart"></i>
            </div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-3">Your wishlist is empty</h2>
            <p class="text-gray-500 dark:text-gray-400 mb-8 max-w-md mx-auto">Looks like you haven't saved any products yet. Start exploring and click the heart icon to save items here!</p>
            <a href="home.php" class="bg-primary hover:bg-primary-hover text-white font-bold py-3 px-8 rounded-xl transition-all shadow-md hover-scale inline-block">
                Explore Products
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            <?php foreach($wishlist as $p): ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden flex flex-col hover-scale group relative">
                    <div class="absolute top-3 right-3 z-20 flex gap-2">
                        <form action="../api/wishlist_action.php" method="POST">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="wishlist_id" value="<?= $p['wishlist_id'] ?>">
                            <button type="submit" class="w-8 h-8 bg-white/90 dark:bg-slate-800/90 rounded-full shadow flex items-center justify-center text-red-500 hover:text-red-600 transition-colors" title="Remove from wishlist">
                                <i class="fa-solid fa-trash-can text-sm"></i>
                            </button>
                        </form>
                    </div>

                    <div class="relative h-48 overflow-hidden bg-gray-100 dark:bg-slate-700 block">
                        <?php if($p['image_url']): ?>
                            <img src="<?= htmlspecialchars($p['image_url']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-gray-400"><i class="fa-solid fa-image text-3xl"></i></div>
                        <?php endif; ?>
                        <a href="product.php?id=<?= $p['id'] ?>" class="absolute inset-0 z-10"></a>
                    </div>
                    
                    <div class="p-5 flex-1 flex flex-col relative z-20">
                        <div class="text-xs text-primary font-bold tracking-wider mb-1 uppercase"><?= htmlspecialchars($p['category_name'] ?: 'Uncategorized') ?></div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white line-clamp-1 mb-1"><a href="product.php?id=<?= $p['id'] ?>" class="hover:text-primary transition-colors before:absolute before:inset-0"><?= htmlspecialchars($p['title']) ?></a></h3>
                        
                        <a href="shop.php?id=<?= $p['shop_id'] ?>" class="text-sm text-gray-500 dark:text-gray-400 hover:text-primary transition-colors flex items-center mb-4 relative z-30">
                            <i class="fa-solid fa-store mr-1.5"></i> <?= htmlspecialchars($p['shop_name']) ?>
                        </a>
                        
                        <div class="flex items-center justify-between mt-auto pt-4 border-t border-gray-100 dark:border-gray-700">
                            <span class="text-xl font-black text-gray-900 dark:text-white">₹<?= number_format($p['price'], 2) ?></span>
                            
                            <button onclick="addToCart(<?= $p['id'] ?>)" class="bg-indigo-50 hover:bg-primary dark:bg-slate-700 hover:dark:bg-primary text-primary hover:text-white font-bold py-2 px-4 rounded-xl transition-colors shadow-sm text-sm flex items-center gap-2 relative z-30">
                                <i class="fa-solid fa-cart-plus"></i> Add
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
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
            const badge = document.getElementById('cartCountBadge');
            if(badge) {
                badge.innerText = data.cart_count;
                badge.classList.remove('hidden');
                badge.classList.add('animate-bounce');
                setTimeout(() => badge.classList.remove('animate-bounce'), 1000);
            }
            alert("Added to cart!");
        } else {
            alert(data.error || 'Error adding to cart');
        }
    })
    .catch(err => console.error(err));
}
</script>

<?php require_once 'includes/footer.php'; ?>
