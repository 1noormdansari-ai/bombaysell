<?php
$successMsg = "";
$errorMsg = "";

$db = new SQLite3('database/product_system.db');


// SQL Query: सिर्फ customer के लिए total amount निकालना
$query = "SELECT SUM(amount) as total FROM payment_master WHERE c_type = 'Customer'";
$result = $db->querySingle($query, true);

// टोटल अमाउंट
$totalAmount = $result['total'];
if (!$totalAmount) {
    $totalAmount = 0;
}

// SQL Query: सिर्फ Supplier के लिए total amount निकालना
$query = "SELECT SUM(amount) as total FROM payment_master WHERE c_type = 'Supplier'";
$result = $db->querySingle($query, true);

// टोटल अमाउंट
$totalSAmount = $result['total'];
if (!$totalSAmount) {
    $totalSAmount = 0;
}

// SQL Query: सिर्फ Expence के लिए total amount निकालना
$query = "SELECT SUM(amount) as total FROM payment_master WHERE c_type = 'Other'";
$result = $db->querySingle($query, true);

// टोटल अमाउंट
$totalEAmount = $result['total'];
if (!$totalEAmount) {
    $totalEAmount = 0;
}




// Customer का टोटल अमाउंट: sale - sale_return
// Query: sale - saleReturn का टोटल निकालना
$query = "
SELECT 
    IFNULL(SUM(
        CASE 
            WHEN voucher_type = 'sale' THEN total_amount
            WHEN voucher_type = 'saleReturn' THEN -total_amount
            ELSE 0
        END
    ), 0) AS total_customer_amount
FROM voucher_master
WHERE c_type = 'Customer';
";

// querySingle से एक वैल्यू ही निकलेगी
$total_customer_amount = $db->querySingle($query);

// सही वैरिएबल को echo करें
//echo "Total Customer Amount: " . $total_customer_amount;

// Suppliers का टोटल अमाउंट: Purchase - Purchase_return
// Query: sale - saleReturn का टोटल निकालना
$query = "
SELECT 
    IFNULL(SUM(
        CASE 
            WHEN voucher_type = 'purchase' THEN total_amount
            WHEN voucher_type = 'purchaseReturn' THEN -total_amount
            ELSE 0
        END
    ), 0) AS total_supplier_amount
FROM voucher_master
WHERE c_type = 'Supplier';
";

// querySingle से एक वैल्यू ही निकलेगी
$total_supplier_amount = $db->querySingle($query);





// कस्टमर डेटा निकालो और एक array में भरो
$customerData = [];

