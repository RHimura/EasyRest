<?php
session_start();
if (!isset($_SESSION['nivelAcesso']) || !in_array($_SESSION['nivelAcesso'], [1, 2])) {
  header('Location: ../login/login.php');
  exit;
}
include_once '../conexao.php';

$filtro_nivel = isset($_GET['nivelAcesso']) ? intval($_GET['nivelAcesso']) : 0;
$sql = "SELECT id_usuario, nome, cpf, telefone, email, nivelAcesso, statusUser, data_criacao FROM usuario";
if ($filtro_nivel > 0) {
  $sql .= " WHERE nivelAcesso = $filtro_nivel";
}
$sql .= " ORDER BY id_usuario DESC";
$res = $conn->query($sql);
function displayCPF($val)
{
  $s = preg_replace('/\D/', '', $val);
  if (strlen($s) !== 11) return $val;
  return substr($s, 0, 3) . '.' . substr($s, 3, 3) . '.' . substr($s, 6, 3) . '-' . substr($s, 9, 2);
}
function displayTelefone($val)
{
  $s = preg_replace('/\D/', '', $val);
  if (strlen($s) == 11) return '(' . substr($s, 0, 2) . ') ' . substr($s, 2, 5) . '-' . substr($s, 7, 4);
  if (strlen($s) == 10) return '(' . substr($s, 0, 2) . ') ' . substr($s, 2, 4) . '-' . substr($s, 6, 4);
  return $val;
}
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Usuários</title>
  <link rel="stylesheet" href="style.css">
  <link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
</head>

