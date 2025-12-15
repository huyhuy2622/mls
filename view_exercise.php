<?php
session_start();
include("database.php");
include("include/header.php");

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET["id"])) die("<p style='color:red;'>❌ Thiếu ID bài tập!</p>");

$exercise_id = intval($_GET["id"]);
$user_id = $_SESSION["user_id"];

// 2. Lấy thông tin bài tập (Dùng Prepared Statement)
$stmt = $conn->prepare("
    SELECT e.*, l.title AS lesson_title
    FROM exercises e
    LEFT JOIN lessons l ON e.lesson_id = l.id
    WHERE e.id = ?
");
$stmt->bind_param("i", $exercise_id);
$stmt->execute();
$exercise = $stmt->get_result()->fetch_assoc();

if (!$exercise) die("<p style='color:red;'>❌ Không tìm thấy bài tập!</p>");

$lesson_id = $exercise['lesson_id']; // Lưu lại ID bài học để dùng cho nút quay lại

// 3. Kiểm tra lịch sử làm bài (User đã từng làm bài này chưa?)
$stmt_check = $conn->prepare("
    SELECT * FROM exercise_submissions 
    WHERE user_id = ? AND exercise_id = ? 
    ORDER BY id DESC LIMIT 1
");
$stmt_check->bind_param("ii", $user_id, $exercise_id);
$stmt_check->execute();
$submission = $stmt_check->get_result()->fetch_assoc();

// Xác định trạng thái cũ
$has_submitted = ($submission != null);
$is_correct_prev = $submission['is_correct'] ?? 0;
$old_answer = $submission['answer_text'] ?? '';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Bài tập - <?php echo htmlspecialchars($exercise['lesson_title']); ?></title>
  <style>
    body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; margin: 0; padding: 20px; }
    .container {
      background: #fff; border-radius: 10px; padding: 30px;
      max-width: 750px; margin: 20px auto; box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    h2 { color: #6c5ce7; margin-top: 0; }
    h3 { color: #444; margin-top: 20px; border-bottom: 2px solid #eee; padding-bottom: 5px;}
    
    .question-box {
        background: #f8f9fa; padding: 15px; border-radius: 8px;
        margin-top: 10px; font-size: 16px; line-height: 1.6; border-left: 4px solid #6c5ce7;
    }
    
    .img-box { text-align: center; margin: 15px 0; }
    .img-box img {
      max-width: 100%; border-radius: 10px; border: 1px solid #ddd;
    }
    
    input[type="text"] {
      width: 100%; padding: 12px; margin-top: 10px;
      border-radius: 6px; border: 1px solid #ccc; font-size: 16px; box-sizing: border-box;
    }
    
    .btn-group { margin-top: 20px; display: flex; gap: 10px; }
    button { flex: 1; padding: 12px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; transition: 0.2s;}
    
    .btn-submit { background: #6c5ce7; color: white; }
    .btn-submit:hover { background: #5e4cc4; }
    
    .btn-back { background: #b2bec3; color: #2d3436; text-decoration: none; text-align: center; display: block; flex: 1; padding: 12px; border-radius: 6px; font-weight: bold;}
    .btn-back:hover { background: #95a5a6; }

    /* Trạng thái thông báo */
    .status-alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: bold; }
    .status-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    .status-wrong { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
  </style>
</head>
<body>

<div class="container">
  <?php if ($has_submitted): ?>
      <?php if ($is_correct_prev): ?>
          <div class="status-alert status-success">✅ Bạn đã làm ĐÚNG bài tập này!</div>
      <?php else: ?>
          <div class="status-alert status-wrong">❌ Lần trước bạn làm chưa đúng. Hãy thử lại nhé!</div>
      <?php endif; ?>
  <?php endif; ?>

  <h2>🧮 Bài tập: <?php echo htmlspecialchars($exercise["lesson_title"]); ?></h2>
  
  <h3>❓ Câu hỏi:</h3>
  <div class="question-box">
    <?php echo nl2br(htmlspecialchars($exercise["question"])); ?>
  </div>

  <?php 
    // Kiểm tra ảnh có tồn tại không trước khi hiện
    if (!empty($exercise["answer"]) && file_exists($exercise["answer"])): 
  ?>
    <h3>🖼 Hình ảnh gợi ý:</h3>
    <div class="img-box">
        <img src="<?php echo htmlspecialchars($exercise["answer"]); ?>" alt="Hình bài tập">
    </div>
  <?php endif; ?>

  <form method="POST" action="submit_exercise.php">
    <input type="hidden" name="exercise_id" value="<?php echo $exercise_id; ?>">
    
    <label>✏️ Nhập đáp án của bạn:</label>
    <input type="text" name="answer_text" 
           placeholder="Nhập câu trả lời..." 
           value="<?php echo htmlspecialchars($old_answer); ?>" 
           required>
    
    <div class="btn-group">
        <a href="list_exercises.php?lesson_id=<?php echo $lesson_id; ?>" class="btn-back">⬅ Quay lại thư mục</a>
        
        <button type="submit" class="btn-submit">📤 Nộp bài</button>
    </div>
  </form>

</div>
</body>
</html>
<?php include("include/footer.html"); ?>