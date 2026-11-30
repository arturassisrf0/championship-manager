<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta http-equiv="refresh" content="60">
    <title><?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?> | Acompanhar campeonato</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css"><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/publico.css">
</head>
<body class="public-page">
    <?php $destinoNavbar = BASE_URL . '/c/' . rawurlencode($token); require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <main class="container py-4 py-lg-5">
        <header class="public-hero">
            <?php if (!empty($campeonato['imagem_url'])): ?><img class="championship-logo" src="<?= htmlspecialchars($campeonato['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt="Emblema de <?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?>" referrerpolicy="no-referrer"><?php endif; ?>
            <div><p class="text-uppercase small text-white-50 mb-1">Acompanhamento público</p><h1><?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></h1><p class="mb-0"><?= htmlspecialchars($campeonato['categoria'] ?? 'Livre', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($campeonato['local'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($campeonato['status'], ENT_QUOTES, 'UTF-8') ?></p></div>
            <a class="btn btn-outline-light ms-lg-auto" href="<?= BASE_URL ?>/tv/<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-tv me-1"></i>Modo telão</a>
        </header>

        <?php if (!empty($campeonato['regulamento_nome'])): ?>
            <a class="btn btn-primary mt-3" href="<?= BASE_URL ?>/c/<?= rawurlencode($token) ?>/regulamento"><i class="bi bi-download me-1" aria-hidden="true"></i>Baixar regulamento</a>
        <?php endif; ?>

        <section class="public-card mt-4"><h2 class="h3">Times</h2><div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3">
            <?php foreach ($times as $time): ?><div class="col"><article class="team-public-card"><?php if (!empty($time['imagem_url'])): ?><img src="<?= htmlspecialchars($time['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><span class="team-placeholder"><i class="bi bi-shield"></i></span><?php endif; ?><div><strong><?= htmlspecialchars($time['nome'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= count($time['atletas']) ?> atletas</small></div></article></div><?php endforeach; ?>
        </div></section>

        <?php if (($campeonato['formato'] ?? '') !== 'MATA_MATA') require __DIR__ . '/classificacao.php'; ?>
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
</body>
</html>
