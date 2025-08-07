<?php
$successMsg = "";
$errorMsg = "";
$generatedCode = "";
$db = new SQLite3('database/product_system.db');

// Ajax Requests
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'fetch_item_code' && isset($_GET['item_code'])) {
        $code = intval($_GET['item_code']);
        $stmt = $db->prepare("SELECT * FROM item_master WHERE item_code = :code");
        $stmt->bindValue(':code', $code, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $data = $res->fetchArray(SQLITE3_ASSOC);
        header('Content-Type: application/json');
        echo json_encode($data ? $data : []);
        exit;
    }

    if ($_GET['action'] === 'delete_item' && isset($_GET['item_code']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $code = intval($_GET['item_code']);
        $stmt = $db->prepare("DELETE FROM item_master WHERE item_code = :code");
        $stmt->bindValue(':code', $code, SQLITE3_INTEGER);
        $result = $stmt->execute();
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool)$result]);
        exit;
    }

    if ($_GET['action'] === 'get_next_code') {
        $maxCode = $db->querySingle("SELECT MAX(item_code) FROM item_master");
        $nextCode = $maxCode ? $maxCode + 1 : 10;
        header('Content-Type: application/json');
        echo json_encode(['nextCode' => $nextCode]);
        exit;
    }

    if ($_GET['action'] === 'fetch_item_by_name' && isset($_GET['item_name'])) {
        $name = $db->escapeString(trim($_GET['item_name']));
        $stmt = $db->prepare("SELECT * FROM item_master WHERE item_name = :name");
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
    $destinationDir = 'allimg/itemimg';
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
        $itemName = clean($_POST['item_name'] ?? '');
        $category = clean($_POST['item_category'] ?? '');
        $rate = clean($_POST['item_rate'] ?? '');
        $mobile = clean($_POST['item_mobile'] ?? '');
        $email = clean($_POST['item_email'] ?? '');
        $address = clean($_POST['item_address'] ?? '');
        $generatedCode = clean($_POST['generated_code'] ?? '');
        $code = intval($generatedCode);

        $stmtCheck = $db->prepare("SELECT * FROM item_master WHERE item_code = :code");
        $stmtCheck->bindValue(':code', $code, SQLITE3_INTEGER);
        $resultCheck = $stmtCheck->execute()->fetchArray(SQLITE3_ASSOC);

        $isUpdate = (bool)$resultCheck;

        // Duplicate name check
        $stmtDup = $db->prepare("SELECT COUNT(*) as count FROM item_master WHERE LOWER(item_name) = LOWER(:name) AND item_code != :code");
        $stmtDup->bindValue(':name', $itemName, SQLITE3_TEXT);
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
                $exists = $db->querySingle("SELECT COUNT(*) FROM item_master WHERE item_code = $checkCode");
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

        $photoName = uploadImage('item_photo', $finalCode);

        if ($isUpdate) {
            $stmt = $db->prepare("UPDATE item_master SET
                item_name = :name,
                item_category = :category,
                item_rate = :rate,
                item_mobileno = :mobile,
                item_email = :email,
                item_add = :address,
                item_photo = :photo
                WHERE item_code = :code");
        } else {
            $stmt = $db->prepare("INSERT INTO item_master (
                item_code, item_name, item_category, item_rate,
                item_mobileno, item_email, item_add, item_photo, created_at
            ) VALUES (
                :code, :name, :category, :rate, :mobile, :email, :address, :photo, :created_at
            )");
            $stmt->bindValue(':created_at', date('Y-m-d H:i:s'), SQLITE3_TEXT);
        }

        $stmt->bindValue(':code', $finalCode, SQLITE3_INTEGER);
        $stmt->bindValue(':name', $itemName, SQLITE3_TEXT);
        $stmt->bindValue(':category', $category, SQLITE3_TEXT);
        $stmt->bindValue(':rate', $rate, SQLITE3_TEXT);
        $stmt->bindValue(':mobile', $mobile, SQLITE3_TEXT);
        $stmt->bindValue(':email', $email, SQLITE3_TEXT);
        $stmt->bindValue(':address', $address, SQLITE3_TEXT);
        $stmt->bindValue(':photo', $photoName ?: ($resultCheck['item_photo'] ?? ''), SQLITE3_TEXT);
        $stmt->execute();

        $successMsg = $isUpdate ? "\u2705 \u0915\u0902\u092a\u0928\u0940 \u0905\u092a\u0921\u0947\u091f \u0939\u094b \u0917\u0908: \u0915\u094b\u0921 #$finalCode" : "\u2705 \u0915\u0902\u092a\u0928\u0940 \u0938\u0902\u091a\u092f \u0938\u0947 \u0938\u0947\u0935 \u0939\u094b \u0917\u0908: \u0915\u094b\u0921 #$finalCode";
    } catch (Exception $e) {
        $errorMsg = "\u274C \u0924\u094d\u0930\u0941\u091f\u093f: " . $e->getMessage();
    }
}

