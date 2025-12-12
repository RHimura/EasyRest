<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || $_SESSION['nivelAcesso'] != 1) {
  header('Location: ../login/login.php');
  exit;
}
include_once '../conexao.php';

$dia = isset($_GET['dia']) ? trim($_GET['dia']) : '';
$usuario = isset($_GET['usuario']) ? intval($_GET['usuario']) : 0;

$gers = $conn->query("SELECT id_usuario, nome FROM usuario WHERE nivelAcesso = 2 ORDER BY nome");

$sqlHist = "SELECT rsh.id_status_hist, rsh.id_reserva, rsh.statusReservaHist, rsh.acao, rsh.data_hora, rsh.observacao,
                   ug.nome AS gerente_nome,
                   (
                     SELECT rsh2.statusReservaHist
                     FROM reserva_status_historico rsh2
                     WHERE rsh2.id_reserva = rsh.id_reserva
                       AND rsh2.data_hora < rsh.data_hora
                     ORDER BY rsh2.data_hora DESC
                     LIMIT 1
                   ) AS status_anterior
            FROM reserva_status_historico rsh
            JOIN usuario ug ON rsh.alterado_por = ug.id_usuario
            WHERE ug.nivelAcesso = 2";
$params = [];
$types = '';
if (!empty($dia)) {
  $sqlHist .= " AND DATE(rsh.data_hora) = ?";
  $params[] = $dia;
  $types .= 's';
}
if ($usuario > 0) {
  $sqlHist .= " AND ug.id_usuario = ?";
  $params[] = $usuario;
  $types .= 'i';
}
$sqlHist .= " ORDER BY rsh.data_hora DESC LIMIT 300";
if (!empty($params)) {
  $stmt = $conn->prepare($sqlHist);
  $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $hist = $stmt->get_result();
} else {
  $hist = $conn->query($sqlHist);
}

$sqlMesa = "SELECT am.id_auditoria, am.id_mesa, am.acao, am.antes, am.depois, am.datahora,
                   u.nome AS gerente_nome, m.numero AS mesa_numero
            FROM auditoria_mesa am
            JOIN usuario u ON am.alterado_por = u.id_usuario
            JOIN mesa m ON am.id_mesa = m.id_mesa
            WHERE u.nivelAcesso = 2";
$params2 = [];
$types2 = '';
if (!empty($dia)) {
  $sqlMesa .= " AND DATE(am.datahora) = ?";
  $params2[] = $dia;
  $types2 .= 's';
}
if ($usuario > 0) {
  $sqlMesa .= " AND u.id_usuario = ?";
  $params2[] = $usuario;
  $types2 .= 'i';
}
$sqlMesa .= " ORDER BY am.datahora DESC LIMIT 300";
if (!empty($params2)) {
  $stmt2 = $conn->prepare($sqlMesa);
  $stmt2->bind_param($types2, ...$params2);
  $stmt2->execute();
  $audMesas = $stmt2->get_result();
} else {
  $audMesas = $conn->query($sqlMesa);
}

$sqlCard = "SELECT ac.id_aud_card, ac.id_item, ac.acao, ac.antes, ac.depois, ac.datahora,
                   u.nome AS gerente_nome, c.nome_item AS item_nome
            FROM auditoria_cardapio ac
            JOIN usuario u ON ac.alterado_por = u.id_usuario
            JOIN cardapio c ON ac.id_item = c.id_item
            WHERE u.nivelAcesso = 2";
$p3 = [];
$t3 = '';
if (!empty($dia)) {
  $sqlCard .= " AND DATE(ac.datahora) = ?";
  $p3[] = $dia;
  $t3 .= 's';
}
if ($usuario > 0) {
  $sqlCard .= " AND u.id_usuario = ?";
  $p3[] = $usuario;
  $t3 .= 'i';
}
$sqlCard .= " ORDER BY ac.datahora DESC LIMIT 300";
if (!empty($p3)) {
  $st3 = $conn->prepare($sqlCard);
  $st3->bind_param($t3, ...$p3);
  $st3->execute();
  $audCard = $st3->get_result();
} else {
  $audCard = $conn->query($sqlCard);
}


