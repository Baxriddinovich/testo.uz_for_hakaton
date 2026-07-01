<?php
include 'db.php';

 $msg = "";

// Agar form yuborilgan bo'lsa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf_file'])) {
    
    // 1. Faylni tekshirish
    $file = $_FILES['pdf_file'];
    if ($file['type'] !== 'application/pdf') {
        $msg = "Faqat .pdf fayl yuklash mumkin!";
    } else {
        // 2. Faylni vaqtinchalik joyga yuklash
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $filename = time() . "_" . basename($file['name']);
        $target_path = $upload_dir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            
            // 3. PDFni Matnga (Text) aylantirish (Ubuntu poppler-utils yordamida)
            // "pdftotext faylnomi -" -> "-" natijani ekranga chiqaradi, biz esa uni o'qib olamiz
            $command = "pdftotext " . escapeshellarg($target_path) . " -";
            $text_content = shell_exec($command);

            // 4. Matnni qatorlarga bo'lib, parse qilish
            if ($text_content) {
                $lines = explode("\n", $text_content);
                $count = 0;

                // Transaksiyani boshlaymiz (barchasi birgalikda yozilsin yoki hech qaysi)
                $pdo->beginTransaction();

                try {
                    $stmt = $pdo->prepare("INSERT INTO savollar (savol, variant_a, variant_b, variant_c, togri_javob) VALUES (?, ?, ?, ?, ?)");

                    foreach ($lines as $line) {
                        $line = trim($line);
                        if (empty($line)) continue; // Bo'sh qatorlarni o'tkazib yuborish

                        // Format: Savol, A, B, C, TogriJavob(0,1,2)
                        // Belgini belgilash uchun verguldan foydalanamiz
                        $parts = explode(",", $line);

                        if (count($parts) >= 5) {
                            $savol = $parts[0];
                            $var_a  = $parts[1];
                            $var_b  = $parts[2];
                            $var_c  = $parts[3];
                            $togri  = (int)$parts[4]; // 0, 1 yoki 2

                            $stmt->execute([$savol, $var_a, $var_b, $var_c, $togri]);
                            $count++;
                        }
                    }

                    $pdo->commit();
                    $msg = "Muvaffaqiyatli! $count ta savol bazaga saqlandi.";
                    
                    // Yuklangan faylni o'chiramiz (tozalash)
                    unlink($target_path);

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $msg = "Xatolik yuz berdi: " . $e->getMessage();
                }

            } else {
                $msg = "PDFni o'qib bo'lmadi (bo'sh yoki rasmli PDF bo'lishi mumkin).";
            }
        } else {
            $msg = "Faylni yuklab bo'lmadi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <title>PDF Savol Yuklash</title>
</head>
<body>
    <h2>Test savollarini PDF dan yuklash</h2>
    
    <?php if ($msg): ?>
        <p style="color: <?php echo strpos($msg, 'Xatolik') !== false ? 'red' : 'green'; ?>;">
            <?php echo $msg; ?>
        </p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <label>.pdf faylni tanlang:</label><br><br>
        <input type="file" name="pdf_file" accept=".pdf" required><br><br>
        <button type="submit">Yuklash va Bazaga yozish</button>
    </form>

    <hr>
    <h3>PDF Format qoidalari:</h3>
    <p>Fayl ichidagi har bir qator quyidagicha bo'lishi kerak (vergul bilan ajralgan):</p>
    <code>Savol matni, Variant A, Variant B, Variant C, Tog'ri javob raqami (0, 1, yoki 2)</code>
</body>
</html>