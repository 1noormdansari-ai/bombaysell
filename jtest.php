<?php

$db = new SQLite3('database/account_master.db');
// ledger.db का path — मान लेते हैं 'database_old/ledger.db'
$ledgerDb = new SQLite3('database/ledger.db');

function fetchAccount($db, $uid) {
    $uid = trim($uid);
    if ($uid === '') {
        return [null, null, '']; // खाली UID
    }
    $stmt = $db->prepare("SELECT * FROM account WHERE uid = :uid");
    $stmt->bindValue(':uid', $uid, SQLITE3_TEXT);
    $result = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    if ($result) {
        return [$result, 'uploads/' . $result['photo'] . '?v=' . time(), ''];
    } else {
        return [null, null, "❌ UID {$uid} not found!"];
    }
}

function fetchAvailableAmount($ledgerDb, $uid) {
    $uid = trim($uid);
    if ($uid === '') return 0;

    //  ledger.db में टेबल का नाम "journal" है
    // और कॉलम: credit_uid, debit_uid, amount
    $stmt = $ledgerDb->prepare("
        SELECT 
            IFNULL(SUM(CASE WHEN credit_uid = :uid THEN amount ELSE 0 END), 0) as total_credit,
            IFNULL(SUM(CASE WHEN debit_uid = :uid THEN amount ELSE 0 END), 0) as total_debit,
			IFNULL(SUM(CASE WHEN credit_uid = :uid THEN add_rs ELSE 0 END), 0) as total_add
        FROM journal
    ");
    $stmt->bindValue(':uid', $uid, SQLITE3_TEXT);
    $res = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

    if ($res) {
        return $res['total_credit'] + $res['total_add'] - $res['total_debit'];
    }
    return 0;
}

// GET से UID पढ़ना
$uid1 = $_GET['uid1'] ?? '';
$uid2 = $_GET['uid2'] ?? '';
$available = $_GET['available_amount'] ?? '';
$amount = $_GET['addamount'] ?? '';

$errorMsg = '';
if ($uid1 !== '' && $uid2 !== '' && $uid1 === $uid2) {
    $errorMsg = "❌ UID1 और UID2 एक जैसे नहीं हो सकते!";
    $result1 = null;
    $photo1 = null;
    $error1 = $errorMsg;
    $result2 = null;
    $photo2 = null;
    $error2 = $errorMsg;
	$result3 = null;
	$error3 = $errorMsg;
	
	
//} else {
    //list($result1, $photo1, $error1) = fetchAccount($db, $uid1);
   // if ($result1) {
     //   $result1['available_amount'] = fetchAvailableAmount($ledgerDb, $uid1);
    //}

    //list($result2, $photo2, $error2) = fetchAccount($db, $uid2);
    //if ($result2) {
      //  $result2['available_amount'] = fetchAvailableAmount($ledgerDb, $uid2);
    //}
//}

} elseif (is_numeric($available) && is_numeric($amount) && floatval($available) < floatval($amount)) {
    $error3 = "❌ Insufficient Balance!";
    $result3 = null;
} else {
    list($result1, $photo1, $error1) = fetchAccount($db, $uid1);
    if ($result1) {
        $result1['available_amount'] = fetchAvailableAmount($ledgerDb, $uid1);
    }

    list($result2, $photo2, $error2) = fetchAccount($db, $uid2);
    if ($result2) {
        $result2['available_amount'] = fetchAvailableAmount($ledgerDb, $uid2);
    }

    $error3 = '';  // सब कुछ सही है तो error3 खाली रहेगा
    $result3 = 'ok'; // या कुछ भी ताकि फॉर्म रन करे
}



function getNextVoucherNumber($ledgerDb) {
    $query = $ledgerDb->query("SELECT MAX(CAST(voucher_no AS INTEGER)) as max_voucher FROM journal");
    $row = $query->fetchArray(SQLITE3_ASSOC);
    return ($row && $row['max_voucher']) ? ($row['max_voucher'] + 1) : 5001;
}

// ✨ अगर फॉर्म सबमिट हुआ है (POST से)
//if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_amount'])) {
    //$uid = $_POST['uid'];
    //$voucher = $_POST['voucher'];
   // $addamount = $_POST['addamount'];
    //$narration = $_POST['narration'];
    //$datetime = $_POST['datetime'];
	//$name = $_POST['name'];
	
	

    //$stmt = $ledgerDb->prepare("INSERT INTO journal (credit_uid, amount, narration, date_time, voucher_no, credit_name)
                                //VALUES (:uid, :amount, :narration, :datetime, :voucher, :name)");
   // $stmt->bindValue(':uid', $uid, SQLITE3_TEXT);
   // $stmt->bindValue(':amount', $addamount, SQLITE3_FLOAT);
    
    //$stmt->bindValue(':narration', $narration, SQLITE3_TEXT);
   // $stmt->bindValue(':datetime', $datetime, SQLITE3_TEXT);
   // $stmt->bindValue(':voucher', $voucher, SQLITE3_TEXT);
	//$stmt->bindValue(':name', $name, SQLITE3_TEXT);
	
	 
	

    //if ($stmt->execute()) {
       // echo "<p style='color:green; text-align:center;'>✅ Amount added successfully!</p>";
      //  echo '<script>
          //  setTimeout(() => {
              //  window.location.href = "journalbook.php";}, 2000);
       // </script>';
       // exit;
   // } else {
        //echo "<p style='color:red; text-align:center;'>❌ Failed to add amount.</p>";
   // }
   
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_amount'])) {
    $credit_uid = $_POST['uid'];      // जिसे पैसा मिलेगा
    $credit_name = $_POST['cname'];
    $debit_uid = $_GET['uid1'];       // जिससे पैसा कटेगा
   // $debit_name = $_GET['dname']; // Name hidden field से नहीं आ रहा, fallback

    $voucher = $_POST['voucher'];
    $amount = $_POST['addamount'];
    $narration = $_POST['narration'] ?? 'Transfer';
    $datetime = $_POST['datetime'];
	$debit_name = $_POST['dname'];
	
	

// 🔐 Step 2: बैलेंस से तुलना
$available = $_GET['available_amount'] ?? '';
$amount = $_GET['addamount'] ?? '';

$error3 = '';
$result3 = true;

if ($uid1 !== '' && $uid2 !== '' && $uid1 === $uid2) {
    $errorMsg = "❌ UID1 और UID2 एक जैसे नहीं हो सकते!";
    $result3 = false;
} else {
    list($result1, $photo1, $error1) = fetchAccount($db, $uid1);
    if ($result1) {
        $result1['available_amount'] = fetchAvailableAmount($ledgerDb, $uid1);
    }

    list($result2, $photo2, $error2) = fetchAccount($db, $uid2);
    if ($result2) {
        $result2['available_amount'] = fetchAvailableAmount($ledgerDb, $uid2);
    }

    // POST में चेक
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_amount'])) {
        $available = $_POST['available_amount'] ?? 0;
        $amount = $_POST['addamount'] ?? 0;

        if ((float)$amount > (float)$available) {
            $error3 = "❌ Insufficient Balance!";
            $result3 = false;
        }
    }
}



