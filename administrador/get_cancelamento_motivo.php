<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['nome'])) { http_response_code(401); echo json_encode(['error'=>'not-auth']); exit; }
$nivel = isset($_SESSION['nivel']) ? intval($_SESSION['nivel']) : null;
$nivelAcesso = isset($_SESSION['nivelAcesso']) ? intval($_SESSION['nivelAcesso']) : null;
if (!in_array($nivel, [1,2], true) && !in_array($nivelAcesso, [1,2], true)) { http_response_code(403); echo json_encode(['error'=>'forbidden']); exit; }

include_once '../conexao.php';
$id = isset($_GET['id_reserva']) ? intval($_GET['id_reserva']) : 0;
if ($id <= 0) { http_response_code(400); echo json_encode(['error'=>'bad-request']); exit; }

$motivo = '';
if ($stmt = $conn->prepare("SELECT COALESCE(r.motivo_cancelamento,'') AS motivo FROM reserva r WHERE r.id_reserva = ?")) {
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        if (method_exists($stmt, 'get_result')) {
            $res = $stmt->get_result();
            if ($res && $row = $res->fetch_assoc()) { $motivo = $row['motivo']; }
        } else {
            $stmt->bind_result($motivo);
            $stmt->fetch();
        }
    }
    $stmt->close();
}

if ($motivo === '') {
    if ($stmt2 = $conn->prepare("SELECT descricao FROM logs_sistema WHERE acao = 'cancelamento' AND id_reserva = ? ORDER BY data_log DESC LIMIT 1")) {
        $stmt2->bind_param('i', $id);
        if ($stmt2->execute()) {
            if (method_exists($stmt2, 'get_result')) {
                $res2 = $stmt2->get_result();
                if ($res2 && $row2 = $res2->fetch_assoc()) { $motivo = $row2['descricao']; }
            } else {
                $stmt2->bind_result($motivo);
                $stmt2->fetch();
            }
        }
        $stmt2->close();
    }
}

echo json_encode(['motivo' => $motivo]);
