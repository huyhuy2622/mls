<?php
session_start();
include("database.php");
include("include/header.php");

// Kiểm tra đăng nhập
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION["role"];
$user_id = $_SESSION["user_id"];
?>

<h2>📚 Học tập</h2>

<div class="tabs">
  <button onclick="openTab('baihoc')" class="tab-btn active">📘 Bài học</button>
  <button onclick="openTab('baitap')" class="tab-btn">🧮 Bài tập</button>
  <button onclick="openTab('trochoi')" class="tab-btn">🎮 Trò chơi</button>
</div>
<br>

<div id="baihoc" class="tab-content" style="display:block;">
  
  <input type="text" id="searchLesson" class="search-input" onkeyup="filterItems('searchLesson', 'baihoc')" placeholder="🔍 Tìm kiếm bài học...">

  <?php if ($role == 'giaovien' || $role == 'admin'): ?>
  <div class="action-bar">
    <a href="add_lesson.php"><button>➕ Thêm bài giảng</button></a>
  </div>
  <?php endif; ?>

  <div class="list-container">
      <?php
      if ($role == 'tre') {
          $sql = "
              SELECT l.*, s.status, s.progress, 
                     (SELECT AVG(score) 
                      FROM exercise_submissions es 
                      JOIN exercises e ON es.exercise_id = e.id 
                      WHERE es.user_id = ? AND e.lesson_id = l.id) as avg_score
              FROM lessons l
              LEFT JOIN studies s ON s.lesson_id = l.id AND s.user_id = ?
              ORDER BY l.id DESC
          ";
          $stmt = $conn->prepare($sql);
          $stmt->bind_param("ii", $user_id, $user_id);
      } else {
          $sql = "SELECT * FROM lessons ORDER BY id DESC";
          $stmt = $conn->prepare($sql);
      }

      $stmt->execute();
      $result = $stmt->get_result();

      if ($result->num_rows > 0):
        while ($l = $result->fetch_assoc()):
          $lesson_id = $l['id'];
      ?>
        <div class="card item-card">
          <h3 class="item-title">📘 <?php echo htmlspecialchars($l['title']); ?></h3>
          <p><?php echo nl2br(htmlspecialchars($l['description'])); ?></p>
          <small>👩‍🏫 Người tạo: <?php echo htmlspecialchars($l['created_by']); ?> | 📅 <?php echo $l['created_at']; ?></small><br>

          <?php if ($role == 'tre'): ?>
            <?php
              $status = $l['status'] ?? 'chua_hoc';
              $progress = $l['progress'] ?? 0;
              $avg_score = $l['avg_score'] ?? 0;
            ?>

            <div class="progress-info">
              <p>📊 <b>Trạng thái:</b>
                <?php
                  $status_labels = [
                      'chua_hoc' => "<span style='color:gray;'>Chưa học</span>",
                      'dang_hoc' => "<span style='color:orange;'>Đang học</span>",
                      'hoan_thanh' => "<span style='color:green;'>Hoàn thành</span>"
                  ];
                  echo $status_labels[$status] ?? "Không xác định";
                ?>
              </p>

              <p>📈 Tiến độ: <?php echo $progress; ?>%  
                 | ⭐ <b>Điểm trung bình:</b> <?php echo round($avg_score * 10, 1); ?>/10
              </p>

              <?php if ($status == 'chua_hoc'): ?>
                <a href="join_study.php?lesson_id=<?php echo $lesson_id; ?>">
                  <button class="join-btn">🚀 Tham gia bài học</button>
                </a>
              <?php elseif ($status == 'dang_hoc'): ?>
                <a href="view_lesson.php?id=<?php echo $lesson_id; ?>"><button>▶️ Vào bài học</button></a>
                <a href="complete_study.php?lesson_id=<?php echo $lesson_id; ?>">
                  <button class="done-btn">✅ Hoàn thành</button>
                </a>
              <?php elseif ($status == 'hoan_thanh'): ?>
                <a href="view_lesson.php?id=<?php echo $lesson_id; ?>"><button>📖 Xem lại bài</button></a>
              <?php endif; ?>
            </div>

          <?php elseif($role == 'phuhuynh'): ?>
            <a href="view_lesson.php?id=<?php echo $lesson_id; ?>"><button>▶️ Xem bài giảng</button></a>
          <?php else: ?>
            <a href="view_lesson.php?id=<?php echo $lesson_id; ?>"><button>▶️ Xem bài giảng</button></a>
            <a href="delete_lesson.php?id=<?php echo $lesson_id; ?>" 
               onclick="return confirm('Xóa bài giảng này và toàn bộ dữ liệu liên quan?')">
              <button class="delete-btn">❌ Xóa</button>
            </a>
          <?php endif; ?>
        </div>
      <?php endwhile; else: ?>
        <p>📭 Chưa có bài học nào.</p>
      <?php endif; ?>
  </div>
