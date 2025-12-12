<?php
session_start();
$pixKey = bin2hex(random_bytes(4));
$voltarPainelHref = '../usuario/painel_cliente.php';
if (isset($_SESSION['nivelAcesso'])) {
    if ((int)$_SESSION['nivelAcesso'] === 1) {
        $voltarPainelHref = '../administrador/painel_admin.php';
    } elseif ((int)$_SESSION['nivelAcesso'] === 2) {
        $voltarPainelHref = '../gerente/painel_gerente.php';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar</title>
    <link rel="stylesheet" href="reserva.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>

<body class="pagina-reserva">

    <div class="container-fundo"></div>

    <main class="container-reserva">
        <div class="caixa-reserva">
            <a href="landingpage/index.php" class="logo">EasyRest</a>
            <h2>Sua Mesa para Novas Experiências</h2>

            <form id="formulario-reserva" action="reserva_submit.php" method="post">
                <div class="passo-formulario ativo" id="passo1">
                    <h3>1. Qual o tipo de reserva?</h3>
                    <div class="opcoes-tipo-reserva">
                        <button type="button" class="btn-tipo-reserva" data-tipo="comum">
                            <i class="fa-solid fa-user"></i>
                            <div>
                                <strong>Simples</strong>
                                <small>Reserva de mesa tradicional.</small>
                            </div>
                        </button>
                        <button type="button" class="btn-tipo-reserva" data-tipo="personalizada">
                            <i class="fa-solid fa-pen-to-square"></i>
                            <div>
                                <strong>Personalizada</strong>
                                <small>Escolha pratos com antecedência.</small>
                            </div>
                        </button>
                        <input type="hidden" name="tipo_reserva" id="tipo_reserva" value="" />
                    </div>
                    <div class="nav-extra">
                        <a href="<?php echo htmlspecialchars($voltarPainelHref); ?>" class="btn-voltar-painel">Voltar ao Painel</a>
                        <button type="button" class="btn-proximo">Próximo Passo</button>
                    </div>
                </div>

                <div class="passo-formulario" id="passo2">
                    <h3>2. Detalhes da Reserva</h3>
                    <div class="grupo-input">
                        <label for="data-reserva">Data da Reserva</label>
                        <input type="date" id="data-reserva" name="data_reserva" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="grupo-input">
                        <label for="horario-reserva">Horário</label>
                        <select id="horario-reserva" name="horario" required style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 8px;">
                            <option value="" disabled selected>Selecione um horário...</option>
                        </select>
                    </div>
                    <div class="grupo-input">
                        <label for="qtd-pessoas">Número de Pessoas</label>
                        <input type="number" id="qtd-pessoas" name="qtd_pessoas" min="1" max="20" placeholder="2" required onchange="validarDisponibilidade()">
                    </div>
                    <div class="grupo-input" id="mesasContainer" style="display:none">
                        <label for="mesa-reserva">Mesa Disponível</label>
                        <select id="mesa-reserva" name="mesa_id" style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 8px;">
                            <option value="" disabled selected>Selecione uma mesa...</option>
                        </select>
                        <small style="color:#666;margin-top:4px;display:block">Mostrando mesas com capacidade para o número de pessoas selecionado</small>
                    </div>
                    <div id="validacaoMsg" style="margin-bottom:10px;display:none;padding:10px;border-radius:6px;font-size:13px"></div>
                    
                    <div id="boxValorTotal" style="display:none;margin-top:20px;padding:15px;background:#f1faee;border-left:4px solid #0f72ac;border-radius:8px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;">
                            <span style="font-weight:600;color:#1D3557;">Valor Estimado:</span>
                            <span id="valorTotalDisplay" style="font-size:1.5rem;font-weight:700;color:#0f72ac;">R$ 0,00</span>
                        </div>
                        <small style="color:#666;display:block;margin-top:8px;">R$ 100,00 por pessoa (taxa de reserva)</small>
                    </div>
                    
                    <div class="botoes-navegacao">
                        <button type="button" class="btn-voltar">Voltar</button>
                        <button type="button" class="btn-proximo">Próximo Passo</button>
                    </div>
                </div>

                <div class="passo-formulario" id="passo3">
                    <h3>3. Personalize sua Experiência</h3>
                    <div id="secao-cardapio">
                        <h4>Selecione seus pratos e bebidas</h4>
                        <?php
                        include_once '../conexao.php';

                        $cats_query = $conn->query("SELECT DISTINCT tipo FROM cardapio WHERE disponivel = 1 ORDER BY CASE WHEN tipo = 'Bebidas' THEN 1 WHEN tipo = 'Entradas' THEN 2 WHEN tipo = 'Principal' THEN 3 WHEN tipo = 'Sobremesa' THEN 4 ELSE 5 END");
                        $categories = [];
                        if ($cats_query) {
                            while ($c = $cats_query->fetch_assoc()) {
                                $categories[] = $c['tipo'];
                            }
                        }

                        if (!empty($categories)) {
                            echo '<div class="categorias-filtro">';
                            foreach ($categories as $index => $cat) {
                                $activeClass = ($index === 0) ? 'ativo' : '';
                                echo '<button type="button" class="btn-filtro-categoria ' . $activeClass . '" data-categoria="' . htmlspecialchars($cat) . '">' . ucfirst(htmlspecialchars($cat)) . '</button>';
                            }
                            echo '</div>';
                        }

                        $items = $conn->query("SELECT id_item, nome_item, descricao, preco, tipo, disponivel FROM cardapio WHERE disponivel = 1 ORDER BY tipo, nome_item");
                        if ($items && $items->num_rows > 0) {
                            while ($row = $items->fetch_assoc()) {
                                $id = (int)$row['id_item'];
                                $price = number_format((float)$row['preco'], 2, ',', '.');
                                $priceRaw = (float)$row['preco'];
                        ?>
                                <div class="item-cardapio" data-id="<?php echo $id; ?>" data-preco="<?php echo $priceRaw; ?>" data-categoria="<?php echo htmlspecialchars($row['tipo']); ?>">
                                    <div class="info-item">
                                        <strong><?php echo htmlspecialchars($row['nome_item']); ?></strong>
                                        <small><?php echo htmlspecialchars($row['descricao']); ?></small>
                                        <span>R$ <?php echo $price; ?></span>
                                    </div>
                                    <div class="quantidade-item">
                                        <button type="button" class="btn-qtd">-</button>
                                        <input type="number" name="items[<?php echo $id; ?>]" value="0" min="0">
                                        <button type="button" class="btn-qtd">+</button>
                                    </div>
                                </div>
                        <?php
                            }
                        } else {
                            echo '<div class="muted">Nenhum item disponível no cardápio no momento.</div>';
                        }
                        ?>
                    </div>
                    <div class="grupo-input">
                        <label for="preferencias">Preferências ou Restrições Alimentares</label>
                        <textarea id="preferencias" name="preferencias" placeholder="Ex: Sem glúten, etc."></textarea>
                    </div>
                    
                    <div id="boxValorTotalPasso3" style="margin-top:20px;padding:15px;background:#f1faee;border-left:4px solid #0f72ac;border-radius:8px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                            <span style="font-weight:600;color:#1D3557;">Valor da Reserva:</span>
                            <span id="valorReservaPasso3" style="font-size:1.2rem;font-weight:700;color:#0f72ac;">R$ 0,00</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:8px 0;border-top:1px solid #ddd;">
                            <span style="color:#666;">Itens do Cardápio:</span>
                            <span id="valorItensPasso3" style="font-weight:600;color:#1D3557;">R$ 0,00</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:8px 0;border-top:1px solid #ddd;font-size:1.1rem;">
                            <span style="font-weight:700;color:#1D3557;">Total:</span>
                            <span id="valorTotalPasso3" style="font-weight:700;color:#0f72ac;font-size:1.3rem;">R$ 0,00</span>
                        </div>
                    </div>
                    
                    <div class="botoes-navegacao">
                        <button type="button" class="btn-voltar">Voltar</button>
                        <button type="button" class="btn-proximo">Ver Resumo</button>
                    </div>
                </div>

                <div class="passo-formulario" id="passo4">
                    <h3>4. Confirme sua Reserva</h3>
                    <div id="resumo-reserva">
                    </div>
                    <div class="botoes-navegacao">
                        <button type="button" class="btn-voltar">Voltar</button>
                        <button type="submit" class="btn-primario">Confirmar Reserva</button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <script>
        const EASYREST_PIX_KEY = '<?php echo $pixKey; ?>';
    </script>
    <script src="reserva.js"></script>
</body>

</html>