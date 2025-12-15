<?php
session_start();
include("database.php");
include("include/header.php");

if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION["role"];
$user_id = $_SESSION["user_id"];
?>

<h2>📊 Thống kê học tập</h2>
<br>

<?php

$total_query = $conn->query("SELECT COUNT(*) as total FROM lessons");
$total_row = $total_query->fetch_assoc();
$GLOBAL_TOTAL_LESSONS = $total_row['total'] ?? 0; 



if ($role == 'giaovien' || $role == 'admin') {
    $sql = "SELECT * FROM study_statistics ORDER BY avg_progress DESC";
    $stmt = $conn->prepare($sql);
} 
elseif ($role == 'tre') {
    $sql = "SELECT * FROM study_statistics WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
} 
elseif ($role == 'phuhuynh') {
    echo "<p>👨‍👩‍👧 Chức năng thống kê cho phụ huynh đang được phát triển...</p>";
    include("include/footer.html");
    exit;
}
else {
    die("<p style='color:red;'>Không xác định được vai trò người dùng.</p>");
}

// Thực thi câu lệnh
if (isset($stmt)) {
    $stmt->execute();
    $result = $stmt->get_result();
}
?>

<div class="stats-container">
  <table>
    <thead>
      <tr>
        <th>👤 Học sinh</th>
        <th>📚 Bài học hoàn thành</th> 
        <th>✅ Trạng thái</th>
        <th>📈 Tiến độ chi tiết (%)</th>
        <th>⭐ Điểm trung bình</th>
      </tr>
    </thead>
    <tbody>
      <?php
      if ($result->num_rows > 0):
        while ($row = $result->fetch_assoc()):
            
            // Tính toán số liệu
            $completed = $row['lessons_completed'];
            // Tính phần trăm trên tổng số bài toàn hệ thống (không phải chỉ bài đã tham gia)
            $system_percent = ($GLOBAL_TOTAL_LESSONS > 0) ? round(($completed / $GLOBAL_TOTAL_LESSONS) * 100) : 0;
      ?>
        <tr>
          <td style="font-weight:bold; color:#444;">
              <?php echo htmlspecialchars($row['student_name']); ?>
          </td>
          
          <td style="font-size: 1.1em;">
              <b><?php echo $completed; ?></b> / <span style="color:gray;"><?php echo $GLOBAL_TOTAL_LESSONS; ?></span>
          </td>

          <td>
             <div class="progress-bar-bg">
                 <div class="progress-bar-fill" style="width: <?php echo $system_percent; ?>%;"></div>
             </div>
             <small><?php echo $system_percent; ?>% khóa học</small>
          </td>

          <td>
            <?php echo number_format($row['avg_progress'], 2); ?>%
          </td>

          <td>
            <span style="background: #ffeaa7; padding: 5px 10px; border-radius: 15px; font-weight: bold; color: #d35400;">
                <?php echo number_format($row['avg_score'], 2); ?>/10
            </span>
          </td>
        </tr>
      <?php
        endwhile;
      else:
        echo "<tr><td colspan='5' style='padding:20px; color:gray;'><i>Chưa có dữ liệu học tập nào.</i></td></tr>";
      endif;
      ?>
    </tbody>
  </table>
</div>

<style>
  
  .stats-container {
    margin-top: 20px;
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    max-width: 1000px;
    margin-left: auto; margin-right: auto;
  }
  
  table { width: 100%; border-collapse: collapse; margin-top: 10px; }
  
  th, td { padding: 15px; text-align: center; border-bottom: 1px solid #eee; }
  th { background-color: #6c5ce7; color: white; border-radius: 4px; }
  tr:last-child td { border-bottom: none; }
  tr:hover { background-color: #f9f0ff; }

  /* CSS cho thanh tiến độ */
  .progress-bar-bg {
      background-color: #dfe6e9;
      border-radius: 10px;
      height: 10px;
      width: 100%;
      overflow: hidden;
      margin-bottom: 5px;
  }
  .progress-bar-fill {
      background-color: #00b894;
      height: 100%;
      border-radius: 10px;
  }
</style>

<?php include("include/footer.html"); ?>