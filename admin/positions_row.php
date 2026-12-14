<?php 
	include 'includes/session.php';

	if(isset($_POST['id'])){
		$id = (int)$_POST['id'];
		$sql = "SELECT * FROM positions WHERE id = '$id'";
		$query = $conn->query($sql);
		$row = ($query && is_db_result($query)) ? $query->fetch_assoc() : null;

		echo json_encode($row);
	}
?>
