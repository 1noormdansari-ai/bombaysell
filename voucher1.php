<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database connection with error handling
try {
    $db = new SQLite3('database/product_system.db');
    $db->exec('PRAGMA foreign_keys = ON;');
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Handle GET actions
if (isset($_GET['action'])) {
    header('Content-Type: application/json');

    // Get next voucher number
    if ($_GET['action'] === 'get_next_voucher') {
        $result = $db->querySingle("SELECT voucher_no FROM voucher_master ORDER BY voucher_no DESC LIMIT 1");
        if ($result) {
            $number = intval(substr($result, 1));
            $newNumber = $number + 1;
        } else {
            $newNumber = 1;
        }
        $newVoucherNo = 'V' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
        echo json_encode(['voucher_no' => $newVoucherNo]);
        exit;
    }

    // Fetch vendor by name
    if ($_GET['action'] === 'fetch_vendor_by_name' && isset($_GET['c_name'])) {
        $vendorName = $_GET['c_name'];
        $stmt = $db->prepare("SELECT id, c_name, vendor_add, vendor_mobileno, c_uid, c_type FROM vendor_master WHERE c_name = :c_name");
        $stmt->bindValue(':c_name', $vendorName, SQLITE3_TEXT);
        $result = $stmt->execute();
        $vendor = $result->fetchArray(SQLITE3_ASSOC);
        if ($vendor) {
            $photoPath = file_exists("allimg/vendorimg/" . $vendor['c_uid'] . ".jpg")
                ? "allimg/vendorimg/" . $vendor['c_uid'] . ".jpg"
                : "https://via.placeholder.com/64?text=Photo";
            $vendor['photo'] = $photoPath;
            echo json_encode($vendor);
        } else {
            echo json_encode(null);
        }
        exit;
    }

    // Search vendor names for autocomplete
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

    // Get Items from table item_master
    if ($_GET['action'] === 'get_products') {
        $results = $db->query("SELECT item_name FROM item_master ORDER BY item_name ASC");
        $products = [];
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $products[] = $row['item_name'];
        }
        echo json_encode($products);
        exit;
    }

		// Get item rate by product name
if ($_GET['action'] === 'get_item_rate' && isset($_GET['product_name'])) {
    $productName = $_GET['product_name'];
    $stmt = $db->prepare("SELECT item_rate FROM item_master WHERE item_name = :product_name");
    $stmt->bindValue(':product_name', $productName, SQLITE3_TEXT);
    $result = $stmt->execute();
    $row = $result->fetchArray(SQLITE3_ASSOC);
    if ($row) {
        echo json_encode(['item_rate' => $row['item_rate']]);
    } else {
        echo json_encode(['item_rate' => 0]);
    }
    exit;
}

    // Get companies
    if ($_GET['action'] === 'get_companys') {
        $results = $db->query("SELECT company_name FROM company_master ORDER BY company_name ASC");
        $companies = [];
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $companies[] = $row['company_name'];
        }
        echo json_encode($companies);
        exit;
    }

    // Get stock availability
    if ($_GET['action'] === 'get_stock_availability' && isset($_GET['product_name'])) {
        $productName = $_GET['product_name'];
        $stmt = $db->prepare("
            SELECT product_name, 
                   SUM(CASE 
                       WHEN voucher_type IN ('purchase', 'saleReturn') THEN qty 
                       WHEN voucher_type IN ('sale', 'purchaseReturn') THEN -qty 
                       ELSE 0 
                   END) as available_stock
            FROM item_stock 
            WHERE product_name = :product_name
            GROUP BY product_name
        ");
        $stmt->bindValue(':product_name', $productName, SQLITE3_TEXT);
        $result = $stmt->execute();
        $stock = $result->fetchArray(SQLITE3_ASSOC);
        echo json_encode($stock ? ['product_name' => $stock['product_name'], 'available_stock' => $stock['available_stock']] : ['available_stock' => 0]);
        exit;
    }

    // Get voucher list for autocomplete
    if ($_GET['action'] === 'get_voucher_list' && isset($_GET['term'])) {
        $term = $_GET['term'] . '%';
        $stmt = $db->prepare("SELECT voucher_no FROM voucher_master WHERE voucher_no LIKE :term LIMIT 10");
        $stmt->bindValue(':term', $term, SQLITE3_TEXT);
        $result = $stmt->execute();
        $vouchers = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $vouchers[] = $row['voucher_no'];
        }
        echo json_encode($vouchers);
        exit;
    }

    // Get districts
    if ($_GET['action'] === 'get_districts') {
        $results = $db->query("SELECT DISTINCT dist FROM voucher_detail ORDER BY dist ASC");
        $districts = [];
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $districts[] = $row['dist'];
        }
        echo json_encode($districts);
        exit;
    }

    // Get blocks
    if ($_GET['action'] === 'get_blocks') {
        $results = $db->query("SELECT DISTINCT block FROM voucher_detail ORDER BY block ASC");
        $blocks = [];
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $blocks[] = $row['block'];
        }
        echo json_encode($blocks);
        exit;
    }

    // Get villages
    if ($_GET['action'] === 'get_villages') {
        $results = $db->query("SELECT DISTINCT village FROM voucher_detail ORDER BY village ASC");
        $villages = [];
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $villages[] = $row['village'];
        }
        echo json_encode($villages);
        exit;
    }

    // Get voucher master data
    if ($_GET['action'] === 'get_voucher_master') {
        $results = $db->query("SELECT voucher_no, voucher_type, c_name, village, block, dist, total_qty, total_amount, add_on FROM voucher_master ORDER BY add_on DESC");
        $vouchers = [];
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $vouchers[] = $row;
        }
        echo json_encode($vouchers);
        exit;
    }

    // Get voucher details for editing
    if ($_GET['action'] === 'get_voucher_details' && isset($_GET['voucher_no'])) {
        $voucherNo = $_GET['voucher_no'];
        $stmt = $db->prepare("SELECT voucher_no, voucher_type, c_name, village, block, dist, c_uid, c_mobile, payment_mode, ref_no, add_on FROM voucher_master WHERE voucher_no = :voucher_no");
        $stmt->bindValue(':voucher_no', $voucherNo, SQLITE3_TEXT);
        $result = $stmt->execute();
        $voucher = $result->fetchArray(SQLITE3_ASSOC);

        if ($voucher) {
            $stmtDetails = $db->prepare("SELECT product_name, company_name, qty, rate, amount FROM voucher_detail WHERE voucher_no = :voucher_no");
            $stmtDetails->bindValue(':voucher_no', $voucherNo, SQLITE3_TEXT);
            $resultDetails = $stmtDetails->execute();
            $products = [];
            while ($row = $resultDetails->fetchArray(SQLITE3_ASSOC)) {
                $products[] = $row;
            }
            $voucher['products'] = $products;
            echo json_encode($voucher);
        } else {
            echo json_encode(null);
        }
        exit;
    }

    // Delete voucher from all tables
    if ($_GET['action'] === 'delete_voucher' && isset($_GET['voucher_no'])) {
        $voucherNo = $_GET['voucher_no'];
        try {
            $db->exec('BEGIN TRANSACTION');

            $stmtMaster = $db->prepare("DELETE FROM voucher_master WHERE voucher_no = :voucher_no");
            $stmtMaster->bindValue(':voucher_no', $voucherNo, SQLITE3_TEXT);
            $stmtMaster->execute();

            $stmtDetail = $db->prepare("DELETE FROM voucher_detail WHERE voucher_no = :voucher_no");
            $stmtDetail->bindValue(':voucher_no', $voucherNo, SQLITE3_TEXT);
            $stmtDetail->execute();

            $stmtStock = $db->prepare("DELETE FROM item_stock WHERE voucher_no = :voucher_no");
            $stmtStock->bindValue(':voucher_no', $voucherNo, SQLITE3_TEXT);
            $stmtStock->execute();

            $stmtAmount = $db->prepare("DELETE FROM amount WHERE voucher_no = :voucher_no");
            $stmtAmount->bindValue(':voucher_no', $voucherNo, SQLITE3_TEXT);
            $stmtAmount->execute();

            $db->exec('COMMIT');
            echo json_encode(['status' => 'success', 'message' => 'Voucher deleted successfully']);
        } catch (Exception $e) {
            $db->exec('ROLLBACK');
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete voucher: ' . $e->getMessage()]);
        }
        exit;
    }
}

