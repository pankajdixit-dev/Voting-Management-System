<?php
	include 'includes/session.php';

	if(isset($_POST['edit'])){
		$id = (int)$_POST['id'];
		$firstname = $conn->real_escape_string($_POST['firstname']);
		$lastname = $conn->real_escape_string($_POST['lastname']);
		$password = $_POST['password'];

		$sql = "SELECT * FROM voters WHERE id = $id";
		$query = $conn->query($sql);
		$row = ($query && is_db_result($query)) ? $query->fetch_assoc() : null;

		if(!$row){
			$_SESSION['error'] = 'Voter not found';
		}
		else{
			if($password == $row['password']){
				$password = $row['password'];
			}
			else{
				$password = password_hash($password, PASSWORD_DEFAULT);
			}
			$password = $conn->real_escape_string($password);

			$sql = "UPDATE voters SET firstname = '$firstname', lastname = '$lastname', password = '$password' WHERE id = '$id'";
			if($conn->query($sql)){
				$_SESSION['success'] = 'Voter updated successfully';
			}
			else{
				$_SESSION['error'] = $conn->error;
			}
		}
	}
	else{
		$_SESSION['error'] = 'Fill up edit form first';
	}

	header('location: voters.php');

?>
