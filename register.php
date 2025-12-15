<?php
session_start();
include("database.php");


if (isset($_SESSION["user_id"])) {
  header("Location: home.php");
  exit;
}


function checkUserExists($conn, $username, $email) {
  $sql = "SELECT * FROM users WHERE username = ? OR email = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ss", $username, $email);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
      $user = $result->fetch_assoc();
      if ($user['username'] === $username) {
          return "username"; 
      } elseif ($user['email'] === $email) {
          return "email"; 
      }
  }
  return false; 
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $username = trim($_POST["username"]);
  $email = trim($_POST["email"]);
  $password = password_hash($_POST["password"], PASSWORD_DEFAULT);
  $role = $_POST["role"];

  $check = checkUserExists($conn, $username, $email);

  if ($check === "username") {
      $message = "❌ Tên đăng nhập đã tồn tại, vui lòng chọn tên khác.";
  } elseif ($check === "email") {
      $message = "❌ Email đã được sử dụng, vui lòng nhập email khác.";
  } else {
      $sql = "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)";
      $stmt = $conn->prepare($sql);
      $stmt->bind_param("ssss", $username, $email, $password, $role);

      if ($stmt->execute()) {
          echo "<script>
                  alert('🎉 Đăng ký thành công! Bạn có thể đăng nhập ngay.');
                  window.location.href = 'login.php';
                </script>";
          exit;
      } else {
          $message = "❌ Lỗi khi đăng ký: " . $stmt->error;
      }
  }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đăng ký | Learning System</title>
  
</head>
<body>
  <h1><a href="home.php" class="home-link"> Learning System</a></h1>

  <div class="login-container">
    <div class="login-box">
      <h2>📝 Tạo tài khoản mới</h2>

      <?php if (!empty($message)): ?>
        <p class="error-msg"><?php echo $message; ?></p>
      <?php endif; ?>

      <form method="POST">
        <input type="text" name="username" placeholder="👤 Tên đăng nhập" required>
        <input type="email" name="email" placeholder="📧 Email" required>
        <input type="password" name="password" placeholder="🔒 Mật khẩu" required>

        <div class="role-select">
          <label><input type="radio" name="role" value="tre" required> 👶 Trẻ</label>
          <label><input type="radio" name="role" value="phuhuynh"> 👨‍👩‍👧 Phụ huynh</label>
          <label><input type="radio" name="role" value="giaovien"> 👩‍🏫 Giáo viên</label>
        </div>

        <button type="submit" class="login-btn">Đăng ký</button>
      </form>

      <div class="extra-links">
        <p>Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a></p>
      </div>
    </div>
  </div>

  <?php include("include/footer.html"); ?>
</body>
</html>
<style>
.home-link {
  color: black;              
  text-decoration: none;     
}

.home-link:hover {
  color: black;              
  text-decoration: none;     
}

  body {
  font-family: Arial, sans-serif;
  background: #f8f5ff;
  margin: 30px;
}

.login-container {
  display: flex;
  justify-content: center;
  align-items: center;
  height: 85vh;
}

.login-box {
  background: white;
  padding: 40px;
  border-radius: 16px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
  width: 400px;
  text-align: center;
}

h2 {
  color: #6a1b9a;
  margin-bottom: 20px;
}

input {
  width: 90%;
  padding: 10px;
  margin: 8px 0;
  border: 1px solid #ccc;
  border-radius: 8px;
  font-size: 15px;
}

input:focus {
  border-color: #7b1fa2;
  outline: none;
  box-shadow: 0 0 5px rgba(123, 31, 162, 0.3);
}

.login-btn {
  width: 95%;
  background: #7b1fa2;
  color: white;
  border: none;
  padding: 10px;
  border-radius: 8px;
  font-size: 16px;
  cursor: pointer;
  transition: 0.2s;
}

.login-btn:hover {
  background: #5e35b1;
}

.error-msg {
  background: #ffe6e6;
  color: #b71c1c;
  border-left: 4px solid #d32f2f;
  padding: 10px;
  border-radius: 8px;
  margin-bottom: 15px;
}

.role-select label {
  display: inline-flex;
  align-items: center;
  justify-content: flex-start;
  gap: 4px;       
  font-size: 15px;
  margin-bottom: 5px;
}

.role-select input[type="radio"] {
  margin-right: 6px;          
  transform: scale(1.1);     
}


.extra-links {
  margin-top: 15px;
  font-size: 14px;
}

.extra-links a {
  color: #6a1b9a;
  text-decoration: none;
  font-weight: bold;
}

.extra-links a:hover {
  text-decoration: underline;
}

</style>