// GET से Balance पढ़ना



	
	
    // Debit entry (from account)
    $stmt1 = $ledgerDb->prepare("INSERT INTO journal (debit_uid, amount, narration, date_time, voucher_no, debit_name, credit_uid, credit_name)
                                VALUES (:debit_uid, :amount, :narration, :datetime, :voucher, :debit_name, :credit_uid, :credit_name)");
    $stmt1->bindValue(':debit_uid', $debit_uid, SQLITE3_TEXT);
    $stmt1->bindValue(':amount', $amount, SQLITE3_FLOAT);
    $stmt1->bindValue(':narration', $narration, SQLITE3_TEXT);
    $stmt1->bindValue(':datetime', $datetime, SQLITE3_TEXT);
    $stmt1->bindValue(':voucher', $voucher, SQLITE3_TEXT);
    $stmt1->bindValue(':debit_name', $debit_name, SQLITE3_TEXT);
	$stmt1->bindValue(':credit_uid', $credit_uid, SQLITE3_TEXT);
	$stmt1->bindValue(':credit_name', $credit_name, SQLITE3_TEXT);
    // Credit entry (to account)
    //$stmt2 = $ledgerDb->prepare("INSERT INTO journal (credit_uid, amount, narration, date_time, voucher_no, credit_name)
                              //  VALUES (:credit_uid, :amount, :narration, :datetime, :voucher, :credit_name)");
    //$stmt2->bindValue(':credit_uid', $credit_uid, SQLITE3_TEXT);
    //$stmt2->bindValue(':amount', $amount, SQLITE3_FLOAT);
    //$stmt2->bindValue(':narration', $narration, SQLITE3_TEXT);
    //$stmt2->bindValue(':datetime', $datetime, SQLITE3_TEXT);
   // $stmt2->bindValue(':voucher', $voucher, SQLITE3_TEXT);
   // $stmt2->bindValue(':credit_name', $credit_name, SQLITE3_TEXT);

    if ($stmt1->execute() ){ //&& $stmt2->execute()) {
        echo "<p style='color:green; text-align:center;'>✅ Dual Entry Added Successfully!</p>";
        echo '<script>
            setTimeout(() => {
                window.location.href = "journalbook.php";}, 2000);
        </script>';
        exit;
    } else {
        echo "<p style='color:red; text-align:center;'>❌ Failed to add both entries.</p>";
    }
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
            width: 100px;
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
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            width: 100%;
        }
        .form-line {
            display: flex;
            flex-direction: column;
            margin-bottom: 6px;
        }
        .form-line label {
            font-weight: 500;
            margin-bottom: 2px;
        }
        .form-line input,
        .form-line textarea {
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

<div class="header-bar">
    <div class="header-left">🔻 Debit</div>
	<div class="header-right">🔺 Credit</div>
</div>
<div class="topbar">
  <div class="left"> <a class="search-bar">Voucher No :<input type="text" name="voucher" value="<?= getNextVoucherNumber($ledgerDb) ?>" readonly></a></div>
</div>

<?php if ($errorMsg): ?>
    <div class="error"><?= htmlspecialchars($errorMsg) ?></div>
<?php endif; ?>

<div class="dual-container">
    <div class="container position-wrapper">
        <form method="get" class="search-bar">
            <input type="text" name="uid1" maxlength="6" value="<?= htmlspecialchars($uid1) ?>" placeholder="UID" required>
            <input type="hidden" name="uid2" value="<?= htmlspecialchars($uid2) ?>">
            <button type="submit">Search</button>
			<label>Available Amount:</label>
			<div class="form-line">
    <input type="text" value="<?= htmlspecialchars($result1['available_amount'] ?? '') ?>" readonly></div>
        </form>

        <?php if ($photo1): ?>
            <img class="photo-top-right" src="<?= htmlspecialchars($photo1) ?>">
        <?php endif; ?>

        <?php if ($error1 && !$result1): ?>
            <div class="error"><?= htmlspecialchars($error1) ?></div>
        <?php endif; ?>


        <?php if ($result1): ?>
		
        
		
            <div class="form-section">
			<input type="hidden" name="dname" value="<?= htmlspecialchars($result1['name']) ?>">
			<input type="hidden" name="available_amount" value="<?= $result1['available_amount'] ?>">
			
                <div class="form-line"><label>ID</label><input type="text" value="<?= htmlspecialchars($result1['id']) ?>" readonly></div>
                <div class="form-line"><label>UID</label><input type="text" value="<?= htmlspecialchars($result1['uid']) ?>" readonly></div>
                <div class="form-line"><label>Name</label><input type="text" name="dname" value="<?= htmlspecialchars($result1['name']) ?>" readonly></div>
                <div class="form-line"><label>Father's Name</label><input type="text" value="<?= htmlspecialchars($result1['father_name']) ?>" readonly></div>
                <div class="form-line"><label>Country</label><input type="text" value="<?= htmlspecialchars($result1['country']) ?>" readonly></div>
                <div class="form-line"><label>State</label><input type="text" value="<?= htmlspecialchars($result1['state']) ?>" readonly></div>
                <div class="form-line"><label>City</label><input type="text" value="<?= htmlspecialchars($result1['city']) ?>" readonly></div>
                <div class="form-line"><label>Gmail</label><input type="email" value="<?= htmlspecialchars($result1['gmail']) ?>" readonly></div>
                <div class="form-line"><label>Mobile</label><input type="text" value="<?= htmlspecialchars($result1['mobile']) ?>" readonly></div>
                <div class="form-line"><label>Address</label><textarea rows="2" readonly><?= htmlspecialchars($result1['address']) ?></textarea></div>
            <div class="form-line"><label>Narration:</label><textarea name="narration" rows="2" required>Opening Balance</textarea></div>
			
			<div class="form-line">
    
</div>
			</div>
        <?php endif; ?>
    </div>

    <div class="container position-wrapper">
        <form method="get" class="search-bar">
            <input type="text" name="uid2" maxlength="6" value="<?= htmlspecialchars($uid2) ?>" placeholder="UID" required>
            <input type="hidden" name="uid1" value="<?= htmlspecialchars($uid1) ?>">
            <button type="submit">Search</button>
			 <label>Available Amount:</label>
			 <div class="form-line">
    <input type="text" value="<?= htmlspecialchars($result2['available_amount'] ?? '') ?>" readonly></div>
        </form>

        <?php if ($photo2): ?>
            <img class="photo-top-right" src="<?= htmlspecialchars($photo2) ?>">
        <?php endif; ?>

        <?php if ($error2 && !$result2): ?>
            <div class="error"><?= htmlspecialchars($error2) ?></div>
        <?php endif; ?>

        <?php if ($result2): ?>
		 <form method="post"  onsubmit="return checkBalance(event);">
		 
		 
        <input type="hidden" name="uid" value="<?= htmlspecialchars($result2['uid']) ?>">
        <input type="hidden" name="voucher" value="<?= getNextVoucherNumber($ledgerDb) ?>">
        <input type="hidden" name="datetime" value="<?= date('Y-m-d') ?>">
		<input type="hidden" name="dname" value="<?= htmlspecialchars($result1['name']) ?>">
		<input type="hidden" name="available_amount" value="<?= $result1['available_amount'] ?>">
            
			<div class="form-section">
                <div class="form-line"><label>ID</label><input type="text" value="<?= htmlspecialchars($result2['id']) ?>" readonly></div>
                <div class="form-line"><label>UID</label><input type="text" value="<?= htmlspecialchars($result2['uid']) ?>" readonly></div>
                <div class="form-line"><label>Name</label><input type="text" name="cname" value="<?= htmlspecialchars($result2['name']) ?>" readonly></div>
                <div class="form-line"><label>Father's Name</label><input type="text" value="<?= htmlspecialchars($result2['father_name']) ?>" readonly></div>
                <div class="form-line"><label>Country</label><input type="text" value="<?= htmlspecialchars($result2['country']) ?>" readonly></div>
                <div class="form-line"><label>State</label><input type="text" value="<?= htmlspecialchars($result2['state']) ?>" readonly></div>
                <div class="form-line"><label>City</label><input type="text" value="<?= htmlspecialchars($result2['city']) ?>" readonly></div>
                <div class="form-line"><label>Gmail</label><input type="email" value="<?= htmlspecialchars($result2['gmail']) ?>" readonly></div>
                <div class="form-line"><label>Mobile</label><input type="text" value="<?= htmlspecialchars($result2['mobile']) ?>" readonly></div>
                <div class="form-line"><label>Address</label><textarea rows="2" readonly><?= htmlspecialchars($result2['address']) ?></textarea></div>
				<div class="form-line">
   
</div>
            </div>
			
			


<!-- Debug info -->
<pre>
Available: <?= $available ?>  
Amount: <?= $amount ?>  
POSTed: <?= htmlspecialchars($_POST['available_amount'] ?? 'null') ?> / <?= htmlspecialchars($_POST['addamount'] ?? 'null') ?>
</pre>

<!-- Main Form -->
<?php if ($result3): ?>
<form method="post" class="search-bar">
    <input type="hidden" name="available_amount" value="<?= htmlspecialchars($result1['available_amount'] ?? 0) ?>">

    <div class="topbar">
        <div class="left">
            <a>
                <label> Add Amount : </label>
                <input type="number" name="addamount" step="0.01" required>
            </a>
        </div>
    </div>

    <div class="container position-wrapper">
        <div class="search-bar">
            <button type="submit" name="add_amount">Submit Rs.</button>
        </div>
    </div>
</form>
<?php endif; ?>

<!-- Error दिखाओ -->
<?php if ($error3 && !$result3): ?>
    <div class="error" style="color:red;"><?= htmlspecialchars($error3) ?></div>
<?php endif; ?>
			
			<script>
  // 1. Date-Time दिखाने वाला कोड
  function updateDate() {
    const now = new Date();
    const date = now.toLocaleDateString('en-IN'); // Format: dd/mm/yyyy
    const time = now.toLocaleTimeString('en-GB'); // 14:05:32 (24h format)
    document.getElementById('datetime').textContent = date + ' | ' + time;
  }
  setInterval(updateDate, 1000);
  updateDate(); // पहली बार कॉल

  // 2. बैलेंस चेक करने वाला कोड
  function checkBalance(event) {
    const debitBalance = parseFloat(document.getElementById('available_amount').value);
    const transferAmount = parseFloat(document.getElementById('addamount').value);

    if (isNaN(debitBalance) || isNaN(transferAmount)) {
      alert("कृपया अमाउंट सही से भरें।");
      return false;
    }

    if (transferAmount > debitBalance) {
      alert("❌ इंसफिशिएंट बैलेंस।");
      document.getElementById('addamount').value = "";
      return false;
    }

    return true;
  }
</script>
 
        <?php endif; ?>
	</body>
</html>