$maxCode = $db->querySingle("SELECT MAX(item_code) FROM item_master");
$nextCode = $maxCode ? $maxCode + 1 : 101;
$companies = $db->query("SELECT item_code, item_name, item_rate, item_category, item_mobileno FROM item_master ORDER BY item_code DESC");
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
      background: #ffd6dc;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    h2.title-header {
      background-color: GREEN;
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
    <h2 class="title-header">Add / Update item Details</h2>

    <form method="post" enctype="multipart/form-data" id="itemForm">
       <div class="row">
        <div class="form-group" style="max-width: 300px;">
          <label>item Name</label>
          <input type="text" name="item_name" list="item_list" required>
          <datalist id="item_list">
            <?php
              $itemList = $db->query("SELECT item_name FROM item_master ORDER BY item_name ASC");
              while ($row = $itemList->fetchArray(SQLITE3_ASSOC)) {
                  echo "<option value=\"" . htmlspecialchars($row['item_name']) . "\"></option>";
              }
            ?>
          </datalist>
        
		</div>
		
		 <div class="form-group" style="max-width: 200px;">
          <label>Search</label>
          <button type="button" class="reset-btn" onclick="searchitem()">🔄 Search</button>
        </div>

         <div class="form-group" style="max-width: 100px;">
          <label>Sell Rate</label>
          <input type="number" name="item_rate">
        </div>
		<div class="form-group" style="max-width: 200px;">
          <label>Genrate Code</label>
          <input type="text" name="generated_code" value="<?= $nextCode ?>" readonly>
        </div>
      
</div>
      
      
      <div class="form-group photo-box">
        <label>🖼️ item Photo</label>
        <input type="file" name="item_photo" onchange="previewImage(event)">
        <img id="preview" src="allimg/itemimg/<?= $itemCode ?>.jpg?t=<?= time() ?>" alt="Preview">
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
            <th>item Name</th>
			<th>Sell Rate</th>
            <th>Photo</th>
            <th>Action</th>
			
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $companies->fetchArray(SQLITE3_ASSOC)): ?>
		  
            <tr>
			
              <td><?= htmlspecialchars($row['item_code']) ?></td>
              <td><?= htmlspecialchars($row['item_name']) ?></td>
			  <td><?= htmlspecialchars($row['item_rate']) ?></td>
			  <td>
                        <?php 
                            $itemCode = $row['item_code'] ?? '';
                            $imagePath = 'allimg/itemimg/' . $itemCode . '.jpg';
                            $fileExists = !empty($itemCode) && file_exists($imagePath);
                        ?>

                        <?php if ($fileExists): ?>
                            <img src="<?= htmlspecialchars($imagePath) . '?t=' . filemtime($imagePath) ?>" width="60" height="60" alt="Image">
                        <?php else: ?>
                            ❌
                        <?php endif; ?>
                    </td>
              
              <td class="action-btns">
                <button class="edit-btn" onclick="edititem('<?= $row['item_code'] ?>')">✏️ Edit</button>
                <button class="delete-btn" onclick="deleteitem('<?= $row['item_code'] ?>')">🗑️ Delete</button>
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
    function edititem(code) {
      fetch(`?action=fetch_item_code&item_code=${code}`)
      .then(res => res.json())
      .then(data => {
        if(data) {
          document.querySelector('input[name="item_name"]').value = data.item_name || '';
          document.querySelector('input[name="item_rate"]').value = data.item_rate || '';
          document.querySelector('input[name="generated_code"]').value = data.item_code || '';

          if(data.item_photo) {
                const preview = document.getElementById('preview');
                const timestamp = new Date().getTime();
                preview.src = `allimg/itemimg/${data.item_photo}?t=${timestamp}`;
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
    function deleteitem(code) {
      if(confirm('क्या आप वाकई इस कंपनी को हटाना चाहते हैं?')) {
        fetch(`?action=delete_item&item_code=${code}`, { method: 'POST' })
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
      document.getElementById('itemForm').reset();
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
 
  function searchitem() {
  const itemcode = document.getElementById('item_code').value;

  fetch(/getitem/${itemcode})
    .then(response => response.json())
    .then(data => {
      if (data.error) {
        alert(data.error);
      } else {
        document.getElementById('item_name').value = data.item_name;
        document.getElementById('item_company').value = data.item_company;
        document.getElementById('item_rate').value = data.item_rate;

        const preview = document.getElementById('preview');
        if (data.item_photo) {
          const timestamp = new Date().getTime();
          preview.src = `allimg/itemimg/${data.item_photo}?t=${timestamp}`;
          preview.style.display = 'block';
        } else {
          preview.style.display = 'none';
        }
      }
    })
    .catch(error => {
      alert("Error fetching item: " + error);
    });
}
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const nameInput = document.querySelector('input[name="item_name"]');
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
        msgBox.innerText = "Successfully added item!";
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