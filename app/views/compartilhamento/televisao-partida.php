<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Telão da partida | <?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/televisao.css">
</head>
<body class="tv-page">
    <?php $destinoNavbar = BASE_URL . '/tv/' . rawurlencode($token); require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <main class="container-fluid px-3 px-xl-5 py-4"
        data-tv-painel
        data-tv-endpoint="<?= htmlspecialchars(BASE_URL . '/tv/' . rawurlencode($token) . '/dados?partida=' . (int) $partida['id'], ENT_QUOTES, 'UTF-8') ?>"
        data-tv-modo="partida">
        <header class="tv-title">
            <?php if (!empty($campeonato['imagem_url'])): ?><img src="<?= htmlspecialchars($campeonato['imagem_url'], ENT_QUOTES, 'UTF-8') ?>" alt="Emblema do campeonato" referrerpolicy="no-referrer"><?php endif; ?>
            <div>
                <p class="text-uppercase mb-1">Telão da partida</p>
                <h1><?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></h1>
            </div>
            <div class="tv-header-actions">
                <span class="tv-live" data-tv-feedback role="status" aria-live="polite">Conectando ao telão…</span>
                <button class="btn btn-outline-light" type="button" data-copy-url="<?= htmlspecialchars(BASE_URL . '/tv/' . $token . '/partida/' . (int) $partida['id'], ENT_QUOTES, 'UTF-8') ?>">Copiar link</button>
                <button class="btn btn-warning" type="button" data-fullscreen>Tela cheia</button>
            </div>
        </header>
        <div class="tv-updating-content" data-tv-content aria-live="polite" aria-busy="true">
            <p class="tv-empty">Carregando placar da partida…</p>
        </div>
    </main>
    <script src="<?= BASE_URL ?>/assets/js/televisao.js"></script>
</body>
</html>
