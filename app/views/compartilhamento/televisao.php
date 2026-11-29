<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta http-equiv="refresh" content="20">
    <title>Telão | <?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css"><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/televisao.css">
</head>
<body class="tv-page">
    <?php $destinoNavbar = BASE_URL . '/tv/' . rawurlencode($token); require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <main class="container-fluid px-3 px-xl-5 py-4">
        <header class="tv-title">
            <?php if ($campeonato['imagem_url']): ?><img src="<?= htmlspecialchars($campeonato['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt="Emblema do campeonato" referrerpolicy="no-referrer"><?php endif; ?>
            <div><p class="text-uppercase mb-1">Campeonato · <?= htmlspecialchars($campeonato['status'], ENT_QUOTES, 'UTF-8') ?></p><h1><?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></h1></div>
            <span class="tv-live"><i class="bi bi-arrow-repeat"></i> Atualiza a cada 20 segundos</span>
        </header>
        <?php $partidasAoVivo = []; foreach ($rodadas as $rodada) foreach ($rodada['partidas'] as $partida) if ($partida['status'] === 'EM_ANDAMENTO') $partidasAoVivo[] = $partida; ?>
        <?php if ($partidasAoVivo): ?>
            <section class="tv-live-grid" aria-label="Partidas em andamento">
                <?php foreach ($partidasAoVivo as $partida): ?><article class="tv-score-card">
                    <p class="tv-round">AO VIVO · RODADA <?= (int)$partida['numero_rodada'] ?></p>
                    <div class="tv-players">
                        <div class="tv-team"><span class="tv-team-logo"><?php if (!empty($partida['imagem_mandante'])): ?><img src="<?= htmlspecialchars($partida['imagem_mandante'], ENT_QUOTES, 'UTF-8') ?>" alt="" referrerpolicy="no-referrer"><?php else: ?><i class="bi bi-shield" aria-hidden="true"></i><?php endif; ?></span><strong><?= htmlspecialchars($partida['time_mandante'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                        <div class="tv-score"><?= (int)$partida['gols_time_mandante'] ?><span>:</span><?= (int)$partida['gols_time_visitante'] ?></div>
                        <div class="tv-team"><span class="tv-team-logo"><?php if (!empty($partida['imagem_visitante'])): ?><img src="<?= htmlspecialchars($partida['imagem_visitante'], ENT_QUOTES, 'UTF-8') ?>" alt="" referrerpolicy="no-referrer"><?php else: ?><i class="bi bi-shield" aria-hidden="true"></i><?php endif; ?></span><strong><?= htmlspecialchars($partida['time_visitante'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                    </div>
                    <div class="tv-events"><?php foreach ($partida['eventos'] as $evento): ?><span><?= (int)$evento['minuto'] ?>' <?= htmlspecialchars($evento['nome_atleta'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(str_replace('_',' ', $evento['tipo']), ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?></div>
                </article><?php endforeach; ?>
            </section>
        <?php else: ?><div class="tv-empty"><i class="bi bi-trophy"></i><h2>Nenhuma partida em andamento</h2><p>Os próximos jogos e resultados aparecem abaixo.</p></div><?php endif; ?>
        <?php if (($campeonato['formato'] ?? '') !== 'MATA_MATA') require __DIR__ . '/classificacao.php'; ?>
        <section class="tv-schedule"><h2>Partidas</h2><div class="row g-3">
            <?php foreach ($rodadas as $rodada): foreach ($rodada['partidas'] as $partida): ?><div class="col-12 col-md-6 col-xxl-4"><article class="tv-fixture">
                <div class="tv-fixture-round"><?php if ($rodada['fase'] === 'GRUPOS'): ?>Grupo <?= htmlspecialchars($rodada['grupo'], ENT_QUOTES, 'UTF-8') ?> · Rodada <?= (int)$rodada['etapa'] ?><?php elseif ($rodada['fase'] === 'MATA_MATA'): ?>Mata-mata · <?= count($rodada['partidas']) === 1 ? 'Final' : 'Etapa ' . (int)$rodada['etapa'] ?><?php else: ?>Rodada <?= (int)$rodada['numero'] ?><?php endif; ?> · <?= htmlspecialchars($partida['status'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="tv-fixture-teams">
                    <div class="tv-fixture-team"><span class="tv-fixture-logo"><?php if (!empty($partida['imagem_mandante'])): ?><img src="<?= htmlspecialchars($partida['imagem_mandante'], ENT_QUOTES, 'UTF-8') ?>" alt="" referrerpolicy="no-referrer"><?php else: ?><i class="bi bi-shield" aria-hidden="true"></i><?php endif; ?></span><span><?= htmlspecialchars($partida['time_mandante'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <strong><?= (int)$partida['gols_time_mandante'] ?> : <?= (int)$partida['gols_time_visitante'] ?></strong>
                    <div class="tv-fixture-team"><span class="tv-fixture-logo"><?php if (!empty($partida['imagem_visitante'])): ?><img src="<?= htmlspecialchars($partida['imagem_visitante'], ENT_QUOTES, 'UTF-8') ?>" alt="" referrerpolicy="no-referrer"><?php else: ?><i class="bi bi-shield" aria-hidden="true"></i><?php endif; ?></span><span><?= htmlspecialchars($partida['time_visitante'], ENT_QUOTES, 'UTF-8') ?></span></div>
                </div>
                <time><?= (new DateTimeImmutable($partida['data_hora']))->format('d/m H:i') ?></time>
            </article></div><?php endforeach; endforeach; ?>
        </div></section>
    </main>
</body>
</html>
