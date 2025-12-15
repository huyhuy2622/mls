<?php
session_start();
include("database.php");


if (!isset($_SESSION["role"]) || !in_array($_SESSION["role"], ["giaovien", "admin"])) {
    header("Location: login.php"); 
    exit;
}


$lessons = $conn->query("SELECT id, title FROM lessons ORDER BY id DESC");


$pre_lesson_id = isset($_GET['pre_lesson']) ? intval($_GET['pre_lesson']) : 0;

$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $lesson_id = $_POST["lesson_id"];
    $question = trim($_POST["question"]);
    $correct_answer = trim($_POST["correct_answer"]);
    $type = "text"; 
    $answer_path = NULL;

  
    if (isset($_FILES["answer_file"]) && $_FILES["answer_file"]["error"] == 0) {
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        $file_name = $_FILES["answer_file"]["name"];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (in_array($file_ext, $allowed_ext) && $_FILES["answer_file"]["size"] <= 5 * 1024 * 1024) {
            $upload_dir = "uploads/exercises/";
            if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

            $new_file_name = uniqid("img_") . "." . $file_ext;
            $target_file = $upload_dir . $new_file_name;

            if (move_uploaded_file($_FILES["answer_file"]["tmp_name"], $target_file)) {
                $answer_path = $target_file;
                $type = "hinh_anh";
            }
        } else {
            $msg = "<p class='error'>❌ Ảnh không hợp lệ hoặc quá lớn (>5MB)!</p>";
        }
    }

   
    if (empty($msg)) {

        $sql = "INSERT INTO exercises (lesson_id, type, question, answer, correct_answer, created_at) VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issss", $lesson_id, $type, $question, $answer_path, $correct_answer);
        
        if ($stmt->execute()) {
            
            $redirect_url = ($pre_lesson_id > 0) ? "list_exercises.php?lesson_id=$pre_lesson_id" : "study.php";
            
            echo "<script>
                alert('✅ Thêm bài tập thành công!'); 
                window.location='$redirect_url';
            </script>";
            exit;
        } else {
            $msg = "<p class='error'>❌ Lỗi Database: " . $stmt->error . "</p>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>➕ Thêm bài tập</title>
  <style>
    body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; margin: 0; padding: 20px; }
    .container {
      background: #fff; padding: 30px; border-radius: 15px;
      max-width: 600px; margin: 20px auto;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    h2 { color: #6c5ce7; text-align: center; margin-top: 0; }
    
    label { font-weight: 600; display: block; margin-top: 15px; color: #333; }
    select, input[type="text"], textarea, input[type="file"] {
      width: 100%; padding: 10px; margin-top: 8px;
      border: 1px solid #ccc; border-radius: 8px; box-sizing: border-box;
    }
    
    .btn-group { margin-top: 25px; display: flex; gap: 10px; }
    button { flex: 1; padding: 12px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; }
    .btn-save { background: #6c5ce7; color: white; }
    .btn-save:hover { background: #5e4cc4; }
    
    .btn-back { background: #b2bec3; color: #2d3436; text-decoration: none; text-align: center; display: block; flex: 1; padding: 12px; border-radius: 8px; font-weight: bold; }
    .error { color: red; background: #ffeaa7; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 10px;}
  </style>
</head>
<body>

<div class="container">
  <h2>➕ Thêm bài tập mới</h2>
  
  <?php if ($msg) echo $msg; ?>

  <form method="POST" enctype="multipart/form-data">
    <label>📘 Chọn bài giảng:</label>
    <select name="lesson_id" required>
      <option value="">-- Chọn bài giảng --</option>
      <?php 
      if ($lessons->num_rows > 0) {
          while($l = $lessons->fetch_assoc()) {
              
              $selected = ($l['id'] == $pre_lesson_id) ? 'selected' : '';
              echo "<option value='{$l['id']}' $selected>{$l['title']}</option>";
          }
      }
      ?>
    </select>

    <label>📝 Câu hỏi / Yêu cầu:</label>
    <textarea name="question" rows="3" placeholder="Nhập nội dung câu hỏi..." required></textarea>

    <label>🖼 Ảnh minh họa (Không bắt buộc):</label>
    <input type="file" name="answer_file" accept="image/*">

    <label>✏️ Đáp án đúng:</label>
    <input type="text" name="correct_answer" placeholder="Nhập đáp án chính xác..." required>

    <div class="btn-group">
      <?php 
      
        $back_link = ($pre_lesson_id > 0) ? "list_exercises.php?lesson_id=$pre_lesson_id" : "study.php";
      ?>
      <a href="<?php echo $back_link; ?>" class="btn-back">⬅ Quay lại</a>
      
      <button type="submit" class="btn-save">💾 Lưu bài tập</button>
    </div>
  </form>
</div>

</body>
</html>