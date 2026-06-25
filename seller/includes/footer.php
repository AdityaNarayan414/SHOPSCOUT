        </main>
    </div>

    <!-- Mobile Navigation Drawer -->
    <div id="mobileDrawer" class="fixed inset-0 bg-slate-900/80 z-40 hidden md:hidden">
        <div class="bg-slate-800 w-64 h-full shadow-2xl flex flex-col transform -translate-x-full transition-transform duration-300" id="drawerContent">
            <div class="p-4 border-b border-slate-700 flex justify-between items-center text-white">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-store text-accent"></i>
                    <h2 class="font-bold">Seller Central</h2>
                </div>
                <button id="closeDrawerBtn" class="text-slate-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>
            
            <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
                <?php
                foreach ($nav_items as $item) {
                    $active = ($current_page === $item['url']) ? 'bg-primary text-white shadow-md' : 'text-slate-300 hover:bg-slate-700 hover:text-white';
                    echo '<a href="' . $item['url'] . '" class="flex items-center gap-3 px-3 py-3 rounded-lg transition-all ' . $active . '">
                            <i class="fa-solid ' . $item['icon'] . ' w-5 text-center"></i>
                            <span class="font-medium">' . $item['label'] . '</span>
                          </a>';
                }
                ?>
            </nav>
            <div class="p-4 border-t border-slate-700">
                <a href="../logout.php" class="flex items-center gap-3 px-3 py-3 rounded-lg text-red-400 hover:bg-red-900/30 hover:text-red-300 transition-colors w-full font-medium">
                    <i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const closeDrawerBtn = document.getElementById('closeDrawerBtn');
        const mobileDrawer = document.getElementById('mobileDrawer');
        const drawerContent = document.getElementById('drawerContent');

        function toggleDrawer(show) {
            if (show) {
                mobileDrawer.classList.remove('hidden');
                setTimeout(() => {
                    drawerContent.classList.remove('-translate-x-full');
                }, 10);
            } else {
                drawerContent.classList.add('-translate-x-full');
                setTimeout(() => {
                    mobileDrawer.classList.add('hidden');
                }, 300);
            }
        }

        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', () => toggleDrawer(true));
        }
        if (closeDrawerBtn) {
            closeDrawerBtn.addEventListener('click', () => toggleDrawer(false));
        }

        // Theme Toggle (if needed)
        const themeToggleBtn = document.getElementById('themeToggle');
        if (themeToggleBtn) {
            themeToggleBtn.addEventListener('click', function() {
                document.documentElement.classList.toggle('dark');
                if (document.documentElement.classList.contains('dark')) {
                    localStorage.setItem('color-theme', 'dark');
                } else {
                    localStorage.setItem('color-theme', 'light');
                }
            });
        }
    </script>
</body>
</html>
