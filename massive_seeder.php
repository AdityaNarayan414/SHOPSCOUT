<?php
require_once 'includes/db.php';

// Set script timeout to unlimited as generating massive data can take time
set_time_limit(0);

echo "<h2>Starting Massive Data Seeder...</h2>";

$pdo->query("SET FOREIGN_KEY_CHECKS = 0;");
$tables = ['users', 'locations', 'shops', 'categories', 'products', 'product_images', 'inventory', 'cart', 'wishlist', 'orders', 'order_items', 'payments', 'reviews', 'ratings', 'comments', 'chat_messages', 'notifications', 'followers', 'price_history', 'search_history', 'recommendations', 'offers', 'analytics', 'admin_logs'];
foreach($tables as $table) {
    try {
        $pdo->query("TRUNCATE TABLE $table");
    } catch (Exception $e) { }
}
$pdo->query("SET FOREIGN_KEY_CHECKS = 1;");

echo "<p>All tables truncated successfully.</p>";

// --- 1. Categories ---
$categories = [
    'Electronics' => 'fa-laptop',
    'Furniture' => 'fa-couch',
    'Garments' => 'fa-shirt',
    'Spare Parts' => 'fa-wrench',
    'Groceries' => 'fa-basket-shopping',
    'Other' => 'fa-box'
];
$catIds = [];
$stmtCat = $pdo->prepare("INSERT INTO categories (name, icon) VALUES (?, ?)");
foreach($categories as $name => $icon) {
    $stmtCat->execute([$name, $icon]);
    $catIds[$name] = $pdo->lastInsertId();
}

// --- 2. Customers ---
$customerIds = [];
$hash = password_hash('password', PASSWORD_BCRYPT);
$stmtUser = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'customer')");
for($i=1; $i<=30; $i++) {
    $stmtUser->execute(["Customer $i", "customer$i@example.com", "90000000" . str_pad($i, 2, '0', STR_PAD_LEFT), $hash]);
    $customerIds[] = $pdo->lastInsertId();
}
echo "<p>30 Customers generated.</p>";