function chip($text, $bg, $fg)
{
  return '<span style="background:' . $bg . ';color:' . $fg . ';padding:4px 8px;border-radius:999px;font-size:12px">' . htmlspecialchars($text) . '</span>';
}
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Logs da Gerência</title>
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
    <header class="main-header">
      <h1>Logs da Gerência</h1>
      <p>Relatório de ações executadas por contas de Gerente em todo o sistema.</p>
    </header>

    <section style="margin-top:18px;background:var(--surface);padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06);margin-bottom:20px">
      <h2 style="margin:0 0 12px;font-size:16px">Filtros</h2>
      <form method="get" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
        <div>
          <label style="display:block;margin-bottom:6px;font-weight:600;font-size:14px">Dia</label>
          <input type="date" name="dia" value="<?php echo htmlspecialchars($dia); ?>" style="padding:10px;border:1px solid #e6e9ee;border-radius:8px">
        </div>
        <div>
          <label style="display:block;margin-bottom:6px;font-weight:600;font-size:14px">Gerente</label>
          <select name="usuario" style="padding:10px;border:1px solid #e6e9ee;border-radius:8px">
            <option value="0">— Todos —</option>
            <?php while ($g = $gers->fetch_assoc()): ?>
              <option value="<?php echo (int)$g['id_usuario']; ?>" <?php echo $usuario === (int)$g['id_usuario'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($g['nome']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div>
          <button class="btn-primary" type="submit">Filtrar</button>
        </div>
        <?php if (!empty($dia) || $usuario > 0): ?>
          <div style="display:flex;gap:8px">
            <a class="btn-secondary" href="logs_gerencia.php">Limpar</a>
          </div>
        <?php endif; ?>
      </form>
    </section>

    <section style="margin-top:18px">
      <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06)">
        <h2 style="margin:0 0 8px;font-size:18px">Auditoria de Reservas</h2>
        <?php if ($hist && $hist->num_rows > 0): ?>
          <table style="width:100%; text-align:center;">
            <thead>
              <tr>
                <th>Data/Hora</th>
                <th>Reserva</th>
                <th>Ação</th>
                <th>Mudança</th>
                <th>Gerente</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($h = $hist->fetch_assoc()): ?>
                <tr>
                  <td><?php echo date('d/m/Y H:i:s', strtotime($h['data_hora'])); ?></td>
                  <td>#<?php echo (int)$h['id_reserva']; ?></td>
                  <td>
                    <?php
                    $acao = !empty($h['acao']) ? $h['acao'] : '';
                    if (empty($acao)) {
                      $map = [
                        'Pendente' => 'Reabrir',
                        'Confirmada' => 'Confirmar',
                        'Em Andamento' => 'Iniciar Atendimento',
                        'Finalizada' => 'Finalizar',
                        'Cancelada' => 'Cancelar'
                      ];
                      $acao = isset($map[$h['statusReservaHist']]) ? $map[$h['statusReservaHist']] : 'Atualizar Status';
                    }
                    echo chip($acao, '#2563eb', '#fff');
                    ?>
                  </td>
                  <td>
                    <?php
                    $prev = $h['status_anterior'] ?: '—';
                    $curr = $h['statusReservaHist'] ?: '—';
                    echo '<strong>Status:</strong> <span style="color:#6b7280">' . htmlspecialchars($prev) . '</span> → <span style="color:#111827">' . htmlspecialchars($curr) . '</span>';
                    if (!empty($h['observacao'])) {
                      echo ' — <span style="color:#6b7280">' . htmlspecialchars($h['observacao']) . '</span>';
                    }
                    ?>
                  </td>
                  <td><?php echo htmlspecialchars($h['gerente_nome']); ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div style="color:var(--muted);padding:12px">Nenhuma alteração registrada para o filtro.</div>
        <?php endif; ?>
      </div>
    </section>

    <section style="margin-top:18px">
      <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06)">
        <h2 style="margin:0 0 8px;font-size:18px">Auditoria de Mesas</h2>
        <?php if ($audMesas && $audMesas->num_rows > 0): ?>
          <table style="width:100%; text-align:center;">
            <thead>
              <tr>
                <th>Data/Hora</th>
                <th>Mesa</th>
                <th>Ação</th>
                <th>Mudanças</th>
                <th>Gerente</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($a = $audMesas->fetch_assoc()): ?>
                <tr>
                  <td><?php echo date('d/m/Y H:i:s', strtotime($a['datahora'])); ?></td>
                  <td>#<?php echo (int)$a['id_mesa']; ?> (Nº <?php echo htmlspecialchars($a['mesa_numero']); ?>)</td>
                  <td>
                    <?php
                    $acaoRaw = $a['acao'];
                    $map = [
                      'create' => 'Criar',
                      'update' => 'Atualizar',
                      'toggle' => 'Mudar',
                      'Criar' => 'Criar',
                      'Atualizar' => 'Atualizar',
                      'Mudar' => 'Mudar',
                    ];
                    $acaoPt = isset($map[$acaoRaw]) ? $map[$acaoRaw] : $acaoRaw;
                    echo chip($acaoPt, '#059669', '#fff');
                    ?>
                  </td>
                  <td>
                    <?php
                    $antes = $a['antes'] ? json_decode($a['antes'], true) : [];
                    $depois = $a['depois'] ? json_decode($a['depois'], true) : [];
                    $labels = [
                      'statusMesa' => 'Status',
                      'numero' => 'Número',
                      'capacidade' => 'Capacidade',
                      'localizacao' => 'Localização'
                    ];
                    $out = [];
                    foreach ($labels as $k => $label) {
                      $v1 = isset($antes[$k]) ? $antes[$k] : null;
                      $v2 = isset($depois[$k]) ? $depois[$k] : null;
                      if (in_array($k, ['numero', 'capacidade']) && $v1 !== null) $v1 = (int)$v1;
                      if (in_array($k, ['numero', 'capacidade']) && $v2 !== null) $v2 = (int)$v2;
                      if ($v1 !== $v2) {
                        $from = ($v1 === null || $v1 === '') ? '—' : htmlspecialchars((string)$v1);
                        $to = ($v2 === null || $v2 === '') ? '—' : htmlspecialchars((string)$v2);
                        $out[] = '<span style="display:inline-block;margin:2px 6px 2px 0">' .
                          '<strong>' . $label . ':</strong> ' .
                          '<span style="color:#6b7280">' . $from . '</span> → ' .
                          '<span style="color:#111827">' . $to . '</span>' .
                          '</span>';
                      }
                    }
                    echo count($out) ? implode('', $out) : '<span style="color:var(--muted)">Sem mudanças</span>';
                    ?>
                  </td>
                  <td><?php echo htmlspecialchars($a['gerente_nome']); ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div style="color:var(--muted);padding:12px">Nenhuma auditoria de mesas para o filtro.</div>
        <?php endif; ?>
      </div>
    </section>

    <section style="margin-top:18px">
      <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06)">
        <h2 style="margin:0 0 8px;font-size:18px">Auditoria de Cardápio</h2>
        <?php if ($audCard && $audCard->num_rows > 0): ?>
          <table style="width:100%; text-align:center;">
            <thead>
              <tr>
                <th>Data/Hora</th>
                <th>Item</th>
                <th>Ação</th>
                <th>Mudanças</th>
                <th>Gerente</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($a = $audCard->fetch_assoc()): ?>
                <tr>
                  <td><?php echo date('d/m/Y H:i:s', strtotime($a['datahora'])); ?></td>
                  <td>#<?php echo (int)$a['id_item']; ?> (<?php echo htmlspecialchars($a['item_nome']); ?>)</td>
                  <td>
                    <?php
                    $acaoRaw = $a['acao'];
                    $map = ['create' => 'Criar', 'update' => 'Atualizar', 'toggle' => 'Mudar', 'Criar' => 'Criar', 'Atualizar' => 'Atualizar', 'Mudar' => 'Mudar'];
                    $acaoPt = isset($map[$acaoRaw]) ? $map[$acaoRaw] : $acaoRaw;
                    echo chip($acaoPt, '#7c3aed', '#fff');
                    ?>
                  </td>
                  <td>
                    <?php
                    $antes = $a['antes'] ? json_decode($a['antes'], true) : [];
                    $depois = $a['depois'] ? json_decode($a['depois'], true) : [];
                    $labels = [
                      'nome_item' => 'Nome',
                      'descricao' => 'Descrição',
                      'preco' => 'Preço',
                      'tipo' => 'Tipo',
                      'disponivel' => 'Disponível'
                    ];
                    $out = [];
                    foreach ($labels as $k => $label) {
                      $v1 = isset($antes[$k]) ? $antes[$k] : null;
                      $v2 = isset($depois[$k]) ? $depois[$k] : null;
                      if ($k === 'preco') {
                        if ($v1 !== null) $v1 = number_format((float)$v1, 2, ',', '.');
                        if ($v2 !== null) $v2 = number_format((float)$v2, 2, ',', '.');
                      }
                      if ($k === 'disponivel') {
                        if ($v1 !== null) $v1 = $v1 ? 'Sim' : 'Não';
                        if ($v2 !== null) $v2 = $v2 ? 'Sim' : 'Não';
                      }
                      if ($v1 !== $v2) {
                        $from = ($v1 === null || $v1 === '') ? '—' : htmlspecialchars((string)$v1);
                        $to = ($v2 === null || $v2 === '') ? '—' : htmlspecialchars((string)$v2);
                        $out[] = '<span style="display:inline-block;margin:2px 6px 2px 0">' .
                          '<strong>' . $label . ':</strong> ' .
                          '<span style="color:#6b7280">' . $from . '</span> → ' .
                          '<span style="color:#111827">' . $to . '</span>' .
                          '</span>';
                      }
                    }
                    echo count($out) ? implode('', $out) : '<span style="color:var(--muted)">Sem mudanças</span>';
                    ?>
                  </td>
                  <td><?php echo htmlspecialchars($a['gerente_nome']); ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div style="color:var(--muted);padding:12px">Nenhuma auditoria de cardápio para o filtro.</div>
        <?php endif; ?>
      </div>
    </section>



    <footer class="footer">&copy; 2025 EasyRest</footer>
  </main>
</body>

</html>