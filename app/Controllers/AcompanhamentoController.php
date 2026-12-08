<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\CampeonatosModel;
use App\Models\PartidasModel;
use App\Models\PainelTelevisaoModel;
use App\Models\RodadasModel;
use App\Models\TimesModel;
use PDO;

class AcompanhamentoController extends Controller
{
    public function __construct(private PDO $pdo)
    {
    }

    public function campeonato(string $token): void
    {
        $this->iniciarSessaoEcsrf();
        $dados = $this->dadosCampeonato($token);
        if (!$dados) { http_response_code(404); echo 'Campeonato não encontrado.'; return; }
        $this->view('compartilhamento/campeonato', $dados);
    }

    public function televisao(string $token): void
    {
        $this->iniciarSessaoEcsrf();
        $dados = $this->dadosCampeonato($token);
        if (!$dados) { http_response_code(404); echo 'Campeonato não encontrado.'; return; }
        $this->view('compartilhamento/televisao', $dados);
    }

    public function televisaoPartida(string $token, string $idPartida): void
    {
        $partidaId = filter_var($idPartida, FILTER_VALIDATE_INT);
        if ($partidaId === false || $partidaId < 1) {
            http_response_code(404);
            echo 'Partida não encontrada.';
            return;
        }

        $this->iniciarSessaoEcsrf();
        $dados = $this->dadosCampeonato($token);
        if ($dados === false) {
            http_response_code(404);
            echo 'Campeonato não encontrado.';
            return;
        }
        if (isset($dados['erroBanco']) || !isset($dados['campeonato'], $dados['rodadas'])) {
            http_response_code(500);
            echo 'Não foi possível carregar os dados da partida.';
            return;
        }

        foreach ($dados['rodadas'] as $rodada) {
            foreach ($rodada['partidas'] as $partida) {
                if ((int) $partida['id'] !== $partidaId) {
                    continue;
                }
                $this->view('compartilhamento/televisao-partida', [
                    'campeonato' => $dados['campeonato'],
                    'rodada' => $rodada,
                    'partida' => $partida,
                    'token' => $token,
                ]);
                return;
            }
        }

        http_response_code(404);
        echo 'Partida não encontrada neste campeonato.';
    }

    public function televisaoDados(string $token): void
    {
        $this->definirCabecalhosJson();
        $dados = $this->dadosTelevisao($token);
        if ($dados === null) {
            $this->responderJson(['erro' => 'Campeonato ou partida não encontrado.'], 404);
            return;
        }
        if ($dados === false) {
            $this->responderJson(['erro' => 'Não foi possível carregar os dados do telão.'], 500);
            return;
        }

        $this->responderJson($dados);
    }

    public function sumula(string $token): void
    {
        $partida = (new PartidasModel())->buscarPorTokenSumula(hash('sha256', $token));
        if (!$partida) { http_response_code(404); echo 'Link de súmula inválido ou revogado.'; return; }
        $this->iniciarSessaoEcsrf();
        $times = new TimesModel(); $atletas = [];
        foreach ([[(int)$partida['id_time_mandante'], $partida['time_mandante']], [(int)$partida['id_time_visitante'], $partida['time_visitante']]] as [$id, $nome]) {
            $lista = $times->listarAtletasPorTime($id);
            if ($lista === false) { http_response_code(500); echo 'Nao foi possivel carregar os atletas da sumula.'; return; }
            foreach ($lista as $atleta) { $atleta['nome_time'] = $nome; $atletas[] = $atleta; }
        }
        $eventos = (new PartidasModel())->listarEventos((int)$partida['id']);
        if ($eventos === false) { http_response_code(500); echo 'Nao foi possivel carregar os eventos da sumula.'; return; }
        $this->view('campeonatos/sumula', [
            'campeonatoId' => (int)$partida['id_campeonato'], 'partida' => $partida,
            'atletas' => $atletas, 'eventos' => $eventos,
            'csrfToken' => $_SESSION['csrf_token'], 'erro' => $_SESSION['erro_sumula'] ?? null,
            'publicMode' => true, 'publicToken' => $token, 'sucesso' => $_SESSION['sucesso_sumula'] ?? null,
        ]);
        unset($_SESSION['erro_sumula'], $_SESSION['sucesso_sumula']);
    }

