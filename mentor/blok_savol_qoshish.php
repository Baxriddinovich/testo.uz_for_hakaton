<?php
/**
 * Savol Qo'shish - To'liq va barqaror versiya
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../admin/config.php';

if (!isset($_SESSION['admin_logged_in']) || ($_SESSION['user_login'] ?? '') !== 'Rayow_40770') {
    header("Location: index.php");
    exit;
}

$msg = "";
$msg_type = "";

/**
 * Papka mavjudligini tekshirish
 */
function ensureUploadDir(string $relativeDir): bool
{
    $fullPath = __DIR__ . '/../uploads/' . $relativeDir;
    if (!is_dir($fullPath)) {
        return @mkdir($fullPath, 0775, true);
    }
    return true;
}

/**
 * Rasm yuklash
 */
function uploadImage(array $file, string $folder): ?string
{
    if (
        !isset($file['error'], $file['tmp_name'], $file['name']) ||
        $file['error'] !== UPLOAD_ERR_OK ||
        !is_uploaded_file($file['tmp_name'])
    ) {
        return null;
    }

    if (!ensureUploadDir($folder)) {
        throw new RuntimeException("Yuklash papkasini yaratib bo'lmadi: " . $folder);
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMime[$mime])) {
        throw new RuntimeException("Faqat JPG, PNG, WEBP, GIF rasm yuklash mumkin.");
    }

    $ext = $allowedMime[$mime];
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = __DIR__ . '/../uploads/' . $folder . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException("Rasmni saqlab bo'lmadi.");
    }

    return $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    try {
        $fan_id = (int)($_POST['fan_id'] ?? 0);
        $savol_matni = trim($_POST['savol_matni'] ?? '');
        $qiyinlik = trim($_POST['qiyinlik'] ?? '');
        $togri_javob = trim($_POST['togri_javob'] ?? 'A');

        $allowedQiyinlik = ['oson', 'orta', 'qiyin'];
        $allowedVariants = ['A', 'B', 'C', 'D'];

        if ($fan_id <= 0) {
            throw new RuntimeException("Fan tanlanmagan.");
        }

        if ($savol_matni === '') {
            throw new RuntimeException("Savol matni bo'sh bo'lmasligi kerak.");
        }

        if (!in_array($qiyinlik, $allowedQiyinlik, true)) {
            throw new RuntimeException("Qiyinlik darajasi noto'g'ri.");
        }

        if (!in_array($togri_javob, $allowedVariants, true)) {
            throw new RuntimeException("To'g'ri javob noto'g'ri tanlangan.");
        }

        foreach ($allowedVariants as $harf) {
            $variantText = trim($_POST['v_text_' . $harf] ?? '');
            $variantHasImage = isset($_FILES['v_rasm_' . $harf]) && ($_FILES['v_rasm_' . $harf]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;

            if ($variantText === '' && !$variantHasImage) {
                throw new RuntimeException("Har bir variantda kamida matn yoki rasm bo'lishi kerak. Variant: {$harf}");
            }
        }

        $pdo->beginTransaction();

        $savolRasm = null;
        if (isset($_FILES['savol_rasm']) && ($_FILES['savol_rasm']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $savolRasm = uploadImage($_FILES['savol_rasm'], 'savollar');
        }

        $stmt = $pdo->prepare("
            INSERT INTO savollar (fan_id, savol_matni, rasm, qiyinlik, status)
            VALUES (?, ?, ?, ?, 1)
        ");
        $stmt->execute([$fan_id, $savol_matni, $savolRasm, $qiyinlik]);

        $savol_id = $pdo->lastInsertId();

        $stmtVariant = $pdo->prepare("
            INSERT INTO variantlar (savol_id, variant_harf, variant_matni, rasm, togrimi)
            VALUES (?, ?, ?, ?, ?)
        ");

        foreach ($allowedVariants as $harf) {
            $variantText = trim($_POST['v_text_' . $harf] ?? '');
            $variantRasm = null;

            if (isset($_FILES['v_rasm_' . $harf]) && ($_FILES['v_rasm_' . $harf]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $variantRasm = uploadImage($_FILES['v_rasm_' . $harf], 'variantlar');
            }

            $isCorrect = ($togri_javob === $harf) ? 1 : 0;
            $stmtVariant->execute([$savol_id, $harf, $variantText, $variantRasm, $isCorrect]);
        }

        $pdo->commit();
        header("Location: blok_savollar.php?msg=success");
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $msg = "Xatolik: " . $e->getMessage();
        $msg_type = "error";
    }
}

$fanlar = $pdo->query("SELECT id, nomi FROM fanlar WHERE status = 1 ORDER BY nomi")->fetchAll(PDO::FETCH_ASSOC);

function old($key, $default = '')
{
    return htmlspecialchars($_POST[$key] ?? $default, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yangi Savol Qo'shish | Pro</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

    <script>
        window.MathJax = {
            tex: {
                inlineMath: [['$', '$'], ['\\(', '\\)']],
                displayMath: [['$$', '$$'], ['\\[', '\\]']]
            },
            svg: { fontCache: 'global' },
            startup: {
                ready: () => {
                    MathJax.startup.defaultReady();
                    window.mathJaxReady = true;
                }
            }
        };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-svg.js"></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
        .input-focus:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.10);
            outline: none;
        }
        .upload-zone.active {
            border-color: #4f46e5 !important;
            background: #eef2ff !important;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.10);
        }
        .upload-zone.dragging {
            border-color: #4f46e5 !important;
            background: #eef2ff !important;
        }
        .math-preview svg {
            max-width: 100%;
            height: auto !important;
        }
    </style>
</head>
<body class="p-6 md:p-12">

    <div class="max-w-5xl mx-auto">

        <div class="flex items-center justify-between mb-10">
            <div>
                <a href="blok_savollar.php" class="text-indigo-600 font-bold hover:underline mb-2 block">
                    <i class="fas fa-arrow-left mr-2"></i> Ortga qaytish
                </a>
                <h1 class="text-4xl font-black text-slate-900 tracking-tight">
                    Yangi Savol <span class="text-indigo-600">Qo'shish</span>
                </h1>
            </div>
            <i class="fas fa-edit text-slate-200 text-5xl"></i>
        </div>

        <?php if ($msg): ?>
            <div class="mb-6 p-4 rounded-2xl border <?= $msg_type === 'error' ? 'bg-rose-50 text-rose-700 border-rose-100' : 'bg-emerald-50 text-emerald-700 border-emerald-100' ?>">
                <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-8" id="savolForm">

            <!-- ASOSIY QISM -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white p-8 rounded-3xl shadow-xl shadow-slate-200/50 border border-slate-100">

                    <div class="mb-8">
                        <label class="block text-sm font-black text-slate-400 uppercase tracking-widest mb-3">
                            Savol matni (LaTeX: $ formula $ yoki $$ formula $$)
                        </label>

                        <textarea
                            name="savol_matni"
                            id="s_textarea"
                            class="w-full border-2 border-slate-100 rounded-2xl p-5 h-48 input-focus text-lg font-medium"
                            placeholder="Masalan: $\frac{a}{b}$ ni hisoblang..."
                            required
                        ><?= old('savol_matni') ?></textarea>

                        <div class="mt-4 p-5 bg-indigo-50 rounded-2xl border border-indigo-100">
                            <span class="text-[10px] font-black text-indigo-400 uppercase block mb-2">
                                Jonli ko'rinish (Preview)
                            </span>
                            <div id="math_preview" class="math-preview text-indigo-900 text-lg min-h-[30px] break-words">
                                Matn kiriting...
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="block text-sm font-black text-slate-400 uppercase tracking-widest mb-3">
                            Savol uchun rasm (ixtiyoriy)
                        </label>

                        <label
                            for="savol_rasm"
                            class="upload-zone flex flex-col items-center justify-center w-full h-36 border-2 border-slate-200 border-dashed rounded-2xl cursor-pointer bg-slate-50 hover:bg-slate-100 transition text-center p-4"
                            data-input-id="savol_rasm"
                            tabindex="0"
                        >
                            <div class="flex flex-col items-center justify-center pt-2 pb-2">
                                <i class="fas fa-cloud-upload-alt text-slate-400 text-2xl mb-2"></i>
                                <p class="text-xs text-slate-500 font-bold">
                                    Rasm yuklash uchun bosing, tortib keling yoki shu blok tanlangan paytda Ctrl+V qiling
                                </p>
                            </div>
                            <input type="file" name="savol_rasm" id="savol_rasm" accept="image/*" class="hidden">
                        </label>

                        <div id="preview_savol_rasm" class="mt-3 hidden">
                            <div class="relative inline-block">
                                <img src="" alt="Savol rasmi" class="max-h-44 rounded-2xl border border-slate-200 shadow-sm">
                                <button type="button" class="remove-image absolute -top-2 -right-2 bg-rose-500 text-white w-8 h-8 rounded-full shadow" data-input-id="savol_rasm">
                                    <i class="fas fa-times text-xs"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VARIANTLAR -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php foreach (['A', 'B', 'C', 'D'] as $h): ?>
                        <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-lg shadow-slate-200/50 relative">
                            <div class="flex items-center gap-3 mb-4">
                                <input
                                    type="radio"
                                    name="togri_javob"
                                    value="<?= $h ?>"
                                    <?= (($_POST['togri_javob'] ?? 'A') === $h) ? 'checked' : '' ?>
                                    class="w-5 h-5 accent-indigo-600"
                                >
                                <span class="font-black text-indigo-600">VARIANT <?= $h ?></span>
                            </div>

                            <input
                                type="text"
                                name="v_text_<?= $h ?>"
                                value="<?= old('v_text_' . $h) ?>"
                                class="w-full border-2 border-slate-50 rounded-xl p-3 mb-3 input-focus font-medium"
                                placeholder="Javob matni..."
                            >

                            <label
                                for="v_rasm_<?= $h ?>"
                                class="upload-zone flex items-center justify-center w-full min-h-[72px] border-2 border-slate-200 border-dashed rounded-2xl cursor-pointer bg-slate-50 hover:bg-slate-100 transition text-center p-3"
                                data-input-id="v_rasm_<?= $h ?>"
                                tabindex="0"
                            >
                                <div>
                                    <div class="text-xs font-bold text-slate-500">Variant rasmi</div>
                                    <div class="text-[11px] text-slate-400 mt-1">Bosing, tortib keling yoki Ctrl+V</div>
                                </div>
                                <input type="file" name="v_rasm_<?= $h ?>" id="v_rasm_<?= $h ?>" accept="image/*" class="hidden">
                            </label>

                            <div id="preview_v_rasm_<?= $h ?>" class="mt-3 hidden">
                                <div class="relative inline-block">
                                    <img src="" alt="Variant <?= $h ?> rasmi" class="max-h-36 rounded-2xl border border-slate-200 shadow-sm">
                                    <button type="button" class="remove-image absolute -top-2 -right-2 bg-rose-500 text-white w-8 h-8 rounded-full shadow" data-input-id="v_rasm_<?= $h ?>">
                                        <i class="fas fa-times text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- O'NG TOMON -->
            <div class="space-y-6">
                <div class="bg-white p-8 rounded-3xl shadow-xl shadow-slate-200/50 border border-slate-100 sticky top-12">
                    <div class="mb-6">
                        <label class="block text-sm font-black text-slate-400 uppercase mb-3">Fanni tanlang</label>
                        <select
                            name="fan_id"
                            class="w-full border-2 border-slate-100 rounded-xl p-4 font-bold text-slate-700 outline-none focus:border-indigo-500"
                            required
                        >
                            <option value="">Fan tanlang</option>
                            <?php foreach ($fanlar as $f): ?>
                                <option value="<?= (int)$f['id'] ?>" <?= ((string)($_POST['fan_id'] ?? '') === (string)$f['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($f['nomi'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-8">
                        <label class="block text-sm font-black text-slate-400 uppercase mb-3">Qiyinlik darajasi</label>
                        <div class="grid grid-cols-1 gap-2">
                            <label class="flex items-center gap-3 p-3 border rounded-xl cursor-pointer hover:bg-slate-50">
                                <input type="radio" name="qiyinlik" value="oson" <?= (($_POST['qiyinlik'] ?? '') === 'oson') ? 'checked' : '' ?> class="accent-emerald-500">
                                <span class="text-sm font-bold text-emerald-600 uppercase">Oson</span>
                            </label>
                            <label class="flex items-center gap-3 p-3 border rounded-xl cursor-pointer hover:bg-slate-50">
                                <input type="radio" name="qiyinlik" value="orta" <?= (($_POST['qiyinlik'] ?? 'orta') === 'orta') ? 'checked' : '' ?> class="accent-amber-500">
                                <span class="text-sm font-bold text-amber-600 uppercase">O'rta</span>
                            </label>
                            <label class="flex items-center gap-3 p-3 border rounded-xl cursor-pointer hover:bg-slate-50">
                                <input type="radio" name="qiyinlik" value="qiyin" <?= (($_POST['qiyinlik'] ?? '') === 'qiyin') ? 'checked' : '' ?> class="accent-rose-500">
                                <span class="text-sm font-bold text-rose-600 uppercase">Qiyin</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" name="submit" class="w-full bg-indigo-600 text-white py-5 rounded-2xl font-black text-xl hover:bg-indigo-700 shadow-xl shadow-indigo-200 transition-all active:scale-95">
                        <i class="fas fa-check-circle mr-2"></i> SAQLASH
                    </button>
                </div>
            </div>

        </form>
    </div>

    <script>
        let activeUploadInputId = null;

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function updatePreview() {
            const textarea = document.getElementById('s_textarea');
            const preview = document.getElementById('math_preview');
            const text = textarea.value || '';

            if (!text.trim()) {
                preview.innerHTML = 'Matn kiriting...';
                return;
            }

            preview.innerHTML = escapeHtml(text).replace(/\n/g, '<br>');

            if (window.MathJax && window.mathJaxReady) {
                MathJax.typesetClear([preview]);
                MathJax.typesetPromise([preview]).catch(function (err) {
                    console.error('MathJax xatolik:', err);
                });
            }
        }

        function getPreviewIdByInputId(inputId) {
            if (inputId === 'savol_rasm') return 'preview_savol_rasm';
            if (inputId.startsWith('v_rasm_')) return 'preview_' + inputId;
            return null;
        }

        function showImagePreview(inputId, file) {
            const previewId = getPreviewIdByInputId(inputId);
            if (!previewId) return;

            const previewBox = document.getElementById(previewId);
            if (!previewBox) return;

            const img = previewBox.querySelector('img');
            if (!img) return;

            if (!file) {
                img.src = '';
                previewBox.classList.add('hidden');
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                previewBox.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        }

        function setFileToInput(input, file) {
            if (!input || !file) return;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            if (!allowedTypes.includes(file.type)) {
                alert('Faqat JPG, PNG, WEBP yoki GIF rasm qo\'yish mumkin.');
                return;
            }

            const dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;

            showImagePreview(input.id, file);
        }

        function clearFileInput(inputId) {
            const input = document.getElementById(inputId);
            if (!input) return;

            input.value = '';
            showImagePreview(inputId, null);
        }

        document.getElementById('s_textarea').addEventListener('input', updatePreview);

        document.querySelectorAll('.upload-zone').forEach(zone => {
            const inputId = zone.dataset.inputId;
            const input = document.getElementById(inputId);

            zone.addEventListener('click', () => {
                activeUploadInputId = inputId;
                document.querySelectorAll('.upload-zone').forEach(z => z.classList.remove('active'));
                zone.classList.add('active');
            });

            zone.addEventListener('focus', () => {
                activeUploadInputId = inputId;
                document.querySelectorAll('.upload-zone').forEach(z => z.classList.remove('active'));
                zone.classList.add('active');
            });

            zone.addEventListener('dragover', (e) => {
                e.preventDefault();
                zone.classList.add('dragging');
                activeUploadInputId = inputId;
            });

            zone.addEventListener('dragleave', () => {
                zone.classList.remove('dragging');
            });

            zone.addEventListener('drop', (e) => {
                e.preventDefault();
                zone.classList.remove('dragging');
                activeUploadInputId = inputId;

                const file = e.dataTransfer.files && e.dataTransfer.files[0] ? e.dataTransfer.files[0] : null;
                if (file) {
                    setFileToInput(input, file);
                }
            });

            input.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    showImagePreview(this.id, this.files[0]);
                } else {
                    showImagePreview(this.id, null);
                }
            });
        });

        document.addEventListener('paste', function (e) {
            if (!activeUploadInputId) return;

            const activeEl = document.activeElement;
            const isTypingInText =
                activeEl &&
                (
                    activeEl.tagName === 'TEXTAREA' ||
                    (activeEl.tagName === 'INPUT' && activeEl.type !== 'file')
                );

            const items = e.clipboardData ? e.clipboardData.items : [];
            let pastedImage = null;

            for (let item of items) {
                if (item.kind === 'file' && item.type.startsWith('image/')) {
                    pastedImage = item.getAsFile();
                    break;
                }
            }

            if (!pastedImage) return;

            e.preventDefault();

            const input = document.getElementById(activeUploadInputId);
            if (input) {
                setFileToInput(input, pastedImage);
            }
        });

        document.querySelectorAll('.remove-image').forEach(btn => {
            btn.addEventListener('click', function () {
                clearFileInput(this.dataset.inputId);
            });
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.upload-zone')) {
                document.querySelectorAll('.upload-zone').forEach(z => z.classList.remove('active'));
            }
        });

        updatePreview();
    </script>
</body>
</html>