// --- 3. Shops & Owners ---
$shopData = [
    ['Tech Haven', 'Electronics', 'Electronics, Gadgets & Accessories', 'https://images.unsplash.com/photo-1550005973-e40d046fbbbc?w=500'],
    ['Mobile World', 'Mobile Accessories', 'Everything for your mobile', 'https://images.unsplash.com/photo-1580927752452-89d86da3fa0a?w=500'],
    ['Daily Fresh Mart', 'Groceries', 'Fresh groceries delivered daily', 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=500'],
    ['Super Saver Market', 'Groceries', 'Your neighborhood supermarket', 'https://images.unsplash.com/photo-1578916171728-46686eac8d58?w=500'],
    ['Style Icon Boutique', 'Fashion', 'Trendy fashion for all', 'https://images.unsplash.com/photo-1441984904996-e0b6ba687e04?w=500'],
    ['Step Right Footwear', 'Fashion', 'Shoes for every occasion', 'https://images.unsplash.com/photo-1549298916-b41d501d3772?w=500'],
    ['Active Sports Shop', 'Sports', 'Sports gear and equipment', 'https://images.unsplash.com/photo-1518611012118-696072aa579a?w=500'],
    ['Bookworm Paradise', 'Books', 'Novels, academia, and more', 'https://images.unsplash.com/photo-1526481280693-3bfa7568e0f3?w=500'],
    ['City Pharmacy', 'Medical', 'Medicines and health supplies', 'https://images.unsplash.com/photo-1587854692152-cbe668df9731?w=500'],
    ['Home Comforts', 'Home Appliances', 'Quality home appliances', 'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?w=500'],
    ['Compute IT', 'Electronics', 'Laptops, PCs and Peripherals', 'https://images.unsplash.com/photo-1593640408182-31c70c8268f5?w=500'],
    ['Paper & Pen', 'Stationery', 'School and office supplies', 'https://images.unsplash.com/photo-1513542789411-b6a5d4f31634?w=500'],
    ['Wood Crafters', 'Furniture', 'Premium wooden furniture', 'https://images.unsplash.com/photo-1524758631624-e2822e304c36?w=500'],
    ['Glow Cosmetics', 'Beauty', 'Beauty and personal care', 'https://images.unsplash.com/photo-1596462502278-27bf85033e5a?w=500'],
    ['Happy Paws Store', 'Pet Supplies', 'Everything for your pets', 'https://images.unsplash.com/photo-1583337130417-3346a1be7dee?w=500'],
    ['Gift Gallery', 'Stationery', 'Gifts and souvenirs', 'https://images.unsplash.com/photo-1549465220-1a8b9238cd48?w=500'],
    ['Kids Toys Zone', 'Fashion', 'Toys for all ages', 'https://images.unsplash.com/photo-1558060370-d644479cb6f7?w=500'],
    ['Chef Kitchenware', 'Kitchen', 'Kitchen tools and appliances', 'https://images.unsplash.com/photo-1556910103-1c02745aae4d?w=500'],
    ['Builder Hardware', 'Hardware', 'Tools and construction items', 'https://images.unsplash.com/photo-1530124566582-a618bc2615dc?w=500'],
    ['Tech Accessories Plus', 'Mobile Accessories', 'Cables, cases, and more', 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=500']
];

$shopIds = [];
$shopOwnerIds = [];
$stmtOwner = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'shopkeeper')");
$stmtShop = $pdo->prepare("INSERT INTO shops (owner_id, name, address, contact_number, opening_hours, latitude, longitude, delivery_available) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

foreach($shopData as $idx => $s) {
    // Insert Owner
    $stmtOwner->execute([$s[0] . ' Owner', "shop" . ($idx+1) . "@example.com", "80000000" . str_pad($idx+1, 2, '0', STR_PAD_LEFT), $hash]);
    $ownerId = $pdo->lastInsertId();
    $shopOwnerIds[] = $ownerId;
    
    // Delhi coordinates roughly
    $lat = 28.6139 + (rand(-50, 50) / 1000);
    $lng = 77.2090 + (rand(-50, 50) / 1000);
    
    $stmtShop->execute([$ownerId, $s[0], "Sector " . rand(1,50) . ", Main Market", "80000000" . str_pad($idx+1, 2, '0', STR_PAD_LEFT), "09:00 AM - 09:00 PM", $lat, $lng, rand(0,1) ? 1 : 0]);
    $shopIds[] = $pdo->lastInsertId();
}
echo "<p>20 Shops generated.</p>";

// --- 4. Products ---
// The user asked for specific products and 50+ total. We will map products to categories.
// To ensure price comparison, we will insert the same product name multiple times for different shops.
$productTemplate = [
    'Electronics' => [
        ['Wireless Earbuds', 1499, 'High quality sound.', 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?w=500'],
        ['Bluetooth Speaker', 1200, 'Portable wireless speaker.', 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=500'],
        ['Smart Watch', 2500, 'Fitness tracker watch.', 'https://images.unsplash.com/photo-1546868871-7041f2a55e12?w=500'],
        ['Power Bank', 800, '10000mAh power bank.', 'https://images.unsplash.com/photo-1609091839311-d5365f9ff1c5?w=500'],
        ['Gaming Mouse', 899, 'RGB optical mouse.', 'https://images.unsplash.com/photo-1527814050087-379381547969?w=500'],
        ['Mechanical Keyboard', 2499, 'Blue switch mechanical keyboard.', 'https://images.unsplash.com/photo-1595225476474-87563907a212?w=500'],
        ['Laptop Stand', 599, 'Adjustable aluminum stand.', 'https://images.unsplash.com/photo-1623916972049-cf916e788bc5?w=500'],
        ['USB Hub', 450, '4-port USB 3.0 Hub.', 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=500'],
        ['LED Monitor', 8500, '24-inch IPS Display.', 'https://images.unsplash.com/photo-1527443154391-507e9dc6c5cc?w=500'],
        ['External Hard Drive', 4200, '1TB USB 3.0 Drive.', 'https://images.unsplash.com/photo-1531492746076-161ca9bcad58?w=500']
    ],
    'Furniture' => [
        ['Study Chair', 2500, 'Ergonomic study chair.', 'https://images.unsplash.com/photo-1505843490538-5133c6c7d0e1?w=500'],
        ['Office Chair', 4500, 'Premium executive chair.', 'https://images.unsplash.com/photo-1592078615290-033ee584e267?w=500'],
        ['Computer Table', 3500, 'Wooden computer desk.', 'https://images.unsplash.com/photo-1518455027359-f3f8164ba6bd?w=500'],
        ['Office Desk', 5500, 'Large office desk with drawers.', 'https://images.unsplash.com/photo-1524758631624-e2822e304c36?w=500'],
        ['Bookshelf', 3200, '5-tier wooden bookshelf.', 'https://images.unsplash.com/photo-1594620302200-9a762244a156?w=500'],
        ['Wooden Stool', 800, 'Solid wood seating stool.', 'https://images.unsplash.com/photo-1506898667547-42e22a46e125?w=500'],
        ['Dining Chair', 1500, 'Comfortable dining chair.', 'https://images.unsplash.com/photo-1503602642458-232111445657?w=500'],
        ['TV Unit', 4800, 'Modern wooden TV stand.', 'https://images.unsplash.com/photo-1600607686527-6fb886090705?w=500'],
        ['Coffee Table', 2500, 'Glass top coffee table.', 'https://images.unsplash.com/photo-1533090481720-856c6e3c1fdc?w=500'],
        ['Shoe Rack', 1200, '4-layer metal shoe rack.', 'https://images.unsplash.com/photo-1595341888016-a392ef81b7de?w=500']
    ],
    'Garments' => [
        ['Men\'s T-Shirt', 399, 'Cotton printed t-shirt.', 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=500'],
        ['Women\'s T-Shirt', 399, 'Casual cotton t-shirt.', 'https://images.unsplash.com/photo-1503342217505-b0a15ec3261c?w=500'],
        ['Hoodie', 799, 'Warm winter hoodie.', 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?w=500'],
        ['Jeans', 999, 'Slim fit blue denim jeans.', 'https://images.unsplash.com/photo-1542272604-787c3835535d?w=500'],
        ['Formal Shirt', 899, 'White crisp formal shirt.', 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?w=500'],
        ['Kurti', 699, 'Designer cotton kurti.', 'https://images.unsplash.com/photo-1617627143750-d86bc21e42bb?w=500'],
        ['Jacket', 2499, 'Leather jacket for winter.', 'https://images.unsplash.com/photo-1551028719-00167b16eac5?w=500'],
        ['Track Pants', 599, 'Comfortable sports track pants.', 'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?w=500'],
        ['Sports Wear', 899, 'Dry-fit active wear set.', 'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?w=500'],
        ['Kids Clothing Set', 799, 'Cotton playwear for kids.', 'https://images.unsplash.com/photo-1519238263530-99bea67b0b63?w=500']
    ],
    'Spare Parts' => [
        ['Bike Helmet', 1200, 'ISI certified full face helmet.', 'https://images.unsplash.com/photo-1558981806-ec527fa84c39?w=500'],
        ['Engine Oil', 450, 'Premium synthetic engine oil 1L.', 'https://images.unsplash.com/photo-1620055106571-081923ec5d5e?w=500'],
        ['Spark Plug', 150, 'High performance spark plug.', 'https://images.unsplash.com/photo-1587522502847-06df4c740cba?w=500'],
        ['Brake Pads', 300, 'Durable disc brake pads.', 'https://images.unsplash.com/photo-1485965120184-e220f721d03e?w=500'],
        ['Car Battery', 4500, '12V Maintenance free battery.', 'https://images.unsplash.com/photo-1620055106571-081923ec5d5e?w=500'],
        ['Bike Mirror', 250, 'Rear view mirror set.', 'https://images.unsplash.com/photo-1558981806-ec527fa84c39?w=500'],
        ['Headlight Bulb', 400, 'Super bright LED bulb.', 'https://images.unsplash.com/photo-1552554705-7284f494bc26?w=500'],
        ['Air Filter', 200, 'High flow air filter.', 'https://images.unsplash.com/photo-1587522502847-06df4c740cba?w=500'],
        ['Clutch Cable', 150, 'Heavy duty clutch cable.', 'https://images.unsplash.com/photo-1485965120184-e220f721d03e?w=500'],
        ['Tyre Repair Kit', 350, 'Tubeless tyre puncture kit.', 'https://images.unsplash.com/photo-1510266299105-0814bbd5e5cf?w=500']
    ],
    'Groceries' => [
        ['Rice', 350, 'Premium basmati rice 5kg.', 'https://images.unsplash.com/photo-1586201375761-83865001e8ac?w=500'],
        ['Wheat Flour', 200, 'Whole wheat flour 5kg.', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=500'],
        ['Sugar', 50, 'Refined white sugar 1kg.', 'https://images.unsplash.com/photo-1622484211148-71329c314055?w=500'],
        ['Tea Powder', 120, 'Strong black tea 250g.', 'https://images.unsplash.com/photo-1563822249548-9a72b6353cd1?w=500'],
        ['Cooking Oil', 150, 'Refined sunflower oil 1L.', 'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?w=500'],
        ['Milk Packet', 60, 'Fresh toned milk 1L.', 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=500'],
        ['Biscuits', 30, 'Chocolate chip cookies.', 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?w=500'],
        ['Salt', 20, 'Iodized table salt 1kg.', 'https://images.unsplash.com/photo-1518110925495-2bd96e210173?w=500'],
        ['Eggs', 70, 'Farm fresh brown eggs 6pcs.', 'https://images.unsplash.com/photo-1587486913049-53fc88980cfc?w=500'],
        ['Bread', 45, 'Freshly baked whole wheat bread.', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=500']
    ],
    'Other' => [
        ['Dog Food', 900, 'Dry food for adult dogs 3kg.', 'https://images.unsplash.com/photo-1583337130417-3346a1be7dee?w=500'],
        ['Cat Food', 450, 'Dry cat food 1.2kg.', 'https://images.unsplash.com/photo-1583337130417-3346a1be7dee?w=500'],
        ['Gift Box', 250, 'Decorative empty gift box.', 'https://images.unsplash.com/photo-1549465220-1a8b9238cd48?w=500'],
        ['Water Bottle', 300, '1L stainless steel bottle.', 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=500'],
        ['School Bag', 800, 'Waterproof backpack.', 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=500'],
        ['Notebook', 50, 'A4 size ruled notebook.', 'https://images.unsplash.com/photo-1531346878377-a5be20888e57?w=500'],
        ['Pen Set', 100, 'Pack of 5 ball pens.', 'https://images.unsplash.com/photo-1585336261022-680e295ce3fe?w=500'],
        ['Toy Car', 350, 'Remote control toy car.', 'https://images.unsplash.com/photo-1581235720704-06d3acfcb36f?w=500'],
        ['Board Game', 500, 'Classic family board game.', 'https://images.unsplash.com/photo-1610890716175-34538df053df?w=500'],
        ['Umbrella', 250, 'Compact folding umbrella.', 'https://images.unsplash.com/photo-1551028719-00167b16eac5?w=500']
    ]
];

$productIds = []; // To store created products
$stmtProd = $pdo->prepare("INSERT INTO products (shop_id, category_id, title, description, price, availability) VALUES (?, ?, ?, ?, ?, 1)");
$stmtInv = $pdo->prepare("INSERT INTO inventory (product_id, stock_quantity) VALUES (?, ?)");
$stmtImg = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");

$totalProductsCreated = 0;
foreach($productTemplate as $catName => $products) {
    if(!isset($catIds[$catName])) continue;
    $cid = $catIds[$catName];
    
    foreach($products as $p) {
        // Create 2-4 variations of this product in different shops to allow price comparison
        $numVariations = rand(2, 4);
        // Pick random shops
        $randomShops = (array) array_rand(array_flip($shopIds), $numVariations);
        
        foreach($randomShops as $sId) {
            // vary price slightly (+/- 10%)
            $variation = $p[1] * (rand(-10, 10) / 100);
            $finalPrice = round($p[1] + $variation);
            
            $stmtProd->execute([$sId, $cid, $p[0], $p[2], $finalPrice]);
            $pid = $pdo->lastInsertId();
            $productIds[] = $pid;
            
            // Random stock (some low stock)
            $stock = rand(1, 100);
            if(rand(1, 10) > 8) $stock = rand(1, 5); // 20% chance of low stock
            $stmtInv->execute([$pid, $stock]);
            
            // Image
            $stmtImg->execute([$pid, $p[3]]);
            $totalProductsCreated++;
        }
    }
}
echo "<p>$totalProductsCreated Products generated with variations for Price Comparison.</p>";

// --- 5. Reviews & Ratings ---
$stmtRev = $pdo->prepare("INSERT INTO reviews (user_id, target_id, type, rating, comment, created_at) VALUES (?, ?, ?, ?, ?, ?)");
$stmtRat = $pdo->prepare("INSERT INTO ratings (target_id, type, average_rating, total_reviews) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE average_rating=?, total_reviews=?");

$reviewComments = [
    "Great quality product.", "Value for money.", "Delivery was quick.", "Packaging was excellent.", 
    "Product matched description.", "Highly recommended.", "Not bad for the price.", "Works perfectly fine."
];
$shopComments = [
    "Helpful owner and reasonable prices.", "Wide variety of products.", "Quick response in chat.", 
    "Fast delivery service.", "Great neighborhood store.", "Very polite staff."
];

// Product Reviews (3-20 per product)
foreach($productIds as $pid) {
    $numRev = rand(3, 20);
    $totalRating = 0;
    for($i=0; $i<$numRev; $i++) {
        $uId = $customerIds[array_rand($customerIds)];
        $rating = rand(3, 5); // mostly positive
        $totalRating += $rating;
        $comment = $reviewComments[array_rand($reviewComments)];
        $date = date('Y-m-d H:i:s', strtotime('-'.rand(1, 90).' days'));
        try {
            $stmtRev->execute([$uId, $pid, 'product', $rating, $comment, $date]);
        } catch (Exception $e) {} // ignore duplicates if user reviews same product
    }
    $avg = round($totalRating / $numRev, 1);
    $stmtRat->execute([$pid, 'product', $avg, $numRev, $avg, $numRev]);
}

// Shop Reviews (5-30 per shop)
foreach($shopIds as $sid) {
    $numRev = rand(5, 30);
    $totalRating = 0;
    for($i=0; $i<$numRev; $i++) {
        $uId = $customerIds[array_rand($customerIds)];
        $rating = rand(3, 5);
        $totalRating += $rating;
        $comment = $shopComments[array_rand($shopComments)];
        $date = date('Y-m-d H:i:s', strtotime('-'.rand(1, 90).' days'));
        try {
            $stmtRev->execute([$uId, $sid, 'shop', $rating, $comment, $date]);
        } catch (Exception $e) {}
    }
    $avg = round($totalRating / $numRev, 1);
    $stmtRat->execute([$sid, 'shop', $avg, $numRev, $avg, $numRev]);
}
echo "<p>Thousands of Reviews & Ratings generated.</p>";

// --- 6. Orders ---
$stmtOrder = $pdo->prepare("INSERT INTO orders (user_id, shop_id, total_amount, status, delivery_address, created_at) VALUES (?, ?, ?, ?, ?, ?)");
$stmtOrderItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
$stmtPayment = $pdo->prepare("INSERT INTO payments (order_id, payment_method, payment_status) VALUES (?, ?, 'Completed')");
$stmtAnalytics = $pdo->prepare("INSERT INTO analytics (shop_id, metric_date, total_sales, total_orders) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE total_sales = total_sales + ?, total_orders = total_orders + 1");

$statuses = ['Pending', 'Accepted', 'Packed', 'Shipped', 'Out For Delivery', 'Delivered', 'Cancelled'];
$payMethods = ['COD', 'UPI', 'CARD'];

for($i=0; $i<150; $i++) {
    try {
        $uId = $customerIds[array_rand($customerIds)];
        // pick a random product
        $pid = $productIds[array_rand($productIds)];
        // get shop and price
        $prodInfo = $pdo->query("SELECT shop_id, price FROM products WHERE id = $pid")->fetch();
        if(!$prodInfo) continue;
        $shopId = $prodInfo['shop_id'];
        $price = $prodInfo['price'];
        $qty = rand(1, 3);
        $total = $price * $qty;
        
        $status = $statuses[array_rand($statuses)];
        // mostly delivered
        if(rand(1, 10) > 3) $status = 'Delivered';
        
        // date in last 3 months
        $date = date('Y-m-d H:i:s', strtotime('-'.rand(0, 90).' days'));
        
        $stmtOrder->execute([$uId, $shopId, $total, $status, "123 Random Customer Address", $date]);
        $orderId = $pdo->lastInsertId();
        
        $stmtOrderItem->execute([$orderId, $pid, $qty, $price]);
        $stmtPayment->execute([$orderId, $payMethods[array_rand($payMethods)]]);
        
        // Analytics
        if ($status === 'Delivered') {
            $metricDate = date('Y-m-d', strtotime($date));
            $stmtAnalytics->execute([$shopId, $metricDate, $total, $total]);
        }
    } catch (Exception $e) {
        echo "<p>Order Error: " . $e->getMessage() . "</p>";
        break;
    }
}
echo "<p>150 Orders and Analytics generated.</p>";

// --- 7. Chat Messages ---
$stmtChat = $pdo->prepare("INSERT INTO chat_messages (sender_id, receiver_id, product_id, content, timestamp) VALUES (?, ?, ?, ?, ?)");
$customerMsgs = [
    "Is this product available?", "Can you deliver today?", "Do you offer any discounts?", "What are the dimensions?", "Is it an original product?"
];
$shopMsgs = [
    "Yes, it is currently in stock.", "Yes, delivery is available.", "Prices are fixed, sir.", "Please check the description.", "100% original with warranty."
];

for($i=0; $i<100; $i++) {
    try {
        $uId = $customerIds[array_rand($customerIds)];
        $sOwnerId = $shopOwnerIds[array_rand($shopOwnerIds)];
        // Customer sends
        $stmtChat->execute([$uId, $sOwnerId, null, $customerMsgs[array_rand($customerMsgs)], date('Y-m-d H:i:s', strtotime('-'.rand(1, 30).' days'))]);
        // Shopkeeper replies
        $stmtChat->execute([$sOwnerId, $uId, null, $shopMsgs[array_rand($shopMsgs)], date('Y-m-d H:i:s', strtotime('-'.rand(0, 30).' days'))]);
    } catch(Exception $e) { echo "<p>Chat Error: " . $e->getMessage() . "</p>"; break; }
}
echo "<p>Chat messages generated.</p>";

// --- 8. Wishlist ---
$stmtWish = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
for($i=0; $i<50; $i++) {
    $uId = $customerIds[array_rand($customerIds)];
    $pid = $productIds[array_rand($productIds)];
    try {
        $stmtWish->execute([$uId, $pid]);
    } catch(Exception $e) {}
}
echo "<p>Wishlist items generated.</p>";

// --- 9. Recommendations ---
// Simple random recs
$stmtRec = $pdo->prepare("INSERT INTO recommendations (user_id, product_id, score) VALUES (?, ?, ?)");
foreach($customerIds as $cId) {
    for($i=0; $i<5; $i++) {
        try {
            $stmtRec->execute([$cId, $productIds[array_rand($productIds)], rand(70, 99)]);
        } catch(Exception $e) {}
    }
}
echo "<p>Recommendations generated.</p>";

echo "<h2>All Data Generated Successfully!</h2>";
echo "<a href='index.php'>Go to Homepage</a>";
?>
