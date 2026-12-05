<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Meus campeonatos | 1-2 Campeonatos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css">
</head>
<body class="bg-home">
    <?php require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <?php
        $itensNavegacao = [['texto' => 'Meus campeonatos inscritos']];
        require dirname(__DIR__) . '/layouts/navegacao-interna.php';
    ?>
    <main class="container py-4 py-lg-5">
        <h1>Meus campeonatos inscritos</h1>
        <section class="mt-4 mb-4">
            <h2 class="h3">Horários das partidas</h2>
            <?php if (!empty($partidasPendentes)): foreach ($partidasPendentes as $partidaEquipe): ?>
                <article class="painel mb-3">
                    <strong><?= htmlspecialchars($partidaEquipe['nome_campeonato'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <p class="mb-2"><?= htmlspecialchars($partidaEquipe['time_mandante'], ENT_QUOTES, 'UTF-8') ?> × <?= htmlspecialchars($partidaEquipe['time_visitante'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="mb-2"><?= (new DateTimeImmutable($partidaEquipe['data_hora']))->format('d/m/Y H:i') ?></p>
                    <?php if (!empty($partidaEquipe['confirmado_em'])): ?><span class="badge text-bg-success">Confirmado em <?= (new DateTimeImmutable($partidaEquipe['confirmado_em']))->format('d/m/Y H:i') ?></span><?php else: ?><span class="badge text-bg-warning mb-2">Pendente</span><form method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$partidaEquipe['id_campeonato'] ?>/partidas/<?= (int)$partidaEquipe['id'] ?>/confirmar-horario">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="btn btn-outline-primary" type="submit">Confirmar ciência do horário</button>
                    </form><?php endif; ?>
                </article>
            <?php endforeach; else: ?>
                <p class="text-secondary">Nenhum horário publicado aguardando sua confirmação.</p>
            <?php endif; ?>
        </section>
        <?php if ($confirmadas === []): ?><div class="alert alert-info">Nenhum campeonato confirmado ainda. Complete sua inscrição e aguarde a resposta do organizador.</div><?php endif; ?>
        <div class="row g-3">
            <?php foreach ($confirmadas as $inscricao): ?>
                <div class="col-md-6"><article class="painel h-100"><h2 class="h4"><?= htmlspecialchars($inscricao['nome_campeonato'], ENT_QUOTES, 'UTF-8') ?></h2><p class="mb-1">Time: <?= htmlspecialchars($inscricao['nome_time'], ENT_QUOTES, 'UTF-8') ?></p><span class="badge text-bg-success">Inscrição confirmada</span></article></div>
            <?php endforeach; ?>
        </div>
        <section class="mt-5">
            <h2 class="h3">Status das minhas inscrições</h2>
            <?php if ($todas === []): ?><p class="text-secondary">Você ainda não iniciou nenhuma inscrição.</p><?php endif; ?>
            <?php foreach ($todas as $inscricao): ?>
                <article class="painel mb-3"><div class="d-flex flex-wrap justify-content-between gap-2"><div><strong><?= htmlspecialchars($inscricao['nome_campeonato'], ENT_QUOTES, 'UTF-8') ?></strong><div><?= htmlspecialchars($inscricao['nome_time'] ?: 'Time ainda não informado', ENT_QUOTES, 'UTF-8') ?></div></div><span class="badge text-bg-light"><?= htmlspecialchars(\App\Domain\StatusInscricao::etiqueta($inscricao['status']), ENT_QUOTES, 'UTF-8') ?></span></div><?php if ($inscricao['motivo_recusa']): ?><p class="text-danger mt-2 mb-0"><strong>Motivo:</strong> <?= htmlspecialchars($inscricao['motivo_recusa'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?></article>
            <?php endforeach; ?>
        </section>
    </main>
</body>
</html>
