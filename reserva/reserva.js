document.addEventListener('DOMContentLoaded', function () {
    function showModalMessage(text, title = 'Atenção') {
        const backdrop = document.createElement('div');
        backdrop.style.position = 'fixed';
        backdrop.style.inset = '0';
        backdrop.style.background = 'rgba(0,0,0,0.5)';
        backdrop.style.display = 'flex';
        backdrop.style.alignItems = 'center';
        backdrop.style.justifyContent = 'center';
        backdrop.style.zIndex = '10000';

        const card = document.createElement('div');
        card.style.background = '#fff';
        card.style.borderRadius = '12px';
        card.style.padding = '20px';
        card.style.maxWidth = '440px';
        card.style.width = '92%';
        card.style.boxShadow = '0 12px 30px rgba(0,0,0,0.2)';
        card.style.textAlign = 'center';

        const h = document.createElement('h3');
        h.textContent = title;
        h.style.margin = '0 0 8px';
        h.style.color = '#0f72ac';

        const p = document.createElement('p');
        p.textContent = text;
        p.style.margin = '0 0 16px';
        p.style.color = '#334155';

        const ok = document.createElement('button');
        ok.textContent = 'Ok';
        ok.style.background = '#0f72ac';
        ok.style.color = '#fff';
        ok.style.border = 'none';
        ok.style.borderRadius = '8px';
        ok.style.padding = '10px 16px';
        ok.style.fontWeight = '600';
        ok.style.cursor = 'pointer';
        ok.addEventListener('click', function(){ document.body.removeChild(backdrop); });

        card.appendChild(h);
        card.appendChild(p);
        card.appendChild(ok);
        backdrop.appendChild(card);
        backdrop.addEventListener('click', function(e){ if (e.target === backdrop) document.body.removeChild(backdrop); });
        document.body.appendChild(backdrop);
    }
    let horariosFixos = [];
    let debounceTimer = null;
    let xhrRequests = [];
    
    function carregarHorariosFixos(callback) {
        const xhr = new XMLHttpRequest();
        xhr.open('GET', 'horario_fixo.php', true);
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4 && xhr.status === 200) {
                try {
                    horariosFixos = JSON.parse(xhr.responseText);
                    atualizarSelectHorarios();
                    if (callback) callback();
                } catch (e) { console.error('Erro ao carregar horários:', e); }
            }
        };
        xhr.send();
    }

    function atualizarSelectHorarios(disponiveis = []) {
        const selectHorario = document.getElementById('horario-reserva');
        if (!selectHorario) return;
        const horarioSelecionado = selectHorario.value;
        selectHorario.innerHTML = '<option value="" disabled>Selecione um horário...</option>';
        horariosFixos.forEach(h => {
            const opt = document.createElement('option');
            opt.value = h.hora_formatada;
            if (disponiveis.length === 0 || disponiveis.includes(h.hora_formatada)) {
                opt.textContent = h.hora_formatada;
            } else {
                opt.textContent = h.hora_formatada + ' (Indisponível)';
                opt.disabled = true;
                opt.style.color = '#c62828';
            }
            if (horarioSelecionado === h.hora_formatada) opt.selected = true;
            selectHorario.appendChild(opt);
        });
    }

    function cancelarRequisicoesAnteriores() {
        xhrRequests.forEach(xhr => {
            if (xhr.readyState !== 4) {
                xhr.abort();
            }
        });
        xhrRequests = [];
    }

    function atualizarHorariosDisponiveis() {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }
        
        debounceTimer = setTimeout(() => {
            const data = document.getElementById('data-reserva').value;
            const pessoas = document.getElementById('qtd-pessoas').value;
            
            if (!data || !pessoas) {
                atualizarSelectHorarios();
                return;
            }
            
            cancelarRequisicoesAnteriores();
            
            let horariosDisponiveis = [];
            let count = 0;
            if (horariosFixos.length === 0) return;
            
            horariosFixos.forEach(h => {
                const xhr = new XMLHttpRequest();
                xhrRequests.push(xhr);
                xhr.open('GET', 'validar_disponibilidade.php?data=' + encodeURIComponent(data) + '&horario=' + encodeURIComponent(h.hora_formatada) + '&pessoas=' + pessoas, true);
                xhr.onreadystatechange = function () {
                    if (xhr.readyState === 4 && xhr.status === 200) {
                        try {
                            const mesas = JSON.parse(xhr.responseText);
                            if (mesas.length > 0) horariosDisponiveis.push(h.hora_formatada);
                        } catch (e) { }
                        count++;
                        if (count === horariosFixos.length) {
                            atualizarSelectHorarios(horariosDisponiveis);
                            filtrarHorariosPassados();
                        }
                    }
                };
                xhr.send();
            });
        }, 500);
    }

    setTimeout(filtrarHorariosPassados, 100);
    function filtrarHorariosPassados() {
        const dataInput = document.getElementById('data-reserva');
        const horarioSelect = document.getElementById('horario-reserva');
        if (!dataInput || !horarioSelect) return;
        const dataSelecionada = dataInput.value;
        const agora = new Date();
        const ano = agora.getFullYear();
        const mes = String(agora.getMonth() + 1).padStart(2, '0');
        const dia = String(agora.getDate()).padStart(2, '0');
        const dataHoje = `${ano}-${mes}-${dia}`;
        for (let i = 0; i < horarioSelect.options.length; i++) {
            const opt = horarioSelect.options[i];
            if (!opt.value) continue;
            if (dataSelecionada === dataHoje) {
                const [h, m] = opt.value.split(':');
                const dataHoraOpt = new Date(ano, mes - 1, dia, parseInt(h, 10), parseInt(m, 10), 0, 0);
                if (dataHoraOpt <= agora) {
                    opt.disabled = true;
                    opt.style.color = '#bbb';
                } else {
                    opt.disabled = false;
                    opt.style.color = '';
                }
            } else {
                opt.disabled = false;
                opt.style.color = '';
            }
        }
    }

    const formulario = document.getElementById('formulario-reserva');
    const passos = Array.from(formulario.querySelectorAll('.passo-formulario'));
    const botoesProximo = formulario.querySelectorAll('.btn-proximo');
    const botoesVoltar = formulario.querySelectorAll('.btn-voltar');

    let passoAtual = 0;
    let tipoReservaSelecionado = '';

    function mostrarPasso(indice) {
        passos.forEach((passo, i) => {
            passo.classList.toggle('ativo', i === indice);
        });
    }

    let validacaoTimer = null;
    
    window.validarDisponibilidade = function () {
        if (validacaoTimer) {
            clearTimeout(validacaoTimer);
        }
        
        validacaoTimer = setTimeout(() => {
            const data = document.getElementById('data-reserva').value;
            const horario = document.getElementById('horario-reserva').value;
            const pessoas = document.getElementById('qtd-pessoas').value;
            const mesasContainer = document.getElementById('mesasContainer');
            const validacaoMsg = document.getElementById('validacaoMsg');
            const boxValorTotal = document.getElementById('boxValorTotal');

            if (!data || !horario || !pessoas) {
                mesasContainer.style.display = 'none';
                validacaoMsg.style.display = 'none';
                return;
            }

            const selectHorario = document.getElementById('horario-reserva');
            const opcaoHorario = selectHorario.options[selectHorario.selectedIndex];

            const xhr = new XMLHttpRequest();
            xhr.open('GET', 'validar_disponibilidade.php?data=' + encodeURIComponent(data) + '&horario=' + encodeURIComponent(horario) + '&pessoas=' + pessoas, true);
            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4) {
                    if (xhr.status === 200) {
                        if (!xhr.responseText || xhr.responseText.trim() === '') {
                            console.error('Resposta vazia do servidor');
                            mesasContainer.style.display = 'none';
                            validacaoMsg.style.display = 'block';
                            validacaoMsg.textContent = '✗ Erro ao buscar mesas disponíveis';
                            validacaoMsg.style.background = '#ffebee';
                            validacaoMsg.style.color = '#c62828';
                            validacaoMsg.style.borderLeft = '4px solid #f44336';
                            return;
                        }
                        
                        try {
                            const mesas = JSON.parse(xhr.responseText);
                            
                            if (mesas.error) {
                                console.error('Erro retornado:', mesas.error);
                                mesasContainer.style.display = 'none';
                                validacaoMsg.style.display = 'block';
                                validacaoMsg.textContent = '✗ ' + mesas.error;
                                validacaoMsg.style.background = '#ffebee';
                                validacaoMsg.style.color = '#c62828';
                                validacaoMsg.style.borderLeft = '4px solid #f44336';
                                return;
                            }
                            
                            if (mesas.length > 0) {
                                const selectMesa = document.getElementById('mesa-reserva');
                                selectMesa.innerHTML = '<option value="" disabled selected>Selecione uma mesa...</option>';
                                mesas.forEach(mesa => {
                                const option = document.createElement('option');
                                option.value = mesa.id_mesa;
                                option.textContent = 'Mesa ' + mesa.numero + ' (' + mesa.capacidade + ' pessoas) - ' + mesa.localizacao;
                                selectMesa.appendChild(option);
                            });
                            mesasContainer.style.display = 'block';
                            validacaoMsg.style.display = 'block';
                            validacaoMsg.textContent = '✓ Encontradas ' + mesas.length + ' mesa(s) disponível(eis)';
                            validacaoMsg.style.background = '#e8f5e9';
                            validacaoMsg.style.color = '#2e7d32';
                            validacaoMsg.style.borderLeft = '4px solid #4caf50';

                            atualizarValorTotal();
                        } else {
                            mesasContainer.style.display = 'none';
                            validacaoMsg.style.display = 'block';
                            validacaoMsg.textContent = '✗ Nenhuma mesa disponível para este horário e quantidade de pessoas';
                            validacaoMsg.style.background = '#ffebee';
                            validacaoMsg.style.color = '#c62828';
                            validacaoMsg.style.borderLeft = '4px solid #f44336';
                            if (boxValorTotal) boxValorTotal.style.display = 'none';
                        }
                    } catch (e) {
                        console.error('Erro ao processar resposta:', e);
                        console.error('Resposta recebida:', xhr.responseText);
                        mesasContainer.style.display = 'none';
                        validacaoMsg.style.display = 'block';
                        validacaoMsg.textContent = '✗ Erro ao processar dados do servidor';
                        validacaoMsg.style.background = '#ffebee';
                        validacaoMsg.style.color = '#c62828';
                        validacaoMsg.style.borderLeft = '4px solid #f44336';
                        if (boxValorTotal) boxValorTotal.style.display = 'none';
                    }
                } else {
                    console.error('Erro HTTP:', xhr.status, xhr.statusText);
                    console.error('Resposta:', xhr.responseText);
                }
            }
        };
        xhr.send();
        }, 400);
    };

    function atualizarValorTotal() {
        const pessoas = parseInt(document.getElementById('qtd-pessoas').value) || 0;
        const valorPorPessoa = 100.00;
        const valorReserva = pessoas * valorPorPessoa;

        const boxValorTotal = document.getElementById('boxValorTotal');
        const valorTotalDisplay = document.getElementById('valorTotalDisplay');

        if (boxValorTotal && valorTotalDisplay && pessoas > 0) {
            valorTotalDisplay.textContent = 'R$ ' + valorReserva.toFixed(2).replace('.', ',');
            boxValorTotal.style.display = 'block';
        }
    }

    function calcularValorItens() {
        let totalItens = 0;
        const itensCardapio = document.querySelectorAll('.item-cardapio');

        itensCardapio.forEach(item => {
            const preco = parseFloat(item.dataset.preco) || 0;
            const inputQtd = item.querySelector('.quantidade-item input');
            const qtd = parseInt(inputQtd.value) || 0;
            totalItens += preco * qtd;
        });

        return totalItens;
    }

    function atualizarValoresPasso3() {
        const valorReservaPasso3 = document.getElementById('valorReservaPasso3');
        const valorItensPasso3 = document.getElementById('valorItensPasso3');
        const valorTotalPasso3 = document.getElementById('valorTotalPasso3');

        if (!valorReservaPasso3 || !valorItensPasso3 || !valorTotalPasso3) {
            return;
        }

        const pessoas = parseInt(document.getElementById('qtd-pessoas').value) || 0;
        const valorPorPessoa = 100.00;
        const valorReserva = pessoas * valorPorPessoa;
        const valorItens = calcularValorItens();
        const valorTotal = valorReserva + valorItens;

        valorReservaPasso3.textContent = 'R$ ' + valorReserva.toFixed(2).replace('.', ',');
        valorItensPasso3.textContent = 'R$ ' + valorItens.toFixed(2).replace('.', ',');
        valorTotalPasso3.textContent = 'R$ ' + valorTotal.toFixed(2).replace('.', ',');
    }

    const botoesTipoReserva = document.querySelectorAll('#passo1 .btn-tipo-reserva');
    botoesTipoReserva.forEach(botao => {
        botao.addEventListener('click', () => {
            botoesTipoReserva.forEach(b => b.classList.remove('selecionado'));
            botao.classList.add('selecionado');
            tipoReservaSelecionado = botao.dataset.tipo;
            const tipoInput = document.getElementById('tipo_reserva');
            if (tipoInput) tipoInput.value = tipoReservaSelecionado;
        });
    });

    botoesProximo.forEach(botao => {
        botao.addEventListener('click', () => {

            if (passoAtual === 0) {
                if (!tipoReservaSelecionado) {
                    showModalMessage('Por favor, selecione um tipo de reserva para continuar.');
                    return;
                }
                passoAtual++;
                mostrarPasso(passoAtual);
            }

            else if (passoAtual === 1) {
                if (!validarPassoDetalhes()) return;

                const mesaSelecionada = document.getElementById('mesa-reserva').value;
                if (!mesaSelecionada) {
                    showModalMessage('Por favor, selecione uma mesa disponível.');
                    return;
                }

                if (tipoReservaSelecionado === 'personalizada') {
                    passoAtual++;
                    mostrarPasso(passoAtual);
                    setTimeout(() => atualizarValoresPasso3(), 100);
                } else {
                    passoAtual = 3;
                    gerarResumo();
                    mostrarPasso(passoAtual);
                }
            }

            else if (passoAtual === 2) {
                passoAtual++;
                gerarResumo();
                mostrarPasso(passoAtual);
            }
        });
    });

    botoesVoltar.forEach(botao => {
        botao.addEventListener('click', () => {
            if (passoAtual === 3 && tipoReservaSelecionado !== 'personalizada') {
                passoAtual = 1;
            } else if (passoAtual > 0) {
                passoAtual--;
            }
            mostrarPasso(passoAtual);
        });
    });

    function validarPassoDetalhes() {
        const dataInput = formulario.querySelector('#data-reserva');
        const horarioSelect = formulario.querySelector('#horario-reserva');
        const pessoasInput = formulario.querySelector('#qtd-pessoas');

        if (!dataInput.value || !horarioSelect.value || !pessoasInput.value) {
            alert('Por favor, preencha a data, o horário e o número de pessoas.');
            return false;
        }

        const hoje = new Date();
        hoje.setHours(0, 0, 0, 0);

        const [ano, mes, dia] = dataInput.value.split('-').map(Number);
        const dataSelecionada = new Date(ano, mes - 1, dia);

        if (dataSelecionada < hoje) {
            alert('A data da reserva não pode ser no passado.');
            return false;
        }

        const agora = new Date();
        const [hora, minuto] = horarioSelect.value.split(':').map(Number);
        const dataHoraReserva = new Date(ano, mes - 1, dia, hora, minuto);

        if (dataHoraReserva < agora) {
            alert('Este horário já passou. Por favor, escolha um horário futuro.');
            return false;
        }

        return true;
    }

    const containerCardapio = document.getElementById('secao-cardapio');
    if (containerCardapio) {
        containerCardapio.addEventListener('click', function (e) {
            if (e.target.classList.contains('btn-qtd')) {
                const divQtd = e.target.parentElement;
                const input = divQtd.querySelector('input');
                let valorAtual = parseInt(input.value);

                if (e.target.innerText === '+') {
                    input.value = valorAtual + 1;
                } else if (e.target.innerText === '-') {
                    if (valorAtual > 0) {
                        input.value = valorAtual - 1;
                    }
                }

                atualizarValoresPasso3();
            }
        });
    }

    function gerarResumo() {
        const resumoContainer = document.getElementById('resumo-reserva');

        const valorData = formulario.querySelector('#data-reserva').value;
        const [ano, mes, dia] = valorData.split('-').map(Number);
        const dataObj = new Date(ano, mes - 1, dia);
        const dataFormatada = dataObj.toLocaleDateString('pt-BR');

        const horario = formulario.querySelector('#horario-reserva').value;
        const pessoas = formulario.querySelector('#qtd-pessoas').value;
        const preferencias = formulario.querySelector('#preferencias').value;
        const mesaSelect = document.getElementById('mesa-reserva');
        const mesaSelecionada = mesaSelect.options[mesaSelect.selectedIndex].text;

        let nomeTipo = (tipoReservaSelecionado === 'personalizada') ? 'Reserva Personalizada' : 'Reserva Simples';

        const numPessoas = parseInt(pessoas) || 0;
        const valorPorPessoa = 100.00;
        const valorReserva = numPessoas * valorPorPessoa;
        const valorItens = calcularValorItens();
        const valorTotal = valorReserva + valorItens;

        let htmlResumo = `
            <p><strong>Tipo:</strong> ${nomeTipo}</p>
            <p><strong>Data:</strong> ${dataFormatada}</p>
            <p><strong>Horário:</strong> ${horario}</p>
            <p><strong>Mesa:</strong> ${mesaSelecionada}</p>
            <p><strong>Pessoas:</strong> ${pessoas}</p>
        `;

        if (preferencias.trim() !== '') {
            htmlResumo += `<p><strong>Observações:</strong> ${preferencias}</p>`;
        }

        if (tipoReservaSelecionado === 'personalizada') {
            htmlResumo += `<hr style="margin: 10px 0; border: 0; border-top: 1px solid #ccc;">`;
            htmlResumo += `<strong>Itens do Cardápio:</strong><ul style="margin-top:5px;">`;

            let encontrouItem = false;
            const itensCardapio = document.querySelectorAll('.item-cardapio');

            itensCardapio.forEach(item => {
                const nome = item.querySelector('.info-item strong').innerText;
                const preco = parseFloat(item.dataset.preco) || 0;
                const inputQtd = item.querySelector('.quantidade-item input');
                const qtd = parseInt(inputQtd.value);

                if (qtd > 0) {
                    const subtotal = preco * qtd;
                    htmlResumo += `<li>${qtd}x ${nome} - R$ ${subtotal.toFixed(2).replace('.', ',')}</li>`;
                    encontrouItem = true;
                }
            });

            if (!encontrouItem) {
                htmlResumo += `<li>Nenhum item selecionado.</li>`;
            }
            htmlResumo += `</ul>`;

            htmlResumo += `<hr style="margin: 10px 0; border: 0; border-top: 1px solid #ccc;">`;
            htmlResumo += `<div style="margin-top:15px;">`;
            htmlResumo += `<p style="display:flex;justify-content:space-between;"><span>Reserva (${pessoas} pessoas):</span><strong>R$ ${valorReserva.toFixed(2).replace('.', ',')}</strong></p>`;
            htmlResumo += `<p style="display:flex;justify-content:space-between;"><span>Itens do Cardápio:</span><strong>R$ ${valorItens.toFixed(2).replace('.', ',')}</strong></p>`;
            htmlResumo += `<hr style="margin: 8px 0; border: 0; border-top: 2px solid #0f72ac;">`;
            htmlResumo += `<p style="display:flex;justify-content:space-between;font-size:1.2rem;"><span style="font-weight:700;">Total:</span><strong style="color:#0f72ac;font-size:1.4rem;">R$ ${valorTotal.toFixed(2).replace('.', ',')}</strong></p>`;
            htmlResumo += `</div>`;
        } else {
            htmlResumo += `<hr style="margin: 10px 0; border: 0; border-top: 1px solid #ccc;">`;
            htmlResumo += `<div style="margin-top:15px;">`;
            htmlResumo += `<p style="display:flex;justify-content:space-between;"><span>Reserva (${pessoas} pessoas):</span><strong>R$ ${valorReserva.toFixed(2).replace('.', ',')}</strong></p>`;
            htmlResumo += `<hr style="margin: 8px 0; border: 0; border-top: 2px solid #0f72ac;">`;
            htmlResumo += `<p style="display:flex;justify-content:space-between;font-size:1.2rem;"><span style="font-weight:700;">Total:</span><strong style="color:#0f72ac;font-size:1.4rem;">R$ ${valorTotal.toFixed(2).replace('.', ',')}</strong></p>`;
            htmlResumo += `</div>`;
        }

        if (tipoReservaSelecionado === 'personalizada') {
            const valorEntrada = (valorTotal / 2);
            const pixKey = window.EASYREST_PIX_KEY || 'pix@easyrest.com';
            const contatoWhatsapp = '(51) 99269-1409';
            htmlResumo += `<p class="aviso-pagamento">Para confirmar a reserva, pague 50% (R$ ${valorEntrada.toFixed(2).replace('.', ',')}) via Pix (<strong>${pixKey}</strong>) e envie o comprovante para ${contatoWhatsapp}.</p>`;
        }

        resumoContainer.innerHTML = htmlResumo;
    }

    mostrarPasso(passoAtual);

    const botoesCategoria = document.querySelectorAll('.btn-filtro-categoria');
    const itensCardapio = document.querySelectorAll('.item-cardapio');

    function filtrarPorCategoria(categoria) {
        itensCardapio.forEach(item => {
            if (!categoria) {
                item.style.display = 'flex';
                return;
            }
            if ((item.dataset.categoria || '').toLowerCase() === categoria.toLowerCase()) {
                item.style.display = 'flex';
            } else {
                item.style.display = 'none';
            }
        });
    }

    botoesCategoria.forEach(botao => {
        botao.addEventListener('click', () => {
            botoesCategoria.forEach(b => b.classList.remove('ativo'));
            botao.classList.add('ativo');
            const categoria = botao.dataset.categoria;
            filtrarPorCategoria(categoria);
            atualizarValoresPasso3();
        });
    });

    if (botoesCategoria.length > 0) {
        let inicial = botoesCategoria[0];
        botoesCategoria.forEach(b => { if (b.classList.contains('ativo')) inicial = b; });
        filtrarPorCategoria(inicial.dataset.categoria);
    }

    const dataInput = document.getElementById('data-reserva');
    const horarioSelect = document.getElementById('horario-reserva');
    const pessoasInput = document.getElementById('qtd-pessoas');
    
    dataInput.addEventListener('change', function() {
        filtrarHorariosPassados();
        atualizarHorariosDisponiveis();
        validarDisponibilidade();
    });
    
    horarioSelect.addEventListener('focus', filtrarHorariosPassados);
    horarioSelect.addEventListener('change', validarDisponibilidade);
    
    pessoasInput.addEventListener('change', function () {
        atualizarHorariosDisponiveis();
        atualizarValorTotal();
        atualizarValoresPasso3();
        validarDisponibilidade();
    });
    
    carregarHorariosFixos();
});