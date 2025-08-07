<?php
$db = new SQLite3('database/account_master.db');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id === 0) {
    echo "<p style='color:red;text-align:center;'>Invalid ID!</p>";
    exit();
}

// Load data
$stmt = $db->prepare("SELECT * FROM account WHERE id = :id");
$stmt->bindValue(':id', $id, SQLITE3_INTEGER);
$result = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
if (!$result) {
    echo "<p style='color:red;text-align:center;'>Account not found!</p>";
    exit();
}

$photoPreview = 'uploads/' . $result['photo'] . '?v=' . time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mobile = $_POST['mobile'];
    $gmail  = $_POST['gmail'];

    $stmt = $db->prepare("UPDATE account SET mobile = :mobile, gmail = :gmail WHERE id = :id");
    $stmt->bindValue(':mobile', $mobile, SQLITE3_TEXT);
    $stmt->bindValue(':gmail', $gmail, SQLITE3_TEXT);
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);

    if ($stmt->execute()) {
        echo "<div style='text-align:center;color:green;font-size:18px;'>
                ✅ Mobile & Gmail Updated<br><b>ID: {$id}</b>
              </div>";
        echo '<script>
                setTimeout(() => {
                    window.location.href = "view_account.php?id=' . $id . '";
                }, 2000);
              </script>';
        exit();
    } else {
        echo "<p style='text-align:center;color:red;'>❌ Update failed</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>View Account</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6fa; padding: 20px; }
		
		.topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #004aad;
            padding: 10px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .topbar a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            font-size: 16px;
        }
        .topbar a:hover {
            text-decoration: underline;
        }
		
        .container { max-width: 960px; background: #fff; margin: auto; padding: 20px 30px; border-radius: 10px; box-shadow: 0 0 8px rgba(0,0,0,0.05); }
        h2 { text-align: center; color: #004aad; margin-bottom: 25px; }
        .row { display: flex; flex-wrap: wrap; gap: 15px; }
        .field { flex: 1; min-width: 200px; }
        .field.wide { flex: 2; }
        label { display: block; margin-bottom: 4px; font-weight: 500; }
        input, textarea { width: 100%; padding: 6px 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; background-color: #f9f9f9; }
        input[readonly], textarea[readonly] { background-color: #eee; }
        .photo-section { margin-top: 20px; text-align: center; }
        .photo-preview { width: 105px; height: 135px; border: 1px solid #ccc; margin-top: 8px; object-fit: cover; border-radius: 4px; }
        .buttons { text-align: center; margin-top: 20px; }
        button { padding: 8px 20px; margin: 5px; font-size:15px; border:none; border-radius:6px; cursor:pointer; }
        .btn-submit { background: #004aad; color: #fff; }
    </style>
</head>
<body>
<!-- 🔝 Topbar with Home and Logout -->
<div class="topbar">
    <div class="left"><a href="welcome.php">🏠 Home</a></div>
    <div class="right"><a href="logout.php">🔒 Logout</a></div>
</div>

<div class="container">
    <form method="post">
        <h2>👁️ View Account</h2>
        <div class="row">
            <div class="field"><label>ID</label><input type="text" value="<?= htmlspecialchars($result['id']) ?>" readonly></div>
            <div class="field"><label>UID</label><input type="text" value="<?= htmlspecialchars($result['uid']) ?>" readonly></div>
            <div class="field"><label>Name</label><input type="text" value="<?= htmlspecialchars($result['name']) ?>" readonly></div>
            <div class="field"><label>Father's Name</label><input type="text" value="<?= htmlspecialchars($result['father_name']) ?>" readonly></div>
            <div class="field wide"><label>Address</label><textarea readonly><?= htmlspecialchars($result['address']) ?></textarea></div>
            <div class="field"><label>Mobile</label><input type="text" name="mobile" value="<?= htmlspecialchars($result['mobile']) ?>" required></div>
            <div class="field"><label>Country</label><input type="text" value="<?= htmlspecialchars($result['country']) ?>" readonly></div>
            <div class="field"><label>State</label><input type="text" value="<?= htmlspecialchars($result['state']) ?>" readonly></div>
            <div class="field"><label>City</label><input type="text" value="<?= htmlspecialchars($result['city']) ?>" readonly></div>
            <div class="field wide"><label>Gmail</label><input type="email" name="gmail" value="<?= htmlspecialchars($result['gmail']) ?>" required></div>
        </div>
        <div class="photo-section">
            <label>Photo</label>
            <div><img class="photo-preview" src="<?= htmlspecialchars($photoPreview) ?>"></div>
        </div>
        <div class="buttons">
            <button type="submit" class="btn-submit">🔄 Update Mobile & Gmail</button>
        </div>
    </form>
</div>
</body>
</html>