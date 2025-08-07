<?php
$db = new SQLite3('database/product_system.db');

$voucher_no = $_GET['voucher_no'] ?? '';
if (!$voucher_no) {
    die("Voucher number is required.");
}

$masterQuery = $db->prepare("SELECT * FROM voucher_master WHERE voucher_no = :voucher_no");
$masterQuery->bindValue(':voucher_no', $voucher_no, SQLITE3_TEXT);
$masterResult = $masterQuery->execute()->fetchArray(SQLITE3_ASSOC);

$detailQuery = $db->prepare("SELECT * FROM voucher_detail WHERE voucher_no = :voucher_no");
$detailQuery->bindValue(':voucher_no', $voucher_no, SQLITE3_TEXT);
$detailResults = $detailQuery->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Voucher Print</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @media print {
      .no-print {
        display: none;
      }
    }
  </style>
</head>
<body class="p-4 bg-white text-black font-sans text-sm w-full max-w-[80mm] mx-auto">

  <!-- कंटेनर शुरू -->
  <div class="w-full border border-gray-400 rounded p-4">

    <!-- हेडर -->
    <div class="mb-2 text-center">
      <h1 class="text-lg font-bold">🧾 बिक्री रसीद</h1>
    </div>

    <!-- वाउचर नंबर और दिनांक -->
    <div class="flex justify-between mb-4">
      <div>
        <p><strong>वाउचर नंबर:</strong> <?= htmlspecialchars($masterResult['voucher_no']) ?></p>
        <!--p><strong>बिक्री केंद्र:</strong> <?= htmlspecialchars($masterResult['block']) ?>, <?= htmlspecialchars($masterResult['dist']) ?></p-->
      </div>
      <div class="text-right">
        <p><strong>दिनांक:</strong> <?= htmlspecialchars($masterResult['add_on']) ?></p>
      </div>
    </div>

    <!-- ग्राहक जानकारी -->
    <div class="mb-4">
      <div class="flex justify-between">
        <div>
          <p><strong>नाम:</strong> <?= htmlspecialchars($masterResult['c_name']) ?></p>
          <p><strong>गांव:</strong> <?= htmlspecialchars($masterResult['village']) ?></p>
		  <p><strong>पेमेंट:</strong> <?= htmlspecialchars($masterResult['payment_mode']) ?></p>
        </div>
        <div class="text-right">
          <p><strong>ब्लॉक:</strong> <?= htmlspecialchars($masterResult['block']) ?></p>
          <p><strong>जिला:</strong> <?= htmlspecialchars($masterResult['dist']) ?></p>
		  <p><strong>मोबाइल:</strong> <?= htmlspecialchars($masterResult['c_mobile'] ?? '—') ?></p>
        </div>
      </div>
      
    </div>

   <!-- प्रोडक्ट टेबल -->
<table class="w-full border-collapse border border-gray-400 mb-4 text-sm">
  <thead>
    <tr class="bg-gray-200 border-b border-gray-400">
      <th class="px-2 py-1 text-left">#</th>
      <th class="px-2 py-1 text-left">प्रोडक्ट</th>
      <th class="px-2 py-1 text-left">कंपनी</th>
      
    </tr>
  </thead>
  <tbody>
    <?php $sn = 1;
    while ($row = $detailResults->fetchArray(SQLITE3_ASSOC)) : ?>
      <!-- Main product row -->
      <tr class="border-t border-gray-300">
        <td class="px-2 py-1 align-top"><?= $sn++ ?></td>
        <td class="px-2 py-1 align-top"><?= htmlspecialchars($row['product_name']) ?></td>
        <td class="px-2 py-1 align-top"><?= htmlspecialchars($row['company_name']) ?></td>
       
      </tr>
      <!-- Second row for मूल्य, मात्रा, राशि -->
      <tr class="border-b border-gray-300 bg-gray-50">
        <td colspan="4" class="px-2 py-1">
          <span class="inline-block mr-6">मूल्य प्रति नग: ₹<strong><?= $row['rate'] ?? '—' ?></strong></span>
          <span class="inline-block mr-6">मात्रा: <strong><?= $row['qty'] ?? '—' ?></strong></span>
          <span class="inline-block">राशि: ₹<strong><?= number_format(($row['rate'] ?? 0) * ($row['qty'] ?? 0), 2) ?></strong></span>
        </td>
      </tr>
    <?php endwhile; ?>
  </tbody>
</table>

    <!-- टोटल -->
    <div class="border-t border-gray-300 pt-2 text-sm font-semibold text-right">
      <p>कुल मात्रा: <span class="font-bold"><?= number_format($masterResult['total_qty']) ?></span></p>
      <p class="text-lg">कुल राशि: ₹<span class="font-bold"><?= number_format($masterResult['total_amount'], 2) ?></span></p>
    </div>

    <!-- बटन -->
    <div class="flex justify-center gap-4 mt-4 no-print">
      <button onclick="window.print()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">🖨️ प्रिंट करें</button>
      <button onclick="window.close()" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">❌ बंद करें</button>
    </div>

  </div> <!-- कंटेनर समाप्त -->

</body>
</html>