<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</head>

<body class="pagina-login">
        <?php
        $showMessage = false;
        $messageType = 'info';
        $messageText = '';
        if (!empty($_GET['inativo'])) {
            $showMessage = true;
            $messageType = 'danger';
            $messageText = 'Conta inativa: sua conta está inativa e não pode acessar o sistema no momento. Entre em contato via <strong>easyrest@gmail.com</strong>.';
        } elseif (!empty($_GET['error']) && $_GET['error'] === 'credentials') {
            $showMessage = true;
            $messageType = 'danger';
            $messageText = 'E-mail ou senha incorretos. Verifique e tente novamente.';
        } elseif (!empty($_GET['error']) && $_GET['error'] === 'captcha') {
            $showMessage = true;
            $messageType = 'danger';
            $messageText = 'Verificação de segurança falhou. Por favor, marque a caixa "Não sou um robô" e tente novamente.';
        } elseif (!empty($_GET['msg']) && $_GET['msg'] === 'cadastro_sucesso') {
            $showMessage = true;
            $messageType = 'success';
            $messageText = 'Cadastro realizado com sucesso! Agora é só fazer login.';
        }
        ?>
    <div class="container-fundo"></div>

    <main class="container-login">
        <div class="caixa-login">
            <a href="../landingpage/index.php" class="logo">EasyRest</a>
            <h2>Acesse sua Conta</h2>

            <?php if ($showMessage): ?>
                <div style="margin-bottom:12px;padding:12px;border-radius:8px;background:<?php echo $messageType==='danger' ? '#fff1f2' : '#e6f9e6'; ?>;border:1px solid <?php echo $messageType==='danger' ? '#fecaca' : '#a7f3d0'; ?>;color:<?php echo $messageType==='danger' ? '#991b1b' : '#065f46'; ?>">
                    <?php echo $messageText; ?>
                </div>
            <?php endif; ?>

            <form action="validaLogin.php" method="POST">
                <div class="grupo-input">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" name="email" id="email" placeholder="Seu e-mail" required>
                </div>

                <div class="grupo-input">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="senha" id="senha" placeholder="Sua senha" required>
                </div>

                <div class="opcoes-formulario">
                    <div class="lembrar-me">
                        <input type="checkbox" id="lembrar">
                        <label for="lembrar">Lembrar-me</label>
                    </div>
                    <a href="#" class="esqueceu-senha" onclick="abrirRecuperacaoSenha(event)">Esqueceu a senha?</a>
                </div>

                <div class="g-recaptcha" data-sitekey="SUAKEYAQUI" style="margin-bottom: 16px;"></div>

                <button type="submit" class="btn-primario">Entrar</button>
            </form>

            <p class="link-cadastro">
                Não tem uma conta? <a href="../cadastro/cadastro.php">Cadastre-se</a>
            </p>
        </div>
    </main>

    <div id="modal-recuperacao" class="modal-recuperacao" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.65);align-items:center;justify-content:center;z-index:50;">
        <div class="modal-conteudo" style="background:#fff;border-radius:16px;padding:24px;max-width:420px;width:90%;box-shadow:0 20px 40px rgba(15,23,42,0.35);position:relative;">
            <button type="button" onclick="fecharRecuperacaoSenha()" style="position:absolute;top:12px;right:14px;border:none;background:transparent;font-size:18px;cursor:pointer;color:#64748b;">&times;</button>
            <h3 style="margin-top:0;margin-bottom:12px;font-size:20px;color:#0f172a;">Recuperar senha</h3>
            <p style="margin:0 0 16px 0;font-size:14px;color:#6b7280;">Informe seus dados e responda à pergunta secreta para redefinir sua senha.</p>
            <form id="form-recuperacao" onsubmit="enviarRecuperacaoSenha(event)">
                <div class="grupo-input">
                    <i class="fa-solid fa-id-card"></i>
                    <input type="text" name="cpf" id="rec_cpf" placeholder="CPF" required>
                </div>
                <div class="grupo-input">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" name="email" id="rec_email" placeholder="E-mail" required>
                </div>
                <div class="grupo-input">
                    <i class="fa-solid fa-circle-question"></i>
                    <select name="pergunta_secreta" id="rec_pergunta" required>
                        <option value="" disabled selected>Selecione sua pergunta secreta</option>
                        <option value="Qual o nome do seu primeiro animal de estimação?">Qual o nome do seu primeiro animal de estimação?</option>
                        <option value="Em que cidade você nasceu?">Em que cidade você nasceu?</option>
                        <option value="Qual o nome da sua escola primária?">Qual o nome da sua escola primária?</option>
                        <option value="Qual a profissão da sua mãe?">Qual a profissão da sua mãe?</option>
                    </select>
                </div>
                <div class="grupo-input">
                    <i class="fa-solid fa-key"></i>
                    <input type="text" name="resposta_secreta" id="rec_resposta" placeholder="Resposta secreta" required>
                </div>
                <div class="grupo-input">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="nova_senha" id="rec_nova_senha" placeholder="Nova senha" required>
                </div>
                <button type="submit" class="btn-primario" style="width:100%;margin-top:8px;">Redefinir senha</button>
            </form>
            <div id="recuperacao-mensagem" style="margin-top:12px;font-size:14px;display:none;"></div>
        </div>
    </div>

    <script>
        (function () {
            const cpfInput = document.getElementById('rec_cpf');
            if (!cpfInput) return;
            cpfInput.addEventListener('input', function () {
                let v = this.value.replace(/\D/g, '');
                if (v.length > 11) v = v.slice(0, 11);
                if (v.length >= 9) this.value = v.replace(/(\d{3})(\d{3})(\d{3})(\d{0,2})/, (m, a, b, c, d) => `${a}.${b}.${c}${d ? '-' + d : ''}`);
                else if (v.length >= 6) this.value = v.replace(/(\d{3})(\d{0,3})(\d{0,3})/, (m, a, b, c) => `${a}.${b}${c ? '.' + c : ''}`);
                else if (v.length >= 3) this.value = v.replace(/(\d{0,3})(\d{0,3})/, (m, a, b) => `${a}${b ? '.' + b : ''}`);
                else this.value = v;
            });
        })();

        function abrirRecuperacaoSenha(e) {
            if (e) e.preventDefault();
            const modal = document.getElementById('modal-recuperacao');
            if (modal) modal.style.display = 'flex';
        }

        function fecharRecuperacaoSenha() {
            const modal = document.getElementById('modal-recuperacao');
            if (modal) modal.style.display = 'none';
        }

        function enviarRecuperacaoSenha(e) {
            e.preventDefault();
            const form = document.getElementById('form-recuperacao');
            const msgBox = document.getElementById('recuperacao-mensagem');
            const formData = new FormData(form);

            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'recuperar_senha.php', true);
            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4) {
                    let tipo = 'erro';
                    let texto = 'Erro ao processar solicitação. Tente novamente.';
                    try {
                        const resp = JSON.parse(xhr.responseText);
                        tipo = resp.status || 'erro';
                        texto = resp.mensagem || texto;
                    } catch (e) {}

                    if (msgBox) {
                        msgBox.style.display = 'block';
                        msgBox.style.padding = '10px 12px';
                        msgBox.style.borderRadius = '8px';
                        if (tipo === 'sucesso') {
                            msgBox.style.background = '#e6f9e6';
                            msgBox.style.color = '#065f46';
                            msgBox.style.border = '1px solid #a7f3d0';
                            form.reset();
                        } else {
                            msgBox.style.background = '#fff1f2';
                            msgBox.style.color = '#991b1b';
                            msgBox.style.border = '1px solid #fecaca';
                        }
                        msgBox.innerHTML = texto;
                    }
                }
            };
            xhr.send(formData);
        }
    </script>

</body>

</html>