<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
  header('Location: ../login/login.php');
  exit;
}
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Novo Item</title>
  <link rel="stylesheet" href="style.css">
  <link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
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
      <h1>Novo Item - Cardápio</h1>
      <p>Adicione um novo prato ou bebida.</p>
    </header>
    <section style="margin-top:18px">
      <form action="cardapio_save.php" method="post" style="max-width:760px;background:#fff;padding:18px;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,0.06)">
        <input type="hidden" name="action" value="create">
        <div style="display:grid;grid-template-columns:2fr 1fr;gap:10px;margin-bottom:10px">
          <input name="nome_item" required placeholder="Nome do item" />
          <input name="preco" required placeholder="Preço (ex: 12.90)" />
        </div>
        <div style="margin-bottom:10px"><textarea name="descricao" placeholder="Descrição (opcional)" rows="3" style="width:100%"></textarea></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
          <select name="tipo">
            <option value="entrada">Entrada</option>
            <option value="prato principal">Prato Principal</option>
            <option value="bebida">Bebida</option>
            <option value="sobremesa">Sobremesa</option>
          </select>
          <label><input type="checkbox" name="disponivel" checked> Disponível</label>
        </div>
        <div style="display:flex;gap:10px"><button class="btn-primary" type="submit">Criar</button><a href="cardapio.php" class="btn-secondary">Cancelar</a></div>
      </form>
    </section>
  </main>
</body>

</html>