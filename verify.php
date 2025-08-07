<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $User = $_POST['username'];
    $password = $_POST['Password'];

    // DB कनेक्शन
    class MyDB extends SQLite3 {
        function __construct() {
            $this->open('database/user.db');  // ध्यान दें path सही होना चाहिए
        }
    }

    $db = new MyDB();

    if (!$db) {
        echo "Database connection failed";
        exit();
    }

    // Query चलाएं
    $stmt = $db->prepare('SELECT * FROM user WHERE username = :User AND Password = :password');
    $stmt->bindValue(':User', $User, SQLITE3_TEXT);
    $stmt->bindValue(':password', $password, SQLITE3_TEXT);

    $result = $stmt->execute();
    $row = $result->fetchArray(SQLITE3_ASSOC);

    if ($row) {
        $_SESSION['User'] = $User;
        header("Location: bombaysell Home.php");
    } else {
        header("Location: index.php?error=Invalid Username or Password");
    }

    $db->close();
}
?>
