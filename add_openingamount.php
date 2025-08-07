<?php
date_default_timezone_set('Asia/Riyadh'); // या 'Asia/Kolkata' या जो भी आपका सही टाइमज़ोन हो


$db = new SQLite3('database/account_master.db');
$ledgerDb = new SQLite3('database/ledger.db');



$uid2 = $_GET['uid2'] ?? '';

// ✨ फंक्शन: यूजर डेटा
function fetchAccount($db, $uid) {
    $uid = trim($uid);
    if ($uid === '') return [null, null, ''];
    $stmt = $db->prepare("SELECT * FROM account WHERE uid = :uid");
    $stmt->bindValue(':uid', $uid, SQLITE3_TEXT);
    $result = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    if ($result) {
        return [$result, 'uploads/' . $result['photo'] . '?v=' . time(), ''];
    } else {
        return [null, null, "❌ UID $uid not found!"];
    }
}

// ✨ फंक्शन: बैलेंस निकालना
function fetchAvailableAmount($ledgerDb, $uid) {
    $stmt = $ledgerDb->prepare("
        SELECT 
            IFNULL(SUM(CASE WHEN credit_uid = :uid THEN amount ELSE 0 END), 0) as total_credit,
            IFNULL(SUM(CASE WHEN debit_uid = :uid THEN amount ELSE 0 END), 0) as total_debit,
            IFNULL(SUM(CASE WHEN credit_uid = :uid THEN add_rs ELSE 0 END), 0) as total_add
        FROM journal
    ");
    $stmt->bindValue(':uid', $uid, SQLITE3_TEXT);
    $res = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    return $res['total_credit'] + $res['total_add'] - $res['total_debit'];
}

function getNextVoucherNumber($ledgerDb) {
    $query = $ledgerDb->query("SELECT MAX(CAST(voucher_no AS INTEGER)) as max_voucher FROM journal");
    $row = $query->fetchArray(SQLITE3_ASSOC);
    return ($row && $row['max_voucher']) ? ($row['max_voucher'] + 1) : 5001;
}

// ✨ अगर फॉर्म सबमिट हुआ है (POST से)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_amount'])) {
    $uid = $_POST['uid'];
    $voucher = $_POST['voucher'];
    $addamount = $_POST['addamount'];
    $narration = $_POST['narration'];
    $datetime = $_POST['datetime'];
	$name = $_POST['name'];
	$txn = $_POST['txn'];
	$time = $_POST['time'];

    $stmt = $ledgerDb->prepare("INSERT INTO journal (credit_uid, amount, add_rs, narration, date_time, voucher_no, credit_name, txn_open, time)
                                VALUES (:uid, :amount, :addrs, :narration, :datetime, :voucher, :name, :txn, :time)");
    $stmt->bindValue(':uid', $uid, SQLITE3_TEXT);
    
    $stmt->bindValue(':addrs', $addamount, SQLITE3_FLOAT);
    $stmt->bindValue(':narration', $narration, SQLITE3_TEXT);
    $stmt->bindValue(':datetime', $datetime, SQLITE3_TEXT);
    $stmt->bindValue(':voucher', $voucher, SQLITE3_TEXT);
	$stmt->bindValue(':name', $name, SQLITE3_TEXT);
	$stmt->bindValue(':txn', $txn, SQLITE3_TEXT);
	$stmt->bindValue(':time', $time, SQLITE3_TEXT);

    if ($stmt->execute()) {
        echo "<p style='color:green; text-align:center;'>✅ Amount added successfully!</p>";
        echo '<script>
            setTimeout(() => {
                window.location.href = "add_openingamount.php";}, 2000);
        </script>';
        exit;
    } else {
        echo "<p style='color:red; text-align:center;'>❌ Failed to add amount.</p>";
    }
}

list($result2, $photo2, $error2) = fetchAccount($db, $uid2);
if ($result2) {
    $result2['available_amount'] = fetchAvailableAmount($ledgerDb, $uid2);
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dual Account View</title>
    <style>
        /* आपका पहले वाला CSS यहाँ जैसा था वैसा ही रख सकते हैं */
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f2f4f8;
            margin: 0;
            padding: 20px;
        }
        .dual-container {
            display: flex;
            justify-content: space-between;
            gap: 20px;
        }
        .container {
            flex: 1;
            background: #fff;
            padding: 10px;
            border-radius: 10px;
            box-shadow: 0 0 6px rgba(0,0,0,0.08);
        }
        .header-bar {
            display: flex;
            width: 100%;
            margin-bottom: 0px;
            margin-top: 0;
            border-radius: 0 0 8px 8px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0,0,0,0.15);
        }
        .header-left, .header-right {
            flex: 1;
            text-align: center;
            padding: 10px 0;
            font-size: 20px;
            font-weight: bold;
            color: white;
        }
        .header-left {
            background-color: #c0392b;
        }
        .header-right {
            background-color: #2e8b57;
        }
        .search-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        .search-bar input {
            
			min-width: 50px;
			max-width: 100px;
            padding: 6px;
            border: 1px solid #aaa;
            border-radius: 6px;
        }
        .search-bar button {
            padding: 6px 12px;
            background: #004aad;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        .photo-preview {
            width: 90px;
            height: 115px;
            border: 1px solid #ccc;
            object-fit: cover;
            border-radius: 4px;
        }
        .form-section {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr;
            gap: 4px;
            width: auto;
        }
        .form-line {
            display: flex;
			
			min-width: 10px
			max-width: 200px;
            flex-direction: column;
            margin-bottom: 6px;
        }
        .form-line label {
			
            font-weight: 500;
            margin-bottom: 2px;
        }
        .form-line input,
        .form-line textarea {
			width:auto;
			padding: 6px 10px;
            font-size: 14px;
            font-weight: 500;
            border: 1px solid #ccc;
            border-radius: 6px;
            background-color: #f9f9f9;
        }
        .form-line input[readonly] {
            background-color: #eee;
            font-size: 14px;
            font-weight: 500;
            color:  #444;
        }
        .full-width {
            grid-column: span 2;
        }
        .error {
            color: red;
            font-weight: 600;
            margin-bottom: 10px;
            text-align: center;
        }
        .dual-container > .container:first-child {
            background-color: #ffe6e6;
        }
        .dual-container > .container:last-child {
            background-color: #e6ffe6;
        }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #004aad;
            padding: 10px 20px;
            border-radius: 8px 8px 0 0;
            margin-bottom: 0px;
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
		
		
    
		  .photo-top-right {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 90px;
            height: 115px;
            object-fit: cover;
            border: 1px solid #000000;
            border-radius: 4px;
        }
        .position-wrapper {
            position: relative;
        }
		
    </style>
