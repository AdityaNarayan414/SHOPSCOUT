<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

// Fetch Categories
$stmt = $pdo->prepare("SELECT * FROM categories LIMIT 8");
$stmt->execute();
$categories = $stmt->fetchAll();

// Fetch Trending Products (based on order count, then fallback to ratings)
$stmt = $pdo->prepare("
    SELECT p.*, s.name as shop_name, c.name as category_name, s.address as shop_address, s.latitude, s.longitude,
    (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url,
    (SELECT average_rating FROM ratings WHERE target_id = p.id AND type='product') as rating,
    (SELECT COUNT(*) FROM order_items WHERE product_id = p.id) as order_count
    FROM products p 
    JOIN shops s ON p.shop_id = s.id 
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.availability = 1
    ORDER BY order_count DESC, rating DESC LIMIT 10
");
$stmt->execute();
$trending_products = $stmt->fetchAll();

// Fetch Latest Products
$stmt = $pdo->prepare("
    SELECT p.*, s.name as shop_name, c.name as category_name, s.address as shop_address, s.latitude, s.longitude, p.created_at as added_date,
    (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url,
    (SELECT average_rating FROM ratings WHERE target_id = p.id AND type='product') as rating
    FROM products p 
    JOIN shops s ON p.shop_id = s.id 
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.availability = 1
    ORDER BY p.id DESC LIMIT 10
");
$stmt->execute();
$latest_products = $stmt->fetchAll();

// Fetch Top Shops
$stmt = $pdo->prepare("
    SELECT s.*, 
    (SELECT average_rating FROM ratings WHERE target_id = s.id AND type='shop') as rating
    FROM shops s 
    ORDER BY rating DESC LIMIT 4
");
$stmt->execute();
$top_shops = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<!-- Hero Section -->
<div class="relative bg-white dark:bg-slate-900 overflow-hidden">
    <div class="max-w-7xl mx-auto">
        <div class="relative z-10 pb-8 bg-white dark:bg-slate-900 sm:pb-16 md:pb-20 lg:max-w-2xl lg:w-full lg:pb-28 xl:pb-32 pt-10 sm:pt-16 lg:pt-20">
            <main class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="sm:text-center lg:text-left animate-fade-in relative z-20">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-indigo-100 text-primary dark:bg-primary/20 dark:text-indigo-300 mb-4 shadow-sm border border-indigo-200 dark:border-indigo-800">
                        <i class="fa-solid fa-sparkles mr-2"></i> AI-Powered Hyperlocal Search
                    </span>
                    <h1 class="text-4xl tracking-tight font-extrabold text-gray-900 dark:text-white sm:text-5xl md:text-6xl drop-shadow-sm">
                        <span class="block">Find everything you need</span>
                        <span class="block text-primary">from your local shops.</span>
                    </h1>
                    <p class="mt-3 text-base text-gray-600 dark:text-gray-300 sm:mt-5 sm:text-lg sm:max-w-xl sm:mx-auto md:mt-5 md:text-xl lg:mx-0 font-medium">
                        Compare prices, chat with shopkeepers, and get your products faster while supporting your community.
                    </p>
                    
                    <!-- Massive Search Component -->
                    <div class="mt-8 sm:mt-10 sm:max-w-xl sm:mx-auto lg:mx-0 bg-white dark:bg-slate-800 rounded-3xl shadow-2xl p-4 border border-gray-100 dark:border-gray-700 relative z-30">
                        <form action="search.php" method="GET" class="relative" id="heroSearchForm">
                            <!-- Toggles -->
                            <div class="flex items-center gap-4 mb-3 px-2">
                                <label class="flex items-center gap-2 cursor-pointer group">
                                    <input type="radio" name="type" value="product" checked class="text-primary focus:ring-primary w-4 h-4">
                                    <span class="text-sm font-bold text-gray-700 dark:text-gray-200 group-hover:text-primary transition-colors">Search by Product</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer group">
                                    <input type="radio" name="type" value="shop" class="text-primary focus:ring-primary w-4 h-4">
                                    <span class="text-sm font-bold text-gray-700 dark:text-gray-200 group-hover:text-primary transition-colors">Search by Shop</span>
                                </label>
                            </div>
                            
                            <!-- Input Area -->
                            <div class="relative flex items-center">
                                <div class="absolute left-4 text-gray-400">
                                    <i class="fa-solid fa-magnifying-glass text-xl"></i>
                                </div>
                                <input type="text" name="q" id="heroSearchInput" placeholder="What are you looking for today? (e.g. Wireless Earbuds)" autocomplete="off" class="w-full pl-12 pr-24 py-4 rounded-2xl bg-gray-50 dark:bg-slate-900 border-none focus:ring-2 focus:ring-primary text-gray-900 dark:text-white text-lg font-medium shadow-inner transition-shadow placeholder-gray-400">
                                
                                <div class="absolute right-2 flex items-center gap-1">
                                    <button type="button" class="w-10 h-10 flex items-center justify-center text-gray-400 hover:text-primary transition-colors rounded-xl hover:bg-white dark:hover:bg-slate-800" id="heroVoiceBtn" title="Voice Search">
                                        <i class="fa-solid fa-microphone"></i>
                                    </button>
                                    <a href="image_search.php" class="w-10 h-10 flex items-center justify-center text-gray-400 hover:text-primary transition-colors rounded-xl hover:bg-white dark:hover:bg-slate-800" title="Image Search">
                                        <i class="fa-solid fa-camera"></i>
                                    </a>
                                </div>
                            </div>

                            <!-- Auto-suggest Dropdown -->
                            <div id="searchSuggestions" class="absolute left-0 right-0 top-full mt-2 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden hidden z-50">
                                <ul id="suggestionsList" class="divide-y divide-gray-50 dark:divide-gray-700"></ul>
                            </div>
                            
                            <button type="submit" class="w-full mt-3 bg-primary hover:bg-primary-hover text-white font-bold py-3.5 px-6 rounded-xl transition-colors shadow-lg shadow-indigo-500/30 flex items-center justify-center gap-2 text-lg">
                                Search Locally <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </form>
                    </div>

                    <div class="mt-4 flex gap-4 text-sm font-medium text-gray-500 dark:text-gray-400 px-2 flex-wrap items-center sm:justify-center lg:justify-start">
                        <span class="text-gray-400"><i class="fa-solid fa-fire text-orange-500 mr-1"></i> Popular:</span>
                        <a href="search.php?type=product&q=Wireless+Earbuds" class="hover:text-primary transition-colors">Wireless Earbuds</a>
                        <a href="search.php?type=product&q=Office+Chair" class="hover:text-primary transition-colors">Office Chair</a>
                        <a href="search.php?type=product&q=Rice" class="hover:text-primary transition-colors">Rice</a>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <div class="lg:absolute lg:inset-y-0 lg:right-0 lg:w-1/2 bg-gray-50 dark:bg-slate-800 hidden lg:block overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br from-primary/30 to-purple-600/30 mix-blend-multiply dark:mix-blend-overlay z-10"></div>
        <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80" alt="Local shopping" class="h-full w-full object-cover">
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('heroSearchInput');
    const suggestionsBox = document.getElementById('searchSuggestions');
    const suggestionsList = document.getElementById('suggestionsList');
    const form = document.getElementById('heroSearchForm');
    const typeRadios = form.querySelectorAll('input[name="type"]');
    let debounceTimer;

    input.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        const query = this.value.trim();
        const mode = Array.from(typeRadios).find(r => r.checked).value;

        if (query.length < 2) {
            suggestionsBox.classList.add('hidden');
            return;
        }

        debounceTimer = setTimeout(() => {
            fetch(`../api/search_suggest.php?q=${encodeURIComponent(query)}&mode=${mode}`)
                .then(res => res.json())
                .then(data => {
                    if (data.length > 0) {
                        suggestionsList.innerHTML = data.map(item => `
                            <li>
                                <a href="${item.url}" class="block px-6 py-3 hover:bg-gray-50 dark:hover:bg-slate-700 flex items-center gap-3 transition-colors">
                                    <div class="w-8 h-8 rounded bg-indigo-50 dark:bg-slate-600 text-primary flex items-center justify-center flex-shrink-0">
                                        <i class="fa-solid ${item.type === 'product' ? 'fa-box' : 'fa-store'}"></i>
                                    </div>
                                    <span class="text-gray-900 dark:text-white font-medium truncate">${item.text}</span>
                                </a>
                            </li>
                        `).join('');
                        suggestionsBox.classList.remove('hidden');
                    } else {
                        suggestionsBox.classList.add('hidden');
                    }
                });
        }, 300);
    });

    document.addEventListener('click', function(e) {
        if (!form.contains(e.target)) {
            suggestionsBox.classList.add('hidden');
        }
    });

    // Voice
    const voiceBtn = document.getElementById('heroVoiceBtn');
    if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        const recognition = new SpeechRecognition();
        
        voiceBtn.addEventListener('click', function() {
            voiceBtn.classList.add('text-red-500', 'animate-pulse');
            recognition.start();
            
            recognition.onresult = function(event) {
                input.value = event.results[0][0].transcript;
                input.dispatchEvent(new Event('input')); // trigger suggestions
            };
            
            recognition.onend = function() {
                voiceBtn.classList.remove('text-red-500', 'animate-pulse');
            };
        });
    } else {
        voiceBtn.style.display = 'none';
    }
});
</script>

