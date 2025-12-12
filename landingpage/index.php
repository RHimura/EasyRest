<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EasyRest</title>
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="shortcut icon" href="../img/easyrest logo.png" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>

<body>

    <header class="barra-navegacao">
        <div class="container">
            <a href="#" class="logo">EasyRest</a>
            <nav>
                <a href="#experiencia">Experiência</a>
                <a href="#diferenciais">Serviços</a>
                <a href="#sobre">Sobre Nós</a>
                <a href="../login/login.php" class="btn-secundario">Login</a>
                <a href="../cadastro/cadastro.php" class="btn-primario-nav">Cadastrar</a>
            </nav>
        </div>
    </header>

    <section class="secao-principal">
        <div class="sobreposicao-principal"></div>
        <div class="container conteudo-principal">
            <h1>Sua mesa para novas...</h1>
            <h2 class="container-digitacao"><span id="efeito-digitacao"></span><span class="cursor">|</span></h2>
            <p>A experiência gastronômica perfeita, personalizada por você.</p>
            <a href="#experiencia" class="btn-primario btn-grande">Comece Agora</a>
        </div>
    </section>

    <main>
        <section id="experiencia" class="secao-experiencia">
            <div class="container">
                <h2>Uma experiência única em 3 passos</h2>
                <div class="container-passos">
                    <div class="passo">
                        <div class="circulo-icone"><i class="fa-solid fa-compass"></i></div>
                        <h3>1. Reserve sua Mesa</h3>
                        <p>Escolha a data, horário e número de pessoas de forma simples e rápida para garantir seu
                            lugar.</p>
                    </div>
                    <div class="passo">
                        <div class="circulo-icone"><i class="fa-solid fa-pen-to-square"></i></div>
                        <h3>2. Personalize seu Menu</h3>
                        <p>Nosso diferencial: escolha e personalize seus pratos e bebidas antes de chegar, garantindo
                            uma experiência perfeita.</p>
                    </div>
                    <div class="passo">
                        <div class="circulo-icone"><i class="fa-solid fa-utensils"></i></div>
                        <h3>3. Apenas Aproveite</h3>
                        <p>Com tudo organizado, sua única preocupação será desfrutar de um momento delicioso e um
                            atendimento ágil.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="diferenciais" class="secao-diferenciais">
            <div class="container">
                <h2>Nossos Diferenciais</h2>
                <div class="grade-diferenciais">
                    <div class="cartao-diferencial">
                        <div class="diferencial-icone">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>
                        <h3>Reserva Rápida e Inteligente</h3>
                        <p>Garanta sua mesa em segundos, sem complicações. Planeje seu
                            momento especial com total praticidade.</p>
                    </div>
                    <div class="cartao-diferencial">
                        <div class="diferencial-icone">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </div>
                        <h3>Personalize Sua Experiência</h3>
                        <p>Escolha sua noite com antecedência. Informe sobre restrições alimentares ou
                            preferências especiais e deixamos tudo preparado para sua chegada.</p>
                    </div>
                    <div class="cartao-diferencial">
                        <div class="diferencial-icone">
                            <i class="fa-solid fa-stopwatch"></i>
                        </div>
                        <h3>Atendimento Ágil e Exclusivo</h3>
                        <p>Com seu pedido pré-definido, nossa cozinha se adianta e sua espera diminui. Você aproveita
                            mais o seu tempo e tem uma experiência fluida e agradável.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="avaliacoes" class="secao-avaliacoes">
            <div class="container">
                <h2>O que nossos clientes dizem</h2>
                <div class="container-carrossel">
                    <div class="slides-carrossel">
                        <div class="slide">
                            <div class="estrelas"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i
                                    class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i
                                    class="fa-solid fa-star"></i></div>
                            <blockquote>"A possibilidade de escolher o cardápio na hora da reserva é genial! Chegamos no
                                restaurante e tudo já estava organizado."</blockquote>
                            <p class="autor">- Mariana F.</p>
                        </div>
                        <div class="slide">
                            <div class="estrelas"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i
                                    class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i
                                    class="fa-solid fa-star"></i></div>
                            <blockquote>"Melhor experiência que tive em um restaurante em anos. O sistema EasyRest é
                                muito fácil de usar e o ambiente é super aconchegante."</blockquote>
                            <p class="autor">- Ricardo Alves</p>
                        </div>
                        <div class="slide">
                            <div class="estrelas"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i
                                    class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i
                                    class="fa-solid fa-star-half-stroke"></i></div>
                            <blockquote>"Comida excelente e o fato de não ter que esperar para o pedido ser preparado
                                fez toda a diferença. Adoramos a praticidade."</blockquote>
                            <p class="autor">- Família Oliveira</p>
                        </div>
                    </div>
                    <button class="btn-carrossel btn-anterior"><i class="fa-solid fa-chevron-left"></i></button>
                    <button class="btn-carrossel btn-proximo"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
            </div>
        </section>

        <section id="sobre" class="secao-sobre-nos">
            <div class="container">
                <div class="conteudo-sobre">
                    <div class="texto-sobre">
                        <h2>Nossa Paixão é Servir Bem</h2>
                        <p>O EasyRest nasceu do desejo de unir tecnologia e agilidade para criar experiências
                            memoráveis. Acreditamos que cada refeição é uma oportunidade de celebrar.</p>
                        <p>Nossa equipe é dedicada a oferecer não apenas reservas, mas um serviço que
                            antecipa suas necessidades.</p>
                    </div>
                    <div class="imagem-sobre">
                        <img src="https://images.unsplash.com/photo-1552566626-52f8b828add9?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w1NDAzODV8MHwxfGFsbHx8fHx8fHx8fDE3MjU4Nzk5MjB8&lib=rb-4.0.3&q=80&w=1080"
                            alt="Interior do restaurante EasyRest">
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="rodape">
        <div class="container">
            <p>&copy; 2025 Sistema EasyRest. Todos os direitos reservados.</p>
            <div class="links-sociais">
                <a href="#"><i class="fa-brands fa-instagram"></i></a>
                <a href="#"><i class="fa-brands fa-facebook"></i></a>
                <a href="#"><i class="fa-brands fa-whatsapp"></i></a>
            </div>
        </div>
    </footer>

    <script src="index.js"></script>
</body>

</html>