<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscrever equipe | 1-2 Campeonatos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/registrar-time.css">
</head>
<body>
    <?php require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <?php
        $itensNavegacao = [
            ['texto' => 'Meus campeonatos inscritos', 'url' => BASE_URL . '/meus-campeonatos'],
            ['texto' => $campeonato['nome'], 'url' => BASE_URL . '/inscricao/' . rawurlencode($token)],
            ['texto' => 'Inscrição da equipe'],
        ];
        $destinoVoltar = BASE_URL . '/meus-campeonatos';
        $textoDestinoVoltar = 'meus campeonatos inscritos';
        require dirname(__DIR__) . '/layouts/navegacao-interna.php';
    ?>
    <main class="container py-4 py-lg-5">
        <section class="registration-card mt-3">
            <header class="registration-header">
                <p class="text-uppercase small mb-1">Inscrição da equipe</p>
                <h1><?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="mb-0"><?= htmlspecialchars(\App\Domain\StatusInscricao::etiqueta($inscricao['status']), ENT_QUOTES, 'UTF-8') ?></p>
            </header>
            <div class="registration-body">
                <div class="alert alert-info" role="note">
                    <strong>Valor da inscrição:</strong>
                    <?= (float) $campeonato['valor_inscricao'] > 0
                        ? 'R$ ' . number_format((float) $campeonato['valor_inscricao'], 2, ',', '.')
                        : 'Gratuita' ?>.
                    <strong>O que fazer:</strong>
                    preencha os dados do time e de cada atleta, aceite o uso dos dados e clique em <strong>Salvar rascunho</strong>.
                    Depois, clique em <strong>Enviar inscrição</strong> para encaminhar ao organizador.
                    O time só será incluído no campeonato após a confirmação do organizador.
                    <?php if ((float) $campeonato['valor_inscricao'] > 0): ?>
                        Anexe o comprovante antes de enviar.
                    <?php endif; ?>
                </div>
                <?php if (!empty($_SESSION['sucesso_inscricao'])): ?><div class="alert alert-success" role="status"><?= htmlspecialchars($_SESSION['sucesso_inscricao'], ENT_QUOTES, 'UTF-8') ?></div><?php unset($_SESSION['sucesso_inscricao']); endif; ?>
                <?php if (!empty($erros['geral'])): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erros['geral'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <?php if (!empty($erros['atletas'])): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erros['atletas'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <?php if ($inscricao['status'] === 'RECUSADA' && $inscricao['motivo_recusa']): ?><div class="alert alert-warning" role="alert"><strong>Motivo da recusa:</strong> <?= htmlspecialchars($inscricao['motivo_recusa'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <?php if ($inscricao['status'] === 'CONFIRMADA'): ?><div class="alert alert-success">Sua inscrição foi confirmada. O time já participa deste campeonato.</div><?php endif; ?>
                <?php $somenteLeitura = in_array($inscricao['status'], ['ENVIADA','PAGAMENTO_ENVIADO','CONFIRMADA'], true); ?>

                <form method="post" enctype="multipart/form-data" action="<?= BASE_URL ?>/inscricao/<?= rawurlencode($token) ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <h2 class="h4">Dados do time</h2>
                    <div class="mb-3">
                        <label class="form-label" for="inscricao-nome-time">Nome do time</label>
                        <input class="form-control <?= isset($erros['nome_time']) ? 'is-invalid' : '' ?>" id="inscricao-nome-time" name="nome_time" maxlength="255" value="<?= htmlspecialchars($dados['nome_time'] ?? $inscricao['nome_time'], ENT_QUOTES, 'UTF-8') ?>" <?= $somenteLeitura ? 'readonly' : 'required' ?> aria-describedby="nome-time-erro">
                        <div class="invalid-feedback" id="nome-time-erro"><?= htmlspecialchars($erros['nome_time'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <?php if (!$somenteLeitura): ?>
                        <div class="mb-4"><label class="form-label" for="inscricao-escudo">Escudo do time</label><input class="form-control" id="inscricao-escudo" type="file" name="imagem_arquivo" accept="image/jpeg,image/png,image/webp"><div class="form-text">JPG, PNG ou WebP, até 5 MB.</div></div>
                    <?php endif; ?>

                    <h2 class="h4">Atletas</h2>
                    <?php $atletasSalvos = is_array($atletas) ? $atletas : []; $linhas = is_array($dados['atleta_nome'] ?? null) ? $dados['atleta_nome'] : array_column($atletasSalvos, 'nome'); $numeros = is_array($dados['atleta_numero'] ?? null) ? $dados['atleta_numero'] : array_column($atletasSalvos, 'numero'); $posicoes = is_array($dados['atleta_posicao'] ?? null) ? $dados['atleta_posicao'] : array_column($atletasSalvos, 'posicao'); $cpfs = is_array($dados['atleta_cpf'] ?? null) ? $dados['atleta_cpf'] : array_column($atletasSalvos, 'cpf'); $datas = is_array($dados['atleta_data_nascimento'] ?? null) ? $dados['atleta_data_nascimento'] : array_column($atletasSalvos, 'data_nascimento'); $linhasAtletas = max(1, count($linhas)); ?>
                    <div class="d-grid gap-3" id="lista-atletas-inscricao">
                        <?php for ($indice = 0; $indice < $linhasAtletas; $indice++): ?>
                            <div class="border rounded p-3" data-atleta-row>
                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label" for="inscricao-atleta-nome-<?= $indice ?>">Nome do atleta</label><input class="form-control" id="inscricao-atleta-nome-<?= $indice ?>" name="atleta_nome[]" maxlength="255" value="<?= htmlspecialchars($linhas[$indice] ?? '', ENT_QUOTES, 'UTF-8') ?>" <?= $somenteLeitura ? 'readonly' : 'required' ?>></div>
                                    <div class="col-6 col-md-2"><label class="form-label" for="inscricao-atleta-numero-<?= $indice ?>">Camisa <span class="text-secondary">(opcional)</span></label><input class="form-control" id="inscricao-atleta-numero-<?= $indice ?>" name="atleta_numero[]" type="number" min="1" max="99" value="<?= htmlspecialchars((string)($numeros[$indice] ?? ''), ENT_QUOTES, 'UTF-8') ?>" <?= $somenteLeitura ? 'readonly' : '' ?>></div>
                                    <div class="col-6 col-md-3"><label class="form-label" for="inscricao-atleta-cpf-<?= $indice ?>">CPF</label><input class="form-control" id="inscricao-atleta-cpf-<?= $indice ?>" name="atleta_cpf[]" inputmode="numeric" autocomplete="off" maxlength="14" value="<?= htmlspecialchars(isset($cpfs[$indice]) ? \App\Domain\Cpf::mascarado((string)$cpfs[$indice]) : '', ENT_QUOTES, 'UTF-8') ?>" <?= $somenteLeitura ? 'readonly' : 'required' ?> data-cpf-mask></div>
                                    <div class="col-6 col-md-3"><label class="form-label" for="inscricao-atleta-nascimento-<?= $indice ?>">Data de nascimento</label><input class="form-control" id="inscricao-atleta-nascimento-<?= $indice ?>" name="atleta_data_nascimento[]" type="date" value="<?= htmlspecialchars((string)($datas[$indice] ?? ''), ENT_QUOTES, 'UTF-8') ?>" <?= $somenteLeitura ? 'readonly' : 'required' ?>></div>
                                    <div class="col-6 col-md-3"><label class="form-label" for="inscricao-atleta-posicao-<?= $indice ?>">Posição</label><select class="form-select" id="inscricao-atleta-posicao-<?= $indice ?>" name="atleta_posicao[]" <?= $somenteLeitura ? 'disabled' : 'required' ?>><?php foreach (['Goleiro','Fixo','Ala','Pivô'] as $posicao): ?><option value="<?= htmlspecialchars($posicao, ENT_QUOTES, 'UTF-8') ?>" <?= ($posicoes[$indice] ?? '') === $posicao ? 'selected' : '' ?>><?= htmlspecialchars($posicao, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                                    <?php $nascimentoLinha = (string)($datas[$indice] ?? ''); if ($nascimentoLinha !== '' && !empty($campeonato['data_referencia'])) { $idadeLinha = \App\Domain\CategoriaSub::idadeEmAnos(new DateTimeImmutable($nascimentoLinha), new DateTimeImmutable($campeonato['data_referencia'])); $avisoLinha = $idadeLinha !== null ? \App\Domain\CategoriaSub::mensagemCategoria((string)($campeonato['categoria'] ?? 'Livre'), $idadeLinha) : ''; } else { $idadeLinha = null; $avisoLinha = ''; } ?>
                                    <?php if ($idadeLinha !== null): ?><div class="col-12"><small class="text-secondary">Idade na referência: <?= (int)$idadeLinha ?> anos.</small><?php if ($avisoLinha): ?><div class="text-danger"><strong>Atenção:</strong> <?= htmlspecialchars($avisoLinha, ENT_QUOTES, 'UTF-8') ?> O organizador pode aprovar uma exceção.</div><?php endif; ?></div><?php endif; ?>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                    <?php if (!$somenteLeitura): ?><button class="btn btn-outline-primary mt-3" type="button" data-adicionar-atleta-inscricao><i class="bi bi-plus-lg me-1"></i>Adicionar atleta</button><?php endif; ?>

                    <div class="form-check mt-4">
                        <input class="form-check-input" id="consentimento-lgpd" name="consentimento_lgpd" type="checkbox" value="1" <?= $inscricao['consentimento_lgpd'] ? 'checked' : '' ?> <?= $somenteLeitura ? 'disabled' : 'required' ?>>
                        <label class="form-check-label" for="consentimento-lgpd">Autorizo o uso dos dados do time e atletas para organizar este campeonato.</label>
                        <?php if (!empty($erros['consentimento'])): ?><div class="text-danger small"><?= htmlspecialchars($erros['consentimento'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                    <?php if (!$somenteLeitura): ?><button class="btn btn-primary mt-4" type="submit">Salvar rascunho</button><?php endif; ?>
                </form>

                <?php if ((float)$campeonato['valor_inscricao'] > 0): ?>
                    <section class="mt-4 border-top pt-4">
                        <h2 class="h4">Pagamento</h2>
                        <p>Valor da inscrição: <strong>R$ <?= number_format((float)$campeonato['valor_inscricao'], 2, ',', '.') ?></strong></p>
                        <?php if (!$somenteLeitura): ?>
                            <form method="post" enctype="multipart/form-data" action="<?= BASE_URL ?>/inscricao/<?= rawurlencode($token) ?>/comprovante">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <label class="form-label" for="comprovante">Comprovante</label>
                                <input class="form-control" id="comprovante" name="comprovante" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                                <?php if (!empty($erros['comprovante'])): ?><div class="text-danger small mt-1"><?= htmlspecialchars($erros['comprovante'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                                <button class="btn btn-outline-primary mt-2" type="submit">Anexar comprovante</button>
                            </form>
                        <?php elseif ($inscricao['comprovante_nome']): ?>
                            <p>Comprovante enviado: <?= htmlspecialchars($inscricao['comprovante_nome'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

                <?php if (!$somenteLeitura): ?>
                    <form class="mt-4" method="post" action="<?= BASE_URL ?>/inscricao/<?= rawurlencode($token) ?>/enviar">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="btn btn-accent" type="submit">Enviar inscrição</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
