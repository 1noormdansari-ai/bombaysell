<!DOCTYPE html>
<html lang="hi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>कंपनी डैशबोर्ड</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', sans-serif;
    }

    body {
      background-color: #f4f6f8;
    }

    .topbar {
      background-color: #1565c0;
      color: white;
      padding: 10px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
    }

    .topbar .title {
      font-size: 18px;
      font-weight: bold;
    }

    .topbar .time {
      font-size: 16px;
    }

    .topbar .logout {
      background-color: #e53935;
      color: white;
      padding: 6px 12px;
      border-radius: 5px;
      text-decoration: none;
      font-size: 14px;
    }

    .menu-bar {
      background-color: #1976d2;
      display: flex;
      justify-content: center;
      gap: 15px;
      padding: 10px;
      flex-wrap: wrap;
    }

    .menu-bar a {
      color: white;
      text-decoration: none;
      font-weight: 500;
      padding: 8px 14px;
      border-radius: 6px;
      background-color: #1565c0;
      transition: background 0.3s;
    }

    .menu-bar a:hover {
      background-color: #0d47a1;
    }

    .content {
      max-width: 1200px;
      margin: 20px auto;
      background-color: white;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }

    footer {
      text-align: center;
      padding: 12px;
      font-size: 14px;
      background-color: #e0e0e0;
      margin-top: 30px;
    }

    @media (max-width: 768px) {
      .topbar, .menu-bar {
        flex-direction: column;
        align-items: center;
      }

      .menu-bar a {
        width: 100%;
        text-align: center;
      }
    }
  </style>
</head>
<body>

  <div class="topbar">
    <div class="title">🧿 Main Panel</div>
    <div class="time" id="clock">समय लोड हो रहा है...</div>
    <a href="logout.php" class="logout">🔓 लॉगआउट</a>
  </div>

  <div class="menu-bar">
  <a href="testpro.php">Main Pannel</a>
  <a href="product_search.php">🔍 Search Product</a>
  <a href="save_productmaster.php">🛒 Add Product</a>
    <a href="save_company.php">🏢Add Company</a>
    <a href="save_vendor.php">🤝 Add Vendor</a>
    <a href="save_item.php">📦Add Items</a>
    <a href="voucher1.php">📦Add Voucher</a>
	 <a href="payment.php">📦Payment Voucher</a>
    
  </div>

  <div class="content">
    <h2 style="margin-bottom: 10px;">👋 स्वागत है, यहाँ आपका कंपनी डैशबोर्ड होगा</h2>
    <p style="color: gray;">यहां पर आप कंपनी से संबंधित सभी चीजें मैनेज कर सकते हैं।</p>
  </div>

  <footer>
    © 2025 नूर टेक्नोलॉजीज़. सभी अधिकार सुरक्षित हैं।
  </footer>

  <script>
    function updateClock() {
      const now = new Date();
      document.getElementById("clock").innerText = now.toLocaleTimeString('hi-IN');
    }
    setInterval(updateClock, 1000);
    updateClock();
  </script>
</body>
</html>