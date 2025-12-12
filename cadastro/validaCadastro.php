<?php
include '../conexao.php';

function formatCPF($cpf)
{
    $cpf = preg_replace("/\D/", '', $cpf);
    if (strlen($cpf) != 11) return $cpf;
    return substr($cpf, 0, 3) . '.' .
        substr($cpf, 3, 3) . '.' .
        substr($cpf, 6, 3) . '-' .
        substr($cpf, 9, 2);
}

function formatTelefone($telefone)
{
    $tel = preg_replace("/\D/", '', $telefone);
    if (strlen($tel) == 11) {
        return '(' . substr($tel, 0, 2) . ') ' .
            substr($tel, 2, 5) . '-' .
            substr($tel, 7, 4);
    } elseif (strlen($tel) == 10) {
        return '(' . substr($tel, 0, 2) . ') ' .
            substr($tel, 2, 4) . '-' .
            substr($tel, 6, 4);
    } else {
        return $telefone;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nome      = trim($_POST['nome']);
    $cpf       = formatCPF($_POST['cpf']);
    $telefone  = formatTelefone($_POST['telefone']);
    $email     = trim($_POST['email']);
    $senha     = trim($_POST['senha']);
    $pergunta  = isset($_POST['pergunta_secreta']) ? trim($_POST['pergunta_secreta']) : '';
    $resposta  = isset($_POST['resposta_secreta']) ? trim($_POST['resposta_secreta']) : '';

    if (empty($nome) || empty($cpf) || empty($email) || empty($senha) || empty($pergunta) || empty($resposta)) {
        header('Location: ../cadastro/cadastro.php?erro=campos_obrigatorios');
        exit;
    }

    $checkEmail = $conn->prepare("SELECT id_usuario FROM usuario WHERE email = ?");
    $checkEmail->bind_param("s", $email);
    $checkEmail->execute();
    $resultEmail = $checkEmail->get_result();

    if ($resultEmail->num_rows > 0) {
        header('Location: ../cadastro/cadastro.php?erro=email_existente');
        exit;
    }

    $checkCPF = $conn->prepare("SELECT id_usuario FROM usuario WHERE cpf = ?");
    $checkCPF->bind_param("s", $cpf);
    $checkCPF->execute();
    $resultCPF = $checkCPF->get_result();

    if ($resultCPF->num_rows > 0) {
        header('Location: ../cadastro/cadastro.php?erro=cpf_existente');
        exit;
    }


    $nivelAcesso = 3;

    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
    $resposta_hash = password_hash($resposta, PASSWORD_DEFAULT);
    $sql = "INSERT INTO usuario (nome, cpf, telefone, email, senha, nivelAcesso, pergunta_secreta, resposta_secreta_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssiss", $nome, $cpf, $telefone, $email, $senha_hash, $nivelAcesso, $pergunta, $resposta_hash);

    if ($stmt->execute()) {
        header('Location: ../login/login.php?msg=cadastro_sucesso');
    } else {
        header('Location: ../cadastro/cadastro.php?erro=cadastro_falhou');
    }

    $stmt->close();
    $conn->close();
}
