<?php
session_start();
$nivelSessao = isset($_SESSION['nivel']) ? intval($_SESSION['nivel']) : (isset($_SESSION['nivelAcesso']) ? intval($_SESSION['nivelAcesso']) : 0);
if (!in_array($nivelSessao, [1, 2])) {
  header('Location: ../login/login.php');
  exit;
}
if (!isset($_SESSION['nome'])) {
  header('Location: ../login/login.php');
  exit;
}
include_once '../conexao.php';

$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$allowed = ['Confirmada', 'Em Andamento', 'Finalizada', 'Cancelada', 'Pendente'];
$where = '';
$params = [];
$types = '';
if ($status !== '' && in_array($status, $allowed)) {
  $where = 'WHERE r.statusReserva = ?';
  $params[] = $status;
  $types .= 's';
}

$sql = "SELECT r.id_reserva, r.id_usuario, u.nome, r.data_reserva, h.hora AS horario, r.qtd_pessoas, r.tipo_reserva, r.statusReserva, r.valor_reserva, r.data_criacao, GROUP_CONCAT(m.numero) AS mesas, GROUP_CONCAT(DISTINCT p.descricao SEPARATOR ' | ') AS observacao, (SELECT COUNT(*) FROM avaliacao av WHERE av.id_reserva = r.id_reserva) AS aval_count FROM reserva r JOIN usuario u ON r.id_usuario = u.id_usuario JOIN horario_fixo h ON r.id_horario = h.id_horario LEFT JOIN reserva_mesa rm ON r.id_reserva = rm.id_reserva LEFT JOIN mesa m ON rm.id_mesa = m.id_mesa LEFT JOIN preferencia p ON r.id_reserva = p.id_reserva AND p.tipo_preferencia = 'Observação' " . ($where ? $where . ' ' : '') . "GROUP BY r.id_reserva ORDER BY r.data_criacao DESC";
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
  <title>Reservas</title>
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
      <h1>Reservas</h1>
      <p>Lista de reservas recentes</p>
    </header>
    <?php
    $erro = $_GET['erro'] ?? '';
    $msg = $_GET['msg'] ?? '';
    if ($erro || $msg) {
      $texto = '';
      if ($msg === 'status_atualizado') $texto = 'Status atualizado com sucesso!';
      elseif ($msg === 'reserva_cancelada') $texto = 'Reserva cancelada com sucesso!';
      elseif ($erro === 'erro_status') $texto = 'Erro ao atualizar status.';
      elseif ($erro === 'erro_cancelar') $texto = 'Erro ao cancelar reserva.';
      if ($texto) echo '<div style="background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:10px 14px;border-radius:8px;box-shadow:0 8px 24px rgba(2,6,23,0.08);margin:10px 0">' . htmlspecialchars($texto) . '</div>';
    }
    ?>
    <section style="margin-top:18px">
      <form method="get" style="display:flex;gap:10px;align-items:center;margin-bottom:12px">
        <div>
          <label class="label">Status</label>
          <select name="status" class="input">
            <option value="">Todos</option>
            <?php foreach ($allowed as $st): ?>
              <option value="<?= htmlspecialchars($st) ?>" <?= ($status === $st) ? 'selected' : '' ?>><?= htmlspecialchars($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="display:flex;gap:8px;align-items:flex-end">
          <button class="btn-primary" type="submit">Filtrar</button>
          <a class="btn-primary" href="reservas.php">Limpar</a>
        </div>
      </form>
      <table class="table-sm" style="background:#fff;padding:12px;border-radius:10px;box-shadow:0 8px 30px rgba(10,20,40,0.06);width:100%;text-align:center">
        <thead>
          <tr>
            <th>ID</th>
            <th>Cliente</th>
            <th>Data</th>
            <th>Horário</th>
            <th>Mesa(s)</th>
            <th>Pessoas</th>
            <th>Tipo</th>
            <th>Valor</th>
            <th>Status</th>
            <th>Observação</th>
            <th>Aval</th>
            <th style="text-align:center">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($res && $res->num_rows > 0): ?>
            <?php while ($r = $res->fetch_assoc()): ?>
              <tr>
                <td><?php echo $r['id_reserva']; ?></td>
                <td><?php echo htmlspecialchars($r['nome']); ?></td>
                <td><?php echo date('d/m/Y', strtotime($r['data_reserva'])); ?></td>
                <td><?php echo htmlspecialchars($r['horario']); ?></td>
                <td><?php echo $r['mesas'] ? htmlspecialchars($r['mesas']) : '<span style="color:#ccc">-</span>'; ?></td>
                <td><?php echo intval($r['qtd_pessoas']); ?></td>
                <td><?php echo htmlspecialchars(ucfirst($r['tipo_reserva'])); ?></td>
                <td><?php echo (float)$r['valor_reserva'] > 0 ? 'R$ ' . number_format((float)$r['valor_reserva'], 2, ',', '.') : '-'; ?></td>
                <td><?php echo htmlspecialchars($r['statusReserva']); ?></td>
                <td><?php echo $r['observacao'] ? htmlspecialchars(mb_strimwidth($r['observacao'], 0, 60, '...')) : '<span style="color:#9ca3af">-</span>'; ?></td>
                <td style="text-align:center">
                  <?php if (isset($r['aval_count']) && intval($r['aval_count']) > 0): ?>
                    <span title="Possui avaliação" style="display:inline-flex;align-items:center;gap:6px">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="#f59e0b" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z" />
                      </svg>
                    </span>
                  <?php else: ?>
                    <span style="color:#9ca3af">—</span>
                  <?php endif; ?>
                </td>
                <td style="text-align:right"><button class="btn-primary" onclick="abrirModal(<?php echo htmlspecialchars(json_encode($r)); ?>)" style="font-size:12px">Detalhes</button></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="12" style="padding:18px;color:var(--muted)">Nenhuma reserva encontrada.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>
    <footer class="footer">&copy; 2025 EasyRest</footer>
  </main>

  <div id="modalReserva" class="modal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center">
    <div class="modal-content" style="background:#fff;padding:24px;border-radius:12px;max-width:600px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,0.15);max-height:90vh;overflow-y:auto">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
        <h2 style="margin:0">Detalhes da Reserva</h2>
        <button onclick="fecharModal()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#666">&times;</button>
      </div>

      <div id="modalBody">
      </div>

      <div style="margin-top:20px;display:flex;gap:10px;justify-content:flex-end">
        <button class="btn-secondary" onclick="fecharModal()">Fechar</button>
      </div>
    </div>
  </div>

  <script>
    function abrirModal(reserva) {
      window.currentReserva = reserva;
      const dataReserva = new Date(reserva.data_reserva);
      const dataFormatada = dataReserva.toLocaleDateString('pt-BR');

      let itensHTML = '';
      if (reserva.tipo_reserva.toLowerCase() === 'personalizada') {
        const xhttp = new XMLHttpRequest();
        xhttp.open('GET', 'get_reserva_itens.php?id=' + reserva.id_reserva, false);
        xhttp.send();
        if (xhttp.status === 200) {
          try {
            const itens = JSON.parse(xhttp.responseText);
            if (itens.length > 0) {
              itensHTML = '<div style="margin-bottom:16px"><h4>Itens da Reserva:</h4><ul style="padding-left:20px">';
              itens.forEach(item => {
                itensHTML += '<li>' + item.quantidade + 'x ' + item.nome_item + ' - R$ ' + parseFloat(item.preco).toLocaleString('pt-BR', {
                  minimumFractionDigits: 2,
                  maximumFractionDigits: 2
                }) + '</li>';
              });
              itensHTML += '</ul></div>';
            }
          } catch (e) {}
        }
      }

      let pixHTML = '';
      if (reserva.tipo_reserva.toLowerCase() === 'personalizada' && parseFloat(reserva.valor_reserva || 0) > 0) {
        const valorMeia = (parseFloat(reserva.valor_reserva) / 2).toLocaleString('pt-BR', {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2
        });
        pixHTML = `
            <div style="background:#fff3cd;padding:12px;border-radius:8px;border-left:4px solid #ffc107;margin-bottom:16px">
              <strong>⚠️ Reserva Personalizada:</strong> Necessário pagamento de 50% (R$ ${valorMeia} Confira os detalhes de pagamento via Pix com o cliente.)
            </div>
          `;
      }

      const html = `
          <div style="border-bottom:1px solid #eef4fb;padding-bottom:16px;margin-bottom:16px">
            <p><strong>ID da Reserva:</strong> #${reserva.id_reserva}</p>
            <p><strong>Cliente:</strong> ${escapeHtml(reserva.nome)}</p>
            <p><strong>Data:</strong> ${dataFormatada}</p>
            <p><strong>Horário:</strong> ${escapeHtml(reserva.horario)}</p>
            <p><strong>Mesa(s):</strong> ${reserva.mesas ? escapeHtml(reserva.mesas) : '<em style="color:#999">Nenhuma mesa associada</em>'}</p>
            <p><strong>Pessoas:</strong> ${reserva.qtd_pessoas}</p>
            <p><strong>Tipo:</strong> ${escapeHtml(reserva.tipo_reserva)}</p>
            <p><strong>Status:</strong> ${escapeHtml(reserva.statusReserva)}</p>
            ${parseFloat(reserva.valor_reserva) > 0 ? '<p><strong>Valor Total:</strong> R$ ' + parseFloat(reserva.valor_reserva).toLocaleString('pt-BR', {minimumFractionDigits:2,maximumFractionDigits:2}) + '</p>' : ''}
            ${reserva.observacao ? '<p><strong>Observação:</strong> ' + escapeHtml(reserva.observacao) + '</p>' : ''}
          </div>

          ${itensHTML}
          ${pixHTML}

          ${reserva.tipo_reserva.toLowerCase() === 'personalizada' ? `
            <div style="margin-bottom:16px">
              <button onclick="imprimirNota(${reserva.id_reserva})" class="btn-secondary" style="background:#fff;color:#333;border:1px solid #ddd;padding:8px 12px;border-radius:6px">Imprimir nota para a cozinha</button>
            </div>
          ` : ''}

          <div style="background:#f9f9f9;padding:12px;border-radius:8px;margin-bottom:16px">
            <h4 style="margin-top:0">Alterar Status</h4>
            <select id="novoStatus" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;margin-bottom:10px">
              <option value="">-- Selecione novo status --</option>
              <option value="Pendente">Pendente</option>
              <option value="Confirmada">Confirmada</option>
              <option value="Em Andamento">Em Andamento</option>
              <option value="Finalizada">Finalizada</option>
              <option value="Cancelada">Cancelada</option>
            </select>
            <button onclick="atualizarStatus(${reserva.id_reserva})" class="btn-primary" style="width:100%">Atualizar Status</button>
          </div>

          ${reserva.statusReserva !== 'Cancelada' ? `
            <div style="background:#ffe8e8;padding:12px;border-radius:8px">
              <p style="margin:0 0 10px;font-size:14px"><strong>⚠️ Cancelar Reserva</strong></p>
              <button onclick="cancelarReserva(${reserva.id_reserva})" class="btn-secondary" style="width:100%;background:#d32f2f;color:#fff">Cancelar Reserva</button>
            </div>
          ` : '<p style="color:#666;font-size:13px">Esta reserva já foi cancelada.</p>'}

          <div style="margin-top:16px">
            <h4 style="margin:0 0 8px">Avaliação do Cliente</h4>
            <div id="avaliacaoBox" style="background:#f8fafc;border:1px solid #e6edf5;border-radius:8px;padding:12px;color:#334155">Carregando avaliação...</div>
          </div>
        `;

      document.getElementById('modalBody').innerHTML = html;
      document.getElementById('modalReserva').style.display = 'flex';

      carregarAvaliacao(reserva.id_reserva);
    }

    function atualizarStatus(idReserva) {
      const novoStatus = document.getElementById('novoStatus').value;
      if (!novoStatus) {
        notify('Selecione um status', 'error');
        return;
      }

      const xhttp = new XMLHttpRequest();
      xhttp.open('POST', 'atualizar_reserva_status.php', true);
      xhttp.setRequestHeader('Content-type', 'application/x-www-form-urlencoded');
      xhttp.onreadystatechange = function() {
        if (this.readyState === 4) {
          if (this.status === 200) {
            notify('Status atualizado com sucesso!', 'success');
            const novoStatusSel = document.getElementById('novoStatus').value;
            updateModalStatus(novoStatusSel);
            updateTableStatus(idReserva, novoStatusSel);
          } else {
            notify('Erro ao atualizar status', 'error');
          }
        }
      };
      xhttp.send('id=' + idReserva + '&status=' + encodeURIComponent(novoStatus));
    }

    function cancelarReserva(idReserva) {
      const ok = window.confirm('Tem certeza que deseja cancelar esta reserva?');
      if (!ok) return;

      const xhttp = new XMLHttpRequest();
      xhttp.open('POST', 'cancelar_reserva.php', true);
      xhttp.setRequestHeader('Content-type', 'application/x-www-form-urlencoded');
      xhttp.onreadystatechange = function() {
        if (this.readyState === 4) {
          if (this.status === 200) {
            notify('Reserva cancelada com sucesso!', 'success');
            updateModalStatus('Cancelada');
            updateTableStatus(idReserva, 'Cancelada');
          } else {
            notify('Erro ao cancelar reserva', 'error');
          }
        }
      };
      xhttp.send('id=' + idReserva);
    }

    function imprimirNota(idReserva) {
      const reserva = window.currentReserva || {};
      const xhttp = new XMLHttpRequest();
      xhttp.open('GET', 'get_reserva_itens.php?id=' + idReserva, true);
      xhttp.onreadystatechange = function() {
        if (this.readyState === 4) {
          if (this.status === 200) {
            try {
              const itens = JSON.parse(this.responseText);
              const win = window.open('', '_blank');
              let html = '<!doctype html><html><head><meta charset="utf-8"><title>Nota Cozinha - Reserva ' + idReserva + '</title>';
              html += '<style>body{font-family:Arial,Helvetica,sans-serif;padding:20px}h2{margin-bottom:6px}table{width:100%;border-collapse:collapse;margin-top:10px}th,td{padding:8px;border-bottom:1px solid #ddd;text-align:left}p.meta{margin:6px 0}</style>';
              html += '</head><body>';
              html += '<h2>Nota para Cozinha</h2>';
              html += '<p class="meta"><strong>Reserva:</strong> #' + idReserva + '</p>';
              if (reserva.nome) html += '<p class="meta"><strong>Cliente:</strong> ' + escapeHtml(reserva.nome) + '</p>';
              if (reserva.data_reserva) {
                const d = new Date(reserva.data_reserva);
                html += '<p class="meta"><strong>Data:</strong> ' + d.toLocaleDateString('pt-BR') + ' <strong>Horário:</strong> ' + (reserva.horario || '') + '</p>';
              }
              if (reserva.mesas) html += '<p class="meta"><strong>Mesa(s):</strong> ' + escapeHtml(reserva.mesas) + '</p>';
              if (reserva.qtd_pessoas) html += '<p class="meta"><strong>Pessoas:</strong> ' + reserva.qtd_pessoas + '</p>';
              if (reserva.observacao) html += '<p class="meta"><strong>Observação:</strong> ' + escapeHtml(reserva.observacao) + '</p>';

              html += '<hr>';
              html += '<table><thead><tr><th style="width:10%">Qtd</th><th>Item</th><th style="width:20%">Observação / Preço</th></tr></thead><tbody>';
              if (Array.isArray(itens) && itens.length > 0) {
                itens.forEach(it => {
                  const preco = it.preco ? ('R$ ' + parseFloat(it.preco).toLocaleString('pt-BR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                  })) : '';
                  html += '<tr><td>' + it.quantidade + '</td><td>' + escapeHtml(it.nome_item) + '</td><td>' + preco + '</td></tr>';
                });
              } else {
                html += '<tr><td colspan="3" style="color:#666">Sem itens registrados.</td></tr>';
              }
              html += '</tbody></table>';
              html += '<p style="margin-top:18px;font-size:12px;color:#666">Gerado em: ' + (new Date()).toLocaleString('pt-BR') + '</p>';
              html += '</body></html>';
              win.document.open();
              win.document.write(html);
              win.document.close();
              win.focus();
              setTimeout(() => {
                win.print();
              }, 300);
            } catch (e) {
              notify('Erro ao gerar nota da cozinha', 'error');
            }
          } else {
            notify('Erro ao buscar itens da reserva', 'error');
          }
        }
      };
      xhttp.send();
    }

    function fecharModal() {
      document.getElementById('modalReserva').style.display = 'none';
    }

    function updateModalStatus(status) {
      const body = document.getElementById('modalBody');
      if (!body) return;
      const statusEls = body.querySelectorAll('p');
      statusEls.forEach(el => {
        if (el.textContent && el.textContent.indexOf('Status:') !== -1) {
          el.innerHTML = '<strong>Status:</strong> ' + escapeHtml(status);
        }
      });
      if (window.currentReserva) window.currentReserva.statusReserva = status;
    }

    function updateTableStatus(idReserva, status) {
      const rows = document.querySelectorAll('tbody tr');
      rows.forEach(row => {
        const idCell = row.querySelector('td');
        if (!idCell) return;
        const idVal = parseInt(idCell.textContent.trim(), 10);
        if (idVal === parseInt(idReserva, 10)) {
          const statusCell = row.querySelectorAll('td')[8];
          if (statusCell) statusCell.textContent = status;
        }
      });
    }

    function carregarAvaliacao(idReserva) {
      const box = document.getElementById('avaliacaoBox');
      const x = new XMLHttpRequest();
      x.open('GET', 'get_avaliacao.php?id=' + encodeURIComponent(idReserva), true);
      x.onreadystatechange = function() {
        if (this.readyState === 4) {
          try {
            const data = JSON.parse(this.responseText || '{}');
            if (this.status === 200 && data && data.nota) {
              const dt = data.data ? new Date(data.data) : null;
              const when = dt ? dt.toLocaleString('pt-BR') : '';
              box.innerHTML = `
                  <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
                    <span style="background:#2563eb;color:#fff;padding:4px 10px;border-radius:999px;font-weight:700">Nota ${data.nota}</span>
                    <span style="color:#64748b;font-size:12px">${when}</span>
                  </div>
                  <div style="font-size:14px;line-height:1.5">${escapeHtml(data.comentario || '')}</div>
                  ${data.avaliador ? `<div style="margin-top:8px;color:#64748b;font-size:12px">por ${escapeHtml(data.avaliador)}</div>` : ''}
                `;
            } else {
              box.innerHTML = '<span style="color:#64748b">Sem avaliação registrada.</span>';
            }
          } catch (e) {
            box.innerHTML = '<span style="color:#64748b">Erro ao carregar avaliação.</span>';
          }
        }
      };
      x.send();
    }

    function gerarPixAleatoria() {
      const rand = (min, max) => Math.floor(Math.random() * (max - min + 1)) + min;
      const p1 = String(rand(100, 999));
      const p2 = String(rand(100, 999));
      const p3 = String(rand(100, 999));
      const p4 = String(rand(10, 99));
      return p1 + '.' + p2 + '.' + p3 + '-' + p4;
    }

    function escapeHtml(text) {
      const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
      };
      return String(text).replace(/[&<>"']/g, m => map[m]);
    }

    document.getElementById('modalReserva').addEventListener('click', e => {
      if (e.target.id === 'modalReserva') fecharModal();
    });
  </script>
  <script>
    function notify(text, type) {
      const div = document.createElement('div');
      div.textContent = text;
      div.style.position = 'fixed';
      div.style.top = '20px';
      div.style.right = '20px';
      div.style.zIndex = '9999';
      div.style.padding = '10px 14px';
      div.style.borderRadius = '8px';
      div.style.boxShadow = '0 8px 24px rgba(2,6,23,0.08)';
      if (type === 'success') {
        div.style.background = '#ecfdf5';
        div.style.border = '1px solid #a7f3d0';
        div.style.color = '#065f46';
      } else {
        div.style.background = '#fff1f2';
        div.style.border = '1px solid #fecaca';
        div.style.color = '#991b1b';
      }
      document.body.appendChild(div);
      setTimeout(() => {
        div.remove();
      }, 3000);
    }

    (function(){
      const params = new URLSearchParams(window.location.search);
      const id = params.get('id');
      if (id) {
        var xhr = new XMLHttpRequest();
        xhr.open('GET', 'get_reserva.php?id=' + encodeURIComponent(id), true);
        xhr.onreadystatechange = function(){
          if (xhr.readyState === 4 && xhr.status === 200) {
            try {
              var data = JSON.parse(xhr.responseText);
              if (data && data.id_reserva) {
                abrirModal(data);
              }
            } catch(e) { /* silenciar erros de parse */ }
          }
        };
        xhr.send();
      }
    })();
  </script>
  <script>
    (function() {
      const params = new URLSearchParams(window.location.search);
      const openId = params.get('open_reserva');
      if (openId) {
        const x = new XMLHttpRequest();
        x.open('GET', 'get_reserva.php?id=' + encodeURIComponent(openId), true);
        x.onreadystatechange = function() {
          if (this.readyState === 4 && this.status === 200) {
            try {
              const r = JSON.parse(this.responseText || '{}');
              abrirModal(r);
            } catch (e) {}
          }
        };
        x.send();
      }
    })();
  </script>
</body>

</html>