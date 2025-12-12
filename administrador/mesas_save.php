<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
    header('Location: ../login/login.php');
    exit;
}
include_once '../conexao.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: mesas.php');
    exit;
}
$action = $_POST['action'] ?? '';
if ($action === 'create') {
    $numero = trim($_POST['numero']);
    $capacidade = intval($_POST['capacidade']);
    $local = trim($_POST['localizacao']);
    $stmt = $conn->prepare('INSERT INTO mesa (numero, capacidade, localizacao) VALUES (?, ?, ?)');
    $stmt->bind_param('sis', $numero, $capacidade, $local);
    if ($stmt->execute()) {
        if (isset($_SESSION['id_usuario'])) {
            $idMesaNew = $conn->insert_id;
            $depois = json_encode(['numero' => $numero, 'capacidade' => $capacidade, 'localizacao' => $local], JSON_UNESCAPED_UNICODE);
            $aud = $conn->prepare('INSERT INTO auditoria_mesa (id_mesa, acao, antes, depois, alterado_por) VALUES (?, "Criar", NULL, ?, ?)');
            if ($aud) {
                $aud->bind_param('isi', $idMesaNew, $depois, $_SESSION['id_usuario']);
                $aud->execute();
            }
        }
        header('Location: mesas.php?ok=1');
        exit;
    } else {
        header('Location: mesas.php?err=save_create');
        exit;
    }
} elseif ($action === 'update') {
    $id = intval($_POST['id_mesa']);
    $numero = trim($_POST['numero']);
    $capacidade = intval($_POST['capacidade']);
    $local = trim($_POST['localizacao']);
    $stmt = $conn->prepare('UPDATE mesa SET numero=?, capacidade=?, localizacao=? WHERE id_mesa=?');
    $stmt->bind_param('sisi', $numero, $capacidade, $local, $id);
    if ($stmt->execute()) {
        if (isset($_SESSION['id_usuario'])) {
            $prevQ = $conn->prepare('SELECT numero, capacidade, localizacao FROM mesa WHERE id_mesa = ?');
            if ($prevQ) {
                $prevQ->bind_param('i', $id);
                $prevQ->execute();
                $prevRes = $prevQ->get_result();
                $prev = $prevRes ? $prevRes->fetch_assoc() : null;
            } else {
                $prev = null;
            }
            $antes = json_encode($prev ?: [], JSON_UNESCAPED_UNICODE);
            $depois = json_encode(['numero' => $numero, 'capacidade' => $capacidade, 'localizacao' => $local], JSON_UNESCAPED_UNICODE);
            $aud = $conn->prepare('INSERT INTO auditoria_mesa (id_mesa, acao, antes, depois, alterado_por) VALUES (?, "Atualizar", ?, ?, ?)');
            if ($aud) {
                $aud->bind_param('issi', $id, $antes, $depois, $_SESSION['id_usuario']);
                $aud->execute();
            }
        }
        header('Location: mesas.php?ok=1');
        exit;
    } else {
        header('Location: mesas.php?err=save_update');
        exit;
    }
} else {
    header('Location: mesas.php');
    exit;
}
