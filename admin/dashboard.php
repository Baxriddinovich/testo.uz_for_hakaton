<?php
session_start();
require 'config.php';
date_default_timezone_set('Asia/Tashkent');
// Admin tekshiruvi
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

// Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Ma'lumotlarni olish
 $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
 $totalTests = $pdo->query("SELECT COUNT(*) FROM tests")->fetchColumn();
// So'nggi foydalanuvchilar
 $recentUsers = $pdo->query("SELECT * FROM users ORDER BY id DESC LIMIT 5")->fetchAll();
?>

<!DOCTYPE html>
<html lang="uz" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Pro</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js for real feeling -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        dark: {
                            900: '#0B0C15', // Asosiy fon
                            800: '#151725', // Karta fon
                            700: '#1F2235', // Hover
                        },
                        brand: {
                            500: '#6366f1', // Indigo
                            600: '#4f46e5',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            background-color: #0B0C15;
            color: #e2e8f0;
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #475569; }

        /* Glassmorphism Classes */
        .glass-panel {
            background: rgba(21, 23, 37, 0.7);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        }

        .glass-sidebar {
            background: rgba(11, 12, 21, 0.95);
            backdrop-filter: blur(10px);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        /* Glow Effects */
        .glow-text {
            text-shadow: 0 0 20px rgba(99, 102, 241, 0.5);
        }
        
        .glow-box:hover {
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.15);
            border-color: rgba(99, 102, 241, 0.3);
        }

        /* Animations */
        .fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
            transform: translateY(20px);
        }

        @keyframes fadeInUp {
            to { opacity: 1; transform: translateY(0); }
        }

        .delay-100 { animation-delay: 0.1s; }
        .delay-200 { animation-delay: 0.2s; }
        .delay-300 { animation-delay: 0.3s; }
    </style>
</head>

