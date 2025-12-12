<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado']);
    exit;
}

include_once '../conexao.php';

$id = intval($_POST['id'] ?? 0);

if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'ID inválido']);
    exit;
}

$status = 'Cancelada';
$stmt = $conn->prepare("UPDATE reserva SET statusReserva = ? WHERE id_reserva = ?");
$stmt->bind_param('si', $status, $id);

if ($stmt->execute()) {
    $obs = (isset($_SESSION['nivelAcesso']) && $_SESSION['nivelAcesso'] == 2) ? 'Cancelado por gerente' : 'Cancelado por admin';
    $acao = 'Cancelar';
    $stmt2 = $conn->prepare("INSERT INTO reserva_status_historico (id_reserva, statusReservaHist, acao, observacao, alterado_por) VALUES (?, ?, ?, ?, ?)");
    $stmt2->bind_param('isssi', $id, $status, $acao, $obs, $_SESSION['id_usuario']);
    $stmt2->execute();

    http_response_code(200);
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['error' => $conn->error]);
}

$conn->close();
