<?php
session_start();
$isLogged = isset($_SESSION['nome']);
$nivel = isset($_SESSION['nivel']) ? intval($_SESSION['nivel']) : null;
$nivelAcesso = isset($_SESSION['nivelAcesso']) ? intval($_SESSION['nivelAcesso']) : null;
$hasAccess = ($nivel === 1 || $nivel === 2 || $nivelAcesso === 1 || $nivelAcesso === 2);
if (!$isLogged || !$hasAccess) {
    header('Location: ../login/login.php');
    exit;
}
include_once '../conexao.php';

$clienteId = isset($_GET['cliente_id']) ? intval($_GET['cliente_id']) : 0;
$inicio = isset($_GET['inicio']) ? $_GET['inicio'] : '';
$fim    = isset($_GET['fim']) ? $_GET['fim'] : '';

$where = "r.statusReserva = 'Cancelada'";
$params = [];
$types = '';

if ($clienteId > 0) {
    $where .= " AND u.id_usuario = ?";
    $params[] = $clienteId;
    $types .= 'i';
}
if ($inicio !== '') {
    $where .= " AND r.data_reserva >= ?";
    $params[] = $inicio;
    $types .= 's';
}
if ($fim !== '') {
    $where .= " AND r.data_reserva <= ?";
    $params[] = $fim;
    $types .= 's';
}

$summarySql = "SELECT COUNT(*) AS total, COALESCE(SUM(r.valor_reserva),0) AS valor_total FROM reserva r JOIN usuario u ON u.id_usuario=r.id_usuario WHERE $where";
$summaryStmt = $conn->prepare($summarySql);
if ($types !== '') {
    $summaryStmt->bind_param($types, ...$params);
}
$summaryStmt->execute();
$summaryRes = $summaryStmt->get_result();
$summary = $summaryRes ? $summaryRes->fetch_assoc() : ['total' => 0, 'valor_total' => 0];

$sql = "SELECT r.id_reserva, r.data_reserva, h.hora AS horario, r.qtd_pessoas, r.tipo_reserva, r.valor_reserva, r.statusReserva, u.nome,
        GROUP_CONCAT(m.numero) AS mesas
        FROM reserva r
        JOIN usuario u ON r.id_usuario = u.id_usuario
        JOIN horario_fixo h ON r.id_horario = h.id_horario
        LEFT JOIN reserva_mesa rm ON r.id_reserva = rm.id_reserva
        LEFT JOIN mesa m ON rm.id_mesa = m.id_mesa
        WHERE $where
        GROUP BY r.id_reserva
        ORDER BY r.id_reserva DESC";
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();

