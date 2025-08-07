<?php
// Debug Mode
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// DB Connect
$db = new SQLite3('database/user.db');

// Fetch all users
$results = $db->query("SELECT * FROM user");
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>👥 Users List</title>
    <style>
        table {
            width: 60%;
            border-collapse: collapse;
            margin: 20px auto;
        }

        th, td {
            border: 1px solid #999;
            padding: 10px;
            text-align: center;
        }

        th {
            background-color: #f2f2f2;
        }

        h2 {
            text-align: center;
        }

        a {
            text-decoration: none;
            padding: 4px 8px;
        }

        .edit {
            color: #007bff;
        }

        .delete {
            color: #e60000;
        }
    </style>
</head>
<body>

<h2>👥 Registered Users</h2>

<table>
    <tr>
        <th>ID</th>
        <th>Username</th>
        <th>Password</th>
        <th>Action</th>
    </tr>

    <?php while ($row = $results->fetchArray(SQLITE3_ASSOC)) { ?>
        <tr>
            <td><?= $row['Id'] ?></td>
            <td><?= htmlspecialchars($row['username']) ?></td>
            <td><?= htmlspecialchars($row['password']) ?></td>
            <td>
                <a class="edit" href="edit_user.php?Id=<?= $row['Id'] ?>">✏️ Edit</a> |
                <a class="delete" href="#" onclick="confirmDelete(<?= $row['Id'] ?>)"> Delete</a>
            </td>
        </tr>
    <?php } ?>

</table>

<script>
function confirmDelete(Id) {
    if (confirm("⚠️ क्या आप वाकई इस यूज़र को हटाना चाहते हैं?")) {
        window.location.href = "delete_user.php?Id=" + Id;
    }
}
</script>

</body>
</html>