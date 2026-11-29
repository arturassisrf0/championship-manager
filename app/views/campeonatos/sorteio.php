<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sorteio de rodadas | <?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css"><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sorteio.css">
</head>
<body class="draw-page">
    <?php require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <?php $usaGrupos = in_array($campeonato['formato'] ?? 'PONTOS_CORRIDOS', ['FASE_GRUPOS', 'GRUPOS_MATA_MATA'], true); ?>
    <main class="container py-4 py-lg-5">
        <a href="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/gerenciar" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Voltar ao gerenciamento</a>
        <section class="draw-card mt-3">
            <div class="draw-icon"><i class="bi bi-shuffle" aria-hidden="true"></i></div>
            <p class="text-uppercase text-secondary small fw-semibold mb-1">Sorteio aleatório</p>
            <h1 class="mb-2">Sorteio de confrontos</h1>
            <?php
                $textoFormato = match ($campeonato['formato'] ?? 'PONTOS_CORRIDOS') {
                    'FASE_GRUPOS' => 'Fase de grupos: primeiro sorteie grupos com no minimo 3 times; depois, as partidas dentro de cada grupo.',
                    'MATA_MATA' => 'Mata-mata: a chave precisa de 2, 4, 8, 16 ou outra quantidade de times que seja potencia de 2.',
                    'GRUPOS_MATA_MATA' => 'Fase de grupos seguida de mata-mata: primeiro sorteie grupos com no minimo 3 times; depois, as partidas.',
                    default => 'Pontos corridos: todos os times se enfrentam em ' . (int)($campeonato['turnos'] ?? 1) . ' turno(s).',
                };
            ?>
            <p class="text-secondary"><?= htmlspecialchars($textoFormato, ENT_QUOTES, 'UTF-8') ?></p>
            <?php if (!empty($erro)): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($jaPossuiRodadas): ?>
                <div class="alert alert-info">Ja existem rodadas. Volte ao gerenciamento e escolha Remover rodadas para refazer o sorteio.</div>
                <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/gerenciar#rodadas">Gerenciar rodadas</a>
            <?php elseif ($usaGrupos && count($times) < (int)$campeonato['quantidade_grupos'] * 3): ?>
                <div class="alert alert-warning">Cadastre pelo menos <?= (int)$campeonato['quantidade_grupos'] * 3 ?> times para formar <?= (int)$campeonato['quantidade_grupos'] ?> grupos com no mínimo 3 integrantes cada.</div>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/times/novo">Cadastrar time</a>
            <?php elseif (count($times) < 2): ?>
                <div class="alert alert-warning">Cadastre pelo menos dois times para fazer o sorteio.</div>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/times/novo">Cadastrar time e atletas</a>
            <?php else: ?>
                <div class="draw-stage mb-4" aria-live="polite"><span id="draw-team"><?= count($times) ?> times no sorteio</span></div>
                <div class="d-flex flex-wrap gap-2 justify-content-center mb-4">
                    <?php foreach ($times as $time): ?><span class="team-chip"><?php if (!empty($time['imagem_url'])): ?><img src="<?= htmlspecialchars($time['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy"><?php endif; ?><?= htmlspecialchars($time['nome'], ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?>
                </div>
                <?php if (!empty($sorteio['confrontos'])): ?>
                    <div class="draw-preview text-start mb-4" aria-live="polite">
                        <h2 class="h4 text-center mb-3">Prévia dos confrontos</h2>
                        <?php foreach ($sorteio['confrontos'] as $indice=>$rodada): ?><section class="preview-round"><h3 class="h5"><?php if ($rodada['fase'] === 'GRUPOS'): ?>Grupo <?= htmlspecialchars($rodada['grupo'], ENT_QUOTES, 'UTF-8') ?> · Rodada <?= (int)$rodada['etapa'] ?><?php elseif ($rodada['fase'] === 'MATA_MATA'): ?>Mata-mata · Etapa <?= (int)$rodada['etapa'] ?><?php else: ?>Rodada <?= $indice+1 ?><?php endif; ?></h3>
                            <?php foreach ($rodada['partidas'] as $partida): $mandante = $timesPorId[$partida['mandante']] ?? ['nome' => 'Time', 'imagem_url' => '']; $visitante = $timesPorId[$partida['visitante']] ?? ['nome' => 'Time', 'imagem_url' => '']; ?><div class="preview-match"><span class="preview-team"><?php if ($mandante['imagem_url']): ?><img src="<?= htmlspecialchars($mandante['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt=""><?php else: ?><i class="bi bi-shield preview-team-placeholder" aria-hidden="true"></i><?php endif; ?><span><?= htmlspecialchars($mandante['nome'], ENT_QUOTES, 'UTF-8') ?></span></span><strong>×</strong><span class="preview-team"><?php if ($visitante['imagem_url']): ?><img src="<?= htmlspecialchars($visitante['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt=""><?php else: ?><i class="bi bi-shield preview-team-placeholder" aria-hidden="true"></i><?php endif; ?><span><?= htmlspecialchars($visitante['nome'], ENT_QUOTES, 'UTF-8') ?></span></span></div><?php endforeach; ?>
                            <?php if (!empty($rodada['folga'])): $timeFolga = $timesPorId[$rodada['folga']] ?? ['nome' => 'Time', 'imagem_url' => '']; ?><p class="small text-secondary mb-0">Folga: <span class="preview-team d-inline-flex"><?php if ($timeFolga['imagem_url']): ?><img src="<?= htmlspecialchars($timeFolga['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt=""><?php else: ?><i class="bi bi-shield preview-team-placeholder" aria-hidden="true"></i><?php endif; ?><span><?= htmlspecialchars($timeFolga['nome'], ENT_QUOTES, 'UTF-8') ?></span></span></p><?php endif; ?>
                        </section><?php endforeach; ?>
                    </div>
                    <p class="small text-secondary">A prévia ainda não salvou nada. Confirme para criar as rodadas.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/sorteio/confirmar"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-primary btn-lg" type="submit">Confirmar e criar rodadas</button></form>
                        <form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/sorteio/previa"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="inicio" value="<?= htmlspecialchars(str_replace(' ', 'T', substr($sorteio['inicio'], 0, 16)), ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-primary btn-lg" type="submit">Refazer sorteio</button></form>
                    </div>
                <?php elseif ($usaGrupos && !empty($sorteio['grupos']) && !empty($sorteio['limite_maximo_grupo'])): ?>
                    <?php $timesPorGrupo = []; foreach ($sorteio['grupos'] as $idTime => $grupo) $timesPorGrupo[$grupo][] = (int)$idTime; ksort($timesPorGrupo); ?>
                    <div class="draw-preview text-start mb-4" aria-live="polite">
                        <h2 class="h4 text-center mb-3">Grupos sorteados</h2>
                        <p class="text-center text-secondary">Cada grupo tem no mínimo 3 times e no máximo <?= (int)$sorteio['limite_maximo_grupo'] ?>.</p>
                        <div class="row g-3">
                            <?php foreach ($timesPorGrupo as $grupo => $nomesGrupo): ?>
                                <div class="col-md-6"><section class="preview-round h-100"><h3 class="h5">Grupo <?= htmlspecialchars($grupo, ENT_QUOTES, 'UTF-8') ?></h3>
                                    <?php foreach ($nomesGrupo as $idTime): $timeGrupo = $timesPorId[$idTime] ?? ['nome' => 'Time', 'imagem_url' => '']; ?><div class="preview-team py-1"><?php if ($timeGrupo['imagem_url']): ?><img src="<?= htmlspecialchars($timeGrupo['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt=""><?php else: ?><i class="bi bi-shield preview-team-placeholder" aria-hidden="true"></i><?php endif; ?><span><?= htmlspecialchars($timeGrupo['nome'], ENT_QUOTES, 'UTF-8') ?></span></div><?php endforeach; ?>
                                </section></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <p class="small text-secondary">Confira os grupos. Depois, sorteie as partidas entre os times de cada grupo.</p>
                    <form id="form-sorteio" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/sorteio/previa">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="row justify-content-center mb-3"><div class="col-md-7 col-lg-5"><label for="inicio" class="form-label">Data e horário da primeira partida</label><input class="form-control" type="datetime-local" name="inicio" id="inicio" required></div></div>
                        <p class="small text-secondary">As rodadas seguintes serão marcadas semanalmente, em horários separados por duas horas.</p>
                        <button id="botao-sortear" class="btn btn-primary btn-lg" type="submit"><i class="bi bi-dice-5 me-2"></i>Sortear partidas</button>
                    </form>
                    <form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/sorteio/grupos">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="limite_maximo_grupo" value="<?= (int)$sorteio['limite_maximo_grupo'] ?>">
                        <button class="btn btn-outline-primary" type="submit">Refazer sorteio dos grupos</button>
                    </form>
                <?php elseif ($usaGrupos): ?>
                    <?php $maximoSugerido = max(3, (int)ceil(count($times) / (int)$campeonato['quantidade_grupos'])); ?>
                    <form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/sorteio/grupos">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="row justify-content-center mb-3"><div class="col-md-7 col-lg-5">
                            <label for="limite_maximo_grupo" class="form-label">Máximo de times por grupo</label>
                            <input class="form-control" type="number" name="limite_maximo_grupo" id="limite_maximo_grupo" min="3" max="<?= count($times) ?>" value="<?= min(count($times), $maximoSugerido) ?>" required>
                            <div class="form-text">Cada um dos <?= (int)$campeonato['quantidade_grupos'] ?> grupos terá no mínimo 3 times e não ultrapassará esse limite.</div>
                        </div></div>
                        <button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-dice-5 me-2"></i>Sortear grupos</button>
                    </form>
                <?php else: ?>
                <form id="form-sorteio" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/sorteio/previa">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="row justify-content-center mb-3"><div class="col-md-7 col-lg-5"><label for="inicio" class="form-label">Data e horário da primeira partida</label><input class="form-control" type="datetime-local" name="inicio" id="inicio" required></div></div>
                    <p class="small text-secondary">As rodadas seguintes serão marcadas semanalmente, em horários separados por duas horas.</p>
                    <button id="botao-sortear" class="btn btn-primary btn-lg" type="submit"><i class="bi bi-dice-5 me-2"></i>Sortear confrontos</button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>
    <script>
        const form = document.getElementById('form-sorteio');
        if (form) {
            const nomes = <?= json_encode(array_column($times, 'nome'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
            form.addEventListener('submit', event => {
                if (!form.reportValidity()) return;
                event.preventDefault();
                const display = document.getElementById('draw-team');
                const button = document.getElementById('botao-sortear');
                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Sorteando...';
                let count = 0;
                const reduzMovimento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (reduzMovimento) { form.submit(); return; }
                const timer = setInterval(() => {
                    display.textContent = nomes[Math.floor(Math.random() * nomes.length)];
                    if (++count >= 18) { clearInterval(timer); form.submit(); }
                }, 90);
            });
        }
    </script>
</body>
</html>
