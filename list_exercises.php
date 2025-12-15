<?php
session_start();
include("database.php");
include("include/header.php");

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// 2. Kiểm tra ID bài học
if (!isset($_GET['lesson_id'])) {
    header("Location: study.php");
    exit;
}

$lesson_id = intval($_GET['lesson_id']);
$role = $_SESSION['role'] ?? 'tre';
$user_id = $_SESSION['user_id'];

// 3. Lấy thông tin bài học
$stmt = $conn->prepare("SELECT title FROM lessons WHERE id = ?");
$stmt->bind_param("i", $lesson_id);
$stmt->execute();
$lesson = $stmt->get_result()->fetch_assoc();
$lesson_title = $lesson ? $lesson['title'] : "Bài học không tồn tại";

// 4. Lấy danh sách bài tập (Kèm trạng thái)
if ($role == 'tre') {
    $sql_ex = "
        SELECT e.*, 
               (SELECT is_correct FROM exercise_submissions es WHERE es.exercise_id = e.id AND es.user_id = ? ORDER BY id DESC LIMIT 1) as status
        FROM exercises e 
        WHERE e.lesson_id = ? 
        ORDER BY e.id ASC
    ";
    $stmt_ex = $conn->prepare($sql_ex);
    $stmt_ex->bind_param("ii", $user_id, $lesson_id);
} else {
    $sql_ex = "SELECT * FROM exercises WHERE lesson_id = ? ORDER BY id ASC";
    $stmt_ex = $conn->prepare($sql_ex);
    $stmt_ex->bind_param("i", $lesson_id);
}

$stmt_ex->execute();
$exercises = $stmt_ex->get_result();
?>

<h2>📂 Bài tập: <?php echo htmlspecialchars($lesson_title); ?></h2>

<div class="action-bar" style="margin-bottom: 20px;">
    <a href="study.php"><button class="back-btn">⬅ Quay lại thư mục</button></a>
    
    <?php if ($role == 'giaovien' || $role == 'admin'): ?>
        <a href="add_exercise.php?pre_lesson=<?php echo $lesson_id; ?>">
            <button class="add-btn">➕ Thêm bài tập</button>
        </a>
    <?php endif; ?>
</div>

<div class="exercise-list">
    <?php if ($exercises->num_rows > 0): ?>
        <?php while ($ex = $exercises->fetch_assoc()): ?>
            <div class="card">
                <h3>🧮 Câu số <?php echo $ex['id']; ?></h3>
                
                <p>❓ <?php echo htmlspecialchars($ex['question']); ?></p>

                <?php if ($role == 'tre' && isset($ex['status'])): ?>
                    <div class="progress-info" style="margin-bottom: 10px; background: #fff; padding: 8px; border:1px solid #eee;">
                        <b>Trạng thái:</b> 
                        <?php if ($ex['status'] == 1): ?>
                            <span style='color:green; font-weight:bold;'>✅ Đã làm đúng</span>
                        <?php elseif ($ex['status'] === 0): ?>
                            <span style='color:orange; font-weight:bold;'>❌ Làm sai</span>
                        <?php else: ?>
                            <span style='color:gray;'>Chưa làm</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="btn-group">
                    <a href="view_exercise.php?id=<?php echo $ex['id']; ?>">
                        <?php 
                        if ($role == 'tre' && isset($ex['status']) && $ex['status'] == 1) {
                           
                            echo '<button class="done-btn">🔎 Xem lại</button>';
                        } else {
                            
                            echo '<button class="join-btn">✏️ Làm bài</button>';
                        }
                        ?>
                    </a>

                    <?php if ($role == 'giaovien' || $role == 'admin'): ?>
                        <a href="delete_exercise.php?id=<?php echo $ex['id']; ?>" onclick="return confirm('Xóa bài tập này?')">
                            <button class="delete-btn">❌ Xóa</button>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>📭 Thư mục này chưa có bài tập nào.</p>
    <?php endif; ?>
</div>

<style>

  .card { 
      border: 1px solid #ccc; 
      padding: 15px; 
      margin: 10px 0;
      border-radius: 8px; 
      background: #fafafa; 
  }

  button { 
      cursor: pointer; 
      padding: 8px 16px; 
      border-radius: 6px; 
      border: none; 
      font-weight: 500; 
      margin-top: 5px; 
      color: white;
  }

  
  .add-btn { background: #6c5ce7; color: white; } 
  .join-btn { background: dodgerblue; color: white; } 
  .done-btn { background: green; color: white; } 
  .delete-btn { background: crimson; color: white; }
  
  .back-btn { background: gray; color: white; }
  
  .delete-btn:hover { background: darkred; }
  .add-btn:hover { background: #5e2b97; }
  .back-btn:hover { background: #333; }

  /* Style phụ trợ */
  h3 { margin-top: 0; color: #333; }
  .btn-group { margin-top: 10px; }
  .progress-info { border-radius: 6px; }
</style>

<?php include("include/footer.html"); ?>