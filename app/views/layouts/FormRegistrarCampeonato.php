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

    <main class="container px-3">
        <section class="registration-card bg-white" aria-labelledby="form-registro-title">
            <header class="registration-header">
                <p class="text-uppercase small mb-1 text-white-50"><i class="bi bi-trophy me-1" aria-hidden="true"></i>Organize uma competição</p>
                <h1 id="form-registro-title">Novo campeonato</h1>
                <p class="mb-0 mt-2 text-white-50">Informe o nome e as datas do torneio.</p>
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

                    <div class="mb-3">
                        <label class="form-label" for="registro-nome">Nome do campeonato</label>
                        <input class="form-control" type="text" id="registro-nome" name="nome" maxlength="255" required autofocus
                            value="<?= htmlspecialchars($dados['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Ex.: Copa de Verão">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="registro-local">Local <span class="fw-normal text-secondary">(opcional)</span></label>
                        <input class="form-control" type="text" id="registro-local" name="local" maxlength="255"
                            value="<?= htmlspecialchars($dados['local'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Ex.: Ginásio Municipal">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="registro-descricao">Descrição <span class="fw-normal text-secondary">(opcional)</span></label>
                        <textarea class="form-control" id="registro-descricao" name="descricao" rows="3" maxlength="10000"
                            placeholder="Conte um pouco sobre o campeonato"><?= htmlspecialchars($dados['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <div class="mb-3"><label class="form-label" for="registro-imagem">Emblema do campeonato (opcional)</label><input class="form-control" type="file" id="registro-imagem" name="imagem_arquivo" accept="image/jpeg,image/png,image/webp"><div class="form-text">JPG, PNG ou WebP; ate 5 MB.</div><img class="upload-preview mt-2" id="registro-imagem-preview" alt="Previa do emblema" hidden></div>

                    <?php $formatoSelecionado = $dados['formato'] ?? 'PONTOS_CORRIDOS'; ?>
                    <div class="mb-3">
                        <label class="form-label" for="registro-formato">Formato do campeonato</label>
                        <select class="form-select" id="registro-formato" name="formato" required>
                            <option value="PONTOS_CORRIDOS" <?= $formatoSelecionado === 'PONTOS_CORRIDOS' ? 'selected' : '' ?>>Pontos corridos</option>
                            <option value="FASE_GRUPOS" <?= $formatoSelecionado === 'FASE_GRUPOS' ? 'selected' : '' ?>>Fase de grupos</option>
                            <option value="MATA_MATA" <?= $formatoSelecionado === 'MATA_MATA' ? 'selected' : '' ?>>Mata-mata</option>
                            <option value="GRUPOS_MATA_MATA" <?= $formatoSelecionado === 'GRUPOS_MATA_MATA' ? 'selected' : '' ?>>Fase de grupos + mata-mata</option>
                        </select>
                        <div class="form-text" id="formato-ajuda">Escolha como os times vão disputar o campeonato.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6" data-config-grupos>
                            <label class="form-label" for="registro-grupos">Quantidade de grupos</label>
                            <select class="form-select" id="registro-grupos" name="quantidade_grupos">
                                <?php foreach ([2, 3, 4, 5, 6, 7, 8] as $quantidade): ?><option value="<?= $quantidade ?>" <?= (int)($dados['quantidade_grupos'] ?? 2) === $quantidade ? 'selected' : '' ?>><?= $quantidade ?> grupos</option><?php endforeach; ?>
                            </select>
                            <div class="form-text">Os times serão distribuídos entre os grupos no sorteio.</div>
                        </div>
                        <div class="col-md-6" data-config-classificados>
                            <label class="form-label" for="registro-classificados">Classificados por grupo</label>
                            <select class="form-select" id="registro-classificados" name="classificados_por_grupo">
                                <option value="2" selected>Os 2 primeiros</option>
                            </select>
                            <div class="form-text">As vagas formam a chave eliminatória após a fase de grupos.</div>
                        </div>
                        <div class="col-md-6" data-config-turnos>
                            <label class="form-label" for="registro-turnos">Turnos</label>
                            <select class="form-select" id="registro-turnos" name="turnos" required>
                                <option value="1" <?= (int)($dados['turnos'] ?? 1) === 1 ? 'selected' : '' ?>>Um turno (ida)</option>
                                <option value="2" <?= (int)($dados['turnos'] ?? 1) === 2 ? 'selected' : '' ?>>Dois turnos (ida e volta)</option>
                            </select>
                            <div class="form-text">Aplica-se aos pontos corridos e aos jogos de grupo.</div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="registro-inicio">Data de início</label>
                            <input class="form-control" type="date" id="registro-inicio" name="data_inicio" required
                                value="<?= htmlspecialchars($dados['data_inicio'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="registro-fim">Data de término <span class="fw-normal text-secondary">(opcional)</span></label>
                            <input class="form-control" type="date" id="registro-fim" name="data_fim"
                                value="<?= htmlspecialchars($dados['data_fim'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>

                    <p class="text-secondary small mt-3 mb-4">O campeonato será criado com status “Planejado”. Você poderá adicionar times depois.</p>
                    <div class="d-flex flex-wrap justify-content-between gap-2 border-top pt-3">
                        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/home">Voltar</a>
                        <button class="btn btn-accent" type="submit"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Criar campeonato</button>
                    </div>
                </form>
            </div>
        </section>
    </main>
<script>document.getElementById("registro-imagem")?.addEventListener("change",e=>{const f=e.target.files[0],i=document.getElementById("registro-imagem-preview");if(f){i.src=URL.createObjectURL(f);i.hidden=false}else{i.hidden=true}});</script>
<script>
    const formatoSelect = document.getElementById('registro-formato');
    const grupoSelect = document.getElementById('registro-grupos');
    const formatosComGrupos = ['FASE_GRUPOS', 'GRUPOS_MATA_MATA'];
    function atualizarOpcoesFormato() {
        const formato = formatoSelect.value;
        const temGrupos = formatosComGrupos.includes(formato);
        const turnosSelect = document.getElementById('registro-turnos');
        document.querySelector('[data-config-grupos]').hidden = !temGrupos;
        document.querySelector('[data-config-classificados]').hidden = formato !== 'GRUPOS_MATA_MATA';
        document.querySelector('[data-config-turnos]').hidden = formato === 'MATA_MATA';
        grupoSelect.required = temGrupos;
        turnosSelect.required = formato !== 'MATA_MATA';
        const quantidadeAtual = Number(grupoSelect.value || grupoSelect.dataset.valorInicial || 2);
        grupoSelect.innerHTML = '';
        const valores = formato === 'GRUPOS_MATA_MATA' ? [2, 4, 8] : [2, 3, 4, 5, 6, 7, 8];
        valores.forEach(valor => grupoSelect.add(new Option(`${valor} grupos`, valor)));
        grupoSelect.value = valores.includes(quantidadeAtual) ? String(quantidadeAtual) : String(valores[0]);
        document.getElementById('formato-ajuda').textContent = formato === 'PONTOS_CORRIDOS'
            ? 'Todos os times se enfrentam e a classificação define o campeão.'
            : formato === 'FASE_GRUPOS'
                ? 'Os times jogam dentro dos grupos; o primeiro de cada grupo vence.'
                : formato === 'MATA_MATA'
                    ? 'Cada derrota elimina o time. Use 2, 4, 8 ou 16 times para formar uma chave completa.'
                    : 'Os times disputam grupos e os dois primeiros de cada grupo avançam para o mata-mata.';
    }
    grupoSelect.dataset.valorInicial = grupoSelect.value;
    formatoSelect.addEventListener('change', atualizarOpcoesFormato);
    atualizarOpcoesFormato();
</script>
</body>
</html>
