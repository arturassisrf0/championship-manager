<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de campeonatos | 1-2 Campeonatos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Semi+Condensed:ital,wght@0,600;0,700;1,700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css">
</head>

<body class="bg-home">

    <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo</a>

    <?php
    require('layouts/navbar.php');
    ?>

    <main id="conteudo-principal" class="container py-4 py-lg-5">
        <?php if (!empty($sucessoHome)): ?><div class="alert alert-success" role="status"><?= htmlspecialchars($sucessoHome, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php
        require('layouts/primeira_section.php')
            ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <?php require('layouts/segunda_section.php') ?>
                <p class="small text-secondary" aria-live="polite">
                    <?= (int)$totalCampeonatos ?> <?= (int)$totalCampeonatos === 1 ? 'campeonato encontrado' : 'campeonatos encontrados' ?>
                    <?php if ($termoBusca !== ''): ?>para “<?= htmlspecialchars($termoBusca, ENT_QUOTES, 'UTF-8') ?>”<?php endif; ?>
                </p>

                <div class="d-grid gap-3">
                    <?php require('layouts/terceira_section.php') ?>
                </div>
            </div>

            <aside class="col-lg-4">
                <section class="painel">
                    <h2 class="painel-titulo">Próximas partidas</h2>
                    <?php if ($proximasPartidas === false): ?>
                        <p class="text-secondary mb-0">Não foi possível carregar as partidas.</p>
                    <?php elseif ($proximasPartidas === []): ?>
                        <p class="text-secondary mb-0">Ainda não há partidas agendadas ou em andamento.</p>
                    <?php else: ?>
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($proximasPartidas as $jogo): ?><li class="jogo">
                                <time class="jogo-data" datetime="<?= htmlspecialchars((new DateTimeImmutable($jogo['data_hora']))->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"><?= (new DateTimeImmutable($jogo['data_hora']))->format('d/m') ?><br><small><?= (new DateTimeImmutable($jogo['data_hora']))->format('H:i') ?></small></time>
                                <div><p class="jogo-times mb-0"><?= htmlspecialchars($jogo['time_mandante'], ENT_QUOTES, 'UTF-8') ?> <span><?= (int)$jogo['gols_time_mandante'] ?> × <?= (int)$jogo['gols_time_visitante'] ?></span> <?= htmlspecialchars($jogo['time_visitante'], ENT_QUOTES, 'UTF-8') ?></p><p class="jogo-camp mb-0"><a href="<?= BASE_URL ?>/campeonatos/<?= (int)$jogo['id_campeonato'] ?>/gerenciar"><?= htmlspecialchars($jogo['nome_campeonato'], ENT_QUOTES, 'UTF-8') ?></a></p></div>
                            </li><?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <section class="painel mt-4">
                    <h2 class="painel-titulo">Como começar</h2>
                    <ol class="passos mb-0">
                        <li>Crie o campeonato com nome e datas.</li>
                        <li>Volte para a pagina inicial e clique em "gerenciar"</li>
                        <li>Cadastre os times e os atletas.</li>
                        <li>Monte as rodadas e as partidas.</li>
                        <li>Registre gols e cartões durante os jogos.</li>
                    </ol>
                </section>
            </aside>
        </div>
    </main>
</body>

</html>
