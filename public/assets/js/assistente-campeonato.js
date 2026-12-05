(() => {
    const pagina = document.querySelector('[data-assistente]');

    if (!pagina) {
        return;
    }

    const csrfToken = pagina.dataset.csrfToken;
    const novaConversaUrl = pagina.dataset.novaUrl;
    const mensagensBaseUrl = pagina.dataset.mensagensBase;
    const paginaUrl = pagina.dataset.paginaUrl;
    const historico = document.querySelector('#historico-mensagens');
    const formulario = document.querySelector('[data-form-assistente]');
    const campoMensagem = document.querySelector('#mensagem-assistente');
    const botaoEnviar = document.querySelector('[data-enviar-mensagem]');
    const botaoNovaConversa = document.querySelector('[data-nova-conversa]');
    const estadoVazio = document.querySelector('[data-estado-vazio]');
    const indicador = document.querySelector('[data-processando]');
    const textoIndicador = document.querySelector('[data-processando-text]');
    const textoNovaConversa = document.querySelector('[data-nova-label]');
    const alerta = document.querySelector('[data-erro-chat]');
    let conversaId = Number(pagina.dataset.conversaId || 0);
    let versao = Number(pagina.dataset.versao || 0);
    let ocupado = false;

    const rotulosPendentes = {
        nome: 'nome do campeonato',
        data_inicio: 'data de início',
        local: 'local principal',
        formato: 'formato de disputa',
    };

    const rotulosFormato = {
        PONTOS_CORRIDOS: 'Pontos corridos',
        FASE_GRUPOS: 'Fase de grupos',
        MATA_MATA: 'Mata-mata',
        GRUPOS_MATA_MATA: 'Grupos e depois mata-mata',
    };

    formulario.addEventListener('submit', enviarMensagem);
    botaoNovaConversa.addEventListener('click', criarConversa);
    campoMensagem.addEventListener('keydown', enviarComEnter);

    async function criarConversa() {
        if (ocupado) {
            return;
        }

        esconderErro();
        definirOcupado(true, 'Iniciando uma nova conversa…');

        try {
            const resposta = await enviarFormulario(novaConversaUrl, {});
            conversaId = Number(resposta.conversa_id);
            versao = 0;
            pagina.dataset.conversaId = String(conversaId);
            pagina.dataset.versao = String(versao);
            historico.replaceChildren();
            historico.hidden = false;
            estadoVazio.hidden = true;
            textoNovaConversa.textContent = 'Nova configuração';
            resposta.mensagens.forEach((mensagem) => adicionarMensagem(mensagem.autor, mensagem.conteudo));
            campoMensagem.disabled = false;
            botaoEnviar.disabled = false;
            atualizarResumo(resposta.configuracao, resposta.informacoes_pendentes, false);
            adicionarConversaNaLista(conversaId, resposta.titulo);
            window.history.replaceState({}, '', `${paginaUrl}?conversa=${conversaId}`);
            campoMensagem.focus();
        } catch (erro) {
            mostrarErro(erro.message);
        } finally {
            definirOcupado(false);
        }
    }

    async function enviarMensagem(evento) {
        evento.preventDefault();

        if (ocupado || conversaId < 1) {
            return;
        }

        const mensagem = campoMensagem.value.trim();
        if (mensagem === '' || mensagem.length > 1000) {
            mostrarErro('Escreva uma mensagem de até 1.000 caracteres.');
            return;
        }

        esconderErro();
        const versaoAnterior = versao;
        const mensagemPendente = adicionarMensagem('USUARIO', mensagem);
        mensagemPendente.dataset.pendente = 'true';
        campoMensagem.value = '';
        definirOcupado(true, 'Preparando uma resposta…');

        try {
            const url = `${mensagensBaseUrl}${conversaId}/mensagens`;
            const resposta = await enviarFormulario(url, { mensagem });
            mensagemPendente.removeAttribute('data-pendente');
            adicionarMensagem('ASSISTENTE', resposta.mensagem);
            versao += 1;
            pagina.dataset.versao = String(versao);
            atualizarResumo(
                resposta.configuracao,
                resposta.informacoes_pendentes,
                resposta.pronta_para_revisao
            );

            if (versaoAnterior === 0) {
                atualizarTituloDaConversa(conversaId, mensagem.slice(0, 80));
            }
        } catch (erro) {
            mensagemPendente.remove();
            campoMensagem.value = mensagem;
            mostrarErro(erro.message);
        } finally {
            definirOcupado(false);
            campoMensagem.focus();
        }
    }

    async function enviarFormulario(url, dados) {
        const corpo = new URLSearchParams({
            csrf_token: csrfToken,
            ...dados,
        });
        const resposta = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: corpo,
        });

        let resultado;
        try {
            resultado = await resposta.json();
        } catch {
            throw new Error('Não foi possível ler a resposta do servidor. Atualize a página e tente novamente.');
        }

        if (!resposta.ok) {
            throw new Error(resultado.erro || 'Não foi possível concluir. Tente novamente.');
        }

        return resultado;
    }

    function adicionarMensagem(autor, texto) {
        const artigo = document.createElement('article');
        const usuario = autor === 'USUARIO';
        artigo.className = `assistant-message ${usuario ? 'is-user' : 'is-assistant'}`;

        const identificacao = document.createElement('span');
        identificacao.className = 'assistant-message-author';
        identificacao.textContent = usuario ? 'Você' : 'Assistente';

        const conteudo = document.createElement('p');
        conteudo.textContent = texto;
        artigo.append(identificacao, conteudo);
        historico.append(artigo);
        historico.scrollTop = historico.scrollHeight;

        return artigo;
    }

    function atualizarResumo(configuracao, pendentes, pronta) {
        const valores = {
            nome: configuracao.nome || '—',
            data_inicio: formatarData(configuracao.data_inicio),
            data_fim: formatarData(configuracao.data_fim) || 'Não informado',
            local: configuracao.local || '—',
            formato: rotulosFormato[configuracao.formato] || '—',
            turnos: Number(configuracao.turnos) === 2 ? 'Ida e volta' : 'Uma vez',
            quantidade_grupos: `${Number(configuracao.quantidade_grupos) || 2} grupos`,
            classificados_por_grupo: Number(configuracao.classificados_por_grupo) === 1
                ? '1º colocado'
                : `${Number(configuracao.classificados_por_grupo) || 2} primeiros`,
            categoria: configuracao.categoria || 'Livre',
            ano_referencia: configuracao.ano_referencia
                || (configuracao.data_inicio ? configuracao.data_inicio.slice(0, 4) : ''),
            descricao: configuracao.descricao || 'Não informado',
        };

        Object.entries(valores).forEach(([campo, valor]) => {
            const elemento = document.querySelector(`[data-resumo-campo="${campo}"]`);
            if (elemento) {
                elemento.textContent = String(valor);
            }
        });

        const status = document.querySelector('[data-status-resumo]');
        status.textContent = pronta
            ? 'Pronto para revisar'
            : `Ainda preciso saber: ${(pendentes || []).map((campo) => rotulosPendentes[campo]).filter(Boolean).join(', ')}`;

        const areaPendencias = document.querySelector('[data-pendencias]');
        areaPendencias.replaceChildren();
        if (pronta) {
            const texto = document.createElement('p');
            texto.className = 'small mb-0';
            texto.textContent = 'Você pode pedir ajustes antes de encerrar a revisão.';
            areaPendencias.append(texto);
            return;
        }

        const titulo = document.createElement('p');
        titulo.className = 'small fw-bold mb-1';
        titulo.textContent = 'Ainda preciso saber:';
        const lista = document.createElement('ul');
        lista.className = 'small mb-0';

        (pendentes || []).forEach((campo) => {
            if (!rotulosPendentes[campo]) {
                return;
            }
            const item = document.createElement('li');
            item.textContent = rotulosPendentes[campo];
            lista.append(item);
        });

        areaPendencias.append(titulo, lista);
    }

    function formatarData(valor) {
        if (typeof valor !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(valor)) {
            return '';
        }

        const [ano, mes, dia] = valor.split('-');
        return `${dia}/${mes}/${ano}`;
    }

    function adicionarConversaNaLista(id, titulo) {
        const nav = document.querySelector('[aria-label="Conversas recentes"]');
        let lista = nav.querySelector('[data-lista-conversas]');

        if (!lista) {
            nav.replaceChildren();
            lista = document.createElement('ul');
            lista.className = 'list-unstyled mb-0';
            lista.dataset.listaConversas = '';
            nav.append(lista);
        }

        document.querySelectorAll('.assistant-conversation-link').forEach((link) => {
            link.classList.remove('is-active');
            link.removeAttribute('aria-current');
        });

        const item = document.createElement('li');
        const link = document.createElement('a');
        link.className = 'assistant-conversation-link is-active';
        link.href = `${paginaUrl}?conversa=${id}`;
        link.setAttribute('aria-current', 'page');
        link.dataset.idConversa = String(id);
        link.textContent = titulo;
        item.append(link);
        lista.prepend(item);

        while (lista.children.length > 12) {
            lista.lastElementChild.remove();
        }
    }

    function atualizarTituloDaConversa(id, titulo) {
        const link = document.querySelector(`[data-id-conversa="${id}"]`);
        if (link) {
            link.textContent = titulo;
        }
    }

    function definirOcupado(valor, texto = '') {
        ocupado = valor;
        indicador.hidden = !valor;
        if (texto !== '') {
            textoIndicador.textContent = texto;
        }
        botaoNovaConversa.disabled = valor;
        botaoEnviar.disabled = valor || conversaId < 1;
        campoMensagem.disabled = valor || conversaId < 1;
        pagina.setAttribute('aria-busy', valor ? 'true' : 'false');
    }

    function mostrarErro(texto) {
        alerta.textContent = texto;
        alerta.hidden = false;
    }

    function esconderErro() {
        alerta.textContent = '';
        alerta.hidden = true;
    }

    function enviarComEnter(evento) {
        if (evento.key === 'Enter' && !evento.shiftKey) {
            evento.preventDefault();
            formulario.requestSubmit();
        }
    }
})();
