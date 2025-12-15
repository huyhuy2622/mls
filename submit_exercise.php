<?php
session_start();
include("database.php");

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION["user_id"];
    $exercise_id = intval($_POST["exercise_id"]);
    $answer_text = trim($_POST["answer_text"]);

    // 2. Lấy đáp án đúng và ID bài học
    $stmt = $conn->prepare("SELECT correct_answer, lesson_id FROM exercises WHERE id = ?");
    $stmt->bind_param("i", $exercise_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $exercise = $result->fetch_assoc();

    if (!$exercise) {
        die("<script>alert('❌ Không tìm thấy bài tập.'); window.location='study.php';</script>");
    }

    $lesson_id = intval($exercise["lesson_id"]);

    // 3. So sánh đáp án (Hỗ trợ tiếng Việt tốt hơn với mb_strtolower)
    $correct_answer = mb_strtolower(trim($exercise["correct_answer"]), 'UTF-8');
    $user_answer = mb_strtolower($answer_text, 'UTF-8');

    $is_correct = ($user_answer === $correct_answer) ? 1 : 0;
    $score = $is_correct ? 10 : 0; // Chấm thang điểm 10

    // 4. Lưu kết quả làm bài
    $stmt_ins = $conn->prepare("
        INSERT INTO exercise_submissions (exercise_id, user_id, answer_text, is_correct, score, submitted_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt_ins->bind_param("iisid", $exercise_id, $user_id, $answer_text, $is_correct, $score);
    $stmt_ins->execute();

    // --- 5. LOGIC TÍNH TIẾN ĐỘ CHUẨN (Quan trọng) ---
    
    // B1: Đếm tổng số bài tập trong bài giảng này
    $q1 = $conn->prepare("SELECT COUNT(*) as total FROM exercises WHERE lesson_id = ?");
    $q1->bind_param("i", $lesson_id);
    $q1->execute();
    $total_ex = $q1->get_result()->fetch_assoc()['total'];

    // B2: Đếm số bài tập KHÁC NHAU mà user đã làm ĐÚNG
    $q2 = $conn->prepare("
        SELECT COUNT(DISTINCT e.id) as correct_count
        FROM exercise_submissions es
        JOIN exercises e ON es.exercise_id = e.id
        WHERE es.user_id = ? AND e.lesson_id = ? AND es.is_correct = 1
    ");
    $q2->bind_param("ii", $user_id, $lesson_id);
    $q2->execute();
    $correct_count = $q2->get_result()->fetch_assoc()['correct_count'];

    // B3: Tính phần trăm
    $progress = ($total_ex > 0) ? round(($correct_count / $total_ex) * 100) : 0;
    $status = ($progress >= 100) ? 'hoan_thanh' : 'dang_hoc';


    // 6. Cập nhật bảng studies (Dùng Prepared Statement an toàn)
    // Kiểm tra xem đã có record chưa
    $check = $conn->prepare("SELECT id FROM studies WHERE user_id = ? AND lesson_id = ?");
    $check->bind_param("ii", $user_id, $lesson_id);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        // Update
        $update = $conn->prepare("UPDATE studies SET progress = ?, status = ? WHERE user_id = ? AND lesson_id = ?");
        $update->bind_param("isii", $progress, $status, $user_id, $lesson_id);
        $update->execute();
    } else {
        // Insert
        $insert = $conn->prepare("INSERT INTO studies (user_id, lesson_id, progress, status, start_time) VALUES (?, ?, ?, ?, NOW())");
        $insert->bind_param("iiis", $user_id, $lesson_id, $progress, $status);
        $insert->execute();
    }

    // 7. Thông báo và Chuyển hướng về THƯ MỤC BÀI TẬP
    if ($is_correct) {
        $msg = "🎉 Chính xác! Bạn đã hoàn thành $correct_count/$total_ex bài tập của bài này.";
    } else {
        $msg = "❌ Sai rồi! Đáp án đúng là: " . $exercise["correct_answer"];
    }

    // Quan trọng: Chuyển về list_exercises.php để làm tiếp bài khác
    echo "<script>
        alert('$msg'); 
        window.location='list_exercises.php?lesson_id=$lesson_id';
    </script>";
}
?>