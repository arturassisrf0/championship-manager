<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Súmula virtual | 1-2 Campeonatos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sumula.css">
</head>
<body>
    <?php if (!empty($publicMode)) $destinoNavbar = BASE_URL . '/sumula-compartilhada/' . rawurlencode($publicToken); require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <?php if (empty($publicMode)): ?>
        <?php
            $itensNavegacao = [
                ['texto' => 'Meus campeonatos', 'url' => BASE_URL . '/home'],
                ['texto' => $partida['nome_campeonato'], 'url' => BASE_URL . '/campeonatos/' . (int) $campeonatoId . '/gerenciar'],
                ['texto' => 'Súmula'],
            ];
            $destinoVoltar = BASE_URL . '/campeonatos/' . (int) $campeonatoId . '/gerenciar#rodadas';
            $textoDestinoVoltar = 'as rodadas';
            require dirname(__DIR__) . '/layouts/navegacao-interna.php';
        ?>
    <?php endif; ?>

    <a class="skip-link" href="#conteudo-sumula">Pular para o conteúdo</a>
    <main id="conteudo-sumula" class="container py-4 py-lg-5">
        <p class="text-secondary mb-1">Campeonato: <?= htmlspecialchars($partida['nome_campeonato'], ENT_QUOTES, 'UTF-8') ?> · Rodada <?= (int) $partida['numero_rodada'] ?></p>
        <h1 class="page-title mb-4">Súmula virtual</h1>

        <?php if (!empty($publicMode)): ?><p class="badge text-bg-info mb-4">Preenchimento por link compartilhado</p><?php else: ?><ul class="nav nav-tabs mb-4">
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/campeonatos/<?= (int) $campeonatoId ?>/gerenciar#rodadas">Partida</a></li>
            <li class="nav-item"><span class="nav-link active" aria-current="page">Súmula virtual</span></li>
        </ul><?php endif; ?>

        <?php if (!empty($erro)): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (!empty($sucesso)): ?><div class="alert alert-success" role="status"><?= htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

        <section class="scoreboard mb-4" aria-label="Placar da partida">
            <div class="d-flex flex-wrap justify-content-center align-items-center gap-3 gap-md-5">
                <div class="text-center"><?php if ($partida['imagem_mandante']): ?><img class="sheet-team-logo" src="<?= htmlspecialchars($partida['imagem_mandante'], ENT_QUOTES, 'UTF-8') ?>" alt="" referrerpolicy="no-referrer"><?php endif; ?><div class="fw-semibold"><?= htmlspecialchars($partida['time_mandante'], ENT_QUOTES, 'UTF-8') ?></div><div class="score-number"><?= (int) $partida['gols_time_mandante'] ?></div></div>
                <span class="fs-3 text-white-50">×</span>
                <div class="text-center"><?php if ($partida['imagem_visitante']): ?><img class="sheet-team-logo" src="<?= htmlspecialchars($partida['imagem_visitante'], ENT_QUOTES, 'UTF-8') ?>" alt="" referrerpolicy="no-referrer"><?php endif; ?><div class="fw-semibold"><?= htmlspecialchars($partida['time_visitante'], ENT_QUOTES, 'UTF-8') ?></div><div class="score-number"><?= (int) $partida['gols_time_visitante'] ?></div></div>
            </div>
            <div class="small text-white-50 mt-2"><?= (new DateTimeImmutable($partida['data_hora']))->format('d/m/Y H:i') ?> · <?= htmlspecialchars(\App\Core\Apresentacao::statusPartida($partida['status'])[0], ENT_QUOTES, 'UTF-8') ?></div>
        </section>

        <?php
            $duracaoPeriodo = (int) ($partida['duracao_periodo_minutos'] ?? 20);
            $acumulado = (int) ($partida['cronometro_acumulado'] ?? 0);
            if (($partida['cronometro_status'] ?? 'PARADO') === 'RODANDO' && !empty($partida['cronometro_inicio'])) {
                $acumulado += max(0, time() - strtotime($partida['cronometro_inicio']));
            }
            $acumulado = min($duracaoPeriodo * 60, $acumulado);
            $cronometroTexto = str_pad((string) intdiv($acumulado, 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) ($acumulado % 60), 2, '0', STR_PAD_LEFT);
        ?>
        <section class="sheet-card mb-4" aria-label="Cronômetro da partida">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div><span class="text-secondary">Período <?= (int) ($partida['cronometro_periodo'] ?? 1) ?></span><strong class="d-block fs-2" data-cronometro-segundos="<?= $acumulado ?>" data-cronometro-status="<?= htmlspecialchars($partida['cronometro_status'] ?? 'PARADO', ENT_QUOTES, 'UTF-8') ?>" data-duracao-segundos="<?= $duracaoPeriodo * 60 ?>"><?= $cronometroTexto ?></strong></div>
                <?php if (empty($publicMode) && $partida['status'] !== 'FINALIZADA'): ?>
                    <form class="d-flex flex-wrap gap-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/cronometro">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="btn btn-primary" name="acao" value="INICIAR" type="submit">Iniciar</button>
                        <button class="btn btn-outline-primary" name="acao" value="PAUSAR" type="submit">Pausar</button>
                        <button class="btn btn-outline-danger" name="acao" value="ENCERRAR_PERIODO" type="submit">Encerrar período</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>

        <?php
            $faltasMandante = 0;
            $faltasVisitante = 0;
            $periodoAtual = (int) ($partida['cronometro_periodo'] ?? 1);
            foreach ($eventos as $evento) {
                if (($evento['tipo'] ?? '') !== 'FALTA' || (int) ($evento['periodo'] ?? 1) !== $periodoAtual) continue;
                if ((int) ($evento['id_time'] ?? 0) === (int) $partida['id_time_mandante']) $faltasMandante++;
                if ((int) ($evento['id_time'] ?? 0) === (int) $partida['id_time_visitante']) $faltasVisitante++;
            }
        ?>
        <div class="row g-3 mb-4">
            <?php foreach ([[$partida['id_time_mandante'], $partida['time_mandante'], $faltasMandante], [$partida['id_time_visitante'], $partida['time_visitante'], $faltasVisitante]] as [$idTimePainel, $nomeTimePainel, $faltasPainel]): ?>
                <div class="col-md-6">
                    <section class="sheet-card h-100" aria-label="Painel de <?= htmlspecialchars($nomeTimePainel, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 mb-0"><?= htmlspecialchars($nomeTimePainel, ENT_QUOTES, 'UTF-8') ?></h2><span class="badge <?= $faltasPainel >= 5 ? 'text-bg-danger' : 'text-bg-secondary' ?>">Faltas: <?= $faltasPainel ?><?= $faltasPainel >= 5 ? ' · tiro livre direto' : '' ?></span></div>
                        <div class="d-grid gap-2">
                            <?php foreach ($atletas as $atletaPainel): if ((int) ($atletaPainel['id_time'] ?? 0) !== (int) $idTimePainel && $atletaPainel['nome_time'] !== $nomeTimePainel) continue; ?>
                                <article class="border rounded p-2">
                                    <strong class="d-block mb-2"><?= !empty($atletaPainel['numero']) ? '#' . (int)$atletaPainel['numero'] . ' ' : '' ?><?= htmlspecialchars($atletaPainel['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <?php if (empty($publicMode) || !empty($publicMode)): ?>
                                        <div class="d-grid sheet-actions">
                                            <?php foreach ([['GOL','Gol','btn-primary'],['CARTAO_AMARELO','Amarelo','btn-warning'],['CARTAO_VERMELHO','Vermelho','btn-danger'],['FALTA','Falta','btn-outline-secondary']] as [$tipoAcao,$textoAcao,$classeAcao]): ?>
                                                <form method="post" action="<?= !empty($publicMode) ? BASE_URL.'/sumula-compartilhada/'.rawurlencode($publicToken) : BASE_URL.'/campeonatos/'.(int)$campeonatoId.'/partidas/'.(int)$partida['id'].'/sumula' ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="tipo" value="<?= $tipoAcao ?>">
                                                    <input type="hidden" name="id_atleta" value="<?= (int)$atletaPainel['id'] ?>">
                                                    <input type="hidden" name="id_time" value="<?= (int)$idTimePainel ?>">
                                                    <input type="hidden" name="minuto" value="<?= (int) min(200, intdiv($acumulado, 60)) ?>">
                                                    <button class="btn <?= $classeAcao ?>" type="submit"><?= $textoAcao ?></button>
                                                </form>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <section class="sheet-card">
                    <h2 class="h4 mb-3">Registrar evento</h2>
                    <?php if ($partida['status'] === 'FINALIZADA'): ?>
                        <div class="alert alert-info mb-0">Partida encerrada. Reabra-a no gerenciamento para corrigir eventos ou placar.</div>
                    <?php elseif ($atletas === []): ?>
                        <div class="alert alert-warning mb-0">Cadastre atletas nos dois times antes de preencher a súmula.</div>
                    <?php else: ?>
                        <form method="post" action="<?= !empty($publicMode) ? BASE_URL . '/sumula-compartilhada/' . rawurlencode($publicToken) : BASE_URL . '/campeonatos/' . (int) $campeonatoId . '/partidas/' . (int) $partida['id'] . '/sumula' ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="mb-3">
                                <label class="form-label" for="evento-tipo">Evento</label>
                                <select class="form-select" id="evento-tipo" name="tipo" required>
                                    <option value="GOL">Gol</option>
                                    <option value="CARTAO_AMARELO">Cartão amarelo</option>
                                    <option value="CARTAO_VERMELHO">Cartão vermelho</option>
                                    <option value="FALTA">Falta</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="evento-atleta">Atleta</label>
                                <select class="form-select" id="evento-atleta" name="id_atleta" required>
                                    <option value="">Selecione o atleta</option>
                                    <?php foreach ($atletas as $atleta): ?>
                                        <option value="<?= (int) $atleta['id'] ?>"><?= htmlspecialchars($atleta['nome_time'] . ' · ' . (!empty($atleta['numero']) ? '#' . $atleta['numero'] . ' ' : '') . $atleta['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="evento-minuto">Minuto</label>
                                <input class="form-control" type="number" id="evento-minuto" name="minuto" min="0" max="200" required data-inicio-partida="<?= strtotime($partida['data_hora']) ?>" data-status-partida="<?= htmlspecialchars($partida['status'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Adicionar à súmula</button>
                        </form>
                    <?php endif; ?>
                </section>
            </div>

            <div class="col-lg-7">
                <section class="sheet-card">
                    <h2 class="h4 mb-3">Eventos registrados</h2>
                    <?php if ($eventos === []): ?>
                        <p class="text-secondary mb-0">Nenhum evento registrado nesta partida.</p>
                    <?php else: ?>
                        <div class="table-responsive"><table class="table table-striped align-middle mb-0"><thead><tr><th>Minuto</th><th>Evento</th><th>Atleta</th><th>Time</th><?php if (empty($publicMode) && $partida['status'] !== 'FINALIZADA'): ?><th>Ações</th><?php endif; ?></tr></thead><tbody>
                            <?php foreach ($eventos as $evento): ?><tr><td><?= (int)$evento['minuto'] ?>'</td><td><?= htmlspecialchars(\App\Core\Apresentacao::evento($evento['tipo']), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($evento['nome_atleta'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($evento['nome_time'], ENT_QUOTES, 'UTF-8') ?></td><?php if (empty($publicMode) && $partida['status'] !== 'FINALIZADA'): ?><td><details><summary class="btn btn-sm btn-outline-secondary">Editar</summary><form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/eventos/<?= (int)$evento['id'] ?>"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><label class="form-label" for="tipo-<?= (int)$evento['id'] ?>">Evento</label><select class="form-select mb-2" id="tipo-<?= (int)$evento['id'] ?>" name="tipo">                            <?php foreach (['GOL','CARTAO_AMARELO','CARTAO_VERMELHO','FALTA'] as $tipoEvento): ?><option value="<?= $tipoEvento ?>" <?= $evento['tipo']===$tipoEvento?'selected':'' ?>><?= htmlspecialchars(\App\Core\Apresentacao::evento($tipoEvento), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select><label class="form-label" for="atleta-<?= (int)$evento['id'] ?>">Atleta</label><select class="form-select mb-2" id="atleta-<?= (int)$evento['id'] ?>" name="id_atleta"><?php foreach ($atletas as $atleta): ?><option value="<?= (int)$atleta['id'] ?>" <?= (int)$evento['id_atleta']===(int)$atleta['id']?'selected':'' ?>><?= htmlspecialchars($atleta['nome_time'].' - #'.$atleta['numero'].' '.$atleta['nome'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select><label class="form-label" for="minuto-<?= (int)$evento['id'] ?>">Minuto</label><input class="form-control mb-2" type="number" min="0" max="200" id="minuto-<?= (int)$evento['id'] ?>" name="minuto" value="<?= (int)$evento['minuto'] ?>" required><button class="btn btn-sm btn-primary" type="submit">Salvar evento</button></form><form class="mt-2" method="post" action="<?= BASE_URL ?>/campeonatos/<?= (int)$campeonatoId ?>/partidas/<?= (int)$partida['id'] ?>/eventos/<?= (int)$evento['id'] ?>/excluir" data-confirm="Excluir este evento da súmula?"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Excluir</button></form></details></td><?php endif; ?></tr><?php endforeach; ?>
                        </tbody></table></div>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </main>
    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
