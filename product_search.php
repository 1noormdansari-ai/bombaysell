<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ✅ Database Connection
class MyDB extends SQLite3 {
    function __construct() {
        $this->open('database/product_system.db');
    }
}
$db = new MyDB();

// ✅ Delete Logic (अगर Delete बटन क्लिक हो)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_code'])) {
    $code = $_POST['delete_code'];
    $imgRes = $db->querySingle("SELECT photo_front FROM product_master WHERE full_product_code = '$code'");
    if ($imgRes && file_exists($imgRes)) unlink($imgRes);
    $db->exec("DELETE FROM product_master WHERE full_product_code = '$code'");
    echo "<script>alert('🗑 Product Deleted Successfully'); window.location.href='product_search.php';</script>";
    exit;
}

// ✅ Filters Lists
$companyList = $vendorList = $itemList = [];
if ($db) {
    $res = $db->query("SELECT DISTINCT company_name FROM company_master ORDER BY company_name");
    while ($r = $res->fetchArray(SQLITE3_ASSOC)) $companyList[] = $r['company_name'];
    $res = $db->query("SELECT DISTINCT vendor_name FROM vendor_master ORDER BY vendor_name");
    while ($r = $res->fetchArray(SQLITE3_ASSOC)) $vendorList[] = $r['vendor_name'];
    $res = $db->query("SELECT DISTINCT item_name FROM item_master ORDER BY item_name");
    while ($r = $res->fetchArray(SQLITE3_ASSOC)) $itemList[] = $r['item_name'];
}

$where = [];
if (!empty($_GET['company'])) $where[] = "c.company_name = '" . $_GET['company'] . "'";
if (!empty($_GET['vendor'])) $where[] = "v.vendor_name = '" . $_GET['vendor'] . "'";
if (!empty($_GET['item'])) $where[] = "i.item_name = '" . $_GET['item'] . "'";
if (!empty($_GET['product_code'])) $where[] = "p.full_product_code = '" . $_GET['product_code'] . "'";
if (!empty($_GET['from_date']) && !empty($_GET['to_date'])) {
    $where[] = "DATE(p.created_at) BETWEEN '" . $_GET['from_date'] . "' AND '" . $_GET['to_date'] . "'";
}
$filterQuery = count($where) ? "WHERE " . implode(" AND ", $where) : "";

$sql = "SELECT p.full_product_code, i.item_name, c.company_name, v.vendor_name, p.photo_front, p.created_at
        FROM product_master p
        LEFT JOIN item_master i ON i.item_code = p.item_code
        LEFT JOIN company_master c ON c.company_code = p.company_code
        LEFT JOIN vendor_master v ON v.vendor_code = p.vendor_code
        $filterQuery ORDER BY p.created_at DESC";
$products = $db->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>🔎 Product Search</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f0f2f5;
      margin: 0;
      padding: 20px;
    }
     header {
    background-color: #007BFF;
    color: white;
    padding: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  header h1 { margin: 0; font-size: 1.4rem; }
  header a {
    color: white;
    text-decoration: none;
    margin-left: 20px;
    font-weight: bold;
  }

    .container {
      max-width: 1200px;
      margin: auto;
      background: #fff;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 0 10px #ccc;
      overflow-x: auto;
    }
    h2 {
      margin-bottom: 20px;
    }
    form {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 10px;
      margin-bottom: 20px;
    }
    input, select, button {
      padding: 8px;
      border-radius: 5px;
      border: 1px solid #ccc;
      font-size: 14px;
    }
    button {
      background-color: #007BFF;
      color: white;
      cursor: pointer;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 20px;
      min-width: 800px;
    }
    th, td {
      padding: 10px;
      border: 1px solid #ddd;
      text-align: left;
      font-size: 14px;
    }
    img {
      width: 50px;
      height: 50px;
      object-fit: cover;
      border-radius: 5px;
    }
    .actions button {
      margin-right: 5px;
      padding: 5px 10px;
      font-size: 12px;
    }
    @media (max-width: 768px) {
      form {
        grid-template-columns: 1fr 1fr;
      }
      table {
        font-size: 12px;
      }
      th, td {
        padding: 8px;
      }
    }
  </style>
</head>
<body>
<header> <nav>
      <a href="bombaysell Home.php">🏠 Home</a></nav>
    <h1>🔍Product Search</h1>
   <nav>
      <a href="logout.php">🔓 Logout</a>
    </nav>
  </header>
<div class="container">
  <h2>🔍 Search Product Records</h2>
  <form method="GET">
    <select name="company">
      <option value="">-- Company --</option>
      <?php foreach ($companyList as $c) echo "<option value='$c'" . ($_GET['company'] ?? '' == $c ? ' selected' : '') . ">$c</option>"; ?>
    </select>
    <select name="vendor">
      <option value="">-- Vendor --</option>
      <?php foreach ($vendorList as $v) echo "<option value='$v'" . ($_GET['vendor'] ?? '' == $v ? ' selected' : '') . ">$v</option>"; ?>
    </select>
    <select name="item">
      <option value="">-- Item --</option>
      <?php foreach ($itemList as $i) echo "<option value='$i'" . ($_GET['item'] ?? '' == $i ? ' selected' : '') . ">$i</option>"; ?>
    </select>
    <input type="text" name="product_code" placeholder="Product Code" value="<?= $_GET['product_code'] ?? '' ?>">
    <input type="date" name="from_date" value="<?= $_GET['from_date'] ?? '' ?>">
    <input type="date" name="to_date" value="<?= $_GET['to_date'] ?? '' ?>">
    <button type="submit">🔍 Search</button>
  </form>

  <table>
    <thead>
      <tr>
        <th>📦 Product Code</th>
        <th>🧾 Item</th>
        <th>🏢 Company</th>
        <th>📞 Vendor</th>
        <th>🗓 Date</th>
        <th>🖼 Image</th>
        <th>⚙️ Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php while ($row = $products->fetchArray(SQLITE3_ASSOC)): ?>
      <tr>
        <td><?= htmlspecialchars($row['full_product_code']) ?></td>
        <td><?= htmlspecialchars($row['item_name']) ?></td>
        <td><?= htmlspecialchars($row['company_name']) ?></td>
        <td><?= htmlspecialchars($row['vendor_name']) ?></td>
        <td><?= htmlspecialchars($row['created_at']) ?></td>
        <td>
         <?php if (!empty($row['photo_front']) && file_exists($row['photo_front'])): ?>
        <img src="<?= htmlspecialchars($row['photo_front']) . '?t=' . time() ?>">
        <?php else: ?>
            ❌
        <?php endif; ?>
        </td>
        <td class="actions">
          <form style="display:inline" method="GET" action="save_productmaster.php">
            <input type="hidden" name="edit" value="<?= $row['full_product_code'] ?>">
            <button type="submit">✏️ Edit</button>
          </form>
          <form style="display:inline" method="POST" onsubmit="return confirm('Are you sure to delete this product?');">
            <input type="hidden" name="delete_code" value="<?= $row['full_product_code'] ?>">
            <button type="submit">🗑 Delete</button>
          </form>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
</div>
</body>
</html>