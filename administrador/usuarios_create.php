<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
  header('Location: ../login/login.php');
  exit;
}
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Novo Usuário</title>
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
      <h1>Novo Usuário</h1>
      <p>Crie um novo usuário</p>
    </header>
    <?php
    $erro = $_GET['erro'] ?? '';
    $msg = $_GET['msg'] ?? '';
    if ($erro || $msg) {
      $texto = '';
      if ($erro === 'gerente_nao_cria_admin') $texto = 'Gerente não pode criar Administrador.';
      elseif ($erro === 'email_invalido') $texto = 'E-mail inválido.';
      elseif ($erro === 'email_duplicado') $texto = 'Esse e-mail já está em uso.';
      elseif ($erro === 'cpf_duplicado') $texto = 'Esse CPF já está cadastrado.';
      elseif ($erro === 'cadastro_falhou') $texto = 'Erro ao cadastrar. Tente novamente.';
      elseif ($msg === 'criado') $texto = 'Usuário criado com sucesso.';
      if ($texto) echo '<div style="background:#FFE8E8;color:#8B0000;padding:12px;border-radius:8px;margin:10px 0">' . htmlspecialchars($texto) . '</div>';
    }
    ?>
    <section style="margin-top:18px">
      <form action="usuarios_save.php" method="post" style="max-width:720px;background:#fff;padding:18px;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,0.06)">
        <input type="hidden" name="action" value="create">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
          <input name="nome" required placeholder="Nome completo" />
          <input name="cpf" required placeholder="CPF" />
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
          <input name="telefone" required placeholder="Telefone" />
          <input name="email" type="email" required placeholder="E-mail" />
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
          <input name="senha" type="password" required placeholder="Senha (texto simples por enquanto)" />
          <select name="nivelAcesso">
            <option value="3">Cliente (3)</option>
            <option value="2">Gerente (2)</option>
            <option value="1">Administrador (1)</option>
          </select>
        </div>
        <div style="display:flex;gap:10px">
          <button class="btn-primary" type="submit">Salvar</button>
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