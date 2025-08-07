<?php

	// Debug Mode


	ini_set('display_errors', 1);

	ini_set('display_startup_errors', 1);
	
error_reporting(E_ALL);

// कनेक्ट



	$db = new SQLite3('database/user.db');



	// अगर अपडेट का फॉर्म सबमिट किया गया है


	if ($_SERVER['REQUEST_METHOD'] === 'POST') 
{
    

	$Id = $_POST['Id'] ?? '';
    
	$username = $_POST['username'] ?? '';
    
	$password = $_POST['password'] ?? '';

    

	if (!empty($Id) && !empty($username) && !empty($password)) 
{
        
	
	$stmt = $db->prepare("UPDATE user SET username = :username, password = :password WHERE Id = :Id");
        
	$stmt->bindValue(':username', $username, SQLITE3_TEXT);
        
	$stmt->bindValue(':password', $password, SQLITE3_TEXT);
        
	$stmt->bindValue(':Id', $Id, SQLITE3_INTEGER);
        
	$result = $stmt->execute();

        

	if ($result) {
            echo "✅ User updated successfully.";
            

	header("Location: list_user.php");
            
	exit();
        } 

else 
{
            

echo "❌ Failed to update user.";
        }
    } 

else 
{
        

echo "⚠ Please fill all fields.";
    }
}

// GET से ID आई है तो उसका डेटा लाओ


$Id = $_GET['Id'] ?? '';


if (!empty($Id)) 

{
    

	$stmt = $db->prepare("SELECT * FROM user WHERE Id = :Id");
    
	$stmt->bindValue(':Id', $Id, SQLITE3_INTEGER);
    
	$result = $stmt->execute();
    
	$user = $result->fetchArray(SQLITE3_ASSOC);

    

if (!$user) 

{
        
	echo "❌ User not found!";
        exit();
    }
} 

else 
{
    

	echo "⚠ Invalid request!";
    

exit();
}


?>


<h2>✏️ Edit User</h2>

<form method="post">
    <input type="hidden" name="Id" value="<?= $user['Id'] ?>">
    
<label>Username:</label><br>
    
<input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required><br><br>

    
<label>Password:</label><br>
    <input type="text" name="password" value="<?= htmlspecialchars($user['password']) ?>" required><br><br>

    
<button type="submit">Update User</button>
</form>