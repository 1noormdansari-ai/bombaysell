



<!DOCTYPE html>
<html lang="hi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>ट्रांजैक्शन खोजें</title>
  <style>
    body {
      font-family: Arial, sans-serif, Segoe UI Emoji;
      background: #f0f0f0;
      padding: 20px;
    }
    h2 {
      text-align: center;
      color: #333;
    }
    form {
      max-width: 1200px;
      margin: 5px auto;
      background: #fff;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 0 8px rgba(0, 0, 0, 0.1);
    }
    .form-row {
      display: grid;
       grid-template-columns: 1fr 1fr 1fr 1fr 1fr 1fr 1fr 1fr;
            gap: 4px;
	      align-items: flex-end;
      margin-bottom: 16px;
    }
    .field-group {
      flex: 1;
      min-width: 120px;
      display: flex;
      flex-direction: column;
    }
    label {
      font-weight: bold;
      color: #444;
      margin-bottom: 4px;
    }
    input[type="text"],
    input[type="number"],
    select,
    input[type="date"] {
      padding: 6px 8px;
      font-size: 0.9em;
      border: 1px solid #ccc;
      border-radius: 4px;
      width: 100%;
      box-sizing: border-box;
    }
    button {
      padding: 10px 16px;
      font-size: 1em;
      background-color: #007BFF;
      color: white;
      border: none;
      border-radius: 4px;
      cursor: pointer;
    }
    button:hover {
      background-color: #0056b3;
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
    .search-btn {
     padding: 6px 12px;
            background: #004aad;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
    }
	
	
	
	 .error {
            color: red;
            font-weight: bold;
            text-align: center;
            margin-top: 10px;
        }
        table {
            width: 95%;
            margin: 20px auto;
            border-collapse: collapse;
            background: #fff;
        }
        th, td {
            padding: 10px;
            border: 1px solid #ccc;
            text-align: left;
        }
        th {
            background: #007BFF;
            color: white;
        }
	
	.search-section {
    max-width: 1200px;
    margin: 10px auto;
    background: #ffffff;
    padding: 10px;
    border-radius: 8px;
    box-shadow: 0 0 10px rgba(0,0,0,0.08);
}

result-section {
    max-width: 1200px;
    margin: 30px auto;
    background: #ffffff;
    padding: 0px;
    border-radius: 8px;
    box-shadow: 0 0 12px rgba(0,0,0,0.1);
   box-shadow: 0 0 6px rgba(0,0,0,0.1);
  overflow: hidden;
}

.table-wrapper {
  max-height: 300px; /* जितना चाहें उतना */
  overflow-x: auto;
  overflow-y: auto;
  display: block;
  white-space: nowrap;
}

.scrollable-table {
  width: max-content;
  min-width: 100%;
  border-collapse: collapse;
}

.scrollable-table th, .scrollable-table td {
  padding: 10px;
  border: 1px solid #ccc;
  text-align: center;
  background: #fff;
}

.scrollable-table thead th {
  position: sticky;
  top: 0;
  background: #007BFF;
  color: white;
  z-index: 1;
}
.summary-row {
  display: flex;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px; /* पहले 20 था, अब छोटा */
  max-width: 1200px;
  margin: 20px auto;
  padding: 0 10px;
}

.summary-box {
  flex: 1 1 200px;
  padding: 10px 12px; /* पहले 20px था */
  border-radius: 8px;
  font-weight: 600; /* थोड़ा हल्का किया */
  font-size: 15px;   /* पहले 18px था */
  box-shadow: 0 2px 4px rgba(0,0,0,0.05); /* हल्का shadow */
  background-color: #f9f9f9;
  color: #000;
  text-align: center;
}

.summary-box div {
  margin-top: 5px;
  font-size: 16px; /* value थोड़ा बड़ा लेकिन कम */
  font-weight: bold;
}

.green { background-color: #d4edda; color: #155724; }
.blue { background-color: #cce5ff; color: #004085; }
.red { background-color: #f8d7da; color: #721c24; }
.violet { background-color: #e2d6f9; color: #4b0082; }

body {
  background-color: #ffffff;
  color: #000;
}

@media (max-width: 768px) {
  .form-row {
    grid-template-columns: 1fr 1fr !important; /* दो कॉलम में टूटेगा मोबाइल पर */
    gap: 8px;
  }

  .field-group {
    min-width: 100px;
  }

  button, .search-btn {
    grid-column: span 2;
    width: 100%;
  }
}


	
  </style>
</head>
<body>
<div class="topbar">
  <div class="left"><a href="welcome.php">🏠 Home</a></div>
 <div class="left"> <a label for="productcode">📘 ट्रांजैक्शन खोजें</a></label></div>
  <div class="right"><a href="logout.php">🔒 Logout</a></div>
</div>


<div class="search-section">
	
	<form method="post" action="">
  <div class="form-row">
    <div class="field-group">
      <label for="name">👩💼 यूज़र नाम:</label>
     <input type="text" id="name" name="name" value="<?= htmlspecialchars($name) ?>" placeholder="जैसे: Admin" />
    </div>
    <div class="field-group">
      <label for="uid_type">👥 यूज़र टाइप:</label>
      <select name="uid_type" id="uid_type">
                <option value="both" <?= ($uid_type === 'both') ? 'selected' : '' ?>>दोनों (Debit और Credit)</option>
                <option value="debit" <?= ($uid_type === 'debit') ? 'selected' : '' ?>>केवल Debit UID</option>
                <option value="credit" <?= ($uid_type === 'credit') ? 'selected' : '' ?>>केवल Credit UID</option>
            </select>
    </div>
    <div class="field-group">
      <label for="productcode">📘 वाउचर नंबर:</label>
      <input type="text" id="productcode" name="productcode" value="<?= htmlspecialchars($productcode) ?>" placeholder="जैसे: 5001" pattern="\d*" />
    </div>
    <div class="field-group">
      <label for="uid">🆔 यूज़र आईडी:</label>
       <input type="text" id="uid" name="uid" value="<?= htmlspecialchars($uid) ?>" placeholder="जैसे: 12345" />
    </div>
    <div class="field-group">
      <label for="amount_min">💰 न्यूनतम राशि:</label>
      <input type="number" step="0.01" id="amount_min" name="amount_min" value="<?= htmlspecialchars($amount_min) ?>" placeholder="1000" />
    </div>
    <div class="field-group">
      <label for="amount_max">💸अधिकतम राशि:</label>
      <input type="number" step="0.01" id="amount_max" name="amount_max" value="<?= htmlspecialchars($amount_max) ?>" placeholder="5000" />
    </div>
    <div class="field-group">
      <label for="from_date">📅 शुरुआत दिन:</label>
     <input type="date" id="from_date" name="from_date" value="<?= htmlspecialchars($from_date) ?>" min="<?= $to_date ?>" />
    </div>
    <div class="field-group">
      <label for="to_date">📆 समाप्ति दिन:</label>
      <input type="date" id="to_date" name="to_date" value="<?= htmlspecialchars($from_date) ?>" max="<?= $to_date ?>" />
    </div>
	<div class="field-group"><label>&nbsp;</label></div>
	<div class="field-group"><label>&nbsp;</label></div>
	<div class="field-group"><label>&nbsp;</label></div>
	<div class="field-group"><label>&nbsp;</label></div>
	<div class="field-group"><label>&nbsp;</label><button type="submit">🔍 सर्च करें</button></div>
	<div class="field-group"><label>&nbsp;</label></div>
	<div class="field-group"><label>&nbsp;</label></div>
	<div class="field-group"><label>&nbsp;</label></div>
	
 
  
</form>
</div>

<!--?php if ($error): ?>
<div class="field-group">
    <div class="error"><!?= htmlspecialchars($error) ?></div></div>
    <audio autoplay>
        <source src="sound/error3.mp3" type="audio/mpeg">
    </audio>
<!?php endif; ?>
<!-- Error दिखाओ pop window ke shath  -->

<?php if ($error ):?>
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
            max-width: 400px;
            text-align: center;
            font-size: 18px;
            color: #d8000c;
            font-weight: 600;
        }
		
		.action-dropdown {
  position: relative;
  display: inline-block;
}

.action-btn {
  background: none;
  border: none;
  font-size: 20px;
  cursor: pointer;
  padding: 5px;
}

.action-menu {
  display: none;
  position: absolute;
  right: 0;
  background-color: #fff;
  border: 1px solid #ccc;
  min-width: 120px;
  box-shadow: 0px 2px 5px rgba(0,0,0,0.2);
  z-index: 100;
  border-radius: 5px;
}

.action-menu a {
  display: block;
  padding: 8px 12px;
  text-decoration: none;
  color: #333;
  font-size: 14px;
}

.action-menu a:hover {
  background-color: #f0f0f0;
}

/* Show menu on hover */
.action-dropdown:hover .action-menu {
  display: block;
}
		
    </style>

    <div id="errorPopupOverlay">
        <div id="errorPopup">
            <?= htmlspecialchars($error) ?>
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

<form>



<?php
// Step 1: Column Rename Mapping
$columnHeaders = [
    'date_time' => '📅 तारीख',
    'full_product_code' => '📘 वाउचर',
    'debit_uid' => '➖ डेबिट आईडी',
    'debit_name' => '👤 डेबिटर नाम',
    'credit_uid' => '➕ क्रेडिट आईडी',
    'credit_name' => '👤 क्रेडिटर नाम',
    'amount' => '💰 राशि',
    'remark' => '📝 विवरण',
    'add_rs' => '➕💰 राशि'
];
?>

<?php if (count($results) > 0): ?>
<?php 
    $totalAmount = 0; 
    $totalAdded = 0; 
    $totalproductcode = 0;
?>
<div class="result-section">
  <div class="table-wrapper">
    <table class="scrollable-table">
        <thead>
            <tr>
                <?php foreach (array_keys($results[0]) as $colName): ?>
                    <th>
                        <?= htmlspecialchars($columnHeaders[$colName] ?? $colName) ?>
                    </th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($results as $row): ?>
                <tr>
                    <?php foreach ($row as $key => $cell): ?>
                        <td>
                            <?php 
                                // ✅ LINK for productcode_NO
                                if ($key === 'full_product_code') {
                                    $voucherLink = 'edit_voucher.php?voucher=' . urlencode($cell);
                                    echo '<a href="' . $voucherLink . '">' . htmlspecialchars($cell) . '</a>';
                                    $totalvoucher++;
                                
                                // ✅ LINK for DEBIT_UID or CREDIT_UID
                                } elseif ($key === 'debit_uid' || $key === 'credit_uid') {
                                    $uidLink = 'view_account.php?uid=' . urlencode($cell);
                                    echo '<a href="' . $uidLink . '">' . htmlspecialchars($cell) . '</a>';

                                // ✅ Normal value
                                } else {
                                    echo htmlspecialchars($cell);
                                }

                                // ✅ Totals
                                if ($key === 'amount') {
                                    $totalAmount += floatval($cell);
                                }
                                if ($key === 'add_rs') {
                                    $totalAdded += floatval($cell);
                                }
                            ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
  </div>
</div>

    

  <!-- नीचे कुल और जोड़ी गई राशि -->
  <!-- नीचे कुल और जोड़ी गई राशि -->
<div class="summary-row">
  <div class="summary-box violet">
        📝 वाउचरों की संख्या: <span style="color: #000000;">
            <?= $totalvoucher ?></span>
</div>

    <div class="summary-box red">
        💰 कुल लेन-देन की राशि: <span style="color: #000000;"><?= number_format($totalAmount, 2) ?> ₹</span>
    </div>
    <div class="summary-box blue">
        ➕ जोड़ी गई राशि: <span style="color: #000000;"><?= number_format($totalAdded, 2) ?> ₹</span>
			</div>
			<div class="summary-box green">
        🧾 बची हुई राशि: <span style="color: #000000;">
            <?= number_format(  $totalAdded - $totalAmount, 2) ?> ₹</span>
</div>
</div>
<?php endif; ?>
</form>
</body>
</html>
