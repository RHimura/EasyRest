<?php
ob_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=30');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

try {
    $servidor = "";
    $usuario = "";
    $senha = "";
    $dbname = "";

    $conn = new mysqli($servidor, $usuario, $senha, $dbname);

    if ($conn->connect_error) {
        throw new Exception("Erro de conexão: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");

    $data = trim($_GET['data'] ?? '');
    $horario = trim($_GET['horario'] ?? '');
    $qtd_pessoas = intval($_GET['pessoas'] ?? 0);

    if (!$data || !$horario || !$qtd_pessoas) {
        ob_end_clean();
        http_response_code(400);
        echo json_encode(['error' => 'Parâmetros inválidos'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtHorario = $conn->prepare("SELECT id_horario FROM horario_fixo WHERE TIME_FORMAT(hora, '%H:%i') = ? LIMIT 1");
    
    if (!$stmtHorario) {
        throw new Exception("Erro ao preparar consulta de horário");
    }
    
    $stmtHorario->bind_param('s', $horario);
    $stmtHorario->execute();
    $resHorario = $stmtHorario->get_result();

    if ($resHorario->num_rows === 0) {
        $stmtHorario->close();
        ob_end_clean();
        http_response_code(400);
        echo json_encode(['error' => 'Horário inválido: ' . $horario], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $rowHorario = $resHorario->fetch_assoc();
    $id_horario = $rowHorario['id_horario'];
    $stmtHorario->close();

        $stmt = $conn->prepare("
            SELECT m.id_mesa, m.numero, m.capacidade, m.localizacao, m.statusMesa
            FROM mesa m
            WHERE m.capacidade >= ?
                AND m.statusMesa = 'Disponivel'
                AND m.id_mesa NOT IN (
                    SELECT DISTINCT rm.id_mesa
                    FROM reserva_mesa rm
                    INNER JOIN reserva r ON rm.id_reserva = r.id_reserva
                    WHERE r.data_reserva = ?
                        AND r.id_horario = ?
                        AND r.statusReserva IN ('Pendente', 'Confirmada', 'Em Andamento')
                )
            ORDER BY m.capacidade ASC
            LIMIT 50
        ");

    if (!$stmt) {
        throw new Exception("Erro ao preparar consulta de mesas");
    }

    $stmt->bind_param('isi', $qtd_pessoas, $data, $id_horario);
    $stmt->execute();
    $res = $stmt->get_result();

    $mesas = [];
    while ($row = $res->fetch_assoc()) {
        $mesas[] = $row;
    }

    $stmt->close();
    $conn->close();
    
    ob_end_clean();
    echo json_encode($mesas, JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['error' => 'Erro interno: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>