<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

$subjects = ['Matematika', 'Fizika', 'Kimyo', 'Biologiya', 'Ona tili va Adabiyot', 'Tarix'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $desc = $_POST['description'] ?? '';
    $duration = (int)($_POST['duration'] ?? 30);
    $questions = $_POST['questions'] ?? []; 
    $questions_count = count($questions);

    if (empty($title)) {
        $error = "Xatolik: Test mavzusi kiritilmadi!";
    } elseif (empty($subject)) {
        $error = "Xatolik: Fan tanlanmadi!";
    } elseif ($questions_count === 0) {
        $error = "Xatolik: Hech qanday savol qo'shilmadi!";
    } else {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO tests (title, subject, description, created_by, duration, questions_count) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssiii", $title, $subject, $desc, $user_id, $duration, $questions_count);
            $stmt->execute();
            $test_id = $conn->insert_id;

            foreach ($questions as $q_data) {
                if(empty(trim($q_data['text']))) continue;

                $q_text = $q_data['text'];
                $q_type = $q_data['type'];

                $stmt_q = $conn->prepare("INSERT INTO questions (test_id, question_text, type) VALUES (?, ?, ?)");
                $stmt_q->bind_param("iss", $test_id, $q_text, $q_type);
                $stmt_q->execute();
                $question_id = $conn->insert_id;

                if ($q_type === 'multiple_choice') {
                    $correct_index = (int)$q_data['correct_option'];
                    foreach ($q_data['options'] as $opt_index => $opt_text) {
                        $is_correct = ($opt_index === $correct_index) ? 1 : 0;
                        $stmt_a = $conn->prepare("INSERT INTO answers (question_id, answer_text, is_correct) VALUES (?, ?, ?)");
                        $stmt_a->bind_param("isi", $question_id, $opt_text, $is_correct);
                        $stmt_a->execute();
                    }
                } elseif ($q_type === 'text_input') {
                    $correct_text = $q_data['correct_text'];
                    $stmt_a = $conn->prepare("INSERT INTO answers (question_id, answer_text, is_correct) VALUES (?, ?, 1)");
                    $stmt_a->bind_param("is", $question_id, $correct_text);
                    $stmt_a->execute();
                }
            }
            $conn->commit();
            header("Location: teacher_dashboard.php?success=created");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Tizim xatoligi: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- MUHIM -->
    <title>Test Yaratish | Responsive</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #eef2f7; font-family: 'Inter', sans-serif; padding-bottom: 80px; }
        .sidebar {
            width: 280px; height: 100vh; position: fixed; top: 0; left: 0;
            background: #2c3e50; color: white; padding: 20px; z-index: 1000;
            transition: transform 0.3s ease-in-out;
            overflow-y: auto;
        }
        
        .main-content {
            margin-left: 280px; padding: 2rem;
            transition: margin-left 0.3s ease-in-out;
        }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); } 
            .sidebar.show { transform: translateX(0); } 
            .main-content { margin-left: 0; padding: 1rem; padding-top: 4rem; }
            
            .menu-toggle {
                display: block !important;
                position: fixed; top: 15px; left: 15px; z-index: 1050;
                background: #2c3e50; color: white; border: none;
                padding: 10px 15px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            }
        }

        .menu-toggle { display: none; } 

        .question-card { 
            border-left: 5px solid #3498db; background: #fff; margin-bottom: 20px; 
            padding: 20px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); 
        }
        .question-card.open-type { border-left-color: #9b59b6; }
        
        .variant-input { margin-bottom: 10px; }
    </style>
</head>
<body>

<button class="menu-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<div id="sidebar-overlay" onclick="toggleSidebar()" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:999;"></div>

<nav class="sidebar" id="sidebar">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="m-0"><i class="fas fa-graduation-cap"></i> USTOZ</h3>
        <button class="btn btn-sm btn-outline-light d-lg-none" onclick="toggleSidebar()"><i class="fas fa-times"></i></button>
    </div>
    <hr>
    <a href="teacher_dashboard.php" class="text-white d-block py-2 text-decoration-none hover-effect">
        <i class="fas fa-arrow-left me-2"></i> Bosh sahifa
    </a>
</nav>

<main class="main-content">
    <div class="container-fluid"> 
        <h2 class="fw-bold mb-4">Yangi Test Tuzish</h2>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger shadow-sm border-0">
                <i class="fas fa-exclamation-triangle me-2"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" id="testForm">
            
            <div class="card p-3 p-md-4 mb-4 border-0 shadow-sm">
                <h5 class="text-primary mb-3"><i class="fas fa-sliders-h"></i> Asosiy Sozlamalar</h5>
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-bold">Fan</label>
                        <select name="subject" class="form-select" required>
                            <option value="">Tanlang...</option>
                            <?php foreach($subjects as $subj): ?>
                                <option value="<?= $subj ?>" <?= (isset($_POST['subject']) && $_POST['subject'] == $subj) ? 'selected' : '' ?>><?= $subj ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-5">
                        <label class="form-label fw-bold">Mavzu</label>
                        <input type="text" name="title" class="form-control" placeholder="Mavzu nomi" value="<?= $_POST['title'] ?? '' ?>" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-bold">Vaqt (daq)</label>
                        <input type="number" name="duration" class="form-control" value="<?= $_POST['duration'] ?? 40 ?>" required>
                    </div>
                    <div class="col-12">
                         <label class="form-label">Izoh</label>
                         <input type="text" name="description" class="form-control" value="<?= $_POST['description'] ?? '' ?>" placeholder="Test haqida qisqacha...">
                    </div>
                </div>
            </div>
            <div class="card p-3 p-md-4 mb-4 border-0 shadow-sm" style="background: #fff;">
                <div class="row g-3 align-items-end">
                    <div class="col-6 col-md-4">
                        <label class="form-label fw-bold text-primary">Yopiq Test (soni)</label>
                        <input type="number" id="num-closed" class="form-control form-control-lg text-center fw-bold" placeholder="0" min="0">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label fw-bold text-purple" style="color: #9b59b6;">Ochiq Test (soni)</label>
                        <input type="number" id="num-open" class="form-control form-control-lg text-center fw-bold" placeholder="0" min="0">
                    </div>
                    <div class="col-12 col-md-4">
                        <button type="button" class="btn btn-dark w-100 py-2" onclick="generateBulk()">
                            <i class="fas fa-magic me-2"></i> Shakllantirish
                        </button>
                    </div>
                </div>
                <div class="text-center mt-2 small text-muted">
                    Test sonlarini kiritib, "Shakllantirish" tugmasini bosing.
                </div>
            </div>
            <div id="questions-container"></div>

            <div class="d-grid mt-4 mb-5">
                <button type="submit" class="btn btn-success btn-lg py-3 shadow">
                    <i class="fas fa-save me-2"></i> TESTNI SAQLASH
                </button>
            </div>
        </form>
    </div>
</main>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        sidebar.classList.toggle('show');
        
        if (sidebar.classList.contains('show')) {
            overlay.style.display = 'block';
        } else {
            overlay.style.display = 'none';
        }
    }

    let questionIndex = 0;

    function generateBulk() {
        const closedCount = parseInt(document.getElementById('num-closed').value) || 0;
        const openCount = parseInt(document.getElementById('num-open').value) || 0;
        const container = document.getElementById('questions-container');
        
        if (closedCount === 0 && openCount === 0) {
            alert("Iltimos, son kiriting!");
            return;
        }

        if(container.children.length > 0) {
            if(!confirm("Eski savollar o'chiriladi. Davom etasizmi?")) return;
        }

        container.innerHTML = ''; 
        questionIndex = 0; 

        for(let i = 0; i < closedCount; i++) addQuestion('multiple_choice');
        for(let i = 0; i < openCount; i++) addQuestion('text_input');
    }

    function addQuestion(type) {
        const container = document.getElementById('questions-container');
        let html = '';
        let number = questionIndex + 1;

        if (type === 'multiple_choice') {
            html = `
            <div class="question-card shadow-sm" id="q-${questionIndex}">
                <input type="hidden" name="questions[${questionIndex}][type]" value="multiple_choice">
                <div class="d-flex justify-content-between mb-2">
                    <span class="badge bg-primary">#${number} - Yopiq</span>
                    <button type="button" class="btn btn-sm text-danger" onclick="this.closest('.question-card').remove()"><i class="fas fa-trash"></i></button>
                </div>
                
                <textarea name="questions[${questionIndex}][text]" class="form-control mb-3 fw-bold" rows="2" placeholder="Savol matni..." required></textarea>

                <div class="row g-2">
                    ${['A', 'B', 'C', 'D'].map((v, idx) => `
                        <div class="col-12 col-md-6"> <!-- Telefonda to'liq, PC da yarim -->
                            <div class="input-group">
                                <div class="input-group-text">
                                    <input class="form-check-input mt-0" type="radio" name="questions[${questionIndex}][correct_option]" value="${idx}" ${idx===0?'checked':''}>
                                    <span class="ms-1 fw-bold">${v}</span>
                                </div>
                                <input type="text" name="questions[${questionIndex}][options][]" class="form-control" placeholder="Javob varianti" required>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>`;
        } else {
            html = `
            <div class="question-card open-type shadow-sm" id="q-${questionIndex}">
                <input type="hidden" name="questions[${questionIndex}][type]" value="text_input">
                <div class="d-flex justify-content-between mb-2">
                    <span class="badge bg-dark border">#${number} - Ochiq</span>
                    <button type="button" class="btn btn-sm text-danger" onclick="this.closest('.question-card').remove()"><i class="fas fa-trash"></i></button>
                </div>
                
                <textarea name="questions[${questionIndex}][text]" class="form-control mb-3 fw-bold" rows="2" placeholder="Ochiq savol matni..." required></textarea>

                <div class="bg-light p-3 rounded border">
                    <label class="form-label small fw-bold text-success">
                        To'g'ri javoblar (vergul bilan):
                    </label>
                    <input type="text" name="questions[${questionIndex}][correct_text]" class="form-control" placeholder="Masalan: 5, besh" required>
                </div>
            </div>`;
        }

        container.insertAdjacentHTML('beforeend', html);
        questionIndex++; 
    }
</script>

</body>
</html>