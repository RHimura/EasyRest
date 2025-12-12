<?php
header('Content-Type: application/json; charset=utf-8');

include '../conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Método não permitido.']);
    exit;
}

$cpf       = isset($_POST['cpf']) ? trim($_POST['cpf']) : '';
$email     = isset($_POST['email']) ? trim($_POST['email']) : '';
$pergunta  = isset($_POST['pergunta_secreta']) ? trim($_POST['pergunta_secreta']) : '';
$resposta  = isset($_POST['resposta_secreta']) ? trim($_POST['resposta_secreta']) : '';
$novaSenha = isset($_POST['nova_senha']) ? trim($_POST['nova_senha']) : '';

if ($cpf === '' || $email === '' || $pergunta === '' || $resposta === '' || $novaSenha === '') {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Preencha todos os campos para recuperar a senha.']);
    exit;
}

$sql = "SELECT id_usuario, cpf, email, pergunta_secreta, resposta_secreta_hash FROM usuario WHERE cpf = ? AND email = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro interno ao preparar consulta.']);
    exit;
}

$stmt->bind_param('ss', $cpf, $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Dados não conferem. Verifique CPF e e-mail.']);
    exit;
}

$usuario = $result->fetch_assoc();

if (trim((string)$usuario['pergunta_secreta']) !== $pergunta) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Pergunta secreta não confere.']);
    exit;
}

if (empty($usuario['resposta_secreta_hash']) || !password_verify($resposta, $usuario['resposta_secreta_hash'])) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Resposta secreta incorreta.']);
    exit;
}

$novaSenhaHash = password_hash($novaSenha, PASSWORD_DEFAULT);

$upd = $conn->prepare('UPDATE usuario SET senha = ? WHERE id_usuario = ?');
if (!$upd) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro interno ao preparar atualização.']);
    exit;
}

$upd->bind_param('si', $novaSenhaHash, $usuario['id_usuario']);

if ($upd->execute()) {
    echo json_encode(['status' => 'sucesso', 'mensagem' => 'Senha redefinida com sucesso! Agora você já pode fazer login com a nova senha.']);
} else {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Não foi possível atualizar a senha. Tente novamente.']);
}

?>