    public function adicionarEventoSumula(string $token): void
    {
        $this->iniciarSessaoEcsrf();
        $rateLimiter = new \App\Core\RateLimiter($this->pdo);
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $chave = 'sumula_' . $token . '_' . $ip;

        if (!$rateLimiter->check($chave, 'SUMULA', 20, 60)) {
            http_response_code(429);
            echo 'Muitas tentativas.';
            return;
        }

        $model = new PartidasModel();
        $partida = $model->buscarPorTokenSumula(hash('sha256', $token));
        if (!$partida) { http_response_code(404); echo 'Link de súmula inválido ou revogado.'; return; }
        $csrf = $_POST['csrf_token'] ?? '';
        $atleta = filter_var($_POST['id_atleta'] ?? null, FILTER_VALIDATE_INT);
        $minuto = filter_var($_POST['minuto'] ?? null, FILTER_VALIDATE_INT);
        $tipo = $_POST['tipo'] ?? '';
        $time = filter_var($_POST['id_time'] ?? null, FILTER_VALIDATE_INT);
        if ($atleta === false) {
            $atleta = null;
        }
        if (!is_string($csrf) || !hash_equals($_SESSION['csrf_token'], $csrf)
            || $minuto === false || $minuto < 0 || $minuto > 200
            || !in_array($tipo, ['GOL', 'CARTAO_AMARELO', 'CARTAO_VERMELHO', 'FALTA'], true)
            || ($tipo !== 'FALTA' && $atleta === null)
            || !$model->registrarEvento((int)$partida['id'], $atleta, $tipo, $minuto, $time === false ? null : $time, 'PUBLICO')) {
            $rateLimiter->registrar($chave, 'SUMULA');
            $_SESSION['erro_sumula'] = 'Confira o formulário e tente novamente.';
        }
        header('Location: ' . BASE_URL . '/sumula-compartilhada/' . rawurlencode($token));
        exit;
    }

    private function dadosCampeonato(string $token): array|false
    {
        $campeonato = (new CampeonatosModel())->buscarPorTokenPublico(hash('sha256', $token));
        if (!$campeonato) return false;
        $timesModel = new TimesModel();
        $times = $timesModel->listarPorCampeonato((int)$campeonato['id']);
        if ($times === false) return ['erroBanco' => true];
        foreach ($times as &$time) {
            $atletas = $timesModel->listarAtletasPorTime((int)$time['id']);
            if ($atletas === false) return ['erroBanco' => true];
            $time['atletas'] = $atletas;
        }
        unset($time);
        $partidasModel = new PartidasModel();
        $rodadas = (new RodadasModel())->listarPorCampeonato((int)$campeonato['id']);
        if ($rodadas === false) return ['erroBanco' => true];
        foreach ($rodadas as &$rodada) {
            $partidas = $partidasModel->listarPorRodada((int)$rodada['id']);
            if ($partidas === false) return ['erroBanco' => true];
            $rodada['partidas'] = $partidas;
            foreach ($rodada['partidas'] as &$partida) {
                $eventos = $partidasModel->listarEventos((int)$partida['id']);
                if ($eventos === false) return ['erroBanco' => true];
                $partida['eventos'] = $eventos;
            }
            unset($partida);
        }
        unset($rodada);
        $classificacao = $partidasModel->classificacao((int)$campeonato['id']);
        if ($classificacao === false) return ['erroBanco' => true];
        $campeao = null;
        $campeoesGrupos = [];
        $formato = $campeonato['formato'] ?? 'PONTOS_CORRIDOS';
        if ($campeonato['status'] === 'FINALIZADO' && in_array($formato, ['MATA_MATA','GRUPOS_MATA_MATA'], true)) {
            $campeao = $partidasModel->campeaoMataMata((int)$campeonato['id']);
            if ($campeao === false) return ['erroBanco' => true];
        } elseif ($campeonato['status'] === 'FINALIZADO' && $formato === 'FASE_GRUPOS') {
            $tabelasPorGrupo=[];
            foreach ($classificacao as $linha) if ($linha['grupo'] !== null) $tabelasPorGrupo[$linha['grupo']][]=$linha;
            foreach ($tabelasPorGrupo as $grupo=>$tabela) {
                $primeiro=$tabela[0]; $segundo=$tabela[1] ?? null;
                if (!$segundo || array_map('intval',[$primeiro['pontos'],$primeiro['saldo'],$primeiro['gols_pro'],$primeiro['vitorias']]) !== array_map('intval',[$segundo['pontos'],$segundo['saldo'],$segundo['gols_pro'],$segundo['vitorias']])) $campeoesGrupos[$grupo]=$primeiro;
            }
        } elseif ($campeonato['status'] === 'FINALIZADO' && !empty($classificacao[0]['jogos'])) {
            $primeiro = $classificacao[0];
            $segundo = $classificacao[1] ?? null;
            if (!$segundo || array_map('intval', [$primeiro['pontos'], $primeiro['saldo'], $primeiro['gols_pro'], $primeiro['vitorias']]) !== array_map('intval', [$segundo['pontos'], $segundo['saldo'], $segundo['gols_pro'], $segundo['vitorias']])) $campeao = $primeiro;
        }
        return ['campeonato' => $campeonato, 'times' => $times, 'rodadas' => $rodadas, 'classificacao' => $classificacao, 'campeao' => $campeao, 'campeoesGrupos' => $campeoesGrupos, 'token' => $token];
    }

