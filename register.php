<?php
require_once 'includes/db.php';
require_once 'includes/security.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforce_csrf();
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $role = $_POST['role'] === 'shopkeeper' ? 'shopkeeper' : 'customer';

    if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email is already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $email, $phone, $hash, $role])) {
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['user_name'] = $name;
                $_SESSION['role'] = $role;
                header("Location: index.php");
                exit;
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 animate-fade-in mb-20">
    <div class="max-w-md w-full bg-white dark:bg-slate-800 p-8 rounded-3xl shadow-xl border border-gray-100 dark:border-gray-700">
        <div class="text-center mb-8">
            <h2 class="text-3xl font-extrabold text-gray-900 dark:text-white">Create an Account</h2>
            <p class="text-gray-500 dark:text-gray-400 mt-2">Join ShopScout today</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 text-red-600 p-3 rounded-lg text-sm mb-6 font-medium text-center">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form class="space-y-5" action="register.php" method="POST">
            <?php csrf_field(); ?>
            
            <div class="grid grid-cols-2 gap-4 mb-6">
                <label class="cursor-pointer">
                    <input type="radio" name="role" value="customer" class="peer sr-only" checked>
                    <div class="p-4 rounded-xl border-2 border-gray-200 dark:border-gray-600 peer-checked:border-primary peer-checked:bg-indigo-50 dark:peer-checked:bg-slate-700 text-center transition-all">
                        <i class="fa-solid fa-user text-2xl mb-2 text-gray-400 peer-checked:text-primary"></i>
                        <p class="font-bold text-gray-900 dark:text-white">Customer</p>
                    </div>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="role" value="shopkeeper" class="peer sr-only">
                    <div class="p-4 rounded-xl border-2 border-gray-200 dark:border-gray-600 peer-checked:border-primary peer-checked:bg-indigo-50 dark:peer-checked:bg-slate-700 text-center transition-all">
                        <i class="fa-solid fa-store text-2xl mb-2 text-gray-400 peer-checked:text-primary"></i>
                        <p class="font-bold text-gray-900 dark:text-white">Shopkeeper</p>
                    </div>
                </label>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Full Name</label>
                <input name="name" type="text" required class="mt-1 block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl bg-gray-50 dark:bg-slate-900 dark:text-white focus:ring-primary focus:border-primary outline-none transition-colors">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email Address</label>
                <input name="email" type="email" required class="mt-1 block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl bg-gray-50 dark:bg-slate-900 dark:text-white focus:ring-primary focus:border-primary outline-none transition-colors">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Phone Number</label>
                <input name="phone" type="tel" required class="mt-1 block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl bg-gray-50 dark:bg-slate-900 dark:text-white focus:ring-primary focus:border-primary outline-none transition-colors">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Password</label>
                <input name="password" type="password" required minlength="6" class="mt-1 block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl bg-gray-50 dark:bg-slate-900 dark:text-white focus:ring-primary focus:border-primary outline-none transition-colors">
            </div>

            <button type="submit" class="w-full flex justify-center py-3 px-4 rounded-xl shadow-md text-sm font-bold text-white bg-primary hover:bg-primary-hover transition-all hover-scale mt-6">
                Create Account
            </button>
        </form>

        <div class="mt-8 text-center text-sm text-gray-600 dark:text-gray-400">
            Already have an account? 
            <a href="login.php" class="font-bold text-primary hover:text-primary-hover ml-1">Sign in</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
