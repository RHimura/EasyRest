<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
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

$stmt = $conn->prepare("SELECT ri.quantidade, c.nome_item, c.preco FROM reserva_itemcardapio ri JOIN cardapio c ON ri.id_item = c.id_item WHERE ri.id_reserva = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao preparar consulta: ' . $conn->error]);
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
