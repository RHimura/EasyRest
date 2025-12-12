<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
    header('Location: ../login/login.php');
    exit;
}
include_once '../conexao.php';

if (!isset($_GET['id'])) {
    header('Location: logs_sistema.php');
    exit;
}
$id = intval($_GET['id']);

$stmt = $conn->prepare('UPDATE logsistema SET log_datafinal = NOW() WHERE id_log = ? AND log_datafinal IS NULL');
$stmt->bind_param('i', $id);
$stmt->execute();

header('Location: logs_sistema.php');
exit;
