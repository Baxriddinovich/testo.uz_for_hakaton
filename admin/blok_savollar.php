<?php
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_savol'])) {
    $fan_id = intval($_POST['savol_fan'] ?? 0);
    $savol_matni = trim($_POST['savol_matni'] ?? '');
    $qiyinlik = $_POST['savol_qiyinlik'] ?? 'orta';
    
    $variant_a = trim($_POST['variant_a'] ?? '');
    $variant_b = trim($_POST['variant_b'] ?? '');
    $variant_c = trim($_POST['variant_c'] ?? '');
    $variant_d = trim($_POST['variant_d'] ?? '');
    $togri_javob = $_POST['togri_javob'] ?? 'A';
    
    if ($fan_id > 0 && !empty($savol_matni) && !empty($variant_a) && !empty($variant_b) && !empty($variant_c) && !empty($variant_d)) {
        try {
            $pdo->beginTransaction();
            
            $insert_savol = $pdo->prepare("INSERT INTO savollar (fan_id, savol_matni, qiyinlik) VALUES (?, ?, ?)");
            $insert_savol->execute([$fan_id, $savol_matni, $qiyinlik]);
            $savol_id = $pdo->lastInsertId();
            
            $insert_variant = $pdo->prepare("INSERT INTO variantlar (savol_id, variant_harf, variant_matni, togrimi) VALUES (?, ?, ?, ?)");
            
            foreach ([['A', $variant_a], ['B', $variant_b], ['C', $variant_c], ['D', $variant_d]] as $v) {
                $insert_variant->execute([$savol_id, $v[0], $v[1], $togri_javob === $v[0] ? 1 : 0]);
            }
            
            $pdo->commit();
            $message = 'Savol muvaffaqiyatli qo\'shildi!';
            $message_type = 'success';
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = 'Xatolik yuz berdi!';
            $message_type = 'error';
        }
    } else {
        $message = 'Barcha maydonlarni to\'ldiring!';
        $message_type = 'error';
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("UPDATE savollar SET status = 0 WHERE id = ?")->execute([$id]);
    $message = 'Savol o\'chirildi!';
    $message_type = 'success';
}

$fanlar = $pdo->query("SELECT id, nomi, turi FROM fanlar WHERE status = 1 ORDER BY turi DESC, nomi")->fetchAll(PDO::FETCH_ASSOC);

$filter_fan = intval($_GET['fan'] ?? 0);
$where = "WHERE s.status = 1";
$params = [];
if ($filter_fan > 0) {
    $where .= " AND s.fan_id = ?";
    $params[] = $filter_fan;
}

$savollar_query = $pdo->prepare("
    SELECT s.*, f.nomi as fan_nomi, f.turi as fan_turi 
    FROM savollar s 
    JOIN fanlar f ON s.fan_id = f.id 
    $where 
    ORDER BY s.id DESC 
    LIMIT 30
");
$savollar_query->execute($params);
$savollar = $savollar_query->fetchAll(PDO::FETCH_ASSOC);

$savol_ids = array_column($savollar, 'id');
$variantlar = [];
if (!empty($savol_ids)) {
    $in = implode(',', array_fill(0, count($savol_ids), '?'));
    $vq = $pdo->prepare("SELECT * FROM variantlar WHERE savol_id IN ($in)");
    $vq->execute($savol_ids);
    foreach ($vq->fetchAll(PDO::FETCH_ASSOC) as $v) {
        $variantlar[$v['savol_id']][] = $v;
    }
}

$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM savollar WHERE status = 1")->fetchColumn() ?: 0,
    'oson' => $pdo->query("SELECT COUNT(*) FROM savollar WHERE status = 1 AND qiyinlik = 'oson'")->fetchColumn() ?: 0,
    'orta' => $pdo->query("SELECT COUNT(*) FROM savollar WHERE status = 1 AND qiyinlik = 'orta'")->fetchColumn() ?: 0,
    'qiyin' => $pdo->query("SELECT COUNT(*) FROM savollar WHERE status = 1 AND qiyinlik = 'qiyin'")->fetchColumn() ?: 0,
];
?>

