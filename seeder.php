<?php
require_once 'includes/db.php';

echo "Starting Database Seed...\n";

// 1. Seed Categories
$categories = [
    ['Electronics', 'fa-laptop'],
    ['Furniture', 'fa-couch'],
    ['Garments', 'fa-shirt'],
    ['Spare Parts', 'fa-gears'],
    ['Groceries', 'fa-basket-shopping'],
    ['Other', 'fa-box']
];

$pdo->query("TRUNCATE TABLE categories");
$stmt = $pdo->prepare("INSERT INTO categories (name, icon) VALUES (?, ?)");
foreach ($categories as $cat) {
    $stmt->execute($cat);
}
echo "Categories seeded.\n";

// 2. Seed Users (1 Customer, 3 Shopkeepers)
$pdo->query("SET FOREIGN_KEY_CHECKS = 0;");
$pdo->query("TRUNCATE TABLE users");
$pdo->query("TRUNCATE TABLE shops");
$pdo->query("TRUNCATE TABLE products");
$pdo->query("TRUNCATE TABLE inventory");
$pdo->query("TRUNCATE TABLE product_images");
$pdo->query("SET FOREIGN_KEY_CHECKS = 1;");

$hash = password_hash('password', PASSWORD_BCRYPT);
// Customer
$pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)")
    ->execute(['Test Customer', 'customer@example.com', '9999999999', $hash, 'customer']);

// Shopkeepers
$shopkeepers = [
    ['Tech Hub', 'tech@example.com', 'Electronics & Gadgets'],
    ['Comfort Living', 'furniture@example.com', 'Premium Furniture'],
    ['Daily Mart', 'grocery@example.com', 'Groceries & Daily Needs']
];

$shops = [];
foreach ($shopkeepers as $index => $sk) {
    $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)")
        ->execute([$sk[0] . ' Owner', $sk[1], '888888888' . $index, $hash, 'shopkeeper']);
    $owner_id = $pdo->lastInsertId();
    
    // Create Shop for them with random nearby lat/lng (assuming central point around 28.6139, 77.2090 - Delhi)
    $lat = 28.6139 + (rand(-100, 100) / 10000);
    $lng = 77.2090 + (rand(-100, 100) / 10000);
    
    $pdo->prepare("INSERT INTO shops (owner_id, name, address, contact_number, opening_hours, latitude, longitude, delivery_available) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$owner_id, $sk[0], "123 Market Road, Shop $index", "777777777$index", "10 AM - 9 PM", $lat, $lng, 1]);
    $shops[] = $pdo->lastInsertId();
}
echo "Users and Shops seeded.\n";

