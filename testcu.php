<?php
$db = new SQLite3("business_master.db");
$editMode = isset($_GET['edit']) ? true : false;
$customer = null;

// Create photo upload folder if not exist
if (!file_exists("uploads/customer_photos")) {
    mkdir("uploads/customer_photos", 0777, true);
}

// FETCH CUSTOMER FOR EDIT
if ($editMode && isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM customer_master WHERE id = ?");
    $stmt->bindValue(1, $_GET['id'], SQLITE3_INTEGER);
    $result = $stmt->execute();
    $customer = $result->fetchArray(SQLITE3_ASSOC);
}

// FETCH VILLAGE LIST
$villages = [];
$villageResult = $db->query("SELECT id, name FROM village_master");
while ($row = $villageResult->fetchArray(SQLITE3_ASSOC)) {
    $villages[] = $row;
}

// INSERT OR UPDATE
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = $_POST['name'];
    $type = $_POST['type'];
    $mobile = $_POST['mobile'];
    $village_id = $_POST['village_id'];
    $address = $_POST['address'];
    $added_on = date("Y-m-d");

    if ($editMode) {
        // UPDATE
        $stmt = $db->prepare("UPDATE customer_master SET name=?, type=?, mobile=?, village_id=?, address=? WHERE id=?");
        $stmt->bindValue(1, $name);
        $stmt->bindValue(2, $type);
        $stmt->bindValue(3, $mobile);
        $stmt->bindValue(4, $village_id);
        $stmt->bindValue(5, $address);
        $stmt->bindValue(6, $_GET['id'], SQLITE3_INTEGER);
        $stmt->execute();
        $customerId = $_GET['id'];
    } else {
        // INSERT
        $stmt = $db->prepare("INSERT INTO customer_master (name, type, mobile, village_id, address, added_on) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bindValue(1, $name);
        $stmt->bindValue(2, $type);
        $stmt->bindValue(3, $mobile);
        $stmt->bindValue(4, $village_id);
        $stmt->bindValue(5, $address);
        $stmt->bindValue(6, $added_on);
        $stmt->execute();
        $customerId = $db->lastInsertRowID();
    }

    // FILE UPLOAD
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photoName = "customer_" . $customerId . "." . $ext;
        $photoPath = "uploads/customer_photos/" . $photoName;
        move_uploaded_file($_FILES['photo']['tmp_name'], $photoPath);

        // Save filename in DB
        $stmt = $db->prepare("UPDATE customer_master SET photo = ? WHERE id = ?");
        $stmt->bindValue(1, $photoName);
        $stmt->bindValue(2, $customerId, SQLITE3_INTEGER);
        $stmt->execute();
    }

    header("Location: customer_form.php" . ($editMode ? "?edit=1&id=$customerId" : ""));
    exit();
}
?>





<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Customer Entry</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">

  <!-- Navbar with Live Clock -->
  <div class="bg-gray-800 text-white px-4 py-3 flex justify-between items-center">
    <div class="space-x-4">
      <a href="#" class="hover:underline">Home</a>
      <a href="#" class="hover:underline">Add Customer</a>
      <a href="#" class="hover:underline">View All</a>
    </div>
    <div id="clock" class="font-mono text-sm"></div>
  </div>

  <!-- Customer Entry Form -->
  <div class="max-w-xl mx-auto bg-white p-6 mt-6 rounded-xl shadow-md space-y-4">
    <h2 class="text-xl font-bold mb-2">Add New Customer</h2>
    <form id="customerForm" class="space-y-4">
      <div>
        <label class="block">Customer ID</label>
        <input type="text" readonly id="custId" class="w-full border px-2 py-1 rounded bg-gray-100" value="Auto-ID" />
      </div>
      <div>
        <label class="block">Name</label>
        <input list="nameList" id="name" class="w-full border px-2 py-1 rounded" required />
        <datalist id="nameList"></datalist>
      </div>
      <div>
        <label class="block">Mobile</label>
        <input type="tel" id="mobile" maxlength="10" class="w-full border px-2 py-1 rounded" required />
      </div>
      <div>
        <label class="block">Type</label>
        <select id="type" class="w-full border px-2 py-1 rounded" required>
          <option value="">Select</option>
          <option value="Customer">Customer</option>
          <option value="Salesman">Salesman</option>
        </select>
      </div>
      <div>
        <label class="block">Village</label>
        <input type="text" id="village" class="w-full border px-2 py-1 rounded" required />
      </div>
      <div>
        <label class="block">Village ID</label>
        <input type="text" id="villageId" class="w-full border px-2 py-1 rounded" required />
      </div>
	  <div>
  <label class="block">Address</label>
  <textarea id="address" rows="2" class="w-full border px-2 py-1 rounded"></textarea>
