<?php 
$ver = time(); 
$db = new SQLite3('database/account_master.db');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id === 0) {
    echo "<p style='color:red;text-align:center;'>Invalid ID!</p>";
    exit();
}

// पहले डेटा लोड करें
$stmt = $db->prepare("SELECT * FROM account WHERE id = :id");
$stmt->bindValue(':id', $id, SQLITE3_INTEGER);
$result = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
if (!$result) {
    echo "<p style='color:red;text-align:center;'>Account not found!</p>";
    exit();
}

$photoPreview = 'uploads/' . $result['photo'] . '?v=' . time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = $_POST['name'];
    $father  = $_POST['father'];
    $address = $_POST['address'];
    $mobile  = $_POST['mobile'];
    $country = $_POST['country'];
    $state   = $_POST['state'];
    $city    = $_POST['city'];
    $gmail   = $_POST['gmail'];
    $uid     = $result['uid'];

    // नया फोटो अपलोड करे या पुराना रखे
    if (!empty($_FILES['photo']['tmp_name'])) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photoName = $uid . '.' . strtolower($ext);
        move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $photoName);
    } else {
        $photoName = $result['photo'];
    }

    // अपडेट करें
    $stmt = $db->prepare("
        UPDATE account 
        SET name = :name, father_name = :father, address = :address,
            mobile = :mobile, country = :country, state = :state, city = :city,
            gmail = :gmail, photo = :photo
        WHERE id = :id
    ");
    foreach ([':name'=>$name, ':father'=>$father, ':address'=>$address, ':mobile'=>$mobile, 
              ':country'=>$country, ':state'=>$state, ':city'=>$city, ':gmail'=>$gmail, 
              ':photo'=>$photoName, ':id'=>$id] as $k => $v) {
        $stmt->bindValue($k, $v, SQLITE3_TEXT);
    }

    if ($stmt->execute()) {
        echo "<div style='text-align:center;color:green;font-size:18px;'>
                ✅ Updated Successfully<br><b>ID: {$id}, Name: {$name}</b>
              </div>";
        echo '<script>
                setTimeout(() => {
                    window.location.href = "list_account.php";
                }, 2000);
              </script>';
        exit();
    } else {
        echo "<p style='text-align:center;color:red;'>❌ Update failed</p>";
    }
}

$ver?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Account</title>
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
        input, textarea { width: 100%; padding: 6px 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }
        input[readonly] { background-color: #eee; }
        .photo-section { margin-top: 20px; text-align: center; }
        .photo-preview { width: 105px; height: 135px; border: 1px solid #ccc; margin-top: 8px; object-fit: cover; border-radius: 4px; }
        .buttons { text-align: center; margin-top: 20px; }
        button { padding: 8px 20px; margin: 5px; font-size:15px; border:none; border-radius:6px; cursor:pointer; }
        .btn-submit { background: #004aad; color: #fff; }
        .btn-reset { background: #ccc; }
    </style>
</head>
<body>
<!-- 🔝 Topbar with Home and Logout -->
<div class="topbar">
    <div class="left"><a href="welcome.php">🏠 Home</a></div>
    <div class="right"><a href="logout.php">🔒 Logout</a></div>
</div>

<div class="container">
    <form method="post" enctype="multipart/form-data">
        <h2>✏️ Edit Account</h2>
        <div class="row">
            <div class="field"><label>ID</label><input type="text" value="<?= htmlspecialchars($result['id']) ?>" readonly></div>
            <div class="field"><label>UID</label><input type="text" value="<?= htmlspecialchars($result['uid']) ?>" readonly></div>
            <div class="field"><label>Name</label><input type="text" name="name" value="<?= htmlspecialchars($result['name']) ?>" required></div>
            <div class="field"><label>Father's Name</label><input type="text" name="father" value="<?= htmlspecialchars($result['father_name']) ?>" required></div>
            <div class="field wide"><label>Address</label><textarea name="address"><?= htmlspecialchars($result['address']) ?></textarea></div>
            <div class="field"><label>Mobile</label><input type="text" name="mobile" value="<?= htmlspecialchars($result['mobile']) ?>" required></div>
            <div class="field"><label>Country</label><input type="text" name="country" value="<?= htmlspecialchars($result['country']) ?>" required></div>
            <div class="field"><label>State</label><input type="text" name="state" value="<?= htmlspecialchars($result['state']) ?>" required></div>
            <div class="field"><label>City</label><input type="text" name="city" value="<?= htmlspecialchars($result['city']) ?>" required></div>
            <div class="field wide"><label>Gmail</label><input type="email" name="gmail" value="<?= htmlspecialchars($result['gmail']) ?>" required></div>
        </div>
        <div class="photo-section">
            <label>Upload New Photo (Optional)</label>
            <input type="file" name="photo" accept="image/*" onchange="previewImage(event)">
            <div><img id="preview" class="photo-preview" src="<?= htmlspecialchars($photoPreview) ?>"></div>
        </div>
        <div class="buttons">
            <button type="submit" class="btn-submit">🔄 Update</button>
        </div>
    </form>
</div>

<script>
function previewImage(event) {
    const preview = document.getElementById('preview');
    preview.src = URL.createObjectURL(event.target.files[0]);
}
</script>
</body>
</html>