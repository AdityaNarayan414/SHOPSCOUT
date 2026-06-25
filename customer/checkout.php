<?php
require_once '../includes/db.php';
require_once '../includes/security.php';
if (isset($_SESSION["role"]) && $_SESSION["role"] === "shopkeeper") { header("Location: ../seller/dashboard.php"); exit; }

enforce_csrf();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch ONLY deliverable cart items
$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.quantity, p.id as product_id, p.price, p.shop_id, s.name as shop_name
    FROM cart c
    JOIN products p ON c.product_id = p.id
    JOIN shops s ON p.shop_id = s.id
    WHERE c.user_id = ? AND s.delivery_available = 1
");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($items)) {
    header("Location: cart.php");
    exit;
}

// Get User's default address or last used location
$stmt = $pdo->prepare("SELECT address FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();
$default_address = $user_info['address'] ?? '';
if (empty($default_address) && isset($_SESSION['current_location'])) {
    $default_address = $_SESSION['current_location']['address'];
}

// Handle Order Placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $address = trim($_POST['address']);
    $payment_method = $_POST['payment_method'];
    
    // Group items by shop to create multiple orders
    $orders_by_shop = [];
    foreach ($items as $item) {
        $shop_id = $item['shop_id'];
        if (!isset($orders_by_shop[$shop_id])) {
            $orders_by_shop[$shop_id] = [
                'total' => 0,
                'items' => []
            ];
        }
        $line_total = $item['price'] * $item['quantity'];
        $orders_by_shop[$shop_id]['total'] += $line_total;
        $orders_by_shop[$shop_id]['items'][] = $item;
    }
    
    $pdo->beginTransaction();
    try {
        $order_ids = [];
        foreach ($orders_by_shop as $shop_id => $data) {
            $total = $data['total'];
            $tax = $total * 0.05; // 5% tax
            $delivery = 50.00; // Flat 50 delivery
            $grand_total = $total + $tax + $delivery;
            
            // 1. Insert Order
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, shop_id, total_amount, delivery_charge, tax, delivery_address) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $shop_id, $grand_total, $delivery, $tax, $address]);
            $order_id = $pdo->lastInsertId();
            $order_ids[] = $order_id;
            
            // 2. Insert Order Items
            $stmtItems = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            foreach ($data['items'] as $item) {
                $stmtItems->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
            }
            
            // 3. Insert Payment
            $status = $payment_method === 'COD' ? 'Pending' : 'Completed'; // Simulate payment success
            $tx_id = $payment_method === 'COD' ? 'COD-' . time() . '-' . rand(1000, 9999) : 'TXN' . rand(10000000, 99999999);
            
            $stmtPayment = $pdo->prepare("INSERT INTO payments (order_id, payment_method, payment_status, transaction_id) VALUES (?, ?, ?, ?)");
            $stmtPayment->execute([$order_id, $payment_method, $status, $tx_id]);
            
            // 3b. Insert into Payment History for Demo Purposes
            $stmtHist = $pdo->prepare("INSERT INTO payment_history (order_id, user_id, transaction_id, amount, payment_method, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtHist->execute([$order_id, $user_id, $tx_id, $grand_total, $payment_method, $status]);
            
            // 4. Create Notification for Shopkeeper
            $stmtShop = $pdo->prepare("SELECT owner_id FROM shops WHERE id = ?");
            $stmtShop->execute([$shop_id]);
            $owner = $stmtShop->fetch();
            if ($owner) {
                $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
                $stmtNotif->execute([$owner['owner_id'], "New Order Received", "You have received a new order (#$order_id) for ₹".number_format($grand_total, 2), "order"]);
            }
        }
        
        // Clear ONLY deliverable items from Cart
        $stmt = $pdo->prepare("
            DELETE c FROM cart c
            JOIN products p ON c.product_id = p.id
            JOIN shops s ON p.shop_id = s.id
            WHERE c.user_id = ? AND s.delivery_available = 1
        ");
        $stmt->execute([$user_id]);
        
        $pdo->commit();
        
        $_SESSION['last_orders'] = $order_ids;
        header("Location: order_success.php");
        exit;
        
    } catch(Exception $e) {
        $pdo->rollBack();
        $error = "Failed to place order: " . $e->getMessage();
    }
}

