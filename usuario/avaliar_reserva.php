<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['id_usuario']) || !in_array($_SESSION['nivelAcesso'], [1, 2, 3])) {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado']);
    exit;
}

include_once '../conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id_reserva_get = intval($_GET['id_reserva'] ?? 0);
    if (!$id_reserva_get) { http_response_code(400); echo json_encode(['error' => 'Parâmetros inválidos']); exit; }

    $stmt = $conn->prepare("SELECT id_usuario FROM reserva WHERE id_reserva = ?");
    if (!$stmt) { http_response_code(500); echo json_encode(['error' => 'Falha ao preparar consulta']); exit; }
    $stmt->bind_param('i', $id_reserva_get);
    if (!$stmt->execute()) { http_response_code(500); echo json_encode(['error' => 'Falha ao executar consulta']); exit; }
    $stmt->bind_result($reserva_usuario_id);
    $row_exists = $stmt->fetch();
    $stmt->close();
    if (!$row_exists || intval($reserva_usuario_id) !== intval($_SESSION['id_usuario'])) {
        http_response_code(403);
        echo json_encode(['error' => 'Reserva não pertence ao usuário']);
        exit;
    }

    $stmt2 = $conn->prepare("SELECT nota, comentario FROM avaliacao WHERE id_reserva = ?");
    if (!$stmt2) { http_response_code(500); echo json_encode(['error' => 'Falha ao preparar consulta de avaliação']); exit; }
    $stmt2->bind_param('i', $id_reserva_get);
    if (!$stmt2->execute()) { http_response_code(500); echo json_encode(['error' => 'Falha ao executar consulta de avaliação']); exit; }
    $stmt2->bind_result($nota_existente, $comentario_existente);
    $has = $stmt2->fetch();
    $stmt2->close();
    echo json_encode($has ? ['nota' => intval($nota_existente), 'comentario' => ($comentario_existente ?? '')] : ['nota' => null, 'comentario' => '']);
    $conn->close();
    exit;
}

$id_reserva = intval($_POST['id_reserva'] ?? 0);
$nota = intval($_POST['nota'] ?? 0);
$comentario = trim($_POST['comentario'] ?? '');

if (!$id_reserva || $nota < 1 || $nota > 5) {
    http_response_code(400);
    echo json_encode(['error' => 'Parâmetros inválidos']);
    exit;
}

$stmt = $conn->prepare("SELECT id_usuario FROM reserva WHERE id_reserva = ?");
if (!$stmt) { http_response_code(500); echo json_encode(['error' => 'Falha ao preparar consulta']); exit; }
$stmt->bind_param('i', $id_reserva);
if (!$stmt->execute()) { http_response_code(500); echo json_encode(['error' => 'Falha ao executar consulta']); exit; }
$stmt->bind_result($reserva_usuario_id);
$row_exists = $stmt->fetch();
$stmt->close();
if (!$row_exists || intval($reserva_usuario_id) !== intval($_SESSION['id_usuario'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Reserva não pertence ao usuário']);
    exit;
}

$stmt2 = $conn->prepare("SELECT id_avaliacao FROM avaliacao WHERE id_reserva = ?");
if (!$stmt2) { http_response_code(500); echo json_encode(['error' => 'Falha ao preparar consulta de avaliação']); exit; }
$stmt2->bind_param('i', $id_reserva);
if (!$stmt2->execute()) { http_response_code(500); echo json_encode(['error' => 'Falha ao executar consulta de avaliação']); exit; }
$stmt2->bind_result($id_avaliacao);
$has_avaliacao = $stmt2->fetch();
$stmt2->close();

if ($has_avaliacao) {
    $stmt3 = $conn->prepare("UPDATE avaliacao SET nota = ?, comentario = ?, data_avaliacao = CURRENT_TIMESTAMP WHERE id_avaliacao = ?");
    if (!$stmt3) { http_response_code(500); echo json_encode(['error' => 'Falha ao preparar atualização']); exit; }
    $stmt3->bind_param('isi', $nota, $comentario, $id_avaliacao);
    if (!$stmt3->execute()) { http_response_code(500); echo json_encode(['error' => 'Falha ao atualizar avaliação']); exit; }
    $stmt3->close();
} else {
    $stmt3 = $conn->prepare("INSERT INTO avaliacao (id_usuario, id_reserva, nota, comentario) VALUES (?, ?, ?, ?)");
    if (!$stmt3) { http_response_code(500); echo json_encode(['error' => 'Falha ao preparar inserção']); exit; }
    $stmt3->bind_param('iiis', $_SESSION['id_usuario'], $id_reserva, $nota, $comentario);
    if (!$stmt3->execute()) { http_response_code(500); echo json_encode(['error' => 'Falha ao inserir avaliação']); exit; }
    $stmt3->close();
}

echo json_encode(['success' => true]);
$conn->close();
?>
