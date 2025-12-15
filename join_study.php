<?php
session_start();
include("database.php");

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION["user_id"])) {
    echo "<script>alert('❌ Bạn cần đăng nhập để tham gia bài học.'); window.location='login.php';</script>";
    exit;
}

$user_id = $_SESSION["user_id"];
$lesson_id = isset($_GET["lesson_id"]) ? intval($_GET["lesson_id"]) : 0;

// Kiểm tra ID hợp lệ
if ($lesson_id <= 0) {
    echo "<script>alert('❌ Bài học không tồn tại.'); window.location='study.php';</script>";
    exit;
}

// 2. Kiểm tra xem học sinh đã có dữ liệu với bài này chưa?
// Sử dụng Prepared Statement để an toàn
$stmt = $conn->prepare("SELECT status FROM studies WHERE user_id = ? AND lesson_id = ?");
$stmt->bind_param("ii", $user_id, $lesson_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // --- TRƯỜNG HỢP ĐÃ TỪNG THAM GIA ---
    $row = $result->fetch_assoc();
    
    // LOGIC QUAN TRỌNG:
    // Chỉ cập nhật trạng thái nếu họ đang là 'chua_hoc'.
    // Nếu họ đang là 'dang_hoc' hoặc đã 'hoan_thanh' -> KHÔNG LÀM GÌ CẢ (Giữ nguyên tiến độ).
    if ($row['status'] == 'chua_hoc') {
        $update = $conn->prepare("UPDATE studies SET status='dang_hoc', start_time=NOW() WHERE user_id=? AND lesson_id=?");
        $update->bind_param("ii", $user_id, $lesson_id);
        $update->execute();
    }
    
    // Chuyển hướng ngay vào bài học (Không cần alert làm phiền khi họ vào ôn lại)
    header("Location: view_lesson.php?id=$lesson_id");
    exit;

} else {
    // --- TRƯỜNG HỢP LẦN ĐẦU TIÊN HỌC ---
    // Tạo dữ liệu mới
    $insert = $conn->prepare("
        INSERT INTO studies (user_id, lesson_id, start_time, status, progress)
        VALUES (?, ?, NOW(), 'dang_hoc', 0)
    ");
    $insert->bind_param("ii", $user_id, $lesson_id);
    
    if ($insert->execute()) {
        // Thông báo nhỏ và chuyển hướng
        echo "<script>
            alert('🚀 Bắt đầu học bài này!'); 
            window.location='view_lesson.php?id=$lesson_id';
        </script>";
    } else {
        echo "<script>alert('❌ Lỗi hệ thống: " . $conn->error . "'); window.location='study.php';</script>";
    }
}
?>