</div>


<div id="baitap" class="tab-content" style="display:none;">
  
  <input type="text" id="searchFolder" class="search-input" onkeyup="filterItems('searchFolder', 'baitap')" placeholder="🔍 Tìm kiếm chủ đề bài tập...">

  <div class="list-container">
      <?php
      $sql_folders = "
          SELECT l.id, l.title, COUNT(e.id) as total_exercises 
          FROM lessons l 
          LEFT JOIN exercises e ON l.id = e.lesson_id 
          GROUP BY l.id, l.title 
          ORDER BY l.id DESC
      ";
      
      $folders = $conn->query($sql_folders);

      if ($folders && $folders->num_rows > 0):
        while ($f = $folders->fetch_assoc()):
      ?>
        <div class="card folder-card item-card" onclick="window.location='list_exercises.php?lesson_id=<?php echo $f['id']; ?>'">
          <div style="display: flex; align-items: center; justify-content: space-between;">
              <div style="display: flex; align-items: center;">
                <span style="font-size: 30px; margin-right: 15px;">📁</span>
                <div>
                    <h3 class="item-title" style="margin: 0;"><?php echo htmlspecialchars($f['title']); ?></h3>
                    <small style="color: gray;">🔢 <?php echo $f['total_exercises']; ?> bài tập</small>
                </div>
              </div>
              <span style="font-weight: bold; color: #ccc; font-size: 20px;">➔</span>
          </div>
        </div>
      <?php endwhile; else: ?>
        <p>📭 Chưa có bài học nào.</p>
      <?php endif; ?>
  </div>
</div>
<!-- TAB TRÒ CHƠI -->
<div id="trochoi" class="tab-content" style="display:none;">
    <h3>🎮 Khu vực giải trí</h3>
    <p class="text-gray-600 mb-4">Vừa học vừa chơi để rèn luyện trí não!</p>
    
    <div class="list-container">
        <!-- Game Card: Forbidden Treasure -->
        <div class="card item-card" style="border-left: 5px solid #eab308; background-color: #fffbeb;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 200px;">
                    <h3 class="item-title" style="color: #854d0e;">🏆 Kho Báu Trí Tuệ</h3>
                    <p style="margin: 5px 0;"><strong>Thể loại:</strong> Phiêu lưu, Trắc nghiệm</p>
                    <p style="color: #555; font-size: 0.9em;">
                        Di chuyển khéo léo trong hầm ngục tối, trả lời đúng các câu hỏi Toán/Tiếng Việt để thu thập kim cương và tìm đường thoát!
                    </p>
                </div>
                <div style="margin-left: 15px;">
                    <a href="game1.php">
                        <button class="join-btn" style="background-color: #eab308; color: black; font-weight: bold; font-size: 1.1em; padding: 10px 20px; border: 2px solid #ca8a04;">
                            ▶️ CHƠI NGAY
                        </button>
                    </a>
                </div>
             </div> <!-- HIỂN THỊ ĐIỂM CAO NHẤT GAME 1 -->
            <div style="margin-top: 15px; padding-top: 10px; border-top: 1px dashed #ccc; font-size: 0.9em;">
                <?php
                if (isset($user_id) && $user_id > 0 && isset($conn)) {
                    // Lấy điểm cao nhất và cấp độ cao nhất cho Game ID = 1
                    $sql_score1 = "SELECT MAX(score) as max_score, MAX(level) as max_level FROM game_history WHERE user_id = ? AND game_type_id = 1";
                    $stmt1 = $conn->prepare($sql_score1);
                    $stmt1->bind_param("i", $user_id);
                    $stmt1->execute();
                    $res1 = $stmt1->get_result();
                    $data1 = $res1->fetch_assoc();
                    
                    if ($data1 && $data1['max_score'] !== null) {
                        echo "🏅 Thành tích cao nhất: <strong>{$data1['max_score']} điểm</strong> (Cấp độ {$data1['max_level']})";
                    } else {
                        echo "<i>Bạn chưa chơi lần nào. Hãy thử sức ngay!</i>";
                    }
                    $stmt1->close();
                }
                ?>
            </div></div>
        </div>
