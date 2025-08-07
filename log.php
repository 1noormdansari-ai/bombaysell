<?php
session_start();
if (isset($_SESSION['User'])) {
    header("Location: welcome.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="hi">
<head>
  <meta charset="UTF-8">
  <title>Login Page</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <style>
    * {
      box-sizing: border-box;
      font-family: "Segoe UI", sans-serif;
    }

    body {
      margin: 0;
      padding: 0;
      background: linear-gradient(135deg, #2196f3, #1a237e);
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
    }

    .login-container {
      background: #fff;
      padding: 30px 20px;
      border-radius: 16px;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
      width: 100%;
      max-width: 400px;
    }

    h2 {
      text-align: center;
      color: #1a237e;
      margin-bottom: 20px;
    }

    form {
      display: flex;
      flex-direction: column;
    }

    label {
      margin-bottom: 6px;
      font-weight: bold;
      color: #333;
    }

    input[type="text"],
    input[type="password"] {
      padding: 10px;
      border-radius: 6px;
      border: 1px solid #ccc;
      margin-bottom: 20px;
      font-size: 16px;
      width: 100%;
    }

    .password-group {
      position: relative;
      display: flex;
      align-items: center;
    }

    .password-group input {
      flex: 1;
    }

    .toggle-password {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      font-size: 18px;
      user-select: none;
    }

    .password-hint {
      font-size: 12px;
      color: #555;
      margin-top: -12px;
      margin-bottom: 16px;
      display: block;
    }

    button {
      padding: 10px;
      margin: 6px 0;
      border: none;
      border-radius: 6px;
      font-size: 16px;
      cursor: pointer;
      transition: 0.3s ease;
    }

    .submit-btn {
      background-color: #4caf50;
      color: white;
    }

    .submit-btn:hover {
      background-color: #45a049;
    }

    .reset-btn {
      background-color: #f44336;
      color: white;
    }

    .reset-btn:hover {
      background-color: #e53935;
    }

    .guest-btn {
      background-color: #2196f3;
      color: white;
    }

    .guest-btn:hover {
      background-color: #1e88e5;
    }

    .error-msg {
      color: red;
      text-align: center;
      margin-bottom: 10px;
    }

    @media (max-width: 500px) {
      .login-container {
        padding: 20px 15px;
      }

      input[type="text"],
      input[type="password"] {
        font-size: 14px;
      }

      button {
        font-size: 14px;
      }
    }
  </style>
</head>
<body>
  <div class="login-container">
    <h2>🔐 लॉगिन फॉर्म</h2>

    <?php
    if (isset($_GET['error'])) {
        echo "<div class='error-msg'>".$_GET['error']."</div>";
    }
    ?>

    <form method="POST" action="verify.php">
      <label>👤 उपयोगकर्ता नाम:</label>
      <input type="text" name="username" required>

      <label>🔑 पासवर्ड:</label>
      <div class="password-group">
        <input type="password" name="Password" id="password" required>
        <span class="toggle-password" onclick="togglePassword()">👁️</span>
      </div>
      <small class="password-hint">👁️ पासवर्ड देखने के लिए आइकन पर क्लिक करें</small>

      <button type="submit" class="submit-btn">✅ लॉगिन</button>
      <button type="reset" class="reset-btn">🔄 रिसेट</button>
      <button type="button" class="guest-btn" onclick="window.location.href='index.html'">👥 गेस्ट के रूप में प्रवेश</button>
    </form>
  </div>

  <script>
    function togglePassword() {
      const passwordInput = document.getElementById("password");
      passwordInput.type = passwordInput.type === "password" ? "text" : "password";
    }
  </script>
</body>
</html>