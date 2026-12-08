<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Novo campeonato | 1-2 Campeonatos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Semi+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/registrar-campeonato.css">
</head>
<body>
    <?php require __DIR__ . '/navbar.php'; ?>
    <?php
        $itensNavegacao = [
            ['texto' => 'Meus campeonatos', 'url' => BASE_URL . '/home'],
            ['texto' => 'Novo campeonato'],
        ];
        $destinoVoltar = BASE_URL . '/home';
        $textoDestinoVoltar = 'meus campeonatos';
        require __DIR__ . '/navegacao-interna.php';
    ?>

    <main class="container px-3">
        <section class="registration-card bg-white" aria-labelledby="form-registro-title">
            <header class="registration-header">
                <p class="text-uppercase small mb-1 text-white-50"><i class="bi bi-trophy me-1" aria-hidden="true"></i>Organize uma competição</p>
                <h1 id="form-registro-title">Novo campeonato</h1>
                <p class="mb-0 mt-2 text-white-50">Informe o nome e a data. O formato padrão é pontos corridos; troque se preferir.</p>
            </header>

            <div class="registration-body">
                <?php if (!empty($erro)): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if (!empty($sucesso)): ?>
                    <div class="alert alert-success" role="status"><?= htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/registrar-campeonato" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <?php $formatoSelecionado = $dados['formato'] ?? 'PONTOS_CORRIDOS'; ?>
                    <section class="form-quick-start" aria-labelledby="form-dados-principais">
                        <h2 class="h4" id="form-dados-principais">Dados principais</h2>
                        <p class="form-text">Os campos com * são necessários para criar o campeonato.</p>

                        <div class="mb-3">
                            <label class="form-label" for="registro-nome">Nome do campeonato *</label>
                            <input class="form-control" type="text" id="registro-nome" name="nome" maxlength="255" required autofocus
                                value="<?= htmlspecialchars($dados['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Ex.: Copa de Verão">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label" for="registro-inicio">Data de início *</label>
                                <input class="form-control" type="date" id="registro-inicio" name="data_inicio" required
                                    value="<?= htmlspecialchars($dados['data_inicio'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="registro-fim">Data de término <span class="fw-normal text-secondary">(opcional)</span></label>
                                <input class="form-control" type="date" id="registro-fim" name="data_fim"
                                    value="<?= htmlspecialchars($dados['data_fim'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="registro-formato">Como os times vão jogar? *</label>
                            <select class="form-select" id="registro-formato" name="formato" required>
                                <option value="PONTOS_CORRIDOS" <?= $formatoSelecionado === 'PONTOS_CORRIDOS' ? 'selected' : '' ?>>Pontos corridos</option>
                                <option value="FASE_GRUPOS" <?= $formatoSelecionado === 'FASE_GRUPOS' ? 'selected' : '' ?>>Fase de grupos</option>
                                <option value="MATA_MATA" <?= $formatoSelecionado === 'MATA_MATA' ? 'selected' : '' ?>>Mata-mata</option>
                                <option value="GRUPOS_MATA_MATA" <?= $formatoSelecionado === 'GRUPOS_MATA_MATA' ? 'selected' : '' ?>>Grupos e depois mata-mata</option>
                            </select>
                            <div class="form-text" id="formato-ajuda" aria-live="polite">Todos os times se enfrentam e a classificação define o campeão.</div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6" data-config-grupos>
                                <label class="form-label" for="registro-grupos">Quantidade de grupos</label>
                                <select class="form-select" id="registro-grupos" name="quantidade_grupos">
                                    <?php foreach ([1, 2, 3, 4, 5, 6, 7, 8] as $quantidade): ?><option value="<?= $quantidade ?>" <?= (int)($dados['quantidade_grupos'] ?? 2) === $quantidade ? 'selected' : '' ?>><?= $quantidade ?> grupos</option><?php endforeach; ?>
                                </select>
                                <div class="form-text">Os times serão distribuídos entre os grupos no sorteio.</div>
                            </div>
                            <div class="col-md-6" data-config-classificados>
                                <label class="form-label" for="registro-classificados">Quantos avançam de cada grupo?</label>
                                <select class="form-select" id="registro-classificados" name="classificados_por_grupo">
                                    <?php for ($quantidade = 1; $quantidade <= 8; $quantidade++): ?>
                                        <option value="<?= $quantidade ?>" <?= (int)($dados['classificados_por_grupo'] ?? 2) === $quantidade ? 'selected' : '' ?>><?= $quantidade === 1 ? '1º colocado' : 'Os ' . $quantidade . ' primeiros' ?></option>
                                    <?php endfor; ?>
                                </select>
                                <div class="form-text">Esses times seguem para as partidas eliminatórias.</div>
                            </div>
                            <div class="col-md-6" data-config-turnos>
                                <label class="form-label" for="registro-turnos">Quantas vezes cada time joga?</label>
                                <select class="form-select" id="registro-turnos" name="turnos">
                                    <option value="1" <?= (int)($dados['turnos'] ?? 1) === 1 ? 'selected' : '' ?>>Uma vez</option>
                                    <option value="2" <?= (int)($dados['turnos'] ?? 1) === 2 ? 'selected' : '' ?>>Duas vezes (ida e volta)</option>
                                </select>
                                <div class="form-text">Padrão: uma vez. Ida e volta é opcional.</div>
                            </div>
                        </div>
                    </section>

                    <details class="optional-settings mb-4" <?= !empty($erro) ? 'open' : '' ?>>
                        <summary>Configurações avançadas (opcional)</summary>
                        <p class="form-text mt-2">Você pode deixar esta parte como está e preencher depois.</p>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="registro-categoria">Categoria</label>
                                <select class="form-select" id="registro-categoria" name="categoria" required>
                                    <?php foreach (['Livre','Sub-9','Sub-11','Sub-13','Sub-15','Sub-17','Sub-20','Veterano'] as $categoria): ?>
                                        <option value="<?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?>" <?= ($dados['categoria'] ?? 'Livre') === $categoria ? 'selected' : '' ?>><?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="registro-ano-referencia">Ano para calcular a idade</label>
                                <input class="form-control" type="number" id="registro-ano-referencia" name="ano_referencia" min="1900" max="2200"
                                    value="<?= htmlspecialchars($dados['ano_referencia'] ?? (substr($dados['data_inicio'] ?? date('Y-m-d'), 0, 4)), ENT_QUOTES, 'UTF-8') ?>">
                                <div class="form-text">A idade será calculada em 31 de dezembro desse ano.</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="registro-local">Local principal <span class="fw-normal text-secondary">(opcional)</span></label>
                            <input class="form-control" type="text" id="registro-local" name="local" maxlength="255"
                                value="<?= htmlspecialchars($dados['local'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Ex.: Ginásio Municipal">
                        </div>

                        <fieldset class="mb-3">
                            <legend class="form-label">Locais das partidas <span class="fw-normal text-secondary">(opcional)</span></legend>
                            <p class="form-text">Cadastre os locais para escolhê-los nas partidas.</p>
                            <div id="lista-locais-cadastro">
                                <div class="row g-2 mb-2" data-local-row>
                                    <div class="col-md-5"><label class="form-label small" for="local-nome-0">Nome do local</label><input class="form-control" id="local-nome-0" name="local_nome[]" data-local-nome placeholder="Ex.: Ginásio Municipal"></div>
                                    <div class="col-md-5"><label class="form-label small" for="local-endereco-0">Endereço</label><input class="form-control" id="local-endereco-0" name="local_endereco[]" data-local-endereco placeholder="Rua, número"></div>
                                    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-secondary w-100" type="button" data-remover-local aria-label="Remover este local"><i class="bi bi-trash" aria-hidden="true"></i><span class="d-md-none ms-1">Remover</span></button></div>
                                    <input type="hidden" name="local_ordem[]" data-local-ordem value="1">
                                </div>
                            </div>
                            <button class="btn btn-outline-primary" type="button" data-adicionar-local><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Adicionar outro local</button>
                        </fieldset>

                        <div class="mb-3">
                            <label class="form-label" for="registro-descricao">Descrição <span class="fw-normal text-secondary">(opcional)</span></label>
                            <textarea class="form-control" id="registro-descricao" name="descricao" rows="3" maxlength="10000"
                                placeholder="Conte um pouco sobre o campeonato"><?= htmlspecialchars($dados['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                            <button class="btn btn-outline-secondary mt-2" type="button" data-modelo-descricao>Preencher um modelo</button>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="registro-imagem">Emblema do campeonato <span class="fw-normal text-secondary">(opcional)</span></label>
                            <input class="form-control" type="file" id="registro-imagem" name="imagem_arquivo" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">JPG, PNG ou WebP; até 5 MB.</div>
                            <img class="upload-preview mt-2" id="registro-imagem-preview" alt="Prévia do emblema" hidden>
                        </div>
                    </details>

                    <p class="text-secondary mt-3 mb-4">Após criar o campeonato, um link de inscrição será gerado para as equipes cadastrarem os próprios times e atletas.</p>
                    <div class="d-flex flex-wrap justify-content-between gap-2 border-top pt-3">
                        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/home">Voltar para meus campeonatos</a>
                        <button class="btn btn-accent btn-lg" type="submit"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Criar campeonato</button>
                    </div>
                </form>
            </div>
        </section>
    </main>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
