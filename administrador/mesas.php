<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
  header('Location: ../login/login.php');
  exit;
}
include_once '../conexao.php';

$res = $conn->query("SELECT id_mesa, numero, capacidade, localizacao, statusMesa FROM mesa ORDER BY numero ASC");
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Mesas</title>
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
          if (strpos($ref, 'mesas_create.php') !== false) {
            $texto = 'Mesa criada com sucesso.';
          } elseif (strpos($ref, 'mesas_edit.php') !== false) {
            $texto = 'Mesa editada com sucesso.';
          } elseif (strpos($ref, 'mesas_toggle.php') !== false) {
            $texto = 'Status da mesa alterado com sucesso.';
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
        if ($err == 'save_create') $texto = 'Erro ao criar mesa.';
        elseif ($err == 'save_update') $texto = 'Erro ao editar mesa.';
        elseif ($err == 'prepare' || $err == 'execute') $texto = 'Erro ao alterar status da mesa.';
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
      <h1>Mesas</h1>
      <p>Gerencie as mesas</p>
    </header>

    <section style="margin-top:18px">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
        <div style="font-weight:600">Mesas</div>
        <div><a class="btn-primary" href="mesas_create.php">+ Nova Mesa</a></div>
      </div>

      <table style="width:100%;border-collapse:collapse;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 6px 18px rgba(0,0,0,0.06)">
        <thead style="background:#f7fafc;color:#334155;text-align:left">
          <tr>
            <th style="padding:10px 14px">ID</th>
            <th>Número</th>
            <th>Capacidade</th>
            <th>Localização</th>
            <th>Status</th>
            <th style="text-align:right;padding-right:12px">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($res && $res->num_rows > 0): ?>
            <?php while ($m = $res->fetch_assoc()): ?>
              <tr style="border-top:1px solid #eef2f7">
                <td style="padding:10px 14px;vertical-align:middle"><?php echo $m['id_mesa']; ?></td>
                <td style="vertical-align:middle"><?php echo htmlspecialchars($m['numero']); ?></td>
                <td style="vertical-align:middle"><?php echo htmlspecialchars($m['capacidade']); ?></td>
                <td style="vertical-align:middle"><?php echo htmlspecialchars($m['localizacao']); ?></td>
                <td style="vertical-align:middle"><?php echo htmlspecialchars($m['statusMesa']); ?></td>
                <td style="text-align:right;padding:10px 14px;vertical-align:middle">
                  <div class="actions">
                    <a class="btn-icon" title="Editar" href="mesas_edit.php?id=<?php echo $m['id_mesa']; ?>"><i class="fa-solid fa-pen-to-square"></i></a>
                    <?php if ($m['statusMesa'] !== 'Inativa'): ?>
                      <a class="btn-icon danger" title="Inativar" href="mesas_toggle.php?id=<?php echo $m['id_mesa']; ?>"><i class="fa-solid fa-ban"></i></a>
                    <?php else: ?>
                      <a class="btn-icon success" title="Ativar" href="mesas_toggle.php?id=<?php echo $m['id_mesa']; ?>"><i class="fa-solid fa-check"></i></a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" style="padding:18px;color:#8892a6">Nenhuma mesa registrada.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>

    <footer class="footer">&copy; 2025 EasyRest</footer>
  </main>
</body>

</html>