<?php
	include 'includes/session.php';

	if(isset($_POST['add'])){
		$firstname = $conn->real_escape_string($_POST['firstname']);
		$lastname = $conn->real_escape_string($_POST['lastname']);
		$password = $conn->real_escape_string(password_hash($_POST['password'], PASSWORD_DEFAULT));
		$rawName = $_FILES['photo']['name'] ?? '';
		$filename = $conn->real_escape_string($rawName);
		if(!empty($rawName)){
			move_uploaded_file($_FILES['photo']['tmp_name'], '../images/'.$rawName);	
		}
		//generate voters id
		$set = '123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
		$voter = substr(str_shuffle($set), 0, 15);

		$sql = "INSERT INTO voters (voters_id, password, firstname, lastname, photo) VALUES ('$voter', '$password', '$firstname', '$lastname', '$filename')";
		if($conn->query($sql)){
			$_SESSION['success'] = 'Voter added successfully';
		}
		else{
			$_SESSION['error'] = $conn->error;
		}

	}
	else{
		$_SESSION['error'] = 'Fill up add form first';
	}

	header('location: voters.php');
?>
