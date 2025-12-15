<?php
session_start();
include("database.php");

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION["user_id"])) {
    echo "<script>alert('❌ Bạn cần đăng nhập!'); window.location='login.php';</script>";
    exit;
}

$user_id = $_SESSION["user_id"];
$lesson_id = isset($_GET["lesson_id"]) ? intval($_GET["lesson_id"]) : 0;

if ($lesson_id <= 0) {
    echo "<script>window.location='study.php';</script>";
    exit;
}

// --- BƯỚC 1: KIỂM TRA TIẾN ĐỘ BÀI TẬP ---

// A. Đếm tổng số bài tập của bài học này
$stmt_total = $conn->prepare("SELECT COUNT(*) as total FROM exercises WHERE lesson_id = ?");
$stmt_total->bind_param("i", $lesson_id);
$stmt_total->execute();
$total_ex = $stmt_total->get_result()->fetch_assoc()['total'];

// B. Đếm số bài tập KHÁC NHAU mà user đã làm ĐÚNG
$stmt_done = $conn->prepare("
    SELECT COUNT(DISTINCT e.id) as correct_count
    FROM exercise_submissions es
    JOIN exercises e ON es.exercise_id = e.id
    WHERE es.user_id = ? AND e.lesson_id = ? AND es.is_correct = 1
");
$stmt_done->bind_param("ii", $user_id, $lesson_id);
$stmt_done->execute();
$correct_count = $stmt_done->get_result()->fetch_assoc()['correct_count'];

// C. So sánh điều kiện
// Nếu có bài tập (total > 0) VÀ số câu đúng chưa bằng tổng số câu
if ($total_ex > 0 && $correct_count < $total_ex) {
    $remaining = $total_ex - $correct_count;
    // Chuyển hướng người dùng đến trang danh sách bài tập để làm nốt
    echo "<script>
        alert('⛔ Bạn chưa hoàn thành hết bài tập!\\nCòn $remaining bài chưa làm đúng.\\nHãy làm bài tập liên quan trước khi kết thúc bài học.');
        window.location = 'list_exercises.php?lesson_id=$lesson_id';
    </script>";
    exit; // Dừng code tại đây, không cho chạy xuống đoạn update hoàn thành
}

// --- BƯỚC 2: NẾU ĐÃ ĐỦ ĐIỀU KIỆN THÌ MỚI CHO HOÀN THÀNH ---

// Cập nhật trạng thái
$stmt_update = $conn->prepare("
    UPDATE studies 
    SET status='hoan_thanh', end_time=NOW(), progress=100 
    WHERE user_id=? AND lesson_id=?
");
$stmt_update->bind_param("ii", $user_id, $lesson_id);
$stmt_update->execute();

// Lấy tên bài học để gửi thông báo
$stmt_lesson = $conn->prepare("SELECT title FROM lessons WHERE id=?");
$stmt_lesson->bind_param("i", $lesson_id);
$stmt_lesson->execute();
$lesson_row = $stmt_lesson->get_result()->fetch_assoc();
$title = $lesson_row['title'] ?? 'Bài học';

// Gửi thông báo
$stmt_noti = $conn->prepare("
    INSERT INTO notifications (user_id, receiver_id, title, message, type, created_at, is_read)
    VALUES (?, ?, ?, ?, 'he_thong', NOW(), 0)
");
$message = "🎉 Chúc mừng! Bạn đã hoàn thành bài học: $title";
// Lưu ý: user_id đầu tiên là người gửi (hệ thống/chính mình), receiver_id là người nhận
$stmt_noti->bind_param("iiss", $user_id, $user_id, $title, $message);
$stmt_noti->execute();

echo "<script>alert('✅ Bạn đã hoàn thành bài học xuất sắc!'); window.location='study.php';</script>";
exit;
?>