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
	<title>Minhas Reservas</title>
	<link rel="stylesheet" href="style.css">
	<link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
</head>

<body class="admin-dashboard">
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

	<?php include_once '../conexao.php';
	
	$id = intval($_SESSION['id_usuario']);
	$sql = "SELECT r.id_reserva, r.data_reserva, h.hora AS horario, r.qtd_pessoas, r.tipo_reserva, r.statusReserva, r.valor_reserva, GROUP_CONCAT(m.numero) AS mesas, GROUP_CONCAT(DISTINCT p.descricao SEPARATOR ' | ') AS observacao FROM reserva r JOIN horario_fixo h ON r.id_horario = h.id_horario LEFT JOIN reserva_mesa rm ON r.id_reserva = rm.id_reserva LEFT JOIN mesa m ON rm.id_mesa = m.id_mesa LEFT JOIN preferencia p ON r.id_reserva = p.id_reserva AND p.tipo_preferencia = 'Observação' WHERE r.id_usuario = ? GROUP BY r.id_reserva ORDER BY r.id_reserva DESC";
	$stmt = $conn->prepare($sql);
	$stmt->bind_param('i', $id);
	$stmt->execute();
	$res = $stmt->get_result();
	?>
	
	<main class="main">
		<header class="main-header">
			<h1>Minhas Reservas</h1>
			<p>Gerencie e acompanhe todas as suas reservas.</p>
		</header>

		<section style="margin-top:18px">
			<div style="background:var(--surface);padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06)">
				<table style="width:100%; text-align:center;">
					<thead>
						<tr>
							<th>ID</th>
							<th>Data</th>
							<th>Horário</th>
							<th>Mesa(s)</th>
							<th>Pessoas</th>
							<th>Tipo</th>
							<th>Valor</th>
							<th>Status</th>
							<th>Detalhes</th>
							<th style="text-align:center;">Ações</th>
						</tr>
					</thead>
					<tbody>
						<?php if ($res && $res->num_rows>0): 
							while($r = $res->fetch_assoc()):
								$dt = new DateTime($r['data_reserva'] . ' ' . $r['horario']);
								$now = new DateTime();
								$diffHours = ($dt->getTimestamp() - $now->getTimestamp())/3600;
						?>
						<tr>
							<td><?php echo $r['id_reserva']; ?></td>
							<td><?php echo date('d/m/Y', strtotime($r['data_reserva'])); ?></td>
							<td><?php echo htmlspecialchars($r['horario']); ?></td>
							<td><?php echo $r['mesas'] ? htmlspecialchars($r['mesas']) : '-'; ?></td>
							<td><?php echo intval($r['qtd_pessoas']); ?></td>
							<td><?php echo htmlspecialchars($r['tipo_reserva']); ?></td>
							<td><?php echo (float)$r['valor_reserva']>0 ? 'R$ '.number_format($r['valor_reserva'],2,',','.') : '-'; ?></td>
							<td><?php echo htmlspecialchars($r['statusReserva']); ?></td>
							<td>
								<a class="btn-secondary" href="javascript:void(0)" onclick="abrirDetalhes(<?php echo htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8'); ?>)">Ver</a>
							</td>
							<td class="actions">
								<?php if ($r['statusReserva'] !== 'Cancelada'): ?>
									<?php if ($r['statusReserva'] !== 'Finalizada' && $r['statusReserva'] !== 'Em Andamento'): ?>
										<a class="btn-secondary" href="javascript:void(0)" onclick="abrirCancelar(<?php echo $r['id_reserva']; ?>, '<?php echo $r['tipo_reserva']; ?>', <?php echo $diffHours; ?>)">Cancelar</a>
									<?php else: ?>
										<span class="btn-secondary" style="opacity:.5;cursor:not-allowed">Cancelar</span>
									<?php endif; ?>
									<?php $isFinalizada = ($r['statusReserva'] === 'Finalizada'); ?>
									<a class="btn-secondary" href="javascript:void(0)" <?php if($isFinalizada): ?>onclick="abrirAvaliar(<?php echo $r['id_reserva']; ?>)"<?php else: ?>style="opacity:.5;cursor:not-allowed" aria-disabled="true"<?php endif; ?>>Avaliar</a>
								<?php else: ?>
									<span style="color:var(--muted)">—</span>
								<?php endif; ?>
							</td>
						</tr>
						<?php endwhile; 
						else: ?>
							<tr><td colspan="9" style="text-align:center;color:var(--muted)">Nenhuma reserva encontrada.</td></tr>
						<?php endif; ?>
					</tbody>
				</table>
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

	<div id="modalAvaliar" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:1000">
		<div style="background:#fff;padding:24px;border-radius:12px;max-width:500px;width:90%;box-shadow:0 10px 40px rgba(0,0,0,0.1)">
			<h2 style="margin:0 0 16px">Avaliar Reserva</h2>
			<form id="formAvaliar" onsubmit="return enviarAvaliacao(event)">
				<input type="hidden" name="id_reserva" id="aval_reserva">
				<div style="margin-bottom:16px">
					<label style="display:block;margin-bottom:6px;font-weight:600">Nota (1-5)</label>
					<input type="number" name="nota" id="aval_nota" min="1" max="5" required style="width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px">
				</div>
				<div style="margin-bottom:16px">
					<label style="display:block;margin-bottom:6px;font-weight:600">Comentário</label>
					<textarea name="comentario" id="aval_comentario" style="width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px;font-family:inherit;resize:vertical;min-height:80px"></textarea>
				</div>
				<div style="display:flex;gap:10px;justify-content:flex-end">
					<a class="btn-secondary" href="javascript:void(0)" onclick="fecharAvaliar()">Fechar</a>
					<button class="btn-primary" type="submit">Enviar</button>
				</div>
			</form>
		</div>
	</div>

		<div id="modalCancelar" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:1000">
			<div style="background:#fff;padding:24px;border-radius:12px;max-width:520px;width:90%;box-shadow:0 10px 40px rgba(0,0,0,0.1)">
				<h2 style="margin:0 0 8px">Confirmar Cancelamento</h2>
				<p id="cancelMsg" style="margin:0 0 16px;color:#6b7280"></p>
				<form id="formCancelar" onsubmit="return enviarCancelamento(event)">
					<input type="hidden" id="cancel_reserva" name="id">
					<div style="margin-bottom:14px">
						<label style="display:block;margin-bottom:6px;font-weight:600">Motivo (opcional)</label>
						<textarea id="cancel_motivo" name="motivo" style="width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px;font-family:inherit;resize:vertical;min-height:70px"></textarea>
					</div>
					<div style="display:flex;gap:10px;justify-content:flex-end">
						<a class="btn-secondary" href="javascript:void(0)" onclick="fecharCancelar()">Fechar</a>
						<button class="btn-primary" type="submit">Confirmar</button>
					</div>
				</form>
			</div>
		</div>

		<div id="modalFeedback" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:1100">
			<div style="background:#fff;padding:22px;border-radius:12px;max-width:420px;width:90%;box-shadow:0 10px 40px rgba(0,0,0,0.12);text-align:center">
				<div id="feedbackIcon" style="font-size:32px;margin-bottom:8px">✅</div>
				<h3 id="feedbackTitle" style="margin:0 0 8px">Reserva cancelada</h3>
				<p id="feedbackMsg" style="margin:0 0 16px;color:#6b7280">Sua reserva foi cancelada com sucesso.</p>
				<div style="display:flex;gap:10px;justify-content:center">
					<button class="btn-primary" type="button" onclick="fecharFeedback()">OK</button>
				</div>
			</div>
		</div>

	<script>
		function escapeHtml(text){
			var map = {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'};
			return String(text || '').replace(/[&<>"']/g, function(m){ return map[m]; });
		}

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
			if (reserva.observacao) {
				html += '<p><strong>Observação:</strong> '+ escapeHtml(reserva.observacao) +'</p>';
			}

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

			function abrirCancelar(id, tipo, diffHours){
				document.getElementById('cancel_reserva').value = id;
				let msg = 'Deseja cancelar a reserva?';
				if (tipo && tipo.toLowerCase() === 'personalizada' && diffHours <= 24) {
					msg = 'Reserva personalizada dentro de 24 horas — pagamento não será restituído.';
				}
				document.getElementById('cancelMsg').textContent = msg;
				document.getElementById('modalCancelar').style.display = 'flex';
			}
			function fecharCancelar(){
				document.getElementById('modalCancelar').style.display = 'none';
			}
			function enviarCancelamento(e){
				e.preventDefault();
				const params = new URLSearchParams(new FormData(document.getElementById('formCancelar'))).toString();
				const xhttp = new XMLHttpRequest();
				xhttp.open('POST', 'cancelar_reserva.php', true);
				xhttp.setRequestHeader('Content-type', 'application/x-www-form-urlencoded');
				xhttp.onreadystatechange = function(){
					if(this.readyState===4){
						try{
							const resp = JSON.parse(this.responseText||'{}');
							if(this.status===200 && resp && resp.success){
								fecharCancelar();
								mostrarFeedback(true,'Reserva cancelada','Sua reserva foi cancelada com sucesso.');
								setTimeout(function(){ location.reload(); }, 2500);
							} else {
								mostrarFeedback(false,'Erro ao cancelar', resp.error ? ('Erro: '+resp.error) : 'Não foi possível cancelar a reserva.');
							}
						}catch(_){
							mostrarFeedback(false,'Erro ao cancelar','Ocorreu um erro inesperado.');
						}
					}
				};
				xhttp.send(params);
				return false;
			}

		function mostrarFeedback(sucesso, titulo, mensagem){
			var icon = document.getElementById('feedbackIcon');
			document.getElementById('feedbackTitle').textContent = titulo || (sucesso ? 'Sucesso' : 'Erro');
			document.getElementById('feedbackMsg').textContent = mensagem || '';
			if (sucesso) {
				icon.textContent = '✅';
				icon.style.color = '#16a34a';
			} else {
				icon.textContent = '⚠️';
				icon.style.color = '#dc2626';
			}
			document.getElementById('modalFeedback').style.display = 'flex';
		}
		function fecharFeedback(){
			document.getElementById('modalFeedback').style.display = 'none';
		}

		function abrirAvaliar(id) { 
			document.getElementById('aval_reserva').value = id; 
			document.getElementById('aval_nota').value = '';
			document.getElementById('aval_comentario').value = '';
			const x = new XMLHttpRequest();
			x.open('GET','avaliar_reserva.php?id_reserva='+encodeURIComponent(id),true);
			x.onreadystatechange = function(){
				if(this.readyState===4){
					try{
						const resp = JSON.parse(this.responseText||'{}');
						if(this.status===200 && resp){
							if(resp.nota){ document.getElementById('aval_nota').value = resp.nota; }
							if(typeof resp.comentario === 'string'){ document.getElementById('aval_comentario').value = resp.comentario; }
						}
					}catch(_){/* ignore */}
					document.getElementById('modalAvaliar').style.display = 'flex';
				}
			};
			x.send(); 
		}
		
		function fecharAvaliar(){ 
			document.getElementById('modalAvaliar').style.display = 'none'; 
		}
		
		function enviarAvaliacao(e){ 
			e.preventDefault(); 
			const form = new FormData(document.getElementById('formAvaliar')); 
			const x = new XMLHttpRequest(); 
			x.open('POST','avaliar_reserva.php',true);
			x.setRequestHeader('Content-type','application/x-www-form-urlencoded');
			x.onreadystatechange = function(){ 
				if(this.readyState===4){ 
					try {
						const resp = JSON.parse(this.responseText||'{}');
						if(this.status===200 && resp && resp.success){ 
							fecharAvaliar(); 
							mostrarFeedback(true,'Avaliação enviada','Sua avaliação foi registrada com sucesso.');
							setTimeout(function(){ location.reload(); }, 2000);
						} else {
							mostrarFeedback(false,'Erro ao enviar', resp.error ? ('Erro: '+resp.error) : 'Não foi possível enviar sua avaliação.');
						}
					} catch(_) {
						mostrarFeedback(false,'Erro ao enviar','Ocorreu um erro inesperado ao enviar sua avaliação.');
					}
				} 
			}; 
			x.send(new URLSearchParams(form).toString()); 
			return false; 
		}
	</script>

</body>

</html>
