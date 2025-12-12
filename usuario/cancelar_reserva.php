<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

$nivel = isset($_SESSION['nivelAcesso']) ? intval($_SESSION['nivelAcesso']) : 0;

if (!isset($_SESSION['id_usuario']) || !in_array($nivel, [1, 2, 3])) {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método não permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

include_once '../conexao.php';

$id = intval($_POST['id'] ?? 0);
$motivo = trim($_POST['motivo'] ?? '');

if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($motivo)) {
    http_response_code(400);
    echo json_encode(['error' => 'Motivo do cancelamento é obrigatório'], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = $conn->prepare("SELECT id_usuario, tipo_reserva, statusReserva, data_reserva, id_horario FROM reserva WHERE id_reserva = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
if (!$row || intval($row['id_usuario']) !== intval($_SESSION['id_usuario'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Reserva não pertence ao usuário']);
    exit;
}

$statusAtual = trim($row['statusReserva'] ?? '');
if (in_array($statusAtual, ['Em Andamento', 'Finalizada'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Esta reserva não pode ser cancelada no status atual']);
    exit;
}

$status = 'Cancelada';
$stmt2 = $conn->prepare("UPDATE reserva SET statusReserva = ?, motivo_cancelamento = ? WHERE id_reserva = ?");
$stmt2->bind_param('ssi', $status, $motivo, $id);
if ($stmt2->execute()) {
    $obs = 'Cancelado pelo cliente';
    $stmt3 = $conn->prepare("INSERT INTO reserva_status_historico (id_reserva, statusReservaHist, observacao, alterado_por) VALUES (?, ?, ?, ?)");
    $stmt3->bind_param('issi', $id, $status, $obs, $_SESSION['id_usuario']);
    $stmt3->execute();
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['error' => $conn->error]);
}

$conn->close();
?>
