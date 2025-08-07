<?php
$db = new SQLite3('database/account_master.db');

// Get ID from query
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo "<p style='text-align:center;color:red;'>Invalid ID!</p>";
    exit;
}

// Get account details
$stmt = $db->prepare("SELECT id, uid, name FROM account WHERE id = :id");
$stmt->bindValue(':id', $id, SQLITE3_INTEGER);
$account = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

if (!$account) {
    echo "<p style='text-align:center;color:red;'>Account not found!</p>";
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = $_POST['uid'];  // ✅ UID को hidden input से लिया गया

    $uploadDir = '/var/www/html/myproject/uploads/';
    $photoDeleted = false;

    $extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    foreach ($extensions as $ext) {
        $photoPath = $uploadDir . $uid . '.' . $ext;
        if (file_exists($photoPath)) {
            unlink($photoPath);  // ✅ फोटो डिलीट हो जाएगा
            $photoDeleted = true;
            break;
        }
    }

    // Delete the account from database
    $deleteStmt = $db->prepare("DELETE FROM account WHERE id = :id");
    $deleteStmt->bindValue(':id', $id, SQLITE3_INTEGER);
   if ($deleteStmt->execute()) {
    echo "<p style='text-align:center;color:green;font-size:18px;'>✅ Account and Photo deleted successfully.</p>";
    echo '<script>
        setTimeout(() => {
            if (window.opener && !window.opener.closed) {
                window.opener.location.reload();  // पेरेंट पेज रीलोड होगा
            }
            window.close();  // पापा विंडो बंद होगा
        }, 1000);
    </script>';
    exit;
}
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Delete Account</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- मोबाइल के लिए जरूरी -->
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #fff;
            padding: 30px;
            margin: 0;
        }

        .box {
            max-width: 500px;
            height: 500px;
            margin: auto;
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
            background: #f9f9f9;
            text-align: center;
            box-sizing: border-box;
        }

        .box img {
            width: 100px;
            height: 100px;
            border-radius: 5px;
            object-fit: cover;
        }

        h2 {
            color: #cc0000;
            font-size: 24px;
            margin: 15px 0;
        }

        .info {
            font-size: 16px;
            margin-bottom: 20px;
        }
        .info p{
            font-size: 20px;
            font-weight: 600;
            margin: 12px 0;
        }

        .btn {
            padding: 8px 18px;
            font-size: 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin: 6px 6px 0 8px;
            min-width: 110px;
        }

        .btn-cancel {
            background: #6666cc;
            color: white;
        }

        .btn-delete {
            background: #cc0000;
            color: white;
        }

        /* मोबाइल के लिए responsive adjustments */
        @media only screen and (max-width: 600px) {
            body {
                padding: 15px;
            }
            .box {
                max-width: 100%;
                padding: 15px;
                margin: 10px;
            }
            h2 {
                font-size: 20px;
            }
            .info {
                font-size: 14px;
            }
            .btn {
                width: 100%;
                font-size: 16px;
                padding: 14px 0;
                margin: 8px 0 0 0;
                min-width: auto;
            }
            .btn-cancel {
                margin-top: 12px;
            }
        }
    </style>
</head>
<body>

<audio autoplay>
    <source src="sound/error3.mp3" type="audio/mpeg">
</audio>

<div class="box">
    <img src="uploads/<?= htmlspecialchars($account['uid']) ?>.jpg" alt="User Photo"><br><br>
    <h2>⚠️ Confirm Delete</h2>
    <div class="info">
        <p><strong>UID:</strong> <?= htmlspecialchars($account['uid']) ?></p>
        <p><strong>Name:</strong> <?= htmlspecialchars($account['name']) ?></p>
    </div>
    <form method="post">
        <!-- ✅ Hidden UID field for file deletion -->
        <input type="hidden" name="uid" value="<?= htmlspecialchars($account['uid']) ?>">
        <button type="submit" class="btn btn-delete">Sure , 🗑️ This Account</button>
        <button type="button" class="btn btn-cancel" onclick="window.close();">❌Cancel</button>
    </form>
</div>

</body>
</html>