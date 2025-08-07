<?php

date_default_timezone_set('Asia/Riyadh'); // टाइमज़ोन सेट

$db = new SQLite3('database/account_master.db');
$ledgerDb = new SQLite3('database/ledger.db');

// वाउचर नंबर की अगली यूनिक वैल्यू प्राप्त करें
function getNextVoucherNumber($ledgerDb) {
    $query = $ledgerDb->query("SELECT MAX(CAST(voucher_no AS INTEGER)) as max_voucher FROM journal");
    $row = $query->fetchArray(SQLITE3_ASSOC);
    return ($row && $row['max_voucher']) ? ($row['max_voucher'] + 1) : 5001;
}

// वाउचर नंबर को यूनिक चेक करें, 20 बार कोशिश करें
function getNextUniqueVoucherNumber($ledgerDb) {
    $try = 0;
    $maxTry = 20;
    $voucher = getNextVoucherNumber($ledgerDb);

    while ($try < $maxTry) {
        $check = $ledgerDb->prepare("SELECT COUNT(*) as cnt FROM journal WHERE voucher_no = :voucher");
        $check->bindValue(':voucher', $voucher, SQLITE3_TEXT);
        $res = $check->execute()->fetchArray(SQLITE3_ASSOC);
        if ($res && $res['cnt'] == 0) {
            return $voucher;
        }
        $voucher++;
        $try++;
    }
    return false; // 20 बार में यूनिक नंबर नहीं मिला
}

