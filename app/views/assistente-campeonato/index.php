<?php

use App\Domain\ConfiguracaoAssistenteCampeonato;

$configuracaoRevisao = ConfiguracaoAssistenteCampeonato::paraRevisao($configuracao);
$prontaParaRevisao = $pendentes === [];
$idConversa = $conversa !== false ? (int) $conversa['id'] : 0;
$formatos = [
    'PONTOS_CORRIDOS' => 'Pontos corridos',
    'FASE_GRUPOS' => 'Fase de grupos',
    'MATA_MATA' => 'Mata-mata',
    'GRUPOS_MATA_MATA' => 'Grupos e depois mata-mata',
];
$valoresResumo = [
    'nome' => $configuracaoRevisao['nome'] ?? '',
    'data_inicio' => $configuracaoRevisao['data_inicio'] ?? '',
    'data_fim' => $configuracaoRevisao['data_fim'] ?? 'Não informado',
    'local' => $configuracaoRevisao['local'] ?? '',
    'formato' => $formatos[$configuracaoRevisao['formato'] ?? ''] ?? '',
    'turnos' => (int) ($configuracaoRevisao['turnos'] ?? 1) === 2 ? 'Ida e volta' : 'Uma vez',
    'quantidade_grupos' => (int) ($configuracaoRevisao['quantidade_grupos'] ?? 2) . ' grupos',
    'classificados_por_grupo' => (int) ($configuracaoRevisao['classificados_por_grupo'] ?? 2),
    'categoria' => $configuracaoRevisao['categoria'] ?? 'Livre',
    'ano_referencia' => $configuracaoRevisao['ano_referencia'] ?? '',
    'descricao' => $configuracaoRevisao['descricao'] ?? '',
];
$rotulosResumo = [
    'nome' => 'Campeonato',
    'data_inicio' => 'Início',
    'data_fim' => 'Término',
    'local' => 'Local principal',
    'formato' => 'Formato',
    'turnos' => 'Jogos',
    'quantidade_grupos' => 'Grupos',
    'classificados_por_grupo' => 'Classificados por grupo',
    'categoria' => 'Categoria',
    'ano_referencia' => 'Ano de referência',
    'descricao' => 'Descrição',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Assistente de campeonato | 1-2 Campeonatos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Semi+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/assistente-campeonato.css">
</head>
<body class="bg-home">
    <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo</a>
    <?php require __DIR__ . '/../layouts/navbar.php'; ?>
    <?php
        $itensNavegacao = [
            ['texto' => 'Meus campeonatos', 'url' => BASE_URL . '/home'],
            ['texto' => 'Assistente de campeonato'],
        ];
        $destinoVoltar = BASE_URL . '/home';
        $textoDestinoVoltar = 'meus campeonatos';
        require __DIR__ . '/../layouts/navegacao-interna.php';
    ?>

    <main
        id="conteudo-principal"
        class="container py-4 py-lg-5 assistant-page"
        data-assistente
        data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        data-nova-url="<?= BASE_URL ?>/assistente-campeonato/conversas"
        data-mensagens-base="<?= BASE_URL ?>/assistente-campeonato/conversas/"
        data-pagina-url="<?= BASE_URL ?>/assistente-campeonato"
        data-conversa-id="<?= $idConversa ?>"
        data-versao="<?= (int) ($conversa['versao'] ?? 0) ?>"
    >
        <header class="assistant-heading mb-4">
            <div>
                <p class="text-uppercase small fw-bold mb-1 assistant-eyebrow">Um passo de cada vez</p>
                <h1 class="page-title mb-2">Monte seu campeonato conversando</h1>
                <p class="text-secondary mb-0">Conte o que você já sabe. Eu pergunto só o que falta e preparo um resumo para você revisar.</p>
            </div>
            <button type="button" class="btn btn-warning btn-lg" data-nova-conversa>
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                <span data-nova-label><?= $conversa !== false ? 'Nova configuração' : 'Começar conversa' ?></span>
            </button>
        </header>

        <?php if ($erro !== null): ?>
            <div class="alert alert-warning" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <p class="assistant-disclaimer mb-4">
            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
            Esta etapa prepara uma configuração provisória. Nenhum campeonato será cadastrado.
        </p>

        <div class="row g-3 g-xl-4">
            <aside class="col-lg-3" aria-labelledby="conversas-titulo">
                <section class="assistant-panel assistant-conversations">
                    <h2 class="h5 mb-3" id="conversas-titulo">Suas conversas</h2>
                    <nav aria-label="Conversas recentes">
                        <?php if ($conversas === []): ?>
                            <p class="small text-secondary mb-0">As conversas que você iniciar aparecerão aqui.</p>
                        <?php else: ?>
                            <ul class="list-unstyled mb-0" data-lista-conversas>
                                <?php foreach ($conversas as $item): ?>
                                    <?php $estaSelecionada = $idConversa === (int) $item['id']; ?>
                                    <li>
                                        <a
                                            class="assistant-conversation-link<?= $estaSelecionada ? ' is-active' : '' ?>"
                                            href="<?= BASE_URL ?>/assistente-campeonato?conversa=<?= (int) $item['id'] ?>"
                                            <?= $estaSelecionada ? 'aria-current="page"' : '' ?>
                                            data-id-conversa="<?= (int) $item['id'] ?>"
                                        ><?= htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8') ?></a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </nav>
                </section>
            </aside>

            <section class="col-lg-6" aria-labelledby="chat-titulo">
                <div class="assistant-panel assistant-chat">
                    <div class="assistant-chat-heading">
                        <div class="assistant-avatar" aria-hidden="true"><i class="bi bi-stars"></i></div>
                        <div>
                            <h2 class="h5 mb-0" id="chat-titulo">Assistente de criação</h2>
                            <p class="small text-secondary mb-0">Suas informações ficam visíveis só para você.</p>
                        </div>
                    </div>

                    <div class="assistant-error alert alert-danger" role="alert" data-erro-chat hidden></div>

                    <div
                        class="assistant-messages"
                        id="historico-mensagens"
                        role="log"
                        aria-live="polite"
                        aria-relevant="additions text"
                        aria-label="Histórico da conversa"
                        <?= $conversa === false ? 'hidden' : '' ?>
                    >
                        <?php foreach ($mensagens as $item): ?>
                            <?php $ehUsuario = $item['autor'] === 'USUARIO'; ?>
                            <article class="assistant-message<?= $ehUsuario ? ' is-user' : ' is-assistant' ?>">
                                <span class="assistant-message-author"><?= $ehUsuario ? 'Você' : 'Assistente' ?></span>
                                <p><?= htmlspecialchars($item['conteudo'], ENT_QUOTES, 'UTF-8') ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <div class="assistant-empty" data-estado-vazio <?= $conversa !== false ? 'hidden' : '' ?>>
                        <i class="bi bi-chat-square-text" aria-hidden="true"></i>
                        <p class="mb-0">Quando começar, vou perguntar o nome, a data, o local e o formato do campeonato.</p>
                    </div>

                    <p class="assistant-thinking small text-secondary" role="status" aria-live="polite" data-processando hidden>
                        <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                        <span data-processando-text>Preparando uma resposta…</span>
                    </p>

                    <form class="assistant-compose" data-form-assistente>
                        <label class="visually-hidden" for="mensagem-assistente">Sua mensagem</label>
                        <textarea
                            class="form-control"
                            id="mensagem-assistente"
                            name="mensagem"
                            rows="2"
                            maxlength="1000"
                            placeholder="Escreva sua resposta aqui…"
                            aria-describedby="ajuda-mensagem"
                            required
                            <?= $conversa === false ? 'disabled' : '' ?>
                        ></textarea>
                        <button class="btn btn-accent" type="submit" data-enviar-mensagem <?= $conversa === false ? 'disabled' : '' ?>>
                            <span class="d-none d-sm-inline">Enviar</span>
                            <i class="bi bi-send ms-sm-1" aria-hidden="true"></i>
                            <span class="visually-hidden d-sm-none">Enviar mensagem</span>
                        </button>
                        <p class="form-text mb-0" id="ajuda-mensagem">Até 1.000 caracteres. Enter envia; Shift+Enter pula linha.</p>
                    </form>
                </div>
            </section>

            <aside class="col-lg-3" aria-labelledby="resumo-titulo">
                <section class="assistant-panel assistant-summary">
                    <h2 class="h5 mb-1" id="resumo-titulo">Resumo provisório</h2>
                    <p class="small text-secondary mb-3" data-status-resumo aria-live="polite">
                        <?= $prontaParaRevisao ? 'Pronto para revisar' : 'Ainda faltam informações' ?>
                    </p>
                    <dl class="assistant-summary-list mb-0">
                        <?php foreach ($rotulosResumo as $campo => $rotulo): ?>
                            <div>
                                <dt><?= htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8') ?></dt>
                                <dd data-resumo-campo="<?= htmlspecialchars($campo, ENT_QUOTES, 'UTF-8') ?>">
                                    <?php
                                        $valor = $valoresResumo[$campo];
                                        if ($campo === 'data_inicio' || $campo === 'data_fim') {
                                            $valor = $valor !== '' && $valor !== 'Não informado'
                                                ? (new DateTimeImmutable($valor))->format('d/m/Y')
                                                : ($campo === 'data_fim' ? 'Não informado' : '');
                                        }
                                        if ($campo === 'classificados_por_grupo') {
                                            $valor = $valor . ((int) $valor === 1 ? 'º colocado' : ' primeiros');
                                        }
                                        echo htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
                                    ?>
                                </dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                    <div class="assistant-pending mt-3" data-pendencias>
                        <?php if ($pendentes !== []): ?>
                            <p class="small fw-bold mb-1">Ainda preciso saber:</p>
                            <ul class="small mb-0">
                                <?php foreach ($pendentes as $campo): ?>
                                    <li><?= htmlspecialchars(ConfiguracaoAssistenteCampeonato::ROTULOS_PENDENTES[$campo], ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="small mb-0">Você pode pedir ajustes antes de encerrar a revisão.</p>
                        <?php endif; ?>
                    </div>
                    <p class="small text-secondary border-top pt-3 mt-3 mb-0">
                        Os valores padrão são uma vez, dois grupos, dois classificados e categoria Livre. Imagem e locais adicionais podem ser informados depois no cadastro.
                    </p>
                </section>
            </aside>
        </div>
    </main>
    <script src="<?= BASE_URL ?>/assets/js/assistente-campeonato.js" defer></script>
</body>
</html>