<body class="antialiased overflow-hidden selection:bg-brand-500 selection:text-white">

    <div class="flex h-screen">
        
        <!-- SIDEBAR -->
        <aside class="w-20 lg:w-64 flex flex-col justify-between glass-sidebar fixed inset-y-0 left-0 z-50 transition-all duration-300">
            <div>
                <!-- Logo -->
                <div class="h-20 flex items-center justify-center lg:justify-start lg:px-8 border-b border-white/5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-500 to-purple-600 flex items-center justify-center shadow-lg shadow-brand-500/30">
                        <i class="fas fa-layer-group text-white text-lg"></i>
                    </div>
                    <span class="ml-3 font-bold text-xl tracking-wide hidden lg:block text-white">Edu<span class="text-brand-500">Pro</span></span>
                </div>

                <!-- Navigation -->
                <nav class="mt-8 px-2 lg:px-4 space-y-2">
                    <a href="dashboard.php" class="flex items-center gap-4 px-4 py-3 rounded-xl bg-brand-500/10 text-brand-500 border border-brand-500/20 group transition-all duration-200">
                        <i class="fas fa-home w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Dashboard</span>
                        <div class="ml-auto w-1.5 h-1.5 rounded-full bg-brand-500 shadow-[0_0_10px_#6366f1] hidden lg:block"></div>
                    </a>
                    
                    <a href="users.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200">
                        <i class="fas fa-users w-5 text-center text-lg group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium hidden lg:block">Foydalanuvchilar</span>
                    </a>

                    <a href="tests.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200">
                        <i class="fas fa-flask w-5 text-center text-lg group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium hidden lg:block">Testlar</span>
                    </a>
                    <a href="blok.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200">
                        <i class="fas fa-flask w-5 text-center text-lg group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium hidden lg:block">Block</span>
                    </a>
                    <a href="natijalar.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200">
                        <i class="fas fa-chart-pie w-5 text-center text-lg group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium hidden lg:block">Natijalar</span>
                    </a>
                </nav>
            </div>

            <!-- Bottom Actions -->
            <div class="p-4 border-t border-white/5">
                <a href="?action=logout" class="flex items-center justify-center lg:justify-start gap-4 px-4 py-3 rounded-xl text-red-400 hover:bg-red-500/10 hover:text-red-300 transition-all duration-200 group">
                    <i class="fas fa-sign-out-alt w-5 text-center group-hover:translate-x-1 transition-transform"></i>
                    <span class="font-medium hidden lg:block">Chiqish</span>
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT WRAPPER -->
        <div class="flex-1 lg:ml-64 relative">
            
            <!-- Ambient Background Glow -->
            <div class="absolute top-[-10%] right-[-5%] w-[500px] h-[500px] bg-brand-500/10 rounded-full blur-[100px] pointer-events-none"></div>
            <div class="absolute bottom-[-10%] left-[-5%] w-[400px] h-[400px] bg-purple-600/10 rounded-full blur-[100px] pointer-events-none"></div>

            <!-- HEADER -->
            <header class="h-20 flex items-center justify-between px-8 z-40 sticky top-0">
                <div>
                    <h2 class="text-2xl font-bold text-white fade-in-up">Boshqaruv Paneli</h2>
                    <p class="text-sm text-slate-400 fade-in-up delay-100">Tizim holati va statistika</p>
                </div>

                <div class="flex items-center gap-6 fade-in-up delay-100">
                    <!-- Search -->
                    <div class="hidden md:flex items-center bg-dark-800/50 border border-white/10 rounded-full px-4 py-2 focus-within:border-brand-500/50 transition-colors">
                        <i class="fas fa-search text-slate-500 text-sm"></i>
                        <input type="text" placeholder="Qidirish..." class="bg-transparent border-none outline-none text-sm text-white px-3 w-48 placeholder-slate-500">
                    </div>

                    <!-- Notification -->
                    <button class="relative p-2 text-slate-400 hover:text-white transition-colors">
                        <i class="fas fa-bell text-lg"></i>
                        <span class="absolute top-1 right-1 w-2 h-2 bg-brand-500 rounded-full animate-pulse"></span>
                    </button>

                    <!-- Profile -->
                    <div class="flex items-center gap-3 pl-6 border-l border-white/10">
                        <div class="text-right hidden sm:block">
                            <p class="text-sm font-semibold text-white">Admin</p>
                            <p class="text-xs text-brand-500">Super Admin</p>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-gradient-to-r from-slate-700 to-slate-600 border border-white/20 p-[1px]">
                            <img src="https://ui-avatars.com/api/?name=Admin&background=6366f1&color=fff" class="w-full h-full rounded-full" alt="Admin">
                        </div>
                    </div>
                </div>
            </header>

            <!-- CONTENT SCROLL AREA -->
            <main class="p-8 overflow-y-auto h-[calc(100vh-80px)]">
                
                <?php if (isset($_SESSION['flash'])): ?>
                    <div class="mb-8 p-4 rounded-xl flex items-center gap-3 border <?= $_SESSION['flash']['type'] == 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' : 'bg-red-500/10 border-red-500/20 text-red-400' ?> fade-in-up">
                        <i class="fas <?= $_SESSION['flash']['type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                        <span class="font-medium"><?= $_SESSION['flash']['message'] ?></span>
                        <button onclick="this.parentElement.remove()" class="ml-auto hover:opacity-70"><i class="fas fa-times"></i></button>
                    </div>
                    <?php unset($_SESSION['flash']); ?>
                <?php endif; ?>

                <!-- STATS GRID -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Card 1 -->
                    <div class="glass-panel p-6 rounded-2xl relative overflow-hidden glow-box fade-in-up delay-100 group">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-slate-400 text-sm font-medium">Foydalanuvchilar</p>
                                <h3 class="text-3xl font-bold text-white mt-2"><?= $totalUsers ?></h3>
                                <span class="text-emerald-400 text-xs font-semibold flex items-center gap-1 mt-2">
                                    <i class="fas fa-arrow-up"></i> +12% this month
                                </span>
                            </div>
                            <div class="w-12 h-12 rounded-xl bg-blue-500/20 text-blue-500 flex items-center justify-center text-xl group-hover:bg-blue-500 group-hover:text-white transition-all duration-300">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                        <!-- Decorative gradient -->
                        <div class="absolute -bottom-8 -right-8 w-24 h-24 bg-blue-500/10 rounded-full blur-2xl group-hover:bg-blue-500/20 transition-all"></div>
                    </div>

                    <!-- Card 2 -->
                    <div class="glass-panel p-6 rounded-2xl relative overflow-hidden glow-box fade-in-up delay-200 group">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-slate-400 text-sm font-medium">Testlar Soni</p>
                                <h3 class="text-3xl font-bold text-white mt-2"><?= $totalTests ?></h3>
                                <span class="text-blue-400 text-xs font-semibold flex items-center gap-1 mt-2">
                                    <i class="fas fa-check"></i> Active
                                </span>
                            </div>
                            <div class="w-12 h-12 rounded-xl bg-purple-500/20 text-purple-500 flex items-center justify-center text-xl group-hover:bg-purple-500 group-hover:text-white transition-all duration-300">
                                <i class="fas fa-file-alt"></i>
                            </div>
                        </div>
                        <div class="absolute -bottom-8 -right-8 w-24 h-24 bg-purple-500/10 rounded-full blur-2xl group-hover:bg-purple-500/20 transition-all"></div>
                    </div>

                    <!-- Card 3 -->
                    <div class="glass-panel p-6 rounded-2xl relative overflow-hidden glow-box fade-in-up delay-300 group">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-slate-400 text-sm font-medium">Vaqt</p>
                                <h3 class="text-3xl font-bold text-white mt-2 font-mono"><?= date('H:i') ?></h3>
                                <span class="text-slate-500 text-xs mt-2 block"><?= date('d M Y') ?></span>
                            </div>
                            <div class="w-12 h-12 rounded-xl bg-amber-500/20 text-amber-500 flex items-center justify-center text-xl group-hover:bg-amber-500 group-hover:text-white transition-all duration-300">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Card 4 (Action) -->
                    <div class="glass-panel p-0 rounded-2xl overflow-hidden glow-box fade-in-up delay-300 flex flex-col">
                        <div class="p-6 flex-1">
                            <p class="text-slate-400 text-sm font-medium">Tezkor harakat</p>
                            <h3 class="text-xl font-bold text-white mt-2">Yangi test</h3>
                        </div>
                        <div class="h-1 bg-gradient-to-r from-brand-500 to-purple-500"></div>
                        <a href="tests.php" class="block p-4 bg-white/5 hover:bg-white/10 text-center text-brand-400 hover:text-brand-300 font-medium transition-colors border-t border-white/5">
                            Yaratish <i class="fas fa-arrow-right ml-2 text-xs"></i>
                        </a>
                    </div>
                </div>

                <!-- CHARTS AND TABLES GRID -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                    
                    <!-- BIG CHART AREA (2/3) -->
                    <div class="glass-panel p-6 rounded-2xl lg:col-span-2 fade-in-up delay-200">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="text-lg font-bold text-white">Faollik Statistikasi</h3>
                            <select class="bg-dark-900 border border-white/10 rounded-lg text-xs text-slate-300 px-2 py-1 outline-none">
                                <option>Haftalik</option>
                                <option>Oylik</option>
                            </select>
                        </div>
                        <!-- Chart Container -->
                        <div class="h-64 w-full relative">
                            <canvas id="activityChart"></canvas>
                        </div>
                    </div>

                    <!-- RECENT USERS (1/3) -->
                    <div class="glass-panel p-0 rounded-2xl fade-in-up delay-300 overflow-hidden flex flex-col">
                        <div class="p-6 border-b border-white/5">
                            <h3 class="text-lg font-bold text-white">So'nggi a'zolar</h3>
                        </div>
                        <div class="flex-1 overflow-y-auto p-4 space-y-2 max-h-[300px]">
                            <?php if (count($recentUsers) > 0): ?>
                                <?php foreach ($recentUsers as $u): ?>
                                <div class="flex items-center justify-between p-3 rounded-xl bg-white/5 hover:bg-white/10 transition-colors border border-transparent hover:border-white/5 cursor-default">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-slate-700 flex items-center justify-center text-white font-bold text-sm border border-white/10">
                                            <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-white"><?= htmlspecialchars($u['name']) ?></p>
                                            <p class="text-xs text-slate-500"><?= ucfirst($u['role']) ?></p>
                                        </div>
                                    </div>
                                    <div class="w-2 h-2 rounded-full bg-emerald-500 shadow-[0_0_8px_#10b981]"></div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="p-8 text-center text-slate-500 text-sm">Ma'lumot yo'q</div>
                            <?php endif; ?>
                        </div>
                        <div class="p-4 border-t border-white/5 bg-white/5">
                            <a href="users.php" class="block text-center text-sm text-brand-400 hover:text-brand-300 font-medium">Barchasini ko'rish</a>
                        </div>
                    </div>
                </div>

                <!-- BOTTOM SECTION -->
                <div class="glass-panel p-6 rounded-2xl fade-in-up delay-300">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold text-white">Server Manzillari</h3>
                        <span class="px-3 py-1 rounded-full bg-emerald-500/10 text-emerald-500 text-xs font-bold border border-emerald-500/20">ONLINE</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-dark-900/50 p-4 rounded-xl border border-white/5">
                            <div class="flex justify-between text-xs text-slate-400 mb-2">
                                <span>CPU Usage</span>
                                <span>24%</span>
                            </div>
                            <div class="w-full bg-slate-800 rounded-full h-1.5">
                                <div class="bg-brand-500 h-1.5 rounded-full" style="width: 24%"></div>
                            </div>
                        </div>
                        <div class="bg-dark-900/50 p-4 rounded-xl border border-white/5">
                            <div class="flex justify-between text-xs text-slate-400 mb-2">
                                <span>Memory</span>
                                <span>45%</span>
                            </div>
                            <div class="w-full bg-slate-800 rounded-full h-1.5">
                                <div class="bg-purple-500 h-1.5 rounded-full" style="width: 45%"></div>
                            </div>
                        </div>
                        <div class="bg-dark-900/50 p-4 rounded-xl border border-white/5">
                            <div class="flex justify-between text-xs text-slate-400 mb-2">
                                <span>Storage</span>
                                <span>12%</span>
                            </div>
                            <div class="w-full bg-slate-800 rounded-full h-1.5">
                                <div class="bg-blue-500 h-1.5 rounded-full" style="width: 12%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <footer class="mt-12 mb-4 text-center text-xs text-slate-600">
                    &copy; <?= date('Y') ?> EduPro Admin Panel. All rights reserved.
                </footer>
            </main>
        </div>
    </div>

    <!-- Chart.js Script -->
    <script>
        const ctx = document.getElementById('activityChart').getContext('2d');
        
        // Gradient for chart
        let gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(99, 102, 241, 0.5)'); // Brand color
        gradient.addColorStop(1, 'rgba(99, 102, 241, 0.0)');

        const activityChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Tashriflar',
                    data: [12, 19, 15, 25, 22, 30, 45],
                    borderColor: '#6366f1',
                    backgroundColor: gradient,
                    borderWidth: 2,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#6366f1',
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    fill: true,
                    tension: 0.4 // Smooth curve
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: 'rgba(21, 23, 37, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#cbd5e1',
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b' }
                    },
                    y: {
                        grid: { color: 'rgba(255, 255, 255, 0.05)' },
                        ticks: { color: '#64748b' },
                        beginAtZero: true
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                }
            }
        });
    </script>
</body>
</html>