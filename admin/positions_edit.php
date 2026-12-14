<?php
	include 'includes/session.php';

	if(isset($_POST['edit'])){
		$id = (int)$_POST['id'];
		$description = $conn->real_escape_string($_POST['description']);
		$max_vote = (int)$_POST['max_vote'];

		$sql = "UPDATE positions SET description = '$description', max_vote = '$max_vote' WHERE id = '$id'";
		if($conn->query($sql)){
			$_SESSION['success'] = 'Position updated successfully';
		}
		else{
			$_SESSION['error'] = $conn->error;
		}
	}
	else{
		$_SESSION['error'] = 'Fill up edit form first';
	}

	header('location: positions.php');

?>