// UID से अकाउंट जानकारी प्राप्त करें
function fetchAccount($db, $uid) {
    $uid = trim($uid);
    if ($uid === '') {
        return [null, null, ''];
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

// UID के आधार पर उपलब्ध राशि प्राप्त करें
function fetchAvailableAmount($ledgerDb, $uid) {
    $uid = trim($uid);
    if ($uid === '') return 0;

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

// GET parameters
$uid1 = $_GET['uid1'] ?? '';
$uid2 = $_GET['uid2'] ?? '';

// Initialize errors and results
$error1 = $error2 = $error3 = $error4 = '';
$result1 = $result2 = null;
$photo1 = $photo2 = null;
$result3 = true;

// UID1 और UID2 एक जैसे नहीं होने चाहिए
if ($uid1 !== '' && $uid2 !== '' && $uid1 === $uid2) {
    $errorMsg = "❌ UID1 और UID2 एक जैसे नहीं हो सकते!";
    $error1 = $error2 = $errorMsg;
    $result3 = false;
} else {
    // अकाउंट डिटेल्स और उपलब्ध राशि लें
    list($result1, $photo1, $error1) = fetchAccount($db, $uid1);
    if ($result1) {
        $result1['available_amount'] = fetchAvailableAmount($ledgerDb, $uid1);
    }

    list($result2, $photo2, $error2) = fetchAccount($db, $uid2);
    if ($result2) {
        $result2['available_amount'] = fetchAvailableAmount($ledgerDb, $uid2);
    }
}

// POST में अमाउंट जोड़ने से पहले बैलेंस चेक करें
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_amount'])) {
    $availablePost = $_POST['available_amount'] ?? 0;
    $amountPost = $_POST['addamount'] ?? 0;

    if ((float)$amountPost > (float)$availablePost) {
        $error3 = "❌ Insufficient Balance!";
        $result3 = false;
    }
}

// POST के दौरान entry जोड़ना (अगर कोई error नहीं है)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_amount']) && $result3) {
    // POST से डाटा प्राप्त करें
    $credit_uid = $_POST['uid2'] ?? '';        // Receiving account UID
    $credit_name = $_POST['cname'] ?? '';
    $debit_uid = $_POST['uid1'] ?? '';         // Deducting account UID
    $debit_name = $_POST['dname'] ?? '';
    $voucher = $_POST['voucher'] ?? '';
    $amount = $_POST['addamount'] ?? 0;
    $narration = $_POST['narration'] ?? 'Transfer';
    $datetime = date('Y-m-d H:i:s');           // अभी का डेटाइम
    $time = date('H:i:s');                     // अभी का टाइम

    // वाउचर नंबर यूनिक न हो तो नया यूनिक वाउचर नंबर लें
    if (empty($voucher) || $voucher === '0') {
        $voucher = getNextUniqueVoucherNumber($ledgerDb);
        if ($voucher === false) {
            $error4 = "❌ Unique Voucher Number नहीं मिल पाया, कृपया बाद में कोशिश करें!";
            echo "<p style='color:red; text-align:center;'>$error4</p>";
            exit;
        }
    } else {
        // अगर यूजर से वाउचर नंबर आया है तो उसकी भी uniqueness चेक करें
        $check = $ledgerDb->prepare("SELECT COUNT(*) as cnt FROM journal WHERE voucher_no = :voucher");
        $check->bindValue(':voucher', $voucher, SQLITE3_TEXT);
        $res = $check->execute()->fetchArray(SQLITE3_ASSOC);
        if ($res && $res['cnt'] > 0) {
            // डुप्लिकेट होने पर नया नंबर जनरेट करें
            $voucher = getNextUniqueVoucherNumber($ledgerDb);
            if ($voucher === false) {
                $error4 = "❌ Unique Voucher Number नहीं मिल पाया, कृपया बाद में कोशिश करें!";
                echo "<p style='color:red; text-align:center;'>$error4</p>";
                exit;
            }
        }
    }

    // ड्यूल एंट्री इंसर्ट करें (डेबिट और क्रेडिट दोनों)
    $stmt1 = $ledgerDb->prepare("INSERT INTO journal 
        (debit_uid, amount, narration, date_time, voucher_no, debit_name, credit_uid, credit_name, time)
        VALUES 
        (:debit_uid, :amount, :narration, :datetime, :voucher, :debit_name, :credit_uid, :credit_name, :time)");

    $stmt1->bindValue(':debit_uid', $debit_uid, SQLITE3_TEXT);
    $stmt1->bindValue(':amount', $amount, SQLITE3_FLOAT);
    $stmt1->bindValue(':narration', $narration, SQLITE3_TEXT);
    $stmt1->bindValue(':datetime', $datetime, SQLITE3_TEXT);
    $stmt1->bindValue(':voucher', $voucher, SQLITE3_TEXT);
    $stmt1->bindValue(':debit_name', $debit_name, SQLITE3_TEXT);
    $stmt1->bindValue(':credit_uid', $credit_uid, SQLITE3_TEXT);
    $stmt1->bindValue(':credit_name', $credit_name, SQLITE3_TEXT);
    $stmt1->bindValue(':time', $time, SQLITE3_TEXT);

    if ($stmt1->execute()) {
        echo "<p style='color:green; text-align:center;'>✅ Dual Entry Added Successfully!</p>";
        echo '<script>
            setTimeout(() => {
                window.location.href = "journalbook.php";
            }, 2000);
        </script>';
        exit;
    } else {
        echo "<p style='color:red; text-align:center;'>❌ Failed to add entry.</p>";
    }
}
?>


<!DOCTYPE html>
<html lang="hi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">


  <!-- Google Fonts for Hindi support -->
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari&display=swap" rel="stylesheet">

 
  <title>Menu Bar in Main Container</title>
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      background-color: #f5f5f5;
      padding: 20px;
      font-family: sans-serif;
    }

    /* ✅ Main Container */
    .main-container {
      max-width: 1200px;
      margin: 0 auto;
      background-color: #ffffff;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      display: flex;
      flex-wrap: wrap;
      gap: 0;
      justify-content: space-between;
    }

    /* ✅ Menu Bar (ऊपर होगा) */
    .menu-bar {
      width: 100%; /* हमेशा container जितना */
      min-height: 50px;
      background-color: #0d47a1;
      border-radius: 8px;
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      padding: 10px 20px;
    }

    .menu-bar span {
      color: white;
      font-size: 16px;
    }

    /* ✅ Sub Containers */
    .sub-container {
      width: 49%;
      min-height: 300px;
      background-color: #e3f2fd;
      border-radius: 8px;
      padding: 20px;

    }

    /* 🔴 डेबिट हेडर */
.debit-header {
  background-color: #e53935;
  color: white;
  font-weight: bold;
  font-size: 16px;
  padding: 10px;
  border-radius: 6px;
  margin-bottom: 10px;
  text-align: center;
  margin-top:0;
}

/* 🟢 क्रेडिट हेडर */
.credit-header {
  background-color: #43a047;
  color: white;
  font-weight: bold;
  font-size: 16px;
  padding: 10px;
  border-radius: 6px;
  margin-bottom: 10px;
  text-align: center;
}

/* हल्का रंग sub-container बॉडी के लिए */
.debit-container {
  background-color: #ffebee;
}

.credit-container {
  background-color: #e8f5e9;
}


     .menu-bar {
  width: 100%;
  min-height: 50px;
  background-color: #0d47a1;
  border-radius: 8px;
  margin-bottom: 10px;
  display: flex;
  justify-content: space-between; /* आइटम के बीच बराबर spacing */
  align-items: center;
  padding: 10px;
  gap: 10px;
  flex-wrap: nowrap;  /* ✅ लाइन में ही रहें, wrap न हों */
}

.menu-item {
  flex: 1;                    /* ✅ बराबर चौड़ाई */
  background-color: #1565c0;
  color: white;
  padding: 6px 12px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  font-size: 14px;
  min-width: 0;               /* ✅ overflow रोकने के लिए */
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  text-decoration:none;
}
.menu-item a {
        color: white;
            text-decoration: none;
            font-weight: 500;
    }

.menu-item input.input-box {
  height:30px;
  padding: 0 6px;
  font-size: 12px;
  line-height:30px;
  border: none;
  border-radius: 4px;
  outline: none;
  max-width: 10px;
  text-align: center;
  vertical-align:middle;
}

  .menu-item:hover {
    background-color: #1e88e5;
    color: white;
  }

  .small-input {
  padding: 6px;
  font-size: 14px;
  border: 1px solid #ccc;
  border-radius: 4px;
  width: 80px;
  text-align: center;
}

.mid-input {
  padding: 6px;
  font-size: 14px;
  border: 1px solid #ccc;
  border-radius: 4px;
  width: auto;
  text-align: center;
}
  .mid-input form {
  padding: 6px;
  font-size: 14px;
  border: 1px solid #ccc;
  border-radius: 4px;
  width: 100px;
  text-align: center;
}

.img-box img {
  width: 80px;
  height: 80px;
  object-fit: cover;
  border-radius: 8px;
  border: 1px solid #999;
  margin-left: auto;
}

 .row-flex {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;


  }

.vow-flex {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;

}

  .search-button {
    background-color: #1976d2;
    color: white;
    padding: 6px 12px;
    font-size: 14px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    transition: 0.2s ease-in-out;
  }

  .search-button:hover {
    background-color: #1565c0;
  }

  .form-label {
    font-weight: bold;
    font-size: 14px;
    margin-left: 10px;
  }

    .inner-container {
   
  width: 99%;
  margin: 10px auto 0;
  padding: 10px;
  border: 1px solid #000000;  /* ब्लैक आउटलाइन */
  border-radius: 8px;          /* गोल किनारे */
  background-color: inherit;   /* पेरेंट का कलर लेगा */
}
     .form-section {
            display: grid;
            grid-template-columns: 1fr 1fr ;
            gap: 2px;
            width: 100%;
            
            
        }
        .form-line {
            display: flex;
            width:100%;
            flex-direction: column;
            margin-bottom: 6px;
            justify-content:space-between;
        }
        .form-line label {
            font-weight: 500;
            margin-bottom: 2px;
        }
        .form-line input,
        .form-line textarea {
            padding: 5px 5px;
            font-size: 14px;
            font-weight: 500;
            border: 1px solid #ccc;
            border-radius: 6px;
            background-color: #f9f9f9;
            text-align: center;
            width:auto;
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


    @media (max-width: 768px) {
      .sub-container {
        width: 100%;
      }

        .debit-header,
        .credit-header {
    font-size: 14px;
    padding: 8px;
  }

       .menu-bar {
    gap: 6px;
    padding: 6px;
  }

  .menu-item {
    font-size: 12px;
    padding: 4px 6px;
    gap: 4px;
    min-width: 0;
    flex: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    justify-content: center;
  }

  .menu-item input.input-box {
    max-width: 70px;
    font-size: 12px;
    text-align:center;
  }

    .row-flex {
        flex-derection:column;
        align-items: center;
    }

     .small-input,
  .mid-input,
  .search-button,
  .form-label,
  .img-box {
    width: 100%;
    max-width: 100%;
    
    
  }

  .img-box img {
    margin-top: 0;
    margin-left: 105px;
  }

  .inner-container {
    width: 100%;
    margin-top: 0;
    padding: 8px;
  }

    .inner-row {
        flex:1 1 100%;
    }
     .form-section {
    grid-template-columns: 1fr 1fr !important; /* ✅ मोबाइल में एक कॉलम कर देगा */
  }

  .form-line {
    flex-direction: column;
    align-items: stretch;
  }

  .form-line input,
  .form-line textarea {
    width: 100% !important;   /* ✅ मोबाइल में इनपुट पूरे चौड़ाई में आएंगे */
  }

  .full-width {
    grid-column: span 2 !important; /* ✅ मोबाइल में full-width भी 1 span रहेगा */
  }


    }
  </style>
</head>
<body>

 <div class="main-container">

    <!-- ✅ Menu Bar सबसे ऊपर -->
    <div class="menu-bar">

      <!-- आइटम 1: होम -->
      <div class="menu-item"><a href="welcome.php">🏠 Home</a></div>

      <!-- आइटम 2: वाउचर नंबर + इनपुट -->
      <div class="menu-item">
        📄Voucher No.:
        <input type="text" name="voucher" id="voucher" value="<?= getNextVoucherNumber($ledgerDb) ?>" readonly>
      </div>

      <!-- आइटम 3: दिनांक/समय -->
      <div class="menu-item"><a id="datetime">Loading...</a></div>

      <!-- आइटम 4: लॉगआउट -->
      <div class="menu-item"><a href="logout.php">🔓 लॉगआउट</a></div>

    </div>

    <!-- ✅ दो sub-container -->

    <!-- Sender Account (Debit) Info -->
    <div class="sub-container debit-container">
      <div class="sub-header debit-header">🚀💸Sender Account Information</div>

      <form method="get" id="form-uid1">
        <div class="row-flex">
          <input type="text" name="uid1" class="small-input" maxlength="6" value="<?= htmlspecialchars($uid1) ?>" placeholder="A/C" required />
          <input type="hidden" name="uid2" value="<?= htmlspecialchars($uid2) ?>">
          <button type="submit" class="search-button">🔍Search</button>
          <label class="form-label">💰Available Amount:</label>
          <input type="text" class="small-input" value="<?= htmlspecialchars($result1['available_amount'] ?? '') ?>" readonly />

          <?php if ($photo1): ?>
            <div class="img-box"><img src="<?= htmlspecialchars($photo1) ?>" alt="🖼️"></div>
          <?php endif; ?>

          <div class="inner-container">

            <div class="form-section">

              <input type="hidden" name="dname" value="<?= htmlspecialchars($result1['name']) ?>">
              <input type="hidden" name="available_amount_1" value="<?= $result1['available_amount'] ?? 0 ?>">

              <div class="form-line"><label>CIF</label><input type="text" value="<?= htmlspecialchars($result1['id'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Sender Account No</label><input type="text" value="<?= htmlspecialchars($result1['uid'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Sender Name</label><input type="text" value="<?= htmlspecialchars($result1['name'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Sender Father's Name</label><input type="text" value="<?= htmlspecialchars($result1['father_name'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Country</label><input type="text" value="<?= htmlspecialchars($result1['country'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>State</label><input type="text" value="<?= htmlspecialchars($result1['state'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>City</label><input type="text" value="<?= htmlspecialchars($result1['city'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Gmail</label><input type="email" value="<?= htmlspecialchars($result1['gmail'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Mobile</label><input type="text" value="<?= htmlspecialchars($result1['mobile'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Address</label><textarea rows="1" readonly><?= htmlspecialchars($result1['address'] ?? '') ?></textarea></div>
              <div class="form-line"><label>Narration:</label><textarea name="narration" rows="1" required>Opening Balance</textarea></div>

            </div>
          </div>
        </div>
      </form>
    </div>

    <!-- Receiver Account (Credit) Info -->
    <div class="sub-container credit-container">
      <div class="sub-header credit-header">📥💰Receiver Account Information</div>

      <form method="get" id="form-uid2">
        <div class="row-flex">
          <input type="text" name="uid2" class="small-input" maxlength="6" value="<?= htmlspecialchars($uid2) ?>" placeholder="CIF" required />
          <input type="hidden" name="uid1" value="<?= htmlspecialchars($uid1) ?>">
          <button type="submit" class="search-button">🔍Search</button>
          <label class="form-label">💰Available Amount:</label>
          <input type="text" class="small-input" value="<?= htmlspecialchars($result2['available_amount'] ?? '') ?>" readonly />

          <?php if ($photo2): ?>
            <div class="img-box"><img src="<?= htmlspecialchars($photo2) ?>" alt="🖼️"></div>
          <?php endif; ?>

          <div class="inner-container">

            <div class="form-section">

              <input type="hidden" name="cname" value="<?= htmlspecialchars($result2['name']) ?>">
              <input type="hidden" name="available_amount_2" value="<?= $result2['available_amount'] ?? 0 ?>">

              <div class="form-line"><label>CIF</label><input type="text" value="<?= htmlspecialchars($result2['id'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Receiver Account No</label><input type="text" value="<?= htmlspecialchars($result2['uid'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Receiver Name</label><input type="text" value="<?= htmlspecialchars($result2['name'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Receiver Father's Name</label><input type="text" value="<?= htmlspecialchars($result2['father_name'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Country</label><input type="text" value="<?= htmlspecialchars($result2['country'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>State</label><input type="text" value="<?= htmlspecialchars($result2['state'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>City</label><input type="text" value="<?= htmlspecialchars($result2['city'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Gmail</label><input type="email" value="<?= htmlspecialchars($result2['gmail'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Mobile</label><input type="text" value="<?= htmlspecialchars($result2['mobile'] ?? '') ?>" readonly></div>
              <div class="form-line"><label>Address</label><textarea rows="1" readonly><?= htmlspecialchars($result2['address'] ?? '') ?></textarea></div>
              <div class="form-line"><label>Narration:</label><textarea name="narration" rows="1" required>Opening Balance</textarea></div>

            </div>
          </div>
        </div>
      </form>
    </div>

  </div>

  <!-- Send Amount और Submit बटन वाला फॉर्म -->
  <div class="menu-bar">
    <form method="post" onsubmit="return checkBalance(event);" style="display:flex; align-items:center; gap:10px; width:100%;">
      
      <!-- Hidden inputs for data from debit and credit account -->
      <input type="hidden" name="uid1" value="<?= htmlspecialchars($uid1) ?>">
      <input type="hidden" name="dname" value="<?= htmlspecialchars($result1['name'] ?? '') ?>">
      <input type="hidden" name="available_amount" value="<?= htmlspecialchars($result1['available_amount'] ?? 0) ?>">

      <input type="hidden" name="uid2" value="<?= htmlspecialchars($uid2) ?>">
      <input type="hidden" name="cname" value="<?= htmlspecialchars($result2['name'] ?? '') ?>">

      <!-- Voucher No readonly input -->
      <div class="menu-item" style="flex-grow:1;">
        🚀💸Send Amount:
        <input type="number" name="addamount" step="0.01" value="<?= htmlspecialchars($_POST['addamount'] ?? '') ?>" required style="width:100px; text-align:center;">
      </div>

      <!-- Voucher No hidden (to send) -->
      <input type="hidden" name="voucher" id="voucher_post" value="<?= getNextVoucherNumber($ledgerDb) ?>">

      <div class="menu-item">
        <button type="submit" name="add_amount">Submit Rs.</button>
      </div>
    </form>
  </div>
  
  
    <?php if (($error1 && !$result1) || ($error2 && !$result2) || ($error3 && !$result3)): ?>
    <style>
        /* Popup background */
        #errorPopupOverlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        /* Popup box */
        #errorPopup {
            background: #fff;
            padding: 25px 35px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.3);
            max-width: 320px;
            text-align: center;
            font-size: 18px;
            color: #d8000c;
            font-weight: 600;
        }
    </style>

   <div id="errorPopupOverlay">
        <div id="errorPopup">
            <?= htmlspecialchars($error3) ?>
			
        </div>
    </div>
	
	

    <audio id="errorSound" autoplay>
        <!--source src="https://actions.google.com/sounds/v1/alarms/beep_short.ogg" type="audio/ogg"-->
        <source src="sound/error3.mp3" type="audio/mpeg">
    </audio>

    <script>
        setTimeout(() => {
            const popup = document.getElementById('errorPopupOverlay');
            if(popup) {
                popup.style.transition = 'opacity 0.5s ease';
                popup.style.opacity = 0;
                setTimeout(() => popup.remove(), 500);
            }
        }, 2000);
    </script>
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
 

</body>
</html>