<!-- Category Carousel -->
<div class="bg-gray-50 dark:bg-slate-800/50 py-12 border-y border-gray-200 dark:border-gray-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-8">Browse by Category</h2>
        <div class="grid grid-cols-3 md:grid-cols-4 lg:grid-cols-7 gap-4">
            <?php foreach($categories as $cat): ?>
                <a href="category.php?id=<?= urlencode($cat['id']) ?>" class="flex flex-col items-center justify-center p-4 bg-white dark:bg-slate-700 rounded-2xl shadow-sm hover:shadow-md transition-all hover-scale border border-gray-100 dark:border-gray-600">
                    <div class="w-14 h-14 rounded-full bg-indigo-50 dark:bg-slate-600 flex items-center justify-center text-xl mb-3 text-primary">
                        <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?>"></i>
                    </div>
                    <span class="font-medium text-gray-900 dark:text-white text-sm text-center line-clamp-1"><?= htmlspecialchars($cat['name']) ?></span>
                </a>
            <?php endforeach; ?>
            <a href="category.php" class="flex flex-col items-center justify-center p-4 bg-primary rounded-2xl shadow-sm hover:shadow-md transition-all hover-scale">
                <div class="w-14 h-14 rounded-full bg-white/20 flex items-center justify-center text-xl mb-3 text-white">
                    <i class="fa-solid fa-arrow-right"></i>
                </div>
                <span class="font-medium text-white text-sm text-center">View All</span>
            </a>
        </div>
    </div>
