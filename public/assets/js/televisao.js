(function () {
    'use strict';

    function elemento(tag, classe, texto) {
        const node = document.createElement(tag);
        if (classe) node.className = classe;
        if (texto !== undefined && texto !== null) node.textContent = String(texto);
        return node;
    }

    function atualizarAviso(texto) {
        document.querySelectorAll('[data-tv-feedback]').forEach(function (aviso) {
            aviso.textContent = texto;
        });
    }

    function iniciarControles() {
        document.querySelectorAll('[data-copy-url]').forEach(function (botao) {
            botao.addEventListener('click', async function () {
                const url = botao.dataset.copyUrl;
                try {
                    await navigator.clipboard.writeText(url);
                    atualizarAviso('Link do telão copiado.');
                } catch (erro) {
                    window.prompt('Copie o link do telão:', url);
                }
            });
        });

        document.querySelectorAll('[data-fullscreen]').forEach(function (botao) {
            botao.addEventListener('click', async function () {
                try {
                    if (document.fullscreenElement) {
                        await document.exitFullscreen();
                    } else {
                        await document.documentElement.requestFullscreen();
                    }
                } catch (erro) {
                    atualizarAviso('Não foi possível abrir a tela cheia neste dispositivo.');
                }
            });
        });
    }

    function nomeRodada(partida) {
        if (partida.fase === 'GRUPOS') {
            return 'Grupo ' + partida.grupo + ' · Rodada ' + partida.etapa;
        }
        if (partida.fase === 'MATA_MATA') {
            const tipo = partida.tipo_rodada === 'FINAL'
                ? 'Final'
                : partida.tipo_rodada === 'TERCEIRO_LUGAR'
                    ? 'Disputa de 3º lugar'
                    : 'Etapa ' + partida.etapa;
            return 'Mata-mata · ' + tipo;
        }
        return 'Rodada ' + partida.numero_rodada;
    }

    function renderizarEscudo(time) {
        const area = elemento('span', 'tv-team-logo');
        if (time.imagem_url) {
            const imagem = elemento('img');
            imagem.src = time.imagem_url;
            imagem.alt = '';
            imagem.referrerPolicy = 'no-referrer';
            area.append(imagem);
        } else {
            const icone = elemento('i', 'bi bi-shield');
            icone.setAttribute('aria-hidden', 'true');
            area.append(icone);
        }
        return area;
    }

    function renderizarPlacar(partida, destacado) {
        const cartao = elemento('article', destacado ? 'tv-score-card tv-featured-score' : 'tv-score-card');
        cartao.dataset.partidaId = partida.id;
        cartao.append(elemento(
            'p',
            'tv-round',
            partida.status === 'EM_ANDAMENTO' ? 'AO VIVO · ' + nomeRodada(partida) : nomeRodada(partida)
        ));

        const jogadores = elemento('div', 'tv-players');
        [partida.mandante, partida.visitante].forEach(function (time, indice) {
            const painelTime = elemento('div', 'tv-team');
            painelTime.append(renderizarEscudo(time), elemento('strong', '', time.nome));
            jogadores.append(painelTime);
            if (indice === 0) {
                const placar = elemento('div', 'tv-score');
                placar.append(
                    elemento('span', '', partida.gols_mandante),
                    elemento('span', 'tv-score-divider', ':'),
                    elemento('span', '', partida.gols_visitante)
                );
                jogadores.append(placar);
            }
        });
        cartao.append(jogadores);
        cartao.append(elemento('p', 'tv-match-status', partida.status_texto));

        const relogio = elemento('p', 'tv-clock-line');
        relogio.append(elemento('span', '', 'Período ' + partida.periodo + ' · '));
        const valorRelogio = elemento('strong', 'tv-clock');
        valorRelogio.dataset.relogioBase = partida.cronometro_segundos;
        valorRelogio.dataset.relogioInicio = Date.now();
        valorRelogio.dataset.relogioRodando = partida.cronometro_status === 'RODANDO' ? '1' : '0';
        valorRelogio.dataset.duracao = partida.duracao_segundos;
        relogio.append(valorRelogio);
        cartao.append(relogio);

        const faltas = elemento('div', 'tv-fouls');
        faltas.append(elemento('h3', '', 'Faltas por período'));
        partida.faltas_por_periodo.forEach(function (linha) {
            const coluna = elemento('div', 'tv-foul-period');
            coluna.append(elemento('strong', '', 'Período ' + linha.periodo));
            coluna.append(elemento('span', '', partida.mandante.nome + ': ' + linha.mandante));
            coluna.append(elemento('span', '', partida.visitante.nome + ': ' + linha.visitante));
            if (linha.mandante >= 5 || linha.visitante >= 5) {
                coluna.append(elemento('b', 'tv-direct-kick', 'Próxima falta = tiro livre direto'));
            }
            faltas.append(coluna);
        });
        cartao.append(faltas);

        const detalhes = elemento('dl', 'tv-match-details');
        [
            ['Saída de bola', partida.saida_bola || 'Não informada'],
            ['Local', partida.local || 'Não informado'],
            ['Endereço', partida.endereco || 'Não informado'],
            ['Árbitro principal', partida.arbitro_principal || 'Não informado'],
            ['Árbitro auxiliar / mesário', partida.arbitro_auxiliar || 'Não informado']
        ].forEach(function (dado) {
            detalhes.append(elemento('dt', '', dado[0]), elemento('dd', '', dado[1]));
        });
        const data = new Date(partida.data_hora.replace(' ', 'T'));
        detalhes.append(
            elemento('dt', '', 'Data e horário'),
            elemento('dd', '', Number.isNaN(data.getTime()) ? partida.data_hora : data.toLocaleString('pt-BR'))
        );
        cartao.append(detalhes);
        return cartao;
    }

    function renderizarProximosJogos(partidas, partidaEmDestaque) {
        const section = elemento('section', 'tv-schedule');
        section.append(elemento('h2', '', 'Próximos jogos'));
        const agendadas = partidas
            .filter(function (partida) {
                return partida.status === 'AGENDADA' && partida.id !== partidaEmDestaque;
            })
            .slice(0, 6);
        if (agendadas.length === 0) {
            section.append(elemento('p', 'tv-empty', 'Não há próximos jogos agendados.'));
            return section;
        }

        const grade = elemento('div', 'tv-fixture-grid');
        agendadas.forEach(function (partida) {
            const cartao = elemento('article', 'tv-fixture');
            cartao.append(elemento('p', 'tv-fixture-round', nomeRodada(partida) + ' · ' + partida.status_texto));
            cartao.append(elemento('strong', 'tv-fixture-teams', partida.mandante.nome + '  ' + partida.gols_mandante + ' × ' + partida.gols_visitante + '  ' + partida.visitante.nome));
            const data = new Date(partida.data_hora.replace(' ', 'T'));
            cartao.append(elemento('time', '', Number.isNaN(data.getTime()) ? partida.data_hora : data.toLocaleString('pt-BR')));
            grade.append(cartao);
        });
        section.append(grade);
        return section;
    }

    function renderizarClassificacao(linhas, classificadosPorGrupo) {
        const section = elemento('section', 'tv-standings');
        section.append(elemento('h2', '', linhas.some(function (linha) {
            return Boolean(linha.grupo);
        }) ? 'Classificação dos grupos' : 'Classificação'));
        if (linhas.length === 0) {
            section.append(elemento('p', 'tv-empty', 'A classificação aparecerá após o registro dos resultados.'));
            return section;
        }

        const grupos = new Map();
        linhas.forEach(function (linha) {
            const grupo = linha.grupo || 'Classificação geral';
            if (!grupos.has(grupo)) grupos.set(grupo, []);
            grupos.get(grupo).push(linha);
        });
        grupos.forEach(function (times, grupo) {
            const bloco = elemento('section', 'tv-group-standing');
            bloco.append(elemento('h3', '', grupo));
            const rolagem = elemento('div', 'tv-table-scroll');
            const tabela = elemento('table', 'tv-standing-table');
            const cabecalho = elemento('tr');
            ['#', 'Time', 'J', 'V', 'E', 'D', 'GP', 'GC', 'SG', 'Pts'].forEach(function (titulo) {
                cabecalho.append(elemento('th', '', titulo));
            });
            const thead = elemento('thead');
            thead.append(cabecalho);
            tabela.append(thead);

            const corpo = elemento('tbody');
            times.forEach(function (time, indice) {
                const classificado = Boolean(time.grupo) && indice < classificadosPorGrupo;
                const linha = elemento('tr', classificado ? 'tv-qualified' : '');
                const posicao = elemento('th', '', indice + 1);
                if (classificado) posicao.append(elemento('span', 'tv-qualified-label', 'Classificado'));
                linha.append(posicao, elemento('td', '', time.nome));
                ['jogos', 'vitorias', 'empates', 'derrotas', 'gols_pro', 'gols_contra', 'saldo', 'pontos'].forEach(function (campo) {
                    linha.append(elemento('td', '', time[campo]));
                });
                corpo.append(linha);
            });
            tabela.append(corpo);
            rolagem.append(tabela);
            bloco.append(rolagem);
            section.append(bloco);
        });
        return section;
    }

    function renderizarPainel(conteudo, dados, modo, idPartida) {
        const destaque = modo === 'partida' ? dados.partidas.find(function (partida) {
            return partida.id === idPartida;
        }) : null;
        const jogosAoVivo = modo === 'partida'
            ? [destaque].filter(Boolean)
            : dados.partidas.filter(function (partida) {
                return partida.status === 'EM_ANDAMENTO';
            });
        const secaoDestaque = elemento('section', 'tv-live-grid');
        secaoDestaque.setAttribute('aria-label', modo === 'partida' ? 'Placar da partida' : 'Partidas ao vivo');
        jogosAoVivo.forEach(function (partida) {
            secaoDestaque.append(renderizarPlacar(partida, true));
        });
        if (jogosAoVivo.length === 0) {
            secaoDestaque.append(elemento('p', 'tv-empty', 'Nenhuma partida em andamento. Os próximos jogos e resultados aparecem abaixo.'));
        }

        const outrosJogos = modo === 'partida'
            ? dados.partidas.filter(function (partida) {
                return partida.id !== idPartida;
            })
            : dados.partidas;
        conteudo.replaceChildren(
            secaoDestaque,
            renderizarProximosJogos(dados.proximas || outrosJogos, idPartida),
            renderizarClassificacao(dados.classificacao, dados.classificados_por_grupo)
        );
        conteudo.setAttribute('aria-busy', 'false');
    }

    function atualizarRelogios() {
        document.querySelectorAll('[data-relogio-base]').forEach(function (relogio) {
            let segundos = Number(relogio.dataset.relogioBase);
            if (relogio.dataset.relogioRodando === '1') {
                segundos += Math.floor((Date.now() - Number(relogio.dataset.relogioInicio)) / 1000);
            }
            segundos = Math.min(Number(relogio.dataset.duracao), segundos);
            relogio.textContent = Math.floor(segundos / 60).toString().padStart(2, '0')
                + ':' + (segundos % 60).toString().padStart(2, '0');
        });
    }

    function iniciarAtualizacao() {
        const painel = document.querySelector('[data-tv-painel]');
        const conteudo = document.querySelector('[data-tv-content]');
        if (!painel || !conteudo) return;

        const endpoint = painel.dataset.tvEndpoint;
        const modo = painel.dataset.tvModo;
        const idPartida = new URL(endpoint, window.location.href).searchParams.get('partida');
        let assinaturaAnterior = '';
        let carregando = false;

        async function atualizar() {
            if (carregando) return;
            carregando = true;
            try {
                const resposta = await fetch(endpoint, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store'
                });
                const dados = await resposta.json();
                if (!resposta.ok) throw new Error(dados.erro || 'Não foi possível atualizar o telão.');
                const assinatura = JSON.stringify({
                    campeonato: dados.campeonato,
                    partidas: dados.partidas.map(function (partida) {
                        return Object.assign({}, partida, { cronometro_segundos: 0 });
                    }),
                    proximas: dados.proximas,
                    classificacao: dados.classificacao
                });
                if (assinatura !== assinaturaAnterior) {
                    renderizarPainel(conteudo, dados, modo, idPartida ? Number(idPartida) : null);
                    assinaturaAnterior = assinatura;
                    atualizarAviso('Placar e informações atualizados.');
                } else {
                    dados.partidas.forEach(function (partida) {
                        const relogio = conteudo.querySelector('[data-partida-id="' + partida.id + '"] [data-relogio-base]');
                        if (!relogio) return;
                        relogio.dataset.relogioBase = partida.cronometro_segundos;
                        relogio.dataset.relogioInicio = Date.now();
                        relogio.dataset.relogioRodando = partida.cronometro_status === 'RODANDO' ? '1' : '0';
                    });
                }
            } catch (erro) {
                console.error('Falha ao atualizar o telão:', erro);
                atualizarAviso('Não foi possível atualizar. Tentando novamente…');
            } finally {
                carregando = false;
            }
        }

        atualizar();
        window.setInterval(atualizar, 5000);
        window.setInterval(atualizarRelogios, 1000);
    }

    iniciarControles();
    iniciarAtualizacao();
}());
