<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Customer Manager</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-sm">

  <!-- Header -->
  <header class="bg-white p-4 shadow-md mb-4">
    <div class="max-w-7xl mx-auto flex justify-between">
      <h1 class="text-xl font-bold">Customer Manager</h1>
      <!-- Future: User Info, Logout, Session Timer -->
    </div>
  </header>

  <!-- Main Form -->
  <main class="max-w-6xl mx-auto bg-white p-4 rounded shadow">
    <h2 class="text-lg font-semibold mb-4">Add / Update Customer</h2>

    <form id="customerForm" class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <input type="hidden" name="id" id="id" />

      <div>
        <label class="block font-medium">Name</label>
        <input type="text" name="name" required class="w-full border p-2 rounded" />
      </div>

      <div>
        <label class="block font-medium">Mobile</label>
        <input type="text" name="mobile" maxlength="10" class="w-full border p-2 rounded" />
      </div>

      <div>
        <label class="block font-medium">Type</label>
        <select name="type" class="w-full border p-2 rounded">
          <option value="Customer">Customer</option>
          <option value="Salesman">Salesman</option>
          <option value="Shopkeeper">Shopkeeper</option>
        </select>
      </div>

      <div>
        <label class="block font-medium">Village</label>
        <select name="village_id" class="w-full border p-2 rounded">
          <!-- Populate from DB -->
        </select>
      </div>

      <div class="md:col-span-2">
        <label class="block font-medium">Address</label>
        <textarea name="address" rows="2" class="w-full border p-2 rounded"></textarea>
      </div>

      <div class="md:col-span-2">
        <label class="block font-medium">Photo</label>
        <input type="file" name="photo" accept="image/*" class="w-full border p-2 rounded" />
        <p class="text-xs text-gray-500">Max size ~6KB | Auto Timestamp Rename</p>
      </div>

      <div class="md:col-span-2 flex justify-between">
        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Save</button>
        <button type="reset" class="bg-gray-400 text-white px-4 py-2 rounded hover:bg-gray-500">Clear</button>
      </div>
    </form>
  </main>

  <!-- Table Section -->
  <section class="max-w-7xl mx-auto mt-8 bg-white p-4 rounded shadow">
    <h2 class="text-lg font-semibold mb-3">Customer List</h2>
    
    <div class="overflow-auto max-h-96">
      <table class="min-w-[800px] w-full border-collapse">
        <thead class="bg-gray-100">
          <tr>
            <th class="border p-2">ID</th>
            <th class="border p-2">Name</th>
            <th class="border p-2">Mobile</th>
            <th class="border p-2">Type</th>
            <th class="border p-2">Village</th>
            <th class="border p-2">Address</th>
            <th class="border p-2">Photo</th>
            <th class="border p-2">Actions</th>
          </tr>
        </thead>
        <tbody id="customerTable">
          <!-- Dynamic rows will be loaded here -->
        </tbody>
      </table>
    </div>
  </section>

  <!-- Footer -->
  <footer class="text-center mt-8 p-4 text-gray-500 text-xs">
    &copy; 2025 Customer System | Session Control Enabled Soon
  </footer>

</body>
</html>