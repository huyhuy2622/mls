<?php
session_start();
include("database.php");

// Nếu người dùng đã đăng nhập → quay lại trang chủ
if (isset($_SESSION["user_id"])) {
  header("Location: home.php");
  exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $username = trim($_POST["username"]);
  $password = trim($_POST["password"]);

  $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
  $stmt->bind_param("s", $username);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user["password"])) {
      // ✅ Gán session
      $_SESSION["user_id"] = $user["id"];
      $_SESSION["username"] = $user["username"];
      $_SESSION["role"] = $user["role"];

      echo "<script>
       
        window.location.href = 'home.php';
      </script>";
      exit;
    } else {
      $message = "❌ Sai mật khẩu, vui lòng thử lại.";
    }
  } else {
    $message = "❌ Không tìm thấy tài khoản này.";
  }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đăng nhập |  Learning System</title>
  
</head>
<body>
<h1><a href="home.php" class="home-link"> Learning System</a></h1>



  <div class="login-container">
    <div class="login-box">
      <h2>🔐 Đăng nhập vào hệ thống</h2>

      <?php if (!empty($message)): ?>
        <p class="error-msg"><?php echo $message; ?></p>
      <?php endif; ?>

      <form method="POST">
        <input type="text" name="username" placeholder="👤 Tên đăng nhập" required>
        <input type="password" name="password" placeholder="🔒 Mật khẩu" required>
        <button type="submit" class="login-btn">Đăng nhập</button>
      </form>

      <div class="extra-links">
        <p>Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a></p>
        <p><a href="forgot_password.php">Quên mật khẩu?</a></p>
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