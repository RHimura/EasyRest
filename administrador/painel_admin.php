<?php
session_start();

if (!isset($_SESSION['nome']) || !isset($_SESSION['nivelAcesso'])) {
	header('Location: ../login/login.php');
	exit;
}

$nivelAcesso = intval($_SESSION['nivelAcesso']);
if (!in_array($nivelAcesso, [1, 2])) {
	header('Location: ../login/login.php');
	exit;
}

?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width,initial-scale=1" />
	<title>Painel Administração</title>
	<link rel="stylesheet" href="style.css">
	<link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
</head>

<body class="admin-dashboard">
<?php if (isset($_GET['ok']) && $_GET['ok'] == '1'): ?>
	<div id="modalSucesso" style="position:fixed;inset:0;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;z-index:9999">
		<div style="background:#fff;border-radius:12px;padding:20px;max-width:420px;width:90%;box-shadow:0 12px 30px rgba(0,0,0,0.2);text-align:center">
			<h3 style="margin:0 0 8px;color:#0f72ac">Reserva Registrada</h3>
			<p style="margin:0 0 16px;color:#334155">A reserva foi registrada com sucesso.</p>
			<button id="btnModalOk" style="background:#0f72ac;color:#fff;border:none;border-radius:8px;padding:10px 16px;font-weight:600;cursor:pointer">Ok</button>
		</div>
	</div>
	<script>
		(function(){
			var btn = document.getElementById('btnModalOk');
			var modal = document.getElementById('modalSucesso');
			function closeModal(){ modal.style.display = 'none'; }
			btn.addEventListener('click', closeModal);
			modal.addEventListener('click', function(e){ if(e.target === modal) closeModal(); });
			if (window.history && window.history.replaceState) {
				var url = new URL(window.location.href);
				url.searchParams.delete('ok');
				window.history.replaceState({}, document.title, url.toString());
			}
		})();
	</script>
<?php endif; ?>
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

	<?php include_once '../conexao.php'; ?>
	<main class="main">
		<header class="main-header">
			<h1>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome']); ?></h1>
		</header>

		<section class="cards">
			<div class="card"><a href="reservas.php">Ver Reservas</a></div>
			<div class="card"><a href="cardapio.php">Gerenciar Cardápio</a></div>
			<div class="card"><a href="usuarios.php">Gerenciar Usuários</a></div>
			<div class="card"><a href="mesas.php">Gerenciar Mesas</a></div>
		</section>

		<section style="margin-top:18px;display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start">
			<div style="background:var(--surface);padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06)">
				<h2 style="margin:0 0 8px;font-size:18px">Últimas Reservas</h2>
				<?php
				$latest = $conn->query("SELECT r.id_reserva, r.data_reserva, h.hora AS horario, r.qtd_pessoas, r.tipo_reserva, r.statusReserva, u.nome FROM reserva r JOIN usuario u ON r.id_usuario = u.id_usuario JOIN horario_fixo h ON r.id_horario = h.id_horario ORDER BY r.data_criacao DESC LIMIT 5");
				if ($latest && $latest->num_rows > 0) {
					echo '<ul style="padding:0;margin:0;list-style:none">';
					while ($row = $latest->fetch_assoc()) {
						$id = (int)$row['id_reserva'];
						$date = date('d/m/Y', strtotime($row['data_reserva']));
						echo '<li style="padding:10px 0;border-bottom:1px solid #eef4fb;display:flex;justify-content:space-between;align-items:center">';
						echo '<div><strong>#' . $id . '</strong> <div style="font-size:13px;color:var(--muted)">' . htmlspecialchars($row['nome']) . ' — ' . $date . ' ' . htmlspecialchars($row['horario']) . '</div></div>';
						echo '<div><a class="btn-secondary" href="reservas.php?id=' . $id . '">Abrir</a></div>';
						echo '</li>';
					}
					echo '</ul>';
				} else {
					echo '<div style="color:var(--muted)">Nenhuma reserva recente</div>';
				}
				?>
			</div>

			<div style="background:var(--surface);padding:18px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06);min-height:120px;display:flex;flex-direction:column;justify-content:center;align-items:center">
				<h3 style="margin:0 0 8px">Ações rápidas</h3>
				<div style="display:flex;gap:10px">
					<a class="btn-primary" href="reservas.php">Todas Reservas</a>
					<a class="btn-secondary" href="../reserva/reserva.php">Nova Reserva</a>
				</div>
			</div>
		</section>

		<footer class="footer">© 2025 EasyRest</footer>
	</main>
</body>

</html>