<!-- Game Card: Flappy Math -->
        <div class="card item-card" style="border-left: 5px solid #3b82f6; background-color: #eff6ff; margin-top: 15px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 200px;">
                    <h3 class="item-title" style="color: #1e40af;">🐦 Flappy Math</h3>
                    <p style="margin: 5px 0;"><strong>Thể loại:</strong> Phản xạ, Trắc nghiệm</p>
                    <p style="color: #555; font-size: 0.9em;">
                        Bay qua các đường ống! Gặp cửa khóa 🔒? Trả lời nhanh câu hỏi để phá hủy nó và bay tiếp!
                    </p>
                </div>
                <div style="margin-left: 15px;">
                    <a href="game2.php">
                        <button class="join-btn" style="background-color: #3b82f6; color: white; font-weight: bold; font-size: 1.1em; padding: 10px 20px; border: 2px solid #1d4ed8;">
                            ▶️ CHƠI NGAY
                        </button>
                    </a>
                </div>
            
              </div>
         <!-- HIỂN THỊ ĐIỂM CAO NHẤT GAME 2 -->
            <div style="margin-top: 15px; padding-top: 10px; border-top: 1px dashed #bfdbfe; font-size: 0.9em;">
                <?php
                if (isset($user_id) && $user_id > 0 && isset($conn)) {
                    // Lấy điểm cao nhất cho Game ID = 2
                    $sql_score2 = "SELECT MAX(score) as max_score FROM game_history WHERE user_id = ? AND game_type_id = 2";
                    $stmt2 = $conn->prepare($sql_score2);
                    $stmt2->bind_param("i", $user_id);
                    $stmt2->execute();
                    $res2 = $stmt2->get_result();
                    $data2 = $res2->fetch_assoc();
                    
                    if ($data2 && $data2['max_score'] !== null) {
                        echo "🏅 Thành tích cao nhất: <strong>{$data2['max_score']} điểm</strong>";
                    } else {
                        echo "<i>Bạn chưa chơi lần nào. Hãy thử sức ngay!</i>";
                    }
                    $stmt2->close();
                }
                ?>
            </div>
        </div>
        <!-- Game 3: Vườn Thú Cưng (ID = 3) -->
        <div class="card item-card" style="border-left: 5px solid #14b8a6; background-color: #f0fdfa; margin-top: 15px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 200px;">
                    <h3 class="item-title" style="color: #0f766e;">🐣 Vườn Thú Cưng</h3>
                    <p style="margin: 5px 0;"><strong>Thể loại:</strong> Nuôi thú ảo (Tamagotchi)</p>
                    <p style="color: #555; font-size: 0.9em;">
                        Nhận nuôi một chú thú cưng dễ thương. Hãy cho ăn, tắm rửa và chơi đùa hằng ngày. Đừng để nó bị đói nhé!
                    </p>
                </div>
                <div style="margin-left: 15px;">
                    <a href="game3.php">
                        <button class="join-btn" style="background-color: #14b8a6; color: white; font-weight: bold; font-size: 1.1em; padding: 10px 20px; border: 2px solid #0d9488;">
                            ▶️ VÀO CHUỒNG
                        </button>
                    </a>
                </div>
            </div>
            
            <!-- Trạng thái thú cưng -->
            <div style="margin-top: 15px; padding-top: 10px; border-top: 1px dashed #99f6e4; font-size: 0.9em;">
                <?php
                if (isset($user_id) && $user_id > 0 && isset($conn)) {
                    $sql_pet = "SELECT hunger, happiness FROM user_pets WHERE user_id = ?";
                    $stmt_pet = $conn->prepare($sql_pet);
                    $stmt_pet->bind_param("i", $user_id);
                    $stmt_pet->execute();
                    $res_pet = $stmt_pet->get_result();
                    $pet = $res_pet->fetch_assoc();
                    
                    if ($pet) {
                        echo "<span style='color: #0f766e;'>Tình trạng: 🍗 Đói {$pet['hunger']}% | 😀 Vui {$pet['happiness']}%</span>";
                        if($pet['hunger'] < 30) echo " <b style='color:red;'>(Đang rất đói!)</b>";
                    } else {
                        echo "<i>Bạn chưa có thú cưng. Nhận nuôi ngay!</i>";
                    }
                    $stmt_pet->close();
                }
                ?>
            </div>
        </div>
        <!-- Placeholder cho game khác -->
        <p style="margin-top: 20px; color: gray; text-align: center;">🚀 Sắp có thêm nhiều trò chơi mới...</p>
    </div>
