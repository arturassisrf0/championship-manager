<?php

namespace App\Controllers;

use App\Models\PartidasModel;
use App\Models\TimesModel;
use App\Models\LocaisModel;
use App\Models\PartidaOperacaoModel;
use PDO;

class PartidasController extends BaseCampeonatoController
{
    public function __construct(private PDO $pdo)
    {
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
        $local = filter_var($_POST['id_local'] ?? null, FILTER_VALIDATE_INT);
        $idLocal = $local === false ? null : $local;
        if (
            !$match || (int) $match['id_campeonato'] !== $cid || $home === false || $away === false || $home === $away || !$dateObj || $dateObj->format('Y-m-d\TH:i') !== $date
            || ($idLocal !== null && !(new LocaisModel($this->pdo))->pertence($idLocal, $cid))
            || !(new PartidasModel())->atualizarDados($pid, (int) $_SESSION['usuario_id'], $home, $away, $dateObj->format('Y-m-d H:i:s'), $idLocal)
        )
            $this->voltarComErro($cid, 'Confira a data e o horário da partida. Só partidas agendadas podem ser editadas.');
        $dataAntiga = (new \DateTimeImmutable((string) $match['data_hora']))->format('Y-m-d H:i:s');
        $dataNova = $dateObj->format('Y-m-d H:i:s');
        if ($dataAntiga !== $dataNova) {
            $this->pdo->prepare('DELETE FROM tb_confirmacoes_horario WHERE id_partida = :partida')
                ->execute([':partida' => $pid]);
            $emails = (new PartidaOperacaoModel($this->pdo))->listarEmailsDasEquipes($pid);
            if (is_array($emails)) {
                $mailer = new \App\Core\Mailer();
                foreach ($emails as $email) {
                    $mailer->sendHorarioAlterado(
                        (string) $email,
                        (string) $match['nome_campeonato'],
                        $dateObj->format('d/m/Y H:i')
                    );
                }
            }
        }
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
            !$match || (int) $match['id_campeonato'] !== $cid || $athlete === false || $minute === false || $minute < 0 || $minute > 200             || !in_array($type, ['GOL', 'CARTAO_AMARELO', 'CARTAO_VERMELHO', 'FALTA'], true)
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

    public function atualizarDadosPartida(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        if (!$cid || !$pid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        }
        $match = (new PartidasModel())->buscarDetalhe($pid);
        if (!is_array($match) || (int) $match['id_campeonato'] !== $cid) {
            http_response_code(404);
            return;
        }
        $local = filter_var($_POST['id_local'] ?? null, FILTER_VALIDATE_INT);
        $idLocal = $local === false ? null : $local;
        $arbitro = trim((string) ($_POST['arbitro_principal'] ?? ''));
        $auxiliar = trim((string) ($_POST['arbitro_auxiliar'] ?? ''));
        $capitaoMandante = filter_var($_POST['id_capitao_mandante'] ?? null, FILTER_VALIDATE_INT);
        $capitaoVisitante = filter_var($_POST['id_capitao_visitante'] ?? null, FILTER_VALIDATE_INT);
        $saida = filter_var($_POST['id_time_saida_bola'] ?? null, FILTER_VALIDATE_INT);
        $capitaoMandante = $capitaoMandante === false ? null : $capitaoMandante;
        $capitaoVisitante = $capitaoVisitante === false ? null : $capitaoVisitante;
        $saida = $saida === false ? null : $saida;
        $locais = new LocaisModel($this->pdo);
        if ($idLocal !== null && !$locais->pertence($idLocal, $cid)) {
            $this->voltarComErro($cid, 'Selecione um local deste campeonato.');
        }
        $times = new TimesModel();
        if ($capitaoMandante !== null
            && !$times->buscarAtletaNoTime($capitaoMandante, (int) $match['id_time_mandante'])) {
            $this->voltarComErro($cid, 'O capitão mandante precisa ser atleta deste time.');
        }
        if ($capitaoVisitante !== null
            && !$times->buscarAtletaNoTime($capitaoVisitante, (int) $match['id_time_visitante'])) {
            $this->voltarComErro($cid, 'O capitão visitante precisa ser atleta deste time.');
        }
        if ($saida !== null
            && !in_array($saida, [(int) $match['id_time_mandante'], (int) $match['id_time_visitante']], true)) {
            $this->voltarComErro($cid, 'A saída de bola deve ser de um dos times da partida.');
        }
        $operacao = new PartidaOperacaoModel($this->pdo);
        if (!$operacao->atualizarDadosDaPartida(
            $pid,
            (int) $_SESSION['usuario_id'],
            $idLocal,
            $arbitro,
            $auxiliar,
            $capitaoMandante,
            $capitaoVisitante,
            $saida
        )) {
            $this->voltarComErro($cid, 'Não foi possível salvar os dados da partida.');
        }
        $_SESSION['sucesso_gerenciamento'] = 'Dados da partida atualizados.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#rodadas');
        exit;
    }

    public function publicarHorario(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        if (!$cid || !$pid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        }
        $operacao = new PartidaOperacaoModel($this->pdo);
        if (!$operacao->publicarHorario($pid, (int) $_SESSION['usuario_id'])) {
            $this->voltarComErro($cid, 'Não foi possível publicar o horário.');
        }
        $_SESSION['sucesso_gerenciamento'] = 'Horário publicado para as equipes.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#rodadas');
        exit;
    }

    public function acaoCronometro(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        if (!$cid || !$pid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            http_response_code(403);
            echo 'Sessão expirada.';
            return;
        }
        $acao = (string) ($_POST['acao'] ?? '');
        $operacao = new PartidaOperacaoModel($this->pdo);
        $ok = match ($acao) {
            'INICIAR' => $operacao->iniciarCronometro($pid, (int) $_SESSION['usuario_id']),
            'PAUSAR' => $operacao->pausarCronometro($pid, (int) $_SESSION['usuario_id']),
            'ENCERRAR_PERIODO' => $operacao->encerrarPeriodo($pid, (int) $_SESSION['usuario_id']),
            default => false,
        };
        if (!$ok) {
            http_response_code(409);
            echo 'Não foi possível alterar o cronômetro.';
            return;
        }
        $cronometro = $operacao->obterCronometro($pid);
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true, 'cronometro' => $cronometro], JSON_UNESCAPED_UNICODE);
            return;
        }
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/partidas/' . $pid . '/sumula');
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
        $time = filter_var($_POST['id_time'] ?? null, FILTER_VALIDATE_INT);
        if ($athlete === false) {
            $athlete = null;
        }
        if ($minute === false || $minute < 0 || $minute > 200
            || !in_array($type, ['GOL', 'CARTAO_AMARELO', 'CARTAO_VERMELHO', 'FALTA'], true)
            || ($type !== 'FALTA' && $athlete === null)
            || !$model->registrarEvento($pid, $athlete, $type, $minute, $time === false ? null : $time))
            $_SESSION['erro_sumula'] = 'Confira atleta, tipo do evento e minuto.';
        if (empty($_SESSION['erro_sumula']))
            $_SESSION['sucesso_sumula'] = 'Evento adicionado a sumula.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/partidas/' . $pid . '/sumula');
        exit;
    }

    private function erroSumulaERedirecionar(int $idCampeonato, int $idPartida, string $mensagem): void
    {
        $_SESSION['erro_sumula'] = $mensagem;
        header('Location: ' . BASE_URL . '/campeonatos/' . $idCampeonato . '/partidas/' . $idPartida . '/sumula');
        exit;
    }

}
