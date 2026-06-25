<?php
require_once 'includes/db.php';

try {
    // 1. users
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        phone VARCHAR(20),
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('customer', 'shopkeeper', 'admin') DEFAULT 'customer',
        address TEXT,
        latitude DECIMAL(10, 8),
        longitude DECIMAL(11, 8),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 2. locations (saved locations for users)
    $pdo->exec("CREATE TABLE IF NOT EXISTS locations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        label VARCHAR(50),
        address TEXT NOT NULL,
        latitude DECIMAL(10, 8),
        longitude DECIMAL(11, 8),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // 3. shops
    $pdo->exec("CREATE TABLE IF NOT EXISTS shops (
        id INT AUTO_INCREMENT PRIMARY KEY,
        owner_id INT NOT NULL,
        name VARCHAR(150) NOT NULL,
        address TEXT NOT NULL,
        contact_number VARCHAR(20),
        opening_hours VARCHAR(100),
        latitude DECIMAL(10, 8),
        longitude DECIMAL(11, 8),
        delivery_available BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // 4. categories
    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        icon VARCHAR(50)
    )");

    // 5. products
    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        shop_id INT NOT NULL,
        category_id INT,
        title VARCHAR(150) NOT NULL,
        description TEXT,
        specifications TEXT,
        price DECIMAL(10, 2) NOT NULL,
        availability BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    )");

    // 6. product_images
    $pdo->exec("CREATE TABLE IF NOT EXISTS product_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        image_url VARCHAR(255) NOT NULL,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // 7. inventory
    $pdo->exec("CREATE TABLE IF NOT EXISTS inventory (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL UNIQUE,
        stock_quantity INT DEFAULT 0,
        low_stock_threshold INT DEFAULT 5,
        last_restocked TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // 8. cart
    $pdo->exec("CREATE TABLE IF NOT EXISTS cart (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        UNIQUE KEY user_product (user_id, product_id)
    )");

    // 9. wishlist
    $pdo->exec("CREATE TABLE IF NOT EXISTS wishlist (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        UNIQUE KEY user_product_wishlist (user_id, product_id)
    )");

    // 10. orders
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        shop_id INT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        delivery_charge DECIMAL(10,2) DEFAULT 0,
        tax DECIMAL(10,2) DEFAULT 0,
        status ENUM('Pending', 'Accepted', 'Packed', 'Shipped', 'Out For Delivery', 'Delivered', 'Cancelled') DEFAULT 'Pending',
        delivery_address TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
    )");

    // 11. order_items
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // 12. payments
    $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        payment_method ENUM('COD', 'UPI', 'CARD') NOT NULL,
        payment_status ENUM('Pending', 'Completed', 'Failed', 'Refunded') DEFAULT 'Pending',
        transaction_id VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    )");

    // 13. reviews (for both shop and product)
    $pdo->exec("CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        target_id INT NOT NULL,
        type ENUM('product', 'shop') NOT NULL,
        rating DECIMAL(2,1) NOT NULL,
        comment TEXT,
        image_url VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // 14. ratings (aggregated cache for performance)
    $pdo->exec("CREATE TABLE IF NOT EXISTS ratings (
        target_id INT NOT NULL,
        type ENUM('product', 'shop') NOT NULL,
        average_rating DECIMAL(3,2) DEFAULT 0,
        total_reviews INT DEFAULT 0,
        PRIMARY KEY (target_id, type)
    )");

    // 15. comments (Q&A on products)
    $pdo->exec("CREATE TABLE IF NOT EXISTS comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        parent_id INT NULL,
        content TEXT NOT NULL,
        likes INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE
    )");

    // 16. chat_messages
    $pdo->exec("CREATE TABLE IF NOT EXISTS chat_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        receiver_id INT NOT NULL,
        product_id INT NULL,
        content TEXT NOT NULL,
        is_read BOOLEAN DEFAULT FALSE,
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
    )");

    // 17. notifications
    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(150),
        message TEXT NOT NULL,
        type VARCHAR(50),
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // 18. followers
    $pdo->exec("CREATE TABLE IF NOT EXISTS followers (
        user_id INT NOT NULL,
        shop_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, shop_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
    )");

    // 19. price_history
    $pdo->exec("CREATE TABLE IF NOT EXISTS price_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // 20. search_history
    $pdo->exec("CREATE TABLE IF NOT EXISTS search_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        query VARCHAR(255) NOT NULL,
        latitude DECIMAL(10, 8),
        longitude DECIMAL(11, 8),
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");

    // 21. recommendations (cached predictions)
    $pdo->exec("CREATE TABLE IF NOT EXISTS recommendations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        score DECIMAL(5,2),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // 22. offers
    $pdo->exec("CREATE TABLE IF NOT EXISTS offers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        shop_id INT NOT NULL,
        product_id INT NULL,
        title VARCHAR(150) NOT NULL,
        discount_percentage DECIMAL(5,2) NULL,
        discount_amount DECIMAL(10,2) NULL,
        valid_until TIMESTAMP NOT NULL,
        FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // 23. analytics (daily snapshots for Chart.js)
    $pdo->exec("CREATE TABLE IF NOT EXISTS analytics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        shop_id INT NULL,
        metric_date DATE NOT NULL,
        total_sales DECIMAL(10,2) DEFAULT 0,
        total_orders INT DEFAULT 0,
        page_views INT DEFAULT 0,
        FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
    )");

    // 24. admin_logs
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT NOT NULL,
        action VARCHAR(255) NOT NULL,
        target_table VARCHAR(50),
        target_id INT,
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // Seed Initial Categories
    $categories = ['Electronics', 'Furniture', 'Garments', 'Spare Parts', 'Groceries', 'Medicines', 'Other'];
    echo "<h3>V2.0</h3>";
    echo "All tables created successfully! <br>";

    // === SEED DATA ===
    echo "Starting Database Seed...<br>";

    // 1. Seed Categories
    $categories = [
        ['Electronics', 'fa-laptop'],
        ['Furniture', 'fa-couch'],
        ['Garments', 'fa-shirt'],
        ['Spare Parts', 'fa-gears'],
        ['Groceries', 'fa-basket-shopping'],
        ['Other', 'fa-box']
    ];

    $pdo->query("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->query("TRUNCATE TABLE categories");
    $stmt = $pdo->prepare("INSERT INTO categories (name, icon) VALUES (?, ?)");
    foreach ($categories as $cat) {
        $stmt->execute($cat);
    }
    echo "Categories seeded.<br>";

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
    echo "Users and Shops seeded.<br>";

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
        $cat_id = $pdo->query("SELECT id FROM categories WHERE name = '$cat_name'")->fetchColumn();
        foreach ($items as $index => $item) {
            $shop_id = $shops[array_rand($shops)];
            $stmtProd->execute([$shop_id, $cat_id, $item[0], $item[2], $item[1]]);
            $product_id = $pdo->lastInsertId();
            $stmtInv->execute([$product_id, rand(10, 50)]);
            $stmtImg->execute([$product_id, $item[3]]);
        }
    }
    echo "Products seeded successfully! Platform is ready to use.<br>";

    echo "<br><a href='index.php'>Go to Homepage</a>";

} catch(PDOException $e) {
    echo "<h3>Error creating tables:</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>
