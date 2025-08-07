<?php
$successMsg = "";
$errorMsg = "";
$generatedCode = "";
$db = new SQLite3('database/product_system.db');

// Ajax Requests
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'fetch_company_code' && isset($_GET['company_code'])) {
        $code = intval($_GET['company_code']);
        $stmt = $db->prepare("SELECT * FROM company_master WHERE company_code = :code");
        $stmt->bindValue(':code', $code, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $data = $res->fetchArray(SQLITE3_ASSOC);
        header('Content-Type: application/json');
        echo json_encode($data ? $data : []);
        exit;
    }

    if ($_GET['action'] === 'delete_company' && isset($_GET['company_code']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $code = intval($_GET['company_code']);
        $stmt = $db->prepare("DELETE FROM company_master WHERE company_code = :code");
        $stmt->bindValue(':code', $code, SQLITE3_INTEGER);
        $result = $stmt->execute();
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool)$result]);
        exit;
    }

    if ($_GET['action'] === 'get_next_code') {
        $maxCode = $db->querySingle("SELECT MAX(company_code) FROM company_master");
        $nextCode = $maxCode ? $maxCode + 1 : 101;
        header('Content-Type: application/json');
        echo json_encode(['nextCode' => $nextCode]);
        exit;
    }

    if ($_GET['action'] === 'fetch_company_by_name' && isset($_GET['company_name'])) {
        $name = $db->escapeString(trim($_GET['company_name']));
        $stmt = $db->prepare("SELECT * FROM company_master WHERE company_name = :name");
        $stmt->bindValue(':name', $name, SQLITE3_TEXT);
        $res = $stmt->execute();
        $data = $res->fetchArray(SQLITE3_ASSOC);
        header('Content-Type: application/json');
        echo json_encode($data ? $data : []);
        exit;
    }
}

