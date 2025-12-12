<?php
session_start();
include '../conexao.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $recaptcha_secret = 'SUAKEYCAPTCHA';
    $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';

    if (empty($recaptcha_response)) {
        header("Location: login.php?error=captcha");
        exit;
    }

    $verify_url = 'https://www.google.com/recaptcha/api/siteverify';
    $data = [
        'secret' => $recaptcha_secret,
        'response' => $recaptcha_response,
        'remoteip' => $_SERVER['REMOTE_ADDR']
    ];

    $options = [
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query($data)
        ]
    ];

    $context = stream_context_create($options);
    $verify_response = @file_get_contents($verify_url, false, $context);
    
    if ($verify_response === false) {
        error_log("Erro ao verificar reCAPTCHA");
        header("Location: login.php?error=captcha");
        exit;
    }

    $result = json_decode($verify_response);
    
    if (!$result->success) {
        header("Location: login.php?error=captcha");
        exit;
    }

    $email = trim($_POST['email']);
    $senha = trim($_POST['senha']);

    $sql = "SELECT * FROM usuario WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows == 1) {
        $usuario = $resultado->fetch_assoc();
        $status = isset($usuario['statusUser']) ? strtolower(trim($usuario['statusUser'])) : '';
        if ($status !== 'ativo') {
            header("Location: login.php?inativo=1");
            exit;
        }
        if (password_verify($senha, $usuario['senha'])) {
            $_SESSION['id_usuario'] = $usuario['id_usuario'];
            $_SESSION['nome'] = $usuario['nome'];
            $_SESSION['nivelAcesso'] = $usuario['nivelAcesso'];
        } else {
            $stored = $usuario['senha'];
            $upgraded = false;

            if (preg_match('/^[a-f0-9]{32}$/i', $stored) && md5($senha) === $stored) {
                $newHash = password_hash($senha, PASSWORD_DEFAULT);
                $upd = $conn->prepare("UPDATE usuario SET senha = ? WHERE id_usuario = ?");
                $upd->bind_param('si', $newHash, $usuario['id_usuario']);
                $upd->execute();
                $upgraded = true;
            }

            if (!$upgraded && $stored === $senha) {
                $newHash = password_hash($senha, PASSWORD_DEFAULT);
                $upd = $conn->prepare("UPDATE usuario SET senha = ? WHERE id_usuario = ?");
                $upd->bind_param('si', $newHash, $usuario['id_usuario']);
                $upd->execute();
                $upgraded = true;
            }

            if ($upgraded) {
                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['nome'] = $usuario['nome'];
                $_SESSION['nivelAcesso'] = $usuario['nivelAcesso'];
            } else {
                header('Location: login.php?error=credentials');
                exit;
            }
        }

        $ip = $_SERVER['REMOTE_ADDR'];
        $log_insert = $conn->prepare("INSERT INTO logsistema (id_usuario, log_ip) VALUES (?, ?)");
        $log_insert->bind_param('is', $usuario['id_usuario'], $ip);
        $log_insert->execute();
        $_SESSION['id_log'] = $conn->insert_id;


        if ($usuario['nivelAcesso'] == 1) {
            header("Location: ../administrador/painel_admin.php");
        } elseif ($usuario['nivelAcesso'] == 2) {
            header("Location: ../administrador/painel_admin.php");
        } elseif ($usuario['nivelAcesso'] == 3) {
            header("Location: ../usuario/painel_cliente.php");
        } else {
            header("Location: ../usuario/painel_cliente.php");
        }
        exit;
    } else {
        header('Location: login.php?error=credentials');
        exit;
    }

    $stmt->close();
    $conn->close();
}
