<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\UploadImagem;
use App\Models\CampeonatosModel;
use App\Models\PartidasModel;
use App\Models\RodadasModel;
use App\Models\TimesModel;
use App\Models\User;

class CampeonatosController extends Controller
{
    public function showManagement(string $id): void
    {
        $this->exigirLogin();
        $campeonatoId = $this->idValido($id);
        $campeonato = $campeonatoId ? $this->campeonatoDoUsuario($campeonatoId) : false;
        if (!$campeonato) {
            http_response_code(404);
            echo 'Campeonato não encontrado.';
            return;
        }

        $timesModel = new TimesModel();
        $times = $timesModel->listarPorCampeonato($campeonatoId);
        if ($times === false) {
            http_response_code(500);
            echo 'N\u{00E3}o foi poss\u{00ED}vel carregar os times.';
            return;
        }
        foreach ($times as &$time) {
            $atletas = $timesModel->listarAtletasPorTime((int) $time['id']);
            if ($atletas === false) {
                http_response_code(500);
                echo 'N\u{00E3}o foi poss\u{00ED}vel carregar os atletas.';
                return;
            }
            $time['atletas'] = $atletas;
        }
        unset($time);
        $partidasModel = new PartidasModel();
        $rodadas = (new RodadasModel())->listarPorCampeonato($campeonatoId);
        if ($rodadas === false) {
            http_response_code(500);
            echo 'N\u{00E3}o foi poss\u{00ED}vel carregar as rodadas.';
            return;
        }
        foreach ($rodadas as &$rodada) {
            $partidas = $partidasModel->listarPorRodada((int) $rodada['id']);
            if ($partidas === false) {
                http_response_code(500);
                echo 'N\u{00E3}o foi poss\u{00ED}vel carregar as partidas.';
                return;
            }
            $rodada['partidas'] = $partidas;
        }
        unset($rodada);
        $classificacao = $partidasModel->classificacao($campeonatoId);
        if ($classificacao === false) {
            http_response_code(500);
            echo 'Nao foi possivel calcular a classificacao.';
            return;
        }
        $campeao = null;
        $campeoesGrupos = [];
        $jogosDeGrupo = [];
        $jogosMataMata = [];
        foreach ($rodadas as $rodada) {
            foreach ($rodada['partidas'] as $partida) {
                if ($rodada['fase'] === 'GRUPOS')
                    $jogosDeGrupo[] = $partida;
                if ($rodada['fase'] === 'MATA_MATA')
                    $jogosMataMata[] = $partida;
            }
        }
        $formato = $campeonato['formato'] ?? 'PONTOS_CORRIDOS';
        if ($campeonato['status'] === 'FINALIZADO' && in_array($formato, ['MATA_MATA', 'GRUPOS_MATA_MATA'], true)) {
            $campeao = $partidasModel->campeaoMataMata($campeonatoId);
            if ($campeao === false) {
                http_response_code(500);
                echo 'Nao foi possivel identificar o campeao.';
                return;
            }
        } elseif ($campeonato['status'] === 'FINALIZADO' && $formato === 'FASE_GRUPOS') {
            $tabelasPorGrupo = [];
            foreach ($classificacao as $linha)
                if ($linha['grupo'] !== null)
                    $tabelasPorGrupo[$linha['grupo']][] = $linha;
            foreach ($tabelasPorGrupo as $grupo => $tabela) {
                $primeiro = $tabela[0];
                $segundo = $tabela[1] ?? null;
                if (!$segundo || array_map('intval', [$primeiro['pontos'], $primeiro['saldo'], $primeiro['gols_pro'], $primeiro['vitorias']]) !== array_map('intval', [$segundo['pontos'], $segundo['saldo'], $segundo['gols_pro'], $segundo['vitorias']]))
                    $campeoesGrupos[$grupo] = $primeiro;
            }
        } elseif ($campeonato['status'] === 'FINALIZADO' && !empty($classificacao[0]['jogos'])) {
            $primeiro = $classificacao[0];
            $segundo = $classificacao[1] ?? null;
            if (!$segundo || array_map('intval', [$primeiro['pontos'], $primeiro['saldo'], $primeiro['gols_pro'], $primeiro['vitorias']]) !== array_map('intval', [$segundo['pontos'], $segundo['saldo'], $segundo['gols_pro'], $segundo['vitorias']]))
                $campeao = $primeiro;
        }
        $etapasMataMata = array_values(array_filter($rodadas, static fn($r) => $r['fase'] === 'MATA_MATA'));
        $podeGerarProximaEtapa = false;
        if ($formato === 'GRUPOS_MATA_MATA' && $etapasMataMata === [] && $jogosDeGrupo !== []) {
            $podeGerarProximaEtapa = count(array_filter($jogosDeGrupo, static fn($p) => $p['status'] !== 'FINALIZADA')) === 0;
        } elseif ($etapasMataMata !== []) {
            $ultimaEtapa = max(array_map(static fn($r) => (int) $r['etapa'], $etapasMataMata));
            $partidasUltimaEtapa = array_merge([], ...array_map(static fn($r) => (int) $r['etapa'] === $ultimaEtapa ? $r['partidas'] : [], $etapasMataMata));
            $podeGerarProximaEtapa = count($partidasUltimaEtapa) > 1
                && count(array_filter($partidasUltimaEtapa, static fn($p) => $p['status'] !== 'FINALIZADA')) === 0;
        }
        $exibirClassificacao = in_array($formato, ['PONTOS_CORRIDOS', 'FASE_GRUPOS', 'GRUPOS_MATA_MATA'], true);
        $this->garantirTokenCsrf();
        $this->view('campeonatos/gerenciar', [
            'campeonato' => $campeonato,
            'campeonatoId' => $campeonatoId,
            'times' => $times,
            'rodadas' => $rodadas,
            'classificacao' => $classificacao,
            'campeao' => $campeao,
            'campeoesGrupos' => $campeoesGrupos,
            'exibirClassificacao' => $exibirClassificacao,
            'podeGerarProximaEtapa' => $podeGerarProximaEtapa,
            'csrfToken' => $_SESSION['csrf_token'],
            'sucesso' => $_SESSION['sucesso_gerenciamento'] ?? null,
            'erro' => $_SESSION['erro_gerenciamento'] ?? null,
            'linkPublico' => $_SESSION['links_publicos'][$campeonatoId] ?? null,
            'linksSumula' => $_SESSION['links_sumula_gerados'][$campeonatoId] ?? [],
            'sorteioConcluido' => $_SESSION['sorteio_concluido'] ?? null,
        ]);
        unset($_SESSION['sucesso_gerenciamento'], $_SESSION['erro_gerenciamento'], $_SESSION['sorteio_concluido']);
    }

