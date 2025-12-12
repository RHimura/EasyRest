<?php
session_start();
$nivel = isset($_SESSION['nivel']) ? intval($_SESSION['nivel']) : null;
$nivelAcesso = isset($_SESSION['nivelAcesso']) ? intval($_SESSION['nivelAcesso']) : null;
if (!in_array($nivel, [1,2], true) && !in_array($nivelAcesso, [1,2], true)) {
    header('Location: ../login/login.php');
    exit;
}
include_once '../conexao.php';

$nota = isset($_GET['nota']) ? intval($_GET['nota']) : 0;
$dia = isset($_GET['dia']) ? trim($_GET['dia']) : '';
$cliente = isset($_GET['cliente']) ? intval($_GET['cliente']) : 0;

$sql = "SELECT a.id_avaliacao, a.id_reserva, a.nota, a.comentario, a.data_avaliacao, u.nome AS cliente
        FROM avaliacao a
        JOIN usuario u ON a.id_usuario = u.id_usuario
        WHERE 1=1";
$params = [];
$types = '';
if ($nota > 0) {
    $sql .= " AND a.nota = ?";
    $params[] = $nota;
    $types .= 'i';
}
if (!empty($dia)) {
    $sql .= " AND DATE(a.data_avaliacao) = ?";
    $params[] = $dia;
    $types .= 's';
}
if ($cliente > 0) {
    $sql .= " AND a.id_usuario = ?";
    $params[] = $cliente;
    $types .= 'i';
}
$sql .= " ORDER BY a.data_avaliacao DESC, a.id_avaliacao DESC LIMIT 300";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $res = $conn->query($sql);
}

$usuarios = $conn->query("SELECT id_usuario, nome FROM usuario ORDER BY nome");

