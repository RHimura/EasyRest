<?php
session_start();

if (!isset($_SESSION['nome'])) {
	header('Location: ../login/login.php');
	exit;
}

?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width,initial-scale=1" />
	<title>Painel Cliente</title>
	<link rel="stylesheet" href="style.css">
	<link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
</head>

<body class="admin-dashboard">
<?php if (isset($_GET['ok']) && $_GET['ok'] == '1'): ?>
  <div id="modalSucesso" style="position:fixed;inset:0;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;z-index:9999">
    <div style="background:#fff;border-radius:12px;padding:20px;max-width:420px;width:90%;box-shadow:0 12px 30px rgba(0,0,0,0.2);text-align:center">
      <h3 style="margin:0 0 8px;color:#0f72ac">Reserva Confirmada</h3>
      <p style="margin:0 0 16px;color:#334155">Sua reserva foi registrada com sucesso.</p>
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
					<li><a href="painel_cliente.php">Painel</a></li>
					<li><a href="minhas_reservas.php">Minhas Reservas</a></li>
					<li><a href="perfil.php">Perfil</a></li>
					<li><a href="../reserva/reserva.php">Fazer Reserva</a></li>
					<li class="danger"><a href="../login/logout.php">Sair</a></li>
				</ul>
		</nav>
	</aside>

	<?php include_once '../conexao.php'; ?>
	<main class="main">
		<header class="main-header">
			<h1>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome']); ?></h1>
			<p>Este é seu painel de cliente</p>
		</header>

		<section class="cards">
			<div class="card"><a href="minhas_reservas.php">Minhas Reservas</a></div>
			<div class="card"><a href="../reserva/reserva.php">Fazer Reserva</a></div>
			<div class="card"><a href="perfil.php">Editar Perfil</a></div>
		</section>

		<section style="margin-top:18px;display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start">
			<div style="background:var(--surface);padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06)">
				<h2 style="margin:0 0 8px;font-size:18px">Minhas Últimas Reservas</h2>
				<?php
				$latest = $conn->query("SELECT r.id_reserva, r.data_reserva, h.hora AS horario, r.qtd_pessoas, r.tipo_reserva, r.statusReserva, r.valor_reserva, (SELECT GROUP_CONCAT(m.numero) FROM reserva_mesa rm JOIN mesa m ON rm.id_mesa = m.id_mesa WHERE rm.id_reserva = r.id_reserva) AS mesas FROM reserva r JOIN horario_fixo h ON r.id_horario = h.id_horario WHERE r.id_usuario = {$_SESSION['id_usuario']} ORDER BY r.data_criacao DESC LIMIT 5");
				if ($latest && $latest->num_rows>0) {
					echo '<ul style="padding:0;margin:0;list-style:none">';
					while ($row = $latest->fetch_assoc()) {
						$id = (int)$row['id_reserva'];
						$date = date('d/m/Y', strtotime($row['data_reserva']));
						$status = htmlspecialchars($row['statusReserva']);
						echo '<li style="padding:10px 0;border-bottom:1px solid #eef4fb;display:flex;justify-content:space-between;align-items:center">';
						echo '<div><strong>#'. $id .'</strong> <div style="font-size:13px;color:var(--muted)">'.$date.' '.htmlspecialchars($row['horario']).' — '.$row['qtd_pessoas'].' pessoas — <span style="color:var(--accent)">'.$status.'</span></div></div>';
						echo '<div><button class="btn-secondary" type="button" onclick="abrirDetalhes('.htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8').')">Ver</button></div>';
						echo '</li>';
					}
					echo '</ul>';
				} else {
					echo '<div style="color:var(--muted)">Nenhuma reserva realizada ainda</div>';
				}
				?>
			</div>

			<div style="background:var(--surface);padding:18px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06);min-height:120px;display:flex;flex-direction:column;justify-content:center;align-items:center">
				<h3 style="margin:0 0 8px">Ações rápidas</h3>
				<div style="display:flex;gap:10px">
					<a class="btn-primary" href="../reserva/reserva.php">Reservar Agora</a>
					<a class="btn-secondary" href="minhas_reservas.php">Ver Reservas</a>
				</div>
			</div>
		</section>

		<footer class="footer">© 2025 EasyRest</footer>
	</main>

	<div id="modalDetalhes" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:1000">
		<div style="background:#fff;padding:24px;border-radius:12px;max-width:520px;width:90%;box-shadow:0 10px 40px rgba(0,0,0,0.1)">
			<h2 style="margin:0 0 16px">Detalhes da Reserva</h2>
			<div id="detalhesConteudo" style="font-size:14px;color:#374151;line-height:1.5"></div>
			<div style="display:flex;gap:10px;justify-content:flex-end;margin-top:18px">
				<button class="btn-secondary" type="button" onclick="fecharDetalhes()">Fechar</button>
			</div>
		</div>
	</div>

	<script>
		function abrirDetalhes(reserva){
			if(!reserva) return;
			var data = reserva.data_reserva ? new Date(reserva.data_reserva).toLocaleDateString('pt-BR') : '';
			var valor = reserva.valor_reserva && parseFloat(reserva.valor_reserva)>0
				? 'R$ '+ parseFloat(reserva.valor_reserva).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2})
				: '-';
			var html = '';
			html += '<p><strong>ID da Reserva:</strong> #'+ (reserva.id_reserva || '') +'</p>';
			html += '<p><strong>Data:</strong> '+ (data || '-') +'</p>';
			html += '<p><strong>Horário:</strong> '+ (reserva.hora || reserva.horario || '-') +'</p>';
			html += '<p><strong>Mesa(s):</strong> '+ (reserva.mesas ? reserva.mesas : '-') +'</p>';
			html += '<p><strong>Pessoas:</strong> '+ (reserva.qtd_pessoas || '-') +'</p>';
			html += '<p><strong>Tipo:</strong> '+ (reserva.tipo_reserva || '-') +'</p>';
			html += '<p><strong>Status:</strong> '+ (reserva.statusReserva || '-') +'</p>';
			html += '<p><strong>Valor:</strong> '+ valor +'</p>';

			if (reserva.tipo_reserva && reserva.tipo_reserva.toLowerCase() === 'personalizada') {
				var x = new XMLHttpRequest();
				x.open('GET','get_reserva_itens.php?id='+encodeURIComponent(reserva.id_reserva),true);
				x.onreadystatechange = function(){
					if(this.readyState===4){
						try{
							var resp = JSON.parse(this.responseText||'[]');
							if (this.status===200 && Array.isArray(resp) && resp.length>0){
								html += '<div style="margin-top:12px"><h4 style="margin:0 0 6px">Pratos selecionados</h4><ul style="padding-left:18px;margin:0">';
								resp.forEach(function(item){
									var linha = (item.quantidade || '1') + 'x ' + (item.nome_item || '');
									if (item.preco) {
										linha += ' - R$ ' + parseFloat(item.preco).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2});
									}
									html += '<li>'+ linha +'</li>';
								});
								html += '</ul></div>';
							}
						} catch(_){}
						document.getElementById('detalhesConteudo').innerHTML = html;
						document.getElementById('modalDetalhes').style.display = 'flex';
					}
				};
				x.send();
			} else {
				document.getElementById('detalhesConteudo').innerHTML = html;
				document.getElementById('modalDetalhes').style.display = 'flex';
			}
		}
		function fecharDetalhes(){
			document.getElementById('modalDetalhes').style.display = 'none';
		}
	</script>

</body>

</html>
