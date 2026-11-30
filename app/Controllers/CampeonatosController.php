<?php

namespace App\Controllers;

use App\Core\UploadImagem;
use App\Models\CampeonatosModel;
use App\Models\PartidasModel;
use App\Models\RodadasModel;
use App\Models\TimesModel;
use App\Models\LocaisModel;
use App\Models\CampeonatoConfiguracaoModel;
use PDO;

class CampeonatosController extends BaseCampeonatoController
{
    public function __construct(private PDO $pdo)
    {
    }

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
        $locais = (new LocaisModel($this->pdo))->listar($campeonatoId);
        if ($locais === false) {
            http_response_code(500);
            echo 'Não foi possível carregar os locais.';
            return;
        }
        $criterios = (new CampeonatoConfiguracaoModel($this->pdo))->criterios($campeonatoId);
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
            'locais' => $locais,
            'criteriosDesempate' => $criterios,
            'avisoConfiguracao' => $_SESSION['aviso_configuracao'] ?? null,
            'linkInscricao' => $_SESSION['link_inscricao'][$campeonatoId] ?? null,
        ]);
        unset($_SESSION['sucesso_gerenciamento'], $_SESSION['erro_gerenciamento'], $_SESSION['sorteio_concluido'], $_SESSION['aviso_configuracao']);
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

}
