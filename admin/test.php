<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require 'config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

 $test_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($test_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

 $stmt = $pdo->prepare("SELECT * FROM tests WHERE id = ?");
 $stmt->execute([$test_id]);
 $test = $stmt->fetch();
if (!$test) {
    die("Xatolik: Test topilmadi!");
}

// --- Delete Question Logic ---
if (isset($_GET['delete_question'])) {
    $del_id = (int) $_GET['delete_question'];

    if ($del_id > 0) {
        $stmt_img = $pdo->prepare("SELECT image_path FROM questions WHERE id = ? AND test_id = ?");
        $stmt_img->execute([$del_id, $test_id]);
        $img_data = $stmt_img->fetch();

        if ($img_data) {
            if (!empty($img_data['image_path']) && file_exists(__DIR__ . '/' . $img_data['image_path'])) {
                @unlink(__DIR__ . '/' . $img_data['image_path']);
            }
            $pdo->prepare("DELETE FROM questions WHERE id = ?")->execute([$del_id]);
            $_SESSION['success_msg'] = "Savol o'chirildi!";
        }
    }
    header("Location: test.php?id=$test_id");
    exit;
}

// --- Add/Edit Question Logic ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $q_id = !empty($_POST['question_id']) ? (int) $_POST['question_id'] : null;
    if ($q_id === 0) $q_id = null;

    $q_type = $_POST['type'];
    $q_text = trim($_POST['question_text'] ?? '');
    $final_img = $_POST['current_image_path'] ?? null;

    if (isset($_POST['delete_image']) && $_POST['delete_image'] == '1') {
        if ($final_img && file_exists(__DIR__ . '/' . $final_img))
            @unlink(__DIR__ . '/' . $final_img);
        $final_img = null;
    }

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $filename = 'uploads/' . uniqid('q_', true) . '.' . $ext;
        if (!is_dir('uploads'))
            mkdir('uploads', 0777, true);
        if (move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/' . $filename)) {
            if ($final_img && file_exists(__DIR__ . '/' . $final_img))
                @unlink(__DIR__ . '/' . $final_img);
            $final_img = $filename;
        }
    }

    if ($q_type === 'multiple_choice') {
        $opt_a = trim($_POST['option_a']);
        $opt_b = trim($_POST['option_b']);
        $opt_c = trim($_POST['option_c']);
        $opt_d = trim($_POST['option_d']);
        $correct = $_POST['correct_option_select'];
    } else {
        $opt_a = $opt_b = $opt_c = $opt_d = null;
        $correct = trim($_POST['correct_answer_text']);
    }

    try {
        if ($q_id && $q_id > 0) {
            $sql = "UPDATE questions SET 
                    type=?, question_text=?, image_path=?, 
                    option_a=?, option_b=?, option_c=?, option_d=?, 
                    correct_option=?, updated_at=NOW() 
                    WHERE id=? AND test_id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$q_type, $q_text, $final_img, $opt_a, $opt_b, $opt_c, $opt_d, $correct, $q_id, $test_id]);
            $_SESSION['success_msg'] = "Savol yangilandi!";
        } else {
            $sql = "INSERT INTO questions 
                    (test_id, type, question_text, image_path, option_a, option_b, option_c, option_d, correct_option, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$test_id, $q_type, $q_text, $final_img, $opt_a, $opt_b, $opt_c, $opt_d, $correct]);
            $_SESSION['success_msg'] = "Yangi savol qo'shildi!";
        }
    } catch (PDOException $e) {
        die("Baza xatosi: " . $e->getMessage());
    }

    header("Location: test.php?id=$test_id");
    exit;
}

 $all_q = $pdo->prepare("SELECT * FROM questions WHERE test_id = ? ORDER BY id DESC");
 $all_q->execute([$test_id]);
 $questions_list = $all_q->fetchAll();
?>

