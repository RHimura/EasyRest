<?php
session_start();
include '../conexao.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login/login.php");
    exit;
}

$id_usuario = intval($_SESSION['id_usuario']);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $conn->begin_transaction();

    try {
        $tipo_reserva_raw = strtolower(trim($_POST['tipo_reserva']));
        $tipo_reserva = ($tipo_reserva_raw === 'personalizada') ? 'Personalizada' : 'Comum';
        $data_reserva = $_POST['data_reserva'];
        $qtd_pessoas  = $_POST['qtd_pessoas'];
        $horario_input = $_POST['horario'];
        $mesa_id = intval($_POST['mesa_id'] ?? 0);
        $preferencias = $_POST['preferencias'] ?? '';
        
        if (!$mesa_id) {
            throw new Exception("Nenhuma mesa foi selecionada.");
        }
        
        if (strpos($horario_input, ':') !== false) {
            $stmtHorario = $conn->prepare("SELECT id_horario FROM horario_fixo WHERE hora = ?");
            $hora_formatada = (strlen($horario_input) == 5) ? $horario_input . ":00" : $horario_input;
            $stmtHorario->bind_param("s", $hora_formatada);
            $stmtHorario->execute();
            $resultHorario = $stmtHorario->get_result();
            
            if ($rowH = $resultHorario->fetch_assoc()) {
                $id_horario = $rowH['id_horario'];
            } else {
                throw new Exception("Horário inválido ou indisponível na grade.");
            }
        } else {
            $id_horario = (int)$horario_input;
        }

        $valor_total = (float)$qtd_pessoas * 100.00;
        
        $stmt = $conn->prepare("INSERT INTO reserva (id_usuario, data_reserva, id_horario, qtd_pessoas, tipo_reserva, statusReserva, valor_reserva, data_criacao) VALUES (?, ?, ?, ?, ?, 'Pendente', ?, NOW())");
        $stmt->bind_param("isiisd", $id_usuario, $data_reserva, $id_horario, $qtd_pessoas, $tipo_reserva, $valor_total);
        
        if (!$stmt->execute()) {
            throw new Exception("Erro ao criar reserva: " . $conn->error);
        }
        $id_reserva = $conn->insert_id;

        $stmtMesa = $conn->prepare("INSERT INTO reserva_mesa (id_reserva, id_mesa) VALUES (?, ?)");
        $stmtMesa->bind_param("ii", $id_reserva, $mesa_id);
        $stmtMesa->execute();

        if (!empty($preferencias)) {
            $stmtPref = $conn->prepare("INSERT INTO preferencia (id_reserva, tipo_preferencia, descricao) VALUES (?, 'Observação', ?)");
            $stmtPref->bind_param("is", $id_reserva, $preferencias);
            $stmtPref->execute();
        }

        if ($tipo_reserva === 'Personalizada' && isset($_POST['items']) && is_array($_POST['items'])) {
            foreach ($_POST['items'] as $id_item => $qtd) {
                $qtd = (int)$qtd;
                if ($qtd > 0) {
                    $stmtItem = $conn->prepare("INSERT INTO reserva_itemcardapio (id_reserva, id_item, quantidade) VALUES (?, ?, ?)");
                    $stmtItem->bind_param("iii", $id_reserva, $id_item, $qtd);
                    $stmtItem->execute();

                    $stmtPreco = $conn->prepare("SELECT preco FROM cardapio WHERE id_item = ?");
                    $stmtPreco->bind_param("i", $id_item);
                    $stmtPreco->execute();
                    $resPreco = $stmtPreco->get_result();
                    if ($rowP = $resPreco->fetch_assoc()) {
                        $valor_total += ($rowP['preco'] * $qtd);
                    }
                }
            }
            
            if ($valor_total > 0) {
                $stmtUpdate = $conn->prepare("UPDATE reserva SET valor_reserva = ? WHERE id_reserva = ?");
                $stmtUpdate->bind_param("di", $valor_total, $id_reserva);
                $stmtUpdate->execute();
            }
        }

        $stmtHist = $conn->prepare("INSERT INTO reserva_status_historico (id_reserva, statusReservaHist, observacao) VALUES (?, 'Pendente', 'Reserva criada pelo cliente')");
        $stmtHist->bind_param("i", $id_reserva);
        $stmtHist->execute();

        $conn->commit();

        $destino = 'usuario/painel_cliente.php';
        if (isset($_SESSION['nivelAcesso'])) {
            if ((int)$_SESSION['nivelAcesso'] === 1) {
                $destino = '../administrador/painel_admin.php?ok=1';
            } elseif ((int)$_SESSION['nivelAcesso'] === 2) {
                $destino = '../administrador/painel_admin.php?ok=1';
            } else {
                $destino = '../usuario/painel_cliente.php?ok=1';
            }
        } else {
            $destino = '../usuario/painel_cliente.php?ok=1';
        }
        header("Location: {$destino}");
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Erro ao criar reserva: " . $e->getMessage());
        $erro = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        echo "<script>alert('Erro: {$erro}'); window.history.back();</script>";
    }
}
?>