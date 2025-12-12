<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['nivelAcesso'] != 3) {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado']);
    exit;
}

include_once '../conexao.php';

$id_reserva = intval($_GET['id'] ?? 0);
if (!$id_reserva) {
    http_response_code(400);
    echo json_encode(['error' => 'ID da reserva inválido']);
    exit;
}

$stmtCheck = $conn->prepare('SELECT id_usuario FROM reserva WHERE id_reserva = ?');
if (!$stmtCheck) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao preparar verificação']);
    exit;
}
$stmtCheck->bind_param('i', $id_reserva);
$stmtCheck->execute();
$stmtCheck->bind_result($id_usuario_reserva);
$rowExists = $stmtCheck->fetch();
$stmtCheck->close();

if (!$rowExists || intval($id_usuario_reserva) !== intval($_SESSION['id_usuario'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Reserva não pertence ao usuário']);
    exit;
}

$stmt = $conn->prepare('SELECT ri.quantidade, c.nome_item, c.preco FROM reserva_itemcardapio ri JOIN cardapio c ON ri.id_item = c.id_item WHERE ri.id_reserva = ?');
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao preparar consulta']);
    exit;
}
$stmt->bind_param('i', $id_reserva);
$stmt->execute();
$res = $stmt->get_result();

$itens = [];
while ($row = $res->fetch_assoc()) {
    $itens[] = $row;
}

echo json_encode($itens);
$conn->close();