<!DOCTYPE html>
<html lang="uz" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($test['title']) ?> - Boshqaruv</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        dark: { 900: '#0B0C15', 800: '#151725', 700: '#1F2235' },
                        brand: { 500: '#6366f1', 600: '#4f46e6' }
                    }
                }
            }
        }
    </script>

    <style>
        body { background-color: #0B0C15; color: #e2e8f0; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
        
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

        .glow-box:hover {
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.15);
            border-color: rgba(99, 102, 241, 0.3);
        }

        /* Summernote Dark Mode Overrides */
        .note-editor { background: #151725; color: #e2e8f0; border-color: #334155 !important; border-radius: 0.75rem !important; }
        .note-toolbar { background: #1F2235 !important; border-color: #334155 !important; border-bottom: 1px solid #334155 !important; border-radius: 0.75rem 0.75rem 0 0 !important; }
        .note-editable { background: #0B0C15 !important; color: #e2e8f0 !important; }
        .note-editable:focus { background: #0B0C15 !important; }
        .note-btn { background: transparent !important; border: none !important; color: #94a3b8 !important; }
        .note-btn:hover { background: rgba(255,255,255,0.05) !important; color: #fff !important; }
        .note-placeholder { color: #64748b !important; }
        
        /* Upload Area */
        .upload-area {
            border: 2px dashed #334155;
            background: rgba(15, 23, 42, 0.6);
            transition: all 0.3s;
        }
        .upload-area:hover { border-color: #6366f1; background: rgba(99, 102, 241, 0.05); }
    </style>
</head>

<body class="antialiased overflow-hidden">
    <div class="flex h-screen">
        
        <!-- SIDEBAR -->
        <aside class="w-20 lg:w-64 flex flex-col justify-between glass-sidebar fixed inset-y-0 left-0 z-50 transition-all duration-300">
            <div>
                <div class="h-20 flex items-center justify-center lg:justify-start lg:px-8 border-b border-white/5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-500 to-purple-600 flex items-center justify-center shadow-lg shadow-brand-500/30">
                        <i class="fas fa-layer-group text-white text-lg"></i>
                    </div>
                    <span class="ml-3 font-bold text-xl tracking-wide hidden lg:block text-white">Edu<span class="text-brand-500">Pro</span></span>
                </div>
                <nav class="mt-8 px-2 lg:px-4 space-y-2">
                    <a href="dashboard.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200"><i class="fas fa-home w-5 text-center text-lg"></i><span class="font-medium hidden lg:block">Dashboard</span></a>
                    <a href="users.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200"><i class="fas fa-users w-5 text-center text-lg"></i><span class="font-medium hidden lg:block">Foydalanuvchilar</span></a>
                    <a href="tests.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200"><i class="fas fa-flask w-5 text-center text-lg"></i><span class="font-medium hidden lg:block">Testlar</span></a>
                    <a href="natijalar.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200"><i class="fas fa-chart-pie w-5 text-center text-lg"></i><span class="font-medium hidden lg:block">Natijalar</span></a>
                </nav>
            </div>
            <div class="p-4 border-t border-white/5">
                <a href="?action=logout" class="flex items-center justify-center lg:justify-start gap-4 px-4 py-3 rounded-xl text-red-400 hover:bg-red-500/10 hover:text-red-300 transition-all duration-200 group"><i class="fas fa-sign-out-alt w-5 text-center group-hover:translate-x-1 transition-transform"></i><span class="font-medium hidden lg:block">Chiqish</span></a>
            </div>
        </aside>

        <!-- MAIN CONTENT WRAPPER -->
        <div class="flex-1 lg:ml-64 relative">
            <!-- Ambient Glow -->
            <div class="absolute top-[-10%] right-[-5%] w-[500px] h-[500px] bg-brand-500/10 rounded-full blur-[100px] pointer-events-none"></div>
            
            <!-- HEADER -->
            <header class="h-20 flex items-center justify-between px-8 z-40 sticky top-0 glass-panel border-t-0 border-l-0 border-r-0">
                <div class="flex items-center gap-4">
                    <a href="dashboard.php" class="w-10 h-10 rounded-full bg-white/5 hover:bg-white/10 flex items-center justify-center text-slate-400 hover:text-white transition-colors">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div>
                        <h2 class="text-xl font-bold text-white line-clamp-1" title="<?= htmlspecialchars($test['title']) ?>"><?= htmlspecialchars($test['title']) ?></h2>
                        <p class="text-xs text-slate-400">Savollarni boshqarish</p>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <span class="bg-brand-500/10 text-brand-400 text-xs font-bold px-3 py-1.5 rounded-full border border-brand-500/20">
                        <i class="fas fa-list-ul mr-1"></i> <?= count($questions_list) ?> ta savol
                    </span>
                </div>
            </header>

            <!-- CONTENT SCROLL AREA -->
            <main class="p-8 overflow-y-auto h-[calc(100vh-80px)]">
                
                <?php if (isset($_SESSION['success_msg'])): ?>
                    <div class="mb-6 p-4 rounded-xl flex items-center gap-3 border bg-emerald-500/10 border-emerald-500/20 text-emerald-400 fade-in-up">
                        <i class="fas fa-check-circle text-xl"></i>
                        <span class="font-medium"><?= $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?></span>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    
                    <!-- LEFT: QUESTIONS LIST -->
                    <div class="lg:col-span-8 space-y-4">
                        <?php if (empty($questions_list)): ?>
                            <div class="flex flex-col items-center justify-center py-20 text-center glass-panel rounded-2xl border-2 border-dashed border-white/5">
                                <i class="fas fa-clipboard-list text-6xl text-slate-700 mb-4"></i>
                                <h3 class="text-xl font-bold text-slate-400">Hozircha savollar yo'q</h3>
                                <p class="text-sm text-slate-500 mt-2">O'ng tomondagi formadan yangi savol qo'shing</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($questions_list as $q): ?>
                                <div class="glass-panel rounded-2xl p-0 overflow-hidden hover:border-brand-500/30 transition-all duration-300 border border-white/5 <?= $q['type'] == 'multiple_choice' ? 'border-l-4 border-l-brand-500' : 'border-l-4 border-l-purple-500' ?>">
                                    <!-- Card Header -->
                                    <div class="bg-white/5 px-6 py-3 flex justify-between items-center border-b border-white/5">
                                        <div class="flex items-center gap-3">
                                            <span class="px-3 py-1 rounded-lg text-xs font-bold uppercase tracking-wider <?= $q['type'] == 'multiple_choice' ? 'bg-brand-500/20 text-brand-400' : 'bg-purple-500/20 text-purple-400' ?>">
                                                <?= $q['type'] == 'multiple_choice' ? 'Variantli' : 'Yozma' ?>
                                            </span>
                                            <span class="text-xs text-slate-500 font-mono">ID: #<?= $q['id'] ?></span>
                                        </div>
                                        <div class="flex gap-2">
                                            <?php if ($q['id'] > 0): ?>
                                                <button onclick='editQuestion(<?= json_encode($q, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-500 hover:bg-amber-500 hover:text-white transition-colors flex items-center justify-center" title="Tahrirlash">
                                                    <i class="fas fa-pen text-xs"></i>
                                                </button>
                                                <a href="?id=<?= $test_id ?>&delete_question=<?= $q['id'] ?>" onclick="return confirm('Rostdan ham o\'chirmoqchimisiz?');" class="w-8 h-8 rounded-lg bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white transition-colors flex items-center justify-center" title="O'chirish">
                                                    <i class="fas fa-trash text-xs"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Card Body -->
                                    <div class="p-6">
                                        <h5 class="text-lg font-medium text-white mb-4 leading-relaxed"><?= $q['question_text'] ?></h5>
                                        
                                        <?php if ($q['image_path']): ?>
                                            <div class="mb-4 rounded-xl overflow-hidden border border-white/10">
                                                <img src="<?= $q['image_path'] ?>" class="w-full h-48 object-cover" alt="Rasm">
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($q['type'] == 'multiple_choice'): ?>
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                <?php foreach (['a', 'b', 'c', 'd'] as $lt):
                                                    if (empty($q['option_' . $lt])) continue;
                                                    $cor = (strtolower(trim($q['correct_option'])) == $lt);
                                                ?>
                                                    <div class="flex items-center gap-3 p-3 rounded-lg bg-white/5 border border-white/5 <?= $cor ? 'border-emerald-500/50 bg-emerald-500/10' : '' ?>">
                                                        <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold bg-slate-700 text-slate-300"><?= strtoupper($lt) ?></div>
                                                        <span class="text-sm text-slate-300"><?= htmlspecialchars($q['option_' . $lt]) ?></span>
                                                        <?php if ($cor): ?><i class="fas fa-check text-emerald-400 ml-auto"></i><?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="bg-amber-500/10 border border-amber-500/20 rounded-xl p-4 flex items-start gap-3">
                                                <i class="fas fa-lightbulb text-amber-500 mt-1"></i>
                                                <div>
                                                    <span class="text-xs font-bold text-amber-500 uppercase block mb-1">To'g'ri javob:</span>
                                                    <span class="text-white font-medium"><?= htmlspecialchars($q['correct_option']) ?></span>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- RIGHT: ADD/EDIT FORM (Sticky) -->
                    <div class="lg:col-span-4">
                        <div class="sticky top-4 glass-panel rounded-2xl overflow-hidden shadow-2xl">
                            <div class="bg-gradient-to-r from-brand-600 to-brand-500 p-5">
                                <h3 class="font-bold text-white flex items-center gap-2" id="formTitle">
                                    <i class="fas fa-plus-circle"></i> Yangi savol
                                </h3>
                            </div>
                            <div class="p-6">
                                <form method="POST" enctype="multipart/form-data" id="mainForm">
                                    <input type="hidden" name="question_id" id="question_id" value="">
                                    <input type="hidden" name="current_image_path" id="current_image_path" value="">

                                    <!-- Type Toggle -->
                                    <div class="grid grid-cols-2 gap-2 p-1 bg-dark-900 rounded-xl mb-6 border border-white/10">
                                        <input type="radio" name="type" id="t_multiple" value="multiple_choice" checked onchange="toggleType()" class="hidden peer/t_multi">
                                        <label for="t_multiple" class="cursor-pointer text-center py-2 rounded-lg text-sm font-medium text-slate-400 peer-checked/t_multi:bg-white/10 peer-checked/t_multi:text-brand-400 peer-checked/t_multi:font-bold transition-all">
                                            <i class="fas fa-th-large mr-1"></i> Variantli
                                        </label>
                                        
                                        <input type="radio" name="type" id="t_input" value="text_input" onchange="toggleType()" class="hidden peer/t_input">
                                        <label for="t_input" class="cursor-pointer text-center py-2 rounded-lg text-sm font-medium text-slate-400 peer-checked/t_input:bg-white/10 peer-checked/t_input:text-purple-400 peer-checked/t_input:font-bold transition-all">
                                            <i class="fas fa-keyboard mr-1"></i> Yozma
                                        </label>
                                    </div>

                                    <!-- Question Text -->
                                    <div class="mb-4">
                                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Savol matni</label>
                                        <textarea name="question_text" id="summernote" class="form-control" rows="4"></textarea>
                                    </div>

                                    <!-- Image Upload -->
                                    <div class="mb-6">
                                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Rasm (ixtiyoriy)</label>
                                        <input type="file" name="image" id="imageInput" class="d-none" accept="image/*" onchange="previewFile()">
                                        <div class="upload-area rounded-xl p-4 text-center cursor-pointer relative" onclick="document.getElementById('imageInput').click()">
                                            <div id="txtUp">
                                                <i class="fas fa-cloud-upload-alt text-3xl text-slate-500 mb-2"></i>
                                                <p class="mb-0 text-sm text-slate-400">Rasmni yuklash uchun bosing</p>
                                            </div>
                                            <img id="imgUp" class="w-full h-32 object-cover rounded-lg hidden border border-white/10">
                                        </div>
                                        <div id="delBox" class="mt-2 text-right hidden">
                                            <button type="button" class="text-xs text-red-400 hover:text-red-300 font-medium" onclick="deleteImage()">
                                                <i class="fas fa-trash mr-1"></i> Rasmni o'chirish
                                            </button>
                                            <input type="checkbox" name="delete_image" value="1" id="delCheck" class="d-none">
                                        </div>
                                    </div>

                                    <!-- Multiple Choice Options -->
                                    <div id="blockMultiple">
                                        <label class="block text-xs font-bold text-slate-400 uppercase mb-3">Variantlar</label>
                                        <?php foreach (['a', 'b', 'c', 'd'] as $k): ?>
                                            <div class="flex items-center gap-3 mb-2">
                                                <div class="w-6 h-6 rounded bg-slate-700 text-slate-300 flex items-center justify-center text-xs font-bold"><?= strtoupper($k) ?></div>
                                                <input type="text" name="option_<?= $k ?>" id="opt_<?= $k ?>" class="flex-1 bg-dark-900 border border-white/10 text-white rounded-lg px-3 py-2 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none" placeholder="Variantni kiriting...">
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="mt-2">
                                            <label class="small text-slate-400 font-bold text-xs">To'g'ri javob:</label>
                                            <select name="correct_option_select" id="selCorrect" class="w-full mt-1 bg-dark-900 border border-white/10 text-white rounded-lg px-3 py-2 text-sm focus:border-brand-500 outline-none">
                                                <option value="">Tanlang...</option>
                                                <option value="a">A variant</option>
                                                <option value="b">B variant</option>
                                                <option value="c">C variant</option>
                                                <option value="d">D variant</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Text Input Answer -->
                                    <div id="blockInput" class="hidden">
                                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2">To'g'ri javob (matn)</label>
                                        <input type="text" name="correct_answer_text" id="textCorrect" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-3 py-2 text-sm focus:border-purple-500 outline-none placeholder-slate-600" placeholder="To'liq javobni yozing...">
                                    </div>

                                    <!-- Actions -->
                                    <div class="mt-8 space-y-3">
                                        <button type="submit" class="w-full py-3 rounded-xl bg-brand-600 hover:bg-brand-500 text-white font-bold shadow-lg shadow-brand-500/25 transition-all flex justify-center items-center gap-2" id="btnSave">
                                            <i class="fas fa-save"></i> SAQLASH
                                        </button>
                                        <button type="button" class="w-full py-2 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 font-medium transition-all text-sm" onclick="resetForm()">
                                            Bekor qilish
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <script>
        $(document).ready(function () {
            // Init Summernote
            $('#summernote').summernote({
                placeholder: 'Savolni bu yerga yozing...',
                height: 150,
                toolbar: [
                    ['style', ['bold', 'italic', 'underline']],
                    ['para', ['ul', 'ol']],
                    ['view', ['fullscreen', 'codeview']]
                ]
            });

            $('#blockMultiple').show();
            $('#blockInput').hide();

            $('#mainForm').on('submit', function () {
                var btn = $('#btnSave');
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> Saqlanmoqda...');
            });
        });

        function toggleType() {
            let t = $('input[name="type"]:checked').val();
            if (t === 'multiple_choice') {
                $('#blockMultiple').slideDown(300);
                $('#blockInput').slideUp(300);
            } else {
                $('#blockInput').slideDown(300);
                $('#blockMultiple').slideUp(300);
            }
        }

        function previewFile() {
            const file = document.getElementById('imageInput').files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = e => {
                    $('#imgUp').attr('src', e.target.result).removeClass('hidden');
                    $('#txtUp').addClass('hidden');
                    $('#delBox').removeClass('hidden');
                };
                reader.readAsDataURL(file);
            }
        }

        function deleteImage() {
            $('#imgUp').addClass('hidden').attr('src', '');
            $('#txtUp').removeClass('hidden');
            $('#delBox').addClass('hidden');
            $('#delCheck').prop('checked', true);
            $('#imageInput').val('');
        }

        function editQuestion(q) {
            window.scrollTo({ top: 0, behavior: 'smooth' });

            if (!q || q.id === undefined || q.id == 0) {
                alert("Bu savolni tahrirlash mumkin emas.");
                return;
            }

            resetForm();

            $('#question_id').val(q.id);
            $('#formTitle').html('<i class="fas fa-edit text-amber-400"></i> Tahrirlash #' + q.id);
            $('#btnSave').removeClass('bg-brand-600 hover:bg-brand-500').addClass('bg-amber-600 hover:bg-amber-500').html('<i class="fas fa-sync-alt mr-2"></i> YANGILASH');

            $('#summernote').summernote('code', q.question_text);
            $('#current_image_path').val(q.image_path);

            if (q.image_path) {
                $('#imgUp').attr('src', q.image_path).removeClass('hidden');
                $('#txtUp').addClass('hidden');
                $('#delBox').removeClass('hidden');
                $('#delCheck').prop('checked', false);
            }

            if (q.type === 'multiple_choice') {
                $('#t_multiple').prop('checked', true);
                $('#opt_a').val(q.option_a); $('#opt_b').val(q.option_b);
                $('#opt_c').val(q.option_c); $('#opt_d').val(q.option_d);
                $('#selCorrect').val(q.correct_option ? q.correct_option.toLowerCase() : '');
            } else {
                $('#t_input').prop('checked', true);
                $('#textCorrect').val(q.correct_option);
            }
            toggleType();
        }

        function resetForm() {
            $('#question_id').val('');
            $('#mainForm')[0].reset();
            $('#summernote').summernote('code', '');
            $('#imgUp').addClass('hidden').attr('src', '');
            $('#txtUp').removeClass('hidden');
            $('#delBox').addClass('hidden');
            $('#delCheck').prop('checked', false);

            $('#formTitle').html('<i class="fas fa-plus-circle"></i> Yangi savol');
            $('#btnSave').removeClass('bg-amber-600 hover:bg-amber-500').addClass('bg-brand-600 hover:bg-brand-500').html('<i class="fas fa-save mr-2"></i> SAQLASH');

            $('#t_multiple').prop('checked', true);
            $('#blockMultiple').show();
            $('#blockInput').hide();
        }

        // Paste image support
        document.addEventListener('paste', e => {
            const items = (e.clipboardData || e.originalEvent.clipboardData).items;
            for (const item of items) {
                if (item.type.indexOf("image") === 0) {
                    const blob = item.getAsFile();
                    const container = new DataTransfer();
                    container.items.add(blob);
                    document.getElementById('imageInput').files = container.files;
                    previewFile();
                }
            }
        });
    </script>
</body>
</html>