$customers = $db->query("SELECT DISTINCT c_uid, c_name FROM vendor_master WHERE c_type = 'Customer' ORDER BY c_name");

    $serial = 1; // सीरियल नंबर 1 से शुरू
	while ($row = $customers->fetchArray(SQLITE3_ASSOC)) {
	$cuid = $row['c_uid'];
    $cname = $row['c_name'];

    // Total payment
    $stmt1 = $db->prepare("SELECT IFNULL(SUM(amount), 0) as total_payment FROM payment_master WHERE c_type = 'Customer' AND c_uid = :cuid");
    $stmt1->bindValue(':cuid', $cuid, SQLITE3_INTEGER);
    $total_payment = $stmt1->execute()->fetchArray(SQLITE3_ASSOC)['total_payment'];

    // Net voucher amount
    $stmt2 = $db->prepare("
        SELECT IFNULL(SUM(
            CASE 
                WHEN voucher_type = 'sale' THEN total_amount
                WHEN voucher_type = 'saleReturn' THEN -total_amount
                ELSE 0
            END
        ), 0) AS net_voucher
        FROM voucher_master
        WHERE c_type = 'Customer' AND c_uid = :cuid
    ");
    $stmt2->bindValue(':cuid', $cuid, SQLITE3_INTEGER);
    $net_voucher = $stmt2->execute()->fetchArray(SQLITE3_ASSOC)['net_voucher'];
	
	// नाम के आगे सीरियल नंबर जोड़ो
    $displayName = $serial . '. ' . $cname;
	
	// Last activity (latest of payment_master or voucher_master)
$stmtDate = $db->prepare("
    SELECT MAX(latest_date) as last_activity FROM (
        SELECT MAX(add_on) AS latest_date FROM payment_master WHERE c_type = 'Customer' AND c_uid = :cuid
        UNION ALL
        SELECT MAX(add_on) AS latest_date FROM voucher_master WHERE c_type = 'Customer' AND c_uid = :cuid
    )
");
$stmtDate->bindValue(':cuid', $cuid, SQLITE3_INTEGER);
$lastActivity = $stmtDate->execute()->fetchArray(SQLITE3_ASSOC)['last_activity'];

    // Push to array
    $customerData[] = [
		 'serial' => $serial,
        'name' => $displayName,
        'payment' => $total_payment,
        'voucher' => $net_voucher,
		'last_activity' => $lastActivity
    ];
	 $serial++; // अगला नंबर बढ़ाओ
}

		// Suppliers डेटा निकालो और एक array में भरो
$supplierData = [];

$suppliers = $db->query("SELECT DISTINCT c_uid, c_name FROM vendor_master WHERE c_type = 'Supplier' ORDER BY c_name");

    $serial = 1; // सीरियल नंबर 1 से शुरू
	while ($row = $suppliers->fetchArray(SQLITE3_ASSOC)) {
	$cuid = $row['c_uid'];
    $cname = $row['c_name'];

    // Total payment
    $stmt1 = $db->prepare("SELECT IFNULL(SUM(amount), 0) as total_payment FROM payment_master WHERE c_type = 'Supplier' AND c_uid = :cuid");
    $stmt1->bindValue(':cuid', $cuid, SQLITE3_INTEGER);
    $total_payment = $stmt1->execute()->fetchArray(SQLITE3_ASSOC)['total_payment'];

    // Net voucher amount
    $stmt2 = $db->prepare("
        SELECT IFNULL(SUM(
            CASE 
                WHEN voucher_type = 'purchase' THEN total_amount
                WHEN voucher_type = 'purchaseReturn' THEN -total_amount
                ELSE 0
            END
        ), 0) AS net_voucher
        FROM voucher_master
        WHERE c_type = 'Supplier' AND c_uid = :cuid
    ");
    $stmt2->bindValue(':cuid', $cuid, SQLITE3_INTEGER);
    $net_voucher = $stmt2->execute()->fetchArray(SQLITE3_ASSOC)['net_voucher'];
	
	// नाम के आगे सीरियल नंबर जोड़ो
    $displayName = $serial . '. ' . $cname;

		// Last activity (latest of payment_master or voucher_master)
$stmtDate = $db->prepare("
    SELECT MAX(latest_date) as last_activity FROM (
        SELECT MAX(add_on) AS latest_date FROM payment_master WHERE c_type = 'Supplier' AND c_uid = :cuid
        UNION ALL
        SELECT MAX(add_on) AS latest_date FROM voucher_master WHERE c_type = 'Supplier' AND c_uid = :cuid
    )
");
$stmtDate->bindValue(':cuid', $cuid, SQLITE3_INTEGER);
$lastActivity = $stmtDate->execute()->fetchArray(SQLITE3_ASSOC)['last_activity'];






    // Push to array
    $supplierData[] = [
		 'serial' => $serial,
        'name' => $displayName,
        'payment' => $total_payment,
        'voucher' => $net_voucher,
		'last_activity' => $lastActivity
    ];
	 $serial++; // अगला नंबर बढ़ाओ
}


// Sales डेटा payment se निकालो और एक array में भरो
$saleData = [];

$sales = $db->query("SELECT DISTINCT voucher_no, c_name, amount, add_on FROM payment_master WHERE voucher_type = 'Receipt' ORDER BY add_on DESC");

    $serial = 1; // सीरियल नंबर 1 से शुरू
	while ($row = $sales->fetchArray(SQLITE3_ASSOC)) {
	$voucherno = $row['voucher_no'];
    $cname = $row['c_name'];
	$amount = $row['amount'];
	$addon = $row['add_on'];
   

    
	
	// नाम के आगे सीरियल नंबर जोड़ो
    $displayName = $serial . '. ' . $voucherno;

		// Last activity (latest of payment_master or voucher_master)
$stmtDate = $db->prepare("
    SELECT MAX(latest_date) as last_activity FROM (
        SELECT MAX(add_on) AS latest_date FROM payment_master WHERE voucher_type = 'Receipt' AND voucher_no = :voucherno
        
    )
");
$stmtDate->bindValue(':voucherno', $voucherno, SQLITE3_INTEGER);
$lastActivity = $stmtDate->execute()->fetchArray(SQLITE3_ASSOC)['last_activity'];






    // Push to array
    $saleData[] = [
		 'serial' => $serial,
        'name' => $displayName,
        'amount' => $amount,
        'cname' => $cname,
		 'addon' => $addon,
		'last_activity' => $lastActivity
    ];
	 $serial++; // अगला नंबर बढ़ाओ
}

// Purchase डेटा payment se निकालो और एक array में भरो
$purchaseData = [];

$purchases = $db->query("SELECT DISTINCT voucher_no, c_name, amount, add_on FROM payment_master WHERE voucher_type = 'Payment' ORDER BY add_on DESC");

    $serial = 1; // सीरियल नंबर 1 से शुरू
	while ($row = $purchases->fetchArray(SQLITE3_ASSOC)) {
	$voucherno = $row['voucher_no'];
    $cname = $row['c_name'];
	$amount = $row['amount'];
	$addon = $row['add_on'];

   

    
	
	// नाम के आगे सीरियल नंबर जोड़ो
    $displayName = $serial . '. ' . $voucherno;

		// Last activity (latest of payment_master or voucher_master)
$stmtDate = $db->prepare("
    SELECT MAX(latest_date) as last_activity FROM (
        SELECT MAX(add_on) AS latest_date FROM payment_master WHERE voucher_type = 'Payment' AND voucher_no = :voucherno
        
    )
");
$stmtDate->bindValue(':voucherno', $voucherno, SQLITE3_INTEGER);
$lastActivity = $stmtDate->execute()->fetchArray(SQLITE3_ASSOC)['last_activity'];






    // Push to array
    $purchaseData[] = [
		 'serial' => $serial,
        'name' => $displayName,
        'amount' => $amount,
        'cname' => $cname,
		'addon' => $addon,
		'last_activity' => $lastActivity
    ];
	 $serial++; // अगला नंबर बढ़ाओ
}

// Expences डेटा payment se निकालो और एक array में भरो
$expenceData = [];

$expences = $db->query("SELECT DISTINCT voucher_no, c_name, amount, add_on, ref_no FROM payment_master WHERE voucher_type = 'Expence' ORDER BY add_on DESC");

    $serial = 1; // सीरियल नंबर 1 से शुरू
	while ($row = $expences->fetchArray(SQLITE3_ASSOC)) {
	$voucherno = $row['voucher_no'];
    $cname = $row['c_name'];
	$amount = $row['amount'];
	$addon = $row['add_on'];
	$refno = $row['ref_no'];

   

    
	
	// नाम के आगे सीरियल नंबर जोड़ो
    $displayName = $serial . '. ' . $voucherno;

		// Last activity (latest of payment_master or voucher_master)
$stmtDate = $db->prepare("
    SELECT MAX(latest_date) as last_activity FROM (
        SELECT MAX(add_on) AS latest_date FROM payment_master WHERE voucher_type = 'Expence' AND voucher_no = :voucherno
        
    )
");
$stmtDate->bindValue(':voucherno', $voucherno, SQLITE3_INTEGER);
$lastActivity = $stmtDate->execute()->fetchArray(SQLITE3_ASSOC)['last_activity'];






    // Push to array
    $expenceData[] = [
		 'serial' => $serial,
        'name' => $displayName,
        'amount' => $amount,
        'cname' => $cname,
		'addon' => $addon,
		'refno' => $refno,
		'last_activity' => $lastActivity
    ];
	 $serial++; // अगला नंबर बढ़ाओ
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Business Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto&display=swap" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Roboto', sans-serif;
    }
    body {
      background-color: #f7f7f7;
      color: #333;
    }
    header {
      background-color: #0052cc;
      color: white;
      padding: 16px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .back-button {
      margin-right: 8px;
      cursor: pointer;
      font-size: 20px;
    }
    .tabs {
      display: flex;
      justify-content: space-around;
      background: white;
      padding: 10px 0;
      border-bottom: 1px solid #ccc;
    }
    .tab {
      padding: 8px 16px;
      cursor: pointer;
      font-weight: bold;
    }
    .tab.active {
      border-bottom: 3px solid orange;
      color: orange;
    }
    .summary {
      background-color: white;
      padding: 16px;
      display: flex;
      justify-content: space-around;
      border-bottom: 1px solid #eee;
    }
    .summary div {
      text-align: center;
    }
    .section {
      display: none;
      padding: 16px;
    }
    .section.active {
      display: block;
    }
	
	.summary-row {
  display: flex;
  justify-content: space-around;
  align-items: center;
  background: white;
  padding: 16px;
  border-bottom: 1px solid #eee;
  flex-wrap: nowrap;
  overflow-x: auto;
}

.summary-box {
  flex: 0 0 33.33%; /* मोबाइल में तीनों एक लाइन में फिट होंगे */
  min-width: 100px;
  text-align: center;
  margin: 0px 5px;

}

.summary-label {
  font-size: 14px;
  font-weight: normal;
}

.summary-value {
  font-size: 16px;
  font-weight: bold;
  margin-top: 4px;
}
	
    .item {
    background: #ffffff;
    padding: 16px;
    border-radius: 10px;
    margin-bottom: 15px;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    overflow-x: auto;
  }

  .table-controls {
    display: flex;
    gap: 8px;
    margin-bottom: 10px;
    align-items: center;
    justify-content: flex-start;

}

  .search-box {
    position: relative;
    width: 200px;
  }

  .search-input {
    width: 100%;
    padding: 6px 32px 6px 10px;
    font-size: 14px;
    border: 1px solid #ccc;
    border-radius: 20px;
  }

  .search-icon {
    position: absolute;
    right: 5px;
    top: 50%;
    transform: translateY(-50%);
    background: transparent;
    border: none;
    cursor: pointer;
    font-size: 16px;
    color: #2c7be5;
  }

  .custom-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    
  }

  .custom-table th {
    background-color: #2c7be5;
    color: white;
    padding: 10px;
    text-align: center;
	
  }

  .custom-table td {
	 width: 25%;
    padding: 10px;
    text-align: center;
    border-bottom: 1px solid #ddd;
    transition: transform 0.2s ease, background-color 0.3s ease;
  }

  .custom-table tr:nth-child(even) {
    background-color: #f9f9f9;
  }

  .custom-table tr:nth-child(odd) {
    background-color: #ffffff;
  }

  .custom-table tr:hover td {
    transform: scale(1.02);
    font-weight: bold;
    background-color: #d6f5ff;
  }

  .activity {
    font-size: 11px;
    color: #777;
    display: block;
    margin-top: 4px;
  }

  .due {
    color: red;
    font-weight: bold;
  }

 /* मोबाइल के लिए */
 
    .fab {
      position: fixed;
      bottom: 80px;
      right: 20px;
      background-color: #c2185b;
      color: white;
      border: none;
      padding: 12px 20px;
      border-radius: 30px;
      font-size: 16px;
      cursor: pointer;
      box-shadow: 0px 4px 10px rgba(0,0,0,0.2);
    }
    .bottom-nav {
      position: fixed;
      bottom: 0;
      width: 100%;
      background-color: white;
      display: flex;
      justify-content: space-around;
      border-top: 1px solid #ccc;
      padding: 10px 0;
    }
    .bottom-nav div {
      text-align: center;
      font-size: 14px;
      color: #333;
    }
	
	 /* मोबाइल के लिए */
  @media screen and (max-width: 600px) {
    .custom-table {
      font-size: 11px;
    }
	.custom-table td {
		width: 25%
	}
    .search-input {
      font-size: 12px;
    }

    .search-icon {
      font-size: 14px;
    }
  }
	
	
  </style>
</head>
<body>
  <header>
    <div>
      <span class="back-button" onclick="goBack()">←</span>
      My Business
    </div>
    <div>✎</div>
  </header>
  
  <!-- ADD ये लाइन Customers और Suppliers के Section के ऊपर रखें -->
 <!-- ✅ Party Section Starts -->
  <div id="partySection" class="section active">

  <div class="tabs">
    <div class="tab active" onclick="showTab('customers')">Customers</div>
    <div class="tab" onclick="showTab('suppliers')">Suppliers</div>
  </div>

  
	
  <div id="customers" class="section active">
 
      <div class="summary-row">
  <div class="summary-box">
    <div class="summary-label">कुल बिक्री</div>
    <div class="summary-value" style="color: blue;">₹<?= number_format($total_customer_amount, 2) ?></div>
  </div>
  <div class="summary-box">
    <div class="summary-label">कुल प्राप्त</div>
    <div class="summary-value" style="color: green;">₹<?= number_format($totalAmount, 2) ?></div>
  </div>
  <?php
$balance = $total_customer_amount - $totalAmount;

$label = ($balance < 0) ? 'कुल एडवांस जमा' : 'कुल बकाया';
$color = ($balance < 0) ? 'green' : 'red';
?>
<div class="summary-box">
  <div class="summary-label"><?= $label ?></div>
  <div class="summary-value" style="color: <?= $color ?>;">
    ₹<?= number_format(abs($balance), 2) ?>
  </div>
</div>
</div>
    
  <div class="item">
    <div style="width: 100%;">
      
      <!-- 👇 सर्च बार (फिल्टर आइकन अब इसी में) -->
      <div class="table-controls">
        <div class="search-box">
          <input type="text" placeholder="खोजें..." class="search-input" />
          <button class="search-icon">🔍</button>
        </div>
      </div>

      <!-- 👇 टेबल -->
      <table id="customer-table" class="custom-table">
        <thead>
          <tr>
		  
		  <th>नाम</th>
            <th>कुल ₹</th>
            <th>प्राप्त ₹</th>
            <th>शेष ₹</th>
            
			
          </tr>
        </thead>
        <tbody>
         <tbody>
          
		  
            <tr>
			
			  <?php foreach ($customerData as $row): ?>
			  
			  <td><?= htmlspecialchars($row['name']) ?></td>
			   <td><?= htmlspecialchars($row['voucher']) ?></td>
			  <td><?= htmlspecialchars($row['payment']) ?></td>
		<td>	  <?php
                $payment = (float)$row['payment'];
                $voucher = (float)$row['voucher'];
                $remaining = $payment - $voucher;
                echo htmlspecialchars($remaining);
            ?></td></tr>
			
							<!-- नीचे विवरण -->
   <?php
    $balance = $row['payment'] - $row['voucher'];
    $lastActivity = !empty($row['last_activity']) ? date("Y-m-d", strtotime($row['last_activity'])) : '';
    $diffText = '';

    if (!empty($lastActivity)) {
        $today = new DateTime(); // आज की तारीख
        $lastDate = new DateTime($lastActivity); // लास्ट एक्टिविटी डेट
        $interval = $today->diff($lastDate); // फर्क निकालो

        $daysAgo = $interval->days;
        $diffText = "$daysAgo दिन पहले";
    }
?>
    <?php if ($balance != 0 || !empty($lastActivity)): ?>
        <tr>
            <td colspan="4" style="padding: 6px 10px;">
                <div style="display: flex; justify-content: space-between; font-size: 13px;">
                    <!-- Left Side: Last Payment Date -->
                    <span style="color: #666;">
                        <?= $diffText?>
                    </span>


                    <!-- Right Side: Balance -->
                    <span>
                        <?php if ($balance > 0): ?>
                            <span style="color: green;">एडवांस जमा: ₹<?= abs($balance) ?></span>
                        <?php elseif ($balance < 0): ?>
                            <span style="color: red;">कुल बकाया: ₹<?= abs($balance) ?></span>
							<?php elseif ($payment = 0): ?>
                            <span style="color: blue;">कोई लेनदेन नहीं: ₹<?= ($payment) ?></span>
                        <?php endif; ?>
                    </span>
                </div>
            </td>
        </tr>
    <?php endif; ?>
			
			   <?php endforeach; ?>
                
        </tbody>
      </table>
    </div>
  </div>
</div>

  <div id="suppliers" class="section">
  <div class="summary-row">
  <div class="summary-box">
    <div class="summary-label">कुल खरीदी</div>
    <div class="summary-value" style="color: blue;">₹<?= number_format($total_supplier_amount, 2) ?></div>
  </div>
  <div class="summary-box">
    <div class="summary-label">कुल भुगतान</div>
    <div class="summary-value" style="color: green;">₹<?= number_format($totalSAmount, 2) ?></div>
  </div>
  <?php
$balance = $total_supplier_amount - $totalSAmount;

$label = ($balance < 0) ? 'कुल एडवांस जमा ' : 'कुल बकाया ';
$color = ($balance < 0) ? 'green' : 'red';
?>
<div class="summary-box">
  <div class="summary-label"><?= $label ?></div>
  <div class="summary-value" style="color: <?= $color ?>;">
    ₹<?= number_format(abs($balance), 2) ?>
  </div>
</div>
</div>
  
   
    
  <div class="item">
    <div style="width: 100%;">
      
      <!-- 👇 सर्च बार (फिल्टर आइकन अब इसी में) -->
      <div class="table-controls">
        <div class="search-box">
          <input type="text" placeholder="खोजें..." class="search-input" />
          <button class="search-icon">🔍</button>
        </div>
      </div>

      <!-- 👇 टेबल -->
      <table id="customer-table" class="custom-table">
        <thead>
          <tr>
		  
		  <th>नाम</th>
            <th>कुल ₹</th>
            <th>प्राप्त ₹</th>
            <th>शेष ₹</th>
            
			
          </tr>
        </thead>
        <tbody>
         <tbody>
          
		  
            <tr>
			
			  <?php foreach ($supplierData as $row): ?>
			  
			  <td><?= htmlspecialchars($row['name']) ?></td>
			   <td><?= htmlspecialchars($row['voucher']) ?></td>
			  <td><?= htmlspecialchars($row['payment']) ?></td>
		<td>	  <?php
                $payment = (float)$row['payment'];
                $voucher = (float)$row['voucher'];
                $remaining = $payment - $voucher;
                echo htmlspecialchars($remaining);
            ?></td></tr>
			
							<!-- नीचे विवरण -->
    <?php
    $balance = $row['payment'] - $row['voucher'];
    $lastActivity = !empty($row['last_activity']) ? date("Y-m-d", strtotime($row['last_activity'])) : '';
    $diffText = '';

    if (!empty($lastActivity)) {
        $today = new DateTime(); // आज की तारीख
        $lastDate = new DateTime($lastActivity); // लास्ट एक्टिविटी डेट
        $interval = $today->diff($lastDate); // फर्क निकालो

        $daysAgo = $interval->days;
        $diffText = "$daysAgo दिन पहले";
    }
?>
    <?php if ($balance != 0 || !empty($lastActivity)): ?>
        <tr>
            <td colspan="4" style="padding: 6px 10px;">
                <div style="display: flex; justify-content: space-between; font-size: 13px;">
                    <!-- Left Side: Last Payment Date -->
                    <span style="color: #666;">
                        <?= $diffText?>
                    </span>

                    <!-- Right Side: Balance -->
                    <span>
                        <?php if ($balance > 0): ?>
                            <span style="color: green;">एडवांस जमा: ₹<?= abs($balance) ?></span>
                        <?php elseif ($balance < 0): ?>
                            <span style="color: red;">कुल बकाया: ₹<?= abs($balance) ?></span>
							<?php elseif ($payment = 0): ?>
                            <span style="color: blue;">कोई लेनदेन नहीं: ₹<?= ($payment) ?></span>
                        <?php endif; ?>
                    </span>
                </div>
            </td>
        </tr>
    <?php endif; ?>
			
			   <?php endforeach; ?>
                
        </tbody>
      </table>
    </div>
  </div>
</div>

  <!-- ✅ Hidden Form for POST Redirect -->
  <form id="redirectForm" action="save_vendor.php" method="POST" style="display: none;">
    <input type="hidden" name="category" id="categoryInput">
  </form>

  <!-- FAB Button -->
  <button id="fabButton" class="fab">+ Add Customer</button>
</div>

		 <!-- ✅ Party Section Ends -->
		 
		 <!-- ✅ Payment Section Starts -->
<div id="paymentSection" class="section">

  <div class="tabs">
    <div class="tab active" onclick="showPaymentTab('sales')">Sales</div>
    <div class="tab" onclick="showPaymentTab('purchase')">Purchase</div>
    <div class="tab" onclick="showPaymentTab('expenses')">Expenses</div>
  </div>

  <div id="sales" class="section active">
   
     <div class="summary-row">
  <div class="summary-box">
    <div class="summary-label">कुल बिक्री</div>
    <div class="summary-value" style="color: blue;">₹<?= number_format($total_customer_amount, 2) ?></div>
  </div>
  <div class="summary-box">
    <div class="summary-label">कुल प्राप्त</div>
    <div class="summary-value" style="color: green;">₹<?= number_format($totalAmount, 2) ?></div>
  </div>
  <?php
$balance = $total_customer_amount - $totalAmount;

$label = ($balance < 0) ? 'कुल एडवांस जमा' : 'कुल बकाया';
$color = ($balance < 0) ? 'green' : 'red';
?>
<div class="summary-box">
  <div class="summary-label"><?= $label ?></div>
  <div class="summary-value" style="color: <?= $color ?>;">
    ₹<?= number_format(abs($balance), 2) ?>
  </div>
</div>
</div>

  <div class="item">
    <div style="width: 100%;">
      
      <!-- 👇 सर्च बार (फिल्टर आइकन अब इसी में) -->
      <div class="table-controls">
        <div class="search-box">
          <input type="text" placeholder="खोजें..." class="search-input" />
          <button class="search-icon">🔍</button>
        </div>
      </div>

      <!-- 👇 टेबल -->
      <table id="customer-table" class="custom-table">
        <thead>
          <tr>
		  <th>Voucher No</th>
		   <th>Date</th>
		  <th>नाम</th>
            <th>कुल ₹</th>
            
            
			
          </tr>
        </thead>
        <tbody>
         <tbody>
          
		  
             <tr>
			
			  <?php foreach ($saleData as $row): ?>
			  
			  <td><?= htmlspecialchars($row['name']) ?></td>
			  <td><?= htmlspecialchars($row['addon']) ?></td>
			   <td><?= htmlspecialchars($row['cname']) ?></td>
			  <td><?= htmlspecialchars($row['amount']) ?></td>
		</tr>
			
							<!-- नीचे विवरण -->
    <?php
    $balance = $row['amount'];
    $lastActivity = !empty($row['last_activity']) ? date("Y-m-d", strtotime($row['last_activity'])) : '';
    $diffText = '';

    if (!empty($lastActivity)) {
        $today = new DateTime(); // आज की तारीख
        $lastDate = new DateTime($lastActivity); // लास्ट एक्टिविटी डेट
        $interval = $today->diff($lastDate); // फर्क निकालो

        $daysAgo = $interval->days;
        $diffText = "$daysAgo दिन पहले";
    }
?>
    <?php if ($balance != 0 || !empty($lastActivity)): ?>
        <tr>
            <td colspan="4" style="padding: 6px 10px;">
                <div style="display: flex; justify-content: space-between; font-size: 13px;">
                    <!-- Left Side: Last Payment Date -->
                    <span style="color: #666;">
                        <?= $diffText?>
                    </span>

                    <!-- Right Side: Balance -->
                   
                </div>
            </td>
        </tr>
    <?php endif; ?>
			
			   <?php endforeach; ?>
                
        </tbody>
      </table>
    </div>
  </div>
</div>

	
	<!--Purchase section start -->
	
  <div id="purchase" class="section">
    <div class="summary-row">
  <div class="summary-box">
    <div class="summary-label">कुल खरीदी</div>
    <div class="summary-value" style="color: blue;">₹<?= number_format($total_supplier_amount, 2) ?></div>
  </div>
  <div class="summary-box">
    <div class="summary-label">कुल भुगतान</div>
    <div class="summary-value" style="color: green;">₹<?= number_format($totalSAmount, 2) ?></div>
  </div>
  <?php
$balance = $total_supplier_amount - $totalSAmount;

$label = ($balance < 0) ? 'कुल एडवांस जमा ' : 'कुल बकाया ';
$color = ($balance < 0) ? 'green' : 'red';
?>
<div class="summary-box">
  <div class="summary-label"><?= $label ?></div>
  <div class="summary-value" style="color: <?= $color ?>;">
    ₹<?= number_format(abs($balance), 2) ?>
  </div>
</div>
</div>
  
   
    
   <div class="item">
    <div style="width: 100%;">
      
      <!-- 👇 सर्च बार (फिल्टर आइकन अब इसी में) -->
      <div class="table-controls">
        <div class="search-box">
          <input type="text" placeholder="खोजें..." class="search-input" />
          <button class="search-icon">🔍</button>
        </div>
      </div>

      <!-- 👇 टेबल -->
      <table id="customer-table" class="custom-table">
        <thead>
          <tr>
		  <th>Voucher No</th>
		  <th>Date</th>
		  <th>नाम</th>
            <th>कुल ₹</th>
            
            
			
          </tr>
        </thead>
        <tbody>
         <tbody>
          
		  
             <tr>
			
			  <?php foreach ($purchaseData as $row): ?>
			  
			  <td><?= htmlspecialchars($row['name']) ?></td>
			  <td><?= htmlspecialchars($row['addon']) ?></td>
			   <td><?= htmlspecialchars($row['cname']) ?></td>
			  <td><?= htmlspecialchars($row['amount']) ?></td>
		</tr>
			
							<!-- नीचे विवरण -->
    <?php
    $balance = $row['amount'];
    $lastActivity = !empty($row['last_activity']) ? date("Y-m-d", strtotime($row['last_activity'])) : '';
    $diffText = '';

    if (!empty($lastActivity)) {
        $today = new DateTime(); // आज की तारीख
        $lastDate = new DateTime($lastActivity); // लास्ट एक्टिविटी डेट
        $interval = $today->diff($lastDate); // फर्क निकालो

        $daysAgo = $interval->days;
        $diffText = "$daysAgo दिन पहले";
    }
?>
    <?php if ($balance != 0 || !empty($lastActivity)): ?>
        <tr>
            <td colspan="4" style="padding: 6px 10px;">
                <div style="display: flex; justify-content: space-between; font-size: 13px;">
                    <!-- Left Side: Last Payment Date -->
                    <span style="color: #666;">
                        <?= $diffText?>
                    </span>

                    <!-- Right Side: Balance -->
                   
                </div>
            </td>
        </tr>
    <?php endif; ?>
			
			   <?php endforeach; ?>
                
        </tbody>
      </table>
    </div>
  </div>
</div>

  


<!--Expence Section-->
  <div id="expenses" class="section">
  <div class="summary-row">
 
  <div class="summary-box">
    <div class="summary-label">कुल भुगतान</div>
    <div class="summary-value" style="color: red;">₹<?= number_format($totalEAmount, 2) ?></div>
  </div>
  

</div>
  
  
  
   <div class="item">
    <div style="width: 100%;">
      
      <!-- 👇 सर्च बार (फिल्टर आइकन अब इसी में) -->
      <div class="table-controls">
        <div class="search-box">
          <input type="text" placeholder="खोजें..." class="search-input" />
          <button class="search-icon">🔍</button>
        </div>
      </div>

      <!-- 👇 टेबल -->
      <table id="customer-table" class="custom-table">
        <thead>
          <tr>
		  <th>Voucher No</th>
		  <th>Date</th>
		  <th>Details</th>
            <th>कुल ₹</th>
            
            
			
          </tr>
        </thead>
        <tbody>
         <tbody>
          
		  
             <tr>
			
			  <?php foreach ($expenceData as $row): ?>
			  
			  <td><?= htmlspecialchars($row['name']) ?></td>
			  <td><?= htmlspecialchars($row['addon']) ?></td>
			   <td><?= htmlspecialchars($row['refno']) ?></td>
			  <td><?= htmlspecialchars($row['amount']) ?></td>
		</tr>
			
							<!-- नीचे विवरण -->
    <?php
    $balance = $row['amount'];
    $lastActivity = !empty($row['last_activity']) ? date("Y-m-d", strtotime($row['last_activity'])) : '';
    $diffText = '';

    if (!empty($lastActivity)) {
        $today = new DateTime(); // आज की तारीख
        $lastDate = new DateTime($lastActivity); // लास्ट एक्टिविटी डेट
        $interval = $today->diff($lastDate); // फर्क निकालो

        $daysAgo = $interval->days;
        $diffText = "$daysAgo दिन पहले";
    }
?>
    <?php if ($balance != 0 || !empty($lastActivity)): ?>
        <tr>
            <td colspan="4" style="padding: 6px 10px;">
                <div style="display: flex; justify-content: space-between; font-size: 13px;">
                    <!-- Left Side: Last Payment Date -->
                    <span style="color: #666;">
                        <?= $diffText?>
                    </span>

                    <!-- Right Side: Balance -->
                   
                </div>
            </td>
        </tr>
    <?php endif; ?>
			
			   <?php endforeach; ?>
                
        </tbody>
      </table>
    </div>
  </div>
</div>


<!-- ✅ Payment Section Ends -->
<form id="redirectForm" action="payment.php" method="POST" style="display: none;">
    <input type="hidden" name="category" id="categoryInput">
  </form>

  <!-- FAB Button -->
  <button id="fabButton" class="fab">+ Add Sale</button>
</div>		 
</div>
  <!-- ✅ Coming Soon Section >
  <div id="comingSoon" class="section">
    <div style="text-align:center; font-size: 18px; padding: 50px; color: gray;">
      Coming Soon 🚧
    </div>
  </div-->

  <div class="bottom-nav">
  <div>🏠<br />Home</div>
    <div>👥<br />Parties</div>
    <div>📘<br />Payment</div>
	<div>📘<br />Voucher</div>
    <div>📦<br />Items</div>
    <div>⋮<br />More</div>
  </div>

  <script>
  const fab = document.getElementById('fabButton');
  const categoryInput = document.getElementById('categoryInput');

  // FAB button click handler
  fab.onclick = function () {
    const activeSection = document.querySelector('.section.active');
    const current = activeSection.querySelector('.tab.active')?.textContent.toLowerCase();
    
    if (current === 'customers') {
      window.location.href = 'save_vendor.php?type=customer';
    } else if (current === 'suppliers') {
      window.location.href = 'save_vendor.php?type=supplier';
    } else if (current === 'sales') {
      window.location.href = 'payment.php?type=sale';
    } else if (current === 'purchase') {
      window.location.href = 'payment.php?type=purchase';
    } else if (current === 'expenses') {
      window.location.href = 'payment.php?type=expense';
    }
  };

  // Show tab in Party section
  function showTab(tab) {
    document.querySelectorAll('#partySection .tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('#partySection > .section').forEach(s => s.classList.remove('active'));

    document.querySelector(`.tab[onclick*="${tab}"]`).classList.add('active');
    document.getElementById(tab).classList.add('active');

    // Update FAB text and color
    if (tab === 'suppliers') {
      fab.textContent = '+ Add Supplier';
      fab.style.backgroundColor = '#c2185b';
    } else {
      fab.textContent = '+ Add Customer';
      fab.style.backgroundColor = 'green';
    }
  }

  // Show tab in Payment section
  function showPaymentTab(tab) {
    document.querySelectorAll('#paymentSection .tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('#paymentSection .section').forEach(s => s.classList.remove('active'));

    document.querySelector(`.tab[onclick*="${tab}"]`).classList.add('active');
    document.getElementById(tab).classList.add('active');

    // Update FAB text and color
    fab.style.display = 'block';
    if (tab === 'sales') {
      fab.textContent = '+ Add Sale';
      fab.style.backgroundColor = 'green';
    } else if (tab === 'purchase') {
      fab.textContent = '+ Add Purchase';
      fab.style.backgroundColor = '#c2185b';
    } else {
      fab.textContent = '+ Add Expense';
      fab.style.backgroundColor = 'orange';
    }
  }

  // Back button handler
  function goBack() {
    alert("Back button clicked! Future: Navigate to home/dashboard.");
  }

  // Keyboard navigation for Party section
  document.addEventListener('keydown', function (e) {
    const activeSection = document.querySelector('.section.active');
    const current = activeSection.querySelector('.tab.active')?.textContent.toLowerCase();

    if (activeSection.id === 'partySection') {
      if (e.key === 'ArrowRight' && current === 'customers') {
        showTab('suppliers');
      } else if (e.key === 'ArrowLeft' && current === 'suppliers') {
        showTab('customers');
      }
    }
  });

  // Bottom Navigation Functionality
  document.querySelectorAll('.bottom-nav div').forEach(nav => {
    nav.addEventListener('click', function () {
      const clickedText = this.textContent.toLowerCase().trim();

      // Reset all sections and FAB
      document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
      fab.style.display = 'none';

      if (clickedText.includes('parties')) {
        document.getElementById('partySection').classList.add('active');
        document.getElementById('customers').classList.add('active');
        document.getElementById('suppliers').classList.remove('active');
        document.querySelector('.tab[onclick*="customers"]').classList.add('active');
        document.querySelector('.tab[onclick*="suppliers"]').classList.remove('active');
        fab.style.display = 'block';
        fab.textContent = '+ Add Customer';
        fab.style.backgroundColor = 'green';
      } else if (clickedText.includes('payment')) {
        document.getElementById('paymentSection').classList.add('active');
        document.getElementById('sales').classList.add('active');
        document.getElementById('purchase').classList.remove('active');
        document.getElementById('expenses').classList.remove('active');
        document.querySelector('#paymentSection .tab[onclick*="sales"]').classList.add('active');
        document.querySelector('#paymentSection .tab[onclick*="purchase"]').classList.remove('active');
        document.querySelector('#paymentSection .tab[onclick*="expenses"]').classList.remove('active');
        fab.style.display = 'block';
        fab.textContent = '+ Add Sale';
        fab.style.backgroundColor = 'green';
      } else {
        // Handle "Coming Soon" or other sections
        alert("Section not implemented yet!");
      }
    });
  });

  // Swipe handling (Touch for mobile)
  let touchStartX = 0;
  let touchEndX = 0;

  document.addEventListener('touchstart', function (e) {
    touchStartX = e.changedTouches[0].screenX;
  });

  document.addEventListener('touchend', function (e) {
    touchEndX = e.changedTouches[0].screenX;
    handleSwipe();
  });

  function handleSwipe() {
    const diff = touchEndX - touchStartX;
    const activeSection = document.querySelector('.section.active');
    const current = activeSection.querySelector('.tab.active')?.textContent.toLowerCase();

    if (!current) return;

    if (activeSection.id === 'partySection') {
      if (diff < -50 && current === 'customers') {
        showTab('suppliers');
      } else if (diff > 50 && current === 'suppliers') {
        showTab('customers');
      }
    } else if (activeSection.id === 'paymentSection') {
      if (diff < -50 && current === 'sales') {
        showPaymentTab('purchase');
      } else if (diff > 50 && current === 'purchase') {
        showPaymentTab('sales');
      } else if (diff < -50 && current === 'purchase') {
        showPaymentTab('expenses');
      } else if (diff > 50 && current === 'expenses') {
        showPaymentTab('purchase');
      }
    }
  }

  // Swipe handling (Mouse for desktop)
  let mouseStartX = 0;
  document.addEventListener('mousedown', function (e) {
    mouseStartX = e.clientX;
  });

  document.addEventListener('mouseup', function (e) {
    const diff = e.clientX - mouseStartX;
    const activeSection = document.querySelector('.section.active');
    const current = activeSection.querySelector('.tab.active')?.textContent.toLowerCase();

    if (!current) return;

    if (activeSection.id === 'partySection') {
      if (diff < -50 && current === 'customers') {
        showTab('suppliers');
      } else if (diff > 50 && current === 'suppliers') {
        showTab('customers');
      }
    } else if (activeSection.id === 'paymentSection') {
      if (diff < -50 && current === 'sales') {
        showPaymentTab('purchase');
      } else if (diff > 50 && current === 'purchase') {
        showPaymentTab('sales');
      } else if (diff < -50 && current === 'purchase') {
        showPaymentTab('expenses');
      } else if (diff > 50 && current === 'expenses') {
        showPaymentTab('purchase');
      }
    }
  });
</script>

<script>
  // जब पेज लोड हो जाए
  window.addEventListener('load', function () {
    // आधा सेकंड बाद सीरियल नंबर भरेंगे
    setTimeout(() => {
      const table = document.getElementById('myTable');
      const rows = table.querySelectorAll('tbody tr');

      rows.forEach((row, index) => {
        // अगर पहले कॉलम में td नहीं है तो बना दो
        if (!row.cells[0]) {
          const cell = row.insertCell(0);
          cell.textContent = index + 1;
        } else {
          row.cells[0].textContent = index + 1;
        }
      });
    }, 500); // 500ms delay
  });
</script>


</body>
</html>