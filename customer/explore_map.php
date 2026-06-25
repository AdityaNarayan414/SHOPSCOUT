<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : null;

$target_product_title = null;
if ($product_id) {
    // If a specific product is requested, find its title to find all shops selling it
    $stmt = $pdo->prepare("SELECT title FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $target_product_title = $stmt->fetchColumn();
}

if ($target_product_title) {
    // Exact product map view
    $exact_title = preg_replace('/[^a-zA-Z0-9\s]/', '', $target_product_title);
    $first_word = explode(' ', $exact_title)[0] ?? $target_product_title;
    
    $stmt = $pdo->prepare("
        SELECT s.id, s.name, s.address, s.latitude, s.longitude,
        p.id as pid, p.title as ptitle, p.price,
        (SELECT average_rating FROM ratings WHERE target_id = s.id AND type='shop') as rating,
        (SELECT SUM(stock_quantity) FROM inventory WHERE product_id = p.id) as total_stock,
        1 as product_count
        FROM shops s 
        JOIN products p ON s.id = p.shop_id
        WHERE s.latitude IS NOT NULL AND s.longitude IS NOT NULL 
        AND p.title LIKE ? AND p.availability = 1
    ");
    $stmt->execute(['%' . $first_word . '%']);
    $shops = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Fetch all shops with general coordinates and stock info
    $stmt = $pdo->query("
        SELECT s.id, s.name, s.address, s.latitude, s.longitude, 
        (SELECT average_rating FROM ratings WHERE target_id = s.id AND type='shop') as rating,
        (SELECT SUM(stock_quantity) FROM inventory JOIN products ON inventory.product_id = products.id WHERE products.shop_id = s.id) as total_stock,
        (SELECT COUNT(id) FROM products WHERE shop_id = s.id AND availability=1) as product_count
        FROM shops s 
        WHERE s.latitude IS NOT NULL AND s.longitude IS NOT NULL
    ");
    $shops = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

require_once 'includes/header.php';
?>

<!-- Leaflet CSS & JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 mb-20 animate-fade-in flex flex-col" style="height: calc(100vh - 140px);">
    <div class="mb-6 flex justify-between items-end">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
                <i class="fa-solid fa-map-location-dot text-primary"></i> Explore Map
            </h1>
            <p class="text-gray-500 dark:text-gray-400 mt-2">Discover shops in your neighborhood visually.</p>
        </div>
    </div>

    <div class="flex-1 rounded-3xl overflow-hidden shadow-xl border border-gray-200 dark:border-gray-700 relative z-0">
        <div id="map" class="w-full h-full"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const defaultLat = <?= isset($_SESSION['current_location']['lat']) ? $_SESSION['current_location']['lat'] : 28.6139 ?>;
    const defaultLng = <?= isset($_SESSION['current_location']['lng']) ? $_SESSION['current_location']['lng'] : 77.2090 ?>;
    
    const map = L.map('map').setView([defaultLat, defaultLng], 13);
    
    L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>',
        subdomains: 'abcd',
        maxZoom: 20
    }).addTo(map);

    const userIcon = L.divIcon({
        html: '<div class="w-10 h-10 rounded-full bg-blue-500 text-white flex items-center justify-center border-4 border-white shadow-lg text-lg"><i class="fa-solid fa-street-view"></i></div>',
        className: '',
        iconSize: [40, 40],
        iconAnchor: [20, 40],
        popupAnchor: [0, -40]
    });

    const shopIcon = L.divIcon({
        html: '<div class="w-10 h-10 rounded-full bg-primary text-white flex items-center justify-center border-4 border-white shadow-lg text-lg"><i class="fa-solid fa-store"></i></div>',
        className: '',
        iconSize: [40, 40],
        iconAnchor: [20, 40],
        popupAnchor: [0, -40]
    });

    // Add User Location
    <?php if(isset($_SESSION['current_location'])): ?>
    L.marker([defaultLat, defaultLng], {icon: userIcon})
     .addTo(map)
     .bindPopup('<b>You are here</b><br>Searching within 10km radius');
    
    L.circle([defaultLat, defaultLng], {
        color: '#4F46E5',
        fillColor: '#4F46E5',
        fillOpacity: 0.1,
        radius: 5000 // 5km circle
    }).addTo(map);
    <?php endif; ?>

    // Add Shops
    const shops = <?= json_encode($shops) ?>;
    shops.forEach(shop => {
        if(shop.latitude && shop.longitude) {
            let markerColor = 'bg-green-500'; // Available
            let statusText = 'Available';
            
            if (shop.total_stock == null || shop.total_stock <= 0 || shop.product_count == 0) {
                markerColor = 'bg-red-500'; // Out of Stock
                statusText = 'Out of Stock';
            } else if (shop.total_stock < 20) {
                markerColor = 'bg-yellow-500'; // Limited Stock
                statusText = 'Limited Stock';
            }

            const dynamicShopIcon = L.divIcon({
                html: `<div class="w-10 h-10 rounded-full ${markerColor} text-white flex items-center justify-center border-4 border-white shadow-lg text-lg transition-transform hover:scale-110"><i class="fa-solid fa-store"></i></div>`,
                className: '',
                iconSize: [40, 40],
                iconAnchor: [20, 40],
                popupAnchor: [0, -40]
            });

            const distanceLat = defaultLat;
            const distanceLng = defaultLng;
            // Haversine formula (approx) for display only
            const p = 0.017453292519943295;
            const c = Math.cos;
            const a = 0.5 - c((shop.latitude - distanceLat) * p)/2 + c(distanceLat * p) * c(shop.latitude * p) * (1 - c((shop.longitude - distanceLng) * p))/2;
            const distance = (12742 * Math.asin(Math.sqrt(a))).toFixed(1);

            const popupHtml = `
                <div class="p-2 min-w-[220px]">
                    <div class="flex justify-between items-start mb-1">
                        <h3 class="font-bold text-gray-900 text-lg leading-tight">${shop.name}</h3>
                        <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded-full text-white ${markerColor}">${statusText}</span>
                    </div>
                    <div class="flex items-center text-yellow-400 text-sm mb-2 font-bold">
                        <i class="fa-solid fa-star mr-1 mt-0.5"></i> ${parseFloat(shop.rating || 0).toFixed(1)}
                    </div>
                    ${shop.ptitle ? 
                        `<div class="mb-2 bg-gray-50 p-2 rounded border border-gray-100">
                            <p class="text-xs font-bold text-gray-900 truncate">${shop.ptitle}</p>
                            <p class="text-sm font-black text-primary">₹${parseFloat(shop.price).toFixed(2)}</p>
                        </div>` : 
                        `<p class="text-gray-600 text-sm mb-1"><i class="fa-solid fa-box mr-1"></i> ${shop.product_count} Products</p>`
                    }
                    <p class="text-gray-600 text-sm mb-3 line-clamp-2"><i class="fa-solid fa-location-dot mr-1"></i> ${distance} km away</p>
                    <div class="flex gap-2 mt-2">
                        ${shop.pid ? 
                            `<button onclick="addToCartMap(${shop.pid})" class="flex-1 text-center bg-accent text-white py-2 rounded-lg font-bold hover:bg-yellow-600 transition-colors text-xs"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>` :
                            `<a href="shop.php?id=${shop.id}" class="flex-1 text-center bg-primary text-white py-2 rounded-lg font-bold hover:bg-primary-hover transition-colors text-xs">Open Shop</a>`
                        }
                        <a href="https://www.google.com/maps/dir/?api=1&destination=${shop.latitude},${shop.longitude}" target="_blank" class="flex-1 text-center bg-gray-100 text-gray-700 py-2 rounded-lg font-bold hover:bg-gray-200 transition-colors text-xs border border-gray-200"><i class="fa-solid fa-directions"></i> Directions</a>
                    </div>
                </div>
            `;
            
            L.marker([shop.latitude, shop.longitude], {icon: dynamicShopIcon})
             .addTo(map)
             .bindPopup(popupHtml);
        }
    });
});
</script>

<style>
.leaflet-popup-content-wrapper { border-radius: 1rem; box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1); }
.leaflet-popup-content { margin: 0; }
</style>

<script>
window.addToCartMap = function(productId) {
    const csrfToken = '<?= $_SESSION['csrf_token'] ?? '' ?>';
    fetch('../api/cart_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=add&product_id=${productId}&quantity=1&csrf_token=${csrfToken}`
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            const badge = document.getElementById('cart-badge');
            if(badge) {
                badge.innerText = data.cart_count;
                badge.classList.remove('hidden');
                badge.classList.add('animate-bounce');
                setTimeout(() => badge.classList.remove('animate-bounce'), 1000);
            }
            alert('Added to cart!');
        } else {
            alert(data.error || 'Error adding to cart');
        }
    })
    .catch(err => console.error(err));
}
</script>

<?php require_once 'includes/footer.php'; ?>
