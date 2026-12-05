<?php if ($campeonatos === false): ?>
    <div class="alert alert-danger" role="alert">
        Não foi possível carregar seus campeonatos. Tente novamente mais tarde.
    </div>
<?php elseif ($campeonatos === []): ?>
    <?php
    $mensagemVazia = match ($statusFiltro) {
        'PLANEJADO' => 'Você ainda não tem nenhum campeonato planejado.',
        'EM_ANDAMENTO' => 'Você ainda não tem nenhum campeonato em andamento.',
        'FINALIZADO' => 'Você ainda não tem nenhum campeonato finalizado.',
        default => 'Você ainda não cadastrou campeonatos.',
    };
    ?>
    <div class="alert alert-info" role="status">
        <?= htmlspecialchars($mensagemVazia, ENT_QUOTES, 'UTF-8') ?>
        <?php if ($statusFiltro === null): ?>
            <a href="<?= BASE_URL ?>/registrar-campeonato">Criar campeonato</a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/home">Ver todos</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <?php foreach ($campeonatos as $campeonato): ?>
        <?php
        $statusInfo = \App\Core\Apresentacao::statusCampeonato($campeonato['status']);
        $dataInicio = (new DateTimeImmutable($campeonato['data_inicio']))->format('d/m/Y');
        $dataFim = $campeonato['data_fim']
            ? (new DateTimeImmutable($campeonato['data_fim']))->format('d/m/Y')
            : 'sem data de término';
        $idCampeonato = (int) $campeonato['id'];
        $quantidadeTimes = (int) $campeonato['total_times'];
        $quantidadePartidas = (int) $campeonato['total_partidas'];
        [$textoAcao, $ajudaAcao, $urlAcao] = match (true) {
            $quantidadeTimes === 0 => [
                'Adicionar o primeiro time',
                'Comece cadastrando um time e seus atletas.',
                BASE_URL . '/campeonatos/' . $idCampeonato . '/times/novo',
            ],
            $quantidadeTimes < 2 => [
                'Adicionar mais um time',
                'Com dois times, você poderá montar as partidas.',
                BASE_URL . '/campeonatos/' . $idCampeonato . '/times/novo',
            ],
            $quantidadePartidas === 0 => [
                'Montar as partidas',
                'Os times já estão cadastrados. Agora organize os jogos.',
                BASE_URL . '/campeonatos/' . $idCampeonato . '/sorteio',
            ],
            $campeonato['status'] === 'FINALIZADO' => [
                'Ver resultados',
                'Confira os resultados e a classificação final.',
                BASE_URL . '/campeonatos/' . $idCampeonato . '/gerenciar#visao',
            ],
            default => [
                'Abrir partidas',
                'Veja os horários, registre os placares e acompanhe os jogos.',
                BASE_URL . '/campeonatos/' . $idCampeonato . '/gerenciar#rodadas',
            ],
        };
        ?>
        <article class="camp camp-<?= htmlspecialchars($statusInfo[1], ENT_QUOTES, 'UTF-8') ?>">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="min-w-0">
                    <span class="badge-status badge-<?= htmlspecialchars($statusInfo[1], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($statusInfo[0], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <h2 class="camp-nome mt-2 mb-1">
                        <?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?>
                    </h2>
                    <p class="camp-periodo mb-0">
                        <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                        <?= htmlspecialchars($dataInicio, ENT_QUOTES, 'UTF-8') ?> até
                        <?= htmlspecialchars($dataFim, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>
            </div>
            <div class="camp-resumo small text-secondary mt-3 d-flex flex-wrap gap-3">
                <span><i class="bi bi-shield me-1" aria-hidden="true"></i><?= (int)$campeonato['total_times'] ?> times</span>
                <span><i class="bi bi-calendar-event me-1" aria-hidden="true"></i><?= (int)$campeonato['total_partidas'] ?> partidas</span>
                <?php if (!empty($campeonato['proxima_partida'])): ?><span><i class="bi bi-clock me-1" aria-hidden="true"></i>Próxima: <?= (new DateTimeImmutable($campeonato['proxima_partida']))->format('d/m H:i') ?></span><?php endif; ?>
            </div>
            <div class="camp-next-step mt-3">
                <div>
                    <span class="camp-next-step__label">Próximo passo</span>
                    <p class="camp-next-step__help mb-0"><?= htmlspecialchars($ajudaAcao, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="camp-acoes">
                    <a class="btn btn-accent" href="<?= htmlspecialchars($urlAcao, ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i><?= htmlspecialchars($textoAcao, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/campeonatos/<?= $idCampeonato ?>/gerenciar">
                        Abrir painel
                    </a>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
<?php endif; ?>

<?php if ($totalPaginas > 1): ?>
    <nav class="mt-3" aria-label="Paginação dos campeonatos">
        <ul class="pagination justify-content-center mb-0">
            <?php if ($paginaAtual > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="<?= BASE_URL ?>/home?<?= htmlspecialchars(http_build_query(array_filter(['pagina'=>$paginaAtual-1,'status'=>$statusFiltro,'busca'=>$termoBusca], static fn($v)=>$v!==null && $v!=='')), ENT_QUOTES, 'UTF-8') ?>">Anterior</a>
                </li>
            <?php endif; ?>

            <?php
            $inicioPaginas = max(1, $paginaAtual - 2);
            $fimPaginas = min($totalPaginas, $paginaAtual + 2);
            for ($pagina = $inicioPaginas; $pagina <= $fimPaginas; $pagina++):
            ?>
                <li class="page-item <?= $pagina === $paginaAtual ? 'active' : '' ?>">
                    <a class="page-link" href="<?= BASE_URL ?>/home?<?= htmlspecialchars(http_build_query(array_filter(['pagina'=>$pagina,'status'=>$statusFiltro,'busca'=>$termoBusca], static fn($v)=>$v!==null && $v!=='')), ENT_QUOTES, 'UTF-8') ?>"
                        <?= $pagina === $paginaAtual ? 'aria-current="page"' : '' ?>>
                        <?= $pagina ?>
                    </a>
                </li>
            <?php endfor; ?>

            <?php if ($paginaAtual < $totalPaginas): ?>
                <li class="page-item">
                    <a class="page-link" href="<?= BASE_URL ?>/home?<?= htmlspecialchars(http_build_query(array_filter(['pagina'=>$paginaAtual+1,'status'=>$statusFiltro,'busca'=>$termoBusca], static fn($v)=>$v!==null && $v!=='')), ENT_QUOTES, 'UTF-8') ?>">Próxima</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>
