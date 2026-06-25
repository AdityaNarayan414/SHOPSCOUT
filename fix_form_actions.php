<?php
$seller_dir = __DIR__ . '/seller';

$fixes = [
    'store.php' => ['action="shop_settings.php"' => 'action="store.php"'],
    'products.php' => ['action="manage_products.php"' => 'action="products.php"'],
    'orders.php' => ['action="shop_orders.php"' => 'action="orders.php"']
];

foreach ($fixes as $file => $replacements) {
    $path = $seller_dir . '/' . $file;
    if (file_exists($path)) {
        $content = file_get_contents($path);
        foreach ($replacements as $search => $replace) {
            $content = str_replace($search, $replace, $content);
        }
        file_put_contents($path, $content);
        echo "Fixed form action in $file\n";
    }
}
