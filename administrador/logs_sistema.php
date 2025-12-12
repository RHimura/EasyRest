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
	<title>Logs do Sistema</title>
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

	$filtro_usuario = isset($_GET['usuario']) ? intval($_GET['usuario']) : 0;
	$filtro_data = isset($_GET['data']) ? trim($_GET['data']) : '';
	$filtro_status = isset($_GET['status']) ? strtolower(trim($_GET['status'])) : '';

	$sql = "SELECT l.id_log, l.id_usuario, l.log_ip, l.log_datainicial, l.log_datafinal, u.nome, u.email FROM logsistema l LEFT JOIN usuario u ON l.id_usuario = u.id_usuario WHERE 1=1";
	$params = [];
	$types = '';

	if ($filtro_usuario > 0) {
		$sql .= " AND l.id_usuario = ?";
		$params[] = $filtro_usuario;
		$types .= 'i';
	}

	if (!empty($filtro_data)) {
		$sql .= " AND DATE(l.log_datainicial) = ?";
		$params[] = $filtro_data;
		$types .= 's';
	}

	if ($filtro_status === 'ativo') {
		$sql .= " AND l.log_datafinal IS NULL";
	} elseif ($filtro_status === 'deslogado') {
		$sql .= " AND l.log_datafinal IS NOT NULL";
	}

	$sql .= " ORDER BY l.log_datainicial DESC LIMIT 200";

	if (!empty($params)) {
		$stmt = $conn->prepare($sql);
		$stmt->bind_param($types, ...$params);
		$stmt->execute();
		$res = $stmt->get_result();
	} else {
		$res = $conn->query($sql);
	}

	$usuarios_sql = "SELECT id_usuario, nome FROM usuario ORDER BY nome";
	$usuarios_res = $conn->query($usuarios_sql);
	?>

	<main class="main">
		<header class="main-header">
			<h1>Logs do Sistema</h1>
			<p>Acompanhe os logins e ações dos usuários no sistema.</p>
		</header>

		<section style="margin-top:18px;background:var(--surface);padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06);margin-bottom:20px">
			<h2 style="margin:0 0 12px;font-size:16px">Filtros</h2>
			<form method="get" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
				<div style="flex:1;min-width:200px">
					<label style="display:block;margin-bottom:6px;font-weight:600;font-size:14px">Usuário</label>
					<select name="usuario" style="width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px">
						<option value="">— Todos os usuários —</option>
						<?php while ($u = $usuarios_res->fetch_assoc()): ?>
							<option value="<?php echo $u['id_usuario']; ?>" <?php echo $filtro_usuario == $u['id_usuario'] ? 'selected' : ''; ?>>
								<?php echo htmlspecialchars($u['nome']); ?>
							</option>
						<?php endwhile; ?>
					</select>
				</div>
				<div style="flex:1;min-width:200px">
					<label style="display:block;margin-bottom:6px;font-weight:600;font-size:14px">Data</label>
					<input type="date" name="data" value="<?php echo htmlspecialchars($filtro_data); ?>" style="width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px">
				</div>
				<div style="flex:1;min-width:200px">
					<label style="display:block;margin-bottom:6px;font-weight:600;font-size:14px">Status</label>
					<select name="status" style="width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px">
						<option value="">— Todos —</option>
						<option value="ativo" <?php echo $filtro_status === 'ativo' ? 'selected' : ''; ?>>Ativos</option>
						<option value="deslogado" <?php echo $filtro_status === 'deslogado' ? 'selected' : ''; ?>>Deslogados</option>
					</select>
				</div>
				<div>
					<button class="btn-primary" type="submit">Filtrar</button>
				</div>
				<?php if ($filtro_usuario > 0 || !empty($filtro_data) || !empty($filtro_status)): ?>
					<div>
						<a class="btn-primary" href="logs_sistema.php">Limpar</a>
					</div>
				<?php endif; ?>
			</form>
		</section>

		<section style="margin-top:18px">
			<div style="background:var(--surface);padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06)">
				<h2 style="margin:0 0 8px;font-size:18px">Histórico de Logins</h2>
				<?php if ($res && $res->num_rows > 0): ?>
					<table style="width:100%; text-align:center;">
						<thead>
							<tr>
								<th>Data/Hora de Login</th>
								<th>Usuário</th>
								<th>Email</th>
								<th>IP</th>
								<th>Data/Hora de Logout</th>
								<th>
									Duração
									<a title="Mostrar apenas Ativos" href="?<?php echo http_build_query(array_filter(['usuario' => $filtro_usuario ?: null, 'data' => $filtro_data ?: null, 'status' => 'ativo'])); ?>" style="margin-left:6px;text-decoration:none;color:var(--muted)">▲</a>
									<a title="Mostrar apenas Deslogados" href="?<?php echo http_build_query(array_filter(['usuario' => $filtro_usuario ?: null, 'data' => $filtro_data ?: null, 'status' => 'deslogado'])); ?>" style="margin-left:4px;text-decoration:none;color:var(--muted)">▼</a>
								</th>
								<th style="text-align:center">Ações</th>
							</tr>
						</thead>
						<tbody>
							<?php while ($row = $res->fetch_assoc()):
								$login_time = new DateTime($row['log_datainicial']);
								$logout_time = $row['log_datafinal'] ? new DateTime($row['log_datafinal']) : null;

								if ($logout_time) {
									$duracao = $logout_time->diff($login_time);
									$duracao_str = sprintf('%02d:%02d:%02d', $duracao->h, $duracao->i, $duracao->s);
								} else {
									$duracao_str = 'Ativo';
								}
							?>
								<tr>
									<td><?php echo $login_time->format('d/m/Y H:i:s'); ?></td>
									<td><?php echo $row['nome'] ? htmlspecialchars($row['nome']) : '-'; ?></td>
									<td><?php echo $row['email'] ? htmlspecialchars($row['email']) : '-'; ?></td>
									<td><code style="background:#f3f4f6;padding:2px 6px;border-radius:4px;font-size:12px"><?php echo htmlspecialchars($row['log_ip']); ?></code></td>
									<td><?php echo $logout_time ? $logout_time->format('d/m/Y H:i:s') : '—'; ?></td>
									<td>
										<?php if ($duracao_str === 'Ativo'): ?>
											<span style="color:var(--success);font-weight:600">● <?php echo $duracao_str; ?></span>
										<?php else: ?>
											<?php echo $duracao_str; ?>
										<?php endif; ?>
									</td>
									<td style="text-align:right">
										<?php if (!$logout_time): ?>
											<a class="btn-icon danger" title="Encerrar sessão" href="#" onclick="showEncerrarModal(<?php echo $row['id_log']; ?>); return false;">Encerrar</a>
										<?php else: ?>
											—
										<?php endif; ?>
													<div id="encerrarModal" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.18);z-index:99999;align-items:center;justify-content:center">
														<div style="background:#fff;padding:24px 20px;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,0.10);max-width:340px;margin:auto;text-align:center">
															<div style="font-size:18px;font-weight:600;color:#8B0000;margin-bottom:12px">Encerrar sessão</div>
															<div style="margin-bottom:22px;font-size:15px;color:#222">Tem certeza que deseja encerrar esta sessão agora?</div>
															<div style="display:flex;gap:10px;justify-content:center">
																   <a id="encerrarConfirmBtn" class="btn-primary" href="#" style="padding:8px 18px;border-radius:6px;font-weight:500">Encerrar</a>
																<button class="btn-secondary" type="button" onclick="closeEncerrarModal()" style="padding:8px 18px;border-radius:6px;font-weight:500">Cancelar</button>
															</div>
														</div>
													</div>
													<script>
														let encerrarId = null;
														function showEncerrarModal(id) {
															encerrarId = id;
															document.getElementById('encerrarModal').style.display = 'flex';
															document.getElementById('encerrarConfirmBtn').onclick = function(e) {
																e.preventDefault();
																window.location.href = 'encerrar_sessao.php?id=' + encerrarId;
															};
														}
														function closeEncerrarModal() {
															document.getElementById('encerrarModal').style.display = 'none';
															encerrarId = null;
														}
													</script>
									</td>
								</tr>
							<?php endwhile; ?>
						</tbody>
					</table>
				<?php else: ?>
					<div style="color:var(--muted);padding:20px;text-align:center">
						Nenhum log encontrado com os filtros selecionados.
					</div>
				<?php endif; ?>
			</div>
		</section>

		<footer class="footer">© 2025 EasyRest</footer>
	</main>

</body>

</html>