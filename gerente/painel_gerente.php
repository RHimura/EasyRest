<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || $_SESSION['nivelAcesso'] != 2) {
	header('Location: ../login/login.php');
	exit;
}
?>
<!doctype html>
<html lang="pt-BR">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width,initial-scale=1">
		<title>Painel Gerência</title>
		<link rel="stylesheet" href="../administrador/style.css">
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
					<li><a href="painel_gerente.php">Painel</a></li>
					<li><a href="../administrador/reservas.php">Reservas</a></li>
					<li><a href="../administrador/pagamentos.php">Pagamentos</a></li>
					<li><a href="../administrador/historico_reservas.php">Histórico</a></li>
					<li><a href="../administrador/usuarios.php">Usuários</a></li>
					<li><a href="../administrador/cardapio.php">Cardápio</a></li>
					<li><a href="../administrador/mesas.php">Mesas</a></li>
					<li><a href="../administrador/logs_sistema.php">Logs</a></li>
					<li><a href="../administrador/avaliacoes.php">Avaliações</a></li>
					<li><a href="../administrador/cancelamentos.php">Cancelamentos</a></li>
					<?php if (isset($_SESSION['nivelAcesso']) && $_SESSION['nivelAcesso'] == 1): ?>
						<li><a href="../administrador/logs_gerencia.php">Logs Gerência</a></li>
					<?php endif; ?>
					<li class="danger"><a href="../login/logout.php">Sair</a></li>
				</ul>
			</nav>
		</aside>
		<main class="main">
			<header class="main-header">
				<h1>Painel do Gerente</h1>
				<p>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome'] ?? ''); ?>.</p>
			</header>

			<section style="margin-top:18px">
				<div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06)">
					<h2 style="margin:0 0 8px">Atalhos</h2>
					<div style="display:flex;flex-wrap:wrap;gap:10px">
						<a class="btn-secondary" href="../administrador/reservas.php">Ver Reservas</a>
						<a class="btn-secondary" href="../administrador/pagamentos.php">Pagamentos</a>
						<a class="btn-secondary" href="../administrador/historico_reservas.php">Histórico</a>
						<a class="btn-secondary" href="../administrador/cardapio.php">Cardápio</a>
						<a class="btn-secondary" href="../administrador/mesas.php">Mesas</a>
						<a class="btn-secondary" href="../administrador/logs_sistema.php">Logs</a>
						<a class="btn-secondary" href="../administrador/avaliacoes.php">Avaliações</a>
						<a class="btn-secondary" href="../administrador/cancelamentos.php">Cancelamentos</a>
					</div>
					<p style="margin-top:12px;color:var(--muted)">Painel do Gerente</p>
				</div>
			</section>

			<footer class="footer">&copy; 2025 EasyRest</footer>
		</main>
	</body>
</html>
