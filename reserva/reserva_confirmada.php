<?php
session_start();
$id = intval($_GET['id'] ?? 0);
include_once '../conexao.php';
$reserva = null;
if ($id) {
  $stmt = $conn->prepare('SELECT r.id_reserva, r.data_reserva, h.hora AS horario, r.qtd_pessoas, r.tipo_reserva, r.statusReserva, r.valor_reserva, u.nome FROM reserva r JOIN usuario u ON r.id_usuario = u.id_usuario JOIN horario_fixo h ON r.id_horario = h.id_horario WHERE r.id_reserva = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows) $reserva = $res->fetch_assoc();
  }

  $itens = [];
  if ($reserva) {
    $stmt2 = $conn->prepare('SELECT r.id_reserva_item, r.id_item, r.quantidade, c.nome_item, c.preco FROM reserva_itemcardapio r JOIN cardapio c ON r.id_item = c.id_item WHERE r.id_reserva = ?');
    $stmt2->bind_param('i', $id);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    if ($res2 && $res2->num_rows > 0) {
      while ($row = $res2->fetch_assoc()) $itens[] = $row;
    }
}
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Reserva Confirmada</title>
    <link rel="stylesheet" href="landingpage/index.css">
    <link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
  </head>
  <body>
    <?php if (isset($_GET['sucesso']) && $_GET['sucesso'] == '1'): ?>
    <div id="modal-sucesso" style="position:fixed;z-index:9999;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.35);display:flex;align-items:center;justify-content:center;">
      <div style="background:#fff;padding:32px 28px 24px 28px;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);max-width:350px;width:90%;text-align:center;position:relative;">
        <button onclick="document.getElementById('modal-sucesso').style.display='none'" style="position:absolute;top:12px;right:12px;background:none;border:none;font-size:1.5rem;cursor:pointer;color:#888;">&times;</button>
        <div style="font-size:2.5rem;color:#4caf50;margin-bottom:10px;">&#10003;</div>
        <h2 style="margin:0 0 10px 0;font-size:1.3rem;color:#222;">Reserva realizada com sucesso!</h2>
        <p style="color:#444;margin-bottom:18px;">Sua reserva foi registrada e está pendente de confirmação.</p>
        <button onclick="document.getElementById('modal-sucesso').style.display='none'" style="background:#1976d2;color:#fff;border:none;padding:10px 28px;border-radius:6px;font-size:1rem;cursor:pointer;">OK</button>
      </div>
    </div>
    <script>
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
          var m = document.getElementById('modal-sucesso');
          if (m) m.style.display = 'none';
        }
      });
    </script>
    <?php endif; ?>
    <main style="min-height:70vh;display:flex;align-items:center;justify-content:center;padding:40px">
      <div style="max-width:720px;width:100%;background:#fff;padding:28px;border-radius:12px;box-shadow:0 14px 50px rgba(10,20,40,0.08)">
        <?php if ($reserva): ?>
          <h1>Reserva confirmada ✅</h1>
          <p>Olá <strong><?php echo htmlspecialchars($reserva['nome']); ?></strong>, sua reserva foi criada com sucesso.</p>
          <ul>
            <li><strong>ID:</strong> <?php echo $reserva['id_reserva']; ?></li>
            <li><strong>Data:</strong> <?php echo date('d/m/Y', strtotime($reserva['data_reserva'])); ?></li>
            <li><strong>Horário:</strong> <?php echo htmlspecialchars($reserva['horario']); ?></li>
            <li><strong>Pessoas:</strong> <?php echo htmlspecialchars($reserva['qtd_pessoas']); ?></li>
            <li><strong>Tipo:</strong> <?php echo htmlspecialchars(ucfirst($reserva['tipo_reserva'])); ?></li>
            <li><strong>Status:</strong> <?php echo htmlspecialchars($reserva['statusReserva']); ?></li>
            <?php if ((float)$reserva['valor_reserva'] > 0): ?>
              <li><strong>Valor Total:</strong> R$ <?php echo number_format((float)$reserva['valor_reserva'], 2, ',', '.'); ?></li>
            <?php endif; ?>
          </ul>

          <?php if (!empty($itens)): ?>
            <h3>Itens selecionados</h3>
            <ul>
              <?php foreach($itens as $it): ?>
                <li><?php echo intval($it['quantidade']); ?> x <?php echo htmlspecialchars($it['nome_item']); ?> — R$ <?php echo number_format((float)$it['preco'],2,',','.'); ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          
          <div style="background:#f0f4f8;padding:16px;border-radius:8px;margin:18px 0">
            <h3 style="margin-top:0">Próximos Passos</h3>
            <?php if ($reserva['tipo_reserva'] === 'Personalizada' && (float)$reserva['valor_reserva'] > 0): ?>
              <p><strong>Pagamento de 50% Necessário</strong></p>
              <p>Para confirmar sua reserva personalizada, você precisa realizar o pagamento de 50% do valor total (R$ <?php echo number_format((float)$reserva['valor_reserva'] / 2, 2, ',', '.'); ?>) via PIX e enviar o comprovante.</p>
              <button class="btn-primary" onclick="abrirModalPagamento(<?php echo htmlspecialchars(json_encode($reserva)); ?>)">Ver Detalhes e PIX</button>
            <?php else: ?>
              <p>Sua reserva foi registrada com sucesso! Você receberá um e-mail de confirmação em breve.</p>
            <?php endif; ?>
          </div>
          
          <div style="margin-top:18px"><a class="btn-primary" href="../landingpage/index.php">Voltar à Home</a> <a class="btn-secondary" href="reserva.php">Nova reserva</a></div>
        <?php else: ?>
          <h1>Reserva não encontrada</h1>
          <p>Não foi possível localizar a reserva solicitada.</p>
          <a class="btn-secondary" href="reserva.php">Voltar</a>
        <?php endif; ?>
      </div>
    </main>

    <div id="modalPagamento" class="modal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center">
      <div class="modal-content" style="background:#fff;padding:24px;border-radius:12px;max-width:600px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,0.15);max-height:90vh;overflow-y:auto">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
          <h2 style="margin:0">Informações de Pagamento</h2>
          <button onclick="fecharModalPagamento()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#666">&times;</button>
        </div>

        <div id="modalPagamentoBody">
        </div>

        <div style="margin-top:20px;display:flex;gap:10px;justify-content:flex-end">
          <button class="btn-secondary" onclick="fecharModalPagamento()">Fechar</button>
        </div>
      </div>
    </div>

    <script>
      function abrirModalPagamento(reserva) {
        const pixKey = gerarPixAleatoria();
        const valorMeia = (parseFloat(reserva.valor_reserva) / 2).toLocaleString('pt-BR', {minimumFractionDigits:2,maximumFractionDigits:2});
        const valorTotal = parseFloat(reserva.valor_reserva).toLocaleString('pt-BR', {minimumFractionDigits:2,maximumFractionDigits:2});
        
        const html = `
          <div style="border-bottom:1px solid #eef4fb;padding-bottom:16px;margin-bottom:16px">
            <h3 style="margin-top:0;color:#1a3a52">Dados da Sua Reserva</h3>
            <p><strong>ID:</strong> #${reserva.id_reserva}</p>
            <p><strong>Data:</strong> ${new Date(reserva.data_reserva).toLocaleDateString('pt-BR')}</p>
            <p><strong>Horário:</strong> ${reserva.horario}</p>
            <p><strong>Tipo:</strong> ${reserva.tipo_reserva}</p>
            <p><strong>Valor Total:</strong> R$ ${valorTotal}</p>
          </div>

          <div style="background:#fff3cd;padding:12px;border-radius:8px;border-left:4px solid #ffc107;margin-bottom:16px">
            <strong>⚠️ Atenção:</strong> Você precisa pagar <strong>50% do valor</strong> para confirmar sua reserva personalizada.
          </div>

          <div style="background:#f0f4f8;padding:16px;border-radius:8px;margin-bottom:16px">
            <h4 style="margin-top:0">Pagamento via PIX</h4>
            <p style="font-size:14px;color:#555">Valor a ser pago agora:</p>
            <p style="font-size:24px;font-weight:bold;color:#2c5282;margin:8px 0">R$ ${valorMeia}</p>
            
            <div style="background:#fff;padding:12px;border-radius:6px;border:2px dashed #2196F3;margin:12px 0">
              <p style="margin:0;font-size:12px;color:#666;margin-bottom:4px">Chave PIX:</p>
              <code style="font-size:14px;font-weight:bold;color:#2196F3;word-break:break-all">${pixKey}</code>
            </div>
            
            <p style="font-size:12px;color:#999;margin-bottom:0">⚠️ Esta é uma chave fictícia para demonstração.</p>
          </div>

          <div style="background:#e8f5e9;padding:12px;border-radius:8px;border-left:4px solid #4caf50">
            <h4 style="margin-top:0">📋 Como proceder:</h4>
            <ol style="margin:8px 0;padding-left:20px;font-size:14px">
              <li>Copie a chave PIX acima</li>
              <li>Realize a transferência via seu banco (50% do valor)</li>
              <li>Envie o comprovante de pagamento por e-mail ou WhatsApp</li>
              <li>Após aprovação, o restante será cobrado no dia da reserva</li>
            </ol>
          </div>
        `;
        
        document.getElementById('modalPagamentoBody').innerHTML = html;
        document.getElementById('modalPagamento').style.display = 'flex';
      }

      function fecharModalPagamento() {
        document.getElementById('modalPagamento').style.display = 'none';
      }

      function gerarPixAleatoria() {
        const rand = (min, max) => Math.floor(Math.random() * (max - min + 1)) + min;
        const p1 = String(rand(100, 999));
        const p2 = String(rand(100, 999));
        const p3 = String(rand(100, 999));
        const p4 = String(rand(10, 99));
        return p1 + '.' + p2 + '.' + p3 + '-' + p4;
      }

      document.getElementById('modalPagamento').addEventListener('click', e => {
        if (e.target.id === 'modalPagamento') fecharModalPagamento();
      });
    </script>
  </body>
</html>