<body class="admin-dashboard">
  <?php
  $erro = $_GET['erro'] ?? '';
  $msg = $_GET['msg'] ?? '';
  if (!empty($_GET['ok']) || $msg): ?>
    <div id="notice" style="position:fixed;top:20px;right:20px;z-index:9999;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:10px 14px;border-radius:8px;box-shadow:0 8px 24px rgba(2,6,23,0.08)">
      <?php
        if ($msg === 'criado') {
          echo 'Usuário criado com sucesso.';
        } elseif ($msg === 'atualizado') {
          echo 'Usuário atualizado com sucesso.';
        } elseif ($msg === 'ativado') {
          echo 'Usuário ativado com sucesso.';
        } elseif ($msg === 'inativado') {
          echo 'Usuário inativado com sucesso.';
        } else {
          echo 'Alteração salva.';
        }
      ?>
    </div>
    <script>
      setTimeout(function() {
        var n = document.getElementById('notice');
        if (n) n.style.display = 'none';
      }, 3000);
    </script>
  <?php elseif (!empty($_GET['err']) || $erro): ?>
    <div id="notice" style="position:fixed;top:20px;right:20px;z-index:9999;background:#fff1f2;border:1px solid #fecaca;color:#991b1b;padding:10px 14px;border-radius:8px;box-shadow:0 8px 24px rgba(2,6,23,0.08)">Erro ao salvar (<?php echo htmlspecialchars($_GET['err'] ?? $erro); ?>)</div>
    <script>
      setTimeout(function() {
        var n = document.getElementById('notice');
        if (n) n.style.display = 'none';
      }, 5000);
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
  </ul>
  </nav>
  </aside>
  <main class="main">
    <header class="main-header">
      <h1>Usuários</h1>
      <p>Gerencie os usuários</p>
      <section style="margin-bottom:18px;background:var(--surface);padding:12px 16px;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,0.06)">
        <form method="get" style="display:flex;gap:12px;align-items:center">
          <label for="nivelAcesso" style="font-weight:600">Filtrar por nível:</label>
          <select name="nivelAcesso" id="nivelAcesso" style="padding:8px 12px;border-radius:8px;border:1px solid #e6e9ee">
            <option value="0" <?php if (isset($_GET['nivelAcesso']) && intval($_GET['nivelAcesso']) == 0) echo 'selected'; ?>>Todos</option>
            <option value="1" <?php if (isset($_GET['nivelAcesso']) && intval($_GET['nivelAcesso']) == 1) echo 'selected'; ?>>Administrador</option>
            <option value="2" <?php if (isset($_GET['nivelAcesso']) && intval($_GET['nivelAcesso']) == 2) echo 'selected'; ?>>Gerente</option>
            <option value="3" <?php if (isset($_GET['nivelAcesso']) && intval($_GET['nivelAcesso']) == 3) echo 'selected'; ?>>Cliente</option>
          </select>
          <button class="btn-primary" type="submit">Filtrar</button>
          <?php if (isset($_GET['nivelAcesso']) && intval($_GET['nivelAcesso']) > 0): ?>
            <a class="btn-primary" href="usuarios.php">Limpar</a>
          <?php endif; ?>
        </form>
      </section>
    </header>

    <section style="margin-top:18px">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
        <div style="font-weight:600">Usuários cadastrados</div>
        <?php if ($_SESSION['nivelAcesso'] == 1): ?>
          <div><a class="btn-primary" href="usuarios_create.php">+ Novo Usuário</a></div>
        <?php endif; ?>
      </div>

      <table style="width:100%;border-collapse:collapse;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 6px 18px rgba(0,0,0,0.06);text-align:center">
        <thead style="background:#f7fafc;color:#334155;text-align:center">
          <tr>
            <th style="padding:10px 14px">ID</th>
            <th>Nome</th>
            <th>CPF</th>
            <th>Email</th>
            <th>Telefone</th>
            <th>Nível</th>
            <th>Status</th>
            <th style="text-align:center;padding-right:12px">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($res && $res->num_rows > 0): ?>
            <?php while ($u = $res->fetch_assoc()): ?>
              <tr style="border-top:1px solid #eef2f7">
                <td style="padding:10px 14px;vertical-align:middle"><?php echo $u['id_usuario']; ?></td>
                <td style="vertical-align:middle"><?php echo htmlspecialchars($u['nome']); ?></td>
                <td style="vertical-align:middle"><?php echo htmlspecialchars(displayCPF($u['cpf'])); ?></td>
                <td style="vertical-align:middle"><?php echo htmlspecialchars($u['email']); ?></td>
                <td style="vertical-align:middle"><?php echo htmlspecialchars(displayTelefone($u['telefone'])); ?></td>
                <td style="vertical-align:middle"><?php echo htmlspecialchars($u['nivelAcesso']); ?></td>
                <td style="vertical-align:middle"><?php echo htmlspecialchars($u['statusUser']); ?></td>
                <td style="text-align:right;padding:10px 14px;vertical-align:middle">
                  <div class="actions">
                    <?php if ($_SESSION['nivelAcesso'] == 1): ?>
                      <a class="btn-icon" title="Editar" href="usuarios_edit.php?id=<?php echo $u['id_usuario']; ?>"><i class="fa-solid fa-pen-to-square"></i></a>
                      <?php if ($u['statusUser'] === 'ativo'): ?>
                        <a class="btn-icon danger" title="Inativar" href="usuarios_toggle.php?id=<?php echo $u['id_usuario']; ?>"><i class="fa-solid fa-user-slash"></i></a>
                      <?php else: ?>
                        <a class="btn-icon success" title="Ativar" href="usuarios_toggle.php?id=<?php echo $u['id_usuario']; ?>"><i class="fa-solid fa-user-check"></i></a>
                      <?php endif; ?>
                    <?php else: ?>
                      <?php
                      $isAdminTarget = (intval($u['nivelAcesso']) === 1);
                      ?>
                      <?php if (!$isAdminTarget): ?>
                        <a class="btn-icon" title="Editar" href="usuarios_edit.php?id=<?php echo $u['id_usuario']; ?>"><i class="fa-solid fa-pen-to-square"></i></a>
                        <?php if ($u['statusUser'] === 'ativo'): ?>
                          <a class="btn-icon danger" title="Inativar" href="usuarios_toggle.php?id=<?php echo $u['id_usuario']; ?>"><i class="fa-solid fa-user-slash"></i></a>
                        <?php else: ?>
                          <a class="btn-icon success" title="Ativar" href="usuarios_toggle.php?id=<?php echo $u['id_usuario']; ?>"><i class="fa-solid fa-user-check"></i></a>
                        <?php endif; ?>
                      <?php else: ?>
                        —
                      <?php endif; ?>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="8" style="padding:18px;color:#8892a6">Nenhum usuário encontrado.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>

    <footer class="footer">&copy; 2025 EasyRest</footer>
  </main>
</body>

</html>