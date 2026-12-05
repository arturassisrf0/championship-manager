(function () {
    'use strict';

    function initializeApp() {
        initializeLoginForm();
        initializeImagePreviews();
        initializeImageFallbacks();
        initializeChampionshipForm();
        initializeTeamForm();
        initializeInscriptionTeamForm();
        initializeMatchClock();
        initializeDrawAnimation();
        initializeMatchSheet();
        initializeManagement();
        initializeManagementTabs();
    }

    function initializeLoginForm() {
        const form = document.getElementById('login-form');
        if (!form) return;

        const email = document.getElementById('email');
        const senha = document.getElementById('senha');
        const button = document.getElementById('btn-login');
        const buttonLabel = button.querySelector('.btn-label');

        [email, senha].forEach(function (input) {
            input.addEventListener('blur', function () {
                if (input.value !== '') validate(input);
            });
            input.addEventListener('input', function () {
                if (input.classList.contains('is-invalid') || input.classList.contains('is-valid')) {
                    validate(input);
                }
            });
        });

        function validate(input) {
            const valid = input.value.trim() !== '' && input.checkValidity();
            input.classList.toggle('is-invalid', !valid);
            input.classList.toggle('is-valid', valid);
            input.setAttribute('aria-invalid', String(!valid));
            return valid;
        }

        function setLoading(isLoading) {
            button.classList.toggle('is-loading', isLoading);
            button.disabled = isLoading;
            button.setAttribute('aria-busy', String(isLoading));
            buttonLabel.textContent = isLoading ? 'Entrando...' : 'Entrar';
        }
        window.setLoginLoading = setLoading;

        form.addEventListener('submit', function (event) {
            const emailIsValid = validate(email);
            const passwordIsValid = validate(senha);
            if (!emailIsValid || !passwordIsValid) {
                event.preventDefault();
                (emailIsValid ? senha : email).focus();
                return;
            }
            setLoading(true);
        });
    }

    function initializeImagePreviews() {
        document.querySelectorAll('input[type="file"][name="imagem_arquivo"]').forEach(function (input) {
            const form = input.closest('form');
            const preview = form && form.querySelector('.upload-preview');
            if (!preview) return;
            const originalSource = preview.getAttribute('src');
            const wasInitiallyHidden = preview.hidden;

            input.addEventListener('change', function () {
                const file = input.files[0];
                if (preview.dataset.objectUrl) {
                    URL.revokeObjectURL(preview.dataset.objectUrl);
                    delete preview.dataset.objectUrl;
                }
                if (!file) {
                    if (originalSource) preview.src = originalSource;
                    else preview.removeAttribute('src');
                    preview.hidden = wasInitiallyHidden;
                    return;
                }
                const objectUrl = URL.createObjectURL(file);
                preview.src = objectUrl;
                preview.dataset.objectUrl = objectUrl;
                preview.hidden = false;
            });
        });
    }

    function initializeImageFallbacks() {
        document.querySelectorAll('[data-hide-on-error]').forEach(function (image) {
            if (image.complete && image.naturalWidth === 0) {
                image.hidden = true;
                return;
            }
            image.addEventListener('error', function () {
                image.hidden = true;
            }, { once: true });
        });
    }

    function initializeChampionshipForm() {
        const formatSelect = document.getElementById('registro-formato');
        const groupSelect = document.getElementById('registro-grupos');
        if (!formatSelect || !groupSelect) {
            initializeDescriptionTemplate();
            initializeLocalRows();
            return;
        }

        const turnSelect = document.getElementById('registro-turnos');
        const groupConfig = document.querySelector('[data-config-grupos]');
        const qualifiedConfig = document.querySelector('[data-config-classificados]');
        const turnConfig = document.querySelector('[data-config-turnos]');
        const formatHelp = document.getElementById('formato-ajuda');

        function atualizarOpcoesFormato() {
            const format = formatSelect.value;
            const hasGroups = ['FASE_GRUPOS', 'GRUPOS_MATA_MATA'].includes(format);
            groupConfig.hidden = !hasGroups;
            qualifiedConfig.hidden = format !== 'GRUPOS_MATA_MATA';
            turnConfig.hidden = format === 'MATA_MATA';
            groupSelect.required = hasGroups;
            turnSelect.required = format !== 'MATA_MATA';

            const currentQuantity = Number(groupSelect.value || groupSelect.dataset.valorInicial || 2);
            const values = format === 'GRUPOS_MATA_MATA' ? [2, 4, 8] : [1, 2, 3, 4, 5, 6, 7, 8];
            groupSelect.replaceChildren();
            values.forEach(function (value) {
                groupSelect.add(new Option(value + ' grupos', value));
            });
            groupSelect.value = String(values.includes(currentQuantity) ? currentQuantity : values[0]);

            formatHelp.textContent = format === 'PONTOS_CORRIDOS'
                ? 'Todos os times se enfrentam e a classificação define o campeão.'
                : format === 'FASE_GRUPOS'
                    ? 'Os times jogam contra os outros do mesmo grupo. A tabela mostra a classificação.'
                    : format === 'MATA_MATA'
                        ? 'Quem perder é eliminado. É preciso ter 2, 4, 8 ou 16 times.'
                        : 'Primeiro, os times jogam em grupos. Depois, os melhores avançam para as partidas eliminatórias.';
        }

        groupSelect.dataset.valorInicial = groupSelect.value;
        formatSelect.addEventListener('change', atualizarOpcoesFormato);
        atualizarOpcoesFormato();
        initializeDescriptionTemplate();
        initializeLocalRows();
    }

    function initializeDescriptionTemplate() {
        const button = document.querySelector('[data-modelo-descricao]');
        const description = document.getElementById('registro-descricao');
        if (!button || !description) return;
        button.addEventListener('click', function () {
            const name = document.getElementById('registro-nome');
            const category = document.getElementById('registro-categoria');
            const format = document.getElementById('registro-formato');
            const start = document.getElementById('registro-inicio');
            const end = document.getElementById('registro-fim');
            const local = document.getElementById('registro-local');
            const formatNames = {
                PONTOS_CORRIDOS: 'Pontos corridos',
                FASE_GRUPOS: 'Fase de grupos',
                MATA_MATA: 'Mata-mata',
                GRUPOS_MATA_MATA: 'Fase de grupos + mata-mata'
            };
            description.value = [
                'Campeonato: ' + (name ? name.value : ''),
                'Categoria: ' + (category ? category.value : 'Livre'),
                'Formato: ' + (format ? formatNames[format.value] : ''),
                'Datas: ' + (start ? start.value : 'a definir') + ' a ' + (end && end.value ? end.value : 'a definir'),
                'Local: ' + (local ? local.value : 'a definir'),
                'Inscrição: informe aqui taxa, período e como se inscrever.',
                'Premiação: informe os prêmios e a entrega.',
                'Contato: informe telefone ou e-mail.'
            ].join('\n');
        });
    }

    function initializeLocalRows() {
        const list = document.getElementById('lista-locais-cadastro');
        const button = document.querySelector('[data-adicionar-local]');
        if (!list || !button) return;

        list.addEventListener('click', function (event) {
            const remover = event.target.closest('[data-remover-local]');
            if (!remover) return;
            remover.closest('[data-local-row]').remove();
        });

        button.addEventListener('click', function () {
            const index = list.querySelectorAll('[data-local-row]').length;
            const row = document.createElement('div');
            row.className = 'row g-2 mb-2';
            row.dataset.localRow = '';
            row.innerHTML = [
                '<div class="col-md-5"><label class="form-label small" for="local-nome-' + index + '">Nome do local</label><input class="form-control" id="local-nome-' + index + '" name="local_nome[]" placeholder="Ex.: Ginásio Municipal"></div>',
                '<div class="col-md-5"><label class="form-label small" for="local-endereco-' + index + '">Endereço</label><input class="form-control" id="local-endereco-' + index + '" name="local_endereco[]" placeholder="Rua, número"></div>',
                '<div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-secondary w-100" type="button" data-remover-local aria-label="Remover este local"><i class="bi bi-trash" aria-hidden="true"></i><span class="d-md-none ms-1">Remover</span></button></div>',
                '<input type="hidden" name="local_ordem[]" data-local-ordem value="' + (index + 1) + '">'
            ].join('');
            list.append(row);
        });
    }

    function initializeTeamForm() {
        const teamList = document.getElementById('lista-atletas');
        const teamTemplate = document.getElementById('modelo-atleta');
        const addButton = document.getElementById('adicionar-atleta');
        if (!teamList || !teamTemplate || !addButton) return;
        initializeCpfMasks();
        let proximoIndice = teamList.querySelectorAll('[data-atleta-row]').length;

        addButton.addEventListener('click', function () {
            adicionarLinhaAtleta(teamList, teamTemplate, proximoIndice);
            proximoIndice++;
        });

        teamList.addEventListener('click', function (event) {
            removerLinhaAtleta(event, teamList);
        });

        atualizarNumerosAtletas(teamList);
    }

    function adicionarLinhaAtleta(teamList, teamTemplate, index) {
        const clone = teamTemplate.content.cloneNode(true);
        clone.querySelectorAll('[data-label]').forEach(function (label) {
            const field = label.parentElement.querySelector('input, select');
            const id = 'atleta-' + label.dataset.label + '-' + index;
            label.htmlFor = id;
            field.id = id;
        });
        const novaLinha = clone.querySelector('[data-atleta-row]');
        const titulo = novaLinha.querySelector('[data-titulo-atleta]');
        const tituloId = 'titulo-atleta-' + index;
        titulo.id = tituloId;
        novaLinha.setAttribute('aria-labelledby', tituloId);
        teamList.append(clone);
        initializeCpfMasks();
        atualizarNumerosAtletas(teamList);
        novaLinha.querySelector('[name="atleta_nome[]"]').focus();
    }

    function removerLinhaAtleta(event, teamList) {
        if (!(event.target instanceof Element)) return;
        const button = event.target.closest('[data-remover-atleta]');
        const rows = Array.from(teamList.querySelectorAll('[data-atleta-row]'));
        if (!button || rows.length <= 1) return;
        const row = button.closest('[data-atleta-row]');
        const index = rows.indexOf(row);
        if (index < 0) return;
        row.remove();
        atualizarNumerosAtletas(teamList);
        const remainingRows = teamList.querySelectorAll('[data-atleta-row]');
        const focusRow = remainingRows[Math.min(index, remainingRows.length - 1)];
        const nameField = focusRow.querySelector('[name="atleta_nome[]"]');
        if (nameField) nameField.focus();
    }

    function atualizarNumerosAtletas(teamList) {
        const rows = Array.from(teamList.querySelectorAll('[data-atleta-row]'));
        rows.forEach(function (row, index) {
            row.querySelector('[data-numero-atleta]').textContent = index + 1;
            const title = row.querySelector('[data-titulo-atleta]');
            const titleId = 'titulo-atleta-' + index;
            title.id = titleId;
            row.setAttribute('aria-labelledby', titleId);
            const removeButton = row.querySelector('[data-remover-atleta]');
            removeButton.hidden = rows.length <= 1;
            removeButton.setAttribute('aria-label', 'Remover atleta ' + (index + 1));
        });
    }

    function initializeInscriptionTeamForm() {
        const list = document.getElementById('lista-atletas-inscricao');
        const button = document.querySelector('[data-adicionar-atleta-inscricao]');
        initializeCpfMasks();
        if (!list || !button) return;
        button.addEventListener('click', function () {
            const index = list.querySelectorAll('[data-atleta-row]').length;
            const row = document.createElement('div');
            row.className = 'border rounded p-3';
            row.dataset.atletaRow = '';
            row.innerHTML = [
                '<div class="row g-3">',
                '<div class="col-md-4"><label class="form-label" for="inscricao-atleta-nome-' + index + '">Nome do atleta</label><input class="form-control" id="inscricao-atleta-nome-' + index + '" name="atleta_nome[]" maxlength="255" required></div>',
                '<div class="col-6 col-md-2"><label class="form-label" for="inscricao-atleta-numero-' + index + '">Camisa <span class="text-secondary">(opcional)</span></label><input class="form-control" id="inscricao-atleta-numero-' + index + '" name="atleta_numero[]" type="number" min="1" max="99"></div>',
                '<div class="col-6 col-md-3"><label class="form-label" for="inscricao-atleta-cpf-' + index + '">CPF</label><input class="form-control" id="inscricao-atleta-cpf-' + index + '" name="atleta_cpf[]" inputmode="numeric" autocomplete="off" maxlength="14" required data-cpf-mask></div>',
                '<div class="col-6 col-md-3"><label class="form-label" for="inscricao-atleta-nascimento-' + index + '">Data de nascimento</label><input class="form-control" id="inscricao-atleta-nascimento-' + index + '" name="atleta_data_nascimento[]" type="date" required></div>',
                '<div class="col-6 col-md-3"><label class="form-label" for="inscricao-atleta-posicao-' + index + '">Posição</label><select class="form-select" id="inscricao-atleta-posicao-' + index + '" name="atleta_posicao[]" required><option value="">Selecione</option><option>Goleiro</option><option>Fixo</option><option>Ala</option><option>Pivô</option></select></div>',
                '</div>'
            ].join('');
            list.append(row);
            initializeCpfMasks();
        });
    }

    function initializeCpfMasks() {
        document.querySelectorAll('[data-cpf-mask]').forEach(function (input) {
            if (input.dataset.maskInitialized) return;
            input.dataset.maskInitialized = 'true';
            input.addEventListener('input', function () {
                const digits = input.value.replace(/\D/g, '').slice(0, 11);
                let masked = digits;
                if (digits.length > 9) masked = digits.replace(/(\d{3})(\d{3})(\d{3})(\d{2}).*/, '$1.$2.$3-$4');
                else if (digits.length > 6) masked = digits.replace(/(\d{3})(\d{3})(\d{3}).*/, '$1.$2.$3');
                else if (digits.length > 3) masked = digits.replace(/(\d{3})(\d{3}).*/, '$1.$2');
                input.value = masked;
            });
        });
    }

    function initializeMatchClock() {
        document.querySelectorAll('[data-cronometro-segundos],[data-cronometro-tv]').forEach(function (element) {
            const attribute = element.hasAttribute('data-cronometro-segundos')
                ? 'data-cronometro-segundos'
                : 'data-cronometro-tv';
            let seconds = Number(element.getAttribute(attribute) || 0);
            const running = element.dataset.cronometroStatus === 'RODANDO';
            window.setInterval(function () {
                const minutes = Math.floor(seconds / 60);
                const remainder = seconds % 60;
                element.textContent = String(minutes).padStart(2, '0') + ':' + String(remainder).padStart(2, '0');
                if (running) seconds++;
            }, 1000);
        });
    }

    function initializeDrawAnimation() {
        const form = document.getElementById('form-sorteio');
        if (!form) return;

        const names = JSON.parse(document.getElementById('draw-team').dataset.teamNames);
        form.addEventListener('submit', function (event) {
            if (!form.reportValidity()) return;
            event.preventDefault();

            const display = document.getElementById('draw-team');
            const button = document.getElementById('botao-sortear');
            button.disabled = true;
            const spinner = document.createElement('span');
            spinner.className = 'spinner-border spinner-border-sm me-2';
            spinner.setAttribute('aria-hidden', 'true');
            button.replaceChildren(spinner, document.createTextNode('Sorteando...'));

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                form.submit();
                return;
            }

            let count = 0;
            const timer = window.setInterval(function () {
                display.textContent = names[Math.floor(Math.random() * names.length)];
                if (++count >= 18) {
                    window.clearInterval(timer);
                    form.submit();
                }
            }, 90);
        });
    }

    function initializeMatchSheet() {
        const minuteField = document.getElementById('evento-minuto');
        if (!minuteField || minuteField.dataset.statusPartida !== 'EM_ANDAMENTO' || minuteField.value) return;

        const startTime = Number(minuteField.dataset.inicioPartida);
        const elapsedMinutes = Math.floor((Date.now() / 1000 - startTime) / 60);
        minuteField.value = Math.max(0, Math.min(200, elapsedMinutes));
    }

    function initializeManagement() {
        initializeCpfMasks();
        initializeConfigTemplate();
        initializeCriteriaList();
        document.querySelectorAll('[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.dataset.confirm)) event.preventDefault();
            });
        });

        document.querySelectorAll('[data-ajax-status]').forEach(function (form) {
            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                const action = form.querySelector('[name="acao"]').value;
                const button = form.querySelector('button');
                const match = form.closest('.round-match');
                const winner = match ? match.querySelector('[data-vencedor-desempate]') : null;
                const score = match ? match.querySelector('.scoreline') : null;
                if (action === 'ENCERRAR') {
                    const dialog = document.getElementById('confirmar-encerramento');
                    if (dialog) {
                        const placar = match && match.querySelector('.scoreline');
                        const placarTexto = placar ? placar.textContent.trim().replace(' x ', ' × ') : '0 × 0';
                        const final = dialog.querySelector('[data-placar-final]');
                        if (final) final.textContent = placarTexto;
                        dialog.returnValue = '';
                        dialog.showModal();
                        const confirmado = await new Promise(function (resolve) {
                            dialog.addEventListener('close', function () {
                                resolve(dialog.returnValue === 'confirmar');
                            }, { once: true });
                        });
                        if (!confirmado) return;
                    } else if (!window.confirm('Encerrar esta partida?')) {
                        return;
                    }
                }

                const currentScore = score ? score.textContent.trim().split(' x ').map(Number) : [];
                if (action === 'ENCERRAR' && winner && currentScore[0] === currentScore[1] && !winner.value) {
                    window.alert('Escolha quem venceu nos penaltis para encerrar o mata-mata.');
                    return;
                }

                const formData = new FormData(form);
                if (winner && winner.value) formData.set('id_vencedor_desempate', winner.value);
                button.disabled = true;
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: formData,
                        headers: { Accept: 'application/json' }
                    });
                    const data = await response.json();
                    if (!response.ok || !data.ok) {
                        throw new Error('Nao foi possivel atualizar o status.');
                    }

                    const matchId = new URL(form.action, window.location.href).pathname.match(/partidas\/(\d+)\/status$/);
                    const statusBadge = matchId && document.getElementById('status-partida-' + matchId[1]);
                    if (!statusBadge) throw new Error('Nao foi possivel atualizar o status.');
                    statusBadge.className = 'badge status-badge status--' + data.apresentacao[1];
                    statusBadge.textContent = data.apresentacao[0];
                    if (score) score.textContent = data.partida.gols_time_mandante + ' x ' + data.partida.gols_time_visitante;

                    document.querySelectorAll('[data-time-id]').forEach(function (row) {
                        const line = data.classificacao && data.classificacao.find(function (team) {
                            return Number(team.id) === Number(row.dataset.timeId);
                        });
                        if (!line) return;
                        const values = [line.jogos, line.vitorias, line.empates, line.derrotas, line.gols_pro, line.gols_contra, line.saldo, line.pontos];
                        row.querySelectorAll('td').forEach(function (cell, index) {
                            if (values[index] !== undefined) cell.textContent = values[index];
                        });
                    });

                    if (data.status === 'EM_ANDAMENTO') {
                        form.querySelector('[name="acao"]').value = 'ENCERRAR';
                        button.textContent = 'Encerrar';
                    } else if (data.status === 'FINALIZADA') {
                        form.querySelector('[name="acao"]').value = 'REABRIR';
                        button.textContent = 'Reabrir para corrigir';
                    } else {
                        form.remove();
                    }
                } catch (error) {
                    window.alert(error.message);
                } finally {
                    if (button.isConnected) button.disabled = false;
                }
            });
        });

        document.querySelectorAll('[data-confirm-value]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                const value = window.prompt('Digite ' + form.dataset.confirmValue + ' para confirmar a exclusao de todas as rodadas, partidas e eventos.');
                if (value !== form.dataset.confirmValue) event.preventDefault();
            });
        });

        document.querySelectorAll('[data-confirm-name]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                const value = window.prompt('Digite exatamente o nome do campeonato para excluir: ' + form.dataset.confirmName);
                if (value !== form.dataset.confirmName) event.preventDefault();
            });
        });

        document.querySelectorAll('[data-copy-link]').forEach(function (button) {
            button.addEventListener('click', async function () {
                const input = document.getElementById(button.dataset.copyLink);
                if (!input) {
                    console.error('Campo de link não encontrado.');
                    return;
                }

                let copied = false;
                try {
                    await navigator.clipboard.writeText(input.value);
                    copied = true;
                } catch (error) {
                    try {
                        input.select();
                        copied = document.execCommand('copy');
                    } catch (fallbackError) {
                        console.error('Não foi possível copiar o link.', fallbackError);
                    }
                }
                if (!copied) {
                    window.alert('Não foi possível copiar o link. Selecione e copie o endereço manualmente.');
                    return;
                }
                button.textContent = 'Copiado';
            });
        });

    }

    function initializeManagementTabs() {
        const tabs = Array.from(document.querySelectorAll('[role="tab"][data-bs-toggle="tab"]'));
        if (tabs.length === 0) return;

        tabs.forEach(function (element) {
            element.addEventListener('shown.bs.tab', function (event) {
                const target = event.target.getAttribute('data-bs-target');
                if (target) window.history.replaceState(null, '', target);
            });
        });

        document.querySelectorAll('[data-management-tab]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                event.preventDefault();
                const target = link.dataset.managementTab;
                const tab = tabs.find(function (element) {
                    return element.getAttribute('data-bs-target') === target;
                });
                if (!tab || !window.bootstrap || !window.bootstrap.Tab) {
                    console.error('Não foi possível abrir esta seção do campeonato.');
                    return;
                }
                window.bootstrap.Tab.getOrCreateInstance(tab).show();
            });
        });

        const tab = tabs.find(function (element) {
            return element.getAttribute('data-bs-target') === window.location.hash;
        });
        if (tab && window.bootstrap && window.bootstrap.Tab) {
            window.bootstrap.Tab.getOrCreateInstance(tab).show();
        }
    }

    function initializeConfigTemplate() {
        const button = document.querySelector('[data-modelo-descricao-gerenciar]');
        const description = document.getElementById('descricao-campeonato');
        if (!button || !description) return;
        button.addEventListener('click', function () {
            const name = document.querySelector('.page-title');
            const category = document.getElementById('categoria-campeonato');
            const groups = document.getElementById('grupos-campeonato');
            description.value = [
                'Campeonato: ' + (name ? name.textContent.trim() : ''),
                'Categoria: ' + (category ? category.value : 'Livre'),
                'Formato: ' + (groups ? groups.value + ' grupo(s)' : 'a definir'),
                'Datas: informe a data de início e término.',
                'Local: informe os locais cadastrados.',
                'Inscrição: informe aqui taxa, período e como se inscrever.',
                'Premiação: informe os prêmios e a entrega.',
                'Contato: informe telefone ou e-mail.'
            ].join('\n');
        });
    }

    function initializeCriteriaList() {
        const list = document.getElementById('lista-criterios');
        if (!list) return;
        list.addEventListener('click', function (event) {
            const item = event.target.closest('[data-criterio]');
            if (!item) return;
            if (event.target.closest('[data-remover-criterio]')) {
                item.remove();
            } else if (event.target.closest('[data-subir-criterio]')) {
                const previous = item.previousElementSibling;
                if (previous) list.insertBefore(item, previous);
            } else if (event.target.closest('[data-descer-criterio]')) {
                const next = item.nextElementSibling;
                if (next) list.insertBefore(next, item);
            }
        });
        const addButton = document.querySelector('[data-adicionar-criterio]');
        const select = document.getElementById('criterio-adicionar');
        if (!addButton || !select) return;
        addButton.addEventListener('click', function () {
            const value = select.value;
            if (list.querySelector('[data-criterio="' + value + '"]')) {
                window.alert('Este critério já está na lista.');
                return;
            }
            const names = {
                PONTOS: 'Pontos', VITORIAS: 'Vitórias', SALDO_GOLOS: 'Saldo de gols',
                GOLS_PRO: 'Gols pró', GOLS_CONTRA: 'Gols contra',
                CONFRONTO_DIRETO: 'Confronto direto',
                CARTOES_VERMELHOS: 'Menos cartões vermelhos',
                CARTOES_AMARELOS: 'Menos cartões amarelos',
                FALTAS: 'Menos faltas', SORTEIO: 'Sorteio'
            };
            const item = document.createElement('li');
            item.className = 'list-group-item d-flex align-items-center justify-content-between gap-2';
            item.dataset.criterio = value;
            item.innerHTML = '<span><i class="bi bi-grip-vertical me-1" aria-hidden="true"></i>' + names[value] + '</span>'
                + '<span><input type="hidden" name="criterios_desempate[]" value="' + value + '">'
                + '<button class="btn btn-sm btn-outline-secondary" type="button" data-subir-criterio aria-label="Subir">↑</button>'
                + '<button class="btn btn-sm btn-outline-secondary" type="button" data-descer-criterio aria-label="Descer">↓</button>'
                + '<button class="btn btn-sm btn-outline-danger" type="button" data-remover-criterio aria-label="Remover">Remover</button></span>';
            list.append(item);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeApp, { once: true });
    } else {
        initializeApp();
    }
})();
