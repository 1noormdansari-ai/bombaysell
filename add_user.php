<?php

	// Debug Mode on
	ini_set('display_errors', 1);

	ini_set('display_startup_errors', 1);

	error_reporting(E_ALL);
		

if ($_SERVER['REQUEST_METHOD'] === 'POST') 
{
    
	$db = new SQLite3('database/user.db');
    
    
// Get input
    
	$username = $_POST['username'] ?? '';
    
	$password = $_POST['password'] ?? '';
    
    

// Check input
    
	if (!empty($username) && !empty($password)) 

{
        
	$stmt = $db->prepare("INSERT INTO user (username, password) VALUES (:username, :password)");
        
	$stmt->bindValue(':username', $username, SQLITE3_TEXT);
        
	$stmt->bindValue(':password', $password, SQLITE3_TEXT);
        
	$result = $stmt->execute();
        
        
		
	if ($result) 
{
            

	echo "✅ User added successfully.";
            
	
	header("Location: index.php"); // या जहां redirect करना हो
            

	exit();
        

	} else 

	{
            

	echo "❌ Failed to insert user.";
        
}
    } 

else 

	{
        
	
	echo "⚠ Please fill both username and password.";
    }
}


	?>

	

<h2>Add New User</h2>
<form method="post">
    

	<label>Username:</label><br>
    
	<input type="text" name="username" required><br><br>
    
	<label>Password:</label><br>
    <input type="text" name="password" required><br><br>
    

	<button type="submit">Add User</button>
</form>