$avgRow = $conn->query("SELECT AVG(nota) AS media, COUNT(*) AS total FROM avaliacao")->fetch_assoc();
$mediaNota = $avgRow && $avgRow['media'] ? number_format((float)$avgRow['media'], 2, ',', '.') : null;
$totalAval = $avgRow ? intval($avgRow['total']) : 0;
?>
<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Avaliações</title>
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
            <h1>Avaliações</h1>
            <p>Lista consolidada de avaliações de reservas.</p>
        </header>

        <section style="margin-top:6px">
            <div style="display:flex;align-items:center;gap:12px">
                <div style="background:#f8fafc;border:1px solid #e6edf5;padding:10px 14px;border-radius:8px">Média de Avaliações</div>
                <div style="font-size:16px;font-weight:700;color:#0f172a;display:flex;align-items:center;gap:8px">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="#f59e0b" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z" />
                    </svg>
                    <span><?php echo $mediaNota !== null ? $mediaNota : '-'; ?></span>
                </div>
                <div style="font-size:14px;color:#64748b"><?php echo $totalAval > 0 ? ('Total: ' . $totalAval) : 'Sem avaliações ainda.'; ?></div>
            </div>
        </section>

        <section style="margin-top:18px;background:#fff;padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06);margin-bottom:20px">
            <h2 style="margin:0 0 12px;font-size:16px">Filtros</h2>
            <form method="get" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
                <div>
                    <label style="display:block;margin-bottom:6px;font-weight:600;font-size:14px">Nota</label>
                    <select name="nota" style="padding:10px;border:1px solid #e6e9ee;border-radius:8px">
                        <option value="0">— Todas —</option>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo $nota == $i ? 'selected' : ''; ?>><?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label style="display:block;margin-bottom:6px;font-weight:600;font-size:14px">Dia</label>
                    <input type="date" name="dia" value="<?php echo htmlspecialchars($dia); ?>" style="padding:10px;border:1px solid #e6e9ee;border-radius:8px">
                </div>
                <div>
                    <label style="display:block;margin-bottom:6px;font-weight:600;font-size:14px">Cliente</label>
                    <select name="cliente" style="padding:10px;border:1px solid #e6e9ee;border-radius:8px;min-width:220px">
                        <option value="0">— Todos —</option>
                        <?php while ($u = $usuarios->fetch_assoc()): ?>
                            <option value="<?php echo (int)$u['id_usuario']; ?>" <?php echo $cliente === (int)$u['id_usuario'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($u['nome']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <button class="btn-primary" type="submit">Filtrar</button>
                </div>
                <?php if ($nota > 0 || !empty($dia) || $cliente > 0): ?>
                    <div>
                        <a class="btn-primary" href="avaliacoes.php">Limpar</a>
                    </div>
                <?php endif; ?>
            </form>
        </section>

        <section style="margin-top:18px">
            <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06)">
                <h2 style="margin:0 0 8px;font-size:18px">Avaliações</h2>
                <?php if ($res && $res->num_rows > 0): ?>
                    <table style="width:100%; text-align:center;">
                        <thead style="background:#f7fafc;color:#334155;text-align:center">
                            <tr>
                                <th>ID</th>
                                <th>Reserva</th>
                                <th>Cliente</th>
                                <th>Nota</th>
                                <th>Comentário</th>
                                <th>Data</th>
                                <th style="text-align:center">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($a = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo (int)$a['id_avaliacao']; ?></td>
                                    <td>#<?php echo (int)$a['id_reserva']; ?></td>
                                    <td><?php echo htmlspecialchars($a['cliente']); ?></td>
                                    <td><span style="background:#2563eb;color:#fff;padding:4px 10px;border-radius:999px;font-weight:700;display:inline-flex;align-items:center;gap:6px">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="#fff" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z" />
                                            </svg>
                                            <?php echo (int)$a['nota']; ?></span></td>
                                    <td style="max-width:480px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="<?php echo htmlspecialchars($a['comentario']); ?>"><?php echo htmlspecialchars($a['comentario']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($a['data_avaliacao'])); ?></td>
                                    <td style="text-align:center"><a class="btn-secondary" href="javascript:void(0)" onclick="abrirReservaAdmin(<?php echo (int)$a['id_reserva']; ?>)">Ver Reserva</a></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="color:var(--muted);padding:12px">Nenhuma avaliação encontrada para o filtro.</div>
                <?php endif; ?>
            </div>
        </section>

        <footer class="footer">© 2025 EasyRest</footer>
    </main>
    <div id="modalReservaAdmin" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:10000;align-items:center;justify-content:center">
        <div style="background:#fff;padding:20px;border-radius:12px;max-width:720px;width:92%;max-height:90vh;overflow:auto;box-shadow:0 20px 60px rgba(0,0,0,0.15)">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
                <h2 style="margin:0">Detalhes da Reserva</h2>
                <button onclick="fecharReservaAdmin()" style="background:none;border:none;font-size:24px;cursor:pointer">&times;</button>
            </div>
            <div id="modalReservaAdminBody">Carregando...</div>
            <div style="margin-top:12px;display:flex;justify-content:flex-end;gap:8px"><button class="btn-secondary" onclick="fecharReservaAdmin()">Fechar</button></div>
        </div>
    </div>

    <script>
        function abrirReservaAdmin(id) {
            const body = document.getElementById('modalReservaAdminBody');
            body.innerHTML = 'Carregando...';
            document.getElementById('modalReservaAdmin').style.display = 'flex';

            const rReq = new XMLHttpRequest();
            rReq.open('GET', 'get_reserva.php?id=' + encodeURIComponent(id), true);
            rReq.onreadystatechange = function() {
                if (rReq.readyState === 4) {
                    if (rReq.status === 200) {
                        try {
                            const reserva = JSON.parse(rReq.responseText || '{}');
                            const aReq = new XMLHttpRequest();
                            aReq.open('GET', 'get_avaliacao.php?id=' + encodeURIComponent(id), true);
                            aReq.onreadystatechange = function() {
                                if (aReq.readyState === 4) {
                                    let avaliacao = null;
                                    if (aReq.status === 200) {
                                        try {
                                            avaliacao = JSON.parse(aReq.responseText || '{}');
                                        } catch (e) {}
                                    }
                                    let html = '<div style="border-bottom:1px solid #eef4fb;padding-bottom:12px;margin-bottom:12px">';
                                    html += '<p><strong>ID:</strong> #' + (reserva.id_reserva || id) + '</p>';
                                    html += '<p><strong>Cliente:</strong> ' + (reserva.nome ? escapeHtml(reserva.nome) : '-') + '</p>';
                                    html += '<p><strong>Data:</strong> ' + (reserva.data_reserva ? new Date(reserva.data_reserva).toLocaleDateString('pt-BR') : '-') + ' <strong>Horário:</strong> ' + (reserva.horario ? escapeHtml(reserva.horario) : '-') + '</p>';
                                    html += '<p><strong>Mesa(s):</strong> ' + (reserva.mesas ? escapeHtml(reserva.mesas) : '<em style="color:#999">Nenhuma</em>') + '</p>';
                                    html += '<p><strong>Pessoas:</strong> ' + (reserva.qtd_pessoas || '-') + '</p>';
                                    html += '<p><strong>Tipo:</strong> ' + (reserva.tipo_reserva ? escapeHtml(reserva.tipo_reserva) : '-') + '</p>';
                                    html += '<p><strong>Status:</strong> ' + (reserva.statusReserva ? escapeHtml(reserva.statusReserva) : '-') + '</p>';
                                    html += '</div>';
                                    if (avaliacao && avaliacao.nota) {
                                        const dt = avaliacao.data ? new Date(avaliacao.data).toLocaleString('pt-BR') : '';
                                        html += '<div style="background:#f8fafc;border:1px solid #e6edf5;padding:12px;border-radius:8px">';
                                        html += '<div style="display:flex;align-items:center;gap:8px;margin-bottom:8px"><span style="background:#2563eb;color:#fff;padding:6px 10px;border-radius:999px;font-weight:700;display:inline-flex;align-items:center;gap:6px"><svg width="14" height="14" viewBox="0 0 24 24" fill="#fff" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg> Nota ' + avaliacao.nota + '</span><span style="color:#64748b;font-size:12px">' + dt + '</span></div>';
                                        html += '<div>' + (avaliacao.comentario ? escapeHtml(avaliacao.comentario) : '<em style="color:#64748b">Sem comentário</em>') + '</div>';
                                        if (avaliacao.avaliador) html += '<div style="margin-top:8px;color:#64748b;font-size:12px">por ' + escapeHtml(avaliacao.avaliador) + '</div>';
                                        html += '</div>';
                                    } else {
                                        html += '<div style="color:#64748b">Sem avaliação registrada.</div>';
                                    }
                                    body.innerHTML = html;
                                }
                            };
                            aReq.send();
                        } catch (e) {
                            body.innerHTML = 'Erro ao carregar reserva.';
                        }
                    } else {
                        body.innerHTML = 'Reserva não encontrada.';
                    }
                }
            };
            rReq.send();
        }

        function fecharReservaAdmin() {
            document.getElementById('modalReservaAdmin').style.display = 'none';
        }

        function escapeHtml(text) {
            if (!text) return '';
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": "&#039;"
            };
            return String(text).replace(/[&<>\"']/g, function(m) {
                return map[m];
            });
        }
    </script>
</body>

</html>