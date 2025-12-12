<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
  header('Location: ../login/login.php');
  exit;
}
include_once '../conexao.php';

$sqlTotais = "
  SELECT
    SUM(CASE WHEN r.tipo_reserva = 'Comum' THEN (CASE WHEN r.valor_reserva IS NULL OR r.valor_reserva = 0 THEN r.qtd_pessoas * 100 ELSE r.valor_reserva END) ELSE 0 END) AS total_comum,
    SUM(CASE WHEN r.tipo_reserva = 'Personalizada' THEN IFNULL(r.valor_reserva,0) ELSE 0 END) AS total_personalizada,
    COUNT(*) AS total_finalizadas
  FROM reserva r
  WHERE r.statusReserva = 'Finalizada'
";
$totais = $conn->query($sqlTotais)->fetch_assoc();

$sqlLista = "
  SELECT r.id_reserva, u.nome, r.data_reserva, r.qtd_pessoas, r.tipo_reserva,
         (CASE WHEN r.tipo_reserva = 'Comum' THEN (CASE WHEN r.valor_reserva IS NULL OR r.valor_reserva = 0 THEN r.qtd_pessoas * 100 ELSE r.valor_reserva END)
               ELSE IFNULL(r.valor_reserva,0) END) AS valor_total
  FROM reserva r
  JOIN usuario u ON u.id_usuario = r.id_usuario
  WHERE r.statusReserva = 'Finalizada'
  ORDER BY r.data_reserva DESC, r.id_reserva DESC
  LIMIT 200
";
$lista = $conn->query($sqlLista);

function brl($v)
{
  return 'R$ ' . number_format((float)$v, 2, ',', '.');
}
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Pagamentos</title>
  <link rel="stylesheet" href="style.css">
  <link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
</head>

<body class="admin-dashboard">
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
    <header class="main-header" style="display:flex;justify-content:space-between;align-items:flex-end;gap:10px;flex-wrap:wrap">
      <div>
        <h1>Pagamentos</h1>
        <p>Totais baseados em reservas Finalizadas.</p>
      </div>
      <div>
        <a href="recalcular_valores.php" class="btn-secondary" style="padding:10px 14px">Recalcular valores</a>
      </div>
    </header>

    <section style="margin-top:18px">
      <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06)">
        <?php if (!empty($_GET['recalc'])): ?>
          <div style="background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:10px 12px;border-radius:8px;margin-bottom:10px">Valores recalculados com sucesso.</div>
        <?php endif; ?>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:12px">
          <h2 style="margin:0">Reservas Finalizadas</h2>
          <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center">
            <div style="background:#f8fafc;border:1px solid #e6edf5;border-radius:999px;padding:8px 12px;font-size:13px;color:#475569">Total Comum: <strong style="margin-left:6px;color:#0f172a"><?php echo brl($totais['total_comum'] ?? 0); ?></strong></div>
            <div style="background:#f8fafc;border:1px solid #e6edf5;border-radius:999px;padding:8px 12px;font-size:13px;color:#475569">Total Personalizada: <strong style="margin-left:6px;color:#0f172a"><?php echo brl($totais['total_personalizada'] ?? 0); ?></strong></div>
            <div style="background:#f8fafc;border:1px solid #e6edf5;border-radius:999px;padding:8px 12px;font-size:13px;color:#475569">Total Geral: <strong style="margin-left:6px;color:#0f172a"><?php echo brl(($totais['total_comum'] ?? 0) + ($totais['total_personalizada'] ?? 0)); ?></strong></div>
            <div style="background:#eefcf6;border:1px solid #d8f3e4;border-radius:999px;padding:8px 12px;font-size:13px;color:#166534">Finalizadas: <strong style="margin-left:6px;color:#065f46"><?php echo (int)($totais['total_finalizadas'] ?? 0); ?></strong></div>
          </div>
        </div>
        <?php if ($lista && $lista->num_rows > 0): ?>
          <table style="width:100%; text-align:center;">
            <thead>
              <tr>
                <th>ID</th>
                <th>Cliente</th>
                <th>Data</th>
                <th>Pessoas</th>
                <th>Tipo</th>
                <th style="text-align:center">Valor</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($r = $lista->fetch_assoc()): ?>
                <tr>
                  <td>#<?php echo (int)$r['id_reserva']; ?></td>
                  <td><?php echo htmlspecialchars($r['nome']); ?></td>
                  <td><?php echo date('d/m/Y', strtotime($r['data_reserva'])); ?></td>
                  <td><?php echo (int)$r['qtd_pessoas']; ?></td>
                  <td><?php echo htmlspecialchars($r['tipo_reserva']); ?></td>
                  <td style="text-align:right"><?php echo brl($r['valor_total']); ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div style="color:var(--muted);padding:12px">Nenhuma reserva finalizada até o momento.</div>
        <?php endif; ?>
      </div>
    </section>

    <footer class="footer">&copy; 2025 EasyRest</footer>
  </main>
</body>

</html>