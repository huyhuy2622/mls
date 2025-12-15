<?php
// get_game_questions.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Kết nối database (Cùng thư mục)
include("database.php");

try {
    // Kiểm tra biến kết nối $conn từ database.php
    if (!isset($conn) || !$conn) {
        throw new Exception("Lỗi kết nối: Biến \$conn chưa được khởi tạo. Kiểm tra file database.php");
    }

    // Lấy ngẫu nhiên 20 câu hỏi
    $sql = "SELECT * FROM game_questions ORDER BY RAND() LIMIT 20";
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        throw new Exception("Lỗi truy vấn SQL: " . mysqli_error($conn));
    }

    $formattedData = [];
    
    // Dùng vòng lặp while để lấy dữ liệu (an toàn hơn fetch_all trên một số server cũ)
    while ($q = mysqli_fetch_assoc($result)) {
        $formattedData[] = [
            'q' => $q['question_text'],
            'options' => [
                $q['option_1'],
                $q['option_2'],
                $q['option_3'],
                $q['option_4']
            ],
            'correct' => (int)$q['correct_index'] // Đảm bảo index là số nguyên
        ];
    }

    // Trả về JSON
    echo json_encode($formattedData);

} catch (Exception $e) {
    // Ghi log lỗi vào file log của server (tùy chọn) và trả về mảng rỗng để game không bị treo
    error_log($e->getMessage());
    echo json_encode([]); 
}
?>