function clean($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function uploadImage($fileInputName, $code) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $ext = strtolower(pathinfo($_FILES[$fileInputName]['name'], PATHINFO_EXTENSION));
    $filename = $code . "." . $ext;
    $destinationDir = 'allimg/compimg';
    $destination = $destinationDir . "/" . $filename;
    if (!is_dir($destinationDir)) {
        mkdir($destinationDir, 0755, true);
    }
    if (!move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $destination)) {
        throw new Exception("\u274C \u092b\u094b\u091f\u094b \u0905\u092a\u0932\u094b\u0921 \u0928\u0939\u0940\u0902 \u0939\u094b \u092a\u093e\u092f\u093e");
    }
    return $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $companyName = clean($_POST['company_name'] ?? '');
        $category = clean($_POST['company_category'] ?? '');
        $contact = clean($_POST['company_contact'] ?? '');
        $mobile = clean($_POST['company_mobile'] ?? '');
        $email = clean($_POST['company_email'] ?? '');
        $address = clean($_POST['company_address'] ?? '');
        $generatedCode = clean($_POST['generated_code'] ?? '');
        $code = intval($generatedCode);

        $stmtCheck = $db->prepare("SELECT * FROM company_master WHERE company_code = :code");
        $stmtCheck->bindValue(':code', $code, SQLITE3_INTEGER);
        $resultCheck = $stmtCheck->execute()->fetchArray(SQLITE3_ASSOC);

        $isUpdate = (bool)$resultCheck;

        // Duplicate name check
        $stmtDup = $db->prepare("SELECT COUNT(*) as count FROM company_master WHERE LOWER(company_name) = LOWER(:name) AND company_code != :code");
        $stmtDup->bindValue(':name', $companyName, SQLITE3_TEXT);
        $stmtDup->bindValue(':code', $code, SQLITE3_INTEGER);
        $dupResult = $stmtDup->execute()->fetchArray(SQLITE3_ASSOC);
        if ($dupResult['count'] > 0) {
            throw new Exception("\u274C \u092f\u0939 \u0915\u0902\u092a\u0928\u0940 \u0928\u093e\u092e \u092a\u0939\u0932\u0947 \u0938\u0947 \u092e\u094c\u091c\u0942\u0926 \u0939\u0948।");
        }

        if (!$isUpdate) {
            // Try generating new code if it's a new insert
            $maxTries = 10;
            $finalCode = null;
            for ($i = 0; $i < $maxTries; $i++) {
                $checkCode = $code + $i;
                $exists = $db->querySingle("SELECT COUNT(*) FROM company_master WHERE company_code = $checkCode");
                if ($exists == 0) {
                    $finalCode = $checkCode;
                    break;
                }
            }
            if (!$finalCode) {
                throw new Exception("\u0915\u094b\u0921 \u091c\u0928\u0930\u0947\u091f \u0928\u0939\u0940\u0902 \u0939\u0941\u0906, \u0915\u0943\u092a\u092f\u093e \u092a\u0941\u0928:\u0903 \u092a\u094d\u0930\u092f\u093e\u0938 \u0915\u0930\u0947\u0902");
            }
        } else {
            $finalCode = $code;
        }

        $photoName = uploadImage('company_photo', $finalCode);

        if ($isUpdate) {
            $stmt = $db->prepare("UPDATE company_master SET
                company_name = :name,
                company_category = :category,
                company_contactno = :contact,
                company_mobileno = :mobile,
                company_email = :email,
                company_add = :address,
                company_photo = :photo
                WHERE company_code = :code");
        } else {
            $stmt = $db->prepare("INSERT INTO company_master (
                company_code, company_name, company_category, company_contactno,
                company_mobileno, company_email, company_add, company_photo, created_at
            ) VALUES (
                :code, :name, :category, :contact, :mobile, :email, :address, :photo, :created_at
            )");
            $stmt->bindValue(':created_at', date('Y-m-d H:i:s'), SQLITE3_TEXT);
        }

        $stmt->bindValue(':code', $finalCode, SQLITE3_INTEGER);
        $stmt->bindValue(':name', $companyName, SQLITE3_TEXT);
        $stmt->bindValue(':category', $category, SQLITE3_TEXT);
        $stmt->bindValue(':contact', $contact, SQLITE3_TEXT);
        $stmt->bindValue(':mobile', $mobile, SQLITE3_TEXT);
        $stmt->bindValue(':email', $email, SQLITE3_TEXT);
        $stmt->bindValue(':address', $address, SQLITE3_TEXT);
        $stmt->bindValue(':photo', $photoName ?: ($resultCheck['company_photo'] ?? ''), SQLITE3_TEXT);
        $stmt->execute();

        $successMsg = $isUpdate ? "\u2705 \u0915\u0902\u092a\u0928\u0940 \u0905\u092a\u0921\u0947\u091f \u0939\u094b \u0917\u0908: \u0915\u094b\u0921 #$finalCode" : "\u2705 \u0915\u0902\u092a\u0928\u0940 \u0938\u0902\u091a\u092f \u0938\u0947 \u0938\u0947\u0935 \u0939\u094b \u0917\u0908: \u0915\u094b\u0921 #$finalCode";
    } catch (Exception $e) {
        $errorMsg = "\u274C \u0924\u094d\u0930\u0941\u091f\u093f: " . $e->getMessage();
    }
}

$maxCode = $db->querySingle("SELECT MAX(company_code) FROM company_master");
$nextCode = $maxCode ? $maxCode + 1 : 101;
$companies = $db->query("SELECT company_code, company_name, company_category, company_mobileno FROM company_master ORDER BY company_code DESC");
?>

