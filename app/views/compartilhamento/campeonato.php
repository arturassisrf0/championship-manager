<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?> | Acompanhar campeonato</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css"><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/publico.css">
</head>
<body class="public-page">
    <?php $destinoNavbar = BASE_URL . '/c/' . rawurlencode($token); require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <main class="container py-4 py-lg-5">
        <header class="public-hero">
            <?php if (!empty($campeonato['imagem_url'])): ?><img class="championship-logo" src="<?= htmlspecialchars($campeonato['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt="Emblema de <?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?>" referrerpolicy="no-referrer"><?php endif; ?>
            <div><p class="text-uppercase small text-white-50 mb-1">Acompanhamento público</p><h1><?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></h1><p class="mb-0"><?= htmlspecialchars($campeonato['categoria'] ?? 'Livre', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($campeonato['local'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($campeonato['status'], ENT_QUOTES, 'UTF-8') ?></p></div>
        </header>
        <section class="tv-access-bar tv-access-bar-public mt-3" aria-label="Acesso ao telão">
            <a class="btn btn-warning btn-lg tv-access-button" href="<?= BASE_URL ?>/tv/<?= rawurlencode($token) ?>" target="_blank" rel="noopener"><i class="bi bi-tv" aria-hidden="true"></i> Abrir telão</a>
            <button class="btn btn-outline-light" type="button" data-copy-url="<?= htmlspecialchars(BASE_URL . '/tv/' . $token, ENT_QUOTES, 'UTF-8') ?>">Copiar link do telão</button>
            <button class="btn btn-outline-light" type="button" data-fullscreen>Tela cheia</button>
            <span class="small">Mostra o placar ao vivo em uma TV ou projetor.</span>
            <span class="small" data-tv-feedback role="status" aria-live="polite"></span>
        </section>

        <?php if (!empty($campeonato['regulamento_nome'])): ?>
            <a class="btn btn-primary mt-3" href="<?= BASE_URL ?>/c/<?= rawurlencode($token) ?>/regulamento"><i class="bi bi-download me-1" aria-hidden="true"></i>Baixar regulamento</a>
        <?php endif; ?>

        <section class="public-card mt-4"><h2 class="h3">Times</h2><div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3">
            <?php foreach ($times as $time): ?><div class="col"><article class="team-public-card"><?php if (!empty($time['imagem_url'])): ?><img src="<?= htmlspecialchars($time['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><span class="team-placeholder"><i class="bi bi-shield"></i></span><?php endif; ?><div><strong><?= htmlspecialchars($time['nome'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= count($time['atletas']) ?> atletas</small></div></article></div><?php endforeach; ?>
        </div></section>

        <?php if (($campeonato['formato'] ?? '') !== 'MATA_MATA') require __DIR__ . '/classificacao.php'; ?>
        <?php if (in_array($campeonato['formato'] ?? '', ['FASE_GRUPOS','GRUPOS_MATA_MATA','MATA_MATA'], true)): ?>
            <section class="public-card mt-4" id="chaves-publicas">
                <h2 class="h3">Grupos e chaves</h2>
                <?php $gruposPublicos=[]; foreach ($rodadas as $rodadaPublica) { if (($rodadaPublica['fase'] ?? '')==='GRUPOS') $gruposPublicos[$rodadaPublica['grupo']][]=$rodadaPublica; } ksort($gruposPublicos); ?>
                <?php if ($gruposPublicos !== []): ?><div class="bracket-groups mb-4"><?php foreach ($gruposPublicos as $grupo=>$rodadasPublicas): ?><article class="bracket-group-card"><h3 class="h5">Grupo <?= htmlspecialchars($grupo, ENT_QUOTES, 'UTF-8') ?></h3><?php foreach ($rodadasPublicas as $rodadaPublica): foreach ($rodadaPublica['partidas'] as $partidaPublica): ?><div class="bracket-match"><span><?= htmlspecialchars($partidaPublica['time_mandante'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= (int)$partidaPublica['gols_time_mandante'] ?> × <?= (int)$partidaPublica['gols_time_visitante'] ?></strong><span><?= htmlspecialchars($partidaPublica['time_visitante'], ENT_QUOTES, 'UTF-8') ?></span></div><?php endforeach; endforeach; ?></article><?php endforeach; ?></div><?php endif; ?>
                <?php $etapasPublicas=[]; foreach ($rodadas as $rodadaPublica) { if (($rodadaPublica['fase'] ?? '')==='MATA_MATA') $etapasPublicas[(int)$rodadaPublica['etapa']][]=$rodadaPublica; } ksort($etapasPublicas); ?>
                <?php if ($etapasPublicas !== []): ?><div class="bracket-scroll"><div class="bracket-columns"><?php foreach ($etapasPublicas as $etapa=>$rodadasEtapa): ?><section class="bracket-column"><h3 class="h5"><?= count(array_merge([], ...array_map(static fn($rodada)=>$rodada['partidas'], $rodadasEtapa))) === 1 ? 'Final' : 'Etapa ' . $etapa ?></h3><?php foreach ($rodadasEtapa as $rodadaEtapa): foreach ($rodadaEtapa['partidas'] as $partidaPublica): ?><article class="bracket-match-card"><div><span><?= htmlspecialchars($partidaPublica['time_mandante'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= (int)$partidaPublica['gols_time_mandante'] ?></strong></div><div><span><?= htmlspecialchars($partidaPublica['time_visitante'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= (int)$partidaPublica['gols_time_visitante'] ?></strong></div><small><?= (new DateTimeImmutable($partidaPublica['data_hora']))->format('d/m/Y H:i') ?> · <?= htmlspecialchars(\App\Core\Apresentacao::statusPartida($partidaPublica['status'])[0], ENT_QUOTES, 'UTF-8') ?></small></article><?php endforeach; endforeach; ?></section><?php endforeach; ?></div></div><p class="small text-secondary mb-0"><span class="legend-dot legend-qualified"></span> Verde = time classificado.</p><?php endif; ?>
            </section>
        <?php endif; ?>
        <section class="public-card mt-4" id="rodadas"><h2 class="h3">Rodadas e resultados</h2>
            <?php if ($rodadas === []): ?><p class="text-secondary mb-0">As rodadas ainda não foram divulgadas.</p><?php endif; ?>
            <?php foreach ($rodadas as $rodada): ?><div class="public-round" id="rodada-<?= (int)$rodada['id'] ?>"><h3 class="h5"><?php if ($rodada['fase'] === 'GRUPOS'): ?>Grupo <?= htmlspecialchars($rodada['grupo'], ENT_QUOTES, 'UTF-8') ?> · Rodada <?= (int)$rodada['etapa'] ?><?php elseif ($rodada['fase'] === 'MATA_MATA'): ?>Mata-mata · <?= count($rodada['partidas']) === 1 ? 'Final' : 'Etapa ' . (int)$rodada['etapa'] ?><?php else: ?>Rodada <?= (int)$rodada['numero'] ?><?php endif; ?></h3>
                <?php if ($rodada['partidas'] === []): ?><p class="text-secondary">Partidas ainda não definidas.</p><?php endif; ?>
                <?php foreach ($rodada['partidas'] as $partida): ?><article class="public-match">
                    <div class="public-team"><?php if ($partida['imagem_mandante']): ?><img src="<?= htmlspecialchars($partida['imagem_mandante'], ENT_QUOTES, 'UTF-8') ?>" alt="" referrerpolicy="no-referrer"><?php endif; ?><span><?= htmlspecialchars($partida['time_mandante'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <strong class="public-score"><?= (int)$partida['gols_time_mandante'] ?> <small>×</small> <?= (int)$partida['gols_time_visitante'] ?></strong>
                    <div class="public-team"><?php if ($partida['imagem_visitante']): ?><img src="<?= htmlspecialchars($partida['imagem_visitante'], ENT_QUOTES, 'UTF-8') ?>" alt="" referrerpolicy="no-referrer"><?php endif; ?><span><?= htmlspecialchars($partida['time_visitante'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <span class="badge text-bg-light"><?= htmlspecialchars($partida['status'], ENT_QUOTES, 'UTF-8') ?></span>
                    <time class="text-secondary small"><?= (new DateTimeImmutable($partida['data_hora']))->format('d/m/Y H:i') ?></time>
                    <a class="btn btn-sm btn-outline-primary public-match-tv-link" href="<?= BASE_URL ?>/tv/<?= rawurlencode($token) ?>/partida/<?= (int)$partida['id'] ?>"><i class="bi bi-tv me-1" aria-hidden="true"></i>Modo telão desta partida</a>
                    <?php if ($partida['eventos']): ?><div class="match-events"><?php foreach ($partida['eventos'] as $evento): ?><span><?= (int)$evento['minuto'] ?>' · <?= htmlspecialchars($evento['nome_atleta'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($evento['nome_time'], ENT_QUOTES, 'UTF-8') ?>) · <?= htmlspecialchars(str_replace('_',' ', $evento['tipo']), ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?></div><?php endif; ?>
                </article><?php endforeach; ?>
            </div><?php endforeach; ?>
        </section>
    </main>
    <script src="<?= BASE_URL ?>/assets/js/televisao.js"></script>
</body>
</html>
