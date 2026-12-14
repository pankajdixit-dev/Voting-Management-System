<?php
	include 'includes/session.php';

	if(isset($_POST['upload'])){
		$id = (int)$_POST['id'];
		$rawName = $_FILES['photo']['name'] ?? '';
		$filename = $conn->real_escape_string($rawName);
		if(!empty($rawName)){
			move_uploaded_file($_FILES['photo']['tmp_name'], '../images/'.$rawName);	
		}
		
		$sql = "UPDATE voters SET photo = '$filename' WHERE id = '$id'";
		if($conn->query($sql)){
			$_SESSION['success'] = 'Photo updated successfully';
		}
		else{
			$_SESSION['error'] = $conn->error;
		}

	}
	else{
		$_SESSION['error'] = 'Select voter to update photo first';
	}

	header('location: voters.php');
?>
