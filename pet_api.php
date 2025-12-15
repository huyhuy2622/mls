<?php
// pet_api.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

include("database.php");

$input = json_decode(file_get_contents('php://input'), true);
$userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;
$action = isset($input['action']) ? $input['action'] : 'load';

if ($userId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Chưa đăng nhập']);
    exit;
}

// Hàm lấy thông tin thú cưng
function getPet($conn, $uid) {
    $sql = "SELECT * FROM user_pets WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Hàm tạo thú cưng mới (Insert)
function createPet($conn, $uid, $petId = 1) {
    $sql = "INSERT INTO user_pets (user_id, pet_id, hunger, happiness, energy, cleanliness, last_updated) VALUES (?, ?, 100, 100, 100, 100, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $uid, $petId);
    
    if ($stmt->execute()) {
        return getPet($conn, $uid);
    }
    return null;
}

// --- TRƯỜNG HỢP 1: LOAD DỮ LIỆU ---
if ($action == 'load') {
    $pet = getPet($conn, $userId);
    
    // Nếu chưa có pet -> Trả về no_pet để client hiện màn hình chọn
    if (!$pet) {
        echo json_encode(['status' => 'no_pet']);
        exit;
    }

    // Tính toán giảm chỉ số theo thời gian
    $lastTime = strtotime($pet['last_updated']);
    $diff = time() - $lastTime; 
    $cycles = floor($diff / 600); // 10 phút

    if ($cycles > 0) {
        $pet['hunger'] = max(0, $pet['hunger'] - ($cycles * 5));
        $pet['happiness'] = max(0, $pet['happiness'] - ($cycles * 2));
        $pet['energy'] = max(0, $pet['energy'] - ($cycles * 1));
        $pet['cleanliness'] = max(0, $pet['cleanliness'] - ($cycles * 2));

        $update = "UPDATE user_pets SET hunger=?, happiness=?, energy=?, cleanliness=?, last_updated=NOW() WHERE user_id=?";
        $stmt = $conn->prepare($update);
        $stmt->bind_param("iiiii", $pet['hunger'], $pet['happiness'], $pet['energy'], $pet['cleanliness'], $userId);
        $stmt->execute();
    }

    echo json_encode(['status' => 'success', 'data' => $pet]);
}

// --- TRƯỜNG HỢP 2: NHẬN NUÔI / RESET (ADOPT) ---
// Đây là phần quan trọng để sửa lỗi "kẹt"
elseif ($action == 'adopt') {
    $newPetId = isset($input['pet_id']) ? (int)$input['pet_id'] : 1;

    // 1. XÓA DỮ LIỆU CŨ (Nếu có)
    $del = $conn->prepare("DELETE FROM user_pets WHERE user_id = ?");
    $del->bind_param("i", $userId);
    $del->execute();
    $del->close();

    // 2. TẠO DỮ LIỆU MỚI
    $newPet = createPet($conn, $userId, $newPetId);

    if ($newPet) {
        echo json_encode(['status' => 'success', 'message' => 'Nhận nuôi thành công!', 'data' => $newPet]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Lỗi tạo dữ liệu: ' . $conn->error]);
    }
}

// --- TRƯỜNG HỢP 3: TƯƠNG TÁC (FEED, PLAY...) ---
else {
    $pet = getPet($conn, $userId);
    if (!$pet) { echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy thú cưng']); exit; }

    $msg = "";
    if ($action == 'feed') {
        $pet['hunger'] = min(100, $pet['hunger'] + 20);
        $pet['energy'] = max(0, $pet['energy'] - 5); 
        $pet['happiness'] = max(0, $pet['happiness'] - 5);
        $msg = "Yummy! 🍔";
    } 
    elseif ($action == 'play') {
        if ($pet['energy'] < 20) {
            echo json_encode(['status' => 'error', 'message' => 'Mệt quá, không chơi được!']); exit;
        }
        $pet['happiness'] = min(100, $pet['happiness'] + 15);
        $pet['hunger'] = max(0, $pet['hunger'] - 10);
        $pet['energy'] = max(0, $pet['energy'] - 15);
        $msg = "Vui quá! ⚽";
    }
    elseif ($action == 'sleep') {
        $pet['energy'] = 100; 
        $pet['hunger'] = max(0, $pet['hunger'] - 10); 
        $pet['happiness'] = max(0, $pet['happiness'] - 5);
        $msg = "Khò khò... 💤";
    }
    elseif ($action == 'clean') {
        $pet['cleanliness'] = 100;
        $pet['energy'] = max(0, $pet['energy'] - 5);
        $pet['happiness'] = max(0, $pet['happiness'] - 5);
        $msg = "Sạch bóng! ✨";
    }

    $update = "UPDATE user_pets SET hunger=?, happiness=?, energy=?, cleanliness=?, last_updated=NOW() WHERE user_id=?";
    $stmt = $conn->prepare($update);
    $stmt->bind_param("iiiii", $pet['hunger'], $pet['happiness'], $pet['energy'], $pet['cleanliness'], $userId);
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => $msg, 'data' => $pet]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Lỗi lưu DB']);
    }
}
?>