    private function iniciarSessaoEcsrf(): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    private function formatarPartidas(array $partidas, array $faltas): array
    {
        $faltasPorPartida = [];
        foreach ($faltas as $falta) {
            $idPartida = (int) $falta['id_partida'];
            $idTime = (int) $falta['id_time'];
            $periodo = (int) $falta['periodo'];
            $faltasPorPartida[$idPartida][$periodo][$idTime] = (int) $falta['quantidade'];
        }

        return array_map(fn(array $partida): array => $this->formatarPartida(
            $partida,
            $faltasPorPartida[(int) $partida['id']] ?? []
        ), $partidas);
    }

    private function formatarPartida(array $partida, array $faltas): array
    {
        $duracao = (int) $partida['duracao_periodo_minutos'] * 60;
        $segundos = (int) $partida['cronometro_acumulado'];
        if ($partida['cronometro_status'] === 'RODANDO' && !empty($partida['cronometro_inicio'])) {
            $segundos += max(0, time() - strtotime($partida['cronometro_inicio']));
        }

        return [
            'id' => (int) $partida['id'],
            'fase' => $partida['fase'],
            'etapa' => (int) $partida['etapa'],
            'grupo' => $partida['grupo'],
            'numero_rodada' => (int) $partida['numero'],
            'tipo_rodada' => $partida['tipo'],
            'status' => $partida['status'],
            'status_texto' => \App\Core\Apresentacao::statusPartida($partida['status'])[0],
            'data_hora' => $partida['data_hora'],
            'mandante' => $this->formatarTime($partida, 'mandante'),
            'visitante' => $this->formatarTime($partida, 'visitante'),
            'gols_mandante' => (int) $partida['gols_time_mandante'],
            'gols_visitante' => (int) $partida['gols_time_visitante'],
            'periodo' => (int) $partida['cronometro_periodo'],
            'cronometro_status' => $partida['cronometro_status'],
            'cronometro_segundos' => min($duracao, max(0, $segundos)),
            'duracao_segundos' => $duracao,
            'faltas_por_periodo' => $this->faltasPorPeriodo($partida, $faltas),
            'saida_bola' => $partida['time_saida_bola'],
            'local' => $partida['local_nome'],
            'endereco' => $partida['local_endereco'],
            'arbitro_principal' => $partida['arbitro_principal'],
            'arbitro_auxiliar' => $partida['arbitro_auxiliar'],
        ];
    }

    private function faltasPorPeriodo(array $partida, array $faltas): array
    {
        $periodos = [];
        for ($indice = 1; $indice <= max(2, (int) $partida['cronometro_periodo']); $indice++) {
            $periodos[] = [
                'periodo' => $indice,
                'mandante' => (int) ($faltas[$indice][(int) $partida['id_mandante']] ?? 0),
                'visitante' => (int) ($faltas[$indice][(int) $partida['id_visitante']] ?? 0),
            ];
        }

        return $periodos;
    }

    private function dadosTelevisao(string $token): array|false|null
    {
        $dados = (new PainelTelevisaoModel($this->pdo))->carregar(hash('sha256', $token));
        if ($dados === null || $dados === false) {
            return $dados;
        }

        $classificacao = (new PartidasModel())->classificacao((int) $dados['campeonato']['id']);
        if ($classificacao === false) {
            return false;
        }

        $partidas = $this->formatarPartidas($dados['partidas'], $dados['faltas']);
        $proximas = \array_slice(\array_values(\array_filter(
            $partidas,
            static fn(array $partida): bool => $partida['status'] === 'AGENDADA'
        )), 0, 6);
        $idPartida = $this->idPartidaSolicitada();
        if ($idPartida === false) {
            return null;
        }
        if ($idPartida !== null) {
            $partidas = array_values(array_filter(
                $partidas,
                static fn(array $partida): bool => $partida['id'] === $idPartida
            ));
            if ($partidas === []) {
                return null;
            }
        }

        return [
            'campeonato' => $dados['campeonato'],
            'partidas' => $partidas,
            'proximas' => $proximas,
            'classificacao' => $classificacao,
            'classificados_por_grupo' => (int) $dados['campeonato']['classificados_por_grupo'],
        ];
    }

    private function idPartidaSolicitada(): int|false|null
    {
        if (!isset($_GET['partida'])) {
            return null;
        }
        $id = filter_var($_GET['partida'], FILTER_VALIDATE_INT);

        return $id === false || $id < 1 ? false : $id;
    }

    private function formatarTime(array $partida, string $lado): array
    {
        return [
            'id' => (int) $partida['id_' . $lado],
            'nome' => $partida['time_' . $lado],
            'imagem_url' => $partida['imagem_' . $lado],
        ];
    }

    private function definirCabecalhosJson(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
    }

    private function responderJson(array $dados, int $status = 200): void
    {
        http_response_code($status);
        $json = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            error_log('Erro ao montar resposta JSON do telão: ' . json_last_error_msg());
            http_response_code(500);
            echo '{"erro":"Não foi possível montar os dados do telão."}';
            return;
        }

        echo $json;
    }
}
