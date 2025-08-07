<?php
date_default_timezone_set('Asia/Riyadh');

$db = new SQLite3('database/account_master.db');
$ledgerDb = new SQLite3('database/ledger.db');

function fetchVoucher($ledgerDb, $voucher) {
    $stmt = $ledgerDb->prepare("SELECT * FROM journal WHERE voucher_no = :voucher LIMIT 1");
    $stmt->bindValue(':voucher', $voucher, SQLITE3_TEXT);
    return $stmt->execute()->fetchArray(SQLITE3_ASSOC);
}

function fetchAccount($db, $uid) {
    $stmt = $db->prepare("SELECT * FROM account WHERE uid = :uid");
    $stmt->bindValue(':uid', $uid, SQLITE3_TEXT);
    return $stmt->execute()->fetchArray(SQLITE3_ASSOC);
}

// Get voucher number from GET or POST
$voucher = $_GET['voucher'] ?? $_POST['voucher'] ?? '';

$error = '';
$success = '';

if ($voucher == '') {
    $error = "❌ Voucher number required!";
} else {
    // On form submit update amount and narration
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_amount'])) {
        $amount = $_POST['addamount'] ?? '';
        $narration = $_POST['narration'] ?? '';
        
        if ($amount === '' || !is_numeric($amount)) {
            $error = "❌ Valid amount is required!";
        } else {
            // Update journal entry for voucher
            $stmt = $ledgerDb->prepare("UPDATE journal SET amount = :amount, narration = :narration WHERE voucher_no = :voucher");
            $stmt->bindValue(':amount', $amount, SQLITE3_FLOAT);
            $stmt->bindValue(':narration', $narration, SQLITE3_TEXT);
            $stmt->bindValue(':voucher', $voucher, SQLITE3_TEXT);
            if ($stmt->execute()) {
                $success = "✅ Voucher updated successfully!";
            } else {
                $error = "❌ Failed to update voucher!";
            }
        }
    }

    // Fetch voucher details for display
    $voucherData = fetchVoucher($ledgerDb, $voucher);
    if (!$voucherData) {
        $error = "❌ Voucher not found!";
    } else {
        $debitAccount = fetchAccount($db, $voucherData['debit_uid']);
        $creditAccount = fetchAccount($db, $voucherData['credit_uid']);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Voucher #<?= htmlspecialchars($voucher) ?></title>
    <style>
        /* आपकी CSS जैसा ही रखें */
        body { font-family: Arial, sans-serif; padding: 20px; background:#f0f0f0; }
        .container { max-width: 700px; margin: auto; background: #fff; padding: 20px; border-radius: 10px; }
        input[readonly], textarea[readonly] { background: #eee; }
        label { display: block; margin-top: 10px; font-weight: bold; }
        input, textarea { width: 100%; padding: 8px; margin-top: 4px; }
        button { margin-top: 15px; padding: 10px 15px; background: #004aad; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>

<div class="container">
    <h2>Edit Voucher #<?= htmlspecialchars($voucher) ?></h2>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p class="success"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <?php if ($voucherData): ?>
    <form method="post">
        <label>Voucher No:</label>
        <input type="text" name="voucher" value="<?= htmlspecialchars($voucher) ?>" readonly>

        <label>Debit Account UID:</label>
        <input type="text" value="<?= htmlspecialchars($voucherData['debit_uid']) ?>" readonly>

        <label>Debit Account Name:</label>
        <input type="text" value="<?= htmlspecialchars($debitAccount['name'] ?? '') ?>" readonly>

        <label>Credit Account UID:</label>
        <input type="text" value="<?= htmlspecialchars($voucherData['credit_uid']) ?>" readonly>

        <label>Credit Account Name:</label>
        <input type="text" value="<?= htmlspecialchars($creditAccount['name'] ?? '') ?>" readonly>

        <label>Amount:</label>
        <input type="number" step="0.01" name="addamount" value="<?= htmlspecialchars($voucherData['amount']) ?>" required>

        <label>Narration:</label>
        <textarea name="narration" rows="2" required><?= htmlspecialchars($voucherData['narration']) ?></textarea>

        <button type="submit" name="add_amount">Update</button>
    </form>
    <?php endif; ?>
</div>

</body>
</html>