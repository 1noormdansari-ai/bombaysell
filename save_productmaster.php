<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ✅ Step 1: Database connection
class MyDB extends SQLite3 {
    function __construct() {
        $this->open('database/product_system.db');
    }
}
$db = new MyDB();

// ✅ Step 2: Edit Mode Detection
$isEditMode = false;
$editData = [];

if (isset($_GET['edit'])) {
    $isEditMode = true;
    $productCodeToEdit = $_GET['edit'];

    $res = $db->query("SELECT * FROM product_master WHERE full_product_code = '$productCodeToEdit'");
    $editData = $res->fetchArray(SQLITE3_ASSOC);
}

// ✅ Step 3: Dropdown Data Fetch
$itemList = $companyList = $vendorList = [];
$companyContacts = $companyCodes = [];
$vendorContacts = $vendorCodes = [];
$itemCodes = [];

if ($db) {
    $items = $db->query("SELECT item_name, item_code FROM item_master ORDER BY item_name ASC");
    while ($row = $items->fetchArray(SQLITE3_ASSOC)) {
        $itemList[] = $row['item_name'];
        $itemCodes[$row['item_name']] = $row['item_code'];
    }
    $companies = $db->query("SELECT company_name, company_code, company_contactno FROM company_master ORDER BY company_name ASC");
    while ($row = $companies->fetchArray(SQLITE3_ASSOC)) {
        $companyList[] = $row['company_name'];
        $companyCodes[$row['company_name']] = $row['company_code'];
        $companyContacts[$row['company_name']] = $row['company_contactno'];
    }
    $vendors = $db->query("SELECT vendor_name, vendor_code, vendor_contactno FROM vendor_master ORDER BY vendor_name ASC");
    while ($row = $vendors->fetchArray(SQLITE3_ASSOC)) {
        $vendorList[] = $row['vendor_name'];
        $vendorCodes[$row['vendor_name']] = $row['vendor_code'];
        $vendorContacts[$row['vendor_name']] = $row['vendor_contactno'];
    }
}

