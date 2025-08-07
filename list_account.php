<?php
$db = new SQLite3('database/account_master.db');
$result = $db->query("SELECT id, uid, name, photo FROM account");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Account List</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- मोबाइल के लिए जरूरी -->

    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 30px;
            background: #f8f8f8;
            margin: 0;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #004aad;
            padding: 10px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .topbar a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            font-size: 16px;
            margin: 5px 10px 5px 0;
        }

        .topbar a:hover {
            background-color: rgba(255, 255, 255, 0.15);
            border-radius: 4px;
            padding: 6px 10px;
            transition: background-color 0.3s ease;
        }

        .result-section {
            max-width: 1200px;
            margin: 30px auto;
            background: #ffffff;
            padding: 0;
            border-radius: 8px;
            box-shadow: 0 0 6px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .table-wrapper {
            max-height: 75vh;
            overflow-x: auto;
            overflow-y: auto;
            display: block;
            white-space: nowrap;
        }

        .scrollable-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        .scrollable-table th, .scrollable-table td {
            padding: 10px;
            border: 1px solid #ccc;
            text-align: center;
            background: #fff;
            transition: all 0.2s ease;
        }

        .scrollable-table thead th {
            position: sticky;
            top: 0;
            background: #007BFF;
            color: white;
            z-index: 1;
        }

        .scrollable-table td img {
            height: 70px;
            width: 80px;
            object-fit: cover;
            border-radius: 4px;
        }

        a.button {
            padding: 5px 10px;
            background: #0066cc;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
            margin: 2px;
            display: inline-block;
        }

        a.button.delete { background: #cc0000; }
        a.button.edit { background: #009933; }
        a.button.view { background: #6666cc; }

        /* ✅ Hover effect on table row */
        .scrollable-table tbody tr:hover td {
            background-color: #cfdde6;
            transform: scale(1.01);
            transition: all 0.2s ease;
            z-index: 1;
            position: relative;
        }

        @media only screen and (max-width: 600px) {
            body {
                padding: 10px;
                font-size: 14px;
            }

              .topbar {
        display: flex !important;
        flex-wrap: nowrap !important;
        overflow-x: auto;
        justify-content: flex-start;
        gap: 10px;
        padding: 10px;
        white-space: nowrap;
    }

    .topbar a {
        font-size: 14px;
        padding: 6px 10px;
        flex-shrink: 0;
        background-color: #0066cc;
        border-radius: 4px;
    }


            .result-section {
                margin: 10px;
                border-radius: 0;
                box-shadow: none;
            }

            .table-wrapper {
                max-height: 60vh;
                overflow-x: auto;
                overflow-y: auto;
            }

            .scrollable-table {
                min-width: 400px;
                font-size: 12px;
            }

            .scrollable-table th, .scrollable-table td {
                padding: 6px;
            }

            .scrollable-table td img {
                height: 50px;
                width: 50px;
                object-fit: cover;
            }

            .scrollable-table tr {
                height: 60px;
            }

            a.button {
                padding: 4px 8px;
                font-size: 12px;
                margin: 1px;
            }
        }
    </style>
</head>
<body>

<!-- 🔝 Topbar with Home and Logout -->
<div class="topbar">
    <div class="left"><a href="welcome.php">🏠 Home</a></div>
    <div class="left"><a href="#" label="voucher">📘 ट्रांजैक्शन खोजें</a></div>
    <div class="right"><a href="logout.php">🔒 Logout</a></div>
</div>

<div class="result-section">
    <div class="table-wrapper">
        <table class="scrollable-table">
            <thead>
                <tr>
                    <th>UID</th>
                    <th>Name</th>
                    <th>Photo</th>
                    <th>Action</th>
                    <th>Transaction</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetchArray(SQLITE3_ASSOC)): ?>
                <tr>
                    <td><?= htmlspecialchars($row['uid']) ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><img src="uploads/<?= $row['uid'] ?>.jpg?ver=<?= time() ?>" alt="Photo"></td>
                    <td>
                        <a class="button view" href="view_account.php?id=<?= $row['id'] ?>">View ID</a>
                        <a class="button edit" href="edit_account.php?id=<?= $row['id'] ?>">Edit ID</a>
                        <a class="button delete" href="delete_account.php?id=<?= $row['id'] ?>" onclick="window.open(this.href, 'popupWindow', 'width=500,height=550,left=400,top=100'); return false;">Delete ID</a>
                    </td>
                    <td>
                        <a class="button edit" href="journalbook.php?uid1=<?= $row['uid'] ?>&uid2=" onclick="return confirm('Are you sure?')">TXN Entry</a>
                        <a class="button edit" href="add_openingamount.php?uid2=<?= $row['uid'] ?>&voucher=" onclick="return confirm('Are you sure?')">Add Rs.</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>