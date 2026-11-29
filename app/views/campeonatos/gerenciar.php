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

    <main id="conteudo-gerenciamento" class="container py-4 py-lg-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <a href="<?= BASE_URL ?>/home" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Meus campeonatos</a>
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

        <ul class="nav nav-tabs management-tabs mb-3" role="tablist" aria-label="Seções do campeonato">
            <li class="nav-item" role="presentation"><button class="nav-link active" id="tab-visao" data-bs-toggle="tab" data-bs-target="#visao" type="button" role="tab" aria-controls="visao" aria-selected="true">Visão geral</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" id="tab-times" data-bs-toggle="tab" data-bs-target="#times" type="button" role="tab" aria-controls="times" aria-selected="false">Times</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" id="tab-rodadas" data-bs-toggle="tab" data-bs-target="#rodadas" type="button" role="tab" aria-controls="rodadas" aria-selected="false">Rodadas</button></li>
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

        <?php
            $todasPartidas = array_merge([], ...array_map(static fn($r) => $r['partidas'], $rodadas));
            $totalPartidas = count($todasPartidas);
            $partidasEncerradas = count(array_filter($todasPartidas, static fn($p) => $p['status'] === 'FINALIZADA'));
        ?>
        <?php $textoFormato = match ($campeonato['formato'] ?? 'PONTOS_CORRIDOS') {
            'FASE_GRUPOS' => 'Fase de grupos · ' . (int)$campeonato['quantidade_grupos'] . ' grupos · ' . (int)$campeonato['turnos'] . ' turno(s). Cada grupo tem sua classificacao.',
            'MATA_MATA' => 'Mata-mata · as equipes avancam ao vencer cada confronto; em empate, indique o vencedor nos penaltis.',
            'GRUPOS_MATA_MATA' => 'Fase de grupos · ' . (int)$campeonato['quantidade_grupos'] . ' grupos · os 2 primeiros avancam ao mata-mata.',
            default => 'Pontos corridos · ' . (int)($campeonato['turnos'] ?? 1) . ' turno(s). O numero de rodadas depende da quantidade de times.',
        }; ?>
        <section class="management-card mb-4"><h2 class="h3">Proximo passo</h2><p class="small text-secondary"><?= htmlspecialchars($textoFormato, ENT_QUOTES, 'UTF-8') ?></p>
            <?php if (count($times) < 2): ?><a class="progress-next" href="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/times/novo"><strong>1. Cadastre pelo menos dois times</strong><span>Adicionar os elencos para habilitar o sorteio.</span></a>
            <?php elseif ($rodadas === []): ?><a class="progress-next" href="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/sorteio"><strong>2. Monte as rodadas</strong><span>Sortear confrontos ou criar uma rodada manual.</span></a>
            <?php elseif ($podeGerarProximaEtapa): ?><form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/mata-mata/proxima-fase"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-primary" type="submit"><?= $campeonato['formato'] === 'GRUPOS_MATA_MATA' && count(array_filter($rodadas, static fn($r) => $r['fase'] === 'MATA_MATA')) === 0 ? 'Gerar primeira fase do mata-mata' : 'Gerar próxima fase do mata-mata' ?></button></form>
            <?php elseif ($totalPartidas === 0 || $partidasEncerradas < $totalPartidas): ?><a class="progress-next" href="#rodadas" data-bs-toggle="tab" data-bs-target="#rodadas"><strong>3. Registre e encerre as partidas</strong><span><?= $partidasEncerradas ?> de <?= $totalPartidas ?> partidas encerradas.</span></a>
            <?php elseif (empty($campeonato['tem_link_publico'])): ?><a class="progress-next" href="#compartilhar" data-bs-toggle="tab" data-bs-target="#compartilhar"><strong>4. Compartilhe o campeonato</strong><span>Gere um link para os visitantes.</span></a>
            <?php else: ?><p class="mb-0">Tudo pronto. O campeonato foi configurado e o link de visitantes est? ativo.</p><?php endif; ?>
        </section>
        <?php if ($campeonato['status'] === 'EM_ANDAMENTO' && $totalPartidas > 0 && $partidasEncerradas === $totalPartidas && !$podeGerarProximaEtapa): ?><form class="management-card mb-4" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/finalizar" data-confirm="Encerrar o campeonato? Confira a classificacao e o resultado final."><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><p class="mb-2">Todas as partidas e fases foram encerradas.</p><button class="btn btn-primary" type="submit">Encerrar campeonato e confirmar vencedor</button></form><?php endif; ?>
        <?php if (!$exibirClassificacao && $campeao): ?><div class="alert alert-success mb-4" role="status"><strong>Campeao: <?= htmlspecialchars($campeao['nome'], ENT_QUOTES, 'UTF-8') ?></strong></div><?php endif; ?>
        <?php if ($exibirClassificacao): ?><section class="management-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><div><h2 class="h3 mb-1">Classificacao</h2><p class="text-secondary mb-0"><?= in_array($campeonato['formato'], ['FASE_GRUPOS','GRUPOS_MATA_MATA'], true) ? 'Classificacao separada por grupo.' : 'Vitoria vale 3 pontos e empate vale 1.' ?></p></div>
            </div>
            <?php if ($campeao): ?><div class="alert alert-success mt-3 mb-0" role="status"><strong>Campeao: <?= htmlspecialchars($campeao['nome'], ENT_QUOTES, 'UTF-8') ?></strong></div><?php endif; ?>
            <?php foreach ($campeoesGrupos as $grupo => $vencedor): ?><div class="alert alert-success mt-3 mb-0" role="status"><strong>Vencedor do grupo <?= htmlspecialchars($grupo, ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($vencedor['nome'], ENT_QUOTES, 'UTF-8') ?></strong></div><?php endforeach; ?>
            <?php if ($campeonato['status'] === 'FINALIZADO' && $campeao === null && $campeoesGrupos === [] && $classificacao !== []): ?><div class="alert alert-warning mt-3 mb-0">Empate nos criterios disponiveis; nao ha vencedor unico.</div><?php endif; ?>
            <div class="table-responsive mt-3"><table class="table table-sm align-middle mb-0"><thead><tr><th>#</th><th>Time</th><th>J</th><th>V</th><th>E</th><th>D</th><th>GP</th><th>GC</th><th>SG</th><th>Pts</th></tr></thead><tbody><?php $grupoAtual=null; $posicaoGrupo=0; foreach ($classificacao as $linha): if ($linha['grupo'] !== $grupoAtual): $grupoAtual=$linha['grupo']; $posicaoGrupo=0; if ($grupoAtual !== null): ?><tr class="table-light"><th colspan="10">Grupo <?= htmlspecialchars($grupoAtual, ENT_QUOTES, 'UTF-8') ?></th></tr><?php endif; endif; $posicaoGrupo++; ?><tr data-time-id="<?= (int)$linha['id'] ?>"><th><?= $posicaoGrupo ?></th><td><span class="round-team"><?php if (!empty($linha['imagem_url'])): ?><img class="round-team-logo" src="<?= htmlspecialchars($linha['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" data-hide-on-error><?php endif; ?><?= htmlspecialchars($linha['nome'], ENT_QUOTES, 'UTF-8') ?></span></td><td><?= (int)$linha['jogos'] ?></td><td><?= (int)$linha['vitorias'] ?></td><td><?= (int)$linha['empates'] ?></td><td><?= (int)$linha['derrotas'] ?></td><td><?= (int)$linha['gols_pro'] ?></td><td><?= (int)$linha['gols_contra'] ?></td><td><?= (int)$linha['saldo'] ?></td><td><strong><?= (int)$linha['pontos'] ?></strong></td></tr><?php endforeach; ?></tbody></table></div>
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
                <div class="text-center text-secondary py-4"><p class="mb-3">Ainda não há times neste campeonato. Cadastre o primeiro para começar.</p><a class="btn btn-primary" href="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/times/novo"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Cadastrar time e atletas</a></div>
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
                                            <span><?= (int) $atleta['numero'] ?> · <?= htmlspecialchars($atleta['nome'], ENT_QUOTES, 'UTF-8') ?> <span class="text-secondary">· <?= htmlspecialchars($atleta['posicao'], ENT_QUOTES, 'UTF-8') ?></span></span>
                                            <div class="d-flex align-items-center gap-2">
                                                <details>
                                                    <summary class="btn btn-sm btn-outline-secondary">Editar atleta</summary>
                                                    <form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/times/<?= (int)$time['id'] ?>/atletas/<?= (int)$atleta['id'] ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                        <label class="form-label" for="nome-atleta-<?= (int)$atleta['id'] ?>">Nome</label>
                                                        <input class="form-control form-control-sm mb-2" id="nome-atleta-<?= (int)$atleta['id'] ?>" name="nome" maxlength="255" value="<?= htmlspecialchars($atleta['nome'], ENT_QUOTES, 'UTF-8') ?>" required>
                                                        <label class="form-label" for="numero-atleta-<?= (int)$atleta['id'] ?>">Número</label>
                                                        <input class="form-control form-control-sm mb-2" id="numero-atleta-<?= (int)$atleta['id'] ?>" name="numero" type="number" min="1" max="99" value="<?= (int)$atleta['numero'] ?>" required>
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
                                        <label class="form-label" for="novo-numero-atleta-<?= (int)$time['id'] ?>">Número</label>
                                        <input class="form-control form-control-sm mb-2" id="novo-numero-atleta-<?= (int)$time['id'] ?>" name="numero" type="number" min="1" max="99" required>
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
                <div><h2 class="h3 mb-1">Rodadas e partidas</h2><p class="text-secondary mb-0">Sorteie os confrontos ou agende partidas manualmente.</p></div>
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
                                                </div>
                                                <?php if ($partida['status'] === 'AGENDADA'): ?>
                                                    <details class="mb-3">
                                                        <summary class="btn btn-sm btn-outline-secondary">Editar dia e horário</summary>
                                                        <form class="row g-2 align-items-end mt-1" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/editar">
                                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                            <input type="hidden" name="id_time_mandante" value="<?= (int)$partida['id_time_mandante'] ?>">
                                                            <input type="hidden" name="id_time_visitante" value="<?= (int)$partida['id_time_visitante'] ?>">
                                                            <div class="col-md-10">
                                                                <label class="form-label small" for="editar-data-<?= (int)$partida['id'] ?>">Data e hora</label>
                                                                <input class="form-control form-control-sm" id="editar-data-<?= (int)$partida['id'] ?>" name="data_hora" type="datetime-local" value="<?= (new DateTimeImmutable($partida['data_hora']))->format('Y-m-d\TH:i') ?>" required>
                                                            </div>
                                                            <div class="col-md-2"><button class="btn btn-primary btn-sm w-100" type="submit">Salvar</button></div>
                                                        </form>
                                                    </details>
                                                <?php endif; ?>
                                                <?php if ($partida['fase'] === 'MATA_MATA'): ?><div class="mb-3"><label class="form-label small" for="vencedor-desempate-<?= (int)$partida['id'] ?>">Se empatar, escolha quem venceu nos pênaltis</label><select class="form-select form-select-sm" id="vencedor-desempate-<?= (int)$partida['id'] ?>" data-vencedor-desempate><option value="">Selecione se houver empate</option><option value="<?= (int)$partida['id_time_mandante'] ?>"><?= htmlspecialchars($partida['time_mandante'], ENT_QUOTES, 'UTF-8') ?></option><option value="<?= (int)$partida['id_time_visitante'] ?>"><?= htmlspecialchars($partida['time_visitante'], ENT_QUOTES, 'UTF-8') ?></option></select></div><?php endif; ?>
                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/partidas/<?= (int) $partida['id'] ?>/sumula"><i class="bi bi-clipboard2-check me-1" aria-hidden="true"></i>Preencher súmula</a>
                                                    <?php if ($partida['status'] === 'AGENDADA'): ?><form data-ajax-status method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/status"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="acao" value="INICIAR"><button class="btn btn-sm btn-primary" type="submit">Iniciar partida</button></form><?php elseif ($partida['status'] === 'EM_ANDAMENTO'): ?><form data-ajax-status method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/status"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="acao" value="ENCERRAR"><button class="btn btn-sm btn-primary" type="submit">Encerrar</button></form><?php elseif ($partida['status'] === 'FINALIZADA'): ?><form data-ajax-status method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/status"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="acao" value="REABRIR"><button class="btn btn-sm btn-outline-secondary" type="submit">Reabrir para corrigir</button></form><?php endif; ?><details><summary class="btn btn-sm btn-outline-secondary" aria-label="Acoes da partida">&hellip;</summary><form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/excluir" data-confirm="Excluir esta partida e os eventos vinculados?"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Excluir partida</button></form></details>
                                                </div>
                                            </article>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php if (($campeonato['formato'] ?? '') === 'PONTOS_CORRIDOS' && is_array($times) && count($times) >= 2): ?>
                                        <form class="row g-2 align-items-end border-top mt-3 pt-3" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/rodadas/<?= (int) $rodada['id'] ?>/partidas">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <div class="col-md-3"><label class="form-label small" for="mandante-<?= (int) $rodada['id'] ?>">Mandante</label><select class="form-select form-select-sm" id="mandante-<?= (int) $rodada['id'] ?>" name="id_time_mandante" required><?php foreach ($times as $time): ?><option value="<?= (int) $time['id'] ?>"><?= htmlspecialchars($time['nome'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                                            <div class="col-md-3"><label class="form-label small" for="visitante-<?= (int) $rodada['id'] ?>">Visitante</label><select class="form-select form-select-sm" id="visitante-<?= (int) $rodada['id'] ?>" name="id_time_visitante" required><?php foreach ($times as $time): ?><option value="<?= (int) $time['id'] ?>"><?= htmlspecialchars($time['nome'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                                            <div class="col-md-4"><label class="form-label small" for="data-<?= (int) $rodada['id'] ?>">Data e hora</label><input class="form-control form-control-sm" id="data-<?= (int) $rodada['id'] ?>" name="data_hora" type="datetime-local" required></div>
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
            <div class="tab-pane fade" id="compartilhar" role="tabpanel" aria-labelledby="tab-compartilhar" tabindex="0">
                <section class="management-card mb-4"><h2 class="h3">Acompanhar campeonato</h2><p class="text-secondary">Crie um link para visitantes acompanharem partidas e resultados.</p><form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/link-publico" <?= !empty($campeonato['tem_link_publico']) ? 'data-confirm="Um link novo invalida o anterior. O link so sera exibido uma vez; guarde-o agora. Continuar?"' : '' ?>><?php if (!empty($campeonato['tem_link_publico'])): ?><input type="hidden" name="confirmar_substituicao" value="1"><p class="small text-warning">Ja existe um link ativo, mas ele nao pode ser reexibido apos sair desta sessao. Criar outro invalida o anterior.</p><?php endif; ?><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-primary" type="submit">Gerar link p&#250;blico</button></form><?php if (!empty($linkPublico)): ?><div class="input-group mt-3"><input class="form-control" id="link-publico" readonly value="<?= htmlspecialchars($linkPublico, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-secondary" type="button" data-copy-link="link-publico">Copiar</button><a class="btn btn-success" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('Acompanhe este campeonato: ' . $linkPublico) ?>">WhatsApp</a></div><form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/link-publico/revogar" data-confirm="Revogar o link p&#250;blico atual?"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Revogar link</button></form><?php endif; ?></section>
                <section class="management-card mb-4"><h2 class="h3">Compartilhar rodadas</h2><?php if ($rodadas === []): ?><p class="text-secondary mb-0">Crie ou sorteie as rodadas para gerar links de compartilhamento.</p><?php elseif (!empty($linkPublico)): ?><p class="text-secondary">Cada link abre a página pública diretamente na rodada escolhida.</p><?php foreach ($rodadas as $rodada): ?><?php $tituloRodada = match ($rodada['fase']) { 'GRUPOS' => 'Grupo ' . $rodada['grupo'] . ' · Rodada ' . (int)$rodada['etapa'], 'MATA_MATA' => 'Mata-mata · ' . (count($rodada['partidas']) === 1 ? 'Final' : 'Etapa ' . (int)$rodada['etapa']), default => 'Rodada ' . (int)$rodada['numero'] }; $urlRodada = $linkPublico . '#rodada-' . (int)$rodada['id']; ?><div class="border-bottom py-3"><strong><?= htmlspecialchars($tituloRodada, ENT_QUOTES, 'UTF-8') ?></strong><div class="input-group mt-2"><input class="form-control" id="link-rodada-<?= (int)$rodada['id'] ?>" readonly value="<?= htmlspecialchars($urlRodada, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-secondary" type="button" data-copy-link="link-rodada-<?= (int)$rodada['id'] ?>">Copiar</button><a class="btn btn-success" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('Acompanhe ' . $tituloRodada . ' de ' . $campeonato['nome'] . ': ' . $urlRodada) ?>">WhatsApp</a></div></div><?php endforeach; ?><?php else: ?><p class="text-secondary mb-0">Gere o link público do campeonato acima para compartilhar rodadas específicas. Os links das rodadas usam esse mesmo acesso público.</p><?php endif; ?></section>
                <section class="management-card"><h2 class="h3">Links para preencher s&#250;mulas</h2><?php foreach ($rodadas as $rodada): foreach ($rodada['partidas'] as $partida): $urlSumula = $linksSumula[$partida['id']] ?? null; ?><div class="border-bottom py-3"><strong><?= htmlspecialchars($partida['time_mandante'], ENT_QUOTES, 'UTF-8') ?> &times; <?= htmlspecialchars($partida['time_visitante'], ENT_QUOTES, 'UTF-8') ?></strong><?php if ($urlSumula): ?><div class="input-group mt-2"><input class="form-control" id="sumula-<?= (int)$partida['id'] ?>" readonly value="<?= htmlspecialchars($urlSumula, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-secondary" type="button" data-copy-link="sumula-<?= (int)$partida['id'] ?>">Copiar</button><a class="btn btn-success" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('Preencha a ' . "s\u{00FA}mula: " . $urlSumula) ?>">WhatsApp</a></div><form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/link-sumula/revogar" data-confirm="Revogar este link de s&#250;mula?"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Revogar</button></form><?php else: ?><?php if (!empty($partida['tem_link_sumula'])): ?><p class="small text-warning">O link anterior nao pode ser recuperado. Gerar outro invalida o link antigo.</p><?php endif; ?><form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/link-sumula" <?= !empty($partida['tem_link_sumula']) ? 'data-confirm="Gerar outro link invalida o link anterior. O novo sera exibido uma unica vez. Continuar?"' : '' ?>><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><?php if (!empty($partida['tem_link_sumula'])): ?><input type="hidden" name="confirmar_substituicao" value="1"><?php endif; ?><button class="btn btn-sm btn-outline-primary" type="submit">Gerar link da sumula</button></form><?php endif; ?></div><?php endforeach; endforeach; ?></section>
            </div>
        </div>
        <form class="danger-zone mt-4" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/excluir" data-confirm-name="<?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Excluir campeonato</button><p class="small text-secondary mb-0">Para confirmar, digite exatamente o nome do campeonato.</p></form>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