// Handle POST request for saving or updating voucher
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawData = file_get_contents("php://input");
    $data = json_decode($rawData, true);
    if (!isset($data['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'CSRF token missing']);
        exit;
    }

    try {
        $db->exec('BEGIN TRANSACTION');

        $total_qty = 0;
        $total_amount = 0;

        $stmtCheck = $db->prepare("SELECT COUNT(*) FROM voucher_master WHERE voucher_no = :voucher_no");
        $stmtCheck->bindValue(':voucher_no', $data['voucher_no'], SQLITE3_TEXT);
        $result = $stmtCheck->execute();
        $exists = $result->fetchArray(SQLITE3_NUM)[0] > 0;

        if ($exists) {
            $stmtDeleteDetail = $db->prepare("DELETE FROM voucher_detail WHERE voucher_no = :voucher_no");
            $stmtDeleteDetail->bindValue(':voucher_no', $data['voucher_no'], SQLITE3_TEXT);
            $stmtDeleteDetail->execute();

            $stmtDeleteMaster = $db->prepare("DELETE FROM voucher_master WHERE voucher_no = :voucher_no");
            $stmtDeleteMaster->bindValue(':voucher_no', $data['voucher_no'], SQLITE3_TEXT);
            $stmtDeleteMaster->execute();

            $stmtDeleteStock = $db->prepare("DELETE FROM item_stock WHERE voucher_no = :voucher_no");
            $stmtDeleteStock->bindValue(':voucher_no', $data['voucher_no'], SQLITE3_TEXT);
            $stmtDeleteStock->execute();

            $stmtDeleteAmount = $db->prepare("DELETE FROM amount WHERE voucher_no = :voucher_no");
            $stmtDeleteAmount->bindValue(':voucher_no', $data['voucher_no'], SQLITE3_TEXT);
            $stmtDeleteAmount->execute();
        }

        foreach ($data['products'] as $product) {
            $stmt = $db->prepare("INSERT INTO voucher_detail (voucher_no, voucher_type, c_name, village, block, dist, product_name, company_name, rate, qty, amount, c_uid, c_mobile, payment_mode, ref_no, add_on)
                                 VALUES (:voucher_no, :voucher_type, :c_name, :village, :block, :dist, :product_name, :company_name, :rate, :qty, :amount, :c_uid, :c_mobile, :payment_mode, :ref_no, :add_on)");
            $stmt->bindValue(':voucher_no', $data['voucher_no'], SQLITE3_TEXT);
            $stmt->bindValue(':voucher_type', $data['voucher_type'], SQLITE3_TEXT);
            $stmt->bindValue(':c_name', $data['c_name'], SQLITE3_TEXT);
            $stmt->bindValue(':village', $data['village'], SQLITE3_TEXT);
            $stmt->bindValue(':block', $data['block'], SQLITE3_TEXT);
            $stmt->bindValue(':dist', $data['dist'], SQLITE3_TEXT);
            $stmt->bindValue(':product_name', $product['product_name'], SQLITE3_TEXT);
            $stmt->bindValue(':company_name', $product['company_name'], SQLITE3_TEXT);
            $stmt->bindValue(':rate', $product['rate'], SQLITE3_FLOAT);
            $stmt->bindValue(':qty', $product['qty'], SQLITE3_INTEGER);
            $stmt->bindValue(':amount', $product['amount'], SQLITE3_FLOAT);
            $stmt->bindValue(':c_mobile', $data['c_mobile'], SQLITE3_TEXT);
			$stmt->bindValue(':c_uid', $data['c_uid'], SQLITE3_TEXT);
            $stmt->bindValue(':payment_mode', $data['payment_mode'], SQLITE3_TEXT);
            $stmt->bindValue(':ref_no', $data['ref_no'], SQLITE3_TEXT);
            $stmt->bindValue(':add_on', $data['add_on'], SQLITE3_TEXT);
            $stmt->execute();

            $total_qty += $product['qty'];
            $total_amount += $product['amount'];
        }

        $stmtMaster = $db->prepare("INSERT INTO voucher_master (voucher_no, voucher_type, c_name, village, block, dist, total_qty, total_amount, c_uid, c_type, c_mobile, payment_mode, ref_no, add_on)
                                    VALUES (:voucher_no, :voucher_type, :c_name, :village, :block, :dist, :total_qty, :total_amount, :c_uid, :c_type, :c_mobile, :payment_mode, :ref_no, :add_on)");
        $stmtMaster->bindValue(':voucher_no', $data['voucher_no'], SQLITE3_TEXT);
        $stmtMaster->bindValue(':voucher_type', $data['voucher_type'], SQLITE3_TEXT);
        $stmtMaster->bindValue(':c_name', $data['c_name'], SQLITE3_TEXT);
        $stmtMaster->bindValue(':village', $data['village'], SQLITE3_TEXT);
        $stmtMaster->bindValue(':block', $data['block'], SQLITE3_TEXT);
        $stmtMaster->bindValue(':dist', $data['dist'], SQLITE3_TEXT);
        $stmtMaster->bindValue(':total_qty', $total_qty, SQLITE3_FLOAT);
        $stmtMaster->bindValue(':total_amount', $total_amount, SQLITE3_FLOAT);
        $stmtMaster->bindValue(':c_mobile', $data['c_mobile'], SQLITE3_TEXT);
		$stmtMaster->bindValue(':c_type', $data['c_type'], SQLITE3_TEXT);
		$stmtMaster->bindValue(':c_uid', $data['c_uid'], SQLITE3_TEXT);
        $stmtMaster->bindValue(':payment_mode', $data['payment_mode'], SQLITE3_TEXT);
        $stmtMaster->bindValue(':ref_no', $data['ref_no'], SQLITE3_TEXT);
        $stmtMaster->bindValue(':add_on', $data['add_on'], SQLITE3_TEXT);
        $stmtMaster->execute();

        $stmtAmount = $db->prepare("INSERT INTO amount (voucher_no, voucher_type, village, block, dist, qty, amount, payment_mode, ref_no, add_on)
                                    VALUES (:voucher_no, :voucher_type, :village, :block, :dist, :qty, :amount, :payment_mode, :ref_no, :add_on)");
        $stmtAmount->bindValue(':voucher_no', $data['voucher_no'], SQLITE3_TEXT);
        $stmtAmount->bindValue(':voucher_type', $data['voucher_type'], SQLITE3_TEXT);
        $stmtAmount->bindValue(':village', $data['village'], SQLITE3_TEXT);
        $stmtAmount->bindValue(':block', $data['block'], SQLITE3_TEXT);
        $stmtAmount->bindValue(':dist', $data['dist'], SQLITE3_TEXT);
        $stmtAmount->bindValue(':qty', $total_qty, SQLITE3_FLOAT);
        $stmtAmount->bindValue(':amount', $total_amount, SQLITE3_FLOAT);
        $stmtAmount->bindValue(':payment_mode', $data['payment_mode'], SQLITE3_TEXT);
        $stmtAmount->bindValue(':ref_no', $data['ref_no'], SQLITE3_TEXT);
        $stmtAmount->bindValue(':add_on', $data['add_on'], SQLITE3_TEXT);
        $stmtAmount->execute();

        foreach ($data['products'] as $product) {
            $stock = $db->prepare("INSERT INTO item_stock (voucher_no, voucher_type, product_name, company_name, qty, payment_mode, ref_no, add_on)
                                   VALUES (:voucher_no, :voucher_type, :product_name, :company_name, :qty, :payment_mode, :ref_no, :add_on)");
            $stock->bindValue(':voucher_no', $data['voucher_no'], SQLITE3_TEXT);
            $stock->bindValue(':voucher_type', $data['voucher_type'], SQLITE3_TEXT);
            $stock->bindValue(':product_name', $product['product_name'], SQLITE3_TEXT);
            $stock->bindValue(':company_name', $product['company_name'], SQLITE3_TEXT);
            $stock->bindValue(':qty', $product['qty'], SQLITE3_FLOAT);
            $stock->bindValue(':payment_mode', $data['payment_mode'], SQLITE3_TEXT);
            $stock->bindValue(':ref_no', $data['ref_no'], SQLITE3_TEXT);
            $stock->bindValue(':add_on', $data['add_on'], SQLITE3_TEXT);
            $stock->execute();
            error_log("Inserting into item_stock: voucher_no={$data['voucher_no']}, product_name={$product['product_name']}, qty={$product['qty']}, voucher_type={$data['voucher_type']}");
        }

        $db->exec('COMMIT');
        echo json_encode(['status' => 'success', 'message' => 'Voucher saved successfully']);
    } catch (Exception $e) {
        $db->exec('ROLLBACK');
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
    <title>Voucher Entry - Tailwind CSS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        #voucherSummaryTable tbody tr:nth-child(odd) {
            background-color: #f9fafb;
        }
        #voucherSummaryTable tbody tr:nth-child(even) {
            background-color: #ffffff;
        }
        #voucherSummaryTable tbody tr {
            transition: transform 0.2s ease-in-out;
        }
        #voucherSummaryTable tbody tr:hover {
            transform: scale(1.02);
            z-index: 10;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .stock-negative { color: red; font-weight: bold; }
        .text-red-600 { color: #dc2626; }
        .text-orange-600 { color: #ea580c; }
        .text-green-600 { color: #16a34a; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
    <header class="bg-blue-700 text-white flex justify-between items-center px-4 h-12 select-none">
        <button aria-label="Home" class="font-semibold hover:bg-blue-800 px-3 py-1 rounded">🏠 Home</button>
        <div id="clock" class="font-mono text-lg" aria-live="polite" aria-atomic="true">--:--:--</div>
        <div></div>
    </header>

    <main class="flex-grow max-w-5xl mx-auto w-full p-4 space-y-8">
        <section id="voucherEntry" class="rounded-lg p-6 shadow transition-colors duration-300 bg-green-100" aria-label="Voucher Entry Section">
            <h2 class="text-xl font-bold border-b border-gray-300 pb-2 mb-4">Voucher Entry</h2>

            <fieldset class="flex flex-wrap gap-6 mb-6" aria-labelledby="voucher-type-label">
                <legend id="voucher-type-label" class="sr-only">Voucher Type</legend>
                <label class="flex items-center space-x-2 cursor-pointer w-full sm:w-auto">
                    <input type="radio" name="voucherType" value="sale" checked class="accent-red-600" />
                    <span>Sale</span>
                </label>
                <label class="flex items-center space-x-2 cursor-pointer w-full sm:w-auto">
                    <input type="radio" name="voucherType" value="saleReturn" class="accent-red-600" />
                    <span>Sale Return</span>
                </label>
                <label class="flex items-center space-x-2 cursor-pointer w-full sm:w-auto">
                    <input type="radio" name="voucherType" value="purchase" class="accent-green-600" />
                    <span>Purchase</span>
                </label>
                <label class="flex items-center space-x-2 cursor-pointer w-full sm:w-auto">
                    <input type="radio" name="voucherType" value="purchaseReturn" class="accent-red-600" />
                    <span>Purchase Return</span>
                </label>
                <label for="EDate" class="flex items-center space-x-2 cursor-pointer w-full sm:w-auto">Date</label>
                <div class="relative">
                    <input type="date" id="EDate" name="add_on" class="border rounded px-3 py-2 w-full" value="<?php echo date('Y-m-d'); ?>">
                </div>
            </fieldset>

            <div class="mb-6 relative">
                <label for="voucherNo" class="block font-semibold mb-1">Voucher No.</label>
                <input
                    type="text"
                    id="voucherNo"
                    name="voucher_no"
                    placeholder="Search or add new voucher no."
                    autocomplete="off"
                    class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    oninput="filterVoucherList()"
                    onfocus="showSuggestions()"
                    onblur="hideSuggestionsWithDelay()"
                />
                <ul id="voucherSuggestions" class="absolute z-10 w-full border bg-white max-h-40 overflow-y-auto hidden shadow-md rounded-md"></ul>
                <button
                    onclick="searchVoucher()"
                    class="absolute top-8 right-2 bg-blue-500 text-white px-3 py-1 rounded-md hover:bg-blue-600 text-sm"
                >
                    Search
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                <div>
                    <label for="district" class="block font-semibold mb-1 text-center sm:text-left">District</label>
                    <input list="districts" id="district" name="dist" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Select or type District">
                    <datalist id="districts"></datalist>
                </div>
                <div>
                    <label for="block" class="block font-semibold mb-1 text-center sm:text-left">Block</label>
                    <input list="blocks" id="block" name="block" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Select or type Block">
                    <datalist id="blocks"></datalist>
                </div>
                <div>
                    <label for="village" class="block font-semibold mb-1 text-center sm:text-left">Village</label>
                    <input list="villages" id="village" name="village" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Select or type Village">
                    <datalist id="villages"></datalist>
                </div>
            </div>

            <h3 class="text-lg font-semibold border-b border-gray-300 pb-1 mb-4">Customer / Supplier</h3>
            <div class="flex flex-wrap gap-4 items-center mb-6">
                <div class="flex-1 min-w-[180px] relative">
                    <label for="custName" class="block font-semibold mb-1">Name</label>
                    <input
                        type="text"
                        id="custName"
                        name="c_name"
                        placeholder="Customer or Supplier name"
                        autocomplete="off"
                        class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                    <ul id="custNameSuggestions" class="absolute top-full left-0 right-0 max-h-60 overflow-y-auto bg-white border border-t-0 border-gray-300 rounded-b-md shadow-lg z-50 hidden"></ul>
                </div>
				
				<div class="flex-1 min-w-[220px]">
                    <label for="custUid" class="block font-semibold mb-1">Type</label>
                    <input
                        type="text"
                        id="custType"
						name="c_type"
                        placeholder="Type"
                        readonly
                        class="w-full bg-gray-100 border border-gray-300 rounded-md px-3 py-2"
                    />
                </div>
				
				
				<div class="flex-1 min-w-[220px]">
                    <label for="custUid" class="block font-semibold mb-1">UID</label>
                    <input
                        type="text"
                        id="custUid"
						name="c_uid"
                        placeholder="UID"
                        readonly
                        class="w-full bg-gray-100 border border-gray-300 rounded-md px-3 py-2"
                    />
                </div>
				
				<div class="flex-1 min-w-[160px]">
                    <label for="custMobile" class="block font-semibold mb-1">Mobile</label>
                    <input
                        type="tel"
                        id="custMobile"
                        name="c_mobile"
                        placeholder="Mobile No."
                        readonly
                        class="w-full bg-gray-100 border border-gray-300 rounded-md px-3 py-2"
                    />
                </div>
				
                <div class="flex-1 min-w-[220px]">
                    <label for="custAddress" class="block font-semibold mb-1">Address</label>
                    <input
                        type="text"
                        id="custAddress"
                        placeholder="Address"
                        readonly
                        class="w-full bg-gray-100 border border-gray-300 rounded-md px-3 py-2"
                    />
                </div>
                
                <div class="w-16 h-16 rounded-md border border-gray-300 overflow-hidden flex-shrink-0">
                    <img id="vendorPhoto" src="https://via.placeholder.com/64?text=Photo" alt="Customer Photo" class="w-full h-full object-cover" />
                </div>
            </div>

            <h3 class="text-lg font-semibold border-b border-gray-300 pb-1 mb-3">Products</h3>
            <div class="overflow-x-auto max-w-full">
                <table id="productsTable" class="min-w-full border border-gray-300 rounded-md text-sm text-left" aria-label="Products Entry Table">
                    <thead class="bg-gray-200">
                        <tr>
                            <th class="border border-gray-300 px-2 py-1 min-w-[50px] whitespace-nowrap">S.No</th>
                            <th class="border border-gray-300 px-2 py-1 min-w-[150px] whitespace-nowrap">Product Name</th>
                            <th class="border border-gray-300 px-2 py-1 min-w-[130px] whitespace-nowrap">Company</th>
                            <th class="border border-gray-300 px-2 py-1 min-w-[80px] whitespace-nowrap">Stock</th>
                            <th class="border border-gray-300 px-2 py-1 min-w-[80px] whitespace-nowrap" id="qtyHeader">In Qty</th>
                            <th class="border border-gray-300 px-2 py-1 min-w-[80px] whitespace-nowrap">Rate</th>
                            <th class="border border-gray-300 px-2 py-1 min-w-[100px] whitespace-nowrap">Amount</th>
                            <th class="border border-gray-300 px-2 py-1 min-w-[40px] whitespace-nowrap">❌</th>
                        </tr>
                    </thead>
                    <tbody id="productsBody" class="bg-white"></tbody>
                    <tfoot>
                        <tr class="font-semibold bg-gray-100">
                            <td colspan="4" class="text-right px-2 py-1">Total</td>
                            <td id="totalQty" class="border border-gray-300 px-2 py-1">0</td>
                            <td></td>
                            <td id="totalAmount" class="border border-gray-300 px-2 py-1">0.00</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <button id="addRowBtn" type="button" class="mt-3 inline-block px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                + Add Product
            </button>
            <datalist id="productList"></datalist>
            <datalist id="companyList"></datalist>

            <fieldset class="mt-6 space-y-2">
                <legend class="font-semibold">Payment Mode</legend>
                <label class="inline-flex items-center space-x-2">
                    <input type="radio" id="paymentMode" name="paymentMode" value="cash" checked class="accent-green-600" />
                    <span>Cash</span>
                </label>
                <label class="inline-flex items-center space-x-2">
                    <input type="radio" id="paymentMode" name="paymentMode" value="online" class="accent-blue-600" />
                    <span>Online Payment</span>
                </label>
                <label class="inline-flex items-center space-x-2">
                    <input type="radio" id="paymentMode" name="paymentMode" value="other" class="accent-blue-600" />
                    <span>Other</span>
                </label>
            </fieldset>

            <div class="mt-4 mb-6">
                <label for="referenceNo" class="block font-semibold mb-1">Reference Number</label>
                <input
                    type="text"
                    id="refNo"
                    name="ref_no"
                    placeholder="Reference Number (if any)"
                    class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
            </div>

            <div class="flex justify-end gap-2">
                <button id="saveBtn" type="button" class="px-5 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                    Save
                </button>
                <button id="resetBtn" type="button" class="px-5 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition">
                    Reset All
                </button>
            </div>
        </section>

        <section class="rounded-lg p-6 shadow bg-white" aria-label="Voucher Summary Section">
            <h2 class="text-xl font-bold border-b border-gray-300 pb-2 mb-4">Voucher Summary</h2>
            <div class="overflow-x-auto p-4">
                <table id="voucherSummaryTable" class="min-w-full border border-gray-300 text-sm text-left divide-y divide-gray-300">
                    <thead class="bg-gray-200">
                        <tr>
                            <th class="px-4 py-2 border-r border-gray-300">Voucher No</th>
                            <th class="px-4 py-2 border-r border-gray-300">Type</th>
                            <th class="px-4 py-2 border-r border-gray-300">Customer</th>
                            <th class="px-4 py-2 border-r border-gray-300">Village</th>
                            <th class="px-4 py-2 border-r border-gray-300">Block</th>
                            <th class="px-4 py-2 border-r border-gray-300">District</th>
                            <th class="px-4 py-2 border-r border-gray-300 text-right">Qty</th>
                            <th class="px-4 py-2 border-r border-gray-300 text-right">Amount</th>
                            <th class="px-4 py-2 border-r border-gray-300">Date</th>
                            <th class="px-4 py-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="voucherSummaryBody" class="divide-y divide-gray-300">
                        <tr><td colspan="10" class="text-center">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
	
	function fetchVoucherData() {
            $.ajax({
                url: 'voucher1.php?action=get_voucher_master',
                method: 'GET',
                dataType: 'json',
                success: function (data) {
                    const tbody = $('#voucherSummaryBody');
                    tbody.empty();

                    if (!data || data.length === 0) {
                        tbody.append('<tr><td colspan="10" class="text-center">No records found</td></tr>');
                        return;
                    }

                    data.forEach(row => {
                        const tr = `
                            <tr>
                                <td class="px-4 py-2 border-r border-gray-300">${row.voucher_no}</td>
                                <td class="px-4 py-2 border-r border-gray-300">${row.voucher_type}</td>
                                <td class="px-4 py-2 border-r border-gray-300">${row.c_name}</td>
                                <td class="px-4 py-2 border-r border-gray-300">${row.village}</td>
                                <td class="px-4 py-2 border-r border-gray-300">${row.block}</td>
                                <td class="px-4 py-2 border-r border-gray-300">${row.dist}</td>
                                <td class="px-4 py-2 border-r border-gray-300 text-right">${row.total_qty}</td>
                                <td class="px-4 py-2 border-r border-gray-300 text-right">${row.total_amount}</td>
                                <td class="px-4 py-2 border-r border-gray-300">${row.add_on}</td>
                                <td class="px-4 py-2 space-x-1">
                                    <button class="edit-btn bg-blue-500 hover:bg-blue-600 text-white text-xs px-2 py-1 rounded" data-voucher-no="${row.voucher_no}">Edit</button>
                                    <button class="delete-btn bg-red-500 hover:bg-red-600 text-white text-xs px-2 py-1 rounded" data-voucher-no="${row.voucher_no}">Delete</button>
                                    <button class="pdf-btn bg-purple-500 hover:bg-purple-600 text-white text-xs px-2 py-1 rounded" data-voucher-no="${row.voucher_no}">Bill</button>
                                </td>
                            </tr>
                        `;
                        tbody.append(tr);
                    });
                },
                error: function (xhr, status, error) {
                    console.error("Failed to fetch data:", error);
                    $('#voucherSummaryBody').html('<tr><td colspan="10" class="text-center text-red-500">Error loading data</td></tr>');
                }
            });
        }
	
	
    $(document).ready(function () {
        fetchVoucherData();

        $('#voucherSummaryTable tbody').on('touchstart', 'tr', function () {
            $(this).css('transform', 'scale(1.02)');
        });

        $('#voucherSummaryTable tbody').on('touchend', 'tr', function () {
            $(this).css('transform', 'scale(1)');
        });

        

        $('#voucherSummaryBody').on('click', '.edit-btn', function () {
            const voucherNo = $(this).data('voucher-no');
            fetchVoucherDetails(voucherNo);
        });

        $('#voucherSummaryBody').on('click', '.delete-btn', function () {
            const voucherNo = $(this).data('voucher-no');
            if (confirm("Are you sure you want to delete voucher: " + voucherNo + "?")) {
                deleteVoucher(voucherNo);
            }
        });

       function fetchVoucherDetails(voucherNo) {
            $.ajax({
                url: `voucher1.php?action=get_voucher_details&voucher_no=${encodeURIComponent(voucherNo)}`,
                method: 'GET',
                dataType: 'json',
               success: function (data) {
            if (data) {
                $('#voucherNo').val(data.voucher_no);
                $(`input[name="voucherType"][value="${data.voucher_type}"]`).prop('checked', true).trigger('change');
                $('#custName').val(data.c_name);
                $('#village').val(data.village);
                $('#block').val(data.block);
                $('#district').val(data.dist);
				$('#custType').val(data.c_type);
				$('#custUid').val(data.c_uid);
                $('#custMobile').val(data.c_mobile);
                $('#refNo').val(data.ref_no);
                $('#EDate').val(data.add_on);

                fetchCustomerDetails(data.c_name);

                $('#productsBody').empty();
                productRowId = 0;

                data.products.forEach(product => {
                    addProductRow();
                    const row = $('#productsBody tr:last');
                    const productInput = row.find('td:nth-child(2) input');
                    productInput.val(product.product_name);
                    row.find('td:nth-child(3) input').val(product.company_name);
                    row.find('td:nth-child(5) input').val(product.qty);
                    row.find('td:nth-child(6) input').val(product.rate);
                    row.find('td:nth-child(7) input').val(product.amount);

                    // Fetch stock availability for this product
                    fetchStockAvailability(productInput[0], row[0]);
                });

                updateTotals();
                updateVoucherTypeUI();
            } else {
                alert('Voucher not found.');
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching voucher details:', error);
            alert('Failed to load voucher details.');
                }
            });
        }

        function deleteVoucher(voucherNo) {
            $.ajax({
                url: `voucher1.php?action=delete_voucher&voucher_no=${encodeURIComponent(voucherNo)}`,
                method: 'GET',
                dataType: 'json',
                success: function (response) {
                    if (response.status === 'success') {
                        alert(response.message);
                        fetchVoucherData();
                        resetAllFields();
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function (xhr, status, error) {
                    console.error('Error deleting voucher:', error);
                    alert('Failed to delete voucher.');
                }
            });
        }

        $('#voucherSummaryBody').on('click', '.pdf-btn', function () {
            const voucherNo = $(this).data('voucher-no');
            window.open('print.php?voucher_no=' + encodeURIComponent(voucherNo), '_blank', 'width=600,height=600');
        });
    });

    document.addEventListener("DOMContentLoaded", () => {
        fetch("voucher1.php?action=get_next_voucher")
            .then(response => response.json())
            .then(data => {
                document.getElementById("voucherNo").value = data.voucher_no;
            })
            .catch(err => console.error("Error fetching voucher number:", err));

        fetchProductNames();
        fetchCompanyNames();
        fetchDistricts();
        fetchBlocks();
        fetchVillages();
        addProductRow();
        updateVoucherTypeUI();
        updateClock();
    });

    function updateClock() {
        const clockEl = document.getElementById("clock");
        const now = new Date();
        clockEl.textContent = now.toLocaleTimeString();
        setTimeout(updateClock, 1000);
    }

    function fetchProductNames() {
        fetch("voucher1.php?action=get_products")
            .then(response => response.json())
            .then(data => {
                const datalist = document.getElementById("productList");
                datalist.innerHTML = "";
                data.slice(0, 3).forEach(item => {
                    const option = document.createElement("option");
                    option.value = item;
                    datalist.appendChild(option);
                });
            })
            .catch(error => console.error("Error fetching product names:", error));
    }

    function fetchCompanyNames() {
        fetch("voucher1.php?action=get_companys")
            .then(response => response.json())
            .then(data => {
                const datalist = document.getElementById("companyList");
                datalist.innerHTML = "";
                data.forEach(company => {
                    const option = document.createElement("option");
                    option.value = company;
                    datalist.appendChild(option);
                });
            })
            .catch(error => console.error("Error fetching company names:", error));
    }

    function fetchDistricts() {
        fetch("voucher1.php?action=get_districts")
            .then(response => response.json())
            .then(data => {
                const datalist = document.getElementById("districts");
                datalist.innerHTML = "";
                data.forEach(district => {
                    const option = document.createElement("option");
                    option.value = district;
                    datalist.appendChild(option);
                });
            })
            .catch(error => console.error("Error fetching districts:", error));
    }

    function fetchBlocks() {
        fetch("voucher1.php?action=get_blocks")
            .then(response => response.json())
            .then(data => {
                const datalist = document.getElementById("blocks");
                datalist.innerHTML = "";
                data.forEach(block => {
                    const option = document.createElement("option");
                    option.value = block;
                    datalist.appendChild(option);
                });
            })
            .catch(error => console.error("Error fetching blocks:", error));
    }

    function fetchVillages() {
        fetch("voucher1.php?action=get_villages")
            .then(response => response.json())
            .then(data => {
                const datalist = document.getElementById("villages");
                datalist.innerHTML = "";
                data.forEach(village => {
                    const option = document.createElement("option");
                    option.value = village;
                    datalist.appendChild(option);
                });
            })
            .catch(error => console.error("Error fetching villages:", error));
    }
	
	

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

            fetch(`voucher1.php?action=search_c_names&term=${encodeURIComponent(query)}`)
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
                        li.className = 'px-4 py-2 cursor-pointer hover:bg-blue-100';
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
            setTimeout(() => suggestionsBox.classList.add('hidden'), 150);
        });

        function fetchCustomerDetails(name) {
            fetch(`voucher1.php?action=fetch_vendor_by_name&c_name=${encodeURIComponent(name)}`)
                .then(res => res.json())
                .then(data => {
                    if (data && data.c_name) {
						document.getElementById('custType').value = data.c_type || '';
                        document.getElementById('custAddress').value = data.vendor_add || '';
						document.getElementById('custUid').value = data.c_uid || '';
                        document.getElementById('custMobile').value = data.vendor_mobileno || '';
                        document.getElementById('vendorPhoto').src = data.photo || 'https://via.placeholder.com/64?text=Photo';
                    } else {
                        clearCustomerDetails();
                    }
                })
                .catch(() => clearCustomerDetails());
        }

        function clearCustomerDetails() {
			document.getElementById('custtype').value = '';
			document.getElementById('custUid').value = '';
            document.getElementById('custAddress').value = '';
            document.getElementById('custMobile').value = '';
            document.getElementById('vendorPhoto').src = 'https://via.placeholder.com/64?text=Photo';
        }

    const voucherInput = document.getElementById("voucherNo");
    const suggestionBox = document.getElementById("voucherSuggestions");

    function filterVoucherList() {
        const keyword = voucherInput.value.trim().toLowerCase();
        suggestionBox.innerHTML = "";

        fetch(`voucher1.php?action=get_voucher_list&term=${encodeURIComponent(keyword)}`)
            .then(res => res.json())
            .then(vouchers => {
                if (vouchers.length === 0) {
                    suggestionBox.classList.add("hidden");
                    return;
                }
                vouchers.forEach(v => {
                    const li = document.createElement("li");
                    li.textContent = v;
                    li.className = "px-4 py-2 hover:bg-blue-100 cursor-pointer";
                    li.onclick = () => {
                        voucherInput.value = v;
                        suggestionBox.classList.add("hidden");
                    };
                    suggestionBox.appendChild(li);
                });
                suggestionBox.classList.remove("hidden");
            })
            .catch(err => console.error("Error fetching voucher list:", err));
    }

    function showSuggestions() {
        if (voucherInput.value.trim() === "") {
            filterVoucherList();
        }
    }

    function hideSuggestionsWithDelay() {
        setTimeout(() => suggestionBox.classList.add("hidden"), 200);
    }

    function searchVoucher() {
        const val = voucherInput.value.trim();
        if (val === "") {
            alert("Please enter or select a voucher number.");
            return;
        }
        alert("Search for voucher: " + val);
    }

    let productRowId = 0;

    function addProductRow() {
		
		 
    // 🔍 VALIDATION SECTION (START)
    const lastRow = document.querySelector("#productsBody tr:last-child");

    if (lastRow) {
        const lastProductName = lastRow.querySelector('input[name="product_name[]"]');
        const lastRate = lastRow.querySelector('input[name="rate[]"]');

        if (!lastProductName.value.trim()) {
            alert("कृपया पिछले प्रोडक्ट का नाम भरें।");
            lastProductName.focus();
            return;
        }

        if (!lastRate.value.trim() || parseFloat(lastRate.value) <= 0) {
            alert("कृपया पिछले प्रोडक्ट की मात्रा (Qty) / मूल्य(Rate) सही से भरें।");
            lastQty.focus();
            return;
        }
    }
    // 🔍 VALIDATION SECTION (END)
    
		
		
		
        productRowId++;
        const tbody = document.getElementById("productsBody");
        const tr = document.createElement("tr");
        tr.dataset.rowId = productRowId;

        const tdSerial = document.createElement("td");
        tdSerial.className = "border border-gray-300 px-2 py-1 text-center";
        tdSerial.textContent = productRowId;
        tr.appendChild(tdSerial);

        const tdProdName = document.createElement("td");
        tdProdName.className = "border border-gray-300 px-2 py-1";
        const inputProdName = document.createElement("input");
        inputProdName.type = "text";
        inputProdName.name = "product_name[]";
        inputProdName.placeholder = "Search product";
        inputProdName.className = "w-full border border-gray-300 rounded px-2 py-1 focus:outline-none focus:ring-2 focus:ring-blue-500";
        inputProdName.setAttribute("list", "productList");
        inputProdName.autocomplete = "off";
        inputProdName.addEventListener("input", () => fetchStockAvailability(inputProdName, tr));
		inputProdName.addEventListener("input", () =>fetchItemRate(inputProdName, tr));
        tdProdName.appendChild(inputProdName);
        tr.appendChild(tdProdName);

        const tdCompany = document.createElement("td");
        tdCompany.className = "border border-gray-300 px-2 py-1";
        const inputCompany = document.createElement("input");
        inputCompany.type = "text";
        inputCompany.name = "company_name[]";
        inputCompany.placeholder = "Search Company";
        inputCompany.className = "w-full border border-gray-300 rounded px-2 py-1 focus:outline-none focus:ring-2 focus:ring-blue-300";
        inputCompany.setAttribute("list", "companyList");
        tdCompany.appendChild(inputCompany);
        tr.appendChild(tdCompany);

        const tdStock = document.createElement("td");
        tdStock.className = "border border-gray-300 px-2 py-1 text-center";
        const spanStock = document.createElement("span");
        spanStock.textContent = "0";
        tdStock.appendChild(spanStock);
        tr.appendChild(tdStock);

        const tdQty = document.createElement("td");
        tdQty.className = "border border-gray-300 px-2 py-1 text-center";
        const inputQty = document.createElement("input");
        inputQty.type = "number";
        inputQty.name = "qty[]";
        inputQty.min = "0";
        inputQty.value = "0";
        inputQty.className = "w-full px-2 py-1 rounded border border-gray-300 text-center";
        inputQty.addEventListener("input", updateAmount);
        tdQty.appendChild(inputQty);
        tr.appendChild(tdQty);

        const tdRate = document.createElement("td");
        tdRate.className = "border border-gray-300 px-2 py-1 text-center";
        const inputRate = document.createElement("input");
        inputRate.type = "number";
        inputRate.name = "rate[]";
        inputRate.min = "0";
        inputRate.value = "0";
        inputRate.className = "w-full px-2 py-1 rounded border border-gray-300 text-center";
        inputRate.addEventListener("input", updateAmount);
        tdRate.appendChild(inputRate);
        tr.appendChild(tdRate);

        const tdAmount = document.createElement("td");
        tdAmount.className = "border border-gray-300 px-2 py-1 text-right font-semibold";
        const inputAmount = document.createElement("input");
        inputAmount.type = "number";
        inputAmount.name = "amount[]";
        inputAmount.readOnly = true;
        inputAmount.value = "0";
        inputAmount.className = "w-full bg-gray-100 px-2 py-1 rounded border border-gray-300 text-right font-semibold";
        tdAmount.appendChild(inputAmount);
        tr.appendChild(tdAmount);

        const tdDelete = document.createElement("td");
        tdDelete.className = "border border-gray-300 px-2 py-1 text-center";
        const deleteBtn = document.createElement("button");
        deleteBtn.innerHTML = "❌";
        deleteBtn.className = "text-red-600 font-bold text-lg rounded-full hover:bg-red-100 w-7 h-7 flex items-center justify-center mx-auto";
        deleteBtn.addEventListener("click", () => {
            tr.remove();
            updateSerialNumbers();
            updateTotals();
        });
        tdDelete.appendChild(deleteBtn);
        tr.appendChild(tdDelete);

        tbody.appendChild(tr);
        updateSerialNumbers();
        updateTotals();
    }
	
		let debounceTimeout;
function fetchItemRate(input, row) {
    clearTimeout(debounceTimeout);
    debounceTimeout = setTimeout(() => {
        const productName = input.value.trim();
        const rateInput = row.querySelector("td:nth-child(6) input");

        if (productName === "") {
            rateInput.value = "0.00";
            updateAmount({ target: rateInput });
            return;
        }

        fetch(`voucher1.php?action=get_item_rate&product_name=${encodeURIComponent(productName)}`)
            .then(res => res.json())
            .then(data => {
                rateInput.value = parseFloat(data.item_rate).toFixed(2) || "0.00";
                updateAmount({ target: rateInput });
            })
            .catch(err => {
                console.error("Error fetching item rate:", err);
                rateInput.value = "0.00";
                updateAmount({ target: rateInput });
            });
    }, 300); // 300ms debounce
}

function fetchItemRate(input, row) {
    const productName = input.value.trim();
    const rateInput = row.querySelector("td:nth-child(6) input");

    if (productName === "") {
        rateInput.value = "0";
        updateAmount({ target: rateInput });
        return;
    }

    fetch(`voucher1.php?action=get_item_rate&product_name=${encodeURIComponent(productName)}`)
        .then(res => res.json())
        .then(data => {
            rateInput.value = parseFloat(data.item_rate).toFixed(2) || "0.00";
            updateAmount({ target: rateInput });
        })
        .catch(err => {
            console.error("Error fetching item rate:", err);
            rateInput.value = "0.00";
            updateAmount({ target: rateInput });
        });
}
	
	

    function fetchStockAvailability(input, row) {
        const productName = input.value.trim();
        if (productName === "") {
            row.querySelector("td:nth-child(4) span").textContent = "0";
            row.querySelector("td:nth-child(4) span").className = "";
            return;
        }

        fetch(`voucher1.php?action=get_stock_availability&product_name=${encodeURIComponent(productName)}`)
            .then(res => res.json())
            .then(data => {
                const stockSpan = row.querySelector("td:nth-child(4) span");
                const stock = data.available_stock || 0;
                stockSpan.textContent = stock;
                stockSpan.className = "";
                if (stock < 0) {
                    stockSpan.classList.add("stock-negative");
                    stockSpan.title = "Negative Stock";
                } else if (stock === 0) {
                    stockSpan.classList.add("text-red-600");
                    stockSpan.title = "Out of Stock";
                } else if (stock < 10) {
                    stockSpan.classList.add("text-orange-600");
                    stockSpan.title = "Low Stock";
                } else {
                    stockSpan.classList.add("text-green-600");
                    stockSpan.title = "In Stock";
                }
            })
            .catch(err => {
                console.error("Error fetching stock:", err);
                row.querySelector("td:nth-child(4) span").textContent = "0";
                row.querySelector("td:nth-child(4) span").className = "";
            });
    }

    function updateSerialNumbers() {
        const tbody = document.getElementById("productsBody");
        const rows = tbody.querySelectorAll("tr");
        rows.forEach((row, index) => {
            const serialCell = row.querySelector("td:first-child");
            if (serialCell) {
                serialCell.textContent = index + 1;
            }
        });
    }

    function updateAmount(e) {
        const tr = e.target.closest("tr");
        const qty = parseFloat(tr.querySelector("td:nth-child(5) input").value) || 0;
        const rate = parseFloat(tr.querySelector("td:nth-child(6) input").value) || 0;
        const amountInput = tr.querySelector("td:nth-child(7) input");
        amountInput.value = (qty * rate).toFixed(2);
        updateTotals();
    }

    function updateTotals() {
        let totalQty = 0;
        let totalAmount = 0;
        const rows = document.getElementById('productsBody').querySelectorAll('tr');
        rows.forEach(row => {
            const qty = parseFloat(row.querySelector('td:nth-child(5) input').value) || 0;
            const amount = parseFloat(row.querySelector('td:nth-child(7) input').value) || 0;
            totalQty += qty;
            totalAmount += amount;
        });
        document.getElementById('totalQty').textContent = totalQty;
        document.getElementById('totalAmount').textContent = totalAmount.toFixed(2);
    }

    function updateVoucherTypeUI() {
        const type = document.querySelector('input[name="voucherType"]:checked').value;
        const section = document.getElementById("voucherEntry");
        const qtyHeader = document.getElementById("qtyHeader");
        section.classList.remove("bg-green-100", "bg-red-100");
        if (type === "purchase" || type === "purchaseReturn") {
            section.classList.add("bg-green-100");
            qtyHeader.textContent = "In Qty";
        } else if (type === "sale" || type === "saleReturn") {
            section.classList.add("bg-red-100");
            qtyHeader.textContent = "Out Qty";
        }
    }

    function resetAllFields() {
        document.getElementById("voucherNo").value = "";
        document.getElementById("custName").value = "";
        document.getElementById("custAddress").value = "";
        document.getElementById("custMobile").value = "";
        document.getElementById("district").value = "";
        document.getElementById("block").value = "";
        document.getElementById("village").value = "";
        document.getElementById("refNo").value = "";
        document.querySelector('input[name="paymentMode"][value="cash"]').checked = true;
        document.getElementById("productsBody").innerHTML = "";
        productRowId = 0;
        addProductRow();
        updateTotals();
        fetch("voucher1.php?action=get_next_voucher")
            .then(response => response.json())
            .then(data => {
                document.getElementById("voucherNo").value = data.voucher_no;
            });
    }

    document.getElementById("addRowBtn").addEventListener("click", addProductRow);
    document.getElementById("resetBtn").addEventListener("click", resetAllFields);
    document.querySelectorAll('input[name="voucherType"]').forEach(radio => {
        radio.addEventListener("change", updateVoucherTypeUI);
    });


// Save button logic

    document.getElementById("saveBtn").addEventListener("click", () => {
        const rows = document.getElementById("productsBody").querySelectorAll("tr");
        const voucherType = document.querySelector('input[name="voucherType"]:checked').value;
        let isValid = true;
		
		// === Step 0: Basic Required Fields Check ===
    const voucherNo = document.getElementById("voucherNo").value.trim();
    const customerName = document.getElementById("custName").value.trim();

    if (!voucherNo) {
        alert("कृपया वाउचर नंबर भरें।");
        return;
    }
    if (!customerName) {
        alert("कृपया ग्राहक का नाम भरें।");
        return;
    }

        if (voucherType === "sale" || voucherType === "purchaseReturn") {
            rows.forEach(row => {
                const productName = row.querySelector('td:nth-child(2) input').value;
                const qty = parseFloat(row.querySelector('td:nth-child(5) input').value) || 0;
                const stock = parseFloat(row.querySelector('td:nth-child(4) span').textContent) || 0;
                if (qty > stock) {
                    alert(`प्रोडक्ट ${productName} का स्टॉक अपर्याप्त है। उपलब्ध: ${stock}, माँगी गई: ${qty}`);
                    isValid = false;
                }
            });
        }
		
		// === Step 2: Product Lines Required Validation ===
    if (rows.length === 0) {
        alert("कम से कम एक प्रोडक्ट लाइन जोड़ें।");
        return;
    }
		for (let index = 0; index < rows.length; index++) {
    const row = rows[index];
    const productName = row.querySelector('td:nth-child(2) input').value.trim();
    const qty = parseFloat(row.querySelector('td:nth-child(5) input').value) || 0;
	const rate = parseFloat(row.querySelector('td:nth-child(6) input').value) || 0;
    if (!productName) {
        alert(`लाइन ${index + 1} में प्रोडक्ट नाम नहीं भरा गया है।`);
        return;
    }

    if (qty <= 0) {
        alert(`लाइन ${index + 1} में मात्रा (Qty) सही नहीं है।`);
        return;
    }

		if (rate <= 0) {
            alert(`लाइन ${index + 1} में मूल्य (Rate) 0 है।`);
            isValid = false;
        }
    }
	
	

        if (!isValid) return;

        const products = [];
        rows.forEach(row => {
            products.push({
                product_name: row.querySelector('td:nth-child(2) input').value,
                company_name: row.querySelector('td:nth-child(3) input').value,
                qty: row.querySelector('td:nth-child(5) input').value,
                rate: row.querySelector('td:nth-child(6) input').value,
				
				
                amount: row.querySelector('td:nth-child(7) input').value
            });
        });

        const data = {
            voucher_no: document.getElementById("voucherNo").value,
            voucher_type: document.querySelector('input[name="voucherType"]:checked').value,
            c_name: document.getElementById("custName").value,
            village: document.getElementById("village").value,
            block: document.getElementById("block").value,
            dist: document.getElementById("district").value,
			c_type: document.getElementById("custType").value,
			c_uid: document.getElementById("custUid").value,
            c_mobile: document.getElementById("custMobile").value,
            payment_mode: document.querySelector('input[name="paymentMode"]:checked').value,
            ref_no: document.getElementById("refNo").value,
            add_on: document.getElementById("EDate").value,
            products: products,
            csrf_token: "dummy-token"
        };


//console.log("Sending Data:", data);  👉 डिबग के लिए
//return; 👉 यहीं रुक जाएगा, fetch नहीं चलेगा


        fetch("voucher1.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data)
        })
            .then(res => res.json())
            .then(res => {
                if (res.status === "success") {
                    alert("Voucher saved successfully!");
					
                    resetAllFields();
                    fetchVoucherData();
					
                } else {
                    alert("Error saving voucher: " + res.message);
                }
            })
            .catch(err => alert("Error: " + err.message));
    });
    </script>
</body>
</html>