// Calculate totals for display
$subtotal = 0;
$shops_involved = [];
foreach ($items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
    $shops_involved[$item['shop_id']] = true;
}
$shop_count = count($shops_involved);
$total_tax = $subtotal * 0.05;
$total_delivery = 50.00 * $shop_count; // Delivery charge per shop
$grand_total = $subtotal + $total_tax + $total_delivery;

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 animate-fade-in mb-20">
    <div class="mb-8 flex justify-between items-end">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white flex items-center gap-3">
                <i class="fa-solid fa-credit-card text-primary"></i> Checkout
            </h1>
            <p class="text-gray-500 dark:text-gray-400 mt-2">Complete your order securely.</p>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="bg-red-50 text-red-600 p-4 rounded-xl mb-6 font-medium flex items-center">
            <i class="fa-solid fa-triangle-exclamation mr-2"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form action="checkout.php" method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-8" id="checkoutForm">
        <?php csrf_field(); ?>
        
        <div class="lg:col-span-2 space-y-6">
            
            <!-- STEP 1: Address -->
            <div id="step-1" class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border-2 border-primary overflow-hidden transition-all">
                <div class="p-6 bg-primary/5 border-b border-primary/20 flex justify-between items-center cursor-pointer" onclick="goToStep(1)">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white flex items-center gap-3">
                        <span class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center text-sm shadow-md">1</span>
                        Delivery Address
                    </h2>
                    <span id="step-1-summary" class="text-sm font-medium text-gray-500 hidden">...</span>
                </div>
                <div id="step-1-content" class="p-6 space-y-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Detailed Address</label>
                    <textarea name="address" id="addressInput" rows="3" required
                        class="w-full px-4 py-3 bg-gray-50 dark:bg-slate-900 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-primary outline-none transition-shadow text-gray-900 dark:text-white"
                        placeholder="House No, Street, Landmark, City, Pincode"><?= htmlspecialchars($default_address) ?></textarea>
                    
                    <button type="button" onclick="goToStep(2)" class="bg-accent hover:bg-yellow-600 text-white font-bold py-3 px-8 rounded-xl shadow-md transition-colors mt-4">
                        Use this Address
                    </button>
                </div>
            </div>

            <!-- STEP 2: Payment -->
            <div id="step-2" class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden transition-all opacity-50">
                <div class="p-6 bg-gray-50 dark:bg-slate-800/50 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center cursor-pointer" onclick="goToStep(2)">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white flex items-center gap-3">
                        <span class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center text-sm" id="step-2-badge">2</span>
                        Payment Method
                    </h2>
                    <span id="step-2-summary" class="text-sm font-medium text-gray-500 hidden">...</span>
                </div>
                
                <div id="step-2-content" class="p-6 space-y-4 hidden">
                    <label class="flex items-center p-4 border-2 border-primary bg-primary/5 rounded-xl cursor-pointer transition-colors" id="label-COD" onclick="selectPayment('COD')">
                        <input type="radio" name="payment_method" value="COD" class="w-5 h-5 text-primary" checked>
                        <div class="ml-4 flex-1">
                            <span class="block font-bold text-gray-900 dark:text-white">Cash on Delivery (COD)</span>
                            <span class="block text-sm text-gray-500">Pay when your order arrives</span>
                        </div>
                        <i class="fa-solid fa-money-bill-wave text-2xl text-green-500"></i>
                    </label>

                    <label class="flex items-center p-4 border border-gray-200 dark:border-gray-600 rounded-xl cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors" id="label-UPI" onclick="selectPayment('UPI')">
                        <input type="radio" name="payment_method" value="UPI" class="w-5 h-5 text-primary">
                        <div class="ml-4 flex-1">
                            <span class="block font-bold text-gray-900 dark:text-white">UPI (GPay, PhonePe, Paytm)</span>
                            <span class="block text-sm text-gray-500">Instant secure transfer</span>
                        </div>
                        <i class="fa-solid fa-qrcode text-2xl text-indigo-500"></i>
                    </label>

                    <label class="flex items-center p-4 border border-gray-200 dark:border-gray-600 rounded-xl cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors" id="label-CARD" onclick="selectPayment('CARD')">
                        <input type="radio" name="payment_method" value="CARD" class="w-5 h-5 text-primary">
                        <div class="ml-4 flex-1">
                            <span class="block font-bold text-gray-900 dark:text-white">Credit / Debit Card</span>
                            <span class="block text-sm text-gray-500">Visa, Mastercard, RuPay</span>
                        </div>
                        <i class="fa-regular fa-credit-card text-2xl text-blue-500"></i>
                    </label>

                    <!-- Fake UPI Payment Gateway -->
                    <div id="simulated-upi" class="hidden mt-4 p-6 border-2 border-indigo-200 dark:border-indigo-900/50 rounded-xl bg-indigo-50/50 dark:bg-slate-900">
                        <div class="text-center">
                            <p class="font-bold text-gray-900 dark:text-white mb-2">Scan QR Code to Pay</p>
                            <div class="w-40 h-40 bg-white border-4 border-gray-200 rounded-xl mx-auto flex items-center justify-center p-2 mb-3">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=upi://pay?pa=SHOPSCOUT-DEMO-UPI&pn=ShopScout&am=<?= $grand_total ?>" alt="UPI QR Code" class="w-full h-full opacity-80 mix-blend-multiply">
                            </div>
                            <p class="text-sm font-medium text-gray-500 mb-1">UPI ID: <span class="font-bold text-indigo-600">SHOPSCOUT-DEMO-UPI@oksbi</span></p>
                            <p class="text-xs text-gray-400">Please do not use real money. This is a demo.</p>
                        </div>
                    </div>

                    <!-- Fake Card Payment Gateway -->
                    <div id="simulated-card" class="hidden mt-4 p-6 border-2 border-blue-200 dark:border-blue-900/50 rounded-xl bg-blue-50/50 dark:bg-slate-900">
                        <p class="font-bold text-gray-900 dark:text-white mb-4"><i class="fa-solid fa-lock text-blue-500 mr-2"></i> Secure Card Payment</p>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Card Number</label>
                                <div class="relative">
                                    <input type="text" placeholder="XXXX XXXX XXXX XXXX" class="w-full pl-10 pr-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-blue-500 font-mono tracking-widest text-sm">
                                    <i class="fa-brands fa-cc-visa absolute left-3 top-3 text-gray-400 text-lg"></i>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 mb-1">Expiry Date</label>
                                    <input type="text" placeholder="MM/YY" class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-blue-500 font-mono text-center text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 mb-1">CVV</label>
                                    <input type="password" placeholder="•••" class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-blue-500 font-mono text-center text-sm" maxlength="3">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Cardholder Name</label>
                                <input type="text" placeholder="JANE DOE" class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-blue-500 uppercase text-sm">
                            </div>
                        </div>
                    </div>

                    <button type="button" onclick="goToStep(3)" class="bg-accent hover:bg-yellow-600 text-white font-bold py-3 px-8 rounded-xl shadow-md transition-colors mt-4">
                        Use this Payment Method
                    </button>
                </div>
            </div>

            <!-- STEP 3: Order Review -->
            <div id="step-3" class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden transition-all opacity-50">
                <div class="p-6 bg-gray-50 dark:bg-slate-800/50 flex justify-between items-center cursor-pointer" onclick="goToStep(3)">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white flex items-center gap-3">
                        <span class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center text-sm" id="step-3-badge">3</span>
                        Review Items and Delivery
                    </h2>
                </div>
                
                <div id="step-3-content" class="p-6 space-y-4 hidden border-t border-gray-200 dark:border-gray-700">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <?php foreach($items as $item): ?>
                            <div class="flex gap-4 p-3 border border-gray-100 dark:border-gray-700 rounded-xl">
                                <div class="w-16 h-16 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                                    <?php if($item['image_url']): ?>
                                        <img src="<?= htmlspecialchars($item['image_url']) ?>" class="w-full h-full object-cover">
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-900 dark:text-white text-sm line-clamp-1"><?= htmlspecialchars($item['title']) ?></h4>
                                    <p class="text-xs text-gray-500">Qty: <?= $item['quantity'] ?> | Shop: <?= htmlspecialchars($item['shop_name']) ?></p>
                                    <p class="font-bold text-primary text-sm mt-1">₹<?= number_format($item['price'], 2) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="submit" name="place_order" class="bg-primary hover:bg-primary-hover text-white font-bold py-4 px-8 rounded-xl shadow-lg transition-colors mt-4 w-full md:w-auto text-lg">
                        Place Your Order
                    </button>
                </div>
            </div>

        </div>

        <!-- Order Summary Sidebar -->
        <div class="lg:col-span-1">
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-6 sticky top-24">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white border-b border-gray-200 dark:border-gray-700 pb-4 mb-4">Order Summary</h3>
                
                <div class="space-y-3 mb-6">
                    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400">
                        <span>Items Total (<?= count($items) ?> items)</span>
                        <span class="font-medium text-gray-900 dark:text-white">₹<?= number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400">
                        <span>Tax (5%)</span>
                        <span class="font-medium text-gray-900 dark:text-white">₹<?= number_format($total_tax, 2) ?></span>
                    </div>
                    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400">
                        <span>Delivery (₹50 x <?= $shop_count ?> shops)</span>
                        <span class="font-medium text-gray-900 dark:text-white">₹<?= number_format($total_delivery, 2) ?></span>
                    </div>
                </div>
                
                <div class="border-t border-gray-200 dark:border-gray-700 pt-4 mb-6">
                    <div class="flex justify-between items-end">
                        <span class="text-base font-bold text-gray-900 dark:text-white">Order Total</span>
                        <span class="text-3xl font-black text-primary">₹<?= number_format($grand_total, 2) ?></span>
                    </div>
                </div>

                <div class="bg-indigo-50 dark:bg-slate-700 rounded-xl p-4 mb-6">
                    <p class="text-xs text-indigo-800 dark:text-indigo-300 flex items-start gap-2">
                        <i class="fa-solid fa-shield-check text-sm"></i>
                        <span>Safe and secure payments. 100% Authentic products from local shops.</span>
                    </p>
                </div>

                <button type="submit" name="place_order" id="sidebarPlaceOrderBtn" class="w-full flex justify-center items-center gap-2 bg-gray-300 text-gray-500 cursor-not-allowed font-bold py-4 px-4 rounded-xl transition-all text-lg" disabled>
                    Place Order Now <i class="fa-solid fa-lock"></i>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    function selectPayment(method) {
        document.querySelectorAll('input[name="payment_method"]').forEach(r => r.checked = false);
        document.querySelector(`input[value="${method}"]`).checked = true;

        document.querySelectorAll('[id^="label-"]').forEach(el => {
            el.classList.remove('border-primary', 'bg-primary/5', 'border-2');
            el.classList.add('border-gray-200', 'border');
        });

        const activeLabel = document.getElementById(`label-${method}`);
        activeLabel.classList.add('border-primary', 'bg-primary/5', 'border-2');
        activeLabel.classList.remove('border-gray-200', 'border');

        if(method === 'UPI') {
            document.getElementById('simulated-upi').classList.remove('hidden');
            document.getElementById('simulated-card').classList.add('hidden');
        } else if(method === 'CARD') {
            document.getElementById('simulated-card').classList.remove('hidden');
            document.getElementById('simulated-upi').classList.add('hidden');
        } else {
            document.getElementById('simulated-upi').classList.add('hidden');
            document.getElementById('simulated-card').classList.add('hidden');
        }
    }

    function goToStep(step) {
        // Validation before moving to next step
        if (step === 2) {
            const address = document.getElementById('addressInput').value.trim();
            if(!address) {
                alert("Please enter a delivery address.");
                return;
            }
            document.getElementById('step-1-summary').textContent = address.substring(0, 30) + '...';
            document.getElementById('step-1-summary').classList.remove('hidden');
        }
        
        if (step === 3) {
            const pm = document.querySelector('input[name="payment_method"]:checked').value;
            document.getElementById('step-2-summary').textContent = pm;
            document.getElementById('step-2-summary').classList.remove('hidden');
            
            // Enable sidebar place order button
            const btn = document.getElementById('sidebarPlaceOrderBtn');
            btn.disabled = false;
            btn.classList.remove('bg-gray-300', 'text-gray-500', 'cursor-not-allowed');
            btn.classList.add('bg-primary', 'hover:bg-primary-hover', 'text-white', 'shadow-lg');
        }

        // Reset all steps to collapsed state
        [1, 2, 3].forEach(i => {
            document.getElementById(`step-${i}-content`).classList.add('hidden');
            document.getElementById(`step-${i}`).classList.remove('border-2', 'border-primary');
            document.getElementById(`step-${i}`).classList.add('border', 'border-gray-200', 'opacity-50');
            
            const header = document.getElementById(`step-${i}`).firstElementChild;
            header.classList.remove('bg-primary/5', 'border-primary/20');
            header.classList.add('bg-gray-50', 'dark:bg-slate-800/50');
            
            const badge = document.getElementById(`step-${i}-badge`);
            if (badge) {
                badge.classList.remove('bg-primary', 'text-white');
                badge.classList.add('bg-gray-300', 'text-gray-600');
            }
        });

        // Expand target step
        document.getElementById(`step-${step}-content`).classList.remove('hidden');
        document.getElementById(`step-${step}`).classList.add('border-2', 'border-primary');
        document.getElementById(`step-${step}`).classList.remove('border', 'border-gray-200', 'opacity-50');
        
        const targetHeader = document.getElementById(`step-${step}`).firstElementChild;
        targetHeader.classList.add('bg-primary/5', 'border-primary/20');
        targetHeader.classList.remove('bg-gray-50', 'dark:bg-slate-800/50');
        
        const targetBadge = document.getElementById(`step-${step}-badge`);
        if (targetBadge) {
            targetBadge.classList.add('bg-primary', 'text-white');
            targetBadge.classList.remove('bg-gray-300', 'text-gray-600');
        }
    }
</script>

<?php require_once 'includes/footer.php'; ?>
