<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscrições | 1-2 Campeonatos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/gerenciar.css">
</head>
<body>
    <?php require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <?php
        $itensNavegacao = [
            ['texto' => 'Meus campeonatos', 'url' => BASE_URL . '/home'],
            ['texto' => $campeonato['nome'], 'url' => BASE_URL . '/campeonatos/' . (int) $campeonatoId . '/gerenciar'],
            ['texto' => 'Inscrições'],
        ];
        $destinoVoltar = BASE_URL . '/campeonatos/' . (int) $campeonatoId . '/gerenciar#inscricoes';
        $textoDestinoVoltar = $campeonato['nome'];
        require dirname(__DIR__) . '/layouts/navegacao-interna.php';
    ?>
    <main class="container py-4">
        <h1 class="mt-2">Inscrições — <?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($sucesso)): ?><div class="alert alert-success" role="status"><?= htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (!empty($erro)): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <form class="row g-2 align-items-end mb-4" method="get">
            <div class="col-md-4"><label class="form-label" for="filtro-inscricao">Status</label><select class="form-select" id="filtro-inscricao" name="status"><option value="">Todas</option><?php foreach (['RASCUNHO','ENVIADA','PAGAMENTO_ENVIADO','CONFIRMADA','RECUSADA'] as $status): ?><option value="<?= $status ?>" <?= $statusFiltro === $status ? 'selected' : '' ?>><?= htmlspecialchars(\App\Domain\StatusInscricao::etiqueta($status), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2"><button class="btn btn-primary" type="submit">Filtrar</button></div>
        </form>
        <?php if ($inscricoes === []): ?><div class="alert alert-info">Nenhuma inscrição encontrada.</div><?php endif; ?>
        <?php foreach ($inscricoes as $inscricao): ?>
            <article class="management-card mb-3">
                <div class="d-flex flex-wrap justify-content-between gap-3">
                    <div><h2 class="h4"><?= htmlspecialchars($inscricao['nome_time'], ENT_QUOTES, 'UTF-8') ?></h2><p class="mb-1"><?= htmlspecialchars($inscricao['responsavel_nome'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($inscricao['responsavel_email'], ENT_QUOTES, 'UTF-8') ?></p><span class="badge text-bg-light"><?= htmlspecialchars(\App\Domain\StatusInscricao::etiqueta($inscricao['status']), ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div>
                        <?php $podeConfirmar = \App\Domain\StatusInscricao::podeConfirmar((string)$inscricao['status'], (float)$campeonato['valor_inscricao'], !empty($inscricao['comprovante_caminho'])); ?>
                        <?php if ($podeConfirmar): ?>
                            <form class="d-inline" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/inscricoes/<?= (int)$inscricao['id'] ?>/confirmar"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-success" type="submit"><?= (float)$campeonato['valor_inscricao'] > 0 ? 'Confirmar pagamento e inscrição' : 'Confirmar inscrição' ?></button></form>
                        <?php elseif ((float)$campeonato['valor_inscricao'] > 0 && $inscricao['status'] === 'ENVIADA'): ?>
                            <p class="small text-warning mb-2"><?= empty($inscricao['comprovante_caminho']) ? 'Aguardando comprovante de pagamento.' : 'Aguardando envio da inscrição com o comprovante.' ?></p>
                        <?php endif; ?>
                        <?php if (in_array($inscricao['status'], ['ENVIADA','PAGAMENTO_ENVIADO'], true)): ?>
                            <details class="d-inline-block mt-2"><summary class="btn btn-outline-danger">Recusar</summary><form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/inscricoes/<?= (int)$inscricao['id'] ?>/recusar"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><label class="form-label" for="motivo-<?= (int)$inscricao['id'] ?>">Motivo da recusa</label><textarea class="form-control mb-2" id="motivo-<?= (int)$inscricao['id'] ?>" name="motivo" required></textarea><button class="btn btn-danger" type="submit">Confirmar recusa</button></form></details>
                        <?php endif; ?>
                    </div>
                </div>
                <p class="mt-2 mb-1"><strong>Valor da inscrição:</strong> <?= (float)$campeonato['valor_inscricao'] > 0 ? 'R$ ' . number_format((float)$campeonato['valor_inscricao'], 2, ',', '.') : 'Gratuita' ?></p>
                <?php if ((float)$campeonato['valor_inscricao'] > 0 && $inscricao['valor_pago'] !== null): ?><p class="mb-1"><strong>Valor informado como pago:</strong> R$ <?= number_format((float)$inscricao['valor_pago'], 2, ',', '.') ?></p><?php endif; ?>
                <?php if (!empty($inscricao['comprovante_nome'])): ?><p class="mt-3 mb-1"><strong>Comprovante:</strong> <a target="_blank" rel="noopener" href="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/inscricoes/<?= (int)$inscricao['id'] ?>/comprovante"><?= htmlspecialchars($inscricao['comprovante_nome'], ENT_QUOTES, 'UTF-8') ?></a></p><?php endif; ?>
                <?php if (is_array($inscricao['atletas']) && $inscricao['atletas'] !== []): ?><div class="mt-3"><strong>Atletas</strong><ul class="mb-0"><?php foreach ($inscricao['atletas'] as $atleta): ?>
                    <?php
                        $nascimento = $atleta['data_nascimento'] ? new DateTimeImmutable($atleta['data_nascimento']) : null;
                        $referencia = $campeonato['data_referencia'] ? new DateTimeImmutable($campeonato['data_referencia']) : null;
                        $idade = $nascimento && $referencia ? \App\Domain\CategoriaSub::idadeEmAnos($nascimento, $referencia) : null;
                        $aviso = $idade !== null ? \App\Domain\CategoriaSub::mensagemCategoria((string)($campeonato['categoria'] ?? 'Livre'), $idade) : '';
                    ?>
                    <li>
                        <?= !empty($atleta['numero']) ? '#' . (int)$atleta['numero'] . ' ' : '' ?><?= htmlspecialchars($atleta['nome'], ENT_QUOTES, 'UTF-8') ?> —
                        <?= htmlspecialchars($atleta['posicao'], ENT_QUOTES, 'UTF-8') ?> —
                        CPF <?= htmlspecialchars(\App\Domain\Cpf::mascarado((string)$atleta['cpf']), ENT_QUOTES, 'UTF-8') ?> —
                        nascimento <?= htmlspecialchars((new DateTimeImmutable($atleta['data_nascimento']))->format('d/m/Y'), ENT_QUOTES, 'UTF-8') ?> —
                        <?= $idade !== null ? $idade . ' anos' : 'idade não calculada' ?>
                        <?php if ($aviso): ?>
                            <span class="text-danger"><strong>Atenção:</strong> <?= htmlspecialchars($aviso, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if (empty($atleta['excecao_sub'])): ?>
                                <form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/inscricoes/<?= (int)$inscricao['id'] ?>/atletas/<?= (int)$atleta['id'] ?>/excecao">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <label class="form-label" for="excecao-<?= (int)$atleta['id'] ?>">Justificativa da exceção</label>
                                    <textarea class="form-control mb-2" id="excecao-<?= (int)$atleta['id'] ?>" name="justificativa" required></textarea>
                                    <button class="btn btn-sm btn-warning" type="submit">Aprovar exceção</button>
                                </form>
                            <?php else: ?>
                                <span class="badge text-bg-warning">Exceção aprovada: <?= htmlspecialchars($atleta['justificativa_excecao'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?></ul></div><?php endif; ?>
                <?php if (!empty($inscricao['motivo_recusa'])): ?><p class="mt-2 mb-0"><strong>Motivo:</strong> <?= htmlspecialchars($inscricao['motivo_recusa'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </main>
</body>
</html>
