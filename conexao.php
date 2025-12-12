<?php
// conexao pela internet
    $servidor = "";
    $usuario = "";
    $senha = "";
    $dbname = "";

// Criar conexão
$conn = new mysqli($servidor, $usuario, $senha, $dbname);

// Verificar conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['id_usuario'])) {
    $uid = intval($_SESSION['id_usuario']);

    if (!isset($_SESSION['id_log'])) {
        if ($stmt = $conn->prepare('SELECT id_log FROM logsistema WHERE id_usuario = ? AND log_datafinal IS NULL ORDER BY id_log DESC LIMIT 1')) {
            $stmt->bind_param('i', $uid);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $row = $res->fetch_assoc()) {
                $_SESSION['id_log'] = intval($row['id_log']);
            } else {
                session_unset();
                session_destroy();
                header('Location: ../login/login.php');
                exit;
            }
        }
    }

    if (isset($_SESSION['id_log'])) {
        $idLog = intval($_SESSION['id_log']);
        if ($st = $conn->prepare('SELECT log_datafinal FROM logsistema WHERE id_log = ? LIMIT 1')) {
            $st->bind_param('i', $idLog);
            $st->execute();
            $rs = $st->get_result();
            $forceLogout = true;
            if ($rs && $row = $rs->fetch_assoc()) {
                $forceLogout = !is_null($row['log_datafinal']);
            }
            if ($forceLogout) {
                session_unset();
                session_destroy();
                header('Location: ../login/login.php');
                exit;
            }
        }
    }
}
?>
