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
$status = trim($_POST['status'] ?? '');

if (!$id || !$status) {
    http_response_code(400);
    echo json_encode(['error' => 'Parâmetros inválidos']);
    exit;
}

$statusValidos = ['Pendente', 'Confirmada', 'Em Andamento', 'Finalizada', 'Cancelada'];
if (!in_array($status, $statusValidos)) {
    http_response_code(400);
    echo json_encode(['error' => 'Status inválido']);
    exit;
}

$stmt = $conn->prepare("UPDATE reserva SET statusReserva = ? WHERE id_reserva = ?");
$stmt->bind_param('si', $status, $id);

if ($stmt->execute()) {
    if ($status === 'Finalizada') {
        $sqlValor = "UPDATE reserva SET valor_reserva = qtd_pessoas * 100
                     WHERE id_reserva = ? AND tipo_reserva = 'Comum' AND (valor_reserva IS NULL OR valor_reserva = 0)";
        if ($fix = $conn->prepare($sqlValor)) {
            $fix->bind_param('i', $id);
            $fix->execute();
        }

        $sqlPers = "UPDATE reserva r
                     SET r.valor_reserva = (
                        SELECT IFNULL(SUM(ri.quantidade * c.preco), 0)
                        FROM reserva_itemcardapio ri
                        JOIN cardapio c ON c.id_item = ri.id_item
                        WHERE ri.id_reserva = r.id_reserva
                     )
                     WHERE r.id_reserva = ? AND r.tipo_reserva = 'Personalizada' AND (r.valor_reserva IS NULL OR r.valor_reserva = 0)";
        if ($fix2 = $conn->prepare($sqlPers)) {
            $fix2->bind_param('i', $id);
            $fix2->execute();
        }
    }
    $mapAcao = [
        'Pendente' => 'Reabrir',
        'Confirmada' => 'Confirmar',
        'Em Andamento' => 'Iniciar Atendimento',
        'Finalizada' => 'Finalizar',
        'Cancelada' => 'Cancelar'
    ];
    $acao = isset($mapAcao[$status]) ? $mapAcao[$status] : 'Atualizar Status';

    $obs = (isset($_SESSION['nivelAcesso']) && $_SESSION['nivelAcesso'] == 2) ? 'Alterado por gerente' : 'Alterado por admin';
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
