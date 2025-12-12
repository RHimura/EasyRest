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

$sql = "SELECT r.id_reserva, r.id_usuario, u.nome, r.data_reserva, h.hora AS horario, r.qtd_pessoas, r.tipo_reserva, r.statusReserva, r.valor_reserva, r.data_criacao, GROUP_CONCAT(m.numero) AS mesas, GROUP_CONCAT(DISTINCT p.descricao SEPARATOR ' | ') AS observacao FROM reserva r JOIN usuario u ON r.id_usuario = u.id_usuario JOIN horario_fixo h ON r.id_horario = h.id_horario LEFT JOIN reserva_mesa rm ON r.id_reserva = rm.id_reserva LEFT JOIN mesa m ON rm.id_mesa = m.id_mesa LEFT JOIN preferencia p ON r.id_reserva = p.id_reserva AND p.tipo_preferencia = 'Observação' WHERE r.id_reserva = ? GROUP BY r.id_reserva LIMIT 1";
$stmt = $conn->prepare($sql);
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
$stmt->bind_result($id_reserva, $id_usuario, $nome, $data_reserva, $horario, $qtd_pessoas, $tipo_reserva, $statusReserva, $valor_reserva, $data_criacao, $mesas, $observacao);
if ($stmt->fetch()) {
    echo json_encode([
        'id_reserva' => $id_reserva,
        'id_usuario' => $id_usuario,
        'nome' => $nome,
        'data_reserva' => $data_reserva,
        'horario' => $horario,
        'qtd_pessoas' => $qtd_pessoas,
        'tipo_reserva' => $tipo_reserva,
        'statusReserva' => $statusReserva,
        'valor_reserva' => $valor_reserva,
        'data_criacao' => $data_criacao,
        'mesas' => $mesas,
        'observacao' => $observacao
    ]);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Reserva não encontrada']);
}
$stmt->close();
$conn->close();
