<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
include 'config/db.php';
if (!$conn) { die("Ma'lumotlar bazasiga ulanishda xatolik."); }
if (!isset($_SESSION['user_id']) || $_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: dashboard.php");
    exit;
}
function calculateMath($expression) {
    $expression = str_replace([' ', "\t", "\n"], '', $expression);
    if (!preg_match('/^[\d\+\-\*\/\(\)\.]+$/', $expression)) return false; 
    $expression = str_replace('(-', '(0-', $expression);
    if (isset($expression[0]) && $expression[0] == '-') $expression = '0' . $expression;
    $output_queue = [];
    $operator_stack = [];
    $precedence = ['+' => 1, '-' => 1, '*' => 2, '/' => 2];
    $tokens = preg_split('/([\+\-\*\/\(\)])/', $expression, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    foreach ($tokens as $token) {
        if (is_numeric($token)) { $output_queue[] = floatval($token); } 
        elseif ($token == '(') { $operator_stack[] = $token; } 
        elseif ($token == ')') { while (count($operator_stack) > 0 && end($operator_stack) != '(') { $output_queue[] = array_pop($operator_stack); } array_pop($operator_stack); } 
        elseif (in_array($token, ['+', '-', '*', '/'])) { while (count($operator_stack) > 0 && end($operator_stack) != '(' && $precedence[end($operator_stack)] >= $precedence[$token]) { $output_queue[] = array_pop($operator_stack); } $operator_stack[] = $token; }
    }
    while (count($operator_stack) > 0) { $output_queue[] = array_pop($operator_stack); }
    $stack = [];
    foreach ($output_queue as $token) {
        if (is_numeric($token)) { $stack[] = $token; } 
        else { if (count($stack) < 2) return false; $b = array_pop($stack); $a = array_pop($stack); switch ($token) { case '+': $stack[] = $a + $b; break; case '-': $stack[] = $a - $b; break; case '*': $stack[] = $a * $b; break; case '/': $stack[] = ($b == 0) ? 0 : $a / $b; break; } }
    }
    return (count($stack) == 1) ? $stack[0] : false;
}

function smartCompare($user_ans, $db_ans) {
    $user_ans = trim($user_ans); $db_ans = trim($db_ans);
    if ($user_ans === "" || $db_ans === "") return false;
    $search  = ['’', '‘', '`', '´', '.', ',']; $replace = ["'", "'", "'", "'", "",  ""];
    $u_clean = mb_strtolower(str_replace($search, $replace, $user_ans));
    $d_clean = mb_strtolower(str_replace($search, $replace, $db_ans));
    $u_clean = preg_replace('/\s+/', ' ', $u_clean); $d_clean = preg_replace('/\s+/', ' ', $d_clean);
    if ($u_clean === $d_clean) return true;
    $u_val = calculateMath($u_clean); $d_val = calculateMath($d_clean);
    if ($u_val !== false && $d_val !== false) { if (abs($u_val - $d_val) < 0.0001) return true; }
    if ($u_val !== false && is_numeric($d_clean)) { if (abs($u_val - floatval($d_clean)) < 0.0001) return true; }
    similar_text($u_clean, $d_clean, $percent);
    $len = mb_strlen($d_clean);
    $threshold = ($len <= 4) ? 90 : (($len <= 10) ? 82 : 75);
    return ($percent >= $threshold);
}
 $user_id = $_SESSION['user_id'];
 $test_id = intval($_POST['test_id']);
 $user_answers = isset($_POST['q']) ? $_POST['q'] : [];
 $is_practice_mode = isset($_POST['practice_mode']) && $_POST['practice_mode'] == '1';
 $stmt_info = $conn->prepare("SELECT title, is_rasch, is_attestation FROM tests WHERE id = ?");
 $stmt_info->bind_param("i", $test_id);
 $stmt_info->execute();
 $test_info = $stmt_info->get_result()->fetch_assoc();
 $stmt_info->close();

if (!$test_info) die("Test topilmadi.");
 $is_rasch = ($test_info['is_rasch'] == 1);
 $is_attestation = ($test_info['is_attestation'] == 1);

// Savollarni olish
 $stmt_q = $conn->prepare("SELECT id, correct_option, option_a, option_b, option_c, option_d, correct_count, total_attempts FROM questions WHERE test_id = ?");
 $stmt_q->bind_param("i", $test_id);
 $stmt_q->execute();
 $result = $stmt_q->get_result();

if ($result->num_rows == 0) die("Xatolik: Ushbu testda hech qanday savol topilmadi!");

 $correct_count = 0;      
 $total_questions = 0;
 $final_score = 0;         
 $test_difficulty_sum = 0;
 $temp_user_answers = [];
 $ids_to_update = [];     
 $ids_correct = [];       

while ($row = $result->fetch_assoc()) {
    $total_questions++;
    $qid = $row['id'];
    $user_ans_text = isset($user_answers[$qid]) ? $user_answers[$qid] : "";
    $db_ans = $row['correct_option'];

    // RASCH statistikasi uchun qiyinchilik hisobi
    $corrects = ($row['correct_count'] > 0) ? $row['correct_count'] : 1;
    $attempts = ($row['total_attempts'] > 0) ? $row['total_attempts'] : 2;
    $wrongs = ($attempts - $corrects > 0) ? ($attempts - $corrects) : 1;
    
    $question_difficulty = log($wrongs / $corrects);
    $test_difficulty_sum += $question_difficulty;

    // Savolni tekshirish
    $is_closed = (!empty($row['option_a']) || !empty($row['option_b']));
    $is_correct = false;
    
    if ($is_closed) {
        if (trim(mb_strtolower($user_ans_text)) === trim(mb_strtolower($db_ans))) $is_correct = true;
    } else {
        if (smartCompare($user_ans_text, $db_ans)) $is_correct = true;
    }

    if ($is_correct) {
        $correct_count++;
        $ids_correct[] = $qid;
    }
    
    $ids_to_update[] = $qid; 
    $temp_user_answers[] = [
        'qid' => $qid,
        'user_text' => $user_ans_text,
        'status' => $is_correct ? 1 : 0
    ];
}
 $stmt_q->close();

// --- 3. BALLNI HISOBLASH ---
if ($is_attestation) {
    $final_score = $correct_count * 2;
} else {
    $final_score = $correct_count;
}

 $percent = ($total_questions > 0) ? ($correct_count / $total_questions) * 100 : 0;

 $final_grade = "N/A";
 $logit_score = 0.00;

if ($total_questions > 0) {
    if ($is_rasch) {
        $r = ($correct_count == 0) ? 0.5 : (($correct_count == $total_questions) ? $total_questions - 0.5 : $correct_count);
        $w = $total_questions - $r;
        $mean_difficulty = $test_difficulty_sum / $total_questions;

        if ($w > 0) {
            $logit_score = round(log($r / $w) + $mean_difficulty, 2);
        } else {
            $logit_score = round($mean_difficulty + 3, 2);
        }

        if ($logit_score >= 3.0) $final_grade = "A+";
        elseif ($logit_score >= 2.0) $final_grade = "A";
        elseif ($logit_score >= 1.2) $final_grade = "B+";
        elseif ($logit_score >= 0.5) $final_grade = "B";
        elseif ($logit_score >= 0.0) $final_grade = "C+";
        elseif ($logit_score >= -1.0) $final_grade = "C";
        else $final_grade = NULL;
    } else {
        if ($percent >= 90) $final_grade = "5";
        elseif ($percent >= 70) $final_grade = "4";
        elseif ($percent >= 50) $final_grade = "3";
        else $final_grade = "2";
    }
}

if (!$is_practice_mode && !empty($ids_to_update)) {
    $ids_str = implode(',', array_map('intval', $ids_to_update));
    $conn->query("UPDATE questions SET total_attempts = total_attempts + 1 WHERE id IN ($ids_str)");
    if (!empty($ids_correct)) {
        $correct_ids_str = implode(',', array_map('intval', $ids_correct));
        $conn->query("UPDATE questions SET correct_count = correct_count + 1 WHERE id IN ($correct_ids_str)");
    }
}

if (!$is_practice_mode) {
    $stmt_check = $conn->prepare("SELECT id FROM results WHERE user_id = ? AND test_id = ?");
    $stmt_check->bind_param("ii", $user_id, $test_id);
    $stmt_check->execute();
    $check_res = $stmt_check->get_result();
    
    if ($check_res->num_rows == 0) {
        $stmt_insert = $conn->prepare("INSERT INTO results (user_id, test_id, score, total_questions, grade, rasch_score) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt_insert->bind_param("iiiisd", $user_id, $test_id, $final_score, $total_questions, $final_grade, $logit_score);
        
        if ($stmt_insert->execute()) {
            $result_id = $stmt_insert->insert_id;
            
            $stmt_ans = $conn->prepare("INSERT INTO user_answers (result_id, question_id, user_answer, is_correct) VALUES (?, ?, ?, ?)");
            foreach ($temp_user_answers as $ans) {
                $stmt_ans->bind_param("iisi", $result_id, $ans['qid'], $ans['user_text'], $ans['status']);
                $stmt_ans->execute();
            }
            $stmt_ans->close();

            $stmt_del = $conn->prepare("DELETE FROM active_sessions WHERE user_id = ? AND test_id = ?");
            $stmt_del->bind_param("ii", $user_id, $test_id);
            $stmt_del->execute();
            $stmt_del->close();
        }
        $stmt_insert->close();
    }
    $stmt_check->close();
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <title>Test Yakunlandi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');

        body { 
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            padding: 20px;
        }

        .card { 
            background: rgba(255, 255, 255, 0.95);
            border-radius: 24px; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.3); 
            padding: 40px; 
            text-align: center; 
            max-width: 450px; 
            width: 100%;
            position: relative;
            overflow: hidden;
            animation: slideUp 0.8s cubic-bezier(0.165, 0.84, 0.44, 1);
            border: none;
        }

        @keyframes slideUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .icon-wrapper {
            width: 100px;
            height: 100px;
            background: #eef2ff;
            color: #6366f1;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
            margin: 0 auto 25px;
            animation: pulse 2s infinite;
            position: relative;
        }

        .icon-wrapper::after {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 2px solid #6366f1;
            opacity: 0;
            animation: ripple 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        @keyframes ripple {
            0% { transform: scale(1); opacity: 0.6; }
            100% { transform: scale(1.5); opacity: 0; }
        }

        h2 { font-weight: 700; color: #1e1b4b; margin-bottom: 10px; font-size: 28px; }
        
        .subtitle { 
            color: #64748b; 
            font-size: 16px; 
            line-height: 1.6; 
            margin-bottom: 30px; 
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ecfdf5;
            color: #059669;
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 30px;
            border: 1px solid #d1fae5;
        }

        .btn-custom { 
            background: linear-gradient(to right, #4f46e5, #6366f1); 
            color: white; 
            border-radius: 50px; 
            padding: 15px 40px; 
            text-decoration: none; 
            font-weight: 600; 
            display: inline-block; 
            box-shadow: 0 10px 20px rgba(79, 70, 229, 0.3);
            transition: all 0.3s ease;
            border: none;
        }
        .btn-custom:hover { 
            transform: translateY(-3px); 
            box-shadow: 0 15px 30px rgba(79, 70, 229, 0.4); 
        }

        /* Background decorations */
        .bg-circle {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.1);
            z-index: -1;
        }
        .c1 { width: 200px; height: 200px; top: -50px; left: -50px; }
        .c2 { width: 300px; height: 300px; bottom: -100px; right: -100px; }
    </style>
</head>
<body>
    <!-- Decoration Circles -->
    <div class="bg-circle c1"></div>
    <div class="bg-circle c2"></div>

    <div class="card">
        <div class="icon-wrapper">
            <i class="fas fa-check"></i>
        </div>
        
        <h2>Test Yakunlandi!</h2>
        <p class="subtitle">
            Hurmatli foydalanuvchi, <br>
            Sizning ishingiz tizimga muvaffaqiyatli yuborildi va qayta ishlash jarayonida.
        </p>

        <div class="status-badge">
            <i class="fas fa-clock"></i>
            <span><?= date('d.m.Y - H:i') ?></span>
        </div>

        <div style="background: #f8fafc; padding: 15px; border-radius: 12px; margin-bottom: 25px; font-size: 14px; color: #64748b;">
            <i class="fas fa-info-circle text-indigo-500 me-2"></i>
            Batafsil natijalar o'qituvchi tomonidan tasdiqlanidan so'ng e'lon qilinadi.
        </div>

        <a href="dashboard.php" class="btn-custom">
            Asosiy sahifa
            <i class="fas fa-arrow-right ms-2"></i>
        </a>
    </div>

    <script>
        // Konfetti effekti (Yana bir narsa)
        setTimeout(function() {
            confetti({
                particleCount: 150,
                spread: 70,
                origin: { y: 0.6 },
                colors: ['#6366f1', '#ec4899', '#10b981', '#f59e0b']
            });
        }, 300);
    </script>
</body>
</html>