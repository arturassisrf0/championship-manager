<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="20">
    <title>Telão da partida | <?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/televisao.css">
</head>
<body class="tv-page">
    <?php $destinoNavbar = BASE_URL . '/tv/' . rawurlencode($token); require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <?php $statusPartida = \App\Core\Apresentacao::statusPartida($partida['status']); ?>
    <main class="container-fluid px-3 px-xl-5 py-4">
        <header class="tv-title">
            <?php if (!empty($campeonato['imagem_url'])): ?><img src="<?= htmlspecialchars($campeonato['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt="Emblema do campeonato"><?php endif; ?>
            <div>
                <p class="text-uppercase mb-1">Modo telão exclusivo</p>
                <h1><?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></h1>
            </div>
            <span class="tv-exclusive-status status--<?= htmlspecialchars($statusPartida[1], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusPartida[0], ENT_QUOTES, 'UTF-8') ?></span>
        </header>
        <section class="tv-live-grid" aria-label="Placar da partida">
            <article class="tv-score-card">
                <p class="tv-round">
                    <?php if ($rodada['fase'] === 'GRUPOS'): ?>
                        Grupo <?= htmlspecialchars($rodada['grupo'], ENT_QUOTES, 'UTF-8') ?> · Rodada <?= (int)$rodada['etapa'] ?>
                    <?php elseif ($rodada['fase'] === 'MATA_MATA'): ?>
                        Mata-mata · Etapa <?= (int)$rodada['etapa'] ?>
                    <?php else: ?>
                        Rodada <?= (int)$rodada['numero'] ?>
                    <?php endif; ?>
                </p>
                <div class="tv-players">
                    <div class="tv-team">
                        <span class="tv-team-logo">
                            <?php if (!empty($partida['imagem_mandante'])): ?>
                                <img src="<?= htmlspecialchars($partida['imagem_mandante'], ENT_QUOTES, 'UTF-8') ?>" alt="" referrerpolicy="no-referrer">
                            <?php else: ?>
                                <i class="bi bi-shield" aria-hidden="true"></i>
                            <?php endif; ?>
                        </span>
                        <strong><?= htmlspecialchars($partida['time_mandante'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="tv-score"><?= (int)$partida['gols_time_mandante'] ?><span>:</span><?= (int)$partida['gols_time_visitante'] ?></div>
                    <div class="tv-team">
                        <span class="tv-team-logo">
                            <?php if (!empty($partida['imagem_visitante'])): ?>
                                <img src="<?= htmlspecialchars($partida['imagem_visitante'], ENT_QUOTES, 'UTF-8') ?>" alt="" referrerpolicy="no-referrer">
                            <?php else: ?>
                                <i class="bi bi-shield" aria-hidden="true"></i>
                            <?php endif; ?>
                        </span>
                        <strong><?= htmlspecialchars($partida['time_visitante'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                </div>
                <p class="tv-exclusive-date"><?= (new DateTimeImmutable($partida['data_hora']))->format('d/m/Y H:i') ?></p>
                <?php
                    $acumuladoTv = (int) ($partida['cronometro_acumulado'] ?? 0);
                    if (($partida['cronometro_status'] ?? 'PARADO') === 'RODANDO' && !empty($partida['cronometro_inicio'])) {
                        $acumuladoTv += max(0, time() - strtotime($partida['cronometro_inicio']));
                    }
                    $acumuladoTv = min(120 * 60, $acumuladoTv);
                ?>
                <p class="tv-exclusive-date">Período <?= (int)($partida['cronometro_periodo'] ?? 1) ?> · <strong data-cronometro-tv="<?= $acumuladoTv ?>" data-cronometro-status="<?= htmlspecialchars($partida['cronometro_status'] ?? 'PARADO', ENT_QUOTES, 'UTF-8') ?>"><?= str_pad((string)intdiv($acumuladoTv,60),2,'0',STR_PAD_LEFT) ?>:<?= str_pad((string)($acumuladoTv%60),2,'0',STR_PAD_LEFT) ?></strong></p>
                <?php if ($partida['eventos']): ?>
                    <div class="tv-events">
                        <?php foreach ($partida['eventos'] as $evento): ?>
                            <span><?= (int)$evento['minuto'] ?>' <?= htmlspecialchars($evento['nome_atleta'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(str_replace('_', ' ', $evento['tipo']), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
        </section>
    </main>
</body>
</html>
