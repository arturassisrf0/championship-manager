<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gerenciar <?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?> | 1-2 Campeonatos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/gerenciar.css">
</head>
<body class="management-page">
    <a class="skip-link" href="#conteudo-gerenciamento">Pular para o conteúdo</a>
    <?php require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <?php
        $nomeCampeonatoNav = $campeonato['nome'];
        $itensNavegacao = [
            ['texto' => 'Meus campeonatos', 'url' => BASE_URL . '/home'],
            ['texto' => $nomeCampeonatoNav, 'url' => BASE_URL . '/campeonatos/' . (int) $campeonatoId . '/gerenciar'],
            ['texto' => 'Gerenciar'],
        ];
        $destinoVoltar = BASE_URL . '/home';
        $textoDestinoVoltar = 'meus campeonatos';
        require dirname(__DIR__) . '/layouts/navegacao-interna.php';
        $urlTelao = null;
        if (!empty($linkPublico) && preg_match('~/(?:c)/([^/?#]+)~', $linkPublico, $partesLink)) {
            $urlTelao = BASE_URL . '/tv/' . rawurlencode($partesLink[1]);
        }
    ?>

    <main id="conteudo-gerenciamento" class="container py-4 py-lg-5">
        <section class="tv-access-bar" aria-label="Acesso ao telão">
            <?php if ($urlTelao !== null): ?>
                <a class="btn btn-warning btn-lg tv-access-button" href="<?= htmlspecialchars($urlTelao, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                    <i class="bi bi-tv" aria-hidden="true"></i> Abrir telão
                </a>
                <button class="btn btn-outline-light" type="button" data-copy-url="<?= htmlspecialchars($urlTelao, ENT_QUOTES, 'UTF-8') ?>">Copiar link do telão</button>
                <button class="btn btn-outline-light" type="button" data-fullscreen>Tela cheia</button>
            <?php else: ?>
                <form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/link-publico" <?= !empty($campeonato['tem_link_publico']) ? 'data-confirm="O link anterior será invalidado. Gerar um novo link e abrir o telão?"' : '' ?>>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="acao" value="abrir_telao">
                    <?php if (!empty($campeonato['tem_link_publico'])): ?><input type="hidden" name="confirmar_substituicao" value="1"><?php endif; ?>
                    <button class="btn btn-warning btn-lg tv-access-button" type="submit"><i class="bi bi-tv" aria-hidden="true"></i> Abrir telão</button>
                </form>
            <?php endif; ?>
            <p class="small mb-0">Mostra o placar ao vivo em uma TV ou projetor.</p>
            <span class="small" data-tv-feedback role="status" aria-live="polite"></span>
        </section>
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <p class="text-secondary mb-1">Gerenciamento do campeonato</p>
                <h1 class="page-title mb-1"><?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></h1>
                <?php $statusCampeonato = \App\Core\Apresentacao::statusCampeonato($campeonato['status']); ?>
                <span class="status-badge status--<?= htmlspecialchars($statusCampeonato[1], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusCampeonato[0], ENT_QUOTES, 'UTF-8') ?></span>
                <details class="identity-editor mt-2"><summary>Editar nome e emblema</summary><form class="identity-form mt-2" method="post" enctype="multipart/form-data" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/identidade"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><label class="form-label" for="nome-campeonato">Nome</label><input class="form-control mb-2" id="nome-campeonato" name="nome" maxlength="255" value="<?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?>" required><label class="form-label" for="imagem-campeonato">Substituir emblema</label><input class="form-control mb-2" id="imagem-campeonato" type="file" name="imagem_arquivo" accept="image/jpeg,image/png,image/webp"><img class="upload-preview" src="<?= htmlspecialchars($campeonato['imagem_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>" alt="Previa do emblema" <?= empty($campeonato['imagem_url']) ? 'hidden' : '' ?>><button class="btn btn-sm btn-primary" type="submit">Salvar identidade</button></form></details>
            </div>
        </div>

        <?php if (!empty($sucesso)): ?><div class="alert alert-success" role="status"><?= htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (!empty($erro)): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (!empty($sorteioConcluido)): ?><div class="alert alert-success" role="status">Sorteio concluído: <?= (int)$sorteioConcluido ?> rodadas geradas.</div><?php endif; ?>

        <?php
            $todasPartidas = array_merge([], ...array_map(static fn($rodada) => $rodada['partidas'], $rodadas));
            $totalPartidas = count($todasPartidas);
            $partidasEncerradas = count(array_filter($todasPartidas, static fn($partida) => $partida['status'] === 'FINALIZADA'));
            $turnos = (int)($campeonato['turnos'] ?? 1);
            $textoFormato = match ($campeonato['formato'] ?? 'PONTOS_CORRIDOS') {
                'FASE_GRUPOS' => 'Fase de grupos · ' . (int)$campeonato['quantidade_grupos'] . ' grupos. A classificação é separada por grupo.',
                'MATA_MATA' => 'Mata-mata · vence quem ganhar o confronto; em caso de empate, indique o vencedor nos pênaltis.',
                'GRUPOS_MATA_MATA' => 'Fase de grupos · ' . (int)$campeonato['quantidade_grupos'] . ' grupos · ' . (int)($campeonato['classificados_por_grupo'] ?? 2) . ' times por grupo avançam ao mata-mata.',
                default => 'Pontos corridos · ' . ($turnos === 2 ? 'jogos de ida e volta.' : 'cada time enfrenta os demais uma vez.') . ' O número de rodadas depende da quantidade de times.',
            };
        ?>
        <section class="management-card mb-4" aria-labelledby="proximo-passo-titulo">
            <h2 class="h3" id="proximo-passo-titulo">Próximo passo</h2>
            <p class="small text-secondary"><?= htmlspecialchars($textoFormato, ENT_QUOTES, 'UTF-8') ?></p>
            <?php if (count($times) < 2): ?>
                <a class="progress-next" href="#inscricoes" data-management-tab="#inscricoes">
                    <strong>1. Compartilhe o link de inscrição</strong>
                    <span>As equipes cadastrarão seus próprios times e atletas. O cadastro manual pelo organizador é opcional.</span>
                </a>
            <?php elseif ($rodadas === []): ?>
                <a class="progress-next" href="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/sorteio">
                    <strong>2. Monte as partidas</strong>
                    <span>Organize os confrontos automaticamente ou crie-os manualmente.</span>
                </a>
            <?php elseif ($podeGerarProximaEtapa): ?>
                <form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/mata-mata/proxima-fase">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn btn-primary btn-lg" type="submit">
                        <?= $campeonato['formato'] === 'GRUPOS_MATA_MATA' && count(array_filter($rodadas, static fn($rodada) => $rodada['fase'] === 'MATA_MATA')) === 0 ? 'Gerar primeira fase do mata-mata' : 'Gerar próxima fase do mata-mata' ?>
                    </button>
                </form>
            <?php elseif ($totalPartidas === 0 || $partidasEncerradas < $totalPartidas): ?>
                <a class="progress-next" href="#rodadas" data-management-tab="#rodadas">
                    <strong>3. Registre e encerre as partidas</strong>
                    <span><?= $partidasEncerradas ?> de <?= $totalPartidas ?> partidas encerradas.</span>
                </a>
            <?php elseif (empty($campeonato['tem_link_publico'])): ?>
                <a class="progress-next" href="#compartilhar" data-management-tab="#compartilhar">
                    <strong>4. Compartilhe o campeonato</strong>
                    <span>Gere um link para os visitantes acompanharem os resultados.</span>
                </a>
            <?php else: ?>
                <p class="mb-0">Tudo pronto. Os jogos foram encerrados e o link para visitantes está ativo.</p>
            <?php endif; ?>
        </section>
        <?php if ($campeonato['status'] === 'EM_ANDAMENTO' && $totalPartidas > 0 && $partidasEncerradas === $totalPartidas && !$podeGerarProximaEtapa): ?>
            <form class="management-card mb-4" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/finalizar" data-confirm="Encerrar o campeonato? Confira a classificação e o resultado final.">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <p class="mb-2">Todas as partidas e fases foram encerradas.</p>
                <button class="btn btn-primary" type="submit">Encerrar campeonato e confirmar vencedor</button>
            </form>
        <?php endif; ?>

        <p id="descricao-navegacao-campeonato" class="visually-hidden">
            As primeiras quatro abas são as etapas principais. As quatro últimas são opções de configuração, documentos e compartilhamento.
        </p>
        <ul class="nav nav-pills management-tabs mb-3" role="tablist" aria-label="Seções do campeonato" aria-describedby="descricao-navegacao-campeonato">
            <li class="management-tabs-heading" role="presentation" aria-hidden="true">Etapas principais</li>
            <li class="nav-item" role="presentation"><button class="nav-link active" id="tab-visao" data-bs-toggle="tab" data-bs-target="#visao" type="button" role="tab" aria-controls="visao" aria-selected="true">Visão geral</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" id="tab-times" data-bs-toggle="tab" data-bs-target="#times" type="button" role="tab" aria-controls="times" aria-selected="false">Times</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" id="tab-rodadas" data-bs-toggle="tab" data-bs-target="#rodadas" type="button" role="tab" aria-controls="rodadas" aria-selected="false">Partidas</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" id="tab-chaves" data-bs-toggle="tab" data-bs-target="#chaves" type="button" role="tab" aria-controls="chaves" aria-selected="false">Chaves</button></li>
            <li class="management-tabs-heading management-tabs-heading--secondary" role="presentation" aria-hidden="true">Outras opções</li>
            <li class="nav-item" role="presentation"><button class="nav-link" id="tab-configuracoes" data-bs-toggle="tab" data-bs-target="#configuracoes" type="button" role="tab" aria-controls="configuracoes" aria-selected="false">Configurações</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" id="tab-regulamento" data-bs-toggle="tab" data-bs-target="#regulamento" type="button" role="tab" aria-controls="regulamento" aria-selected="false">Regulamento</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" id="tab-inscricoes" data-bs-toggle="tab" data-bs-target="#inscricoes" type="button" role="tab" aria-controls="inscricoes" aria-selected="false">Inscrições</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" id="tab-compartilhar" data-bs-toggle="tab" data-bs-target="#compartilhar" type="button" role="tab" aria-controls="compartilhar" aria-selected="false">Compartilhar</button></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane fade show active" id="visao" role="tabpanel" aria-labelledby="tab-visao" tabindex="0">
        <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
            <div class="col"><div class="management-card summary-card"><div><strong class="fs-4 d-block"><?= is_array($times) ? count($times) : '—' ?></strong><div class="text-secondary">Times</div></div><span class="summary-icon"><i class="bi bi-shield" aria-hidden="true"></i></span></div></div>
            <div class="col"><div class="management-card summary-card"><div><strong class="fs-4 d-block"><?= is_array($rodadas) ? count($rodadas) : '—' ?></strong><div class="text-secondary">Rodadas</div></div><span class="summary-icon"><i class="bi bi-collection" aria-hidden="true"></i></span></div></div>
            <div class="col"><div class="management-card summary-card"><div><strong class="fs-4 d-block"><?= is_array($times) ? array_sum(array_map(static fn($time) => count($time['atletas']), $times)) : '—' ?></strong><div class="text-secondary">Atletas</div></div><span class="summary-icon"><i class="bi bi-people" aria-hidden="true"></i></span></div></div>
            <div class="col"><div class="management-card summary-card"><div><strong class="fs-4 d-block"><?= is_array($rodadas) ? array_sum(array_map(static fn($rodada) => count($rodada['partidas']), $rodadas)) : '—' ?></strong><div class="text-secondary">Partidas</div></div><span class="summary-icon"><i class="bi bi-calendar-event" aria-hidden="true"></i></span></div></div>
        </div>

        <?php if (!$exibirClassificacao && $campeao): ?><div class="alert alert-success mb-4" role="status"><strong>Campeão: <?= htmlspecialchars($campeao['nome'], ENT_QUOTES, 'UTF-8') ?></strong></div><?php endif; ?>
        <?php if ($exibirClassificacao): ?><section class="management-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><div><h2 class="h3 mb-1">Classificação</h2><p class="text-secondary mb-0"><?= in_array($campeonato['formato'], ['FASE_GRUPOS','GRUPOS_MATA_MATA'], true) ? 'Classificação separada por grupo.' : 'Vitória vale 3 pontos e empate vale 1.' ?></p></div>
            </div>
            <?php if ($campeao): ?><div class="alert alert-success mt-3 mb-0" role="status"><strong>Campeão: <?= htmlspecialchars($campeao['nome'], ENT_QUOTES, 'UTF-8') ?></strong></div><?php endif; ?>
            <?php foreach ($campeoesGrupos as $grupo => $vencedor): ?><div class="alert alert-success mt-3 mb-0" role="status"><strong>Vencedor do grupo <?= htmlspecialchars($grupo, ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($vencedor['nome'], ENT_QUOTES, 'UTF-8') ?></strong></div><?php endforeach; ?>
            <?php if ($campeonato['status'] === 'FINALIZADO' && $campeao === null && $campeoesGrupos === [] && $classificacao !== []): ?><div class="alert alert-warning mt-3 mb-0">Empate nos critérios disponíveis; não há vencedor único.</div><?php endif; ?>
            <div class="table-responsive mt-3"><table class="table table-sm align-middle mb-0"><thead><tr><th>#</th><th>Time</th><th>J</th><th>V</th><th>E</th><th>D</th><th>GP</th><th>GC</th><th>SG</th><th>Pts</th></tr></thead><tbody><?php $grupoAtual=null; $posicaoGrupo=0; $classificadosPorGrupo=(int)($campeonato['classificados_por_grupo'] ?? 2); foreach ($classificacao as $linha): if ($linha['grupo'] !== $grupoAtual): $grupoAtual=$linha['grupo']; $posicaoGrupo=0; if ($grupoAtual !== null): ?><tr class="table-light"><th colspan="10">Grupo <?= htmlspecialchars($grupoAtual, ENT_QUOTES, 'UTF-8') ?></th></tr><?php endif; endif; $posicaoGrupo++; $classificado=$grupoAtual!==null && $posicaoGrupo <= $classificadosPorGrupo; ?><tr class="<?= $classificado ? 'table-success' : '' ?>" data-time-id="<?= (int)$linha['id'] ?>"><th><?= $posicaoGrupo ?><?= $classificado ? ' <span class="visually-hidden">Classificado</span>' : '' ?></th><td><span class="round-team"><?php if (!empty($linha['imagem_url'])): ?><img class="round-team-logo" src="<?= htmlspecialchars($linha['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" data-hide-on-error><?php endif; ?><?= htmlspecialchars($linha['nome'], ENT_QUOTES, 'UTF-8') ?></span></td><td><?= (int)$linha['jogos'] ?></td><td><?= (int)$linha['vitorias'] ?></td><td><?= (int)$linha['empates'] ?></td><td><?= (int)$linha['derrotas'] ?></td><td><?= (int)$linha['gols_pro'] ?></td><td><?= (int)$linha['gols_contra'] ?></td><td><?= (int)$linha['saldo'] ?></td><td><strong><?= (int)$linha['pontos'] ?></strong></td></tr><?php endforeach; ?></tbody></table></div>
        </section><?php endif; ?>
            </div>
            <div class="tab-pane fade" id="times" role="tabpanel" aria-labelledby="tab-times" tabindex="0">
        <section class="management-card mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div><h2 class="h3 mb-1">Times participantes</h2><p class="text-secondary mb-0">Elencos, números de camisa e imagens.</p></div>
                <?php if ($times !== []): ?><a class="btn btn-outline-primary" href="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/times/novo"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Adicionar time</a><?php endif; ?>
            </div>

            <?php if ($times === false): ?>
                <div class="alert alert-danger mb-0">Não foi possível carregar os times.</div>
            <?php elseif ($times === []): ?>
                <div class="text-center text-secondary py-4"><p class="mb-3">Ainda não há times confirmados. Compartilhe o link de inscrição ou, se necessário, cadastre uma equipe diretamente.</p><a class="btn btn-outline-primary me-2" href="#inscricoes" data-management-tab="#inscricoes">Abrir link de inscrição</a><a class="btn btn-primary" href="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/times/novo"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Cadastro opcional pelo organizador</a></div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($times as $time): ?>
                        <div class="col-md-6 col-xl-4">
                            <article class="p-3 h-100 border rounded-3">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <h3 class="h5 mb-0"><?php if ($time['imagem_url']): ?><img class="management-team-logo" src="<?= htmlspecialchars($time['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt=""><?php else: ?><i class="bi bi-shield me-2 text-primary" aria-hidden="true"></i><?php endif; ?><?= htmlspecialchars($time['nome'], ENT_QUOTES, 'UTF-8') ?></h3>
                                    <span class="badge text-bg-light"><?= count($time['atletas']) ?> atletas</span>
                                </div>
                                <?php if ($time['atletas'] === []): ?>
                                    <p class="small text-secondary mt-3 mb-0">Nenhum atleta cadastrado.</p>
                                <?php else: ?>
                                    <?php foreach ($time['atletas'] as $atleta): ?>
                                        <div class="team-player d-flex flex-wrap justify-content-between align-items-start gap-2 small">
                                            <?php $idadeAtleta = null; $avisoAtleta = ''; if (!empty($atleta['data_nascimento']) && !empty($campeonato['data_referencia'])) { $nascimentoAtleta = new DateTimeImmutable($atleta['data_nascimento']); $referenciaAtleta = new DateTimeImmutable($campeonato['data_referencia']); $idadeAtleta = \App\Domain\CategoriaSub::idadeEmAnos($nascimentoAtleta, $referenciaAtleta); $avisoAtleta = $idadeAtleta !== null ? \App\Domain\CategoriaSub::mensagemCategoria((string)($campeonato['categoria'] ?? 'Livre'), $idadeAtleta) : ''; } ?>
                                            <span><?= !empty($atleta['numero']) ? (int) $atleta['numero'] . ' · ' : '' ?><?= htmlspecialchars($atleta['nome'], ENT_QUOTES, 'UTF-8') ?> <span class="text-secondary">· <?= htmlspecialchars($atleta['posicao'], ENT_QUOTES, 'UTF-8') ?> · CPF <?= htmlspecialchars(\App\Domain\Cpf::mascarado((string)($atleta['cpf'] ?? '')), ENT_QUOTES, 'UTF-8') ?><?= $idadeAtleta !== null ? ' · ' . $idadeAtleta . ' anos' : '' ?></span><?php if ($avisoAtleta): ?><span class="text-danger d-block"><strong>Atenção:</strong> <?= htmlspecialchars($avisoAtleta, ENT_QUOTES, 'UTF-8') ?><?php if (!empty($atleta['excecao_sub'])): ?> · Exceção aprovada.<?php endif; ?></span><?php if ($avisoAtleta && empty($atleta['excecao_sub'])): ?><form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/times/<?= (int)$time['id'] ?>/atletas/<?= (int)$atleta['id'] ?>/excecao"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><label class="form-label" for="excecao-atleta-<?= (int)$atleta['id'] ?>">Justificativa da exceção</label><textarea class="form-control form-control-sm mb-2" id="excecao-atleta-<?= (int)$atleta['id'] ?>" name="justificativa" required></textarea><button class="btn btn-sm btn-warning" type="submit">Aprovar exceção</button></form><?php endif; ?><?php endif; ?></span>
                                            <div class="d-flex align-items-center gap-2">
                                                <details>
                                                    <summary class="btn btn-sm btn-outline-secondary">Editar atleta</summary>
                                                    <form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/times/<?= (int)$time['id'] ?>/atletas/<?= (int)$atleta['id'] ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                        <label class="form-label" for="nome-atleta-<?= (int)$atleta['id'] ?>">Nome</label>
                                                        <input class="form-control form-control-sm mb-2" id="nome-atleta-<?= (int)$atleta['id'] ?>" name="nome" maxlength="255" value="<?= htmlspecialchars($atleta['nome'], ENT_QUOTES, 'UTF-8') ?>" required>
                                                        <label class="form-label" for="numero-atleta-<?= (int)$atleta['id'] ?>">Número <span class="text-secondary">(opcional)</span></label>
                                                        <input class="form-control form-control-sm mb-2" id="numero-atleta-<?= (int)$atleta['id'] ?>" name="numero" type="number" min="1" max="99" value="<?= htmlspecialchars((string)($atleta['numero'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                                        <label class="form-label" for="cpf-atleta-<?= (int)$atleta['id'] ?>">CPF</label>
                                                        <input class="form-control form-control-sm mb-2" id="cpf-atleta-<?= (int)$atleta['id'] ?>" name="cpf" maxlength="14" required value="<?= htmlspecialchars(\App\Domain\Cpf::mascarado((string)($atleta['cpf'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" data-cpf-mask>
                                                        <label class="form-label" for="nascimento-atleta-<?= (int)$atleta['id'] ?>">Data de nascimento</label>
                                                        <input class="form-control form-control-sm mb-2" id="nascimento-atleta-<?= (int)$atleta['id'] ?>" name="data_nascimento" type="date" required value="<?= htmlspecialchars((string)($atleta['data_nascimento'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                                        <label class="form-label" for="posicao-atleta-<?= (int)$atleta['id'] ?>">Posição</label>
                                                        <select class="form-select form-select-sm mb-2" id="posicao-atleta-<?= (int)$atleta['id'] ?>" name="posicao" required>
                                                            <?php foreach (['Goleiro', 'Fixo', 'Ala', 'Pivô'] as $posicao): ?><option value="<?= htmlspecialchars($posicao, ENT_QUOTES, 'UTF-8') ?>" <?= $atleta['posicao'] === $posicao ? 'selected' : '' ?>><?= htmlspecialchars($posicao, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                                                        </select>
                                                        <button class="btn btn-sm btn-primary" type="submit">Salvar atleta</button>
                                                    </form>
                                                </details>
                                                <form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/times/<?= (int)$time['id'] ?>/atletas/<?= (int)$atleta['id'] ?>/excluir" data-confirm="Remover este atleta do time? Atletas usados em súmulas não podem ser removidos.">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                    <button class="btn btn-sm btn-outline-danger" type="submit">Remover</button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <details class="identity-editor mt-3"><summary>Editar nome e escudo</summary><form class="identity-form mt-2" method="post" enctype="multipart/form-data" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/times/<?= (int)$time['id'] ?>/identidade"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><label class="form-label" for="nome-time-<?= (int)$time['id'] ?>">Nome</label><input class="form-control mb-2" id="nome-time-<?= (int)$time['id'] ?>" name="nome" maxlength="255" value="<?= htmlspecialchars($time['nome'], ENT_QUOTES, 'UTF-8') ?>" required><label class="form-label" for="imagem-time-<?= (int)$time['id'] ?>">Substituir escudo</label><input class="form-control mb-2" id="imagem-time-<?= (int)$time['id'] ?>" type="file" name="imagem_arquivo" accept="image/jpeg,image/png,image/webp"><img class="upload-preview" src="<?= htmlspecialchars($time['imagem_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>" alt="Previa do escudo" <?= empty($time['imagem_url']) ? 'hidden' : '' ?>><button class="btn btn-sm btn-primary" type="submit">Salvar identidade</button></form></details>
                                <details class="mt-3">
                                    <summary class="btn btn-sm btn-outline-primary">Adicionar atleta</summary>
                                    <form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/times/<?= (int)$time['id'] ?>/atletas">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <label class="form-label" for="novo-nome-atleta-<?= (int)$time['id'] ?>">Nome</label>
                                        <input class="form-control form-control-sm mb-2" id="novo-nome-atleta-<?= (int)$time['id'] ?>" name="nome" maxlength="255" required>
                                        <label class="form-label" for="novo-numero-atleta-<?= (int)$time['id'] ?>">Número <span class="text-secondary">(opcional)</span></label>
                                        <input class="form-control form-control-sm mb-2" id="novo-numero-atleta-<?= (int)$time['id'] ?>" name="numero" type="number" min="1" max="99">
                                        <label class="form-label" for="novo-cpf-atleta-<?= (int)$time['id'] ?>">CPF</label>
                                        <input class="form-control form-control-sm mb-2" id="novo-cpf-atleta-<?= (int)$time['id'] ?>" name="cpf" maxlength="14" required data-cpf-mask>
                                        <label class="form-label" for="novo-nascimento-atleta-<?= (int)$time['id'] ?>">Data de nascimento</label>
                                        <input class="form-control form-control-sm mb-2" id="novo-nascimento-atleta-<?= (int)$time['id'] ?>" name="data_nascimento" type="date" required>
                                        <label class="form-label" for="nova-posicao-atleta-<?= (int)$time['id'] ?>">Posição</label>
                                        <select class="form-select form-select-sm mb-2" id="nova-posicao-atleta-<?= (int)$time['id'] ?>" name="posicao" required>
                                            <?php foreach (['Goleiro', 'Fixo', 'Ala', 'Pivô'] as $posicao): ?><option value="<?= htmlspecialchars($posicao, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($posicao, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                                        </select>
                                        <button class="btn btn-sm btn-primary" type="submit">Adicionar atleta</button>
                                    </form>
                                </details>
                                <form class="mt-3" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/times/<?= (int)$time['id'] ?>/excluir" data-confirm="Excluir este time? Times que participam de partidas não podem ser removidos.">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Excluir time</button>
                                </form>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        </div>
            <div class="tab-pane fade" id="rodadas" role="tabpanel" aria-labelledby="tab-rodadas" tabindex="0">
        <section class="management-card" id="painel-rodadas">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div><h2 class="h3 mb-1">Rodadas e partidas</h2><p class="text-secondary mb-0">Sorteie os jogos ou agende uma partida. Na súmula, registre gols, cartões e faltas.</p></div>
                <?php $maxRodadas = (count($times) % 2 === 0 ? count($times) - 1 : count($times)) * (int)($campeonato['turnos'] ?? 1); if (($campeonato['formato'] ?? '') === 'PONTOS_CORRIDOS' && count($times) >= 2 && $rodadas !== [] && count($rodadas) < $maxRodadas): ?>
                    <form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/rodadas">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Criar próxima rodada</button>
                    </form>
                <?php if ($rodadas !== []): ?><form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/rodadas/excluir" data-confirm-value="REMOVER"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Remover rodadas para refazer</button></form><?php endif; ?>
                <?php elseif (count($times) < 2): ?>
                    <span class="small text-secondary">Cadastre pelo menos 2 times para criar rodadas.</span>
                <?php endif; ?>
            </div>

            <?php if ($rodadas === false): ?>
                <div class="alert alert-danger">Não foi possível carregar as rodadas.</div>
            <?php elseif ($rodadas === []): ?>
                <div class="text-center text-secondary py-4">
                    <?php if (count($times) >= 2): ?>
                        <p class="mb-3">Ainda não há rodadas. Faça o sorteio para montar os confrontos automaticamente.</p>
                        <a class="btn btn-primary" href="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/sorteio"><i class="bi bi-shuffle me-1" aria-hidden="true"></i>Ir para o sorteio</a>
                    <?php else: ?>
                        <p class="mb-3">Cadastre pelo menos 2 times para liberar a criação de rodadas e partidas.</p>
                        <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/times/novo"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Adicionar time</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="accordion" id="accordion-rodadas">
                    <?php foreach ($rodadas as $indice => $rodada): ?>
                        <div class="accordion-item">
                            <h3 class="accordion-header" id="heading-rodada-<?= (int) $rodada['id'] ?>">
                                <?php $tituloEtapa = match ($rodada['fase']) {
                                    'GRUPOS' => 'Grupo ' . $rodada['grupo'] . ' · Rodada ' . (int)$rodada['etapa'],
                                    'MATA_MATA' => 'Mata-mata · ' . match (count($rodada['partidas'])) { 1 => 'Final', 2 => 'Semifinais', 4 => 'Quartas de final', 8 => 'Oitavas de final', default => 'Etapa ' . (int)$rodada['etapa'] },
                                    default => 'Rodada ' . (int)$rodada['numero'],
                                }; ?>
                                <button class="accordion-button <?= $indice > 0 ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#rodada-<?= (int) $rodada['id'] ?>" aria-controls="rodada-<?= (int) $rodada['id'] ?>" aria-expanded="<?= $indice === 0 ? 'true' : 'false' ?>">
                                    <?= htmlspecialchars($tituloEtapa, ENT_QUOTES, 'UTF-8') ?> <span class="badge text-bg-light ms-2"><?= count($rodada['partidas']) ?> partidas</span>
                                </button>
                            </h3>
                            <div id="rodada-<?= (int) $rodada['id'] ?>" class="accordion-collapse collapse <?= $indice === 0 ? 'show' : '' ?>" data-bs-parent="#accordion-rodadas">
                                <div class="accordion-body">
                                    <?php if ($rodada['partidas'] === []): ?><p class="text-secondary">Ainda não há partidas nesta rodada.</p><?php endif; ?>
                                    <div class="d-grid gap-3">
                                        <?php foreach ($rodada['partidas'] as $partida): ?>
                                            <?php $statusPartida = \App\Core\Apresentacao::statusPartida($partida['status']); ?>
                                            <article class="round-match">
                                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                                    <div>
                                                        <span class="round-team"><?php if (!empty($partida['imagem_mandante'])): ?><img class="round-team-logo" src="<?= htmlspecialchars($partida['imagem_mandante'], ENT_QUOTES, 'UTF-8') ?>" alt="" data-hide-on-error><?php endif; ?><span class="fw-semibold"><?= htmlspecialchars($partida['time_mandante'], ENT_QUOTES, 'UTF-8') ?></span></span>
                                                        <strong class="mx-2 scoreline"><?= (int) $partida['gols_time_mandante'] ?> x <?= (int) $partida['gols_time_visitante'] ?></strong>
                                                        <span class="round-team"><?php if (!empty($partida['imagem_visitante'])): ?><img class="round-team-logo" src="<?= htmlspecialchars($partida['imagem_visitante'], ENT_QUOTES, 'UTF-8') ?>" alt="" data-hide-on-error><?php endif; ?><span class="fw-semibold"><?= htmlspecialchars($partida['time_visitante'], ENT_QUOTES, 'UTF-8') ?></span></span>
                                                        <div class="small text-secondary mt-1"><?= (new DateTimeImmutable($partida['data_hora']))->format('d/m/Y H:i') ?></div>
                                                    </div>
                                                    <span id="status-partida-<?= (int)$partida['id'] ?>" class="badge status-badge status--<?= htmlspecialchars($statusPartida[1], ENT_QUOTES, 'UTF-8') ?>" aria-live="polite"><?= htmlspecialchars($statusPartida[0], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <?php if (!empty($partida['horario_publicado'])): ?>
                                                        <div class="mt-2 d-flex flex-wrap gap-1">
                                                            <span class="badge <?= !empty($partida['confirmacao_mandante_em']) ? 'text-bg-success' : 'text-bg-warning' ?>"><?= htmlspecialchars($partida['time_mandante'], ENT_QUOTES, 'UTF-8') ?>: <?= !empty($partida['confirmacao_mandante_em']) ? 'confirmado' : 'pendente' ?></span>
                                                            <span class="badge <?= !empty($partida['confirmacao_visitante_em']) ? 'text-bg-success' : 'text-bg-warning' ?>"><?= htmlspecialchars($partida['time_visitante'], ENT_QUOTES, 'UTF-8') ?>: <?= !empty($partida['confirmacao_visitante_em']) ? 'confirmado' : 'pendente' ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($partida['status'] === 'AGENDADA'): ?>
                                                    <details class="mb-3">
                                                        <summary class="btn btn-outline-secondary">Editar dados da partida</summary>
                                                        <p class="small text-secondary mt-2">Horário, local, árbitros, capitães e saída de bola.</p>
                                                        <form class="row g-2 align-items-end mt-1" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/editar">
                                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                            <input type="hidden" name="id_time_mandante" value="<?= (int)$partida['id_time_mandante'] ?>">
                                                            <input type="hidden" name="id_time_visitante" value="<?= (int)$partida['id_time_visitante'] ?>">
                                                            <div class="col-md-5">
                                                                <label class="form-label small" for="editar-data-<?= (int)$partida['id'] ?>">Data e hora</label>
                                                                <input class="form-control form-control-sm" id="editar-data-<?= (int)$partida['id'] ?>" name="data_hora" type="datetime-local" value="<?= (new DateTimeImmutable($partida['data_hora']))->format('Y-m-d\TH:i') ?>" required>
                                                            </div>
                                                            <div class="col-md-5"><label class="form-label small" for="editar-local-<?= (int)$partida['id'] ?>">Local</label><select class="form-select form-select-sm" id="editar-local-<?= (int)$partida['id'] ?>" name="id_local"><option value="">Local a confirmar</option><?php foreach ($locais as $local): ?><option value="<?= (int)$local['id'] ?>" <?= (int)($partida['id_local'] ?? 0) === (int)$local['id'] ? 'selected' : '' ?>><?= htmlspecialchars($local['nome'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                                                            <div class="col-md-2"><button class="btn btn-primary btn-sm w-100" type="submit">Salvar</button></div>
                                                        </form>
                                                        <form class="row g-2 mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/dados">
                                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                            <input type="hidden" name="id_local" value="<?= (int)($partida['id_local'] ?? 0) ?>">
                                                            <div class="col-md-6"><label class="form-label small" for="arbitro-<?= (int)$partida['id'] ?>">Árbitro principal</label><input class="form-control form-control-sm" id="arbitro-<?= (int)$partida['id'] ?>" name="arbitro_principal" maxlength="255" value="<?= htmlspecialchars($partida['arbitro_principal'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                                                            <div class="col-md-6"><label class="form-label small" for="auxiliar-<?= (int)$partida['id'] ?>">Árbitro auxiliar / mesário</label><input class="form-control form-control-sm" id="auxiliar-<?= (int)$partida['id'] ?>" name="arbitro_auxiliar" maxlength="255" value="<?= htmlspecialchars($partida['arbitro_auxiliar'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                                                            <div class="col-md-12"><label class="form-label small" for="saida-<?= (int)$partida['id'] ?>">Time que começa com a bola</label><select class="form-select form-select-sm" id="saida-<?= (int)$partida['id'] ?>" name="id_time_saida_bola"><option value="">A definir</option><option value="<?= (int)$partida['id_time_mandante'] ?>" <?= (int)($partida['id_time_saida_bola'] ?? 0)===(int)$partida['id_time_mandante']?'selected':'' ?>><?= htmlspecialchars($partida['time_mandante'], ENT_QUOTES, 'UTF-8') ?></option><option value="<?= (int)$partida['id_time_visitante'] ?>" <?= (int)($partida['id_time_saida_bola'] ?? 0)===(int)$partida['id_time_visitante']?'selected':'' ?>><?= htmlspecialchars($partida['time_visitante'], ENT_QUOTES, 'UTF-8') ?></option></select></div>
                                                            <?php $mandanteAtletas=[];$visitanteAtletas=[]; foreach($times as $timeOpcao){if((int)$timeOpcao['id']===(int)$partida['id_time_mandante'])$mandanteAtletas=$timeOpcao['atletas'];if((int)$timeOpcao['id']===(int)$partida['id_time_visitante'])$visitanteAtletas=$timeOpcao['atletas'];} ?>
                                                            <div class="col-md-6"><label class="form-label small" for="capitao-mandante-<?= (int)$partida['id'] ?>">Capitão mandante</label><select class="form-select form-select-sm" id="capitao-mandante-<?= (int)$partida['id'] ?>" name="id_capitao_mandante"><option value="">A definir</option><?php foreach($mandanteAtletas as $atletaCapitao):?><option value="<?= (int)$atletaCapitao['id'] ?>" <?= (int)($partida['id_capitao_mandante'] ?? 0)===(int)$atletaCapitao['id']?'selected':'' ?>><?= htmlspecialchars($atletaCapitao['nome'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach;?></select></div>
                                                            <div class="col-md-6"><label class="form-label small" for="capitao-visitante-<?= (int)$partida['id'] ?>">Capitão visitante</label><select class="form-select form-select-sm" id="capitao-visitante-<?= (int)$partida['id'] ?>" name="id_capitao_visitante"><option value="">A definir</option><?php foreach($visitanteAtletas as $atletaCapitao):?><option value="<?= (int)$atletaCapitao['id'] ?>" <?= (int)($partida['id_capitao_visitante'] ?? 0)===(int)$atletaCapitao['id']?'selected':'' ?>><?= htmlspecialchars($atletaCapitao['nome'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach;?></select></div>
                                                            <div class="col-md-12"><button class="btn btn-sm btn-primary" type="submit">Salvar árbitros e saída de bola</button></div>
                                                        </form>
                                                        <form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/horario-publicar"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm <?= !empty($partida['horario_publicado'])?'btn-outline-success':'btn-outline-primary' ?>" type="submit"><?= !empty($partida['horario_publicado'])?'Horário publicado':'Publicar horário' ?></button></form>
                                                    </details>
                                                <?php endif; ?>
                                                <?php if ($partida['fase'] === 'MATA_MATA'): ?><div class="mb-3"><label class="form-label small" for="vencedor-desempate-<?= (int)$partida['id'] ?>">Se empatar, escolha quem venceu nos pênaltis</label><select class="form-select form-select-sm" id="vencedor-desempate-<?= (int)$partida['id'] ?>" data-vencedor-desempate><option value="">Selecione se houver empate</option><option value="<?= (int)$partida['id_time_mandante'] ?>"><?= htmlspecialchars($partida['time_mandante'], ENT_QUOTES, 'UTF-8') ?></option><option value="<?= (int)$partida['id_time_visitante'] ?>"><?= htmlspecialchars($partida['time_visitante'], ENT_QUOTES, 'UTF-8') ?></option></select></div><?php endif; ?>
                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    <a class="btn btn-sm btn-outline-primary" aria-label="Abrir súmula para registrar gols, cartões e faltas" href="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/partidas/<?= (int) $partida['id'] ?>/sumula"><i class="bi bi-clipboard2-check me-1" aria-hidden="true"></i>Abrir súmula</a>
                                                    <?php if ($partida['status'] === 'AGENDADA'): ?><form data-ajax-status method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/status"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="acao" value="INICIAR"><button class="btn btn-sm btn-primary" type="submit">Iniciar partida</button></form><?php elseif ($partida['status'] === 'EM_ANDAMENTO'): ?><form data-ajax-status method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/status"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="acao" value="ENCERRAR"><button class="btn btn-sm btn-primary" type="submit">Encerrar</button></form><?php elseif ($partida['status'] === 'FINALIZADA'): ?><form data-ajax-status method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/status"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="acao" value="REABRIR"><button class="btn btn-sm btn-outline-secondary" type="submit">Reabrir para corrigir</button></form><?php endif; ?><details><summary class="btn btn-outline-secondary"><i class="bi bi-three-dots-vertical me-1" aria-hidden="true"></i>Mais ações</summary><form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/excluir" data-confirm="Excluir esta partida e os eventos vinculados?"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Excluir partida</button></form></details>
                                                </div>
                                            </article>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php if (($campeonato['formato'] ?? '') === 'PONTOS_CORRIDOS' && is_array($times) && count($times) >= 2): ?>
                                        <form class="row g-2 align-items-end border-top mt-3 pt-3" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/rodadas/<?= (int) $rodada['id'] ?>/partidas">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <div class="col-md-2"><label class="form-label small" for="mandante-<?= (int) $rodada['id'] ?>">Mandante</label><select class="form-select form-select-sm" id="mandante-<?= (int) $rodada['id'] ?>" name="id_time_mandante" required><?php foreach ($times as $time): ?><option value="<?= (int) $time['id'] ?>"><?= htmlspecialchars($time['nome'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                                            <div class="col-md-2"><label class="form-label small" for="visitante-<?= (int) $rodada['id'] ?>">Visitante</label><select class="form-select form-select-sm" id="visitante-<?= (int) $rodada['id'] ?>" name="id_time_visitante" required><?php foreach ($times as $time): ?><option value="<?= (int) $time['id'] ?>"><?= htmlspecialchars($time['nome'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                                            <div class="col-md-3"><label class="form-label small" for="data-<?= (int) $rodada['id'] ?>">Data e hora</label><input class="form-control form-control-sm" id="data-<?= (int) $rodada['id'] ?>" name="data_hora" type="datetime-local" required></div>
                                            <div class="col-md-3"><label class="form-label small" for="local-<?= (int) $rodada['id'] ?>">Local</label><select class="form-select form-select-sm" id="local-<?= (int) $rodada['id'] ?>" name="id_local"><option value="">Local a confirmar</option><?php foreach ($locais as $local): ?><option value="<?= (int)$local['id'] ?>"><?= htmlspecialchars($local['nome'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                                            <div class="col-md-2"><button class="btn btn-primary btn-sm w-100" type="submit">Agendar</button></div>
                                        </form>
                                    <?php elseif (($campeonato['formato'] ?? '') !== 'PONTOS_CORRIDOS'): ?>
                                        <p class="small text-secondary border-top mt-3 pt-3 mb-0">Os confrontos deste formato sao criados pelo sorteio e pelo avancamento de fase.</p>
                                    <?php else: ?>
                                        <p class="small text-secondary border-top mt-3 pt-3 mb-0">Cadastre pelo menos dois times para agendar uma partida.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
            </div>
            <div class="tab-pane fade" id="configuracoes" role="tabpanel" aria-labelledby="tab-configuracoes" tabindex="0">
                <?php if (!empty($avisoConfiguracao)): ?><div class="alert alert-warning" role="alert"><?= htmlspecialchars($avisoConfiguracao, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <section class="management-card mb-4">
                    <h2 class="h3">Editar campeonato</h2>
                    <p class="text-secondary">Se já houver sorteio ou partidas, alterar grupos pode exigir refazer as rodadas.</p>
                    <form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/configuracoes">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="categoria-campeonato">Categoria / SUB</label><select class="form-select" id="categoria-campeonato" name="categoria" required><?php foreach (['Livre','Sub-9','Sub-11','Sub-13','Sub-15','Sub-17','Sub-20','Veterano'] as $categoria): ?><option value="<?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?>" <?= ($campeonato['categoria'] ?? 'Livre') === $categoria ? 'selected' : '' ?>><?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-6"><label class="form-label" for="data-referencia-campeonato">Data de referência da idade</label><input class="form-control" id="data-referencia-campeonato" name="data_referencia" type="date" value="<?= htmlspecialchars(substr((string)($campeonato['data_referencia'] ?? date('Y-12-31')), 0, 10), ENT_QUOTES, 'UTF-8') ?>" required><div class="form-text">A idade é calculada nessa data.</div></div>
                            <div class="col-md-6"><label class="form-label" for="grupos-campeonato">Quantidade de grupos</label><input class="form-control" id="grupos-campeonato" name="quantidade_grupos" type="number" min="1" max="8" value="<?= (int)($campeonato['quantidade_grupos'] ?? 2) ?>" required></div>
                            <div class="col-md-6"><label class="form-label" for="classificados-campeonato">Equipes classificadas por grupo</label><input class="form-control" id="classificados-campeonato" name="classificados_por_grupo" type="number" min="1" value="<?= (int)($campeonato['classificados_por_grupo'] ?? 2) ?>" required></div>
                            <div class="col-12"><div class="form-check"><input class="form-check-input" id="disputa-terceiro-lugar" name="disputa_terceiro_lugar" type="checkbox" value="1" <?= !empty($campeonato['disputa_terceiro_lugar']) ? 'checked' : '' ?>><label class="form-check-label" for="disputa-terceiro-lugar">Criar disputa de 3º lugar no mata-mata</label></div></div>
                            <div class="col-md-6"><label class="form-label" for="duracao-periodo">Duração de cada período (minutos)</label><input class="form-control" id="duracao-periodo" name="duracao_periodo_minutos" type="number" min="1" max="120" value="<?= (int)($campeonato['duracao_periodo_minutos'] ?? 20) ?>" required></div>
                            <div class="col-md-6"><div class="form-check mt-4"><input class="form-check-input" id="prorrogacao-permitida" name="prorrogacao_permitida" type="checkbox" value="1" <?= !empty($campeonato['prorrogacao_permitida']) ? 'checked' : '' ?>><label class="form-check-label" for="prorrogacao-permitida">Permitir prorrogação</label></div></div>
                            <div class="col-12"><label class="form-label" for="descricao-campeonato">Descrição</label><textarea class="form-control" id="descricao-campeonato" name="descricao" rows="6" maxlength="10000"><?= htmlspecialchars($campeonato['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea><button class="btn btn-sm btn-outline-secondary mt-2" type="button" data-modelo-descricao-gerenciar>Usar modelo pronto</button></div>
                        </div>
                        <fieldset class="mt-4">
                            <legend class="h5">Critérios de desempate</legend>
                            <p class="text-secondary small">Use os botões para colocar o critério mais importante primeiro.</p>
                            <ol class="list-group mb-3" id="lista-criterios">
                                <?php $nomesCriterios = ['PONTOS'=>'Pontos','VITORIAS'=>'Vitórias','SALDO_GOLOS'=>'Saldo de gols','GOLS_PRO'=>'Gols pró','GOLS_CONTRA'=>'Gols contra','CONFRONTO_DIRETO'=>'Confronto direto','CARTOES_VERMELHOS'=>'Menos cartões vermelhos','CARTOES_AMARELOS'=>'Menos cartões amarelos','FALTAS'=>'Menos faltas','SORTEIO'=>'Sorteio']; ?>
                                <?php $criteriosAtuais = $criteriosDesempate ?: \App\Domain\CriteriosDesempate::PADRAO; foreach ($criteriosAtuais as $criterio): if (isset($nomesCriterios[$criterio])): ?>
                                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2" data-criterio="<?= htmlspecialchars($criterio, ENT_QUOTES, 'UTF-8') ?>"><span><i class="bi bi-grip-vertical me-1" aria-hidden="true"></i><?= htmlspecialchars($nomesCriterios[$criterio], ENT_QUOTES, 'UTF-8') ?></span><span><input type="hidden" name="criterios_desempate[]" value="<?= htmlspecialchars($criterio, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-outline-secondary" type="button" data-subir-criterio aria-label="Subir <?= htmlspecialchars($nomesCriterios[$criterio], ENT_QUOTES, 'UTF-8') ?>">↑</button><button class="btn btn-sm btn-outline-secondary" type="button" data-descer-criterio aria-label="Descer <?= htmlspecialchars($nomesCriterios[$criterio], ENT_QUOTES, 'UTF-8') ?>">↓</button><button class="btn btn-sm btn-outline-danger" type="button" data-remover-criterio aria-label="Remover <?= htmlspecialchars($nomesCriterios[$criterio], ENT_QUOTES, 'UTF-8') ?>">Remover</button></span></li>
                                <?php endif; endforeach; ?>
                            </ol>
                            <div class="d-flex gap-2"><label class="visually-hidden" for="criterio-adicionar">Adicionar critério</label><select class="form-select" id="criterio-adicionar"><?php foreach ($nomesCriterios as $chave => $nome): ?><option value="<?= htmlspecialchars($chave, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select><button class="btn btn-outline-primary" type="button" data-adicionar-criterio>Adicionar</button></div>
                        </fieldset>
                        <button class="btn btn-primary mt-4" type="submit">Salvar configurações</button>
                    </form>
                </section>
                <section class="management-card">
                    <h2 class="h3">Locais das partidas</h2>
                    <?php foreach ($locais as $local): ?>
                        <form class="row g-2 align-items-end border-bottom py-3" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/locais/<?= (int)$local['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="col-md-4"><label class="form-label" for="local-nome-<?= (int)$local['id'] ?>">Nome</label><input class="form-control" id="local-nome-<?= (int)$local['id'] ?>" name="nome" maxlength="255" value="<?= htmlspecialchars($local['nome'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                            <div class="col-md-4"><label class="form-label" for="local-endereco-<?= (int)$local['id'] ?>">Endereço</label><input class="form-control" id="local-endereco-<?= (int)$local['id'] ?>" name="endereco" maxlength="255" value="<?= htmlspecialchars($local['endereco'], ENT_QUOTES, 'UTF-8') ?>"></div>
                            <div class="col-md-1"><label class="form-label" for="local-ordem-<?= (int)$local['id'] ?>">Ordem</label><input class="form-control" id="local-ordem-<?= (int)$local['id'] ?>" name="ordem" type="number" min="1" value="<?= (int)$local['ordem'] ?>" required></div>
                            <div class="col-md-3"><button class="btn btn-primary" type="submit">Salvar</button></div>
                        </form>
                        <form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/locais/<?= (int)$local['id'] ?>/excluir" data-confirm="Remover este local?"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-outline-danger mt-2 mb-2" type="submit">Remover</button></form>
                    <?php endforeach; ?>
                    <form class="row g-2 align-items-end mt-3" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/locais">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="col-md-4"><label class="form-label" for="novo-local-nome">Nome do novo local</label><input class="form-control" id="novo-local-nome" name="nome" maxlength="255" required></div>
                        <div class="col-md-4"><label class="form-label" for="novo-local-endereco">Endereço</label><input class="form-control" id="novo-local-endereco" name="endereco" maxlength="255"></div>
                        <div class="col-md-1"><label class="form-label" for="novo-local-ordem">Ordem</label><input class="form-control" id="novo-local-ordem" name="ordem" type="number" min="1" value="<?= count($locais) + 1 ?>" required></div>
                        <div class="col-md-3"><button class="btn btn-outline-primary" type="submit">Adicionar local</button></div>
                    </form>
                </section>
            </div>
            <div class="tab-pane fade" id="regulamento" role="tabpanel" aria-labelledby="tab-regulamento" tabindex="0">
                <section class="management-card">
                    <h2 class="h3">Regulamento em PDF</h2>
                    <?php if (!empty($campeonato['regulamento_nome'])): ?>
                        <p><strong><?= htmlspecialchars($campeonato['regulamento_nome'], ENT_QUOTES, 'UTF-8') ?></strong></p>
                        <a class="btn btn-outline-primary mb-3" href="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/regulamento/download"><i class="bi bi-download me-1" aria-hidden="true"></i>Baixar regulamento</a>
                        <form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/regulamento/remover" data-confirm="Remover o regulamento atual?"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Remover regulamento</button></form>
                    <?php else: ?><p class="text-secondary">Nenhum regulamento enviado.</p><?php endif; ?>
                    <form class="mt-3" method="post" enctype="multipart/form-data" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/regulamento">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <label class="form-label" for="arquivo-regulamento">Arquivo PDF</label>
                        <input class="form-control" id="arquivo-regulamento" name="regulamento" type="file" accept="application/pdf,.pdf" required>
                        <div class="form-text">Somente PDF válido, com até 10 MB.</div>
                        <button class="btn btn-primary mt-3" type="submit"><?= empty($campeonato['regulamento_nome']) ? 'Enviar regulamento' : 'Substituir regulamento' ?></button>
                    </form>
                </section>
            </div>
            <div class="tab-pane fade" id="chaves" role="tabpanel" aria-labelledby="tab-chaves" tabindex="0">
                <section class="management-card mb-4">
                    <h2 class="h3">Grupos</h2>
                    <?php $gruposChaves=[]; foreach ($rodadas as $rodada) { if (($rodada['fase'] ?? '') === 'GRUPOS') $gruposChaves[$rodada['grupo']][]=$rodada; } ksort($gruposChaves); ?>
                    <?php if ($gruposChaves === []): ?><p class="text-secondary mb-0">Os grupos aparecem depois do sorteio.</p><?php else: ?>
                        <div class="bracket-groups">
                            <?php foreach ($gruposChaves as $grupo=>$rodadasGrupo): ?>
                                <article class="bracket-group-card">
                                    <h3 class="h5">Grupo <?= htmlspecialchars($grupo, ENT_QUOTES, 'UTF-8') ?></h3>
                                    <?php $timesGrupo=array_values(array_filter($times, static fn($time)=>($time['grupo'] ?? null)===$grupo)); ?>
                                    <?php foreach ($timesGrupo as $timeGrupo): ?><div class="bracket-team"><span><?= htmlspecialchars($timeGrupo['nome'], ENT_QUOTES, 'UTF-8') ?></span></div><?php endforeach; ?>
                                    <?php foreach ($rodadasGrupo as $rodadaGrupo): foreach ($rodadaGrupo['partidas'] as $partidaGrupo): ?>
                                        <div class="bracket-match"><span><?= htmlspecialchars($partidaGrupo['time_mandante'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= (int)$partidaGrupo['gols_time_mandante'] ?> × <?= (int)$partidaGrupo['gols_time_visitante'] ?></strong><span><?= htmlspecialchars($partidaGrupo['time_visitante'], ENT_QUOTES, 'UTF-8') ?></span></div>
                                    <?php endforeach; endforeach; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <p class="small text-secondary mt-3 mb-0"><span class="legend-dot legend-qualified"></span> Verde = time classificado conforme os critérios configurados.</p>
                </section>
                <section class="management-card">
                    <h2 class="h3">Mata-mata</h2>
                    <?php $rodadasMata=array_values(array_filter($rodadas, static fn($rodada)=>($rodada['fase'] ?? '')==='MATA_MATA')); ?>
                    <?php if ($rodadasMata === []): ?><p class="text-secondary mb-0">Gere a primeira fase do mata-mata depois que todos os jogos de grupo forem encerrados.</p><?php else: ?>
                        <div class="bracket-scroll">
                            <?php $etapas=[]; foreach ($rodadasMata as $rodadaMata) $etapas[(int)$rodadaMata['etapa']][]=$rodadaMata; ksort($etapas); ?>
                            <div class="bracket-columns">
                                <?php foreach ($etapas as $etapa=>$rodadasEtapa): ?>
                                    <section class="bracket-column">
                                        <h3 class="h5"><?= (int)array_sum(array_map(static fn($rodada)=>count($rodada['partidas']), $rodadasEtapa)) === 1 ? 'Final' : 'Etapa ' . $etapa ?></h3>
                                        <?php foreach ($rodadasEtapa as $rodadaEtapa): foreach ($rodadaEtapa['partidas'] as $partidaMata): ?>
                                            <article class="bracket-match-card">
                                                <div><span><?= htmlspecialchars($partidaMata['time_mandante'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= (int)$partidaMata['gols_time_mandante'] ?></strong></div>
                                                <div><span><?= htmlspecialchars($partidaMata['time_visitante'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= (int)$partidaMata['gols_time_visitante'] ?></strong></div>
                                                <small><?= (new DateTimeImmutable($partidaMata['data_hora']))->format('d/m/Y H:i') ?> · <?= htmlspecialchars(\App\Core\Apresentacao::statusPartida($partidaMata['status'])[0], ENT_QUOTES, 'UTF-8') ?></small>
                                                <?php if ($etapa === 1 && $partidaMata['status'] === 'AGENDADA'): ?>
                                                    <form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/mata-mata/ajustar">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                        <input type="hidden" name="partida" value="<?= (int)$partidaMata['id'] ?>">
                                                    </form>
                                                <?php endif; ?>
                                            </article>
                                        <?php endforeach; endforeach; ?>
                                    </section>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php $primeiraEtapa=array_values(array_filter($rodadasMata, static fn($rodada)=>(int)$rodada['etapa']===1)); $partidasPrimeira=[]; foreach($primeiraEtapa as $rodadaPrimeira) $partidasPrimeira=array_merge($partidasPrimeira,$rodadaPrimeira['partidas']); if ($partidasPrimeira !== [] && count(array_filter($partidasPrimeira,static fn($partida)=>$partida['status']==='AGENDADA'))===count($partidasPrimeira)): ?>
                            <details class="mt-3"><summary class="btn btn-outline-primary">Ajustar cruzamentos manualmente</summary><form class="mt-3" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/mata-mata/ajustar"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><?php foreach ($partidasPrimeira as $indice=>$partidaAjustar): ?><fieldset class="border rounded p-3 mb-2"><legend class="float-none w-auto px-2 fs-6">Confronto <?= $indice+1 ?></legend><div class="row g-2"><div class="col-md-6"><label class="form-label" for="mandante-ajuste-<?= (int)$partidaAjustar['id'] ?>">Mandante</label><select class="form-select" id="mandante-ajuste-<?= (int)$partidaAjustar['id'] ?>" name="pares[<?= $indice ?>][mandante]" required><?php foreach ($times as $timeAjustar): ?><option value="<?= (int)$timeAjustar['id'] ?>" <?= (int)$timeAjustar['id']===(int)$partidaAjustar['id_time_mandante']?'selected':'' ?>><?= htmlspecialchars($timeAjustar['nome'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div><div class="col-md-6"><label class="form-label" for="visitante-ajuste-<?= (int)$partidaAjustar['id'] ?>">Visitante</label><select class="form-select" id="visitante-ajuste-<?= (int)$partidaAjustar['id'] ?>" name="pares[<?= $indice ?>][visitante]" required><?php foreach ($times as $timeAjustar): ?><option value="<?= (int)$timeAjustar['id'] ?>" <?= (int)$timeAjustar['id']===(int)$partidaAjustar['id_time_visitante']?'selected':'' ?>><?= htmlspecialchars($timeAjustar['nome'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div></div></fieldset><?php endforeach; ?><button class="btn btn-primary" type="submit">Salvar cruzamentos</button></form></details>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            </div>
            <div class="tab-pane fade" id="inscricoes" role="tabpanel" aria-labelledby="tab-inscricoes" tabindex="0">
                <section class="management-card mb-4">
                    <h2 class="h3">Link de inscrição das equipes</h2>
                    <p class="text-secondary">As equipes fazem login, cadastram o time e os atletas e enviam a inscrição. O organizador confirma ou recusa.</p>
                    <form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/link-inscricao">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="inscricao-limite">Data limite <span class="text-secondary">(opcional)</span></label><input class="form-control" id="inscricao-limite" name="inscricao_limite" type="datetime-local" value="<?= !empty($campeonato['inscricao_limite']) ? (new DateTimeImmutable($campeonato['inscricao_limite']))->format('Y-m-d\TH:i') : '' ?>"></div>
                            <div class="col-md-6"><label class="form-label" for="valor-inscricao">Valor da inscrição (R$)</label><input class="form-control" id="valor-inscricao" name="valor_inscricao" type="number" min="0" step="0.01" value="<?= number_format((float)($campeonato['valor_inscricao'] ?? 0), 2, '.', '') ?>"><div class="form-text">Zero pula a etapa de pagamento.</div></div>
                        </div>
                        <button class="btn btn-primary mt-3" type="submit"><?= empty($campeonato['token_inscricao_hash']) ? 'Gerar link de inscrição' : 'Atualizar link de inscrição' ?></button>
                    </form>
                    <?php if (!empty($campeonato['token_inscricao_hash']) && empty($linkInscricao)): ?><p class="small text-warning mt-3 mb-0">Há um link ativo. Gere novamente para exibir o novo endereço ou revogue-o abaixo.</p><?php endif; ?>
                    <?php if (!empty($linkInscricao)): ?><div class="input-group mt-3"><input class="form-control" id="link-inscricao" readonly value="<?= htmlspecialchars($linkInscricao, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-secondary" type="button" data-copy-link="link-inscricao">Copiar</button><a class="btn btn-success" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('Inscreva sua equipe: ' . $linkInscricao) ?>">WhatsApp</a></div><?php endif; ?>
                    <?php if (!empty($campeonato['token_inscricao_hash'])): ?><form class="mt-3" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/link-inscricao/revogar" data-confirm="Revogar o link de inscrição?"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Revogar link</button></form><?php endif; ?>
                </section>
                <section class="management-card">
                    <h2 class="h3">Gerenciar inscrições</h2>
                    <p class="text-secondary">Confira equipes, atletas e comprovantes antes de confirmar.</p>
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/inscricoes">Abrir tela de inscrições</a>
                </section>
            </div>
            <div class="tab-pane fade" id="compartilhar" role="tabpanel" aria-labelledby="tab-compartilhar" tabindex="0">
                <section class="management-card mb-4"><h2 class="h3">Acompanhar campeonato</h2><p class="text-secondary">Crie um link para visitantes acompanharem partidas e resultados.</p><form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/link-publico" <?= !empty($campeonato['tem_link_publico']) ? 'data-confirm="Um link novo invalida o anterior. O link só será exibido uma vez; guarde-o agora. Continuar?"' : '' ?>><?php if (!empty($campeonato['tem_link_publico'])): ?><input type="hidden" name="confirmar_substituicao" value="1"><p class="small text-warning">Já existe um link ativo, mas ele não pode ser reexibido após sair desta sessão. Criar outro invalida o anterior.</p><?php endif; ?><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-primary" type="submit">Gerar link público</button></form><?php if (!empty($linkPublico)): ?><div class="input-group mt-3"><input class="form-control" id="link-publico" readonly value="<?= htmlspecialchars($linkPublico, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-secondary" type="button" data-copy-link="link-publico">Copiar</button><a class="btn btn-success" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('Acompanhe este campeonato: ' . $linkPublico) ?>">WhatsApp</a></div><form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/link-publico/revogar" data-confirm="Revogar o link público atual?"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Revogar link</button></form><?php endif; ?></section>
                <section class="management-card mb-4"><h2 class="h3">Compartilhar rodadas</h2><?php if ($rodadas === []): ?><p class="text-secondary mb-0">Crie ou sorteie as rodadas para gerar links de compartilhamento.</p><?php elseif (!empty($linkPublico)): ?><p class="text-secondary">Cada link abre a página pública diretamente na rodada escolhida.</p><?php foreach ($rodadas as $rodada): ?><?php $tituloRodada = match ($rodada['fase']) { 'GRUPOS' => 'Grupo ' . $rodada['grupo'] . ' · Rodada ' . (int)$rodada['etapa'], 'MATA_MATA' => 'Mata-mata · ' . (count($rodada['partidas']) === 1 ? 'Final' : 'Etapa ' . (int)$rodada['etapa']), default => 'Rodada ' . (int)$rodada['numero'] }; $urlRodada = $linkPublico . '#rodada-' . (int)$rodada['id']; ?><div class="border-bottom py-3"><strong><?= htmlspecialchars($tituloRodada, ENT_QUOTES, 'UTF-8') ?></strong><div class="input-group mt-2"><input class="form-control" id="link-rodada-<?= (int)$rodada['id'] ?>" readonly value="<?= htmlspecialchars($urlRodada, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-secondary" type="button" data-copy-link="link-rodada-<?= (int)$rodada['id'] ?>">Copiar</button><a class="btn btn-success" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('Acompanhe ' . $tituloRodada . ' de ' . $campeonato['nome'] . ': ' . $urlRodada) ?>">WhatsApp</a></div></div><?php endforeach; ?><?php else: ?><p class="text-secondary mb-0">Gere o link público do campeonato acima para compartilhar rodadas específicas. Os links das rodadas usam esse mesmo acesso público.</p><?php endif; ?></section>
                <section class="management-card"><h2 class="h3">Links para preencher súmulas</h2><?php foreach ($rodadas as $rodada): foreach ($rodada['partidas'] as $partida): $urlSumula = $linksSumula[$partida['id']] ?? null; ?><div class="border-bottom py-3"><strong><?= htmlspecialchars($partida['time_mandante'], ENT_QUOTES, 'UTF-8') ?> &times; <?= htmlspecialchars($partida['time_visitante'], ENT_QUOTES, 'UTF-8') ?></strong><?php if ($urlSumula): ?><div class="input-group mt-2"><input class="form-control" id="sumula-<?= (int)$partida['id'] ?>" readonly value="<?= htmlspecialchars($urlSumula, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-secondary" type="button" data-copy-link="sumula-<?= (int)$partida['id'] ?>">Copiar</button><a class="btn btn-success" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('Preencha a súmula: ' . $urlSumula) ?>">WhatsApp</a></div><form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/link-sumula/revogar" data-confirm="Revogar este link de súmula?"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Revogar</button></form><?php else: ?><?php if (!empty($partida['tem_link_sumula'])): ?><p class="small text-warning">O link anterior não pode ser recuperado. Gerar outro invalida o link antigo.</p><?php endif; ?><form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/link-sumula" <?= !empty($partida['tem_link_sumula']) ? 'data-confirm="Gerar outro link invalida o link anterior. O novo será exibido uma única vez. Continuar?"' : '' ?>><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><?php if (!empty($partida['tem_link_sumula'])): ?><input type="hidden" name="confirmar_substituicao" value="1"><?php endif; ?><button class="btn btn-sm btn-outline-primary" type="submit">Gerar link da súmula</button></form><?php endif; ?></div><?php endforeach; endforeach; ?></section>
            </div>
        </div>
        <form class="danger-zone mt-4" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/excluir" data-confirm-name="<?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Excluir campeonato</button><p class="small text-secondary mb-0">Para confirmar, digite exatamente o nome do campeonato.</p></form>
    </main>
    <dialog id="confirmar-encerramento" class="border-0 rounded-3 p-0" aria-labelledby="confirmar-encerramento-titulo">
        <form method="dialog" class="p-4" data-dialog-form>
            <h2 class="h4" id="confirmar-encerramento-titulo">Encerrar partida</h2>
            <p>Confira o placar final antes de confirmar.</p>
            <strong class="d-block fs-4 text-center mb-3" data-placar-final>0 × 0</strong>
            <div class="d-flex justify-content-end gap-2">
                <button class="btn btn-outline-secondary" value="cancelar">Cancelar</button>
                <button class="btn btn-danger" value="confirmar">Encerrar partida</button>
            </div>
        </form>
    </dialog>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/televisao.js"></script>
</body>
</html>
