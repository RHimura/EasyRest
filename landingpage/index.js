document.addEventListener('DOMContentLoaded', function () {

    const elementoDigitacao = document.getElementById('efeito-digitacao');

    if (elementoDigitacao) {
        const palavras = ["Experiências", "Sabores", "Momentos", "Encontros"];
        let indicePalavra = 0;
        let indiceCaractere = 0;
        let apagando = false;

        function digitar() {
            const palavraAtual = palavras[indicePalavra];
            let textoExibido = '';

            if (apagando) {
                textoExibido = palavraAtual.substring(0, indiceCaractere - 1);
                indiceCaractere--;
            } else {
                textoExibido = palavraAtual.substring(0, indiceCaractere + 1);
                indiceCaractere++;
            }

            elementoDigitacao.textContent = textoExibido;

            let velocidadeDigitacao = apagando ? 100 : 200;

            if (!apagando && indiceCaractere === palavraAtual.length) {
                velocidadeDigitacao = 2000;
                apagando = true;
            } else if (apagando && indiceCaractere === 0) {
                apagando = false;
                indicePalavra = (indicePalavra + 1) % palavras.length;
                velocidadeDigitacao = 500;
            }

            setTimeout(digitar, velocidadeDigitacao);
        }

        digitar();
    }


    const containerCarrossel = document.querySelector('.container-carrossel');

    if (containerCarrossel) {
        const containerSlides = document.querySelector('.slides-carrossel');
        const slides = document.querySelectorAll('.slide');
        const btnAnterior = document.querySelector('.btn-anterior');
        const btnProximo = document.querySelector('.btn-proximo');

        let indiceAtual = 0;
        const totalSlides = slides.length;

        function irParaSlide(indice) {
            if (indice < 0) {
                indiceAtual = totalSlides - 1;
            } else if (indice >= totalSlides) {
                indiceAtual = 0;
            } else {
                indiceAtual = indice;
            }
            containerSlides.style.transform = `translateX(-${indiceAtual * 100}%)`;
        }

        btnProximo.addEventListener('click', () => {
            irParaSlide(indiceAtual + 1);
        });

        btnAnterior.addEventListener('click', () => {
            irParaSlide(indiceAtual - 1);
        });

        setInterval(() => {
            irParaSlide(indiceAtual + 1);
        }, 7000);
    }

});