<!DOCTYPE html>
<html lang="hi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>कंपनी जोड़े/अपडेट करें</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      background: #f2f4f7;
    }
    .container {
      max-width: 1200px;
      margin: 20px auto;
      padding: 20px;
      background: #fff;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    h2.title-header {
      background-color: #1976d2;
      color: white;
      padding: 10px 20px;
      border-radius: 10px;
      font-size: 20px;
      margin: 0 auto 20px;
      text-align: center;
      width: fit-content;
    }
    .menu-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #0d47a1;
      color: white;
      padding: 10px 20px;
    }
    .menu-bar .logo {
      font-size: 18px;
      font-weight: bold;
	  background: white; 
	   padding: 6px 12px;
      border-radius: 5px;
    }
    .menu-bar .time {
      font-size: 16px;
    }
    .menu-bar .logout {
      background: #f44336;
      padding: 6px 12px;
      border-radius: 5px;
      cursor: pointer;
    }
    form {
      display: flex;
      flex-direction: column;
      gap: 20px;
    }
    .row {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
    }
    .form-group {
      flex: 1;
      display: flex;
      flex-direction: column;
    }
    label {
      font-weight: bold;
      margin-bottom: 5px;
    }
    input, select, textarea {
      padding: 8px;
      font-size: 15px;
      border-radius: 6px;
      border: 1px solid #ccc;
    }
    .photo-box {
      text-align: center;
    }
    .photo-box img {
      max-width: 100px;
      margin-top: 10px;
      display: none;
    }
    .buttons {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
    }
    .submit-btn {
      background: #4caf50;
      color: white;
    }
    .reset-btn {
      background: #607d8b;
      color: white;
    }
    .submit-btn, .reset-btn {
      padding: 10px 18px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }
   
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
  max-height: 200px; /* जितना चाहें उतना */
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
    .action-btns button {
      padding: 5px 10px;
      margin: 2px;
      border-radius: 4px;
      border: none;
      cursor: pointer;
      font-size: 13px;
    }
    .edit-btn { background: #2196f3; color: white; }
    .delete-btn { background: #f44336; color: white; }
    footer {
      text-align: center;
      padding: 10px;
      font-size: 14px;
      background: #e0e0e0;
      margin-top: 30px;
    }
    .code-box {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 20px;
      margin-bottom: 20px;
    }
    .code-box input {
      background-color: #f1f1f1;
      font-weight: bold;
    }
  </style>
</head>
<body>
  <div class="menu-bar">
    <div class="logo"><a href="bombaysell Home.php">🏠 Home</a></div>
    <div class="time" id="clock"><a id="datetime"> Loding...</a></div>
    <div class="logout"><a href="logout.php">🔓 लॉगआउट</a></div>
  </div>

  

  <div class="container">
    <h2 class="title-header">Add / Update Company Details</h2>

    <form method="post" enctype="multipart/form-data" id="companyForm">
      <div class="row">
        <div class="form-group" style="max-width: 300px;">
          <label>Company Name</label>
          <input type="text" name="company_name" list="company_list" required>
          <datalist id="company_list">
            <?php
              $companyList = $db->query("SELECT company_name FROM company_master ORDER BY company_name ASC");
              while ($row = $companyList->fetchArray(SQLITE3_ASSOC)) {
                  echo "<option value=\"" . htmlspecialchars($row['company_name']) . "\"></option>";
              }
            ?>
          </datalist>
        
		</div>
		
		 <div class="form-group" style="max-width: 200px;">
          <label>Search</label>
          <button type="button" class="reset-btn" onclick="searchCompany()">🔄 Search</button>
        </div>

        <div class="form-group" style="max-width: 200px;">
          <label>जनरेटेड कोड</label>
          <input type="text" name="generated_code" value="<?= $nextCode ?>" readonly>
        </div>
      
</div>
      <div class="row">
        <div class="form-group">
          <label>Catogary</label>
          <select name="company_category">
            <option value="">--Choose--</option>
            <option>Pvt.</option>
            <option>PartnorShip</option>
            <option>Indivial</option>
          </select>
        </div>
        <div class="form-group">
          <label>Contact No.</label>
          <input type="text" name="company_contact">
        </div>
        <div class="form-group">
          <label>Mobile No.</label>
          <input type="text" name="company_mobile">
        </div>
      </div>

      <div class="row">
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="company_email">
        </div>
        <div class="form-group">
          <label>Address</label>
          <input type="text" name="company_address">
        </div>
      </div>

      <div class="form-group photo-box">
        <label>🖼️ Company Photo</label>
        <input type="file" name="company_photo" onchange="previewImage(event)">
        <img id="preview" src="#" alt="Preview">
      </div>

      <div class="buttons">
        <button type="submit" name="action" value="save" class="submit-btn" id="submitBtn">✅ Save</button>
		<!--button type="update" class="submit-btn" id="updateBtn">✅ Update</button-->
        <button type="reset" class="reset-btn" onclick="resetForm()">🔄 Reset</button>
      </div>
    </form>
  </div>
  
  <div class="container">
   

	<div class="result-section">
    <div class="table-wrapper">
	<div class="scrollable-table">
      <table>
        <thead>
          <tr>
            <th>Code</th>
            <th>Company Name</th>
            <th>Catogary</th>
			<th>Mobile No</th>
            <th>Photo</th>
			<th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $companies->fetchArray(SQLITE3_ASSOC)): ?>
		  
            <tr>
			
              <td><?= htmlspecialchars($row['company_code']) ?></td>
              <td><?= htmlspecialchars($row['company_name']) ?></td>
			  <td><?= htmlspecialchars($row['company_category']) ?></td>
			  <td><?= htmlspecialchars($row['company_mobileno']?? 'N/A') ?></td>
                <td>
                        <?php 
                            $companyCode = $row['company_code'] ?? '';
                            $companyPath = 'allimg/compimg/' . $companyCode . '.jpg';
                            $fileExists = !empty($companyCode) && file_exists($companyPath);
                        ?>

                        <?php if ($fileExists): ?>
                            <img src="<?= htmlspecialchars($companyPath) . '?t=' . filemtime($companyPath) ?>" width="60" height="60" alt="Image">
                        <?php else: ?>
                            ❌
                        <?php endif; ?>
                    </td>


              <td class="action-btns">
                <button class="edit-btn" onclick="editCompany('<?= $row['company_code'] ?>')">✏️ Edit</button>
                <button class="delete-btn" onclick="deleteCompany('<?= $row['company_code'] ?>')">🗑️ Delete</button>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <footer>
    © 2025 नूर टेक्नोलॉजीज़. सभी अधिकार सुरक्षित हैं।
  </footer>

  <script>
    function updateClock() {
      const now = new Date();
      document.getElementById("clock").innerText = now.toLocaleTimeString('hi-IN');
    }
    setInterval(updateClock, 1000);
    updateClock();

    function previewImage(event) {
      const reader = new FileReader();
      reader.onload = function(){
        const img = document.getElementById("preview");
        img.src = reader.result;
        img.style.display = 'block';
      }
      reader.readAsDataURL(event.target.files[0]);
    }
 </script>
  <script>
    function editCompany(code) {
      fetch(`?action=fetch_company_code&company_code=${code}`)
      .then(res => res.json())
      .then(data => {
        if(data) {
          document.querySelector('input[name="company_name"]').value = data.company_name || '';
          document.querySelector('select[name="company_category"]').value = data.company_category || '';
          document.querySelector('input[name="company_contact"]').value = data.company_contactno || '';
          document.querySelector('input[name="company_mobile"]').value = data.company_mobileno || '';
          document.querySelector('input[name="company_email"]').value = data.company_email || '';
          document.querySelector('input[name="company_address"]').value = data.company_add || '';
          document.querySelector('input[name="generated_code"]').value = data.company_code || '';

          if(data.company_photo) {
            const preview = document.getElementById('preview');
            const timestamp = new Date().getTime();
            preview.src = `allimg/compimg/${data.company_photo}?t=${timestamp}`;
            preview.style.display = 'block';
          } else {
            document.getElementById('preview').style.display = 'none';
          }
        } else {
          alert('कंपनी का डेटा नहीं मिला।');
        }
      })
      .catch(() => alert('डेटा लोड करने में त्रुटि।'));
    }
</script>
<script>
    function deleteCompany(code) {
      if(confirm('क्या आप वाकई इस कंपनी को हटाना चाहते हैं?')) {
        fetch(`?action=delete_company&company_code=${code}`, { method: 'POST' })
        .then(res => res.json())
        .then(data => {
			if(data.success) {
            alert('कंपनी सफलतापूर्वक हटा दी गई।');
            location.reload();
          } else {
            alert('डिलीट करने में समस्या आई: ' + (data.error || 'अज्ञात त्रुटि'));
          }
        })
        .catch(() => alert('सर्वर से कनेक्शन में त्रुटि हुई।'));
      }
    }

    function resetForm() {
      document.getElementById('companyForm').reset();
      document.getElementById('preview').style.display = 'none';
      // Reset the generated code to next available code on reset
      fetch('?action=get_next_code')
        .then(res => res.json())
        .then(data => {
          if(data.nextCode) {
            document.querySelector('input[name="generated_code"]').value = data.nextCode;
          }
        });
    }
	 </script>
	 <script>
 
 function searchCompany() {
  const name = document.querySelector('input[name="company_name"]').value.trim();
  if (!name) {
    alert("कृपया कंपनी का नाम दर्ज करें");
    return;
  }

  fetch(`?action=fetch_company_by_name&company_name=${encodeURIComponent(name)}`)
    .then(res => res.json())
    .then(data => {
      console.log("Server Response:", data); // Debug
      if (!data || Object.keys(data).length === 0) {
        alert("डेटा नहीं मिला। कृपया सही कंपनी नाम डालें।");
        return;
      }

      document.querySelector('select[name="company_category"]').value = data.company_category || '';
      document.querySelector('input[name="company_contact"]').value = data.company_contactno || '';
      document.querySelector('input[name="company_mobile"]').value = data.company_mobileno || '';
      document.querySelector('input[name="company_email"]').value = data.company_email || '';
      document.querySelector('input[name="company_address"]').value = data.company_add || '';
      document.querySelector('input[name="generated_code"]').value = data.company_code || '';

      if (data.company_photo) {
        const preview = document.getElementById('preview');
        const timestamp = new Date().getTime();
        preview.src = `allimg/compimg/${data.company_photo}?t=${timestamp}`;
        preview.style.display = 'block';
      } else {
        document.getElementById('preview').style.display = 'none';
      }
    })
    .catch(() => alert("सर्वर से संपर्क नहीं हो पाया।"));
}
</script>
  <script>
document.addEventListener("DOMContentLoaded", function () {
    const nameInput = document.querySelector('input[name="company_name"]');
    const searchBtn = document.getElementById('searchBtn');

    // जैसे ही कुछ लिखा जाए, बटन को एक्टिव/डिएक्टिव करो
    nameInput.addEventListener('input', function () {
      if (this.value.trim().length > 0) {
        searchBtn.disabled = false;
      } else {
        searchBtn.disabled = true;
      }
    });
  });
	
  </script>
  
  <div id="customPopup" style="
  display: none;
  position: fixed;
  top: 30%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 300px;
  background: white;
  border: 2px solid #1976d2;
  border-radius: 10px;
  box-shadow: 0 0 15px rgba(0,0,0,0.3);
  z-index: 9999;
  padding: 20px;
  text-align: center;
  font-size: 16px;
  font-family: 'Segoe UI', sans-serif;
">
  <div id="popupMessage">Message goes here</div>
  <br />
  <button onclick="closePopup()" style="
    background: #1976d2;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
  ">OK</button>
</div>
  
<?php if ($successMsg || $errorMsg): ?>
  <script>
    window.onload = function() {
      const popup = document.getElementById('customPopup');
      const msgBox = document.getElementById('popupMessage');
      let audio = new Audio();

      <?php if ($successMsg): ?>
        msgBox.innerText = "Successfully added company!";
        msgBox.style.color = "green";
        audio.src = "sound/success.mp3"; // ✅ success sound path
      <?php else: ?>
        msgBox.innerText = "Error occurred! Please try again.";
        msgBox.style.color = "red";
        audio.src = "sound/error3.mp3"; // ❌ error sound path
      <?php endif; ?>

      popup.style.display = 'block';
      audio.play(); // 🔊 प्ले साउंड

      setTimeout(function() {
        window.location.href = "<?= $_SERVER['PHP_SELF'] ?>";
      }, 1500);
    };

    function closePopup() {
      document.getElementById('customPopup').style.display = 'none';
      window.location.href = "<?= $_SERVER['PHP_SELF'] ?>";
    }
  </script>
<?php endif; ?>
  
  
</body>
</html>