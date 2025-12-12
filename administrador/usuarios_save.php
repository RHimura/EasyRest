<?php
session_start();
$nivelSessao = isset($_SESSION['nivel']) ? intval($_SESSION['nivel']) : (isset($_SESSION['nivelAcesso']) ? intval($_SESSION['nivelAcesso']) : 0);
if (!in_array($nivelSessao, [1, 2])) {
    header('Location: ../login/login.php');
    exit;
}
include_once '../conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: usuarios.php');
    exit;
}

$action = $_POST['action'] ?? '';

function formatCPF($cpf)
{
    $cpf = preg_replace('/\D/', '', $cpf);
    if (strlen($cpf) != 11) return $cpf;
    return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
}

function formatTelefone($telefone)
{
    $tel = preg_replace('/\D/', '', $telefone);
    if (strlen($tel) == 11) {
        return '(' . substr($tel, 0, 2) . ') ' . substr($tel, 2, 5) . '-' . substr($tel, 7, 4);
    } elseif (strlen($tel) == 10) {
        return '(' . substr($tel, 0, 2) . ') ' . substr($tel, 2, 4) . '-' . substr($tel, 6, 4);
    }
    return $telefone;
}
if ($action === 'create') {
    $nome = trim($_POST['nome']);
    $cpf = formatCPF($_POST['cpf']);
    $telefone = formatTelefone($_POST['telefone']);
    $email = strtolower(trim($_POST['email']));
    $senha = trim($_POST['senha']);
    if ($cpf === '' || $telefone === '') {
        header('Location: usuarios_create.php?erro=campos_obrigatorios');
        exit;
    }
    $nivel = intval($_POST['nivelAcesso']);
    if ($nivelSessao == 2 && $nivel === 1) {
        header('Location: usuarios_create.php?erro=gerente_nao_cria_admin');
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: usuarios_create.php?erro=email_invalido');
        exit;
    }

    $chk = $conn->prepare('SELECT id_usuario FROM usuario WHERE email = ?');
    $chk->bind_param('s', $email);
    $chk->execute();
    $rchk = $chk->get_result();
    if ($rchk->num_rows > 0) {
        header('Location: usuarios_create.php?erro=email_duplicado');
        exit;
    }
    $chk2 = $conn->prepare('SELECT id_usuario FROM usuario WHERE cpf = ?');
    $chk2->bind_param('s', $cpf);
    $chk2->execute();
    $rchk2 = $chk2->get_result();
    if ($rchk2->num_rows > 0) {
        header('Location: usuarios_create.php?erro=cpf_duplicado');
        exit;
    }

    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO usuario (nome, cpf, telefone, email, senha, nivelAcesso) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('sssssi', $nome, $cpf, $telefone, $email, $senha_hash, $nivel);
    if ($stmt->execute()) {
        header('Location: usuarios.php?msg=criado');
        exit;
    } else {
        header('Location: usuarios_create.php?erro=cadastro_falhou');
        exit;
    }
} elseif ($action === 'update') {
    $id = intval($_POST['id_usuario']);
    $nome = trim($_POST['nome']);
    $cpf = formatCPF($_POST['cpf']);
    $telefone = formatTelefone($_POST['telefone']);
    $email = strtolower(trim($_POST['email']));
    $nivel = intval($_POST['nivelAcesso']);
    $senha = trim($_POST['senha']);
    if ($cpf === '' || $telefone === '') {
        header('Location: usuarios_edit.php?id=' . $id . '&erro=campos_obrigatorios');
        exit;
    }
    if ($nivelSessao == 2 && $nivel === 1) {
        header('Location: usuarios_edit.php?id=' . $id . '&erro=gerente_nao_promove_admin');
        exit;
    }
    $chkAdmin = $conn->prepare('SELECT nivelAcesso FROM usuario WHERE id_usuario = ?');
    $chkAdmin->bind_param('i', $id);
    $chkAdmin->execute();
    $ra = $chkAdmin->get_result();
    if ($ra && $ra->num_rows > 0) {
        $cur = $ra->fetch_assoc();
        if ($nivelSessao == 2 && intval($cur['nivelAcesso']) === 1) {
            header('Location: usuarios.php?erro=gerente_nao_edita_admin');
            exit;
        }
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: usuarios_edit.php?id=' . $id . '&erro=email_invalido');
        exit;
    }
    $chk = $conn->prepare('SELECT id_usuario FROM usuario WHERE email = ? AND id_usuario != ?');
    $chk->bind_param('si', $email, $id);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        header('Location: usuarios_edit.php?id=' . $id . '&erro=email_duplicado');
        exit;
    }
    $chkCpf = $conn->prepare('SELECT id_usuario FROM usuario WHERE cpf = ? AND id_usuario != ?');
    $chkCpf->bind_param('si', $cpf, $id);
    $chkCpf->execute();
    if ($chkCpf->get_result()->num_rows > 0) {
        header('Location: usuarios_edit.php?id=' . $id . '&erro=cpf_duplicado');
        exit;
    }

    if ($senha !== '') {
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE usuario SET nome=?, cpf=?, telefone=?, email=?, senha=?, nivelAcesso=? WHERE id_usuario=?");
        $stmt->bind_param('sssssii', $nome, $cpf, $telefone, $email, $senha_hash, $nivel, $id);
    } else {
        $stmt = $conn->prepare("UPDATE usuario SET nome=?, cpf=?, telefone=?, email=?, nivelAcesso=? WHERE id_usuario=?");
        $stmt->bind_param('ssssii', $nome, $cpf, $telefone, $email, $nivel, $id);
    }
    if ($stmt->execute()) {
        if (isset($_SESSION['id_usuario']) && intval($_SESSION['id_usuario']) === $id) {
            $_SESSION['nome'] = $nome;
        }
        header('Location: usuarios.php?msg=atualizado');
        exit;
    } else {
        header('Location: usuarios_edit.php?id=' . $id . '&erro=atualizacao_falhou');
        exit;
    }
} else {
    header('Location: usuarios.php');
    exit;
}