</div>
	  
      <div>
        <label class="block">Photo (Max 10 KB)</label>
        <input type="file" id="photo" accept="image/*" class="w-full" />
        <img id="preview" class="mt-2 w-24 h-24 object-cover rounded border" />
      </div>
      <div class="flex space-x-2">
        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Save</button>
        <button type="reset" class="bg-gray-300 px-4 py-2 rounded hover:bg-gray-400">Reset</button>
      </div>
    </form>
  </div>

  <!-- Customer Table -->
  <div class="max-w-6xl mx-auto mt-8 overflow-x-auto">
    <h3 class="text-xl font-semibold mb-2">Customer Table</h3>
    <table class="w-full bg-white rounded shadow text-sm">
      <thead class="bg-gray-200 sticky top-0">
        <tr>
          <th class="p-2 text-left">ID</th>
          <th class="p-2 text-left">Name</th>
          <th class="p-2 text-left">Mobile</th>
          <th class="p-2 text-left">Type</th>
          <th class="p-2 text-left">Village</th>
          <th class="p-2 text-left">Village ID</th>
          <th class="p-2 text-left">Photo</th>
          <th class="p-2 text-left">Action</th>
        </tr>
      </thead>
      <tbody id="customerTableBody" class="divide-y">
        <!-- Dynamic Rows -->
      </tbody>
    </table>
  </div>

  <!-- JavaScript -->
  <script>
    const form = document.getElementById('customerForm');
    const photoInput = document.getElementById('photo');
    const preview = document.getElementById('preview');
    const tableBody = document.getElementById('customerTableBody');
    const datalist = document.getElementById('nameList');
    const custIdField = document.getElementById('custId');

    let customers = [];
    let idCounter = 1;
    let editMode = false;
    let editId = null;

    // Live Clock
    function updateClock() {
      const now = new Date();
      document.getElementById("clock").textContent = now.toLocaleTimeString();
    }
    setInterval(updateClock, 1000);
    updateClock();

    // Image Compression
    photoInput.addEventListener('change', async (e) => {
      const file = e.target.files[0];
      if (file) {
        const compressed = await compressImage(file);
        const reader = new FileReader();
        reader.onload = () => {
          preview.src = reader.result;
          preview.dataset.img = reader.result;
        };
        reader.readAsDataURL(compressed);
      }
    });

    async function compressImage(file) {
      const img = new Image();
      const reader = new FileReader();
      return new Promise((resolve) => {
        reader.onload = (e) => img.src = e.target.result;
        img.onload = () => {
          const canvas = document.createElement("canvas");
          const MAX_WIDTH = 200;
          const scale = MAX_WIDTH / img.width;
          canvas.width = MAX_WIDTH;
          canvas.height = img.height * scale;
          const ctx = canvas.getContext("2d");
          ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
          canvas.toBlob(
            (blob) => resolve(new File([blob], file.name, { type: "image/jpeg" })),
            "image/jpeg",
            0.4
          );
        };
        reader.readAsDataURL(file);
      });
    }

    // Form Submit
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const name = document.getElementById('name').value;
      const mobile = document.getElementById('mobile').value;
      const type = document.getElementById('type').value;
      const village = document.getElementById('village').value;
      const villageId = document.getElementById('villageId').value;
	  const address = document.getElementById('address').value;
      const photo = preview.dataset.img;

     if (editMode) {
  customers[index] = { id: editId, name, mobile, type, village, villageId, address, photo };
} else {
  customers.push({ id: idCounter, name, mobile, type, village, villageId, address, photo });
        idCounter++;
      }

      updateNameList();
      updateTable();
      form.reset();
      custIdField.value = "Auto-ID";
      preview.src = '';
    });

    function updateTable() {
      tableBody.innerHTML = '';
      customers.forEach((c) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td class="p-2">${c.id}</td>
          <td class="p-2">${c.name}</td>
          <td class="p-2">${c.mobile}</td>
          <td class="p-2">${c.type}</td>
          <td class="p-2">${c.village}</td>
          <td class="p-2">${c.villageId}</td>
          <td class="p-2"><img src="${c.photo}" class="w-10 h-10 rounded object-cover"/></td>
          <td class="p-2 space-x-2">
            <button onclick="editCustomer(${c.id})" class="text-blue-600 underline">Edit</button>
            <button onclick="deleteCustomer(${c.id})" class="text-red-600 underline">Delete</button>
          </td>
        `;
        tableBody.appendChild(tr);
      });
    }

    function editCustomer(id) {
      const c = customers.find(c => c.id === id);
      if (c) {
        document.getElementById('name').value = c.name;
        document.getElementById('mobile').value = c.mobile;
        document.getElementById('type').value = c.type;
        document.getElementById('village').value = c.village;
        document.getElementById('villageId').value = c.villageId;
        preview.src = c.photo;
        preview.dataset.img = c.photo;

        custIdField.value = c.id;
        editMode = true;
        editId = c.id;
      }
    }

    function deleteCustomer(id) {
      customers = customers.filter(c => c.id !== id);
      updateTable();
      updateNameList();
    }

    function updateNameList() {
      datalist.innerHTML = '';
      const names = [...new Set(customers.map(c => c.name))];
      names.forEach(name => {
        const opt = document.createElement('option');
        opt.value = name;
        datalist.appendChild(opt);
      });
    }
  </script>
</body>
</html>