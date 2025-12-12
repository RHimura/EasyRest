<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
    header('Location: ../login/login.php');
    exit;
}
include_once '../conexao.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cardapio.php');
    exit;
}
$action = $_POST['action'] ?? '';
if ($action === 'create') {
    $nome = trim($_POST['nome_item']);
    $desc = trim($_POST['descricao']);
    $preco = floatval(str_replace(',', '.', $_POST['preco']));
    $tipo = trim($_POST['tipo']);
    $disponivel = isset($_POST['disponivel']) ? 1 : 0;
    $stmt = $conn->prepare('INSERT INTO cardapio (nome_item, descricao, preco, tipo, disponivel) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('ssdsi', $nome, $desc, $preco, $tipo, $disponivel);
    if ($stmt->execute()) {
        if (isset($_SESSION['id_usuario'])) {
            $idItemNew = $conn->insert_id;
            $depois = json_encode(['nome_item' => $nome, 'descricao' => $desc, 'preco' => $preco, 'tipo' => $tipo, 'disponivel' => $disponivel], JSON_UNESCAPED_UNICODE);
            $aud = $conn->prepare('INSERT INTO auditoria_cardapio (id_item, acao, antes, depois, alterado_por) VALUES (?, "Criar", NULL, ?, ?)');
            if ($aud) {
                $aud->bind_param('isi', $idItemNew, $depois, $_SESSION['id_usuario']);
                $aud->execute();
            }
        }
        header('Location: cardapio.php?ok=1');
        exit;
    } else {
        header('Location: cardapio.php?err=save_create');
        exit;
    }
} elseif ($action === 'update') {
    $id = intval($_POST['id_item']);
    $nome = trim($_POST['nome_item']);
    $desc = trim($_POST['descricao']);
    $preco = floatval(str_replace(',', '.', $_POST['preco']));
    $tipo = trim($_POST['tipo']);
    $disponivel = isset($_POST['disponivel']) ? 1 : 0;
    $prev = null;
    if (isset($_SESSION['id_usuario'])) {
        $p = $conn->prepare('SELECT nome_item, descricao, preco, tipo, disponivel FROM cardapio WHERE id_item = ?');
        if ($p) {
            $p->bind_param('i', $id);
            $p->execute();
            $r = $p->get_result();
            $prev = $r ? $r->fetch_assoc() : null;
        }
    }
    $stmt = $conn->prepare('UPDATE cardapio SET nome_item=?, descricao=?, preco=?, tipo=?, disponivel=? WHERE id_item=?');
    $stmt->bind_param('ssdsii', $nome, $desc, $preco, $tipo, $disponivel, $id);
    if ($stmt->execute()) {
        if (isset($_SESSION['id_usuario'])) {
            $antes = json_encode($prev ?: [], JSON_UNESCAPED_UNICODE);
            $depois = json_encode(['nome_item' => $nome, 'descricao' => $desc, 'preco' => $preco, 'tipo' => $tipo, 'disponivel' => $disponivel], JSON_UNESCAPED_UNICODE);
            $aud = $conn->prepare('INSERT INTO auditoria_cardapio (id_item, acao, antes, depois, alterado_por) VALUES (?, "Atualizar", ?, ?, ?)');
            if ($aud) {
                $aud->bind_param('issi', $id, $antes, $depois, $_SESSION['id_usuario']);
                $aud->execute();
            }
        }
        header('Location: cardapio.php?ok=1');
        exit;
    } else {
        header('Location: cardapio.php?err=save_update');
        exit;
    }
} else {
    header('Location: cardapio.php');
    exit;
}
