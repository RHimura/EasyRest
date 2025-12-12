<?php
session_start();

if (!isset($_SESSION['nome']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
	header('Location: ../login/login.php');
	exit;
}

?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width,initial-scale=1" />
	<title>Histórico de Reservas</title>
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

	<?php include_once '../conexao.php';

	$id_reserva = isset($_GET['id']) ? intval($_GET['id']) : 0;

	if ($id_reserva > 0) {
		$sql = "SELECT rsh.id_status_hist, rsh.id_reserva, rsh.statusReservaHist, rsh.data_hora, rsh.observacao, u.nome AS alterado_por_nome, u.nivelAcesso AS alterado_por_nivel, r.id_usuario FROM reserva_status_historico rsh LEFT JOIN usuario u ON rsh.alterado_por = u.id_usuario LEFT JOIN reserva r ON rsh.id_reserva = r.id_reserva WHERE rsh.id_reserva = ? ORDER BY rsh.data_hora DESC";
		$stmt = $conn->prepare($sql);
		$stmt->bind_param('i', $id_reserva);
		$stmt->execute();
		$res = $stmt->get_result();

		$reserva_sql = "SELECT r.id_reserva, r.data_reserva, h.hora, r.qtd_pessoas, r.tipo_reserva, r.statusReserva, u.nome FROM reserva r JOIN horario_fixo h ON r.id_horario = h.id_horario JOIN usuario u ON r.id_usuario = u.id_usuario WHERE r.id_reserva = ?";
		$reserva_stmt = $conn->prepare($reserva_sql);
		$reserva_stmt->bind_param('i', $id_reserva);
		$reserva_stmt->execute();
		$reserva_res = $reserva_stmt->get_result();
		$reserva = $reserva_res->fetch_assoc();
	} else {
		$sql = "SELECT rsh.id_status_hist, rsh.id_reserva, rsh.statusReservaHist, rsh.data_hora, rsh.observacao, u.nome AS alterado_por_nome, u.nivelAcesso AS alterado_por_nivel, r.id_usuario, r.data_reserva, h.hora, r.qtd_pessoas, r.tipo_reserva, ru.nome AS cliente_nome FROM reserva_status_historico rsh LEFT JOIN usuario u ON rsh.alterado_por = u.id_usuario LEFT JOIN reserva r ON rsh.id_reserva = r.id_reserva LEFT JOIN horario_fixo h ON r.id_horario = h.id_horario LEFT JOIN usuario ru ON r.id_usuario = ru.id_usuario ORDER BY rsh.data_hora DESC";
		$res = $conn->query($sql);
		$reserva = null;
	}
	?>

	<main class="main">
		<header class="main-header">
			<h1><?php echo $id_reserva > 0 ? 'Histórico da Reserva #' . $id_reserva : 'Histórico de Todas as Reservas'; ?></h1>
			<p><?php echo $id_reserva > 0 ? 'Acompanhe todas as mudanças de status desta reserva.' : 'Acompanhe o histórico de mudanças de status de todas as reservas.'; ?></p>
		</header>

		<?php if ($id_reserva > 0 && $reserva): ?>
			<section style="margin-top:18px;background:var(--surface);padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06);margin-bottom:20px">
				<h2 style="margin:0 0 12px;font-size:16px">Informações da Reserva</h2>
				<div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:16px">
					<div>
						<div style="font-size:13px;color:var(--muted)">ID da Reserva</div>
						<div style="font-weight:600;font-size:16px">#<?php echo $reserva['id_reserva']; ?></div>
					</div>
					<div>
						<div style="font-size:13px;color:var(--muted)">Cliente</div>
						<div style="font-weight:600;font-size:16px"><?php echo htmlspecialchars($reserva['nome']); ?></div>
					</div>
					<div>
						<div style="font-size:13px;color:var(--muted)">Data e Horário</div>
						<div style="font-weight:600;font-size:16px"><?php echo date('d/m/Y', strtotime($reserva['data_reserva'])) . ' às ' . htmlspecialchars($reserva['hora']); ?></div>
					</div>
					<div>
						<div style="font-size:13px;color:var(--muted)">Pessoas</div>
						<div style="font-weight:600;font-size:16px"><?php echo $reserva['qtd_pessoas']; ?></div>
					</div>
					<div>
						<div style="font-size:13px;color:var(--muted)">Tipo</div>
						<div style="font-weight:600;font-size:16px"><?php echo htmlspecialchars($reserva['tipo_reserva']); ?></div>
					</div>
					<div>
						<div style="font-size:13px;color:var(--muted)">Status Atual</div>
						<div style="font-weight:600;font-size:16px;color:var(--accent)"><?php echo htmlspecialchars($reserva['statusReserva']); ?></div>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<section style="margin-top:18px">
			<div style="background:var(--surface);padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06)">
				<h2 style="margin:0 0 8px;font-size:18px">Mudanças de Status</h2>
				<?php if ($res && $res->num_rows > 0): ?>
					<table style="width:100%; text-align:center;">
						<thead>
							<tr>
								<th>Data/Hora</th>
								<th>Reserva</th>
								<th>Status</th>
								<th>Observação</th>
								<th>Alterado por</th>
								<th style="text-align:center;">Ações</th>
							</tr>
						</thead>
						<tbody>
							<?php while ($row = $res->fetch_assoc()): ?>
								<tr>
									<td><?php echo date('d/m/Y H:i:s', strtotime($row['data_hora'])); ?></td>
									<td>
										<strong>#<?php echo $row['id_reserva']; ?></strong>
										<?php if (!$id_reserva): ?>
											<div style="font-size:13px;color:var(--muted)"><?php echo htmlspecialchars($row['cliente_nome'] ?? '-'); ?></div>
										<?php endif; ?>
									</td>
									<td>
										<span style="background:var(--accent);color:#fff;padding:4px 8px;border-radius:4px;font-size:12px;font-weight:600">
											<?php echo htmlspecialchars($row['statusReservaHist']); ?>
										</span>
									</td>
									<td><?php echo $row['observacao'] ? htmlspecialchars($row['observacao']) : '-'; ?></td>
									<td>
										<?php if ($row['alterado_por_nome']): ?>
											<?php echo htmlspecialchars($row['alterado_por_nome']); ?>
											<?php
											$nivel = isset($row['alterado_por_nivel']) ? intval($row['alterado_por_nivel']) : 0;
											if ($nivel === 1) {
												echo ' <span style="background:#1f2937;color:#fff;padding:2px 6px;border-radius:999px;font-size:11px">Admin</span>';
											} elseif ($nivel === 2) {
												echo ' <span style="background:#2563eb;color:#fff;padding:2px 6px;border-radius:999px;font-size:11px">Gerente</span>';
											}
											?>
										<?php else: ?>
											Sistema
										<?php endif; ?>
									</td>
									<td class="actions">
										<?php if (!$id_reserva): ?>
											<a class="btn-secondary" href="historico_reservas.php?id=<?php echo $row['id_reserva']; ?>">Ver</a>
										<?php endif; ?>
									</td>
								</tr>
							<?php endwhile; ?>
						</tbody>
					</table>
				<?php else: ?>
					<div style="color:var(--muted);padding:20px;text-align:center">
						Nenhum histórico encontrado.
					</div>
				<?php endif; ?>
			</div>
		</section>

		<footer class="footer">© 2025 EasyRest</footer>
	</main>

</body>

</html>