    </main>

    <!-- Desktop Footer -->
    <footer class="bg-white dark:bg-slate-800 border-t border-gray-200 dark:border-gray-700 mt-12 py-12 transition-colors hidden md:block">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div class="md:col-span-1">
                    <a href="index.php" class="text-2xl font-bold text-primary flex items-center gap-2 mb-4">
                        <i class="fa-solid fa-store"></i> ShopScout
                    </a>
                    <p class="text-sm text-gray-500 dark:text-gray-400">The AI-Powered Hyperlocal Shopping Platform. Find, compare, and buy from shops near you.</p>
                </div>
                
                <div>
                    <h4 class="font-bold text-gray-900 dark:text-white mb-4">For Customers</h4>
                    <ul class="space-y-2 text-sm text-gray-500 dark:text-gray-400">
                        <li><a href="search.php" class="hover:text-primary transition-colors">Search Products</a></li>
                        <li><a href="locator.php" class="hover:text-primary transition-colors">Shop Map</a></li>
                        <li><a href="image_search.php" class="hover:text-primary transition-colors">AI Image Search</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="font-bold text-gray-900 dark:text-white mb-4">For Shopkeepers</h4>
                    <ul class="space-y-2 text-sm text-gray-500 dark:text-gray-400">
                        <li><a href="register.php" class="hover:text-primary transition-colors">Sell on ShopScout</a></li>
                        <li><a href="dashboard.php" class="hover:text-primary transition-colors">Shop Dashboard</a></li>
                        <li><a href="analytics.php" class="hover:text-primary transition-colors">Analytics</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="font-bold text-gray-900 dark:text-white mb-4">Connect</h4>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-400 hover:text-primary transition-colors"><i class="fa-brands fa-facebook text-xl"></i></a>
                        <a href="#" class="text-gray-400 hover:text-primary transition-colors"><i class="fa-brands fa-twitter text-xl"></i></a>
                        <a href="#" class="text-gray-400 hover:text-primary transition-colors"><i class="fa-brands fa-instagram text-xl"></i></a>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-200 dark:border-gray-700 mt-8 pt-8 text-center text-sm text-gray-400">
                &copy; <?= date('Y') ?> ShopScout. All rights reserved.
            </div>
        </div>
    </footer>

    <!-- Mobile Bottom Navigation (App Style) -->
    <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
    <div class="md:hidden fixed bottom-0 left-0 right-0 bg-white dark:bg-slate-800 border-t border-gray-200 dark:border-gray-700 z-[100] pb-[env(safe-area-inset-bottom)]">
        <div class="flex justify-around items-center h-[60px]">
            <a href="index.php" class="flex flex-col items-center justify-center w-full h-full <?= ($current_page == 'index.php') ? 'text-primary' : 'text-gray-500 dark:text-gray-400' ?>">
                <i class="fa-solid fa-house text-lg mb-1"></i>
                <span class="text-[10px] font-medium">Home</span>
            </a>
            
            <a href="search.php" class="flex flex-col items-center justify-center w-full h-full <?= ($current_page == 'search.php') ? 'text-primary' : 'text-gray-500 dark:text-gray-400' ?>">
                <i class="fa-solid fa-magnifying-glass text-lg mb-1"></i>
                <span class="text-[10px] font-medium">Search</span>
            </a>
            
            <a href="cart.php" class="flex flex-col items-center justify-center w-full h-full relative <?= ($current_page == 'cart.php' || $current_page == 'checkout.php') ? 'text-primary' : 'text-gray-500 dark:text-gray-400' ?>">
                <i class="fa-solid fa-shopping-cart text-lg mb-1"></i>
                <span class="text-[10px] font-medium">Cart</span>
                <span class="absolute top-1 right-3 bg-accent text-white text-[8px] font-bold rounded-full h-3 w-3 flex items-center justify-center">0</span>
            </a>
            
            <a href="my_orders.php" class="flex flex-col items-center justify-center w-full h-full <?= ($current_page == 'my_orders.php') ? 'text-primary' : 'text-gray-500 dark:text-gray-400' ?>">
                <i class="fa-solid fa-box text-lg mb-1"></i>
                <span class="text-[10px] font-medium">Orders</span>
            </a>

            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="profile.php" class="flex flex-col items-center justify-center w-full h-full <?= ($current_page == 'profile.php' || $current_page == 'dashboard.php') ? 'text-primary' : 'text-gray-500 dark:text-gray-400' ?>">
                    <i class="fa-solid fa-user text-lg mb-1"></i>
                    <span class="text-[10px] font-medium">Profile</span>
                </a>
            <?php else: ?>
                <a href="login.php" class="flex flex-col items-center justify-center w-full h-full <?= ($current_page == 'login.php' || $current_page == 'register.php') ? 'text-primary' : 'text-gray-500 dark:text-gray-400' ?>">
                    <i class="fa-solid fa-sign-in-alt text-lg mb-1"></i>
                    <span class="text-[10px] font-medium">Login</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Theme Toggle Script -->
    <script>
        const themeToggleBtn = document.getElementById('themeToggle');
        const htmlElement = document.documentElement;

        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            htmlElement.classList.add('dark');
        } else {
            htmlElement.classList.remove('dark');
        }

        if(themeToggleBtn) {
            themeToggleBtn.addEventListener('click', function() {
                htmlElement.classList.toggle('dark');
                if (htmlElement.classList.contains('dark')) {
                    localStorage.setItem('color-theme', 'dark');
                } else {
                    localStorage.setItem('color-theme', 'light');
                }
            });
        }
    </script>
</body>
</html>
