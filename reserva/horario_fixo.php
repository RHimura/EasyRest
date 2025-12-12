<?php
header('Content-Type: application/json');
include_once '../conexao.php';

$sql = "SELECT id_horario, TIME_FORMAT(hora, '%H:%i') as hora_formatada FROM horario_fixo ORDER BY hora ASC";
$result = $conn->query($sql);
$horarios = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $horarios[] = $row;
    }
}
echo json_encode($horarios);
$conn->close();
?>
