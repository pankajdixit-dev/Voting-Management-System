<?php 
	include 'includes/session.php';

	if(isset($_POST['id'])){
		$id = (int)$_POST['id'];
		$sql = "SELECT *, candidates.id AS canid FROM candidates LEFT JOIN positions ON positions.id=candidates.position_id WHERE candidates.id = '$id'";
		$query = $conn->query($sql);
		$row = ($query && is_db_result($query)) ? $query->fetch_assoc() : null;

		echo json_encode($row);
	}
?>
