<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'shopkeeper') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';

// Check if already setup
$stmt = $pdo->prepare("SELECT id FROM shops WHERE owner_id = ?");
$stmt->execute([$user_id]);
if ($stmt->fetch()) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforce_csrf();
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $contact = trim($_POST['contact']);
    $hours = trim($_POST['hours']);
    $lat = isset($_POST['lat']) && !empty($_POST['lat']) ? $_POST['lat'] : null;
    $lng = isset($_POST['lng']) && !empty($_POST['lng']) ? $_POST['lng'] : null;
    $delivery = isset($_POST['delivery']) ? 1 : 0;

    if(empty($name) || empty($address)) {
        $error = "Name and Address are required.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO shops (owner_id, name, address, contact_number, opening_hours, latitude, longitude, delivery_available) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $name, $address, $contact, $hours, $lat, $lng, $delivery])) {
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Failed to create shop.";
        }
    }
}

require_once 'includes/header.php';
?>

<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-12 animate-fade-in mb-20">
    <div class="bg-white dark:bg-slate-800 rounded-3xl shadow-xl border border-gray-100 dark:border-gray-700 p-8">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-indigo-50 dark:bg-slate-700 text-primary rounded-full flex items-center justify-center text-3xl mx-auto mb-4">
                <i class="fa-solid fa-store"></i>
            </div>
            <h2 class="text-3xl font-extrabold text-gray-900 dark:text-white">Setup Your Shop</h2>
            <p class="text-gray-500 dark:text-gray-400 mt-2">Fill in the details to start selling locally.</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 text-red-600 p-3 rounded-lg text-sm mb-6 font-medium text-center">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="shop_setup.php" method="POST" class="space-y-6">
            <?php csrf_field(); ?>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Shop Name</label>
                <input type="text" name="name" required class="mt-1 w-full px-4 py-3 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-primary outline-none dark:text-white">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Shop Address</label>
                <textarea name="address" required rows="3" class="mt-1 w-full px-4 py-3 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-primary outline-none dark:text-white"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Contact Number</label>
                    <input type="text" name="contact" required class="mt-1 w-full px-4 py-3 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-primary outline-none dark:text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Opening Hours</label>
                    <input type="text" name="hours" placeholder="e.g. 9 AM - 8 PM" class="mt-1 w-full px-4 py-3 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-primary outline-none dark:text-white">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Location Coordinates</label>
                <div class="flex gap-2">
                    <input type="text" name="lat" id="lat" placeholder="Latitude" readonly class="w-full px-4 py-2 bg-gray-100 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-lg text-sm dark:text-gray-400">
                    <input type="text" name="lng" id="lng" placeholder="Longitude" readonly class="w-full px-4 py-2 bg-gray-100 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-lg text-sm dark:text-gray-400">
                    <button type="button" id="getLocationBtn" class="bg-gray-200 dark:bg-slate-700 text-gray-700 dark:text-gray-300 px-4 py-2 rounded-lg font-medium whitespace-nowrap hover:bg-gray-300 transition-colors">
                        <i class="fa-solid fa-location-crosshairs"></i> Get GPS
                    </button>
                </div>
            </div>

            <div class="flex items-center">
                <input type="checkbox" name="delivery" id="delivery" value="1" class="w-5 h-5 text-primary bg-gray-50 border-gray-300 rounded focus:ring-primary">
                <label for="delivery" class="ml-2 text-sm font-medium text-gray-900 dark:text-gray-300">I offer home delivery for products</label>
            </div>

            <button type="submit" class="w-full bg-primary hover:bg-primary-hover text-white font-bold py-4 rounded-xl shadow-lg transition-colors hover-scale text-lg">
                Complete Setup
            </button>
        </form>
    </div>
</div>

<script>
document.getElementById('getLocationBtn').addEventListener('click', function() {
    const btn = this;
    btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i>';
    if(navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                document.getElementById('lat').value = pos.coords.latitude;
                document.getElementById('lng').value = pos.coords.longitude;
                btn.innerHTML = '<i class="fa-solid fa-check text-green-500"></i>';
            },
            function() {
                alert('Could not get location. Ensure permissions are granted.');
                btn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Get GPS';
            }
        );
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
