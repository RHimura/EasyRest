<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
    header('Location: ../login/login.php');
    exit;
}
include_once '../conexao.php';
if (!isset($_GET['id'])) {
    header('Location: usuarios.php');
    exit;
}
$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT statusUser, nivelAcesso FROM usuario WHERE id_usuario = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows == 0) {
    header('Location: usuarios.php');
    exit;
}
$u = $res->fetch_assoc();
$current = isset($u['statusUser']) ? trim($u['statusUser']) : '';
$isAtivo = (strcasecmp($current, 'ativo') === 0);
$new = $isAtivo ? 'inativo' : 'ativo';
if ($_SESSION['nivelAcesso'] == 2 && intval($u['nivelAcesso']) === 1) {
    header('Location: usuarios.php?err=toggle_admin');
    exit;
}
$upd = $conn->prepare("UPDATE usuario SET statusUser = ? WHERE id_usuario = ?");
if (!$upd) {
    header('Location: usuarios.php?err=prepare');
    exit;
}
$upd->bind_param('si', $new, $id);
if (!$upd->execute()) {
    header('Location: usuarios.php?err=execute');
    exit;
}
if (isset($_GET['action']) && $_GET['action'] === 'activate') {
    header('Location: usuarios.php?msg=ativado');
} elseif (isset($_GET['action']) && $_GET['action'] === 'inactivate') {
    header('Location: usuarios.php?msg=inativado');
} else {
    header('Location: usuarios.php?ok=1');
}
exit;
