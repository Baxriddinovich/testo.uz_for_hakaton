<?php
/**
 * Blok Test - Fanlar Boshqaruvi
 */
session_start();
require 'config.php';
date_default_timezone_set('Asia/Tashkent');

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$message = '';
$message_type = '';

// Fan qo'shish
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_fan'])) {
    $nomi = trim($_POST['fan_nomi'] ?? '');
    $turi = $_POST['fan_turi'] ?? 'asosiy';
    $ball = floatval($_POST['fan_ball'] ?? 2.1);
    
    if (!empty($nomi)) {
        try {
            $check = $pdo->prepare("SELECT id FROM fanlar WHERE nomi = ?");
            $check->execute([$nomi]);
            if ($check->fetch()) {
                $message = 'Bu fan allaqachon mavjud!';
                $message_type = 'error';
            } else {
                $insert = $pdo->prepare("INSERT INTO fanlar (nomi, turi, ball_koeffitsient) VALUES (?, ?, ?)");
                $insert->execute([$nomi, $turi, $ball]);
                $message = 'Fan muvaffaqiyatli qo\'shildi!';
                $message_type = 'success';
            }
        } catch (PDOException $e) {
            $message = 'Xatolik yuz berdi!';
            $message_type = 'error';
        }
    }
}

// Fan o'chirish
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("UPDATE fanlar SET status = 0 WHERE id = ?")->execute([$id]);
    $message = 'Fan o\'chirildi!';
    $message_type = 'success';
}