// ✅ Step 4: Handle POST Request (Insert or Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $material_type = $_POST['material_type'] ?? '';
    $item_code = $_POST['item_code'] ?? '';
    $size_code = $_POST['size_type'] ?? '';
    $form_code = $_POST['form_type'] ?? '';
    $company_code = $_POST['company_code'] ?? '';
    $companyitem_code = $_POST['company_item_detail'] ?? '';
    $vendor_code = $_POST['vendor_code'] ?? '';
    $full_product_code = $_POST['product_code'] ?? '';
    $created_at = date('Y-m-d H:i:s');

    $image_folder = 'allimg/productimg/';
    function handleImageUpload($key, $suffix, $product_code, $image_folder, $oldPath = null) {
        if (!isset($_FILES[$key]) || $_FILES[$key]['error'] !== UPLOAD_ERR_OK) return $oldPath;
        $ext = pathinfo($_FILES[$key]['name'], PATHINFO_EXTENSION);
        $filename = $product_code . $suffix . '.' . $ext;
        $target = $image_folder . $filename;
        if (move_uploaded_file($_FILES[$key]['tmp_name'], $target)) {
            return $target;
        }
        return $oldPath;
    }

    $photo_front = handleImageUpload('image_front', 'F', $full_product_code, $image_folder, $_POST['existing_front'] ?? null);
    $photo_back  = handleImageUpload('image_back', 'B', $full_product_code, $image_folder, $_POST['existing_back'] ?? null);
    $photo_left  = handleImageUpload('image_left', 'L', $full_product_code, $image_folder, $_POST['existing_left'] ?? null);
    $photo_right = handleImageUpload('image_right', 'R', $full_product_code, $image_folder, $_POST['existing_right'] ?? null);

    if (isset($_POST['update_existing']) && $_POST['update_existing'] == '1') {
        $originalCode = $_POST['original_code'];

        // ✅ Optional Duplicate Check (only if code is changed)
        if ($full_product_code !== $originalCode) {
            $exists = $db->querySingle("SELECT COUNT(*) FROM product_master WHERE full_product_code = '$full_product_code'");
            if ($exists > 0) {
                echo "<script>alert('❌ Product code already exists.'); history.back();</script>";
                exit;
            }
        }

        $stmt = $db->prepare("UPDATE product_master SET 
            item_type = :item_type, item_code = :item_code, size_code = :size_code, 
            form_code = :form_code, company_code = :company_code, 
            companyitem_code = :companyitem_code, vendor_code = :vendor_code,
            full_product_code = :full_product_code,
            photo_front = :photo_front, photo_back = :photo_back, 
            photo_left = :photo_left, photo_right = :photo_right,
            created_at = :created_at
            WHERE full_product_code = :original_code");

        $stmt->bindValue(':original_code', $originalCode);
    } else {
        $stmt = $db->prepare("INSERT INTO product_master (
            item_type, item_code, size_code, form_code, company_code, companyitem_code, vendor_code,
            full_product_code, photo_front, photo_back, photo_left, photo_right, created_at
        ) VALUES (
            :item_type, :item_code, :size_code, :form_code, :company_code, :companyitem_code, :vendor_code,
            :full_product_code, :photo_front, :photo_back, :photo_left, :photo_right, :created_at
        )");
    }

    $stmt->bindValue(':item_type', $material_type);
    $stmt->bindValue(':item_code', $item_code);
    $stmt->bindValue(':size_code', $size_code);
    $stmt->bindValue(':form_code', $form_code);
    $stmt->bindValue(':company_code', $company_code);
    $stmt->bindValue(':companyitem_code', $companyitem_code);
    $stmt->bindValue(':vendor_code', $vendor_code);
    $stmt->bindValue(':full_product_code', $full_product_code);
    $stmt->bindValue(':photo_front', $photo_front);
    $stmt->bindValue(':photo_back', $photo_back);
    $stmt->bindValue(':photo_left', $photo_left);
    $stmt->bindValue(':photo_right', $photo_right);
    $stmt->bindValue(':created_at', $created_at);

    $result = $stmt->execute();

    if ($result) {
    $msg = isset($_POST['update_existing']) && $_POST['update_existing'] == '1' ? 'Updated' : 'Saved';

    if ($_POST['update_existing'] == '1') {
        // ✅ अगर Edit मोड था
        echo "<script>alert('✅ Product $msg Successfully'); window.location.href='product_search.php';</script>";
    } else {
        // ✅ अगर नया प्रोडक्ट Add किया गया
        echo "<script>alert('✅ Product $msg Successfully'); window.location.href='save_productmaster.php';</script>";
    }
    exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>📦 Product Master Entry</title>
  <style>
  * { box-sizing: border-box; }
  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(to right, #fdfbfb, #ebedee);
    margin: 0;
    padding: 0;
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
    margin: auto;
    background: white;
    padding: 20px;
    margin-top: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    max-width: 1200px;
  }
  .section-box {
    background: #E3F2FD; /* हल्का नीला */
    padding: 10px;
    border-radius: 8px;
    margin-bottom: 20px;
  }
  .section-box:nth-of-type(2) {
    background: #E8F5E9; /* हल्का स्काई ग्रीन */
  }
  .section-box h2 {
    background: #007BFF;
    color: white;
    padding: 5px 10px;
    margin: -10px -10px 10px -10px;
    border-radius: 8px 8px 0 0;
    font-size: 1.1rem;
  }
  label {
    display: block;
    margin-top: 8px;
    font-size: 0.85rem;
    color: #333;
  }
  input, select {
    width: 100%;
    padding: 10px;
    margin-top: 5px;
    border-radius: 5px;
    border: 1px solid #ccc;
  }
  .images {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 10px;
    margin-top: 10px;
  }
  .images input { padding: 4px; }
  #product_code {
    font-weight: bold;
    color: green;
  }
  .buttons {
    display: flex;
    justify-content: space-between;
    margin-top: 20px;
    flex-wrap: wrap;
    gap: 10px;
  }
  button {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    font-weight: bold;
    cursor: pointer;
  }
  .btn-save { background: #28a745; color: white; }
  .btn-reset { background: #ffc107; color: black; }
  .btn-exit { background: #dc3545; color: white; }
  img.preview {
    width: 100%;
    margin-top: 10px;
    display: none;
    border: 2px solid #007BFF;
    border-radius: 8px;
  }
  .img-wrapper {
    position: relative;
  }
  .img-wrapper button {
    position: absolute;
    padding: 1px;
    top: 60px;
    right: 4px;
    background-color: white;
    color: red;
    border: none;
    border-radius: 4px;
    width: 20px;
    height: 20px;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
    display: flex;
  }
  .angle-label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
    color: #333;
    font-size: 14px;
  }

  /* ✅ Desktop Layout */
  @media (min-width: 768px) {
    .form-section {
      display: grid;
      grid-template-columns: repeat(5, 1fr); /* 5 कॉलम */
      gap: 20px;
    }
    .form-section-2 {
      display: grid;
      grid-template-columns: repeat(4, 1fr); /* 4 कॉलम */
      gap: 20px;
    }
    .images {
      grid-template-columns: repeat(4, 1fr);
    }
  }

  /* ✅ Mobile Layout */
  @media (max-width: 767px) {
    .form-section,
    .form-section-2 {
      display: grid;
      grid-template-columns: repeat(2, 1fr); /* 2 कॉलम */
      gap: 10px;
    }
    .images {
      grid-template-columns: repeat(2, 1fr);
    }
  }
</style>

<script>
  function generateProductCode() {
    const materialType = document.getElementById('material_type').value || '00'; // 2 डिजिट
    const itemCode = document.getElementById('item_code').value || '000'; // 3 डिजिट fallback
    const sizeType = document.getElementById('size_type').value || '0'; // 1 डिजिट
    const formType = document.getElementById('form_type').value || '0'; // 1 डिजिट
    const companyCode = document.getElementById('company_code').value || '000'; // 3 डिजिट
    const vendorCode = document.getElementById('vendor_code').value || '000'; // 3 डिजिट

    let companyItemDetail = document.getElementById('company_item_detail').value.trim();
    if (companyItemDetail === '') {
      companyItemDetail = '0000'; // default fallback
    } else {
      companyItemDetail = companyItemDetail.padStart(4, '0');
    }

    const productCode = materialType + itemCode + sizeType + formType + companyCode + vendorCode + companyItemDetail;
    document.getElementById('product_code').value = productCode;
  }

  function previewImage(input, imgId, btnId) {
    const file = input.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function (e) {
      const img = document.getElementById(imgId);
      img.src = e.target.result; // बिना टाइमस्टैम्प
      img.style.display = 'block';

      const btn = document.getElementById(btnId);
      if (btn) btn.style.display = 'block';
    };
    reader.readAsDataURL(file);
}

  function removeImage(imgId, inputId, btnId) {
    const img = document.getElementById(imgId);
    const input = document.getElementById(inputId);
    const btn = document.getElementById(btnId);

    if (img) img.src = '', img.style.display = 'none';
    if (input) input.value = '';
    if (btn) btn.style.display = 'none';
  }
</script>
</head>
<body>
  <header> 
    <nav>
      <a href="bombaysell Home.php">🏠 Home</a>
    </nav>
    <h1>📦 Product Master Entry Form</h1>
    <nav>
      <a href="logout.php">🔓 Logout</a>
    </nav>
  </header>

  <div class="container">
    <form action="save_productmaster.php" method="POST" enctype="multipart/form-data">

      <div class="section-box">
        <h2>Product Details</h2>
        <div class="form-section">
          <div>
            <label>Material Type</label>
            <select name="material_type" id="material_type" onchange="generateProductCode()">
  <option value="10" <?= ($isEditMode && $editData['item_type'] == '10') ? 'selected' : '' ?>>Plastic</option>
  <option value="11" <?= ($isEditMode && $editData['item_type'] == '11') ? 'selected' : '' ?>>Steel</option>
  <option value="12" <?= ($isEditMode && $editData['item_type'] == '12') ? 'selected' : '' ?>>Grocery</option>
</select>
          </div>

          <div>
            <label>Item Name</label>
            <select name="item_name" id="item_name" required onchange="fillItemCode(); generateProductCode();">
              <option value="">-- Select Item --</option>
              <?php foreach ($itemList as $item): ?>
                <option value="<?= htmlspecialchars($item) ?>" 
  <?= ($isEditMode && isset($editData['item_code']) && $editData['item_code'] == $itemCodes[$item]) ? 'selected' : '' ?>>
  <?= htmlspecialchars($item) ?>
</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label>Item Code</label>
            <input type="text" id="item_code" name="item_code" placeholder="Item Code" readonly
            value="<?= $isEditMode ? htmlspecialchars($editData['item_code']) : '' ?>" />
          </div>

          <div>
            <label>Size</label>
            <select name="size_type" id="size_type" onchange="generateProductCode()">
              <option value="6" <?= $isEditMode && $editData['size_code'] == '6' ? 'selected' : '' ?>>Small</option>
              <option value="7" <?= $isEditMode && $editData['size_code'] == '7' ? 'selected' : '' ?>>Medium</option>
              <option value="8" <?= $isEditMode && $editData['size_code'] == '8' ? 'selected' : '' ?>>Large</option>
              <option value="1" <?= $isEditMode && $editData['size_code'] == '1' ? 'selected' : '' ?>>1</option>
              <option value="2" <?= $isEditMode && $editData['size_code'] == '2' ? 'selected' : '' ?>>2</option>
              <option value="3" <?= $isEditMode && $editData['size_code'] == '3' ? 'selected' : '' ?>>3</option>
              <option value="4" <?= $isEditMode && $editData['size_code'] == '4' ? 'selected' : '' ?>>4</option>
              <option value="5" <?= $isEditMode && $editData['size_code'] == '5' ? 'selected' : '' ?>>5</option>
            </select>
          </div>

          <div>
            <label>Form Type</label>
            <select name="form_type" id="form_type" onchange="generateProductCode()">
              <option value="1" <?= $isEditMode && $editData['form_code'] == '1' ? 'selected' : '' ?>>Solid</option>
              <option value="2" <?= $isEditMode && $editData['form_code'] == '2' ? 'selected' : '' ?>>Liquid</option>
            </select>
          </div>
        </div>
      </div>

      <div class="section-box">
        <h2>Company & Vendor Details</h2>
        <div class="form-section-2">
          <div>
            <label>Company Name</label>
            <select name="company_name" id="company_name" required onchange="fillCompanyDetails(); generateProductCode();">
              <option value="">-- Select Company --</option>
              <?php foreach ($companyList as $company): ?>
                <option value="<?= htmlspecialchars($company) ?>"
                <?= $isEditMode && $editData['company_code'] == $companyCodes[$company] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($company) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label>Company Code</label>
            <input type="text" id="company_code" name="company_code" placeholder="Company Code" readonly
            value="<?= $isEditMode ? htmlspecialchars($editData['company_code']) : '' ?>" />
          </div>

          <div>
            <label>Company Item</label>
            <input type="text" name="company_item_detail" id="company_item_detail" placeholder="Company Item Details" oninput="generateProductCode()"
            value="<?= $isEditMode ? htmlspecialchars($editData['companyitem_code']) : '' ?>" />
          </div>

          <div>
            <label>Company Contact</label>
            <input type="text" id="company_contactno" name="contact_code" placeholder="Company Contact Details" readonly
            value="<?= $isEditMode ? htmlspecialchars($companyContacts[array_search($editData['company_code'], $companyCodes)] ?? '') : '' ?>" />
          </div>

          <div>
            <label>Vendor Name</label>
            <select name="vendor_name" id="vendor_name" required onchange="fillVendorDetails(); generateProductCode();">
              <option value="">-- Select Vendor --</option>
              <?php foreach ($vendorList as $vendor): ?>
                <option value="<?= htmlspecialchars($vendor) ?>"
                <?= $isEditMode && $editData['vendor_code'] == $vendorCodes[$vendor] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($vendor) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label>Vendor Code</label>
            <input type="text" id="vendor_code" name="vendor_code" placeholder="Vendor Code" readonly
            value="<?= $isEditMode ? htmlspecialchars($editData['vendor_code']) : '' ?>" />
          </div>

          <div>
            <label>Vendor Contact</label>
            <input type="text" id="vendor_contactno" name="vendor_contactno" placeholder="Vendor Contact" readonly
            value="<?= $isEditMode ? htmlspecialchars($vendorContacts[array_search($editData['vendor_code'], $vendorCodes)] ?? '') : '' ?>" />
          </div>

          <div>
            <label>Product Code</label>
            <input type="text" name="product_code" id="product_code" placeholder="Generated Product Code" readonly
            value="<?= $isEditMode ? htmlspecialchars($editData['full_product_code']) : '' ?>" />
          </div>
        </div>
      </div>

      <h3>🖼 Product Images (4 Angles)</h3>
      <div class="images">
        <?php
          $angles = ['front', 'back', 'left', 'right'];
          foreach ($angles as $angle):
            $existingImg = $isEditMode && !empty($editData["photo_{$angle}"]) ? htmlspecialchars($editData["photo_{$angle}"]) : '';
        ?>
          <div class="img-wrapper">
            <label class="angle-label">📷 <?= ucfirst($angle) ?> Angle</label>
            <input type="file" id="image_<?= $angle ?>" name="image_<?= $angle ?>" onchange="previewImage(this, 'img_<?= $angle ?>', 'btn_<?= $angle ?>')">
            <button type="button" id="btn_<?= $angle ?>" style="display: none;" onclick="removeImage('img_<?= $angle ?>', 'image_<?= $angle ?>', 'btn_<?= $angle ?>')">×</button>
            <img id="img_<?= $angle ?>" class="preview" <?= $existingImg ? "src=\"{$existingImg}?t=" . time() . "\" style='display:block;'" : '' ?>>

            <?php if ($existingImg): ?>
              <input type="hidden" name="existing_<?= $angle ?>" value="<?= $existingImg ?>">
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>

      <input type="hidden" name="update_existing" value="<?= $isEditMode ? '1' : '0' ?>">
      <input type="hidden" name="original_code" value="<?= $isEditMode ? htmlspecialchars($editData['full_product_code']) : '' ?>">

      <div class="buttons">
        <button type="submit" class="btn-save">💾 Save</button>
        <button type="reset" class="btn-reset" onclick="window.location.reload()">🔄 Reset</button>
        <button type="button" class="btn-exit" onclick="window.location.href='index.html'">❌ Exit</button>
      </div>
    </form>
  </div>

<script>
  const itemCodes = <?= json_encode($itemCodes) ?>;
  const companyContacts = <?= json_encode($companyContacts) ?>;
  const companyCodes = <?= json_encode($companyCodes) ?>;
  const vendorContacts = <?= json_encode($vendorContacts) ?>;
  const vendorCodes = <?= json_encode($vendorCodes) ?>;

  function fillItemCode() {
    const selected = document.getElementById("item_name").value;
    document.getElementById("item_code").value = itemCodes[selected] || '';
    generateProductCode();
  }

  function fillCompanyDetails() {
    const selected = document.getElementById("company_name").value;
    document.getElementById("company_code").value = companyCodes[selected] || '';
    document.getElementById("company_contactno").value = companyContacts[selected] || '';
    generateProductCode();
  }

  function fillVendorDetails() {
    const selected = document.getElementById("vendor_name").value;
    document.getElementById("vendor_code").value = vendorCodes[selected] || '';
    document.getElementById("vendor_contactno").value = vendorContacts[selected] || '';
    generateProductCode();
  }

  // On page load if edit mode, fill codes correctly
  window.onload = () => {
    <?php if ($isEditMode): ?>
      fillItemCode();
      fillCompanyDetails();
      fillVendorDetails();
      generateProductCode();
    <?php endif; ?>
  }
</script>
</body>
</html>