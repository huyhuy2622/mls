<?php
session_start();
include("database.php");

// 1. Kiem tra quyen han (Chỉ Giáo viên hoặc Admin mới được xóa)
if (!isset($_SESSION["role"]) || !in_array($_SESSION["role"], ["giaovien", "admin"])) {
    die("<script>alert('⛔ Bạn không có quyền xóa bài tập!'); window.location='study.php';</script>");
}

// 2. Kiểm tra ID đầu vào
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: study.php");
    exit;
}

$id = intval($_GET["id"]);


$stmt_get = $conn->prepare("SELECT lesson_id, answer, type FROM exercises WHERE id = ?");
$stmt_get->bind_param("i", $id);
$stmt_get->execute();
$result = $stmt_get->get_result();
$exercise = $result->fetch_assoc();

if (!$exercise) {
    die("<script>alert('❌ Bài tập không tồn tại!'); window.location='study.php';</script>");
}

$lesson_id = $exercise['lesson_id'];
$file_path = $exercise['answer'];
$type = $exercise['type'] ?? 'text'; // Lấy loại bài tập (nếu bảng chưa có cột type thì mặc định text)


if (($type == 'hinh_anh' || !empty($file_path)) && file_exists($file_path)) {
    unlink($file_path); // Hàm xóa file khỏi ổ cứng
}


$stmt_del = $conn->prepare("DELETE FROM exercises WHERE id = ?");
$stmt_del->bind_param("i", $id);

if ($stmt_del->execute()) {
    // Xóa thành công -> Quay lại danh sách bài tập của bài học đó
    echo "<script>
        alert('✅ Đã xóa bài tập thành công!'); 
        window.location='list_exercises.php?lesson_id=$lesson_id';
    </script>";
} else {
    echo "<script>
        alert('❌ Lỗi hệ thống: " . $conn->error . "'); 
        window.location='list_exercises.php?lesson_id=$lesson_id';
    </script>";
}

$stmt_get->close();
$stmt_del->close();
$conn->close();
?>