<?php include("include/header.php"); 
include("database.php");?>

<?php
// Lấy danh sách 3 game mới nhất từ bảng game_types
$games = null;
try {
    // Sử dụng try-catch để tránh lỗi nếu bảng game_types chưa tồn tại
    $games = $conn->query("SELECT * FROM game_types ORDER BY id DESC LIMIT 3");
} catch (Exception $e) {
    // Xử lý lỗi im lặng hoặc ghi log
}

// Lấy danh sách 4 bài học mới nhất
$lessons = $conn->query("
  SELECT * FROM lessons
  ORDER BY id DESC
  LIMIT 4
");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Trang chủ - Learning System</title>
</head>
<body>

<!-- ================= HERO SECTION ================= -->
<section class="hero">
  <div class="hero-text">
    <h2>Chào mừng đến với Learning System</h2>
    <p>Khám phá, học hỏi và vui chơi cùng hàng trăm bài học và trò chơi tương tác miễn phí.</p>
    <a href="study.php" class="btn">Bắt đầu học ngay 🚀</a>
  </div>
  <img src="https://cdn-icons-png.flaticon.com/512/4727/4727261.png" alt="Learning" class="hero-img">
</section>

<!-- ================= GAME SECTION (MỚI THÊM) ================= -->
<section class="games">
  <h2>🎮 Trò chơi mới nhất</h2>
  <div class="game-grid">
    <?php if ($games && $games->num_rows > 0): ?>
      <?php while ($g = $games->fetch_assoc()): ?>
        <?php 
            // Cấu hình hình ảnh và mô tả dựa trên ID game (vì database hiện tại chưa có cột ảnh)
            $img = "https://cdn-icons-png.flaticon.com/512/808/808439.png"; // Ảnh mặc định
            $link = "#";
            $desc = "Trò chơi thú vị giúp rèn luyện trí tuệ.";
            
            // Tùy chỉnh cho từng game cụ thể
            if($g['id'] == 1) { // Kho Báu
                $img = "image1.png";
                $link = "game1.php";
                $desc = "Di chuyển trong hầm ngục tối, trả lời câu hỏi để thu thập kim cương.";
            } elseif ($g['id'] == 2) { // Flappy
                $img = "image.png";
                $link = "game2.php";
                $desc = "Bay qua các đường ống! Gặp cửa khóa? Trả lời nhanh để phá hủy nó!";
            }elseif ($g['id'] == 3) { // Flappy
                $img = "image3.png";
                $link = "game3.php";
                $desc = "Thú cưng tới chơi!!! Trả lời câu hỏi để tương tác với thú cưng.";
            }
        ?>
        <div class="game-card">
          <img src="<?php echo $img; ?>" alt="<?php echo htmlspecialchars($g['name']); ?>">
          <div class="info">
            <h3><?php echo htmlspecialchars($g['name']); ?></h3>
            <p style="font-size: 0.9em; color: #666; margin-bottom: 10px;"><?php echo $desc; ?></p>
            <a href="<?php echo $link; ?>" class="play-btn">▶️ Chơi ngay</a>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p>🚀 Đang cập nhật trò chơi mới...</p>
    <?php endif; ?>
  </div>
</section>

<!-- ================= LESSON SECTION ================= -->
<section class="lessons">
  <h2>📘 Bài giảng mới nhất</h2>
  <div class="lesson-grid">
    <?php if ($lessons->num_rows > 0): ?>
      <?php while ($l = $lessons->fetch_assoc()): ?>
        <div class="lesson-card">
          <img src="https://cdn-icons-png.flaticon.com/512/2729/2729007.png" alt="Lesson">
          <div class="info">
            <h3><?php echo htmlspecialchars($l['title']); ?></h3>
            <p><?php echo htmlspecialchars(substr($l['description'], 0, 70)) . '...'; ?></p>
            <a href="view_lesson.php?id=<?php echo $l['id']; ?>" class="view-btn">📖 Xem bài học</a>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p>Chưa có bài giảng nào.</p>
    <?php endif; ?>
  </div>
</section>
</body>
</html>

<Style>
    
body {
  font-family: "Poppins", Arial, sans-serif;
  background: #fafafa;
  color: #222;
}

.hero {
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 60px;
  background: linear-gradient(135deg, #f8f1ff, #f0e6ff);
}
.hero-text {
  max-width: 500px;
  text-align: left;
}
.hero-text h2 {
  font-size: 30px;
  color: #432b7a;
}
.hero-text p {
  color: #555;
  margin: 10px 0 20px;
}
.btn {
  display: inline-block;
  background: #7a3cff;
  color: white;
  padding: 10px 20px;
  border-radius: 8px;
  text-decoration: none;
  font-weight: bold;
}
.btn:hover {
  background: #5e2bbd;
}
.hero-img {
  width: 250px;
  margin-left: 60px;
}

/* ================= GAME SECTION ================= */
.games {
  padding: 50px 60px;
  text-align: center;
  background: #fff; /* Nền trắng cho nổi bật khác với bài học */
}
.games h2 {
  color: #432b7a;
  margin-bottom: 30px;
}
.game-grid {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 30px;
}
.game-card {
  width: 260px;
  background: white;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  overflow: hidden;
  transition: 0.3s;
  border: 1px solid #eee;
}
.game-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 8px 16px rgba(0,0,0,0.15);
}
.game-card img {
  width: 100%;
  height: 150px;
  object-fit: contain; /* Dùng contain để icon game không bị cắt */
  padding: 20px;
  background: #f9f9f9;
}
.game-card .info {
  padding: 15px;
  text-align: left;
}
.game-card h3 {
    margin-top: 0;
    margin-bottom: 5px;
    font-size: 1.1em;
    color: #333;
}
.play-btn {
  display: inline-block;
  background: #7a3cff;
  color: white;
  padding: 8px 16px;
  border-radius: 6px;
  text-decoration: none;
  font-weight: bold;
  font-size: 0.9em;
  margin-top: 5px;
}
.play-btn:hover {
  background: #5e2bbd;
}

/* ================= LESSON SECTION ================= */
.lessons {
  background: #f9f9ff;
  padding: 60px;
  text-align: center;
}
.lesson-grid {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 30px;
}
.lesson-card {
  width: 260px;
  background: white;
  border-radius: 12px;
  box-shadow: 0 3px 10px rgba(0,0,0,0.1);
  overflow: hidden;
  transition: 0.3s;
}
.lesson-card:hover {
  transform: translateY(-6px);
}
.lesson-card img {
  width: 100%;
  height: 150px;
  object-fit: cover;
}
.lesson-card .info {
  padding: 15px;
}
.view-btn {
  display: inline-block;
  background: #4caf50;
  color: white;
  padding: 6px 12px;
  border-radius: 6px;
  text-decoration: none;
  font-weight: bold;
}
.view-btn:hover {
  background: #3a8c3d;
}
</Style>

<?php include("include/footer.html"); ?>