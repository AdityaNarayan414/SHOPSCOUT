<?php
require_once '../includes/db.php';
require_once '../includes/security.php';
if (isset($_SESSION["role"]) && $_SESSION["role"] === "shopkeeper") { header("Location: ../seller/dashboard.php"); exit; }

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch cart items
$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.quantity, p.id as product_id, p.title, p.price,
           s.id as shop_id, s.name as shop_name, s.delivery_available, s.address as shop_address,
           (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url
    FROM cart c
    JOIN products p ON c.product_id = p.id
    JOIN shops s ON p.shop_id = s.id
    WHERE c.user_id = ?
    ORDER BY s.name ASC, c.created_at DESC
");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll();

// Group by shop and delivery status
$deliverable_shops = [];
$pickup_shops = [];
$delivery_total = 0;
$pickup_total = 0;

foreach ($items as $item) {
    $shop_id = $item['shop_id'];
    $is_delivery = $item['delivery_available'] == 1;
    
    if ($is_delivery) {
        if (!isset($deliverable_shops[$shop_id])) {
            $deliverable_shops[$shop_id] = [
                'id' => $shop_id,
                'name' => $item['shop_name'],
                'items' => [],
                'subtotal' => 0
            ];
        }
        $item_total = $item['price'] * $item['quantity'];
        $deliverable_shops[$shop_id]['subtotal'] += $item_total;
        $delivery_total += $item_total;
        $deliverable_shops[$shop_id]['items'][] = $item;
    } else {
        if (!isset($pickup_shops[$shop_id])) {
            $pickup_shops[$shop_id] = [
                'id' => $shop_id,
                'name' => $item['shop_name'],
                'address' => $item['shop_address'],
                'items' => [],
                'subtotal' => 0
            ];
        }
        $item_total = $item['price'] * $item['quantity'];
        $pickup_shops[$shop_id]['subtotal'] += $item_total;
        $pickup_total += $item_total;
        $pickup_shops[$shop_id]['items'][] = $item;
    }
}

// Fetch saved for later items
$stmtSaved = $pdo->prepare("
    SELECT sfl.id as saved_id, p.id as product_id, p.title, p.price,
           s.name as shop_name,
           (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url
    FROM saved_for_later sfl
    JOIN products p ON sfl.product_id = p.id
    JOIN shops s ON p.shop_id = s.id
    WHERE sfl.user_id = ?
    ORDER BY sfl.created_at DESC
");
$stmtSaved->execute([$user_id]);
$saved_items = $stmtSaved->fetchAll();

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 animate-fade-in mb-20">
    <div class="flex items-center justify-between mb-8">
        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
            <i class="fa-solid fa-cart-shopping text-primary"></i> Your Cart
        </h1>
        <?php if(count($items) > 0): ?>
            <span class="text-sm font-bold bg-indigo-100 text-primary dark:bg-slate-800 dark:text-indigo-400 px-3 py-1 rounded-full"><?= count($items) ?> Items</span>
        <?php endif; ?>
    </div>

    <?php if (count($items) > 0): ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 space-y-8">
                
                <?php if (count($deliverable_shops) > 0): ?>
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center"><i class="fa-solid fa-truck text-green-500 mr-2"></i> Ready for Delivery</h2>
                    <div class="space-y-6">
                        <?php foreach ($deliverable_shops as $shop_id => $shop): ?>
                            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden border-t-4 border-t-green-500">
                                <div class="bg-gray-50 dark:bg-slate-700 px-6 py-4 flex justify-between items-center border-b border-gray-200 dark:border-gray-700">
                                    <h3 class="text-xl font-bold text-gray-900 dark:text-white flex items-center">
                                        <i class="fa-solid fa-store text-primary mr-2"></i> <?= htmlspecialchars($shop['name']) ?>
                                    </h3>
                                    <form action="../api/cart_action.php" method="POST" class="inline">
                                        <?php csrf_field(); ?>
                                        <input type="hidden" name="action" value="clear_shop">
                                        <input type="hidden" name="shop_id" value="<?= $shop_id ?>">
                                        <button type="submit" class="text-sm font-medium text-red-500 hover:text-red-700 px-3 py-1.5 rounded-lg transition-colors bg-red-50 hover:bg-red-100 dark:bg-red-900/20 dark:hover:bg-red-900/40">Remove All</button>
                                    </form>
                                </div>
                                <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                                    <?php foreach ($shop['items'] as $item): ?>
                                        <li class="p-6 flex flex-col sm:flex-row gap-6">
                                            <div class="w-full sm:w-24 h-24 bg-gray-100 dark:bg-slate-700 rounded-xl overflow-hidden flex-shrink-0 border border-gray-200 dark:border-gray-600">
                                                <?php if($item['image_url']): ?>
                                                    <img src="<?= htmlspecialchars($item['image_url']) ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <div class="w-full h-full flex items-center justify-center text-gray-400"><i class="fa-solid fa-image text-2xl"></i></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex-1 flex flex-col justify-between">
                                                <div class="flex justify-between items-start">
                                                    <h4 class="text-lg font-bold text-gray-900 dark:text-white line-clamp-1 pr-4">
                                                        <a href="product.php?id=<?= $item['product_id'] ?>" class="hover:text-primary"><?= htmlspecialchars($item['title']) ?></a>
                                                    </h4>
                                                    <div class="flex gap-2">
                                                        <form action="../api/cart_action.php" method="POST">
                                                            <?php csrf_field(); ?>
                                                            <input type="hidden" name="action" value="remove">
                                                            <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                                            <button type="submit" class="text-gray-400 hover:text-red-500 p-1"><i class="fa-solid fa-trash"></i></button>
                                                        </form>
                                                    </div>
                                                </div>
                                                <p class="text-primary font-bold mt-1 mb-4">₹<?= number_format($item['price'], 2) ?></p>
                                                <div class="flex items-center gap-4">
                                                    <form action="../api/cart_action.php" method="POST" class="flex items-center border border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden">
                                                        <?php csrf_field(); ?>
                                                        <input type="hidden" name="action" value="update">
                                                        <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                                        <button type="button" onclick="this.parentNode.querySelector('input[type=number]').stepDown(); this.parentNode.submit();" class="px-3 py-1.5 bg-gray-50 hover:bg-gray-100 dark:bg-slate-700 dark:hover:bg-slate-600"><i class="fa-solid fa-minus text-xs"></i></button>
                                                        <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" onchange="this.form.submit()" class="w-12 text-center text-sm font-medium border-x border-gray-300 dark:border-gray-600 py-1.5 dark:bg-slate-800 dark:text-white">
                                                        <button type="button" onclick="this.parentNode.querySelector('input[type=number]').stepUp(); this.parentNode.submit();" class="px-3 py-1.5 bg-gray-50 hover:bg-gray-100 dark:bg-slate-700 dark:hover:bg-slate-600"><i class="fa-solid fa-plus text-xs"></i></button>
                                                    </form>
                                                </div>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (count($pickup_shops) > 0): ?>
                <div class="mb-8 opacity-90">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center"><i class="fa-solid fa-store text-orange-500 mr-2"></i> Pickup & Pay at Shop</h2>
                    <div class="space-y-6">
                        <?php foreach ($pickup_shops as $shop_id => $shop): ?>
                            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden border-t-4 border-t-orange-500 relative">
                                <div class="bg-orange-50 dark:bg-orange-900/20 px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-gray-200 dark:border-gray-700 gap-4">
                                    <div>
                                        <h3 class="text-xl font-bold text-gray-900 dark:text-white flex items-center">
                                            <i class="fa-solid fa-shop text-orange-600 dark:text-orange-400 mr-2"></i> <?= htmlspecialchars($shop['name']) ?>
                                        </h3>
                                        <p class="text-sm text-gray-600 dark:text-gray-400 mt-1"><i class="fa-solid fa-location-dot mr-1"></i> <?= htmlspecialchars($shop['address']) ?></p>
                                    </div>
                                    <div class="flex flex-col gap-2 items-end">
                                        <form action="../api/cart_action.php" method="POST">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="action" value="clear_shop">
                                            <input type="hidden" name="shop_id" value="<?= $shop_id ?>">
                                            <button type="submit" class="text-xs font-medium text-red-500 hover:text-red-700 underline">Remove items</button>
                                        </form>
                                    </div>
                                </div>
                                <ul class="divide-y divide-gray-100 dark:divide-gray-700 filter grayscale-[20%]">
                                    <?php foreach ($shop['items'] as $item): ?>
                                        <li class="p-6 flex flex-col sm:flex-row gap-6">
                                            <div class="w-full sm:w-20 h-20 bg-gray-100 dark:bg-slate-700 rounded-xl overflow-hidden flex-shrink-0 border border-gray-200 dark:border-gray-600">
                                                <?php if($item['image_url']): ?>
                                                    <img src="<?= htmlspecialchars($item['image_url']) ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <div class="w-full h-full flex items-center justify-center text-gray-400"><i class="fa-solid fa-image text-xl"></i></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex-1 flex flex-col justify-between">
                                                <div class="flex justify-between items-start">
                                                    <h4 class="text-base font-bold text-gray-900 dark:text-white line-clamp-1">
                                                        <a href="product.php?id=<?= $item['product_id'] ?>" class="hover:text-primary"><?= htmlspecialchars($item['title']) ?></a>
                                                    </h4>
                                                    <div class="text-sm font-bold text-gray-900 dark:text-white">x<?= $item['quantity'] ?></div>
                                                </div>
                                                <p class="text-gray-600 dark:text-gray-400 font-medium mt-1">₹<?= number_format($item['price'], 2) ?></p>
                                                <p class="text-xs text-orange-600 dark:text-orange-400 mt-2 font-medium">This item belongs to a pickup-only store and cannot be included in online payment.</p>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="bg-gray-50 dark:bg-slate-750 px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
                                    <span class="font-bold text-gray-700 dark:text-gray-300">Shop Total:</span>
                                    <span class="font-bold text-xl text-gray-900 dark:text-white">₹<?= number_format($shop['subtotal'], 2) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

            </div>

            <!-- Order Summary Sidebar -->
            <div class="lg:col-span-1">
                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-6 sticky top-24">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white border-b border-gray-200 dark:border-gray-700 pb-4 mb-4">Cart Summary</h3>
                    
                    <div class="space-y-3 mb-6">
                        <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400">
                            <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-green-500 mr-2"></span> Delivery Items</span>
                            <span class="font-medium text-gray-900 dark:text-white">₹<?= number_format($delivery_total, 2) ?></span>
                        </div>
                        <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400">
                            <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-orange-500 mr-2"></span> Pickup Items</span>
                            <span class="font-medium text-gray-900 dark:text-white">₹<?= number_format($pickup_total, 2) ?></span>
                        </div>
                    </div>
                    
                    <div class="border-t border-gray-200 dark:border-gray-700 pt-4 mb-6">
                        <div class="flex justify-between items-end mb-2">
                            <span class="text-sm font-bold text-gray-600 dark:text-gray-400">Payable Online (Delivery)</span>
                            <span class="text-3xl font-black text-primary">₹<?= number_format($delivery_total, 2) ?></span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 text-right">Pickup items are paid at store.</p>
                    </div>

                    <?php if ($delivery_total > 0): ?>
                        <a href="checkout.php" class="w-full flex justify-center items-center gap-2 bg-primary hover:bg-primary-hover text-white font-bold py-4 px-4 rounded-xl shadow-lg transition-all hover-scale">
                            Proceed to Checkout <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    <?php else: ?>
                        <button disabled class="w-full flex justify-center items-center gap-2 bg-gray-300 dark:bg-gray-700 text-gray-500 dark:text-gray-400 font-bold py-4 px-4 rounded-xl cursor-not-allowed">
                            Nothing to checkout online
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div></div>
    <?php else: ?>
        <div class="text-center py-24 bg-white dark:bg-slate-800 rounded-3xl shadow-sm border border-gray-100 dark:border-gray-700 max-w-2xl mx-auto">
            <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-indigo-50 dark:bg-slate-700 mb-6 text-primary shadow-inner">
                <i class="fa-solid fa-cart-arrow-down text-4xl"></i>
            </div>
            <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-3">Your cart is empty</h2>
            <p class="text-gray-500 dark:text-gray-400 mb-8 max-w-sm mx-auto">Looks like you haven't added anything to your cart yet. Discover amazing products from local shops.</p>
            <a href="search.php" class="inline-flex items-center justify-center px-8 py-4 border border-transparent text-lg font-bold rounded-xl text-white bg-primary hover:bg-primary-hover transition-colors shadow-lg hover-scale">
                Start Shopping
            </a>
        </div>
    <?php endif; ?>

    <!-- Saved for Later Section -->
    <?php if(count($saved_items) > 0): ?>
    <div class="mt-16 mb-8">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6 flex items-center gap-2">
            <i class="fa-solid fa-bookmark text-accent"></i> Saved for Later (<?= count($saved_items) ?>)
        </h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">
            <?php foreach($saved_items as $p): ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all hover-scale flex flex-col group">
                    <div class="relative h-40 overflow-hidden bg-gray-100 dark:bg-slate-700">
                        <?php if($p['image_url']): ?>
                            <img src="<?= htmlspecialchars($p['image_url']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-gray-400"><i class="fa-solid fa-image text-3xl"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="p-4 flex-1 flex flex-col relative z-10">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white line-clamp-2 mb-1"><a href="product.php?id=<?= $p['product_id'] ?>" class="hover:text-primary"><?= htmlspecialchars($p['title']) ?></a></h3>
                        <p class="text-xs text-gray-500 mb-2 truncate"><i class="fa-solid fa-store mr-1 text-gray-400"></i> <?= htmlspecialchars($p['shop_name']) ?></p>
                        <p class="text-lg font-black text-gray-900 dark:text-white mb-4">₹<?= number_format($p['price'], 2) ?></p>
                        <form action="../api/cart_action.php" method="POST" class="mt-auto">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="move_to_cart_from_saved">
                            <input type="hidden" name="saved_id" value="<?= $p['saved_id'] ?>">
                            <button type="submit" class="w-full bg-primary/10 hover:bg-primary text-primary hover:text-white text-sm font-bold py-2 rounded-lg transition-colors border border-primary/20 hover:border-transparent">
                                Move to Cart
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
input[type=number]::-webkit-inner-spin-button, 
input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
input[type=number] { -moz-appearance: textfield; }
</style>

<?php require_once 'includes/footer.php'; ?>
