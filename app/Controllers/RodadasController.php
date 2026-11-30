<?php

namespace App\Controllers;

use App\Models\PartidasModel;
use App\Models\RodadasModel;
use App\Models\TimesModel;
use App\Models\LocaisModel;
use PDO;

class RodadasController extends BaseCampeonatoController
{
    public function __construct(private PDO $pdo)
    {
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
            $porId[(int) $time['id']] = [
                'nome' => $time['nome'],
                'imagem_url' => $time['imagem_url'] ?? '',
            ];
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
            $limiteMaximoGrupo === false || $limiteMaximoGrupo < 1 || $limiteMaximoGrupo > count($ids)
            || count($ids) < $quantidadeGrupos
            || count($ids) > $quantidadeGrupos * $limiteMaximoGrupo
        ) {
            $_SESSION['erro_sorteio'] = 'Cada grupo precisa ter pelo menos 1 time e não pode ultrapassar o máximo informado. Confira a quantidade de times e grupos.';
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

    public function ajustarChave(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        }
        $paresRecebidos = $_POST['pares'] ?? [];
        $pares = [];
        if (is_array($paresRecebidos)) {
            ksort($paresRecebidos);
            foreach ($paresRecebidos as $par) {
                if (!is_array($par)) {
                    continue;
                }
                $pares[] = [
                    'mandante' => $par['mandante'] ?? null,
                    'visitante' => $par['visitante'] ?? null,
                ];
            }
        }
        if (!(new RodadasModel())->ajustarChave($cid, (int) $_SESSION['usuario_id'], $pares)) {
            $this->voltarComErro($cid, 'Não foi possível ajustar a chave. Confira os times e confirme que todas as partidas estão agendadas.');
        }
        $_SESSION['sucesso_gerenciamento'] = 'Cruzamentos da chave ajustados.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#chaves');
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
        $local = filter_var($_POST['id_local'] ?? null, FILTER_VALIDATE_INT);
        $idLocal = $local === false ? null : $local;
        $teams = new TimesModel();
        if ($home === false || $away === false || $home === $away || !$teams->buscarPorIdNoCampeonato($home, $cid) || !$teams->buscarPorIdNoCampeonato($away, $cid) || !$dateObj || $dateObj->format('Y-m-d\TH:i') !== $date || ($idLocal !== null && !(new LocaisModel($this->pdo))->pertence($idLocal, $cid)))
            $this->voltarComErro($cid, 'Selecione dois times diferentes e uma data válida.');
        if (!(new PartidasModel())->criar($rid, $home, $away, $dateObj->format('Y-m-d H:i:s'), $idLocal))
            $this->voltarComErro($cid, 'Não foi possível agendar a partida.');
        $_SESSION['sucesso_gerenciamento'] = 'Partida agendada.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#rodadas');
        exit;
    }

}