</div>

<!-- Trending Products (Horizontally Scrollable) -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="flex justify-between items-end mb-8">
        <div>
            <h2 class="text-3xl font-bold text-gray-900 dark:text-white flex items-center gap-3">
                <i class="fa-solid fa-fire text-orange-500"></i> Trending Near You
            </h2>
            <p class="text-gray-500 dark:text-gray-400 mt-2">Products popular in your area right now</p>
        </div>
    </div>

    <!-- Horizontal Scroll Container -->
    <div class="flex overflow-x-auto pb-8 -mx-4 px-4 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8 snap-x snap-mandatory gap-6 scrollbar-hide">
        <?php foreach($trending_products as $p): ?>
            <div class="snap-center shrink-0 w-64 sm:w-72 bg-white dark:bg-slate-800 rounded-2xl shadow-sm hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all hover-scale flex flex-col group relative">
                <div class="relative h-48 overflow-hidden bg-gray-100 dark:bg-slate-700 block">
                    <?php if($p['image_url']): ?>
                        <img src="<?= htmlspecialchars($p['image_url']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-gray-400">
                            <i class="fa-solid fa-image text-3xl"></i>
                        </div>
                    <?php endif; ?>
                    <button class="absolute top-3 right-3 w-8 h-8 rounded-full bg-white/80 dark:bg-slate-900/80 backdrop-blur text-gray-400 hover:text-red-500 flex items-center justify-center transition-colors">
                        <i class="fa-regular fa-heart"></i>
                    </button>
                </div>
                <div class="p-5 flex-1 flex flex-col">
                    <div class="flex justify-between items-start mb-2">
                        <div class="text-[10px] sm:text-xs font-bold text-primary uppercase tracking-wider"><?= htmlspecialchars($p['category_name'] ?? 'General') ?></div>
                        <div class="flex items-center text-xs font-bold text-yellow-500">
                            <i class="fa-solid fa-star mr-1"></i> <?= number_format($p['rating'] ?: 0, 1) ?>
                        </div>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white line-clamp-2 mb-1"><a href="product.php?id=<?= $p['id'] ?>" class="hover:text-primary"><?= htmlspecialchars($p['title']) ?></a></h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-3"><i class="fa-solid fa-store mr-1"></i> <?= htmlspecialchars($p['shop_name']) ?> <span class="ml-2"><i class="fa-solid fa-location-dot mr-1"></i>2.1 km</span></p>
                    
                    <div class="mt-auto flex items-center justify-between">
                        <p class="text-xl font-black text-gray-900 dark:text-white">₹<?= number_format($p['price'], 2) ?></p>
                        <button onclick="addToCart(<?= $p['id'] ?>)" class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-slate-700 text-primary hover:bg-primary hover:text-white transition-colors flex items-center justify-center shadow-sm">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Latest Products (Horizontally Scrollable) -->
