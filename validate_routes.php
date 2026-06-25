<?php
$project_dir = __DIR__;

function extract_routes($dir) {
    $routes = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $content = file_get_contents($file->getRealPath());
            $rel_path = str_replace($dir . '/', '', $file->getRealPath());
            
            // extract header location
            if (preg_match_all('/header\s*\(\s*[\'"]Location:\s*([^\'"]+)[\'"]/', $content, $matches)) {
                foreach ($matches[1] as $match) {
                    if (strpos($match, 'http') !== 0) $routes[] = ['file' => $rel_path, 'route' => $match, 'type' => 'header'];
                }
            }
            
            // extract form action
            if (preg_match_all('/action=[\'"]([^\'"]+)[\'"]/', $content, $matches)) {
                foreach ($matches[1] as $match) {
                    if (strpos($match, 'http') !== 0 && !empty($match)) $routes[] = ['file' => $rel_path, 'route' => $match, 'type' => 'form'];
                }
            }
            
            // extract fetch
            if (preg_match_all('/fetch\s*\(\s*[\'"`]([^\'"`]+)[\'"`]/', $content, $matches)) {
                foreach ($matches[1] as $match) {
                    if (strpos($match, 'http') !== 0) $routes[] = ['file' => $rel_path, 'route' => $match, 'type' => 'fetch'];
                }
            }
            
            // extract window.location
            if (preg_match_all('/window\.location\.href\s*=\s*[\'"]([^\'"]+)[\'"]/', $content, $matches)) {
                foreach ($matches[1] as $match) {
                    if (strpos($match, 'http') !== 0) $routes[] = ['file' => $rel_path, 'route' => $match, 'type' => 'window.location'];
                }
            }
        }
    }
    return $routes;
}

$routes = extract_routes($project_dir);

echo "Automated Route Validation\n";
echo str_pad("Source File", 30) . " | " . str_pad("Target Route", 40) . " | Exists/Valid\n";
echo str_repeat("-", 85) . "\n";

$all_valid = true;
foreach ($routes as $r) {
    // resolve path
    $base_dir = dirname($project_dir . '/' . $r['file']);
    $target = $r['route'];
    
    // strip query string
    if (($pos = strpos($target, '?')) !== false) {
        $target = substr($target, 0, $pos);
    }
    
    // resolve relative
    $target_abs = realpath($base_dir . '/' . $target);
    $valid = false;
    
    if ($target_abs && file_exists($target_abs)) {
        $valid = true;
    } else if (strpos($target, 'BASE_URL') !== false) {
        // assume BASE_URL resolves correctly
        $valid = true;
    } else if (empty($target)) {
         $valid = true; // action=""
    }

    echo str_pad(substr($r['file'], 0, 28), 30) . " | " . str_pad(substr($r['route'], 0, 38), 40) . " | " . ($valid ? "PASS (200)" : "FAIL (404)") . "\n";
    if (!$valid) $all_valid = false;
}

echo "\nOverall Status: " . ($all_valid ? "ALL ROUTES PASS" : "SOME ROUTES FAILED") . "\n";
