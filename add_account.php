<?php
$db = new SQLite3('database/account_master.db');
$lastUidResult = $db->querySingle("SELECT uid FROM account ORDER BY id DESC LIMIT 1");
$nextUid = is_numeric($lastUidResult) ? $lastUidResult + 1 : 30001;
$duplicateError = '';
$photoPreview = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $uid = $_POST['uid'];
    $name = $_POST['name'];
    $father = $_POST['father'];
    $address = $_POST['address'];
    $mobile = $_POST['mobile'];
    $country = $_POST['country'];
    $state = $_POST['state'];
    $city = $_POST['city'];
    $gmail = $_POST['gmail'];

    $check = $db->prepare("SELECT COUNT(*) as count FROM account WHERE uid = :uid");
    $check->bindValue(':uid', $uid, SQLITE3_TEXT);
    $result = $check->execute()->fetchArray(SQLITE3_ASSOC);

    if ($result['count'] > 0) {
        $duplicateError = "❌ UID <b>$uid</b> already exists.";
    } else {
        $photo_tmp = $_FILES['photo']['tmp_name'];
        $photo_ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo_name = $uid . '.' . strtolower($photo_ext);
        $upload_path = 'uploads/' . $photo_name;
        move_uploaded_file($photo_tmp, $upload_path);

        $stmt = $db->prepare("INSERT INTO account (uid, name, father_name, address, mobile, country, state, city, gmail, photo)
                              VALUES (:uid, :name, :father, :address, :mobile, :country, :state, :city, :gmail, :photo)");
        $stmt->bindValue(':uid', $uid, SQLITE3_TEXT);
        $stmt->bindValue(':name', $name, SQLITE3_TEXT);
        $stmt->bindValue(':father', $father, SQLITE3_TEXT);
        $stmt->bindValue(':address', $address, SQLITE3_TEXT);
        $stmt->bindValue(':mobile', $mobile, SQLITE3_TEXT);
        $stmt->bindValue(':country', $country, SQLITE3_TEXT);
        $stmt->bindValue(':state', $state, SQLITE3_TEXT);
        $stmt->bindValue(':city', $city, SQLITE3_TEXT);
        $stmt->bindValue(':gmail', $gmail, SQLITE3_TEXT);
        $stmt->bindValue(':photo', $photo_name, SQLITE3_TEXT);

        if ($stmt->execute()) {
            echo "<p style='color:green; text-align:center;'>✅ Account added successfully!</p>";
            $photoPreview = $upload_path;
			//header("location:" ,$_SERVER['PHP_SELF']);
			//exit();
			echo "Account added successfully. Redirecting...";
    echo '<script>setTimeout(() => { window.location.href = "add_account.php"; }, 2000);</script>';
    exit();
        } 
		
		else {
            echo "<p style='color:red; text-align:center;'>❌ Failed to add account.</p>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Account Entry</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f4f6fa;
            padding: 20px;
        }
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
        .container {
            max-width: 960px;
            background: #fff;
            margin: auto;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 0 8px rgba(0,0,0,0.05);
        }
        h2 {
            text-align: center;
            color: #004aad;
            margin-bottom: 25px;
        }
        .row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        .field {
            flex: 1;
            min-width: 200px;
        }
        label {
            display: block;
            margin-bottom: 4px;
            font-weight: 500;
        }
        input, select {
            width: 100%;
            padding: 6px 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
        }
        input[readonly] {
            background-color: #f0f0f0;
        }
        .field.wide { flex: 2; }
        .photo-section {
            margin-top: 20px;
            text-align: center;
        }
        .photo-preview {
            width: 105px;
            height: 135px;
            border: 1px solid #ccc;
            margin-top: 8px;
            object-fit: cover;
            border-radius: 4px;
        }
        .buttons {
            margin-top: 20px;
            text-align: center;
        }
        button {
            padding: 8px 20px;
            margin: 5px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
        }
        .btn-submit { background: #004aad; color: #fff; }
        .btn-reset { background: #ccc; }
        .error {
            color: red;
            text-align: center;
            margin-bottom: 10px;
            font-weight: 500;
        }
    </style>
</head>
<body>

<!-- 🔝 Topbar with Home and Logout -->
<div class="topbar">
    <div class="left"><a href="welcome.php">🏠 Home</a></div>
    <div class="right"><a href="logout.php">🔒 Logout</a></div>
</div>

<div class="container">
    <form method="post" enctype="multipart/form-data" >
        <h2>📝 Add New Account</h2>

        <?php if ($duplicateError): ?>
            <div class="error"><?= $duplicateError ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="field"><label>ID</label><input type="text" value="Auto" readonly></div>
            <div class="field"><label>UID</label><input type="text" name="uid" value="<?= $nextUid ?>" readonly></div>
            <div class="field"><label>Name</label><input type="text" name="name" maxlength="50" required></div>
            <div class="field"><label>Father's Name</label><input type="text" name="father" maxlength="50" required></div>
            <div class="field wide"><label>Address</label><input type="text" name="address" maxlength="100" required></div>
            <div class="field"><label>Mobile</label><input type="text" name="mobile" maxlength="10" required></div>
            <div class="field"><label>Country</label><input type="text" name="country" maxlength="30" required></div>
            <div class="field"><label>State</label><input type="text" name="state" maxlength="30" required></div>
            <div class="field"><label>City</label><input type="text" name="city" maxlength="30" required></div>
            <div class="field wide"><label>Gmail</label><input type="email" name="gmail" maxlength="60" required></div>
        </div>

        <div class="photo-section">
            <label>Upload Photo (Passport size)</label>
            <input type="file" name="photo" accept="image/*" required onchange="previewImage(event)">
            <div><img id="preview" class="photo-preview" src="<?= $photoPreview ?: 'https://via.placeholder.com/105x135?text=Photo' ?>"></div>
        </div>

        <div class="buttons">
            <button type="submit" class="btn-submit">➕ Add</button>
            <button type="reset" class="btn-reset">🔄 Reset</button>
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