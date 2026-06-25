<?php
$customer_dir = __DIR__ . '/customer';
$api_dir = __DIR__ . '/api';

// 1. Fix cart_action.php
$cart_action_path = $api_dir . '/cart_action.php';
$content = file_get_contents($cart_action_path);
$content = str_replace('header("Location: ../cart.php");', 'header("Location: ../customer/cart.php");', $content);
$content = str_replace('header("Location: ../product.php', 'header("Location: ../customer/product.php', $content);
file_put_contents($cart_action_path, $content);
echo "Fixed cart_action.php\n";

// 2. Fix customer directory links
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($customer_dir));
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $path = $file->getRealPath();
        $content = file_get_contents($path);
        
        $original = $content;
        
        // Fix index.php -> home.php
        $content = str_replace('"index.php"', '"home.php"', $content);
        $content = str_replace("'index.php'", "'home.php'", $content);
        $content = str_replace('Location: index.php', 'Location: home.php', $content);
        
        // Also look for ../api calls in js/fetch/axios and fix them if they are missing customer/ context? 
        // No, customer/ is the current dir. If they use fetch('../api/...'), that resolves to http://localhost/NEWSHOPSCOUT/api/... which is correct. 
        // Wait, what if they use fetch('api/search_suggest.php') in home.php? That resolves to http://localhost/NEWSHOPSCOUT/customer/api/... which is 404!
        // It must be fetch('../api/search_suggest.php')!
        $content = str_replace("fetch(`api/", "fetch(`../api/", $content);
        $content = str_replace("fetch('api/", "fetch('../api/", $content);
        $content = str_replace('fetch("api/', 'fetch("../api/', $content);
        
        if ($content !== $original) {
            file_put_contents($path, $content);
            echo "Fixed: " . $file->getFilename() . "\n";
        }
    }
}

// 3. Fix seller directory links
$seller_dir = __DIR__ . '/seller';
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($seller_dir));
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $path = $file->getRealPath();
        $content = file_get_contents($path);
        
        $original = $content;
        
        $content = str_replace("fetch(`api/", "fetch(`../api/", $content);
        $content = str_replace("fetch('api/", "fetch('../api/", $content);
        $content = str_replace('fetch("api/', 'fetch("../api/', $content);
        
        if ($content !== $original) {
            file_put_contents($path, $content);
            echo "Fixed: " . $file->getFilename() . "\n";
        }
    }
}

echo "Done fixing 404 links.\n";
