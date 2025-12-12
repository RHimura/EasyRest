<?php
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado']);
    exit;
}
include_once '../conexao.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'Parâmetros inválidos']);
    exit;
}

$stmt = $conn->prepare('SELECT a.nota, a.comentario, a.data_avaliacao, u.nome AS avaliador FROM avaliacao a JOIN usuario u ON a.id_usuario = u.id_usuario WHERE a.id_reserva = ?');
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Falha ao preparar consulta']);
    exit;
}
$stmt->bind_param('i', $id);
if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['error' => 'Falha ao executar consulta']);
    exit;
}
$stmt->bind_result($nota, $comentario, $data_avaliacao, $avaliador);
if ($stmt->fetch()) {
    echo json_encode([
        'nota' => intval($nota),
        'comentario' => $comentario ?: '',
        'data' => $data_avaliacao,
        'avaliador' => $avaliador ?: ''
    ]);
} else {
    echo json_encode(['nota' => null, 'comentario' => '']);
}
$stmt->close();
$conn->close();
