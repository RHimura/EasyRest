<?php
session_start();

if (isset($_SESSION['id_usuario'])) {
	include_once '../conexao.php';
	
	$id_usuario = intval($_SESSION['id_usuario']);
	
	if (isset($_SESSION['id_log'])) {
		$id_log = intval($_SESSION['id_log']);
		$log_update = $conn->prepare("UPDATE logsistema SET log_datafinal = CURRENT_TIMESTAMP WHERE id_log = ? AND id_usuario = ?");
		$log_update->bind_param('ii', $id_log, $id_usuario);
		$log_update->execute();
	} else {
		$log_update = $conn->prepare("UPDATE logsistema SET log_datafinal = CURRENT_TIMESTAMP WHERE id_usuario = ? AND log_datafinal IS NULL ORDER BY id_log DESC LIMIT 1");
		$log_update->bind_param('i', $id_usuario);
		$log_update->execute();
	}
	
	$conn->close();
}

session_unset();
session_destroy();
header('Location: ../login/login.php');
exit;
?>