<?php
	include 'includes/session.php';

	if(isset($_POST['add'])){
		$firstname = $conn->real_escape_string($_POST['firstname']);
		$lastname = $conn->real_escape_string($_POST['lastname']);
		$position = (int)$_POST['position'];
		$platform = $conn->real_escape_string($_POST['platform']);
		$filename = $conn->real_escape_string($_FILES['photo']['name'] ?? '');
		if(!empty($_FILES['photo']['name'])){
			move_uploaded_file($_FILES['photo']['tmp_name'], '../images/'.$_FILES['photo']['name']);	
		}

		$sql = "INSERT INTO candidates (position_id, firstname, lastname, photo, platform) VALUES ('$position', '$firstname', '$lastname', '$filename', '$platform')";
		if($conn->query($sql)){
			$_SESSION['success'] = 'Candidate added successfully';
		}
		else{
			$_SESSION['error'] = $conn->error;
		}

	}
	else{
		$_SESSION['error'] = 'Fill up add form first';
	}

	header('location: candidates.php');
?>
