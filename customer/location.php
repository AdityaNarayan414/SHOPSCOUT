<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'manual') {
        $address = trim($_POST['address']);
        if (!empty($address)) {
            // In a real app with Google Maps API, we would geocode this address to lat/lng.
            // For now, we store just the address and use simulated coordinates or null.
            $_SESSION['current_location'] = [
                'label' => $address,
                'address' => $address,
                'lat' => null,
                'lng' => null
            ];
            
            // Save to DB if logged in
            if (isset($_SESSION['user_id'])) {
                $stmt = $pdo->prepare("INSERT INTO locations (user_id, label, address) VALUES (?, 'Custom', ?)");
                $stmt->execute([$_SESSION['user_id'], $address]);
            }
            
            header("Location: home.php");
            exit;
        } else {
            $error = 'Please enter a valid address or area name.';
        }
    } elseif ($action === 'gps') {
        $lat = $_POST['lat'];
        $lng = $_POST['lng'];
        
        // Reverse geocoding simulation (since no API key is guaranteed)
        // Normally: fetch("https://nominatim.openstreetmap.org/reverse?lat=$lat&lon=$lng&format=json")
        $address = "GPS Location ($lat, $lng)";
        
        $_SESSION['current_location'] = [
            'label' => 'Current Location',
            'address' => $address,
            'lat' => $lat,
            'lng' => $lng
        ];
        
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("INSERT INTO locations (user_id, label, address, latitude, longitude) VALUES (?, 'GPS', ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $address, $lat, $lng]);
        }
        
        echo json_encode(['success' => true]);
        exit;
    }
}

// Fetch saved locations for logged-in users
$saved_locations = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM locations WHERE user_id = ? ORDER BY id DESC LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $saved_locations = $stmt->fetchAll();
}

require_once 'includes/header.php';
?>

<div class="max-w-xl mx-auto mt-12 p-6 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 animate-fade-in text-center relative overflow-hidden">
    <!-- Decorative background -->
    <div class="absolute -top-24 -right-24 w-48 h-48 bg-primary opacity-10 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-24 -left-24 w-48 h-48 bg-accent opacity-10 rounded-full blur-3xl"></div>

    <div class="relative z-10">
        <div class="w-20 h-20 bg-indigo-50 dark:bg-slate-700 text-primary rounded-full flex items-center justify-center text-4xl mx-auto mb-6 shadow-inner">
            <i class="fa-solid fa-map-location-dot"></i>
        </div>
        
        <h2 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-2">Set Your Location</h2>
        <p class="text-gray-500 dark:text-gray-400 mb-8">Discover shops, products, and nearby deals tailored to your exact area.</p>

        <?php if ($error): ?>
            <div class="bg-red-50 text-red-600 p-3 rounded-lg text-sm mb-6 font-medium">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- GPS Button -->
        <button id="gps-btn" class="w-full flex items-center justify-center gap-3 bg-primary hover:bg-primary-hover text-white py-4 px-6 rounded-xl font-bold text-lg transition-all hover-scale shadow-lg mb-6 group">
            <i class="fa-solid fa-location-crosshairs group-hover:animate-pulse"></i>
            Use Current GPS Location
        </button>

        <div class="flex items-center text-sm text-gray-400 my-6">
            <div class="flex-1 border-t border-gray-200 dark:border-gray-700"></div>
            <span class="px-4 font-medium uppercase tracking-wider">OR ENTER MANUALLY</span>
            <div class="flex-1 border-t border-gray-200 dark:border-gray-700"></div>
        </div>

        <!-- Manual Form -->
        <form action="location.php" method="POST" class="relative">
            <input type="hidden" name="action" value="manual">
            <div class="relative">
                <i class="fa-solid fa-building absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <input type="text" name="address" placeholder="Enter pincode, locality or city" required
                    class="w-full pl-12 pr-4 py-4 bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-primary focus:border-transparent outline-none text-gray-900 dark:text-white transition-all shadow-sm">
            </div>
            <button type="submit" class="mt-4 w-full bg-gray-900 dark:bg-slate-700 hover:bg-gray-800 dark:hover:bg-slate-600 text-white py-3 rounded-xl font-semibold transition-colors">
                Save Location
            </button>
        </form>

        <?php if(count($saved_locations) > 0): ?>
            <div class="mt-8 text-left">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider mb-3">Saved Locations</h3>
                <div class="space-y-2">
                    <?php foreach($saved_locations as $loc): ?>
                        <form action="location.php" method="POST" class="w-full">
                            <input type="hidden" name="action" value="manual">
                            <input type="hidden" name="address" value="<?= htmlspecialchars($loc['address']) ?>">
                            <button type="submit" class="w-full text-left p-3 rounded-lg hover:bg-gray-50 dark:hover:bg-slate-700 border border-transparent hover:border-gray-200 dark:hover:border-gray-600 flex items-start gap-3 transition-colors group">
                                <i class="fa-solid fa-clock-rotate-left text-gray-400 group-hover:text-primary mt-1"></i>
                                <div>
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white"><?= htmlspecialchars($loc['label']) ?></p>
                                    <p class="text-xs text-gray-500 truncate max-w-[250px]"><?= htmlspecialchars($loc['address']) ?></p>
                                </div>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('gps-btn').addEventListener('click', function() {
    const btn = this;
    const originalText = btn.innerHTML;
    
    btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Locating...';
    btn.disabled = true;

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                
                // Fetch reverse geocoding from Nominatim (OpenStreetMap)
                fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json`)
                    .then(res => res.json())
                    .then(data => {
                        let address = "GPS Location";
                        if (data && data.display_name) {
                            // Extract just the city/locality for a cleaner label
                            const parts = data.display_name.split(',');
                            address = parts.slice(0, 3).join(', ');
                        }

                        // Send to our PHP backend to save session
                        const formData = new FormData();
                        formData.append('action', 'gps');
                        formData.append('lat', lat);
                        formData.append('lng', lng);
                        formData.append('address', address);

                        fetch('location.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(result => {
                            if(result.success) {
                                window.location.href = 'home.php';
                            }
                        });
                    })
                    .catch(err => {
                        console.error(err);
                        alert("Could not determine address. Saving raw coordinates.");
                        // Fallback logic
                        const formData = new FormData();
                        formData.append('action', 'gps');
                        formData.append('lat', lat);
                        formData.append('lng', lng);
                        fetch('location.php', { method: 'POST', body: formData })
                            .then(() => window.location.href = 'home.php');
                    });
            },
            function(error) {
                btn.innerHTML = originalText;
                btn.disabled = false;
                alert("Geolocation failed: " + error.message);
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    } else {
        alert("Geolocation is not supported by this browser.");
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
