<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cadastrar time | 1-2 Campeonatos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Semi+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/registrar-time.css">
</head>
<body>
    <?php require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <?php
        $itensNavegacao = [
            ['texto' => 'Meus campeonatos', 'url' => BASE_URL . '/home'],
            ['texto' => $campeonato['nome'], 'url' => BASE_URL . '/campeonatos/' . (int) $campeonatoId . '/gerenciar'],
            ['texto' => 'Cadastrar time'],
        ];
        $destinoVoltar = BASE_URL . '/campeonatos/' . (int) $campeonatoId . '/gerenciar';
        $textoDestinoVoltar = $campeonato['nome'];
        require dirname(__DIR__) . '/layouts/navegacao-interna.php';
    ?>

    <main class="container px-3">
        <section class="registration-card" aria-labelledby="form-time-title">
            <header class="registration-header">
                <p class="text-uppercase small mb-1 text-white-50"><i class="bi bi-people me-1" aria-hidden="true"></i><?= htmlspecialchars($campeonato['nome'], ENT_QUOTES, 'UTF-8') ?></p>
                <h1 id="form-time-title">Cadastro opcional pelo organizador</h1>
                <p class="mb-0 mt-2 text-white-50">Normalmente, as equipes usam o link de inscrição. Use este formulário somente para cadastrar uma equipe diretamente.</p>
            </header>

            <div class="registration-body">
                <?php if (!empty($erro)): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <form method="post" enctype="multipart/form-data" action="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/times">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <section aria-labelledby="dados-time-title">
                        <h2 class="section-title mb-3" id="dados-time-title"><i class="bi bi-shield me-2" aria-hidden="true"></i>Dados do time</h2>
                        <div class="mb-4">
                            <label class="form-label" for="time-nome">Nome do time *</label>
                            <input class="form-control" type="text" id="time-nome" name="nome_time" placeholder="Ex.: Estrela Azul" maxlength="255" value="<?= htmlspecialchars($dados['nome_time'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="mb-4"><label class="form-label" for="time-imagem">Escudo do time (opcional)</label><input class="form-control" type="file" id="time-imagem" name="imagem_arquivo" accept="image/jpeg,image/png,image/webp"><div class="form-text">JPG, PNG ou WebP; até 5 MB.</div><img class="upload-preview mt-2" id="time-imagem-preview" alt="Prévia do escudo" hidden></div>
                    </section>

                    <hr class="my-4">

                    <section aria-labelledby="atletas-title">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h2 class="section-title mb-1" id="atletas-title"><i class="bi bi-person-badge me-2" aria-hidden="true"></i>Atletas</h2>
                                <p class="text-secondary small mb-0">Nome, CPF, nascimento e posição são obrigatórios. Camisa é opcional.</p>
                            </div>
                            <button class="btn btn-primary" id="adicionar-atleta" type="button"><i class="bi bi-person-plus-fill me-2" aria-hidden="true"></i>Adicionar outro atleta</button>
                        </div>

                        <div class="d-grid gap-3" id="lista-atletas">
                            <?php $nomesAntigos = $dados['atleta_nome'] ?? []; $numerosAntigos = $dados['atleta_numero'] ?? []; $posicoesAntigas = $dados['atleta_posicao'] ?? []; $cpfsAntigos = $dados['atleta_cpf'] ?? []; $datasAntigas = $dados['atleta_data_nascimento'] ?? []; $linhasAtletas = max(1, is_array($nomesAntigos) ? count($nomesAntigos) : 0); for ($indice = 0; $indice < $linhasAtletas; $indice++): ?>
                                <div class="athlete-row" data-atleta-row role="group" aria-labelledby="titulo-atleta-<?= $indice ?>">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <strong class="text-primary" id="titulo-atleta-<?= $indice ?>" data-titulo-atleta>Atleta <span data-numero-atleta><?= $indice + 1 ?></span></strong>
                                        <button class="btn btn-outline-danger" type="button" data-remover-atleta aria-label="Remover atleta <?= $indice + 1 ?>" <?= $linhasAtletas === 1 ? 'hidden' : '' ?>><i class="bi bi-trash" aria-hidden="true"></i></button>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label" for="atleta-nome-<?= $indice ?>">Nome do atleta *</label>
                                            <input class="form-control" type="text" id="atleta-nome-<?= $indice ?>" name="atleta_nome[]" placeholder="Nome completo" maxlength="255" value="<?= htmlspecialchars($nomesAntigos[$indice] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label" for="atleta-numero-<?= $indice ?>">Camisa (opcional)</label>
                                            <input class="form-control" type="number" id="atleta-numero-<?= $indice ?>" name="atleta_numero[]" min="1" max="99" placeholder="10" value="<?= htmlspecialchars($numerosAntigos[$indice] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label" for="atleta-cpf-<?= $indice ?>">CPF *</label>
                                            <input class="form-control" type="text" id="atleta-cpf-<?= $indice ?>" name="atleta_cpf[]" inputmode="numeric" maxlength="14" required value="<?= htmlspecialchars(isset($cpfsAntigos[$indice]) ? \App\Domain\Cpf::mascarado((string)$cpfsAntigos[$indice]) : '', ENT_QUOTES, 'UTF-8') ?>" data-cpf-mask>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label" for="atleta-nascimento-<?= $indice ?>">Data de nascimento *</label>
                                            <input class="form-control" type="date" id="atleta-nascimento-<?= $indice ?>" name="atleta_data_nascimento[]" required value="<?= htmlspecialchars($datasAntigas[$indice] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <label class="form-label" for="atleta-posicao-<?= $indice ?>">Posição *</label>
                                            <select class="form-select" id="atleta-posicao-<?= $indice ?>" name="atleta_posicao[]" required>
                                                <option value="">Selecione</option><?php foreach (["Goleiro", "Fixo", "Ala", "Piv\u{00F4}"] as $posicao): ?><option value="<?= htmlspecialchars($posicao, ENT_QUOTES, 'UTF-8') ?>" <?= ($posicoesAntigas[$indice] ?? '') === $posicao ? 'selected' : '' ?>><?= htmlspecialchars($posicao, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </section>

                    <div class="d-flex flex-wrap justify-content-between gap-2 border-top pt-3 mt-4">
                        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/gerenciar">Cancelar</a>
                        <button class="btn btn-accent" type="submit"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Salvar time e atletas</button>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <template id="modelo-atleta">
        <div class="athlete-row" data-atleta-row role="group" aria-labelledby="titulo-atleta">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <strong class="text-primary" data-titulo-atleta>Atleta <span data-numero-atleta></span></strong>
                <button class="btn btn-outline-danger" type="button" data-remover-atleta aria-label="Remover atleta"><i class="bi bi-trash" aria-hidden="true"></i></button>
            </div>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label" data-label="nome">Nome do atleta *</label><input class="form-control" type="text" name="atleta_nome[]" maxlength="255" placeholder="Nome completo" required></div>
                <div class="col-6 col-md-2"><label class="form-label" data-label="numero">Camisa (opcional)</label><input class="form-control" type="number" name="atleta_numero[]" min="1" max="99" placeholder="10"></div>
                <div class="col-6 col-md-3"><label class="form-label" data-label="cpf">CPF *</label><input class="form-control" type="text" name="atleta_cpf[]" inputmode="numeric" maxlength="14" required data-cpf-mask></div>
                <div class="col-6 col-md-3"><label class="form-label" data-label="nascimento">Data de nascimento *</label><input class="form-control" type="date" name="atleta_data_nascimento[]" required></div>
                <div class="col-6 col-md-4"><label class="form-label" data-label="posicao">Posição *</label><select class="form-select" name="atleta_posicao[]" required><option value="">Selecione</option><option value="Goleiro">Goleiro</option><option value="Fixo">Fixo</option><option value="Ala">Ala</option><option value="Pivô">Pivô</option></select></div>
            </div>
        </div>
    </template>
    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
