<?php

	// Debug Mode


	ini_set('display_errors', 1);

	ini_set('display_startup_errors', 1);
	
error_reporting(E_ALL);

// कनेक्ट



	$db = new SQLite3('database/user.db');



	// अगर अपडेट का फॉर्म सबमिट किया गया है


	$Id = $_GET['Id'] ?? '';
 

	if (!empty($Id))
	{
		
		$stmt = $db->prepare("DELETE FROM user WHERE Id = :Id");
		$stmt->bindValue(':Id', $Id, SQLITE3_INTEGER);


			$result = $stmt->execute();



	
	if ($result) {
                       

	header("Location: list_user.php");
            
	exit();
        } 
else 
{
            

echo "  X Failed to Delete user.";
        }
    } 

else 
{
            

echo "  Alert !  Invaild user.";
        }
   

?>  

