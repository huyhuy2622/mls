<?php
include("database.php");
$time =date_default_timezone_set('Asia/Ho_Chi_Minh');

$message = "";

$time = date_default_timezone_set('Asia/Ho_Chi_Minh'); 
if (isset($_GET['token'])) { $token = $_GET['token']; 
  $stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ? AND expire_at > $time"); $stmt->bind_param("s", $token); 
  $stmt->execute(); $result = $stmt->get_result(); if ($result->num_rows > 0) { $reset = $result->fetch_assoc(); 
    $email = $reset['email'];

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $newPass = password_hash($_POST["new_password"], PASSWORD_DEFAULT);

            $update = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
            $update->bind_param("ss", $newPass, $email);
            $update->execute();

           
            $conn->query("DELETE FROM password_resets WHERE email = '$email'");

            echo "<script>
                    alert('✅ Mật khẩu đã được cập nhật thành công! Hãy đăng nhập lại.');
                    window.location.href = 'login.php';
                  </script>";
            exit;
        }
    } else {
        $message = "<p class='error'>❌ Link đặt lại mật khẩu không hợp lệ hoặc đã hết hạn!</p>";
    }
} else {
    $message = "<p class='error'>❌ Thiếu mã token!</p>";
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đặt lại mật khẩu |  Learning System</title>

</head>
<body>
  <h1><a href="home.php" class="home-link"> Learning System</a></h1>
  <div class="login-container">
    <div class="login-box">
      <h2>🔒 Đặt lại mật khẩu</h2>

      <?php if (!empty($message)) echo $message; ?>

      <?php if (empty($message)): ?>
      <form method="POST">
        <input type="password" name="new_password" placeholder="🔑 Nhập mật khẩu mới" required>
        <button type="submit" class="login-btn">Cập nhật mật khẩu</button>
      </form>
      <?php endif; ?>

      <div class="extra-links">
        <p><a href="login.php">⬅ Quay lại đăng nhập</a></p>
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
.error {
  background: #ffebee;
  color: #c62828;
  border-left: 4px solid #e53935;
  padding: 10px;
  border-radius: 8px;
  margin-bottom: 15px;
  text-align: left;
}

.success {
  background: #e8f5e9;
  color: #2e7d32;
  border-left: 4px solid #43a047;
  padding: 10px;
  border-radius: 8px;
  margin-bottom: 15px;
  text-align: left;
}

.login-box h2 {
  color: #6a1b9a;
  margin-bottom: 20px;
}

.login-box input[type="password"] {
  width: 90%;
  padding: 10px;
  margin-top: 8px;
  border: 1px solid #ccc;
  border-radius: 8px;
  font-size: 15px;
}

.login-box input:focus {
  border-color: #7b1fa2;
  outline: none;
  box-shadow: 0 0 5px rgba(123, 31, 162, 0.3);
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