<!DOCTYPE html>
<html lang="uz" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Savollar | Blok Test</title>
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
        .variant-box {
            background: rgba(11, 12, 21, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .variant-box.togri {
            background: rgba(16, 185, 129, 0.1);
            border-color: rgba(16, 185, 129, 0.3);
        }
        .savol-card {
            background: rgba(21, 23, 37, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .savol-card:hover {
            border-color: rgba(99, 102, 241, 0.2);
        }
    </style>
</head>

<body class="antialiased">

    <div class="flex h-screen">
        
        <!-- SIDEBAR -->
        <aside class="w-20 lg:w-64 flex flex-col justify-between glass-sidebar fixed inset-y-0 left-0 z-50">
            <div>
                <div class="h-20 flex items-center justify-center lg:justify-start lg:px-8 border-b border-white/5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-500 to-purple-600 flex items-center justify-center shadow-lg shadow-brand-500/30">
                        <i class="fas fa-layer-group text-white text-lg"></i>
                    </div>
                    <span class="ml-3 font-bold text-xl hidden lg:block text-white">Edu<span class="text-brand-500">Pro</span></span>
                </div>

                <nav class="mt-8 px-2 lg:px-4 space-y-2">
                    <a href="dashboard.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent transition-all">
                        <i class="fas fa-home w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Dashboard</span>
                    </a>
                    <a href="users.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent transition-all">
                        <i class="fas fa-users w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Foydalanuvchilar</span>
                    </a>
                    <a href="tests.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent transition-all">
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
                            <a href="blok_fanlar.php" class="flex items-center gap-3 px-4 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-white/5 text-sm">
                                <i class="fas fa-book w-4"></i> Fanlar
                            </a>
                            <a href="blok_savollar.php" class="flex items-center gap-3 px-4 py-2 rounded-lg bg-white/5 text-white text-sm">
                                <i class="fas fa-question-circle w-4"></i> Savollar
                            </a>
                            <a href="blok_natijalar.php" class="flex items-center gap-3 px-4 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-white/5 text-sm">
                                <i class="fas fa-trophy w-4"></i> Natijalar
                            </a>
                        </div>
                    </div>
                    
                    <a href="natijalar.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent transition-all">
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
                    <h2 class="text-2xl font-bold text-white">Savollar Boshqaruvi</h2>
                    <p class="text-sm text-slate-400">Test savollarini qo'shing va boshqaring</p>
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
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div class="glass-panel p-4 rounded-xl">
                        <p class="text-2xl font-bold text-white"><?= $stats['total'] ?></p>
                        <p class="text-xs text-slate-400">Jami savollar</p>
                    </div>
                    <div class="glass-panel p-4 rounded-xl">
                        <p class="text-2xl font-bold text-emerald-400"><?= $stats['oson'] ?></p>
                        <p class="text-xs text-slate-400">Oson</p>
                    </div>
                    <div class="glass-panel p-4 rounded-xl">
                        <p class="text-2xl font-bold text-amber-400"><?= $stats['orta'] ?></p>
                        <p class="text-xs text-slate-400">O'rta</p>
                    </div>
                    <div class="glass-panel p-4 rounded-xl">
                        <p class="text-2xl font-bold text-red-400"><?= $stats['qiyin'] ?></p>
                        <p class="text-xs text-slate-400">Qiyin</p>
                    </div>
                </div>

                <!-- Filter -->
                <div class="glass-panel rounded-xl p-4 mb-6 flex flex-wrap items-center gap-4">
                    <label class="text-sm text-slate-400">Filtr:</label>
                    <select class="input-field rounded-lg py-2 px-3 text-sm" onchange="location.href='?fan='+this.value">
                        <option value="">Barcha fanlar</option>
                        <?php foreach ($fanlar as $fan): ?>
                        <option value="<?= $fan['id'] ?>" <?= $filter_fan === $fan['id'] ? 'selected' : '' ?>><?= htmlspecialchars($fan['nomi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="text-sm text-slate-400 ml-auto"><?= count($savollar) ?> ta ko'rsatilmoqda</span>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-5 gap-6">
                    
                    <!-- Add Form -->
                    <div class="xl:col-span-2 glass-panel rounded-2xl overflow-hidden">
                        <div class="p-5 border-b border-white/5">
                            <h3 class="font-bold text-white flex items-center gap-2">
                                <i class="fas fa-plus text-brand-400"></i>
                                Yangi savol qo'shish
                            </h3>
                        </div>
                        <div class="p-5">
                            <form method="POST" id="savolForm" class="space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Fan</label>
                                    <select name="savol_fan" class="input-field w-full rounded-xl py-3 px-4 text-sm" required>
                                        <option value="">Fanni tanlang</option>
                                        <?php foreach ($fanlar as $fan): ?>
                                        <option value="<?= $fan['id'] ?>"><?= htmlspecialchars($fan['nomi']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Savol matni</label>
                                    <textarea name="savol_matni" class="input-field w-full rounded-xl py-3 px-4 text-sm" rows="3" placeholder="Savolni kiriting..." required></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Qiyinlik</label>
                                    <select name="savol_qiyinlik" class="input-field w-full rounded-xl py-3 px-4 text-sm">
                                        <option value="oson">Oson</option>
                                        <option value="orta" selected>O'rta</option>
                                        <option value="qiyin">Qiyin</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Variantlar <span class="text-slate-500 text-xs">(to'g'ri javobni belgilang)</span></label>
                                    <?php foreach (['A', 'B', 'C', 'D'] as $harf): ?>
                                    <div class="variant-box rounded-xl p-3 mb-2" id="v-<?= $harf ?>">
                                        <div class="flex items-center gap-3 mb-2">
                                            <input type="radio" name="togri_javob" value="<?= $harf ?>" <?= $harf === 'A' ? 'checked' : '' ?> onchange="updateVariants()" class="accent-brand-500">
                                            <span class="text-sm font-bold text-white"><?= $harf ?> variant</span>
                                        </div>
                                        <input type="text" name="variant_<?= strtolower($harf) ?>" class="input-field w-full rounded-lg py-2 px-3 text-sm" placeholder="<?= $harf ?> variant" required>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="submit" name="add_savol" class="btn-primary w-full py-3 rounded-xl text-white font-semibold text-sm transition-all">
                                    <i class="fas fa-plus mr-2"></i>Savol qo'shish
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Savollar List -->
                    <div class="xl:col-span-3 space-y-4 max-h-[700px] overflow-y-auto pr-2">
                        <?php foreach ($savollar as $savol): 
                            $vs = $variantlar[$savol['id']] ?? [];
                        ?>
                        <div class="savol-card rounded-2xl overflow-hidden">
                            <div class="p-4 border-b border-white/5 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-brand-500/20 flex items-center justify-center text-brand-400 font-bold text-sm"><?= $savol['id'] ?></div>
                                    <span class="text-sm font-medium px-3 py-1 rounded-lg <?= $savol['fan_turi'] === 'asosiy' ? 'bg-blue-500/20 text-blue-400' : 'bg-amber-500/20 text-amber-400' ?>">
                                        <?= htmlspecialchars($savol['fan_nomi']) ?>
                                    </span>
                                    <span class="text-xs px-2 py-1 rounded-lg <?= $savol['qiyinlik'] === 'oson' ? 'bg-emerald-500/20 text-emerald-400' : ($savol['qiyinlik'] === 'qiyin' ? 'bg-red-500/20 text-red-400' : 'bg-amber-500/20 text-amber-400') ?>">
                                        <?= ucfirst($savol['qiyinlik']) ?>
                                    </span>
                                </div>
                                <a href="?delete=<?= $savol['id'] ?><?= $filter_fan ? '&fan='.$filter_fan : '' ?>" onclick="return confirm('O\'chirmoqchimisiz?')" class="w-8 h-8 rounded-lg bg-red-500/20 text-red-400 flex items-center justify-center hover:bg-red-500/30 transition-colors">
                                    <i class="fas fa-trash text-xs"></i>
                                </a>
                            </div>
                            <div class="p-4">
                                <p class="text-sm text-white mb-3"><?= nl2br(htmlspecialchars($savol['savol_matni'])) ?></p>
                                <div class="grid grid-cols-2 gap-2">
                                    <?php foreach ($vs as $v): ?>
                                    <div class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $v['togrimi'] ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-dark-700/50 text-slate-400' ?>">
                                        <span class="w-5 h-5 rounded text-xs flex items-center justify-center <?= $v['togrimi'] ? 'bg-emerald-500 text-white' : 'bg-dark-600' ?>"><?= $v['variant_harf'] ?></span>
                                        <span class="flex-1 truncate"><?= htmlspecialchars($v['variant_matni']) ?></span>
                                        <?php if ($v['togrimi']): ?><i class="fas fa-check text-emerald-400"></i><?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($savollar)): ?>
                        <div class="glass-panel rounded-2xl p-8 text-center text-slate-500">
                            <i class="fas fa-inbox text-4xl mb-3"></i>
                            <p>Savollar topilmadi</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script>
        function updateVariants() {
            const radios = document.querySelectorAll('input[name="togri_javob"]');
            radios.forEach(radio => {
                const box = document.getElementById('v-' + radio.value);
                if (radio.checked) {
                    box.classList.add('togri');
                } else {
                    box.classList.remove('togri');
                }
            });
        }
        updateVariants();
    </script>
</body>
</html>
