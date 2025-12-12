<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
	header('Location: ../login/login.php');
	exit;
}
include_once '../conexao.php';
if (!isset($_GET['id'])) {
	header('Location: cardapio.php');
	exit;
}
$id = intval($_GET['id']);
$stmt = $conn->prepare('SELECT disponivel FROM cardapio WHERE id_item = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows == 0) {
	header('Location: cardapio.php');
	exit;
}
$row = $res->fetch_assoc();
$new = $row['disponivel'] ? 0 : 1;
$upd = $conn->prepare('UPDATE cardapio SET disponivel=? WHERE id_item=?');
$upd->bind_param('ii', $new, $id);
if (!$upd->execute()) {
	header('Location: cardapio.php?err=execute');
	exit;
}
if (isset($_SESSION['id_usuario'])) {
	$antes = json_encode(['disponivel' => $row['disponivel']], JSON_UNESCAPED_UNICODE);
	$depois = json_encode(['disponivel' => $new], JSON_UNESCAPED_UNICODE);
	$aud = $conn->prepare('INSERT INTO auditoria_cardapio (id_item, acao, antes, depois, alterado_por) VALUES (?, "Mudar", ?, ?, ?)');
	if ($aud) {
		$aud->bind_param('issi', $id, $antes, $depois, $_SESSION['id_usuario']);
		$aud->execute();
	}
}
header('Location: cardapio.php?ok=1');
exit;
