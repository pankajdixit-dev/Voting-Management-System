<?php
	include 'includes/session.php';

	if(isset($_POST['add'])){
		$description = $conn->real_escape_string($_POST['description']);
		$max_vote = (int)$_POST['max_vote'];

		$sql = "SELECT * FROM positions ORDER BY priority DESC LIMIT 1";
		$query = $conn->query($sql);
		$row = ($query && is_db_result($query)) ? $query->fetch_assoc() : null;

		$priority = ($row ? (int)$row['priority'] : 0) + 1;
		
		$sql = "INSERT INTO positions (description, max_vote, priority) VALUES ('$description', '$max_vote', '$priority')";
		if($conn->query($sql)){
			$_SESSION['success'] = 'Position added successfully';
		}
		else{
			$_SESSION['error'] = $conn->error;
		}

	}
	else{
		$_SESSION['error'] = 'Fill up add form first';
	}

	header('location: positions.php');
?>
