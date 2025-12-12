<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
	header('Location: ../login/login.php');
	exit;
}
include_once '../conexao.php';
if (!isset($_GET['id'])) {
	header('Location: mesas.php');
	exit;
}

$id = intval($_GET['id']);

$stmt = $conn->prepare('SELECT statusMesa FROM mesa WHERE id_mesa = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows == 0) {
	header('Location: mesas.php');
	exit;
}
$row = $res->fetch_assoc();

$current = isset($row['statusMesa']) ? trim($row['statusMesa']) : '';
$isInativa = (strcasecmp($current, 'Inativa') === 0);

$new = $isInativa ? 'Disponivel' : 'Inativa';

$upd = $conn->prepare('UPDATE mesa SET statusMesa = ? WHERE id_mesa = ?');
if (!$upd) {
	header('Location: mesas.php?err=prepare');
	exit;
}
$upd->bind_param('si', $new, $id);
if (!$upd->execute()) {
	header('Location: mesas.php?err=execute');
	exit;
}
if (isset($_SESSION['id_usuario'])) {
	$antes = json_encode(['statusMesa' => $current], JSON_UNESCAPED_UNICODE);
	$depois = json_encode(['statusMesa' => $new], JSON_UNESCAPED_UNICODE);
	$aud = $conn->prepare('INSERT INTO auditoria_mesa (id_mesa, acao, antes, depois, alterado_por) VALUES (?, "Mudar", ?, ?, ?)');
	if ($aud) {
		$aud->bind_param('issi', $id, $antes, $depois, $_SESSION['id_usuario']);
		$aud->execute();
	}
}

header('Location: mesas.php?ok=1');
exit;
