<?php
session_start();

if (!isset($_SESSION['nome'])) {
	header('Location: ../login/login.php');
	exit;
}

include_once '../conexao.php';

$id = intval($_SESSION['id_usuario']);
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$nome = trim($_POST['nome'] ?? '');
	$telefone = trim($_POST['telefone'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$alergias = trim($_POST['lista_alergias'] ?? null);
	$senha = trim($_POST['senha'] ?? '');
	$cpf_raw = trim($_POST['cpf'] ?? '');
	$cpf = $cpf_raw;

	if ($nome && $email && $cpf && $telefone) {
		if ($senha) {
			$hash = password_hash($senha, PASSWORD_DEFAULT);
			$stmt = $conn->prepare("UPDATE usuario SET nome=?, cpf=?, telefone=?, email=?, lista_alergias=?, senha=? WHERE id_usuario=?");
			$stmt->bind_param('ssssssi', $nome, $cpf, $telefone, $email, $alergias, $hash, $id);
		} else {
			$stmt = $conn->prepare("UPDATE usuario SET nome=?, cpf=?, telefone=?, email=?, lista_alergias=? WHERE id_usuario=?");
			$stmt->bind_param('sssssi', $nome, $cpf, $telefone, $email, $alergias, $id);
		}
		if ($stmt->execute()) {
			$msg = 'Perfil atualizado com sucesso.';
			$_SESSION['nome'] = $nome;
		} else {
			$err = 'Erro ao salvar: ' . $conn->error;
		}
	} else {
		$err = 'Nome, CPF, telefone e email são obrigatórios.';
	}
}

$res = $conn->prepare("SELECT nome,cpf,telefone,email,lista_alergias FROM usuario WHERE id_usuario = ?");
$res->bind_param('i', $id);
$res->execute();
$r = $res->get_result();
$user = $r ? $r->fetch_assoc() : [];
$userCpfDisplay = '';
if (!empty($user['cpf'])) {
	$s = preg_replace('/\D/', '', $user['cpf']);
	if (strlen($s) === 11) {
		$userCpfDisplay = substr($s, 0, 3) . '.' . substr($s, 3, 3) . '.' . substr($s, 6, 3) . '-' . substr($s, 9, 2);
	} else {
		$userCpfDisplay = $user['cpf'];
	}
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width,initial-scale=1" />
	<title>Perfil</title>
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

	<main class="main">
		<header class="main-header">
			<h1>Editar Perfil</h1>
			<p>Atualize suas informações pessoais e senha.</p>
		</header>

		<section style="margin-top:18px">
			<div style="background:var(--surface);padding:24px;border-radius:12px;box-shadow:0 10px 30px rgba(10,20,40,0.06);max-width:600px">
				<?php if ($msg): ?>
					<div style="background:#e6f9e6;color:var(--success);padding:12px;border-radius:8px;margin-bottom:16px">
						<?php echo htmlspecialchars($msg); ?>
					</div>
				<?php endif; ?>
				<?php if ($err): ?>
					<div style="background:#ffe6e6;color:var(--danger);padding:12px;border-radius:8px;margin-bottom:16px">
						<?php echo htmlspecialchars($err); ?>
					</div>
				<?php endif; ?>
				
				<form method="post">
					<div style="margin-bottom:16px">
						<label style="display:block;margin-bottom:6px;font-weight:600">Nome</label>
						<input type="text" name="nome" value="<?php echo htmlspecialchars($user['nome'] ?? '') ?>" required style="width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px">
					</div>

					<div style="margin-bottom:16px">
						<label style="display:block;margin-bottom:6px;font-weight:600">CPF</label>
						<input type="text" name="cpf" id="cpf" value="<?php echo htmlspecialchars($userCpfDisplay); ?>" placeholder="000.000.000-00" required style="width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px" oninput="mask(this, cpfMask)">
					</div>

					<div style="margin-bottom:16px">
						<label style="display:block;margin-bottom:6px;font-weight:600">Telefone</label>
						<input type="text" name="telefone" id="telefone" value="<?php echo htmlspecialchars($user['telefone'] ?? '') ?>" required style="width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px" oninput="mask(this, telMask)">
					</div>

					<div style="margin-bottom:16px">
						<label style="display:block;margin-bottom:6px;font-weight:600">Email</label>
						<input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? '') ?>" required style="width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px">
					</div>

					<div style="margin-bottom:16px">
						<label style="display:block;margin-bottom:6px;font-weight:600">Alergias (separadas por vírgula)</label>
						<textarea name="lista_alergias" style="width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px;font-family:inherit;resize:vertical;min-height:80px"><?php echo htmlspecialchars($user['lista_alergias'] ?? '') ?></textarea>
					</div>

					<div style="margin-bottom:16px">
						<label style="display:block;margin-bottom:6px;font-weight:600">Nova Senha</label>
						<input type="password" name="senha" placeholder="Deixe em branco para manter a senha atual" style="width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px">
					</div>

					<div style="display:flex;gap:10px;justify-content:flex-end">
						<a class="btn-secondary" href="painel_cliente.php">Cancelar</a>
						<button class="btn-primary" type="submit">Salvar Alterações</button>
					</div>
				</form>
			</div>
		</section>

		<footer class="footer">© 2025 EasyRest</footer>
	</main>

	<script>
	function mask(el, func) {
		setTimeout(function() {
			el.value = func(el.value);
		}, 1);
	}
	function telMask(v) {
		v = v.replace(/\D/g, '');
		if (v.length > 10) {
			return v.replace(/^(\d{2})(\d{5})(\d{4}).*/, '($1) $2-$3');
		}
		return v.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
	}
	function cpfMask(v) {
		v = v.replace(/\D/g, '');
		v = v.replace(/^(\d{3})(\d{3})(\d{3})(\d{0,2}).*/, '$1.$2.$3-$4');
		return v;
	}
	</script>

	</body>

</html>
