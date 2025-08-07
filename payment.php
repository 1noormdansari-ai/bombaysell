<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    $db = new SQLite3('database/product_system.db');
    $db->exec('PRAGMA foreign_keys = ON;');
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

if (isset($_GET['action'])) {
    header('Content-Type: application/json');
	
	// Get next voucher number
    if ($_GET['action'] === 'get_next_voucher') {
        $result = $db->querySingle("SELECT voucher_no FROM payment_master ORDER BY voucher_no DESC LIMIT 1");
        if ($result) {
            $number = intval(substr($result, 1));
            $newNumber = $number + 1;
        } else {
            $newNumber = 1;
        }
        $newVoucherNo = 'P' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
        echo json_encode(['voucher_no' => $newVoucherNo]);
        exit;
    }

    if ($_GET['action'] === 'search_c_names' && isset($_GET['term'])) {
        $term = $_GET['term'] . '%';
        $stmt = $db->prepare("SELECT c_name FROM vendor_master WHERE c_name LIKE :term LIMIT 10");
        $stmt->bindValue(':term', $term, SQLITE3_TEXT);
        $result = $stmt->execute();
        $names = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $names[] = $row['c_name'];
        }
        echo json_encode($names);
        exit;
    }

    if ($_GET['action'] === 'fetch_vendor_by_name' && isset($_GET['c_name'])) {
        $vendorName = $_GET['c_name'];
        $stmt = $db->prepare("SELECT c_name, vendor_add, c_type, vendor_mobileno, c_uid FROM vendor_master WHERE c_name = :c_name");
        $stmt->bindValue(':c_name', $vendorName, SQLITE3_TEXT);
        $result = $stmt->execute();
        $vendor = $result->fetchArray(SQLITE3_ASSOC);
        if ($vendor) {
            $vendor['photo'] = file_exists("allimg/vendorimg/" . $vendor['c_uid'] . ".jpg")
                ? "allimg/vendorimg/" . $vendor['c_uid'] . ".jpg"
                : "https://via.placeholder.com/64?text=Photo";
            echo json_encode($vendor);
        } else {
            echo json_encode(null);
        }
        exit;
    }

    if ($_GET['action'] === 'search_voucher_numbers' && isset($_GET['term'])) {
        $term = $_GET['term'] . '%';
        $stmt = $db->prepare("SELECT voucher_no FROM payment_master WHERE voucher_no LIKE :term LIMIT 10");
        $stmt->bindValue(':term', $term, SQLITE3_TEXT);
        $result = $stmt->execute();
        $vouchers = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $vouchers[] = $row['voucher_no'];
        }
        echo json_encode($vouchers);
        exit;
    }

   
		
		if ($_GET['action'] === 'get_payment_info' && isset($_GET['c_uid'])) {
    $c_uid = $_GET['c_uid'];

    // 1. Party Type पता करें
    $stmtParty = $db->prepare("SELECT c_type FROM voucher_master WHERE c_uid = :c_uid");
    $stmtParty->bindValue(':c_uid', $c_uid, SQLITE3_TEXT);
    $resultParty = $stmtParty->execute();
    $party = $resultParty->fetchArray(SQLITE3_ASSOC);
    $c_type = ($party['c_type'] ?? '');

    $totalVoucherAmount = 0;

    if ($c_type === 'Customer') {
        // Sale - SalesReturn
        $stmt1 = $db->prepare("
            SELECT 
              (IFNULL((SELECT SUM(total_amount) FROM voucher_master WHERE c_uid = :c_uid AND voucher_type = 'sale'), 0) -
               IFNULL((SELECT SUM(total_amount) FROM voucher_master WHERE c_uid = :c_uid AND voucher_type = 'saleReturn'), 0)
              ) AS total
        ");
    } else {
        // Purchase - PurchaseReturn
        $stmt1 = $db->prepare("
		SELECT 
              (IFNULL((SELECT SUM(total_amount) FROM voucher_master WHERE c_uid = :c_uid AND voucher_type = 'purchase'), 0) -
               IFNULL((SELECT SUM(total_amount) FROM voucher_master WHERE c_uid = :c_uid AND voucher_type = 'purchaseReturn'), 0)
              ) AS total
            
        ");
    }

    $stmt1->bindValue(':c_uid', $c_uid, SQLITE3_TEXT);
    $result1 = $stmt1->execute();
    $voucher = $result1->fetchArray(SQLITE3_ASSOC);
    $totalVoucherAmount = $voucher['total'] ?? 0;
	
    // 2. Total paid amount from payment_master
    $stmt2 = $db->prepare("SELECT SUM(amount) as paid FROM payment_master WHERE c_uid = :c_uid");
    $stmt2->bindValue(':c_uid', $c_uid, SQLITE3_TEXT);
    $result2 = $stmt2->execute();
    $payment = $result2->fetchArray(SQLITE3_ASSOC);
    $paidAmount = $payment['paid'] ?? 0;

    // 3. Calculate net balance
    $netBalance = $totalVoucherAmount - $paidAmount;

    // 4. JSON Output
    echo json_encode([
        'total_voucher_amount' => $totalVoucherAmount,
        'paid_amount' => $paidAmount,
        'net_balance' => $netBalance
    ]);
    exit;
}
	

    if ($_GET['action'] === 'fetch_vouchers') {
        $stmt = $db->prepare("SELECT * FROM payment_master ORDER BY add_on DESC");
        $result = $stmt->execute();
        $vouchers = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $vouchers[] = $row;
        }
        echo json_encode($vouchers);
        exit;
    }

    if ($_GET['action'] === 'delete_voucher' && isset($_GET['voucher_no'])) {
        try {
            $db->exec('BEGIN TRANSACTION');
            $stmt = $db->prepare("DELETE FROM payment_master WHERE voucher_no = :voucher_no");
            $stmt->bindValue(':voucher_no', $_GET['voucher_no'], SQLITE3_TEXT);
            $stmt->execute();
            $db->exec('COMMIT');
            echo json_encode(['status' => 'success', 'message' => 'Voucher deleted successfully']);
        } catch (Exception $e) {
            $db->exec('ROLLBACK');
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete voucher: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($_GET['action'] === 'fetch_voucher' && isset($_GET['voucher_no'])) {
        $stmt = $db->prepare("SELECT * FROM payment_master WHERE voucher_no = :voucher_no");
        $stmt->bindValue(':voucher_no', $_GET['voucher_no'], SQLITE3_TEXT);
        $result = $stmt->execute();
        $voucher = $result->fetchArray(SQLITE3_ASSOC);
        echo json_encode($voucher ?: null);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $rawData = file_get_contents("php://input");
    $data = json_decode($rawData, true);

    if (!isset($data['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'CSRF token missing']);
        exit;
    }

    try {
        $db->exec('BEGIN TRANSACTION');

        // Check if voucher exists for update or insert
        $stmtCheck = $db->prepare("SELECT COUNT(*) FROM payment_master WHERE voucher_no = :voucher_no");
        $stmtCheck->bindValue(':voucher_no', $data['voucher_no'], SQLITE3_TEXT);
        $result = $stmtCheck->execute();
        $exists = $result->fetchArray(SQLITE3_NUM)[0] > 0;

        if ($exists) {
            // Update existing voucher
            $stmt = $db->prepare("UPDATE payment_master SET 
                voucher_type = :voucher_type,
                c_name = :c_name,
				c_type = :c_type,
                c_mobile = :c_mobile,
                village = :village,
                block = :block,
                dist = :dist,
                payment_mode = :payment_mode,
                amount = :amount,
                ref_no = :ref_no,
                c_uid = :c_uid,
                add_on = :add_on
                WHERE voucher_no = :voucher_no");
        } else {
            // Insert new voucher
            $stmt = $db->prepare("INSERT INTO payment_master (voucher_no, voucher_type, c_name, c_type, c_mobile, village, block, dist, payment_mode, amount, ref_no, c_uid, add_on)
                VALUES (:voucher_no, :voucher_type, :c_name, :c_type, :c_mobile, :village, :block, :dist, :payment_mode, :amount, :ref_no, :c_uid, :add_on)");
        }

        $stmt->bindValue(':voucher_no', $data['voucher_no'], SQLITE3_TEXT);
        $stmt->bindValue(':voucher_type', $data['voucher_type'], SQLITE3_TEXT);
        $stmt->bindValue(':c_name', $data['c_name'], SQLITE3_TEXT);
		$stmt->bindValue(':c_type', $data['c_type'], SQLITE3_TEXT);
        $stmt->bindValue(':c_mobile', $data['c_mobile'], SQLITE3_TEXT);
        $stmt->bindValue(':village', $data['village'], SQLITE3_TEXT);
        $stmt->bindValue(':block', $data['block'], SQLITE3_TEXT);
        $stmt->bindValue(':dist', $data['dist'], SQLITE3_TEXT);
        $stmt->bindValue(':payment_mode', $data['payment_mode'], SQLITE3_TEXT);
        $stmt->bindValue(':amount', $data['c_amount'], SQLITE3_FLOAT);
        $stmt->bindValue(':ref_no', $data['ref_no'], SQLITE3_TEXT);
        $stmt->bindValue(':c_uid', $data['c_uid'], SQLITE3_TEXT);
        $stmt->bindValue(':add_on', $data['add_on'], SQLITE3_TEXT);
        $stmt->execute();

        $db->exec('COMMIT');
        echo json_encode(['status' => 'success', 'message' => $exists ? 'Voucher updated successfully' : 'Voucher saved successfully']);
    } catch (Exception $e) {
        $db->exec('ROLLBACK');
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to save voucher: ' . $e->getMessage()]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Payment Voucher Entry</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .menu-active { display: block; }
        .menu-hidden { display: none; }
    </style>
</head>
<body class="bg-gray-100">
    <header class="bg-white shadow p-4 flex justify-between items-center sticky top-0 z-50">
        <div class="text-lg font-bold text-blue-600 cursor-pointer" onclick="toggleMenu()">☰ Menu</div>
        <div id="menuBox" class="absolute top-16 left-4 bg-white border shadow rounded menu-hidden z-50">
            <ul class="text-sm text-gray-800">
                <li class="px-4 py-2 hover:bg-gray-100 cursor-pointer">Dashboard</li>
                <li class="px-4 py-2 hover:bg-gray-100 cursor-pointer">Customer List</li>
                <li class="px-4 py-2 hover:bg-gray-100 cursor-pointer">Settings</li>
            </ul>
        </div>
        <div class="text-xl font-semibold"></div>
       
		<div id="paymentInfo" class="bg-gray-100 rounded p-4 shadow-md my-4">
    <h3 class="text-lg font-semibold mb-2">Payment Information</h3>
	<div class="grid grid-cols-3 gap-4 text-sm">
	<div>
            <label class="text-gray-600">Total Voucher Amount</label>
            <p id="totalVoucherAmount" class="font-bold text-blue-600">₹ 0.00</p>
        </div>
		 <div>
            <label class="text-gray-600">Paid Amount</label>
            <p id="paidAmount" class="font-bold text-green-600">₹ 0.00</p>
        </div>
        <div>
            <label class="text-gray-600">Net Balance Amount</label>
            <p id="netBalanceAmount" class="font-bold text-red-600">₹ 0.00</p>
        </div>
		</div>
		</div>
		 <div class="text-sm text-gray-600">
            Date: <span id="currentDate" class="font-medium"></span>
        </div>
    </header>

    <section id="formContainer" class="max-w-6xl mx-auto mt-6 bg-white p-6 rounded shadow space-y-4 transition-all duration-300">
        
            <!-- Voucher Type + Voucher No + Date (1 row in desktop, stacked in mobile) -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <!-- Voucher Type -->
    <div>
        <label class="block text-sm font-medium text-gray-700">Type</label>
        <div class="flex items-center space-x-4 mt-1">
            <label>
                <input type="radio" name="voucherType" value="Receipt" checked class="mr-1" onchange="changeTheme()"> Receipt
            </label>
            <label>
                <input type="radio" name="voucherType" value="Payment" class="mr-1" onchange="changeTheme()"> Payment
            </label>
			 <label>
                <input type="radio" name="voucherType" value="Expence" class="mr-1" onchange="changeTheme()"> Expence
            </label>
        </div>
    </div>
	
	

    <div class="relative">
        <label for="voucherNo" class="block text-sm font-medium text-gray-700">Voucher No</label>
        <input type="text" id="voucherNo" name="voucher_no" placeholder="Search or add new voucher no." autocomplete="off"
            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
            oninput="filterVoucherList()" onfocus="showSuggestions()" onblur="hideSuggestionsWithDelay()" />
        <ul id="voucherSuggestions"
            class="absolute z-10 w-full border bg-white max-h-40 overflow-y-auto hidden shadow-md rounded-md"></ul>
    </div>

    <!-- Voucher Date -->
    <div>
        <label for="voucherDate" class="block text-sm font-medium text-gray-700">Date</label>
        <input type="date" id="EDate" name="add_on" class="w-full border rounded px-3 py-2">
    </div>
</div>
        

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="relative">
                <label class="block text-sm font-medium">Customer Name</label>
                <input type="text" id="custName" name="c_name" placeholder="Customer or Supplier name" autocomplete="off" class="w-full border rounded px-3 py-2" />
                <ul id="custNameSuggestions" class="absolute top-full left-0 right-0 max-h-60 overflow-y-auto bg-white border border-t-0 border-gray-300 rounded-b-md shadow-lg z-50 hidden"></ul>
            </div>
            <div>
                <label class="block text-sm font-medium">UID</label>
                <input type="text" id="custUid" name="c_uid" placeholder="UID" readonly class="w-full border rounded px-3 py-2">
            </div>
			
			<div>
                <label class="block text-sm font-medium">Customer/Supplier</label>
                <input type="text" id="custType" name="c_type" placeholder="Customer/Supplier" readonly class="w-full border rounded px-3 py-2">
            </div>
			
            <div>
                <label class="block text-sm font-medium">Mobile No.</label>
                <input type="tel" id="custMobile" name="c_mobile" placeholder="Mobile No." readonly class="w-full border rounded px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Village</label>
                <input list="villages" id="village" name="village" class="w-full border rounded px-3 py-2">
                <datalist id="villages"></datalist>
            </div>
            <div>
                <label class="block text-sm font-medium">Block</label>
                <input list="blocks" id="block" name="block" class="w-full border rounded px-3 py-2">
                <datalist id="blocks"></datalist>
            </div>
            <div>
                <label class="block text-sm font-medium">District</label>
                <input list="districts" id="district" name="dist" class="w-full border rounded px-3 py-2">
                <datalist id="districts"></datalist>
            </div>
            <div>
                <label class="block text-sm font-medium">Photo</label>
                <img id="vendorPhoto" src="https://via.placeholder.com/64?text=Photo" class="w-16 h-16 mt-2">
            </div>
        </div>
		
		

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div><label class="block text-sm font-medium">Amount</label><input type="number" id="cAmount" name="c_amount" class="w-full border rounded px-3 py-2"></div>
            <div>
                <label class="block text-sm font-medium">Mode</label>
                <select id="paymentMode" name="payment_mode" class="w-full border rounded px-3 py-2">
                    <option value="Cash">Cash</option>
                    <option value="Bank">Bank</option>
                    <option value="UPI">UPI</option>
                    <option value="Cheque">Cheque</option>
                </select>
            </div>
            <div><label class="block text-sm font-medium">Reference No.</label><input type="text" id="refNo" name="ref_no" placeholder="Reference Number (if any)" class="w-full border rounded px-3 py-2"></div>
        </div>

        <div class="flex space-x-4 mt-4">
            <button id="saveBtn" type="button" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">Save</button>
            <button id="resetBtn" type="button" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded">Reset</button>
        </div>
    </section>

    <section class="max-w-6xl mx-auto mt-8 p-4 bg-white shadow rounded">
        <h2 class="text-lg font-semibold mb-2">All Vouchers</h2>
        <div class="overflow-auto max-h-96 border rounded">
            <table class="min-w-full text-sm text-left border border-gray-200">
                <thead class="bg-gray-100 sticky top-0 z-10">
                    <tr>
                        <th class="px-4 py-2 border">#</th>
                        <th class="px-4 py-2 border">Voucher No</th>
                        <th class="px-4 py-2 border">Type</th>
                        <th class="px-4 py-2 border">Date</th>
                        <th class="px-4 py-2 border">Name</th>
						<th class="px-4 py-2 border">Type</th>
                        <th class="px-4 py-2 border">UID</th>
                        <th class="px-4 py-2 border">Amount</th>
                        <th class="px-4 py-2 border">Mode</th>
                        <th class="px-4 py-2 border">Action</th>
                    </tr>
                </thead>
                <tbody id="voucherTableBody" class="divide-y divide-gray-200"></tbody>
            </table>
        </div>
    </section>

    <script>
        // Date Initialization
        const today = new Date().toISOString().split('T')[0];
        document.getElementById("currentDate").textContent = today;
        document.getElementById("EDate").value = today;

        // Menu Toggle
        function toggleMenu() {
            const menu = document.getElementById("menuBox");
            menu.classList.toggle("menu-active");
            menu.classList.toggle("menu-hidden");
        }

        // Theme Switcher
        function changeTheme() {
            const form = document.getElementById("formContainer");
            const type = document.querySelector('input[name="voucherType"]:checked').value;
            form.classList.toggle("bg-red-50", type === "Payment");
            form.classList.toggle("bg-green-50", type === "Receipt");
        }
        changeTheme();
		
		
		
		document.addEventListener("DOMContentLoaded", () => {
        fetch("payment.php?action=get_next_voucher")
            .then(response => response.json())
            .then(data => {
                document.getElementById("voucherNo").value = data.voucher_no;
            })
            .catch(err => console.error("Error fetching voucher number:", err));

        
        
        fetchDistricts();
        fetchBlocks();
        fetchVillages();
        
        updateVoucherTypeUI();
        updateClock();
    });

        // Customer Suggestions
        const custNameInput = document.getElementById('custName');
        const suggestionsBox = document.getElementById('custNameSuggestions');

        custNameInput.addEventListener('input', () => {
            const query = custNameInput.value.trim();
            if (query.length === 0) {
                suggestionsBox.innerHTML = '';
                suggestionsBox.classList.add('hidden');
                clearCustomerDetails();
                return;
            }

            fetch(`payment.php?action=search_c_names&term=${encodeURIComponent(query)}`)
                .then(res => res.json())
                .then(names => {
                    suggestionsBox.innerHTML = '';
                    if (names.length === 0) {
                        suggestionsBox.classList.add('hidden');
                        return;
                    }

                    names.forEach(name => {
                        const li = document.createElement('li');
                        li.textContent = name;
                        li.className = 'px-4 py-2 hover:bg-blue-100 cursor-pointer';
                        li.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            custNameInput.value = name;
                            suggestionsBox.classList.add('hidden');
                            fetchCustomerDetails(name);
                        });
                        suggestionsBox.appendChild(li);
                    });

                    suggestionsBox.classList.remove('hidden');
                })
                .catch(err => {
                    console.error('Error fetching vendor names:', err);
                    suggestionsBox.classList.add('hidden');
                });
        });

        custNameInput.addEventListener('blur', () => {
            setTimeout(() => suggestionsBox.classList.add('hidden'), 200);
        });

        function fetchCustomerDetails(name) {
            fetch(`payment.php?action=fetch_vendor_by_name&c_name=${encodeURIComponent(name)}`)
                .then(res => res.json())
                .then(data => {
                    if (data) {
                        document.getElementById('custUid').value = data.c_uid || '';
						document.getElementById('custType').value = data.c_type || '';
                        document.getElementById('custMobile').value = data.vendor_mobileno || '';
                        document.getElementById('vendorPhoto').src = data.photo || 'https://via.placeholder.com/64?text=Photo';
                        if (data.c_uid) {
                            fetchCustomerAmount(data.c_uid);
							fetchPaymentInfo(data.c_uid); // Add this line
                        }
                    } else {
                        clearCustomerDetails();
                    }
                })
                .catch(() => clearCustomerDetails());
        }

        function fetchCustomerAmount(c_uid) {
            fetch(`payment.php?action=get_customer_amount&c_uid=${encodeURIComponent(c_uid)}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById("totalPurchaseAmount").value = `₹ ${Number(data.total_purchase || 0).toFixed(2)}`;
                    document.getElementById("totalSaleAmount").value = `₹ ${Number(data.total_sale || 0).toFixed(2)}`;
                })
                .catch(error => console.error("Error fetching amount info:", error));
        }

        function clearCustomerDetails() {
    document.getElementById('custUid').value = '';
	document.getElementById('custType').value = '';
    document.getElementById('custMobile').value = '';
    document.getElementById('vendorPhoto').src = 'https://via.placeholder.com/64?text=Photo';
    document.getElementById("totalPurchaseAmount").value = '₹ 0.00';
    document.getElementById("totalSaleAmount").value = '₹ 0.00';
    document.getElementById("totalVoucherAmount").textContent = '₹ 0.00';
    document.getElementById("paidAmount").textContent = '₹ 0.00';
    document.getElementById("netBalanceAmount").textContent = '₹ 0.00';
}

        // Voucher Suggestions
        const voucherInput = document.getElementById('voucherNo');
        const voucherSuggestionsBox = document.getElementById('voucherSuggestions');

        function filterVoucherList() {
            const query = voucherInput.value.trim();
            if (query.length === 0) {
                voucherSuggestionsBox.innerHTML = '';
                voucherSuggestionsBox.classList.add('hidden');
                return;
            }

            fetch(`payment.php?action=search_voucher_numbers&term=${encodeURIComponent(query)}`)
                .then(res => res.json())
                .then(vouchers => {
                    voucherSuggestionsBox.innerHTML = '';
                    if (vouchers.length === 0) {
                        voucherSuggestionsBox.classList.add('hidden');
                        return;
                    }

                    vouchers.forEach(voucher => {
                        const li = document.createElement('li');
                        li.textContent = voucher;
                        li.className = 'px-4 py-2 hover:bg-blue-100 cursor-pointer';
                        li.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            voucherInput.value = voucher;
                            voucherSuggestionsBox.classList.add('hidden');
                            fetchVoucherDetails(voucher);
                        });
                        voucherSuggestionsBox.appendChild(li);
                    });

                    voucherSuggestionsBox.classList.remove('hidden');
                })
                .catch(err => {
                    console.error('Error fetching voucher numbers:', err);
                    voucherSuggestionsBox.classList.add('hidden');
                });
        }

        function showSuggestions() {
            filterVoucherList();
        }

        function hideSuggestionsWithDelay() {
            setTimeout(() => voucherSuggestionsBox.classList.add('hidden'), 200);
        }

			function fetchPaymentInfo(c_uid) {
  fetch(`payment.php?action=get_payment_info&c_uid=${c_uid}`)
    .then(response => response.json())
    .then(data => {
		
		document.getElementById("totalVoucherAmount").textContent = `₹ ${Number(data.total_voucher_amount || 0).toFixed(2)}`;
		document.getElementById("paidAmount").textContent = `₹ ${Number(data.paid_amount || 0).toFixed(2)}`;
            document.getElementById("netBalanceAmount").textContent = `₹ ${Number(data.net_balance || 0).toFixed(2)}`;
      //document.getElementById("totalVoucherAmount").textContent = data.total_voucher_amount || 0;
      //document.getElementById("paidAmount").textContent = data.paid_amount || 0;											
      const net = (data.total_voucher_amount || 0) - (data.paid_amount || 0);
      document.getElementById("₹ netBalanceAmount").textContent = net;
    });
}

        // Fetch and display all vouchers
        function fetchVoucherData() {
            fetch('payment.php?action=fetch_vouchers')
                .then(res => res.json())
                .then(vouchers => {
                    const tbody = document.getElementById('voucherTableBody');
                    tbody.innerHTML = '';
                    vouchers.forEach((voucher, index) => {
                        const row = document.createElement('tr');
                        row.className = 'hover:bg-gray-100 even:bg-gray-50 odd:bg-white';
                        row.innerHTML = `
                            <td class="px-4 py-2 border">${index + 1}</td>
                            <td class="px-4 py-2 border">${voucher.voucher_no}</td>
                            <td class="px-4 py-2 border">${voucher.voucher_type}</td>
                            <td class="px-4 py-2 border">${voucher.add_on}</td>
                            <td class="px-4 py-2 border">${voucher.c_name}</td>
							<td class="px-4 py-2 border">${voucher.c_type}</td>
                            <td class="px-4 py-2 border">${voucher.c_uid}</td>
                            <td class="px-4 py-2 border">₹${Number(voucher.amount).toFixed(2)}</td>
                            <td class="px-4 py-2 border">${voucher.payment_mode}</td>
                            <td class="px-4 py-2 border">
                                <button class="text-blue-600 edit-btn" data-voucher-no="${voucher.voucher_no}">Edit</button>
                                <button class="text-red-500 ml-2 delete-btn" data-voucher-no="${voucher.voucher_no}">Delete</button>
                            </td>
                        `;
                        tbody.appendChild(row);
                    });

                    // Add event listeners for edit and delete buttons
                    document.querySelectorAll('.edit-btn').forEach(btn => {
                        btn.addEventListener('click', () => {
                            const voucherNo = btn.getAttribute('data-voucher-no');
                            fetchVoucherDetails(voucherNo);
                        });
                    });

                    document.querySelectorAll('.delete-btn').forEach(btn => {
                        btn.addEventListener('click', () => {
                            const voucherNo = btn.getAttribute('data-voucher-no');
                            if (confirm(`Are you sure you want to delete voucher ${voucherNo}?`)) {
                                deleteVoucher(voucherNo);
                            }
                        });
                    });
                })
                .catch(err => console.error('Error fetching vouchers:', err));
        }

        function fetchVoucherDetails(voucherNo) {
            fetch(`payment.php?action=fetch_voucher&voucher_no=${encodeURIComponent(voucherNo)}`)
                .then(res => res.json())
                .then(voucher => {
                    if (voucher) {
                        document.getElementById('voucherNo').value = voucher.voucher_no;
                        document.querySelector(`input[name="voucherType"][value="${voucher.voucher_type}"]`).checked = true;
                        document.getElementById('EDate').value = voucher.add_on;
                        document.getElementById('custName').value = voucher.c_name;
						document.getElementById('custType').value = voucher.c_type;
                        document.getElementById('custMobile').value = voucher.c_mobile;
                        document.getElementById('custUid').value = voucher.c_uid;
                        document.getElementById('village').value = voucher.village;
                        document.getElementById('block').value = voucher.block;
                        document.getElementById('district').value = voucher.dist;
                        document.getElementById('paymentMode').value = voucher.payment_mode;
                        document.getElementById('cAmount').value = voucher.amount;
                        document.getElementById('refNo').value = voucher.ref_no;
                        changeTheme();
                        fetchCustomerDetails(voucher.c_name);
                    }
                })
                .catch(err => console.error('Error fetching voucher details:', err));
        }

        function deleteVoucher(voucherNo) {
            fetch(`payment.php?action=delete_voucher&voucher_no=${encodeURIComponent(voucherNo)}`)
                .then(res => res.json())
                .then(res => {
                    if (res.status === 'success') {
                        alert('Voucher deleted successfully!');
                        resetAllFields();
                        fetchVoucherData();
                    } else {
                        alert('Error deleting voucher: ' + res.message);
                    }
                })
                .catch(err => alert('Error: ' + err.message));
        }

        // Reset all fields
        function resetAllFields() {
            document.getElementById('voucherNo').value = '';
            document.querySelector('input[name="voucherType"][value="Payment"]').checked = true;
            document.getElementById('EDate').value = today;
            document.getElementById('custName').value = '';
			document.getElementById('custType').value = '';
            document.getElementById('custMobile').value = '';
            document.getElementById('custUid').value = '';
            document.getElementById('village').value = '';
            document.getElementById('block').value = '';
            document.getElementById('district').value = '';
            document.getElementById('paymentMode').value = 'Cash';
            document.getElementById('cAmount').value = '';
            document.getElementById('refNo').value = '';
            document.getElementById('vendorPhoto').src = 'https://via.placeholder.com/64?text=Photo';
           	document.getElementById('totalVoucherAmount').value = '₹ 0.00';
            document.getElementById('paidAmount').value = '₹ 0.00';
			document.getElementById('netBalanceAmount').value = '₹ 0.00';
            changeTheme();
			fetch("payment.php?action=get_next_voucher")
            .then(response => response.json())
            .then(data => {
                document.getElementById("voucherNo").value = data.voucher_no;
            });
        }

        // Populate Datalists
        function populateDatalists() {
            const villages = ['Village A'];
            const blocks = ['Block X'];
            const districts = ['KushiNagar','MaharajGanj'];

            const villageList = document.getElementById('villages');
            villages.forEach(v => {
                const option = document.createElement('option');
                option.value = v;
                villageList.appendChild(option);
            });

            const blockList = document.getElementById('blocks');
            blocks.forEach(b => {
                const option = document.createElement('option');
                option.value = b;
                blockList.appendChild(option);
            });

            const districtList = document.getElementById('districts');
            districts.forEach(d => {
                const option = document.createElement('option');
                option.value = d;
                districtList.appendChild(option);
            });
        }

        // Save button logic
        document.getElementById("saveBtn").addEventListener("click", () => {
            const voucherNo = document.getElementById("voucherNo").value.trim();
            const customerName = document.getElementById("custName").value.trim();
            const amount = document.getElementById("cAmount").value.trim();

            if (!voucherNo) {
                alert("कृपया वाउचर नंबर भरें।");
                return;
            }
            if (!customerName) {
                alert("कृपया ग्राहक का नाम भरें।");
                return;
            }
            if (!amount || amount <= 0) {
                alert("कृपया वैध राशि भरें।");
                return;
            }

            const data = {
                voucher_no: voucherNo,
                voucher_type: document.querySelector('input[name="voucherType"]:checked').value,
                c_name: customerName,
				c_type: document.getElementById("custType").value,
                c_mobile: document.getElementById("custMobile").value,
                village: document.getElementById("village").value,
                block: document.getElementById("block").value,
                dist: document.getElementById("district").value,
                payment_mode: document.getElementById("paymentMode").value,
                c_amount: parseFloat(amount),
                ref_no: document.getElementById("refNo").value,
                c_uid: document.getElementById("custUid").value,
                add_on: document.getElementById("EDate").value,
                csrf_token: "dummy-token"
            };

            fetch("payment.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(data)
            })
                .then(res => res.json())
                .then(res => {
                    if (res.status === "success") {
                        alert(res.message);
                        resetAllFields();
                        fetchVoucherData();
                    } else {
                        alert("Error saving voucher: " + res.message);
                    }
                })
                .catch(err => alert("Error: " + err.message));
        });

        // Reset button logic
        document.getElementById("resetBtn").addEventListener("click", resetAllFields);

        // Initial load
        window.addEventListener('load', () => {
            populateDatalists();
            fetchVoucherData();
        });
    </script>
</body>
</html>