<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
  header('Location: ../login/login.php');
  exit;
}
if (!isset($_GET['id'])) {
  header('Location: cardapio.php');
  exit;
}
include_once '../conexao.php';
$id = intval($_GET['id']);
$stmt = $conn->prepare('SELECT id_item, nome_item, descricao, preco, tipo, disponivel FROM cardapio WHERE id_item = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows == 0) {
  header('Location: cardapio.php');
  exit;
}
$p = $res->fetch_assoc();
$currentTipo = strtolower(trim($p['tipo'] ?? ''));
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Editar Item</title>
  <link rel="stylesheet" href="style.css">
</head>

<body class="admin-dashboard">
  <aside class="sidebar">
    <div class="brand"><a href="../landingpage/index.php">EasyRest</a></div>
    <nav>
      <ul>
        <li><a href="cardapio.php">Voltar</a></li>
        <li class="danger"><a href="../login/logout.php">Sair</a></li>
      </ul>
    </nav>
  </aside>
  <main class="main">
    <header class="main-header">
      <h1>Editar Item</h1>
      <p>Atualize os dados do item do cardápio.</p>
    </header>
    <section style="margin-top:18px">
      <form action="cardapio_save.php" method="post" style="max-width:760px;background:#fff;padding:18px;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,0.06)">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id_item" value="<?php echo $p['id_item']; ?>">
        <div style="display:grid;grid-template-columns:2fr 1fr;gap:10px;margin-bottom:10px">
          <input name="nome_item" required value="<?php echo htmlspecialchars($p['nome_item']); ?>" placeholder="Nome do item" />
          <input name="preco" required value="<?php echo htmlspecialchars($p['preco']); ?>" placeholder="Preço (ex: 12.90)" />
        </div>
        <div style="margin-bottom:10px"><textarea name="descricao" rows="3" style="width:100%" placeholder="Descrição"><?php echo htmlspecialchars($p['descricao']); ?></textarea></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
          <select name="tipo">
            <option value="entrada" <?php if ($currentTipo === 'entrada') echo 'selected'; ?>>Entrada</option>
            <option value="prato principal" <?php if ($currentTipo === 'prato principal' || $currentTipo === 'pratoprincipal') echo 'selected'; ?>>Prato Principal</option>
            <option value="bebida" <?php if ($currentTipo === 'bebida') echo 'selected'; ?>>Bebida</option>
            <option value="sobremesa" <?php if ($currentTipo === 'sobremesa') echo 'selected'; ?>>Sobremesa</option>
          </select>
          <label><input type="checkbox" name="disponivel" <?php if ($p['disponivel']) echo 'checked'; ?>> Disponível</label>
        </div>
        <div style="display:flex;gap:10px"><button class="btn-primary" type="submit">Salvar</button><a href="cardapio.php" class="btn-secondary">Cancelar</a></div>
      </form>
    </section>
  </main>
</body>

</html>