<?php
$servername = "localhost";
$username = "root";
$password = "";

// कनेक्शन बनाओ
$conn = new mysqli($servername, $username, $password);
if ($conn->connect_error) {
    die("कनेक्शन फेल: " . $conn->connect_error);
}

// डेटाबेस बनाओ
$dbname = "product_system";
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    echo "✅ डेटाबेस '$dbname' बन गया<br>";
} else {
    die("❌ डेटाबेस नहीं बन पाया: " . $conn->error);
}

$conn->close();

// डेटाबेस से दुबारा कनेक्ट करो
$conn = new mysqli($servername, $username, $password, $dbname);

// टेबल्स बनाओ

// item_master
$sql = "CREATE TABLE IF NOT EXISTS item_master (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL,
    item_code VARCHAR(10) NOT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql);

// company_master
$sql = "CREATE TABLE IF NOT EXISTS company_master (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(100) NOT NULL,
    company_code VARCHAR(10) NOT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql);

// vendor_master
$sql = "CREATE TABLE IF NOT EXISTS vendor_master (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_name VARCHAR(100) NOT NULL,
    vendor_code VARCHAR(10) NOT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql);

// product_master
$sql = "CREATE TABLE IF NOT EXISTS product_master (
    id INT AUTO_INCREMENT PRIMARY KEY,
    material_type VARCHAR(50) NOT NULL,
    material_code VARCHAR(5) NOT NULL,
    size_type VARCHAR(50) NOT NULL,
    size_code VARCHAR(5) NOT NULL,
    form_type VARCHAR(50) NOT NULL,
    form_code VARCHAR(5) NOT NULL,
    item_id INT NOT NULL,
    company_id INT NOT NULL,
    vendor_id INT NOT NULL,
    full_product_code VARCHAR(30) NOT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql);

echo "✅ सभी टेबल्स तैयार हो गए!";
$conn->close();
?>