</head>
<body>
<div class="topbar">
    <div class="left"><a href="welcome.php">🏠 Home</a></div>
	<div class= "center"><a id="datetime"> Loding...</a></div>
    <div class="right"><a href="logout.php">🔒 Logout</a></div>
</div>

<div class="topbar">
    <div class="header-left">Add Opening Amount</div>
    
</div>
			
    <div class="container position-wrapper">
        <form method="get" class="search-bar">
            <input type="text" name="uid2" maxlength="6" value="<?= htmlspecialchars($uid2) ?>" placeholder="UID" required>
            
            <button type="submit">Search</button>
			 <label>Available Amount:</label>
			 <div class="form-line"><input type="text" value="<?= htmlspecialchars($result2['available_amount'] ?? '') ?>" readonly></div>
			<label>Voucher No:</label><div class="form-line"><input type="text" name="voucher" value="<?= getNextVoucherNumber($ledgerDb) ?>" readonly></div>
			<label for="txn">Txn Type:</label>
			<div class="form-line">
			 <!--form method="post">
<select name="txn" id="txn" required>
  <option value="">-- Choose Type--</option>
  <option value="credit">Take Money</option>
  <option value="debit">Give Money</option>
   <option value="adminadd">Admin Add</option>
   <!--option value="credit" <?= ($txn = 'credit') ? 'selected' : '' ?>required>Take Money</option>