</div>


 

<style>
  .tabs { margin-top: 15px; }
  .tab-btn { background: #eee; border: none; padding: 8px 16px; cursor: pointer;
             border-radius: 8px; margin-right: 5px; font-weight: bold; }
  .tab-btn.active { background: purple; color: white; }

  .card { border: 1px solid #ccc; padding: 15px; margin: 10px 0;
          border-radius: 8px; background: #fafafa; }
  
  /* CSS THANH TÌM KIẾM */
  .search-input {
      width: 100%;
      padding: 10px;
      margin-bottom: 15px;
      border: 1px solid #ccc;
      border-radius: 6px;
      box-sizing: border-box; /* Đảm bảo padding không làm vỡ layout */
      font-size: 14px;
  }
  .search-input:focus {
      outline: none;
      border-color: purple;
      box-shadow: 0 0 5px rgba(128, 0, 128, 0.2);
  }

  /* Folder style */
  .folder-card { cursor: pointer; transition: 0.2s; }
  .folder-card:hover { background: #fff; border-color: purple; }

  .progress-info { background: #fff; padding: 10px; border-radius: 6px; margin-top: 8px; }
  .join-btn { background: dodgerblue; color: white; border: none; padding: 6px 12px;
              border-radius: 6px; cursor: pointer; }
  .done-btn { background: green; color: white; border: none; padding: 6px 12px;
              border-radius: 6px; cursor: pointer; }
  .delete-btn { background: crimson; color: white; border: none; padding: 4px 10px;
                border-radius: 5px; cursor: pointer; }
  .delete-btn:hover { background: darkred; }
</style>

<script>
// Hàm lọc danh sách (Search)
function filterItems(inputId, tabId) {
    var input, filter, tabContent, cards, title, i, txtValue;
    input = document.getElementById(inputId);
    filter = input.value.toUpperCase(); // Chuyển chữ hoa để tìm không phân biệt hoa thường
    tabContent = document.getElementById(tabId);
    
    // Lấy tất cả các thẻ card trong tab hiện tại
    cards = tabContent.getElementsByClassName("item-card");
    
    for (i = 0; i < cards.length; i++) {
        // Tìm thẻ tiêu đề (h3) có class 'item-title'
        title = cards[i].getElementsByClassName("item-title")[0];
        if (title) {
            txtValue = title.textContent || title.innerText;
            // Nếu tìm thấy từ khóa
            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                cards[i].style.display = ""; // Hiện
            } else {
                cards[i].style.display = "none"; // Ẩn
            }
        }       
    }
}

function openTab(tabName) {
  document.querySelectorAll('.tab-content').forEach(div => div.style.display = 'none');
  document.getElementById(tabName).style.display = 'block';
  document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
  event.currentTarget.classList.add('active');
}
</script>

<?php include("include/footer.html"); ?>