// 3. Seed Products
$products_data = [
    'Electronics' => [
        ['Wireless Earbuds', 1499, 'High quality bass earbuds with noise cancellation.', 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?w=500&q=80'],
        ['Smart Watch Series 5', 2999, 'Fitness tracking and notifications on your wrist.', 'https://images.unsplash.com/photo-1546868871-7041f2a55e12?w=500&q=80'],
        ['Bluetooth Speaker', 999, 'Portable waterproof speaker with 12h battery.', 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=500&q=80'],
        ['Fast Charger 20W', 499, 'Type-C fast charging adapter.', 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=500&q=80'],
        ['Gaming Mouse', 899, 'RGB gaming mouse with 6 programmable buttons.', 'https://images.unsplash.com/photo-1527814050087-379381547969?w=500&q=80'],
        ['Mechanical Keyboard', 2499, 'Blue switch mechanical keyboard.', 'https://images.unsplash.com/photo-1595225476474-87563907a212?w=500&q=80']
    ],
    'Furniture' => [
        ['Wooden Dining Table', 12000, 'Solid oak dining table for 6 people.', 'https://images.unsplash.com/photo-1604578762246-41134e37f9cc?w=500&q=80'],
        ['Ergonomic Office Chair', 4500, 'Comfortable chair with lumbar support.', 'https://images.unsplash.com/photo-1505843490538-5133c6c7d0e1?w=500&q=80'],
        ['Velvet Sofa 3-Seater', 18000, 'Premium velvet fabric sofa.', 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=500&q=80'],
        ['Coffee Table', 2500, 'Glass top coffee table with wooden base.', 'https://images.unsplash.com/photo-1533090481720-856c6e3c1fdc?w=500&q=80'],
        ['Bookshelf', 3200, '5-tier wooden bookshelf.', 'https://images.unsplash.com/photo-1594620302200-9a762244a156?w=500&q=80']
    ],
    'Garments' => [
        ['Men Cotton T-Shirt', 499, '100% pure cotton comfortable t-shirt.', 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=500&q=80'],
        ['Denim Jeans', 1299, 'Slim fit blue denim jeans.', 'https://images.unsplash.com/photo-1542272604-787c3835535d?w=500&q=80'],
        ['Winter Jacket', 2499, 'Warm and water-resistant winter jacket.', 'https://images.unsplash.com/photo-1551028719-00167b16eac5?w=500&q=80'],
        ['Running Shoes', 1599, 'Lightweight breathable running shoes.', 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=500&q=80'],
        ['Formal Shirt', 899, 'White crisp formal shirt for office wear.', 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?w=500&q=80']
    ],
    'Groceries' => [
        ['Organic Apples (1kg)', 250, 'Fresh organic red apples.', 'https://images.unsplash.com/photo-1560806887-1e4cd0b6fd6c?w=500&q=80'],
        ['Whole Wheat Bread', 45, 'Freshly baked whole wheat bread.', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=500&q=80'],
        ['Almonds (500g)', 450, 'Premium quality raw almonds.', 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=500&q=80'],
        ['Milk (1 Liter)', 60, 'Fresh toned milk.', 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=500&q=80'],
        ['Rice (5kg)', 350, 'Long grain basmati rice.', 'https://images.unsplash.com/photo-1586201375761-83865001e8ac?w=500&q=80']
    ],
    'Spare Parts' => [
        ['Car Wiper Blades', 350, 'Set of 2 universal wiper blades.', 'https://images.unsplash.com/photo-1510266299105-0814bbd5e5cf?w=500&q=80'],
        ['Motorcycle Engine Oil 1L', 450, 'Premium synthetic engine oil.', 'https://images.unsplash.com/photo-1620055106571-081923ec5d5e?w=500&q=80'],
        ['Bicycle Brake Pads', 150, 'Durable rubber brake pads.', 'https://images.unsplash.com/photo-1485965120184-e220f721d03e?w=500&q=80'],
        ['LED Headlight Bulb', 800, 'Super bright white LED bulb.', 'https://images.unsplash.com/photo-1552554705-7284f494bc26?w=500&q=80'],
        ['Spark Plug Set', 600, 'High performance spark plugs.', 'https://images.unsplash.com/photo-1587522502847-06df4c740cba?w=500&q=80']
    ],
    'Other' => [
        ['Yoga Mat', 499, 'Anti-slip thick yoga mat.', 'https://images.unsplash.com/photo-1601122678619-75f850e0eb86?w=500&q=80'],
        ['Notebook Set', 200, 'Pack of 3 ruled notebooks.', 'https://images.unsplash.com/photo-1531346878377-a5be20888e57?w=500&q=80'],
        ['Stainless Steel Bottle', 350, '1L thermal insulated bottle.', 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=500&q=80'],
        ['Indoor Plant', 250, 'Snake plant in a ceramic pot.', 'https://images.unsplash.com/photo-1485955900006-10f4d324d411?w=500&q=80'],
        ['Dog Food (3kg)', 800, 'Premium dry food for adult dogs.', 'https://images.unsplash.com/photo-1583337130417-3346a1be7dee?w=500&q=80']
    ]
];

$stmtProd = $pdo->prepare("INSERT INTO products (shop_id, category_id, title, description, price, availability) VALUES (?, ?, ?, ?, ?, 1)");
$stmtInv = $pdo->prepare("INSERT INTO inventory (product_id, stock_quantity) VALUES (?, ?)");
$stmtImg = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");

foreach ($products_data as $cat_name => $items) {
    // Get category ID
    $cat_id = $pdo->query("SELECT id FROM categories WHERE name = '$cat_name'")->fetchColumn();
    
    foreach ($items as $index => $item) {
        // Assign to a random shop
        $shop_id = $shops[array_rand($shops)];
        
        // Insert Product
        $stmtProd->execute([$shop_id, $cat_id, $item[0], $item[2], $item[1]]);
        $product_id = $pdo->lastInsertId();
        
        // Insert Inventory
        $stmtInv->execute([$product_id, rand(10, 50)]);
        
        // Insert Image
        $stmtImg->execute([$product_id, $item[3]]);
    }
}

echo "Products seeded successfully! Database is now populated.\n";
?>
