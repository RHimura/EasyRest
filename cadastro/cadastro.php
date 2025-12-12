<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro</title>
    <link rel="stylesheet" href="cadastro.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>

<body class="pagina-cadastro">

    <div class="container-fundo"></div>

    <main class="container-cadastro">
        <?php
        $erro = $_GET['erro'] ?? '';
        $msg = $_GET['msg'] ?? '';
        if ($erro || $msg) {
            $texto = '';
            if ($erro === 'campos_obrigatorios') $texto = 'Por favor, preencha todos os campos obrigatórios.';
            elseif ($erro === 'email_existente') $texto = 'Este e-mail já está cadastrado.';
            elseif ($erro === 'cpf_existente') $texto = 'Este CPF já está cadastrado.';
            elseif ($erro === 'cadastro_falhou') $texto = 'Erro ao cadastrar. Tente novamente.';
            elseif ($msg === 'cadastro_sucesso') $texto = 'Cadastro realizado com sucesso! Faça login.';
            if ($texto) {
                echo '<div style="background:#FFE8E8;color:#8B0000;padding:12px;border-radius:8px;margin-bottom:16px;text-align:center">' . htmlspecialchars($texto) . '</div>';
            }
        }
        ?>
        <div class="caixa-cadastro">
            <a href="../landingpage/index.php" class="logo">EasyRest</a>
            <h2>Crie sua Conta</h2>

            <form action="validaCadastro.php" method="POST">
                <div class="grupo-input">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" name="nome" id="nome" placeholder="Nome completo" required>
                </div>

                <div class="grupo-input">
                    <i class="fa-solid fa-id-card"></i>
                    <input type="text" name="cpf" id="cpf" placeholder="CPF" required>
                </div>

                <div class="grupo-input">
                    <i class="fa-solid fa-phone"></i>
                    <input type="text" name="telefone" id="telefone" placeholder="Telefone" required>
                </div>

                <div class="grupo-input">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" name="email" id="email" placeholder="Seu e-mail" required>
                </div>

                <div class="grupo-input">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="senha" id="senha" placeholder="Crie uma senha" required>
                </div>

                <div class="grupo-input">
                    <i class="fa-solid fa-circle-question"></i>
                    <select name="pergunta_secreta" id="pergunta_secreta" required>
                        <option value="" disabled selected>Selecione uma pergunta secreta</option>
                        <option value="Qual o nome do seu primeiro animal de estimação?">Qual o nome do seu primeiro animal de estimação?</option>
                        <option value="Em que cidade você nasceu?">Em que cidade você nasceu?</option>
                        <option value="Qual o nome da sua escola primária?">Qual o nome da sua escola primária?</option>
                        <option value="Qual a profissão da sua mãe?">Qual a profissão da sua mãe?</option>
                    </select>
                </div>

                <div class="grupo-input">
                    <i class="fa-solid fa-key"></i>
                    <input type="text" name="resposta_secreta" id="resposta_secreta" placeholder="Resposta secreta" required>
                </div>

                <button type="submit" class="btn-primario">Cadastrar</button>
            </form>


            <p class="link-login">
                Já tem uma conta? <a href="../login/login.php">Faça login</a>
            </p>
        </div>
    </main>
    <script>
        const cpfInput = document.getElementById('cpf');
        if (cpfInput) {
            cpfInput.addEventListener('input', function () {
                let v = this.value.replace(/\D/g, '');
                if (v.length > 11) v = v.slice(0, 11);
                if (v.length >= 9) this.value = v.replace(/(\d{3})(\d{3})(\d{3})(\d{0,2})/, (m, a, b, c, d) => `${a}.${b}.${c}${d ? '-' + d : ''}`);
                else if (v.length >= 6) this.value = v.replace(/(\d{3})(\d{0,3})(\d{0,3})/, (m, a, b, c) => `${a}.${b}${c ? '.' + c : ''}`);
                else if (v.length >= 3) this.value = v.replace(/(\d{0,3})(\d{0,3})/, (m, a, b) => `${a}${b ? '.' + b : ''}`);
                else this.value = v;
            });
        }

        const telInput = document.getElementById('telefone');
        if (telInput) {
            telInput.addEventListener('input', function () {
                let v = this.value.replace(/\D/g, '');
                if (v.length > 11) v = v.slice(0, 11);
                if (v.length >= 11) {
                    this.value = v.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
                } else if (v.length >= 10) {
                    this.value = v.replace(/(\d{2})(\d{4})(\d{4})/, '($1) $2-$3');
                } else if (v.length >= 2) {
                    this.value = v.replace(/(\d{0,2})(\d{0,5})(\d{0,4})/, (m, a, b, c) => `(${a}) ${b}${c ? '-' + c : ''}`);
                } else {
                    this.value = v;
                }
            });
        }
    </script>
</body>

</html>