$clientesRes = $conn->query("SELECT id_usuario, nome FROM usuario ORDER BY nome");
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Cancelamentos</title>
    <link rel="stylesheet" href="style.css">
    <link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
    <style>
        .metrics {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin: 12px 0 18px;
        }

        .metric {
            background: var(--surface);
            padding: 14px 16px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(10, 20, 40, 0.06);
        }

        .metric .label {
            color: #6b7280;
            font-size: 12px;
        }

        .metric .value {
            font-weight: 700;
            font-size: 16px;
        }

        .badge-cancel {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            background: #fee2e2;
            color: #991b1b;
            font-size: 12px;
        }
    </style>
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
            <h1>Cancelamentos</h1>
            <p>Acompanhe reservas canceladas e impactos.</p>
        </header>

        <section style="margin-top:10px">
            <form method="get" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
                <div>
                    <label class="label">Cliente</label>
                    <select name="cliente_id" class="input">
                        <option value="0">Todos</option>
                        <?php if ($clientesRes && $clientesRes->num_rows>0): while($c = $clientesRes->fetch_assoc()): ?>
                            <option value="<?= intval($c['id_usuario']) ?>" <?= ($clienteId === intval($c['id_usuario'])) ? 'selected' : '' ?>><?= htmlspecialchars($c['nome']) ?></option>
                        <?php endwhile; endif; ?>
                    </select>
                </div>
                <div>
                    <label class="label">Início</label>
                    <input type="date" name="inicio" value="<?= htmlspecialchars($inicio) ?>" class="input">
                </div>
                <div>
                    <label class="label">Fim</label>
                    <input type="date" name="fim" value="<?= htmlspecialchars($fim) ?>" class="input">
                </div>
                <div>
                    <button class="btn-primary" type="submit">Filtrar</button>
                </div>
                <div>
                    <a class="btn-primary" href="cancelamentos.php">Limpar</a>
                </div>
            </form>

            <div class="metrics">
                <div class="metric">
                    <div class="label">Canceladas</div>
                    <div class="value"><?= intval($summary['total']) ?></div>
                </div>
                <div class="metric">
                    <div class="label">Valor Total</div>
                    <div class="value">R$ <?= number_format((float)$summary['valor_total'], 2, ',', '.') ?></div>
                </div>
            </div>

            <div style="background:var(--surface);padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06)">
                <table style="width:100%; text-align:center;">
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
                            <th style="text-align:center">Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($res && $res->num_rows > 0): ?>
                            <?php while ($r = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $r['id_reserva'] ?></td>
                                    <td><?= htmlspecialchars($r['nome']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($r['data_reserva'])) ?></td>
                                    <td><?= htmlspecialchars($r['horario']) ?></td>
                                    <td><?= $r['mesas'] ? htmlspecialchars($r['mesas']) : '<span style="color:#ccc">-</span>' ?></td>
                                    <td><?= intval($r['qtd_pessoas']) ?></td>
                                    <td><?= htmlspecialchars(ucfirst($r['tipo_reserva'])) ?></td>
                                    <td><?= (float)$r['valor_reserva'] > 0 ? 'R$ ' . number_format((float)$r['valor_reserva'], 2, ',', '.') : '-' ?></td>
                                    <td><span class="badge-cancel">Cancelada</span></td>
                                    <td style="text-align:right">
                                        <button class="btn-secondary" type="button" onclick="abrirMotivo(<?= intval($r['id_reserva']) ?>)">Ver motivo</button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" style="padding:18px;color:var(--muted)">Nenhuma reserva cancelada encontrada.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <div id="modalMotivo" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:1000">
            <div style="background:#fff;padding:20px;border-radius:12px;max-width:520px;width:90%;box-shadow:0 10px 40px rgba(0,0,0,0.1)">
                <h2 style="margin:0 0 10px">Motivo do Cancelamento</h2>
                <p id="motivoTexto" style="margin:0 0 14px;color:#374151">Carregando...</p>
                <div style="display:flex;gap:10px;justify-content:flex-end">
                    <button class="btn-secondary" type="button" onclick="fecharMotivo()">Fechar</button>
                </div>
            </div>
        </div>
        <script>
            function abrirMotivo(id){
                document.getElementById('motivoTexto').textContent = 'Carregando...';
                document.getElementById('modalMotivo').style.display = 'flex';
                const x = new XMLHttpRequest();
                x.open('GET','get_cancelamento_motivo.php?id_reserva='+encodeURIComponent(id),true);
                x.onreadystatechange = function(){
                    if(this.readyState===4){
                        try{
                            const resp = JSON.parse(this.responseText||'{}');
                            if(this.status===200 && resp){
                                document.getElementById('motivoTexto').textContent = resp.motivo ? resp.motivo : 'Motivo não informado.';
                            } else {
                                document.getElementById('motivoTexto').textContent = 'Motivo não informado.';
                            }
                        }catch(_){
                            document.getElementById('motivoTexto').textContent = 'Motivo não informado.';
                        }
                    }
                };
                x.send();
            }
            function fecharMotivo(){
                document.getElementById('modalMotivo').style.display = 'none';
            }
        </script>
        <footer class="footer">© 2025 EasyRest</footer>
    </main>
</body>

</html>