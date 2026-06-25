<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

// Mock AI Image Recognition Service
function analyzeImage($filepath) {
    // In a real application, this would call Google Vision API or AWS Rekognition
    // Here we simulate it based on file name or random selection
    $categories = ['Sneakers', 'Laptop', 'Watch', 'Headphones', 'Sofa', 'Smartphone', 'T-Shirt', 'Backpack'];
    
    // Pick a random category to simulate detection
    $detected = $categories[array_rand($categories)];
    $confidence = rand(85, 99);
    
    return [
        'term' => $detected,
        'confidence' => $confidence . '%'
    ];
}

$uploaded_image_url = null;
$ai_result = null;
$products = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforce_csrf();
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/searches/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('search_') . '.' . $ext;
        $destination = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
            $uploaded_image_url = $destination;
            
            // Analyze the image
            $ai_result = analyzeImage($destination);
            
            // Search database for the detected term, incorporating location
            $search_term = '%' . $ai_result['term'] . '%';
            
            $user_lat = $_SESSION['current_location']['lat'] ?? 0;
            $user_lng = $_SESSION['current_location']['lng'] ?? 0;
            
            if ($user_lat && $user_lng) {
                // Haversine formula for distance
                $stmt = $pdo->prepare("
                    SELECT p.*, s.name as shop_name, s.delivery_available, c.name as category_name,
                    (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url,
                    (SELECT average_rating FROM ratings WHERE target_id = p.id AND type='product') as rating,
                    (SELECT total_reviews FROM ratings WHERE target_id = p.id AND type='product') as review_count,
                    (6371 * acos(cos(radians(?)) * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(?)) + sin(radians(?)) * sin(radians(s.latitude)))) AS distance
                    FROM products p
                    JOIN shops s ON p.shop_id = s.id
                    LEFT JOIN categories c ON p.category_id = c.id
                    WHERE (p.title LIKE ? OR p.description LIKE ? OR c.name LIKE ?)
                    HAVING distance < 50
                    ORDER BY distance ASC
                    LIMIT 20
                ");
                $stmt->execute([$user_lat, $user_lng, $user_lat, $search_term, $search_term, $search_term]);
            } else {
                $stmt = $pdo->prepare("
                    SELECT p.*, s.name as shop_name, s.delivery_available, c.name as category_name,
                    (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image_url,
                    (SELECT average_rating FROM ratings WHERE target_id = p.id AND type='product') as rating,
                    (SELECT total_reviews FROM ratings WHERE target_id = p.id AND type='product') as review_count,
                    NULL as distance
                    FROM products p
                    JOIN shops s ON p.shop_id = s.id
                    LEFT JOIN categories c ON p.category_id = c.id
                    WHERE p.title LIKE ? OR p.description LIKE ? OR c.name LIKE ?
                    LIMIT 20
                ");
                $stmt->execute([$search_term, $search_term, $search_term]);
            }
            
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } else {
            $error = "Failed to upload image.";
        }
    } else {
        $error = "Please select an image to upload.";
    }
}

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 animate-fade-in mb-20">
    <div class="text-center mb-12">
        <h1 class="text-4xl font-extrabold text-gray-900 dark:text-white mb-4">
            <i class="fa-solid fa-camera-viewfinder text-primary mr-2"></i> AI Image Search
        </h1>
        <p class="text-lg text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">Upload a photo of any product to find nearby shops selling it instantly.</p>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-50 text-red-600 p-4 rounded-xl mb-6 font-bold flex items-center justify-center max-w-2xl mx-auto">
            <i class="fa-solid fa-triangle-exclamation mr-2 text-xl"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Upload Section -->
    <div class="max-w-2xl mx-auto bg-white dark:bg-slate-800 rounded-3xl shadow-lg border border-gray-100 dark:border-gray-700 p-8 mb-16 text-center transition-all hover-scale">
        <form action="image_search.php" method="POST" enctype="multipart/form-data" id="imageSearchForm">
            <?php csrf_field(); ?>
            <div class="border-4 border-dashed border-gray-200 dark:border-gray-600 rounded-3xl p-12 hover:border-primary transition-colors cursor-pointer relative group" onclick="document.getElementById('fileInput').click()">
                <input type="file" name="image" id="fileInput" accept="image/*" class="hidden" onchange="previewImage(event)">
                
                <div id="uploadPlaceholder">
                    <div class="w-24 h-24 bg-primary/10 text-primary rounded-full flex items-center justify-center mx-auto mb-6 text-4xl group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Click to Upload or Capture</h3>
                    <p class="text-gray-500">Supports JPG, PNG, WEBP</p>
                </div>

                <div id="imagePreviewContainer" class="hidden">
                    <img id="imagePreview" src="#" class="max-h-64 mx-auto rounded-xl shadow-md border border-gray-200 dark:border-gray-700">
                    <div class="mt-4 flex justify-center gap-4">
                        <button type="button" class="text-gray-500 hover:text-red-500 font-bold px-4 py-2" onclick="event.stopPropagation(); resetForm()">Cancel</button>
                        <button type="submit" class="bg-primary hover:bg-primary-hover text-white font-bold px-6 py-2 rounded-xl shadow-md flex items-center gap-2">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> Search Now
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <?php if ($ai_result): ?>
        <!-- Results Section -->
        <div class="bg-gradient-to-r from-indigo-900 to-slate-900 rounded-3xl p-8 mb-12 shadow-xl border border-indigo-800 flex flex-col md:flex-row items-center gap-8 relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 text-9xl text-white/5 pointer-events-none"><i class="fa-solid fa-brain"></i></div>
            
            <div class="w-48 h-48 rounded-2xl overflow-hidden shadow-2xl border-4 border-white/10 relative z-10 flex-shrink-0 bg-black">
                <img src="<?= htmlspecialchars($uploaded_image_url) ?>" class="w-full h-full object-cover opacity-80">
                <div class="absolute inset-0 border border-primary/50 m-2 rounded bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0IiBoZWlnaHQ9IjQiPgo8cmVjdCB3aWR0aD0iNCIgaGVpZ2h0PSI0IiBmaWxsPSIjZmZmIiBmaWxsLW9wYWNpdHk9IjAuMCIvPgo8cGF0aCBkPSJNMCAwTDIgMloiIHN0cm9rZT0iIzNjODJmNiIgc3Ryb2tlLW9wYWNpdHk9IjAuNSIvPgo8L3N2Zz4=')]"></div>
                <div class="absolute top-0 left-0 w-full h-1 bg-primary animate-scan"></div>
            </div>
            
            <div class="text-white relative z-10 flex-1 text-center md:text-left">
                <p class="text-indigo-300 font-bold uppercase tracking-wider text-sm mb-1">AI Analysis Complete</p>
                <h2 class="text-4xl font-black mb-3">Found: <span class="text-accent">"<?= htmlspecialchars($ai_result['term']) ?>"</span></h2>
                <div class="inline-flex items-center gap-2 bg-white/10 px-4 py-2 rounded-full border border-white/10 backdrop-blur-sm">
                    <div class="w-3 h-3 rounded-full bg-green-400 animate-pulse"></div>
                    <span class="font-medium text-sm">Confidence Score: <?= $ai_result['confidence'] ?></span>
                </div>
            </div>
        </div>

        <div class="mb-8 flex justify-between items-end">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-store text-primary"></i> Local Matches
            </h2>
            <span class="text-gray-500 font-medium"><?= count($products) ?> results found</span>
        </div>

        <?php if(count($products) > 0): ?>
            <div class="grid grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4 sm:gap-6">
                <?php foreach($products as $product): ?>
                    <!-- Product Card -->
                    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all hover-scale flex flex-col group relative">
                        <!-- Location Badge -->
                        <?php if($product['distance'] !== null): ?>
                            <div class="absolute top-3 left-3 z-20 bg-white/90 dark:bg-slate-900/90 backdrop-blur-sm px-2 py-1 rounded-lg text-xs font-bold text-gray-900 dark:text-white shadow-sm border border-gray-200 dark:border-gray-700 flex items-center gap-1">
                                <i class="fa-solid fa-location-dot text-primary"></i> <?= number_format($product['distance'], 1) ?> km
                            </div>
                        <?php endif; ?>
                        
                        <!-- Image -->
                        <a href="product.php?id=<?= $product['id'] ?>" class="relative h-48 overflow-hidden bg-gray-100 dark:bg-slate-700 block">
                            <?php if($product['image_url']): ?>
                                <img src="<?= htmlspecialchars($product['image_url']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-gray-400"><i class="fa-solid fa-image text-4xl"></i></div>
                            <?php endif; ?>
                        </a>
                        
                        <!-- Details -->
                        <div class="p-4 flex-1 flex flex-col relative z-10">
                            <div class="flex justify-between items-start mb-1">
                                <div class="text-[10px] font-bold text-primary uppercase tracking-wider bg-primary/10 px-2 py-0.5 rounded"><?= htmlspecialchars($product['category_name']) ?></div>
                                <?php if($product['rating']): ?>
                                    <div class="flex items-center text-yellow-500 text-xs font-bold bg-yellow-50 dark:bg-yellow-900/20 px-1.5 py-0.5 rounded">
                                        <i class="fa-solid fa-star mr-1 text-[10px]"></i> <?= number_format($product['rating'], 1) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white line-clamp-2 mb-1 group-hover:text-primary transition-colors">
                                <a href="product.php?id=<?= $product['id'] ?>" class="before:absolute before:inset-0"><?= htmlspecialchars($product['title']) ?></a>
                            </h3>
                            
                            <p class="text-xs text-gray-500 mb-3 truncate flex items-center">
                                <i class="fa-solid fa-store mr-1 text-gray-400"></i> <?= htmlspecialchars($product['shop_name']) ?>
                            </p>
                            
                            <div class="mt-auto flex justify-between items-end">
                                <div>
                                    <p class="text-lg font-black text-gray-900 dark:text-white leading-none">₹<?= number_format($product['price'], 2) ?></p>
                                </div>
                                <?php if($product['delivery_available']): ?>
                                    <span class="text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20 px-2 py-1 rounded-lg flex items-center">
                                        <i class="fa-solid fa-truck-fast mr-1"></i> Delivery
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-16 bg-white dark:bg-slate-800 rounded-3xl border border-gray-200 dark:border-gray-700">
                <div class="w-20 h-20 bg-gray-100 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-400 text-3xl">
                    <i class="fa-solid fa-box-open"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">No matching products found nearby</h3>
                <p class="text-gray-500">We couldn't find exactly what's in the image within your area. Try a different image or expand your search radius.</p>
            </div>
        <?php endif; ?>

    <?php endif; ?>

</div>

<style>
@keyframes scan {
    0%, 100% { top: 0; }
    50% { top: 100%; }
}
.animate-scan {
    animation: scan 2s ease-in-out infinite;
    box-shadow: 0 0 10px var(--color-primary), 0 0 20px var(--color-primary);
}
</style>

<script>
function previewImage(event) {
    const file = event.target.files[0];
    if (file) {
        document.getElementById('uploadPlaceholder').classList.add('hidden');
        const container = document.getElementById('imagePreviewContainer');
        container.classList.remove('hidden');
        
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('imagePreview').src = e.target.result;
        }
        reader.readAsDataURL(file);
    }
}

function resetForm() {
    document.getElementById('fileInput').value = '';
    document.getElementById('uploadPlaceholder').classList.remove('hidden');
    document.getElementById('imagePreviewContainer').classList.add('hidden');
    document.getElementById('imagePreview').src = '#';
}
</script>

<?php require_once 'includes/footer.php'; ?>
