<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
  header('Location: ../login/login.php');
  exit;
}
if (!isset($_GET['id'])) {
  header('Location: usuarios.php');
  exit;
}
include_once '../conexao.php';
$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT id_usuario, nome, cpf, telefone, email, nivelAcesso, statusUser FROM usuario WHERE id_usuario = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows == 0) {
  header('Location: usuarios.php');
  exit;
}
$user = $res->fetch_assoc();
if ($_SESSION['nivelAcesso'] == 2 && intval($user['nivelAcesso']) === 1) {
  header('Location: usuarios.php');
  exit;
}
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Editar Usuário</title>
  <link rel="stylesheet" href="style.css">
  <link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
</head>

<body class="admin-dashboard">
  <aside class="sidebar">
    <div class="brand"><a href="../landingpage/index.php">EasyRest</a></div>
    <nav>
      <ul>
        <li><a href="usuarios.php">Voltar</a></li>
        <li class="danger"><a href="../login/logout.php">Sair</a></li>
      </ul>
    </nav>
  </aside>
  <main class="main">
    <header class="main-header">
      <h1>Editar Usuário</h1>
      <p>Atualize os campos do usuário selecionado.</p>
    </header>
    <?php
    $erro = $_GET['erro'] ?? '';
    $msg = $_GET['msg'] ?? '';
    if ($erro || $msg) {
      $texto = '';
      if ($erro === 'gerente_nao_promove_admin') $texto = 'Gerente não pode promover para Administrador.';
      elseif ($erro === 'gerente_nao_edita_admin') $texto = 'Gerente não pode editar Administrador.';
      elseif ($erro === 'email_invalido') $texto = 'E-mail inválido.';
      elseif ($erro === 'email_duplicado') $texto = 'Esse e-mail já está em uso por outro usuário.';
      elseif ($erro === 'cpf_duplicado') $texto = 'Esse CPF já está em uso por outro usuário.';
      elseif ($erro === 'atualizacao_falhou') $texto = 'Erro ao atualizar. Tente novamente.';
      elseif ($msg === 'atualizado') $texto = 'Usuário atualizado com sucesso.';
      if ($texto) echo '<div style="background:#FFE8E8;color:#8B0000;padding:12px;border-radius:8px;margin:10px 0">' . htmlspecialchars($texto) . '</div>';
    }
    ?>
    <section style="margin-top:18px">
      <form action="usuarios_save.php" method="post" style="max-width:720px;background:#fff;padding:18px;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,0.06)">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id_usuario" value="<?php echo $user['id_usuario']; ?>">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
          <input name="nome" required value="<?php echo htmlspecialchars($user['nome']); ?>" placeholder="Nome completo" />
          <input name="cpf" required value="<?php echo htmlspecialchars($user['cpf']); ?>" placeholder="CPF" />
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
          <input name="telefone" required value="<?php echo htmlspecialchars($user['telefone']); ?>" placeholder="Telefone" />
          <input name="email" type="email" required value="<?php echo htmlspecialchars($user['email']); ?>" placeholder="E-mail" />
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
          <input name="senha" type="password" placeholder="Nova senha (deixe vazio para não alterar)" />
          <select name="nivelAcesso">
            <option value="3" <?php if ($user['nivelAcesso'] == 3) echo 'selected'; ?>>Cliente (3)</option>
            <option value="2" <?php if ($user['nivelAcesso'] == 2) echo 'selected'; ?>>Gerente (2)</option>
            <?php if ($_SESSION['nivelAcesso'] == 1): ?>
              <option value="1" <?php if ($user['nivelAcesso'] == 1) echo 'selected'; ?>>Administrador (1)</option>
            <?php endif; ?>
          </select>
        </div>
        <div style="display:flex;gap:10px">
          <button class="btn-primary" type="submit">Atualizar</button>
          <a href="usuarios.php" class="btn-secondary">Cancelar</a>
        </div>
      </form>
    </section>

    <script>
      function formatCPFVal(v) {
        const s = v.replace(/\D/g, '');
        if (s.length <= 3) return s;
        if (s.length <= 6) return s.replace(/(\d{3})(\d+)/, '$1.$2');
        if (s.length <= 9) return s.replace(/(\d{3})(\d{3})(\d+)/, '$1.$2.$3');
        return s.replace(/(\d{3})(\d{3})(\d{3})(\d{0,2}).*/, '$1.$2.$3-$4');
      }

      function formatTelVal(v) {
        const s = v.replace(/\D/g, '');
        if (s.length <= 2) return s;
        if (s.length <= 6) return '(' + s.slice(0, 2) + ') ' + s.slice(2);
        if (s.length <= 10) return '(' + s.slice(0, 2) + ') ' + s.slice(2, 6) + '-' + s.slice(6);
        return '(' + s.slice(0, 2) + ') ' + s.slice(2, 7) + '-' + s.slice(7, 11);
      }
      document.addEventListener('DOMContentLoaded', () => {
        const cpf = document.querySelector('input[name="cpf"]');
        const tel = document.querySelector('input[name="telefone"]');
        if (cpf) {
          cpf.value = formatCPFVal(cpf.value);
          cpf.addEventListener('input', e => {
            e.target.value = formatCPFVal(e.target.value);
          });
        }
        if (tel) {
          tel.value = formatTelVal(tel.value);
          tel.addEventListener('input', e => {
            e.target.value = formatTelVal(e.target.value);
          });
        }
      });
    </script>
    </section>
  </main>
</body>

</html>