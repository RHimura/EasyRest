<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
  header('Location: ../login/login.php');
  exit;
}
if (!isset($_GET['id'])) {
  header('Location: mesas.php');
  exit;
}
include_once '../conexao.php';
$id = intval($_GET['id']);
$stmt = $conn->prepare('SELECT id_mesa, numero, capacidade, localizacao, statusMesa FROM mesa WHERE id_mesa = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows == 0) {
  header('Location: mesas.php');
  exit;
}
$m = $res->fetch_assoc();
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Editar Mesa</title>
  <link rel="stylesheet" href="style.css">
  <link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
</head>

<body class="admin-dashboard">
  <aside class="sidebar">
    <div class="brand"><a href="../landingpage/index.php">EasyRest</a></div>
    <nav>
      <ul>
        <li><a href="mesas.php">Voltar</a></li>
        <li class="danger"><a href="../login/logout.php">Sair</a></li>
      </ul>
    </nav>
  </aside>
  <main class="main">
    <header class="main-header">
      <h1>Editar Mesa</h1>
      <p>Atualize as informações da mesa.</p>
    </header>
    <section style="margin-top:18px">
      <form action="mesas_save.php" method="post" style="max-width:720px;background:#fff;padding:18px;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,0.06)">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id_mesa" value="<?php echo $m['id_mesa']; ?>">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
          <input name="numero" required value="<?php echo htmlspecialchars($m['numero']); ?>" placeholder="Número da mesa" />
          <input name="capacidade" required type="number" min="1" value="<?php echo htmlspecialchars($m['capacidade']); ?>" placeholder="Capacidade" />
        </div>
        <div style="margin-bottom:10px"><input name="localizacao" value="<?php echo htmlspecialchars($m['localizacao']); ?>" placeholder="Localização" /></div>
        <div style="display:flex;gap:10px"><button class="btn-primary" type="submit">Salvar</button><a href="mesas.php" class="btn-secondary">Cancelar</a></div>
      </form>
    </section>
  </main>
</body>

</html>