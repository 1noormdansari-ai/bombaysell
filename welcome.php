<?php
session_start();
if (!isset($_SESSION['User'])) {
    header("Location: index.php");
    exit();
}
$username = $_SESSION['User'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- ✅ मोबाइल के लिए जरूरी -->

    <style>
        body {
            font-family: Arial;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            background-color: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .navbar {
            background-color: #333;
            overflow: hidden;
        }

        .navbar a {
            float: left;
            display: block;
            color: #f2f2f2;
            text-align: center;
            padding: 16px 20px;
            text-decoration: none;
        }

        .dropdown {
            float: left;
            overflow: hidden;
        }

        .dropdown .dropbtn {
            cursor: pointer;
            font-size: 16px;
            border: none;
            outline: none;
            color: white;
            padding: 16px 20px;
            background-color: inherit;
        }

        .navbar a:hover,
        .dropdown:hover .dropbtn {
            background-color: #575757;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #f9f9f9;
            min-width: 150px;
            z-index: 1;
            box-shadow: 0px 8px 16px 0px rgba(0, 0, 0, 0.2);
        }

        .dropdown-content a {
            float: none;
            color: #333;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            text-align: left;
        }

        .dropdown-content a:hover {
            background-color: #ddd;
        }

        .dropdown:hover .dropdown-content {
            display: block;
        }

        .content {
            padding: 30px;
            text-align: center;
        }

        /* ✅ सिर्फ मोबाइल (600px तक) के लिए */
        @media only screen and (max-width: 600px) {
            body {
                padding: 10px;
                font-size: 16px;
            }

            .container {
                width: 100%;
                padding: 15px;
                margin: 0;
                border-radius: 0;
                box-shadow: none;
            }

            .navbar a, .dropdown .dropbtn {
                padding: 12px 10px;
                font-size: 14px;
            }

            .content {
                padding: 20px;
            }
        }
    </style>
</head>

<body> <!-- ✅ सही स्थान पर -->

    <div class="container"> <!-- ✅ अब सही जगह पर -->

        <div class="navbar">

            <!-- Users Dropdown -->
            <div class="dropdown">
                <button class="dropbtn">Users ▾</button>
                <div class="dropdown-content">
                    <a href="add_user.php">New</a>
                    <a href="list_user.php">List</a>
                </div>
            </div>

            <!-- My Account Dropdown -->
            <div class="dropdown">
                <button class="dropbtn">My Account ▾</button>
                <div class="dropdown-content">
                    <a href="add_account.php">Add Account</a>
                    <a href="list_account.php">Account List</a>
                    <a href="journalbook.php">Journal Book</a>
                    <a href="add_openingamount.php">Add Opening Amount</a>
                    <a href="searchdata.php">Search Entry</a>
					
					<a href="voucher_edit.php">vocher edit</a>
					<a href="jtest.php">JTest</a>
					
                </div>
            </div>
			
			  <!-- My Account Dropdown -->
            <div class="dropdown">
                <button class="dropbtn">My Account ▾</button>
                <div class="dropdown-content">
					<a href="testpro.php">Test</a>
					<a href="flipzone_home.html">flipzone</a>
					<a href="save_company.php">Test</a>
				</div>
				</div>
            <a href="logout.php" style="float:right;">Logout</a>
        </div>

        <div class="content">
            <h1>Welcome, <?php echo strtoupper($username); ?></h1>
            <p>Select an action from the menus above.</p>
        </div>

    </div> <!-- container -->

</body>
</html>