<div class="bg-indigo-50/50 dark:bg-slate-800/20 py-16 border-y border-gray-100 dark:border-gray-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-end mb-8">
            <div>
                <h2 class="text-3xl font-bold text-gray-900 dark:text-white flex items-center gap-3">
                    <i class="fa-solid fa-clock-rotate-left text-primary"></i> Latest Products Added Near You
                </h2>
                <p class="text-gray-500 dark:text-gray-400 mt-2">New arrivals from your local retailers</p>
            </div>
        </div>

        <!-- Horizontal Scroll Container -->
        <div class="flex overflow-x-auto pb-8 -mx-4 px-4 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8 snap-x snap-mandatory gap-6 scrollbar-hide">
            <?php foreach($latest_products as $p): ?>
                <div class="snap-center shrink-0 w-64 sm:w-72 bg-white dark:bg-slate-800 rounded-2xl shadow-sm hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all hover-scale flex flex-col group relative">
                    <div class="absolute top-3 left-3 z-10 bg-green-500 text-white text-[10px] font-bold px-2 py-1 rounded-md uppercase tracking-wider shadow-sm">NEW</div>
                    <div class="relative h-48 overflow-hidden bg-gray-100 dark:bg-slate-700 block">
                        <?php if($p['image_url']): ?>
                            <img src="<?= htmlspecialchars($p['image_url']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-gray-400">
                                <i class="fa-solid fa-image text-3xl"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="p-5 flex-1 flex flex-col">
                        <div class="text-[10px] sm:text-xs font-bold text-primary uppercase tracking-wider mb-2"><?= htmlspecialchars($p['category_name'] ?? 'General') ?></div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white line-clamp-2 mb-1"><a href="product.php?id=<?= $p['id'] ?>" class="hover:text-primary"><?= htmlspecialchars($p['title']) ?></a></h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-1"><i class="fa-solid fa-store mr-1"></i> <?= htmlspecialchars($p['shop_name']) ?></p>
                        <p class="text-[10px] text-gray-400 mb-3">Added <?= date('M d, Y', strtotime($p['added_date'])) ?></p>
                        
                        <div class="mt-auto flex items-center justify-between">
                            <p class="text-xl font-black text-gray-900 dark:text-white">₹<?= number_format($p['price'], 2) ?></p>
                            <button onclick="addToCart(<?= $p['id'] ?>)" class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-slate-700 text-primary hover:bg-primary hover:text-white transition-colors flex items-center justify-center shadow-sm">
                                <i class="fa-solid fa-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Top Shops -->
<div class="bg-indigo-900 dark:bg-slate-900 py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-bold text-white mb-8 text-center">Top Rated Local Shops</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach($top_shops as $shop): ?>
                <a href="shop.php?id=<?= $shop['id'] ?>" class="bg-white/10 backdrop-blur-md rounded-2xl p-6 border border-white/20 hover:bg-white/20 transition-all hover-scale text-center">
                    <div class="w-16 h-16 rounded-full bg-white text-primary flex items-center justify-center text-2xl mx-auto mb-4 shadow-lg">
                        <i class="fa-solid fa-store"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-1"><?= htmlspecialchars($shop['name']) ?></h3>
                    <div class="flex items-center justify-center text-yellow-400 text-sm font-bold mb-2">
                        <i class="fa-solid fa-star mr-1"></i> <?= $shop['rating'] > 0 ? number_format($shop['rating'], 1) : 'New' ?>
                    </div>
                    <p class="text-indigo-200 dark:text-gray-300 text-sm line-clamp-2"><?= htmlspecialchars($shop['address']) ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
/* Hide scrollbar for horizontal scroll containers but allow scrolling */
.scrollbar-hide::-webkit-scrollbar {
    display: none;
}
.scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>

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
            // Update cart count in header
            const badge = document.getElementById('cart-badge');
            if(badge) {
                badge.innerText = data.cart_count;
                badge.classList.remove('hidden');
                badge.classList.add('animate-bounce');
                setTimeout(() => badge.classList.remove('animate-bounce'), 1000);
            }
            // Show toast notification
            const toast = document.createElement('div');
            toast.className = 'fixed bottom-4 right-4 bg-gray-900 text-white px-6 py-3 rounded-lg shadow-xl z-50 animate-fade-in flex items-center gap-3';
            toast.innerHTML = '<i class="fa-solid fa-circle-check text-green-400"></i> Added to cart!';
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('opacity-0', 'transition-opacity');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        } else {
            alert(data.message || 'Error adding to cart');
        }
    })
    .catch(err => console.error(err));
}
</script>

<?php require_once 'includes/footer.php'; ?>