    public function showTeamForm(string $id): void
    {
        $this->exigirLogin();
        $campeonatoId = $this->idValido($id);
        $campeonato = $campeonatoId ? $this->campeonatoDoUsuario($campeonatoId) : false;
        if (!$campeonato) {
            http_response_code(404);
            echo 'Campeonato não encontrado.';
            return;
        }
        $this->garantirTokenCsrf();
        $this->view('campeonatos/registrar-time', ['campeonatoId' => $campeonatoId, 'campeonato' => $campeonato, 'csrfToken' => $_SESSION['csrf_token'], 'erro' => $_SESSION['erro_time'] ?? null, 'dados' => $_SESSION['dados_time'] ?? []]);
        unset($_SESSION['erro_time'], $_SESSION['dados_time']);
    }

    public function createTeam(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErroTime($cid, 'Sessão expirada. Tente novamente.');
        $nome = trim((string) ($_POST['nome_time'] ?? ''));
        $imagemUrl = '';
        $nomes = $_POST['atleta_nome'] ?? [];
        $numeros = $_POST['atleta_numero'] ?? [];
        $posicoes = $_POST['atleta_posicao'] ?? [];
        if ($nome === '' || mb_strlen($nome, 'UTF-8') > 255 || !is_array($nomes) || !is_array($numeros) || !is_array($posicoes))
            $this->voltarComErroTime($cid, 'Confira os dados do time, a URL da imagem e os atletas.');
        $atletas = [];
        foreach ($nomes as $i => $nomeAtleta) {
            $nomeAtleta = trim((string) $nomeAtleta);
            if ($nomeAtleta === '' && trim((string) ($numeros[$i] ?? '')) === '')
                continue;
            $numero = filter_var($numeros[$i] ?? null, FILTER_VALIDATE_INT);
            $posicao = $posicoes[$i] ?? '';
            if ($nomeAtleta === '' || mb_strlen($nomeAtleta, 'UTF-8') > 100 || $numero === false || $numero < 1 || $numero > 99 || !in_array($posicao, ['Goleiro', 'Fixo', 'Ala', "Piv\u{00F4}"], true))
                $this->voltarComErroTime($cid, 'Confira os dados do atleta ' . ($nomeAtleta !== '' ? '"' . $nomeAtleta . '"' : '#' . ((int) $i + 1)) . ': nome, numero entre 1 e 99 e posicao.');
            $atletas[] = ['nome' => $nomeAtleta, 'numero' => $numero, 'posicao' => $posicao];
        }
        $numeroPorIndice = [];
        foreach ($atletas as $indice => $atleta) {
            if (isset($numeroPorIndice[$atleta['numero']])) {
                $anterior = $atletas[$numeroPorIndice[$atleta['numero']]];
                $this->voltarComErroTime($cid, 'Os atletas ' . $anterior['nome'] . ' e ' . $atleta['nome'] . ' estao com o mesmo numero de camisa (' . $atleta['numero'] . ').');
            }
            $numeroPorIndice[$atleta['numero']] = $indice;
        }
        if ($atletas === [])
            $this->voltarComErroTime($cid, 'Cadastre pelo menos um atleta para este time.');
        $upload = UploadImagem::salvar($_FILES['imagem_arquivo'] ?? null, 'times');
        if ($upload === false)
            $this->voltarComErroTime($cid, 'Imagem invalida: use JPG, PNG ou WebP com ate 5 MB. Selecione novamente.');
        if (is_string($upload))
            $imagemUrl = $upload;
        if (!(new TimesModel())->registrarComAtletas($cid, $nome, $atletas, $imagemUrl))
            $this->voltarComErroTime($cid, 'Não foi possível cadastrar o time. Verifique se o nome ou os números já estão em uso.');
        $_SESSION['sucesso_gerenciamento'] = 'Time e atletas cadastrados.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#times');
        exit;
    }

    public function updateChampionshipIdentity(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $upload = UploadImagem::salvar($_FILES['imagem_arquivo'] ?? null, 'campeonatos');
        if ($upload === false)
            $this->voltarComErro($cid, 'Imagem invalida: use JPG, PNG ou WebP com ate 5 MB.');
        $campeonatoAtual = $this->campeonatoDoUsuario($cid);
        $imagem = is_string($upload) ? $upload : (string) ($campeonatoAtual['imagem_url'] ?? '');
        if (
            $nome === '' || mb_strlen($nome, 'UTF-8') > 255
            || !(new CampeonatosModel())->atualizarIdentidade($cid, (int) $_SESSION['usuario_id'], $nome, $imagem)
        )
            $this->voltarComErro($cid, 'Confira o nome e o endereço da imagem.');
        $_SESSION['sucesso_gerenciamento'] = 'Identificação do campeonato atualizada.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar');
        exit;
    }

    public function updateTeamIdentity(string $idCampeonato, string $idTime): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $tid = $this->idValido($idTime);
        if (!$cid || !$tid || !$this->campeonatoDoUsuario($cid) || !(new TimesModel())->buscarPorIdNoCampeonato($tid, $cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $upload = UploadImagem::salvar($_FILES['imagem_arquivo'] ?? null, 'times');
        if ($upload === false)
            $this->voltarComErro($cid, 'Imagem invalida: use JPG, PNG ou WebP com ate 5 MB.');
        $timeAtual = (new TimesModel())->buscarPorIdNoCampeonato($tid, $cid);
        $imagem = is_string($upload) ? $upload : (string) ($timeAtual['imagem_url'] ?? '');
        if (
            $nome === '' || mb_strlen($nome, 'UTF-8') > 255
            || !(new TimesModel())->atualizarIdentidade($tid, $cid, $nome, $imagem)
        )
            $this->voltarComErro($cid, 'Confira o nome e o endereço da imagem do time.');
        $_SESSION['sucesso_gerenciamento'] = 'Identificação do time atualizada.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#times');
        exit;
    }

    public function excluirCampeonato(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        if (!(new CampeonatosModel())->excluir($cid, (int) $_SESSION['usuario_id']))
            $this->voltarComErro($cid, 'Não foi possível excluir o campeonato.');
        unset($_SESSION['links_sumula_gerados'][$cid], $_SESSION['links_publicos'][$cid]);
        $_SESSION['sucesso_home'] = 'Campeonato excluído.';
        header('Location: ' . BASE_URL . '/home');
        exit;
    }

    public function excluirTime(string $idCampeonato, string $idTime): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $tid = $this->idValido($idTime);
        if (!$cid || !$tid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        if (!(new TimesModel())->excluirTime($tid, $cid))
            $this->voltarComErro($cid, 'Não foi possível excluir o time. Remova ou exclua primeiro as partidas em que ele participa.');
        $_SESSION['sucesso_gerenciamento'] = 'Time excluído.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#times');
        exit;
    }

    public function atualizarAtleta(string $idCampeonato, string $idTime, string $idAtleta): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $tid = $this->idValido($idTime);
        $aid = $this->idValido($idAtleta);
        if (!$cid || !$tid || !$aid || !$this->campeonatoDoUsuario($cid) || !(new TimesModel())->buscarPorIdNoCampeonato($tid, $cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $numero = filter_var($_POST['numero'] ?? null, FILTER_VALIDATE_INT);
        $posicao = $_POST['posicao'] ?? '';
        if (
            $nome === '' || mb_strlen($nome, 'UTF-8') > 255 || $numero === false || $numero < 1 || $numero > 99 || !in_array($posicao, ['Goleiro', 'Fixo', 'Ala', 'Pivô'], true)
            || !(new TimesModel())->atualizarAtleta($tid, $aid, $nome, $numero, $posicao)
        )
            $this->voltarComErro($cid, 'Confira nome, número e posição do atleta (o número deve ser único no time).');
        $_SESSION['sucesso_gerenciamento'] = 'Atleta atualizado.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#times');
        exit;
    }

    public function excluirAtleta(string $idCampeonato, string $idTime, string $idAtleta): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $tid = $this->idValido($idTime);
        $aid = $this->idValido($idAtleta);
        if (!$cid || !$tid || !$aid || !$this->campeonatoDoUsuario($cid) || !(new TimesModel())->buscarPorIdNoCampeonato($tid, $cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        if (!(new TimesModel())->excluirAtleta($tid, $aid))
            $this->voltarComErro($cid, 'Este atleta possui eventos em súmulas e não pode ser removido.');
        $_SESSION['sucesso_gerenciamento'] = 'Atleta removido.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#times');
        exit;
    }

    public function editarPartida(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        if (!$cid || !$pid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        $match = (new PartidasModel())->buscarDetalhe($pid);
        $home = filter_var($_POST['id_time_mandante'] ?? null, FILTER_VALIDATE_INT);
        $away = filter_var($_POST['id_time_visitante'] ?? null, FILTER_VALIDATE_INT);
        $date = (string) ($_POST['data_hora'] ?? '');
        $dateObj = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $date);
        if (
            !$match || (int) $match['id_campeonato'] !== $cid || $home === false || $away === false || $home === $away || !$dateObj || $dateObj->format('Y-m-d\TH:i') !== $date
            || !(new PartidasModel())->atualizarDados($pid, (int) $_SESSION['usuario_id'], $home, $away, $dateObj->format('Y-m-d H:i:s'))
        )
            $this->voltarComErro($cid, 'Confira os times e a data da partida. Só partidas agendadas podem ser editadas.');
        $_SESSION['sucesso_gerenciamento'] = 'Partida atualizada.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#rodadas');
        exit;
    }

    public function excluirPartida(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        if (!$cid || !$pid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        $match = (new PartidasModel())->buscarDetalhe($pid);
        if (!$match || (int) $match['id_campeonato'] !== $cid || !(new PartidasModel())->excluir($pid, (int) $_SESSION['usuario_id']))
            $this->voltarComErro($cid, 'Não foi possível excluir a partida.');
        $_SESSION['sucesso_gerenciamento'] = 'Partida e eventos da súmula excluídos.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#rodadas');
        exit;
    }

    public function finalizarCampeonato(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessao expirada. Tente novamente.');
        if (!(new CampeonatosModel())->finalizar($cid, (int) $_SESSION['usuario_id'])) {
            $this->voltarComErro($cid, 'Finalize todas as partidas antes de encerrar o campeonato.');
        }
        $_SESSION['sucesso_gerenciamento'] = 'Campeonato encerrado. A classificacao final definiu o campeao.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#visao');
        exit;
    }

    public function createRound(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        if (($this->campeonatoDoUsuario($cid)['status'] ?? '') === 'FINALIZADO')
            $this->voltarComErro($cid, 'Campeonato finalizado nao aceita novas rodadas.');
        $times = (new TimesModel())->listarPorCampeonato($cid);
        if ($times === false)
            $this->voltarComErro($cid, 'Nao foi possivel carregar os times.');
        if (count($times) < 2)
            $this->voltarComErro($cid, 'Cadastre pelo menos dois times antes de criar rodadas.');
        $rodadas = (new RodadasModel())->listarPorCampeonato($cid);
        if ($rodadas === false)
            $this->voltarComErro($cid, 'Nao foi possivel carregar as rodadas.');
        $campeonatoAtual = $this->campeonatoDoUsuario($cid);
        if (($campeonatoAtual['formato'] ?? '') !== 'PONTOS_CORRIDOS')
            $this->voltarComErro($cid, 'Este formato usa o calendario gerado para suas fases; nao crie rodadas manuais.');
        $quantidadeTimes = count($times);
        $limiteRodadas = ($quantidadeTimes % 2 === 0 ? $quantidadeTimes - 1 : $quantidadeTimes) * (int) ($campeonatoAtual['turnos'] ?? 1);
        if (count($rodadas) >= $limiteRodadas)
            $this->voltarComErro($cid, 'O campeonato ja atingiu o numero de rodadas configurado.');
        $numero = 1;
        foreach ($rodadas as $rodada)
            $numero = max($numero, (int) $rodada['numero'] + 1);
        if (!(new RodadasModel())->criar($cid, $numero))
            $this->voltarComErro($cid, 'Não foi possível criar a próxima rodada.');
        $_SESSION['sucesso_gerenciamento'] = 'Rodada criada.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#rodadas');
        exit;
    }

    public function excluirRodadas(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessao expirada. Tente novamente.');
        if (!(new RodadasModel())->excluirTodasDoCampeonato($cid, (int) $_SESSION['usuario_id'])) {
            $this->voltarComErro($cid, 'Nao foi possivel remover as rodadas. Nenhum dado foi alterado.');
        }
        unset($_SESSION['sorteio_pendente'][$cid]);
        $_SESSION['sucesso_gerenciamento'] = 'Rodadas removidas. Voce ja pode sortear novamente.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#rodadas');
        exit;
    }

    public function showRoundDraw(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        $campeonato = $cid ? $this->campeonatoDoUsuario($cid) : false;
        if (!$campeonato) {
            http_response_code(404);
            echo 'Campeonato não encontrado.';
            return;
        }
        $times = (new TimesModel())->listarPorCampeonato($cid);
        $rodadas = (new RodadasModel())->listarPorCampeonato($cid);
        if ($times === false || $rodadas === false) {
            http_response_code(500);
            echo 'Nao foi possivel carregar os dados do sorteio.';
            return;
        }
        $this->garantirTokenCsrf();
        $pendente = $_SESSION['sorteio_pendente'][$cid] ?? null;
        $porId = [];
        foreach ($times as $time)
            $porId[(int) $time['id']] = $time['nome'];
        $this->view('campeonatos/sorteio', ['campeonato' => $campeonato, 'campeonatoId' => $cid, 'times' => $times, 'timesPorId' => $porId, 'jaPossuiRodadas' => $rodadas !== [], 'csrfToken' => $_SESSION['csrf_token'], 'erro' => $_SESSION['erro_sorteio'] ?? null, 'sorteio' => $pendente]);
        unset($_SESSION['erro_sorteio']);
    }

    public function drawGroups(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        $campeonato = $cid ? $this->campeonatoDoUsuario($cid) : false;
        if (!$campeonato) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $_SESSION['erro_sorteio'] = 'Sessão expirada. Tente novamente.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }

        $formato = $campeonato['formato'] ?? 'PONTOS_CORRIDOS';
        if (!in_array($formato, ['FASE_GRUPOS', 'GRUPOS_MATA_MATA'], true)) {
            $_SESSION['erro_sorteio'] = 'Este campeonato não utiliza fase de grupos.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }
        $listaTimes = (new TimesModel())->listarPorCampeonato($cid);
        $rodadas = (new RodadasModel())->listarPorCampeonato($cid);
        if ($listaTimes === false || $rodadas === false) {
            http_response_code(500);
            echo 'Nao foi possivel carregar os dados do sorteio.';
            return;
        }
        if ($rodadas !== []) {
            $_SESSION['erro_sorteio'] = 'Para refazer o sorteio, use Remover rodadas na tela de gerenciamento.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }

        $ids = array_map('intval', array_column($listaTimes, 'id'));
        $quantidadeGrupos = (int) ($campeonato['quantidade_grupos'] ?? 0);
        $limiteMaximoGrupo = filter_var($_POST['limite_maximo_grupo'] ?? null, FILTER_VALIDATE_INT);
        if (
            $limiteMaximoGrupo === false || $limiteMaximoGrupo < 3 || $limiteMaximoGrupo > count($ids)
            || count($ids) < $quantidadeGrupos * 3
            || count($ids) > $quantidadeGrupos * $limiteMaximoGrupo
        ) {
            $_SESSION['erro_sorteio'] = 'Cada grupo precisa ter pelo menos 3 times e não pode ultrapassar o máximo informado. Confira a quantidade de times e grupos.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }
        $grupos = (new RodadasModel())->sortearGrupos($ids, $quantidadeGrupos, $limiteMaximoGrupo);
        if ($grupos === false) {
            $_SESSION['erro_sorteio'] = 'Não foi possível sortear os grupos com os limites informados.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }
        $_SESSION['sorteio_pendente'][$cid] = [
            'inicio' => null,
            'confrontos' => [],
            'grupos' => $grupos,
            'limite_maximo_grupo' => $limiteMaximoGrupo,
        ];
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
        exit;
    }

    public function previewRoundDraw(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $_SESSION['erro_sorteio'] = 'Sessão expirada. Tente novamente.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }
        $inicio = (string) ($_POST['inicio'] ?? '');
        $data = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $inicio);
        if (!$data || $data->format('Y-m-d\TH:i') !== $inicio) {
            $_SESSION['erro_sorteio'] = 'Informe uma data e hora válidas para a primeira rodada.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }
        $listaTimes = (new TimesModel())->listarPorCampeonato($cid);
        if ($listaTimes === false) {
            $_SESSION['erro_sorteio'] = 'Nao foi possivel carregar os times.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }
        $ids = array_map('intval', array_column($listaTimes, 'id'));
        if (count($ids) < 2) {
            $_SESSION['erro_sorteio'] = 'Cadastre pelo menos dois times para sortear.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }
        $rodadas = (new RodadasModel())->listarPorCampeonato($cid);
        if ($rodadas === false) {
            $_SESSION['erro_sorteio'] = 'Nao foi possivel carregar as rodadas.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }
        if ($rodadas !== []) {
            $_SESSION['erro_sorteio'] = 'Para refazer o sorteio, use Remover rodadas na tela de gerenciamento.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }
        $campeonato = $this->campeonatoDoUsuario($cid);
        $formato = $campeonato['formato'] ?? 'PONTOS_CORRIDOS';
        $pendente = $_SESSION['sorteio_pendente'][$cid] ?? [];
        $usaGrupos = in_array($formato, ['FASE_GRUPOS', 'GRUPOS_MATA_MATA'], true);
        if ($usaGrupos && (empty($pendente['grupos']) || empty($pendente['limite_maximo_grupo']))) {
            $_SESSION['erro_sorteio'] = 'Sorteie os grupos antes de sortear as partidas.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }
        $previa = (new RodadasModel())->criarPrevia(
            $ids,
            $campeonato,
            $usaGrupos ? $pendente['grupos'] : [],
            $usaGrupos ? (int) $pendente['limite_maximo_grupo'] : null
        );
        if ($previa === false) {
            $_SESSION['erro_sorteio'] = $formato === 'MATA_MATA'
                ? 'Mata-mata puro precisa de 2, 4, 8, 16 ou outra quantidade de times que seja potencia de 2.'
                : 'Confira os grupos: cada grupo precisa ter pelo menos 3 times e respeitar o máximo definido.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }
        $_SESSION['sorteio_pendente'][$cid] = [
            'inicio' => $data->format('Y-m-d H:i:s'),
            'confrontos' => $previa['confrontos'],
            'grupos' => $previa['grupos'],
            'limite_maximo_grupo' => $pendente['limite_maximo_grupo'] ?? null,
        ];
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
        exit;
    }

    public function createRoundDraw(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        $pendente = $_SESSION['sorteio_pendente'][$cid] ?? null;
        if (!is_array($pendente) || empty($pendente['confrontos']))
            $this->voltarComErro($cid, 'Faça a prévia do sorteio antes de confirmar.');
        $quantidade = (new RodadasModel())->gerarSorteio(
            $cid,
            $pendente['inicio'],
            $pendente['confrontos'],
            $pendente['grupos'] ?? [],
            isset($pendente['limite_maximo_grupo']) ? (int) $pendente['limite_maximo_grupo'] : null
        );
        if ($quantidade === false) {
            $_SESSION['erro_sorteio'] = 'O sorteio não pôde ser salvo. As rodadas podem ter sido criadas em outra aba.';
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/sorteio');
            exit;
        }
        unset($_SESSION['sorteio_pendente'][$cid]);
        $_SESSION['sorteio_concluido'] = $quantidade;
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#rodadas');
        exit;
    }

    public function gerarProximaEtapaMataMata(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessao expirada. Tente novamente.');
        if (!(new RodadasModel())->gerarProximaEtapaMataMata($cid, (int) $_SESSION['usuario_id'])) {
            $this->voltarComErro($cid, 'Nao foi possivel gerar a proxima fase. Confira se todos os jogos da fase atual terminaram e se cada mata-mata tem vencedor.');
        }
        $_SESSION['sucesso_gerenciamento'] = 'Proxima fase do mata-mata criada.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#rodadas');
        exit;
    }

    public function gerarLinkCampeonato(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        $campeonato = $cid ? $this->campeonatoDoUsuario($cid) : false;
        if (!$cid || !$campeonato) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        if (!empty($campeonato['tem_link_publico']) && ($_POST['confirmar_substituicao'] ?? '') !== '1')
            $this->voltarComErro($cid, 'Confirme a substituicao do link publico atual.');
        $token = bin2hex(random_bytes(32));
        if (!(new CampeonatosModel())->salvarTokenPublico($cid, (int) $_SESSION['usuario_id'], hash('sha256', $token)))
            $this->voltarComErro($cid, 'Não foi possível gerar o link público.');
        $_SESSION['links_publicos'][$cid] = BASE_URL . '/c/' . $token;
        $_SESSION['sucesso_gerenciamento'] = 'Link de visitantes gerado. Copie e guarde-o agora; ele nao sera exibido novamente depois desta sessao.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#compartilhar');
        exit;
    }

    public function gerarLinkSumula(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        if (!$cid || !$pid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        $partida = (new PartidasModel())->buscarDetalhe($pid);
        if (!$partida || (int) $partida['id_campeonato'] !== $cid) {
            http_response_code(404);
            return;
        }
        if (!empty($partida['tem_link_sumula']) && ($_POST['confirmar_substituicao'] ?? '') !== '1')
            $this->voltarComErro($cid, 'Confirme a substituicao do link da sumula atual.');
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        $token = bin2hex(random_bytes(32));
        if (!(new PartidasModel())->salvarTokenSumula($pid, (int) $_SESSION['usuario_id'], hash('sha256', $token)))
            $this->voltarComErro($cid, 'Não foi possível gerar o link da súmula.');
        $_SESSION['links_sumula_gerados'][$cid][$pid] = BASE_URL . '/sumula-compartilhada/' . $token;
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#compartilhar');
        exit;
    }

    public function revogarLinkPublico(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        if (!(new CampeonatosModel())->salvarTokenPublico($cid, (int) $_SESSION['usuario_id'], null))
            $this->voltarComErro($cid, 'Não foi possível revogar o link.');
        unset($_SESSION['links_publicos'][$cid]);
        $_SESSION['sucesso_gerenciamento'] = 'Link de visitantes revogado.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#compartilhar');
        exit;
    }

    public function revogarLinkSumula(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        if (!$cid || !$pid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        $partida = (new PartidasModel())->buscarDetalhe($pid);
        if (!$partida || (int) $partida['id_campeonato'] !== $cid || !$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Não foi possível revogar o link.');
        if (!(new PartidasModel())->salvarTokenSumula($pid, (int) $_SESSION['usuario_id'], null))
            $this->voltarComErro($cid, 'Não foi possível revogar o link.');
        unset($_SESSION['links_sumula_gerados'][$cid][$pid]);
        $_SESSION['sucesso_gerenciamento'] = 'Link de súmula revogado.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#compartilhar');
        exit;
    }

    public function atualizarEvento(string $idCampeonato, string $idPartida, string $idEvento): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        $eid = $this->idValido($idEvento);
        if (!$cid || !$pid || !$eid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->erroSumulaERedirecionar($cid, $pid, 'Sessão expirada. Tente novamente.');
        $athlete = filter_var($_POST['id_atleta'] ?? null, FILTER_VALIDATE_INT);
        $minute = filter_var($_POST['minuto'] ?? null, FILTER_VALIDATE_INT);
        $type = $_POST['tipo'] ?? '';
        $match = (new PartidasModel())->buscarDetalhe($pid);
        if (
            !$match || (int) $match['id_campeonato'] !== $cid || $athlete === false || $minute === false || $minute < 0 || $minute > 200 || !in_array($type, ['GOL', 'CARTAO_AMARELO', 'CARTAO_VERMELHO'], true)
            || !(new PartidasModel())->atualizarEvento($eid, $pid, $athlete, $type, $minute)
        )
            $this->erroSumulaERedirecionar($cid, $pid, 'Confira os dados do evento.');
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/partidas/' . $pid . '/sumula');
        exit;
    }

    public function excluirEvento(string $idCampeonato, string $idPartida, string $idEvento): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        $eid = $this->idValido($idEvento);
        if (!$cid || !$pid || !$eid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->erroSumulaERedirecionar($cid, $pid, 'Sessão expirada. Tente novamente.');
        $match = (new PartidasModel())->buscarDetalhe($pid);
        if (!$match || (int) $match['id_campeonato'] !== $cid || !(new PartidasModel())->excluirEvento($eid, $pid))
            $this->erroSumulaERedirecionar($cid, $pid, 'Não foi possível remover o evento.');
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/partidas/' . $pid . '/sumula');
        exit;
    }

    public function createMatch(string $id, string $idRodada): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        $rid = $this->idValido($idRodada);
        if (!$cid || !$rid || !$this->campeonatoDoUsuario($cid) || !(new RodadasModel())->buscarPorIdNoCampeonato($rid, $cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        $campeonato = $this->campeonatoDoUsuario($cid);
        if (($campeonato['status'] ?? '') === 'FINALIZADO')
            $this->voltarComErro($cid, 'Campeonato finalizado nao aceita novas partidas.');
        if (($campeonato['formato'] ?? '') !== 'PONTOS_CORRIDOS')
            $this->voltarComErro($cid, 'Este formato nao permite partidas manuais; use os confrontos gerados para as fases.');
        $home = filter_var($_POST['id_time_mandante'] ?? null, FILTER_VALIDATE_INT);
        $away = filter_var($_POST['id_time_visitante'] ?? null, FILTER_VALIDATE_INT);
        $date = (string) ($_POST['data_hora'] ?? '');
        $dateObj = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $date);
        $teams = new TimesModel();
        if ($home === false || $away === false || $home === $away || !$teams->buscarPorIdNoCampeonato($home, $cid) || !$teams->buscarPorIdNoCampeonato($away, $cid) || !$dateObj || $dateObj->format('Y-m-d\TH:i') !== $date)
            $this->voltarComErro($cid, 'Selecione dois times diferentes e uma data válida.');
        if (!(new PartidasModel())->criar($rid, $home, $away, $dateObj->format('Y-m-d H:i:s')))
            $this->voltarComErro($cid, 'Não foi possível agendar a partida.');
        $_SESSION['sucesso_gerenciamento'] = 'Partida agendada.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#rodadas');
        exit;
    }

    public function updateMatchStatus(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        if (!$cid || !$pid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        $partidas = new PartidasModel();
        $partida = $partidas->buscarDetalhe($pid);
        if (!$partida || (int) $partida['id_campeonato'] !== $cid) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        $acao = $_POST['acao'] ?? '';
        $idVencedorDesempate = filter_var($_POST['id_vencedor_desempate'] ?? null, FILTER_VALIDATE_INT);
        if ($idVencedorDesempate === false)
            $idVencedorDesempate = null;
        if (
            !in_array($acao, ['INICIAR', 'ENCERRAR', 'CANCELAR', 'REABRIR'], true)
            || !$partidas->transicionarStatus($pid, (int) $_SESSION['usuario_id'], $acao, $idVencedorDesempate)
        )
            $this->voltarComErro($cid, 'A acao nao e valida; no mata-mata, empate exige escolher quem venceu nos penaltis.');
        $novoStatus = match ($acao) { 'INICIAR', 'REABRIR' => 'EM_ANDAMENTO', 'ENCERRAR' => 'FINALIZADA', 'CANCELAR' => 'CANCELADA'};
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            header('Content-Type: application/json; charset=utf-8');
            $detalheAtualizado = $partidas->buscarDetalhe($pid);
            $classificacao = $partidas->classificacao($cid);
            echo json_encode([
                'ok' => true,
                'status' => $novoStatus,
                'apresentacao' => \App\Core\Apresentacao::statusPartida($novoStatus),
                'partida' => $detalheAtualizado,
                'classificacao' => $classificacao === false ? [] : $classificacao,
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        $_SESSION['sucesso_gerenciamento'] = 'Status da partida atualizado.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#rodadas');
        exit;
    }

    public function showMatchSheet(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        $model = new PartidasModel();
        $match = $pid ? $model->buscarDetalhe($pid) : false;
        if (!$cid || !$match || (int) $match['id_campeonato'] !== $cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        $teams = new TimesModel();
        $athletes = [];
        foreach ([[(int) $match['id_time_mandante'], $match['time_mandante']], [(int) $match['id_time_visitante'], $match['time_visitante']]] as [$tid, $teamName]) {
            $listaAtletas = $teams->listarAtletasPorTime($tid);
            if ($listaAtletas === false) {
                http_response_code(500);
                echo 'Could not load match athletes.';
                return;
            }
            foreach ($listaAtletas as $athlete) {
                $athlete['nome_time'] = $teamName;
                $athletes[] = $athlete;
            }
        }
        $this->garantirTokenCsrf();
        $eventos = $model->listarEventos($pid);
        if ($eventos === false) {
            http_response_code(500);
            echo 'Could not load match events.';
            return;
        }
        $this->view('campeonatos/sumula', ['campeonatoId' => $cid, 'partida' => $match, 'atletas' => $athletes, 'eventos' => $eventos, 'csrfToken' => $_SESSION['csrf_token'], 'erro' => $_SESSION['erro_sumula'] ?? null, 'sucesso' => $_SESSION['sucesso_sumula'] ?? null]);
        unset($_SESSION['erro_sumula'], $_SESSION['sucesso_sumula']);
    }

    public function addSheetEvent(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        $model = new PartidasModel();
        $match = $pid ? $model->buscarDetalhe($pid) : false;
        if (!$cid || !$match || (int) $match['id_campeonato'] !== $cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/partidas/' . $pid . '/sumula');
            exit;
        }
        $athlete = filter_var($_POST['id_atleta'] ?? null, FILTER_VALIDATE_INT);
        $minute = filter_var($_POST['minuto'] ?? null, FILTER_VALIDATE_INT);
        $type = $_POST['tipo'] ?? '';
        if ($athlete === false || $minute === false || $minute < 0 || $minute > 200 || !in_array($type, ['GOL', 'CARTAO_AMARELO', 'CARTAO_VERMELHO'], true) || !$model->registrarEvento($pid, $athlete, $type, $minute))
            $_SESSION['erro_sumula'] = 'Confira atleta, tipo do evento e minuto.';
        if (empty($_SESSION['erro_sumula']))
            $_SESSION['sucesso_sumula'] = 'Evento adicionado a sumula.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/partidas/' . $pid . '/sumula');
        exit;
    }

    private function idValido(string $id): int|false
    {
        $v = filter_var($id, FILTER_VALIDATE_INT);
        return $v !== false && $v > 0 ? $v : false;
    }
    private function campeonatoDoUsuario(int $id): array|false
    {
        return (new CampeonatosModel())->buscarPorIdEOrganizador($id, (int) $_SESSION['usuario_id']);
    }
    private function garantirTokenCsrf(): void
    {
        if (empty($_SESSION['csrf_token']))
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    private function validarTokenCsrf(): bool
    {
        $this->garantirTokenCsrf();
        $token = $_POST['csrf_token'] ?? '';
        return is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
    }
    private function voltarComErro(int $id, string $mensagem): void
    {
        $_SESSION['erro_gerenciamento'] = $mensagem;
        header('Location: ' . BASE_URL . '/campeonatos/' . $id . '/gerenciar');
        exit;
    }
    private function voltarComErroTime(int $id, string $mensagem): void
    {
        $_SESSION['erro_time'] = $mensagem;
        $_SESSION['dados_time'] = $_POST;
        header('Location: ' . BASE_URL . '/campeonatos/' . $id . '/times/novo');
        exit;
    }

    private function erroSumulaERedirecionar(int $idCampeonato, int $idPartida, string $mensagem): void
    {
        $_SESSION['erro_sumula'] = $mensagem;
        header('Location: ' . BASE_URL . '/campeonatos/' . $idCampeonato . '/partidas/' . $idPartida . '/sumula');
        exit;
    }

    public function showCreate(): void
    {
        $this->exigirLogin();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->renderForm();
    }

    public function create(): void
    {
        $this->exigirLogin();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            $_SESSION['erro_campeonato'] = 'Sessão expirada. Confira os dados e tente novamente.';
            header('Location: ' . BASE_URL . '/registrar-campeonato');
            exit;
        }

        $nome = trim($_POST['nome'] ?? '');
        $dataInicio = $_POST['data_inicio'] ?? '';
        $dataFim = trim($_POST['data_fim'] ?? '');
        $local = trim($_POST['local'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $imagemUrl = '';
        $formato = (string) ($_POST['formato'] ?? 'PONTOS_CORRIDOS');
        $turnos = filter_var($_POST['turnos'] ?? 1, FILTER_VALIDATE_INT);
        $quantidadeGrupos = filter_var($_POST['quantidade_grupos'] ?? 2, FILTER_VALIDATE_INT);
        $classificadosPorGrupo = filter_var($_POST['classificados_por_grupo'] ?? 2, FILTER_VALIDATE_INT);

        $_SESSION['dados_campeonato'] = [
            'nome' => $nome,
            'data_inicio' => $dataInicio,
            'data_fim' => $dataFim,
            'local' => $local,
            'descricao' => $descricao,
            'imagem_url' => $imagemUrl,
            'formato' => $formato,
            'turnos' => $turnos === false ? 1 : $turnos,
            'quantidade_grupos' => $quantidadeGrupos === false ? 2 : $quantidadeGrupos,
            'classificados_por_grupo' => $classificadosPorGrupo === false ? 2 : $classificadosPorGrupo,
        ];

        $inicioValido = $this->dataValida($dataInicio);
        $fimValido = $dataFim === '' || $this->dataValida($dataFim);

        if (
            $nome === '' || mb_strlen($nome, 'UTF-8') > 255
            || mb_strlen($local, 'UTF-8') > 255 || mb_strlen($descricao, 'UTF-8') > 10000
            || !$inicioValido || !$fimValido
            || !in_array($formato, ['PONTOS_CORRIDOS', 'FASE_GRUPOS', 'MATA_MATA', 'GRUPOS_MATA_MATA'], true)
            || !in_array($turnos, [1, 2], true)
            || !is_int($quantidadeGrupos) || $quantidadeGrupos < 2 || $quantidadeGrupos > 8
            || !is_int($classificadosPorGrupo) || !in_array($classificadosPorGrupo, [1, 2], true)
            || ($formato === 'GRUPOS_MATA_MATA' && (!in_array($quantidadeGrupos, [2, 4, 8], true) || $classificadosPorGrupo !== 2))
        ) {
            $_SESSION['erro_campeonato'] = 'Confira o nome, o local, a descrição e as datas informadas.';
            header('Location: ' . BASE_URL . '/registrar-campeonato');
            exit;
        }

        if ($dataFim !== '' && $dataFim < $dataInicio) {
            $_SESSION['erro_campeonato'] = 'A data de término não pode ser anterior à data de início.';
            header('Location: ' . BASE_URL . '/registrar-campeonato');
            exit;
        }

        $upload = UploadImagem::salvar($_FILES['imagem_arquivo'] ?? null, 'campeonatos');
        if ($upload === false) {
            $_SESSION['erro_campeonato'] = 'Imagem invalida: use JPG, PNG ou WebP com ate 5 MB. Selecione novamente.';
            header('Location: ' . BASE_URL . '/registrar-campeonato');
            exit;
        }
        if (is_string($upload))
            $imagemUrl = $upload;

        $id = (new CampeonatosModel())->registrar(
            $nome,
            $dataInicio,
            $dataFim !== '' ? $dataFim : null,
            $local,
            $descricao,
            (int) $_SESSION['usuario_id'],
            $imagemUrl,
            $formato,
            $turnos,
            $quantidadeGrupos,
            $classificadosPorGrupo
        );

        if ($id === false) {
            $_SESSION['erro_campeonato'] = 'Não foi possível criar o campeonato. Tente novamente.';
            header('Location: ' . BASE_URL . '/registrar-campeonato');
            exit;
        }

        unset($_SESSION['dados_campeonato']);
        unset($_SESSION['sucesso_campeonato']);
        $_SESSION['sucesso_gerenciamento'] = 'Campeonato criado. Próximo passo: cadastre os times e atletas.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $id . '/gerenciar');
        exit;
    }

    private function renderForm(): void
    {
        $erro = $_SESSION['erro_campeonato'] ?? null;
        $sucesso = $_SESSION['sucesso_campeonato'] ?? null;
        $dados = $_SESSION['dados_campeonato'] ?? [];
        unset($_SESSION['erro_campeonato'], $_SESSION['sucesso_campeonato'], $_SESSION['dados_campeonato']);

        $usuario = (new User())->buscarPorId((int) $_SESSION['usuario_id']);
        $primeiraLetra = $usuario ? mb_substr($usuario['nome'], 0, 1, 'UTF-8') : '';

        $this->view('layouts/FormRegistrarCampeonato', [
            'erro' => $erro,
            'sucesso' => $sucesso,
            'dados' => $dados,
            'csrfToken' => $_SESSION['csrf_token'],
            'usuario' => $usuario,
            'primeiraLetra' => $primeiraLetra,
        ]);
    }

    private function dataValida(mixed $data): bool
    {
        if (!is_string($data)) {
            return false;
        }

        $dataObjeto = \DateTimeImmutable::createFromFormat('!Y-m-d', $data);
        return $dataObjeto !== false && $dataObjeto->format('Y-m-d') === $data;
    }

}
