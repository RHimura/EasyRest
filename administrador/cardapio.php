<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
  header('Location: ../login/login.php');
  exit;
}
include_once '../conexao.php';

$q = trim($_GET['q'] ?? '');
$tipo = trim($_GET['tipo'] ?? '');
$disp = trim($_GET['disp'] ?? '');

$where = [];
$params = [];
$types = '';
if ($q !== '') {
  $where[] = '(nome_item LIKE ? OR descricao LIKE ?)';
  $like = '%' . $q . '%';
  $params[] = $like; $types .= 's';
  $params[] = $like; $types .= 's';
}
if ($tipo !== '') {
  $where[] = 'tipo = ?';
  $params[] = $tipo; $types .= 's';
}
if ($disp !== '' && ($disp === '1' || $disp === '0')) {
  $where[] = 'disponivel = ?';
  $params[] = intval($disp); $types .= 'i';
}
$sql = 'SELECT id_item, nome_item, descricao, preco, tipo, disponivel FROM cardapio' . (count($where) ? (' WHERE ' . implode(' AND ', $where)) : '') . ' ORDER BY id_item DESC';
$stmt = $conn->prepare($sql);
if ($types !== '') {
  $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Cardápio</title>
  <link rel="stylesheet" href="style.css">
  <link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
</head>

<body class="admin-dashboard">
    <?php
      $msg = $_GET['ok'] ?? '';
      $err = $_GET['err'] ?? '';
      if ($msg) {
        $texto = '';
        if (isset($_SERVER['HTTP_REFERER'])) {
          $ref = $_SERVER['HTTP_REFERER'];
          if (strpos($ref, 'cardapio_create.php') !== false) {
            $texto = 'Item criado com sucesso.';
          } elseif (strpos($ref, 'cardapio_edit.php') !== false) {
            $texto = 'Item editado com sucesso.';
          } elseif (strpos($ref, 'cardapio_toggle.php') !== false) {
            $texto = 'Status do item alterado com sucesso.';
          } else {
            $texto = 'Operação realizada com sucesso.';
          }
        } else {
          $texto = 'Operação realizada com sucesso.';
        }
        echo '<div id="notice" style="position:fixed;top:20px;right:20px;z-index:9999;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:10px 14px;border-radius:8px;box-shadow:0 8px 24px rgba(2,6,23,0.08)">' . htmlspecialchars($texto) . '</div>';
        echo '<script>setTimeout(function(){var n=document.getElementById("notice");if(n)n.style.display="none";},3000);</script>';
      }
      if ($err) {
        $texto = '';
        if ($err == 'save_create') $texto = 'Erro ao criar item.';
        elseif ($err == 'save_update') $texto = 'Erro ao editar item.';
        elseif ($err == 'prepare' || $err == 'execute') $texto = 'Erro ao alterar status do item.';
        if ($texto) {
          echo '<div id="notice" style="position:fixed;top:20px;right:20px;z-index:9999;background:#fff1f2;border:1px solid #fecaca;color:#991b1b;padding:10px 14px;border-radius:8px;box-shadow:0 8px 24px rgba(2,6,23,0.08)">' . htmlspecialchars($texto) . '</div>';
          echo '<script>setTimeout(function(){var n=document.getElementById("notice");if(n)n.style.display="none";},5000);</script>';
        }
      }
    ?>
  <aside class="sidebar">
    <div class="brand"><a href="../landingpage/index.php">EasyRest</a></div>
    <nav>
      <ul>
        <li><a href="painel_admin.php">Painel</a></li>
        <li><a href="reservas.php">Reservas</a></li>
        <li><a href="pagamentos.php">Pagamentos</a></li>
        <li><a href="historico_reservas.php">Histórico</a></li>
        <li><a href="usuarios.php">Usuários</a></li>
        <li><a href="cardapio.php">Cardápio</a></li>
        <li><a href="mesas.php">Mesas</a></li>
        <li><a href="logs_sistema.php">Logs</a></li>
        <li><a href="avaliacoes.php">Avaliações</a></li>
        <li><a href="cancelamentos.php">Cancelamentos</a></li>
        <?php if (isset($_SESSION['nivelAcesso']) && $_SESSION['nivelAcesso'] == 1): ?>
          <li><a href="logs_gerencia.php">Logs Gerência</a></li>
        <?php endif; ?>
        <li class="danger"><a href="../login/logout.php">Sair</a></li>
      </ul>
    </nav>
  </aside>
  <main class="main">
    <header class="main-header">
      <h1>Cardápio</h1>
      <p>Gerencie os itens do cardápio</p>
    </header>

    <section style="margin-top:18px">
      <form method="get" style="display:flex;gap:10px;align-items:flex-end;margin-bottom:12px;background:#fff;padding:12px;border-radius:8px;box-shadow:0 6px 18px rgba(0,0,0,0.06)">
        <div>
          <label class="label">Busca</label>
          <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Nome ou descrição" class="input" />
        </div>
        <div>
          <label class="label">Tipo</label>
          <select name="tipo" class="input">
            <option value="">Todos</option>
            <?php $rt = $conn->query('SELECT DISTINCT tipo FROM cardapio ORDER BY tipo'); if ($rt) while ($t = $rt->fetch_assoc()): ?>
              <option value="<?php echo htmlspecialchars($t['tipo']); ?>" <?php echo ($tipo === $t['tipo']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['tipo']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div>
          <label class="label">Disponibilidade</label>
          <select name="disp" class="input">
            <option value="">Todas</option>
            <option value="1" <?php echo ($disp === '1') ? 'selected' : ''; ?>>Disponíveis</option>
            <option value="0" <?php echo ($disp === '0') ? 'selected' : ''; ?>>Indisponíveis</option>
          </select>
        </div>
        <div style="display:flex;gap:8px">
          <button class="btn-primary" type="submit">Filtrar</button>
          <a class="btn-primary" href="cardapio.php">Limpar</a>
        </div>
      </form>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
        <div style="font-weight:600">Itens do Cardápio</div>
        <div><a class="btn-primary" href="cardapio_create.php">+ Novo Item</a></div>
      </div>

      <table style="width:100%;border-collapse:collapse;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 6px 18px rgba(0,0,0,0.06)">
        <thead style="background:#f7fafc;color:#334155;text-align:left">
          <tr>
            <th style="padding:10px 14px">ID</th>
            <th>Nome</th>
            <th style="text-align:center">Tipo</th>
            <th style="text-align:center">Preço</th>
            <th style="text-align:center">Disponível</th>
            <th style="text-align:right;padding-right:12px">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($res && $res->num_rows > 0): ?>
            <?php while ($p = $res->fetch_assoc()): ?>
              <tr style="border-top:1px solid #eef2f7">
                <td style="padding:10px 14px;vertical-align:middle"><?php echo $p['id_item']; ?></td>
                <td style="vertical-align:middle"><?php echo htmlspecialchars($p['nome_item']); ?></td>
                <td style="vertical-align:middle;text-align:center"><?php echo htmlspecialchars($p['tipo']); ?></td>
                <td style="vertical-align:middle;text-align:center">R$ <?php echo number_format((float)$p['preco'], 2, ',', '.'); ?></td>
                <td style="vertical-align:middle;text-align:center"><?php echo $p['disponivel'] ? 'Sim' : 'Não'; ?></td>
                <td style="text-align:right;padding:10px 14px;vertical-align:middle">
                  <div class="actions">
                    <a class="btn-icon" title="Editar" href="cardapio_edit.php?id=<?php echo $p['id_item']; ?>"><i class="fa-solid fa-pen-to-square"></i></a>
                    <?php if ($p['disponivel']): ?>
                      <a class="btn-icon danger" title="Tornar indisponível" href="cardapio_toggle.php?id=<?php echo $p['id_item']; ?>"><i class="fa-solid fa-eye-slash"></i></a>
                    <?php else: ?>
                      <a class="btn-icon success" title="Tornar disponível" href="cardapio_toggle.php?id=<?php echo $p['id_item']; ?>"><i class="fa-solid fa-eye"></i></a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" style="padding:18px;color:#8892a6">Nenhum item no cardápio.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>

    <footer class="footer">&copy; 2025 EasyRest</footer>
  </main>
</body>

</html>