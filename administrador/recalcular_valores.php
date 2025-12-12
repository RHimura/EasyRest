<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
  header('Location: ../login/login.php');
  exit;
}
include_once '../conexao.php';

$sqlComum = "UPDATE reserva SET valor_reserva = qtd_pessoas * 100 WHERE tipo_reserva = 'Comum' AND (valor_reserva IS NULL OR valor_reserva = 0)";
if (!$conn->query($sqlComum)) {
    error_log("Erro ao recalcular reservas comuns: " . $conn->error);
}

$sqlPers = "UPDATE reserva r
            SET r.valor_reserva = (r.qtd_pessoas * 100) + (
                SELECT IFNULL(SUM(ri.quantidade * c.preco), 0)
                FROM reserva_itemcardapio ri
                JOIN cardapio c ON c.id_item = ri.id_item
                WHERE ri.id_reserva = r.id_reserva
            )
            WHERE r.tipo_reserva = 'Personalizada'";
if (!$conn->query($sqlPers)) {
    error_log("Erro ao recalcular reservas personalizadas: " . $conn->error);
}

$conn->close();
header('Location: pagamentos.php?recalc=1');
exit;
