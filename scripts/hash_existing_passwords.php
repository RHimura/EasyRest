<?php


require_once __DIR__ . '/../conexao.php';

$conn->set_charset('utf8mb4');

$res = $conn->query("SELECT id_usuario, email, senha FROM usuario");
if (!$res) {
    echo "Erro ao buscar usuários: " . $conn->error . PHP_EOL;
    exit(1);
}

$updated = 0;
$skipped = 0;
$md5_count = 0;
$md5_users = [];

while ($row = $res->fetch_assoc()) {
    $id = (int)$row['id_usuario'];
    $email = $row['email'];
    $senha = $row['senha'];

    $info = password_get_info($senha);
    if ($info['algo'] !== 0) {
        $skipped++;
        continue;
    }

    if (preg_match('/^[a-f0-9]{32}$/i', $senha)) {
        $md5_count++;
        $md5_users[] = [$id, $email];
        continue;
    }

    $newHash = password_hash($senha, PASSWORD_DEFAULT);
    $upd = $conn->prepare("UPDATE usuario SET senha = ? WHERE id_usuario = ?");
    $upd->bind_param('si', $newHash, $id);
    if ($upd->execute()) {
        $updated++;
    } else {
        echo "Falha ao atualizar id={$id}: " . $conn->error . PHP_EOL;
    }
}

echo "Resumo:\n";
echo "- Total de usuários verificados: " . ($updated + $skipped + $md5_count) . "\n";
echo "- Senhas já hash: {$skipped}\n";
echo "- Senhas convertidas para hash (plaintext->hash): {$updated}\n";
echo "- Entradas MD5 detectadas (precisam de reset ou migração on-login): {$md5_count}\n";

if ($md5_count > 0) {
    $csv = __DIR__ . '/md5_users.csv';
    $f = fopen($csv, 'w');
    fputcsv($f, ['id_usuario','email']);
    foreach ($md5_users as $u) fputcsv($f, $u);
    fclose($f);
    echo "Arquivo com usuários MD5 gerado: {$csv}\n";
    echo "Recomendação: usar migração on-login ou forçar reset de senha para esses IDs." . PHP_EOL;
}

echo "Pronto. Faça logout dos usuários e teste o login com um usuário convertido." . PHP_EOL;

$conn->close();

?>