<option value="debit" <?= ($txn = 'debit') ? 'selected' : '' ?>required>Give Money</option>
<option value="admin_add" <?= ($txn = 'admin_add') ? 'selected' : '' ?>required>Admin Add</option>
  </SELECT>
  </form-->
  </div>

	
        </form>


		<?php if ($photo2): ?>
            <img class="photo-top-right" src="<?= htmlspecialchars($photo2) ?>">
        <?php endif; ?>

        <?php if ($error2 && !$result2): ?>
            <div class="error"><?= htmlspecialchars($error2) ?></div>
        <?php endif; ?>
		
		
   <?php if ($result2): ?>
    <form method="post">
        <input type="hidden" name="uid" value="<?= htmlspecialchars($result2['uid']) ?>">
        <input type="hidden" name="voucher" value="<?= getNextVoucherNumber($ledgerDb) ?>">
        <input type="hidden" name="datetime" value="<?= date('Y-m-d') ?>">
		<input type="hidden" name="time" value="<?= date('H:i:s') ?>">
		

        <div class="form-section">
                <div class="form-line"><label>ID</label><input type="text" value="<?= htmlspecialchars($result2['id']) ?>" readonly></div>
                <div class="form-line"><label>UID</label><input type="text" value="<?= htmlspecialchars($result2['uid']) ?>" readonly></div>
                <div class="form-line"><label>Name</label><input type="text" name="name" value="<?= htmlspecialchars($result2['name']) ?>" readonly></div>
                <div class="form-line"><label>Father's Name</label><input type="text" value="<?= htmlspecialchars($result2['father_name']) ?>" readonly></div>
                <div class="form-line"><label>Country</label><input type="text" value="<?= htmlspecialchars($result2['country']) ?>" readonly></div>
                <div class="form-line"><label>State</label><input type="text" value="<?= htmlspecialchars($result2['state']) ?>" readonly></div>
                <div class="form-line"><label>City</label><input type="text" value="<?= htmlspecialchars($result2['city']) ?>" readonly></div>
                <div class="form-line"><label>Gmail</label><input type="email"  value="<?= htmlspecialchars($result2['gmail']) ?>" readonly></div>
                <div class="form-line"><label>Mobile</label><input type="text" value="<?= htmlspecialchars($result2['mobile']) ?>" readonly></div>
                <div class="form-line"><label>Address</label><textarea rows="2" readonly><?= htmlspecialchars($result2['address']) ?></textarea></div>
				<div class="form-line"><label>Narration:</label><textarea name="narration" rows="2" required>Add Rs.</textarea></div>
				<div class="form-line">	<label for="txn">Txn Type:</label>
												<select name="txn" id="txn" required>
								  <option value="">-- Choose Type--</option>
								  <option value="credit">Take Money</option>
								  <option value="debit">Give Money</option>
								   <option value="adminadd">Admin Add</option></select></div>
				
				<div class="search-bar"><label>Add Amount:</label><input type="number" name="addamount" step="0.01" required></div>
				<div class="search-bar"><button type="submit" name="add_amount">➕ Add Amount</button></div>   
	   </div>
	   
    </form>
   <script>
 
    function updateDate() {
      const now = new Date();
	  
      const date = now.toLocaleDateString('en-IN'); // Format: dd/mm/yyyy
	  const time = now.toLocaleTimeString('en-GB'); // 14:05:32 (24h format)
      document.getElementById('datetime').textContent = date + ' | ' + time ;
    }
		 // हर सेकंड पर टाइम अपडेट होता रहेगा
    setInterval(updateDate, 1000);
    updateDate(); // एक बार ही कॉल करनी है क्योंकि टाइम नहीं चाहिए
  </script>

<?php endif; ?>
</body>
</html>