// Fanlarni olish
$fanlar = $pdo->query("
    SELECT f.*, 
           (SELECT COUNT(*) FROM savollar s WHERE s.fan_id = f.id AND s.status = 1) as savollar_soni
    FROM fanlar f 
    WHERE f.status = 1 
    ORDER BY f.turi DESC, f.nomi
")->fetchAll(PDO::FETCH_ASSOC);

$stats = [
    'total' => count($fanlar),
    'asosiy' => 0,
    'majburiy' => 0,
    'yetarli' => 0
];

foreach ($fanlar as $f) {
    if ($f['turi'] === 'asosiy') $stats['asosiy']++;
    else $stats['majburiy']++;
    $min = $f['turi'] === 'asosiy' ? 30 : 10;
    if ($f['savollar_soni'] >= $min) $stats['yetarli']++;
}
?>

<!DOCTYPE html>
<html lang="uz" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fanlar | Blok Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        dark: { 900: '#0B0C15', 800: '#151725', 700: '#1F2235' },
                        brand: { 500: '#6366f1', 600: '#4f46e5' }
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #0B0C15; color: #e2e8f0; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
        .glass-panel {
            background: rgba(21, 23, 37, 0.7);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .glass-sidebar {
            background: rgba(11, 12, 21, 0.95);
            backdrop-filter: blur(10px);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }
        .glow-box:hover {
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.15);
            border-color: rgba(99, 102, 241, 0.3);
        }
        .input-field {
            background: rgba(11, 12, 21, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            transition: all 0.3s ease;
        }
        .input-field:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
            outline: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -10px rgba(99, 102, 241, 0.5);
        }
    </style>
</head>

<body class="antialiased">

    <div class="flex h-screen">
        
        <!-- SIDEBAR -->
        <aside class="w-20 lg:w-64 flex flex-col justify-between glass-sidebar fixed inset-y-0 left-0 z-50">
            <div>
                <div class="h-20 flex items-center justify-center lg:justify-start lg:px-8 border-b border-white/5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-500 to-purple-600 flex items-center justify-center shadow-lg">
                        <i class="fas fa-layer-group text-white text-lg"></i>
                    </div>
                    <span class="ml-3 font-bold text-xl hidden lg:block text-white">Edu<span class="text-brand-500">Pro</span></span>
                </div>

                <nav class="mt-8 px-2 lg:px-4 space-y-2">
                    <a href="dashboard.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 transition-all">
                        <i class="fas fa-home w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Dashboard</span>
                    </a>
                    <a href="users.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 transition-all">
                        <i class="fas fa-users w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Foydalanuvchilar</span>
                    </a>
                    <a href="tests.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 transition-all">
                        <i class="fas fa-flask w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Testlar</span>
                    </a>
                    
                    <div class="pt-2">
                        <a href="blok.php" class="flex items-center gap-4 px-4 py-3 rounded-xl bg-brand-500/10 text-brand-500 border border-brand-500/20 transition-all">
                            <i class="fas fa-layer-group w-5 text-center text-lg"></i>
                            <span class="font-medium hidden lg:block">Blok Test</span>
                            <div class="ml-auto w-1.5 h-1.5 rounded-full bg-brand-500 shadow-[0_0_10px_#6366f1] hidden lg:block"></div>
                        </a>
                        <div class="ml-8 mt-1 space-y-1 hidden lg:block">
                            <a href="blok_fanlar.php" class="flex items-center gap-3 px-4 py-2 rounded-lg bg-white/5 text-white text-sm">
                                <i class="fas fa-book w-4"></i> Fanlar
                            </a>
                            <a href="blok_savollar.php" class="flex items-center gap-3 px-4 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-white/5 text-sm">
                                <i class="fas fa-question-circle w-4"></i> Savollar
                            </a>
                            <a href="blok_natijalar.php" class="flex items-center gap-3 px-4 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-white/5 text-sm">
                                <i class="fas fa-trophy w-4"></i> Natijalar
                            </a>
                        </div>
                    </div>
                    
                    <a href="natijalar.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 transition-all">
                        <i class="fas fa-chart-pie w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Natijalar</span>
                    </a>
                </nav>
            </div>

            <div class="p-4 border-t border-white/5">
                <a href="?action=logout" class="flex items-center justify-center lg:justify-start gap-4 px-4 py-3 rounded-xl text-red-400 hover:bg-red-500/10 transition-all">
                    <i class="fas fa-sign-out-alt w-5 text-center"></i>
                    <span class="font-medium hidden lg:block">Chiqish</span>
                </a>
            </div>
        </aside>

        <!-- MAIN -->
        <div class="flex-1 lg:ml-64 relative">
            <div class="absolute top-[-10%] right-[-5%] w-[500px] h-[500px] bg-brand-500/10 rounded-full blur-[100px] pointer-events-none"></div>

            <!-- HEADER -->
            <header class="h-20 flex items-center justify-between px-8 z-40 sticky top-0">
                <div>
                    <h2 class="text-2xl font-bold text-white">Fanlar Boshqaruvi</h2>
                    <p class="text-sm text-slate-400">Blok test uchun fanlarni boshqaring</p>
                </div>
                <div class="flex items-center gap-4">
                    <a href="blok.php" class="text-slate-400 hover:text-white transition-colors">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div class="w-10 h-10 rounded-full border border-white/20">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($admin_name) ?>&background=6366f1&color=fff" class="w-full h-full rounded-full">
                    </div>
                </div>
            </header>

            <!-- CONTENT -->
            <main class="p-8 overflow-y-auto h-[calc(100vh-80px)]">
                
                <?php if ($message): ?>
                <div class="mb-6 p-4 rounded-xl flex items-center gap-3 <?= $message_type === 'success' ? 'bg-emerald-500/10 border border-emerald-500/20 text-emerald-400' : 'bg-red-500/10 border border-red-500/20 text-red-400' ?>">
                    <i class="fas <?= $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                    <span class="font-medium"><?= $message ?></span>
                </div>
                <?php endif; ?>

                <!-- Stats -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                    <div class="glass-panel p-5 rounded-xl">
                        <p class="text-2xl font-bold text-white"><?= $stats['total'] ?></p>
                        <p class="text-xs text-slate-400">Jami fanlar</p>
                    </div>
                    <div class="glass-panel p-5 rounded-xl">
                        <p class="text-2xl font-bold text-blue-400"><?= $stats['asosiy'] ?></p>
                        <p class="text-xs text-slate-400">Asosiy fanlar</p>
                    </div>
                    <div class="glass-panel p-5 rounded-xl">
                        <p class="text-2xl font-bold text-amber-400"><?= $stats['majburiy'] ?></p>
                        <p class="text-xs text-slate-400">Majburiy fanlar</p>
                    </div>
                    <div class="glass-panel p-5 rounded-xl">
                        <p class="text-2xl font-bold text-emerald-400"><?= $stats['yetarli'] ?></p>
                        <p class="text-xs text-slate-400">Yetarli savolli</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    <!-- Add Form -->
                    <div class="glass-panel rounded-2xl overflow-hidden">
                        <div class="p-5 border-b border-white/5">
                            <h3 class="font-bold text-white flex items-center gap-2">
                                <i class="fas fa-plus text-brand-400"></i>
                                Yangi fan qo'shish
                            </h3>
                        </div>
                        <div class="p-5">
                            <form method="POST" class="space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Fan nomi</label>
                                    <input type="text" name="fan_nomi" class="input-field w-full rounded-xl py-3 px-4 text-sm" placeholder="Masalan: Fizika" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Fan turi</label>
                                    <select name="fan_turi" class="input-field w-full rounded-xl py-3 px-4 text-sm">
                                        <option value="asosiy">Asosiy fan (30 savol)</option>
                                        <option value="majburiy">Majburiy fan (10 savol)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Ball koeffitsienti</label>
                                    <input type="number" name="fan_ball" step="0.1" value="2.1" class="input-field w-full rounded-xl py-3 px-4 text-sm" required>
                                    <p class="text-xs text-slate-500 mt-1">1-fan: 3.1 | 2-fan: 2.1 | Majburiy: 1.1</p>
                                </div>
                                <button type="submit" name="add_fan" class="btn-primary w-full py-3 rounded-xl text-white font-semibold text-sm transition-all">
                                    <i class="fas fa-plus mr-2"></i>Qo'shish
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Fanlar List -->
                    <div class="lg:col-span-2 glass-panel rounded-2xl overflow-hidden">
                        <div class="p-5 border-b border-white/5 flex justify-between items-center">
                            <h3 class="font-bold text-white">Fanlar ro'yxati</h3>
                            <span class="text-xs text-slate-400"><?= count($fanlar) ?> ta</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-white/5">
                                        <th class="text-left p-4 text-xs font-bold text-slate-500 uppercase">#</th>
                                        <th class="text-left p-4 text-xs font-bold text-slate-500 uppercase">Fan nomi</th>
                                        <th class="text-left p-4 text-xs font-bold text-slate-500 uppercase">Turi</th>
                                        <th class="text-left p-4 text-xs font-bold text-slate-500 uppercase">Ball</th>
                                        <th class="text-left p-4 text-xs font-bold text-slate-500 uppercase">Savollar</th>
                                        <th class="text-left p-4 text-xs font-bold text-slate-500 uppercase">Amal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($fanlar as $i => $fan): ?>
                                    <tr class="border-b border-white/5 hover:bg-white/5 transition-colors">
                                        <td class="p-4 text-slate-400"><?= $i + 1 ?></td>
                                        <td class="p-4 font-medium text-white"><?= htmlspecialchars($fan['nomi']) ?></td>
                                        <td class="p-4">
                                            <span class="px-3 py-1 rounded-lg text-xs font-bold <?= $fan['turi'] === 'asosiy' ? 'bg-blue-500/20 text-blue-400' : 'bg-amber-500/20 text-amber-400' ?>">
                                                <?= $fan['turi'] === 'asosiy' ? 'Asosiy' : 'Majburiy' ?>
                                            </span>
                                        </td>
                                        <td class="p-4 text-slate-300"><?= $fan['ball_koeffitsient'] ?></td>
                                        <td class="p-4">
                                            <?php $min = $fan['turi'] === 'asosiy' ? 30 : 10; ?>
                                            <span class="px-2 py-1 rounded-lg text-xs font-bold <?= $fan['savollar_soni'] >= $min ? 'bg-emerald-500/20 text-emerald-400' : 'bg-red-500/20 text-red-400' ?>">
                                                <?= $fan['savollar_soni'] ?>/<?= $min ?>
                                            </span>
                                        </td>
                                        <td class="p-4">
                                            <div class="flex items-center gap-2">
                                                <a href="blok_savollar.php?fan=<?= $fan['id'] ?>" class="w-8 h-8 rounded-lg bg-brand-500/20 text-brand-400 flex items-center justify-center hover:bg-brand-500/30 transition-colors">
                                                    <i class="fas fa-eye text-xs"></i>
                                                </a>
                                                <a href="?delete=<?= $fan['id'] ?>" onclick="return confirm('O\'chirmoqchimisiz?')" class="w-8 h-8 rounded-lg bg-red-500/20 text-red-400 flex items-center justify-center hover:bg-red-500/30 transition-colors">
                                                    <i class="fas fa-trash text-xs"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($fanlar)): ?>
                                    <tr><td colspan="6" class="p-8 text-center text-slate-500">Fanlar topilmadi</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

</body>
</html>