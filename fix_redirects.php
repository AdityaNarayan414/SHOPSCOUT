<?php
$customer_dir = __DIR__ . '/customer';
$seller_dir = __DIR__ . '/seller';

$dirs = [$customer_dir, $seller_dir];

foreach ($dirs as $dir) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $path = $file->getRealPath();
            $content = file_get_contents($path);
            $original = $content;
            
            // Fix Location: login.php -> Location: ../login.php
            $content = str_replace('header("Location: login.php");', 'header("Location: ../login.php");', $content);
            $content = str_replace("header('Location: login.php');", "header('Location: ../login.php');", $content);
            
            // Fix Location: dashboard.php -> Location: ../seller/dashboard.php IN CUSTOMER DIR ONLY
            if ($dir === $customer_dir) {
                $content = str_replace('header("Location: dashboard.php");', 'header("Location: ../seller/dashboard.php");', $content);
                $content = str_replace("header('Location: dashboard.php');", "header('Location: ../seller/dashboard.php');", $content);
            }
            
            if ($content !== $original) {
                file_put_contents($path, $content);
                echo "Fixed login/dashboard redirects in " . $file->getFilename() . "\n";
            }
        }
    }
}
echo "Done.\n";
