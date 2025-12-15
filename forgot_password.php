<?php
include("database.php");
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php'; 

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];

    $check = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $token = bin2hex(random_bytes(32));
        $expire = date("Y-m-d H:i:s", time() + 3600);

        $conn->query("DELETE FROM password_resets WHERE email = '$email'");
        $insert = $conn->prepare("INSERT INTO password_resets (email, token, expire_at) VALUES (?, ?, ?)");
        $insert->bind_param("sss", $email, $token, $expire);
        $insert->execute();

        $resetLink = "http://localhost/mls/reset_password.php?token=$token";
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'thanh24101@gmail.com';
            $mail->Password = 'honp ktif mger cnmo'; 
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('thanh24101@gmail.com', 'Math Learning System');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = "Đặt lại mật khẩu";
            $mail->Body = "Nhấn vào liên kết sau để đặt lại mật khẩu:<br><a href='$resetLink'>$resetLink</a>";

            $mail->send();
            $message = "<p class='success'>✅ Email khôi phục đã được gửi đến <b>$email</b>.</p>";
        } catch (Exception $e) {
            $message = "<p class='error'>❌ Không thể gửi email: {$mail->ErrorInfo}</p>";
        }
    } else {
        $message = "<p class='error'>❌ Không tìm thấy email này trong hệ thống!</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Quên mật khẩu | Learning System</title>

</head>
<body>
  
<h1><a href="home.php" class="home-link"> Learning System</a></h1>
  <div class="login-container">
    <div class="login-box">
      <h2>🔑 Quên mật khẩu</h2>
      <p>Nhập email đã đăng ký, chúng tôi sẽ gửi cho bạn liên kết đặt lại mật khẩu.</p>

      <?php if (!empty($message)) echo $message; ?>

      <form method="POST">
        <input type="email" name="email" placeholder="📧 Nhập email của bạn" required>
        <button type="submit" class="login-btn">Gửi yêu cầu</button>
      </form>

      <div class="extra-links">
        <p><a href="login.php">⬅ Quay lại đăng nhập</a></p>
      </div>
    </div>
  </div>

  <?php include("include/footer.html"); ?>
</body>
</html>
<style>


.success {
  background: #e8f5e9;
  color: #2e7d32;
  border-left: 4px solid #43a047;
  padding: 10px;
  border-radius: 8px;
  margin-bottom: 15px;
}

.error {
  background: #ffebee;
  color: #c62828;
  border-left: 4px solid #e53935;
  padding: 10px;
  border-radius: 8px;
  margin-bottom: 15px;
}

.login-box p {
  color: #555;
  font-size: 14px;
  margin-bottom: 15px;
}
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