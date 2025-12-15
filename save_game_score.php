<?php
// save_game_score.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

// SỬA: Bỏ dấu ../ để tìm file trong cùng thư mục
include("database.php");

// Nhận dữ liệu
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Không có dữ liệu gửi lên']);
    exit;
}

// Ép kiểu (int) để đảm bảo an toàn dữ liệu
$userId = isset($data['user_id']) ? (int)$data['user_id'] : 0;
$score  = isset($data['score']) ? (int)$data['score'] : 0;
$level  = isset($data['level']) ? (int)$data['level'] : 1;

// Nhận ID loại game (Mặc định là 1 - Kho Báu nếu không gửi lên)
$gameTypeId = isset($data['game_type_id']) ? (int)$data['game_type_id'] : 1;

if ($userId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Chưa đăng nhập (Thiếu user_id)']);
    exit;
}

try {
    // Kiểm tra kết nối từ database.php
    if (!isset($conn) || !$conn) {
        throw new Exception("Lỗi kết nối database: Biến \$conn chưa được khởi tạo. Kiểm tra file database.php");
    }

    // Cập nhật câu lệnh SQL sử dụng game_type_id
    $sql = "INSERT INTO game_history (user_id, score, level, game_type_id, played_at) VALUES (?, ?, ?, ?, NOW())";
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception("Lỗi chuẩn bị truy vấn: " . mysqli_error($conn));
    }

    // "iiii" -> 4 tham số đều là số nguyên (user_id, score, level, game_type_id)
    mysqli_stmt_bind_param($stmt, "iiii", $userId, $score, $level, $gameTypeId);
    
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode([
            'status' => 'success', 
            'message' => 'Đã lưu điểm thành công!',
            'data' => [
                'score' => $score,
                'level' => $level,
                'game_type_id' => $gameTypeId
            ]
        ]);
    } else {
        throw new Exception("Lỗi thực thi: " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Lỗi Server: ' . $e->getMessage()]);
}
?>