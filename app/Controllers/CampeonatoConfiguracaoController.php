<?php

namespace App\Controllers;

use App\Domain\CategoriaSub;
use App\Domain\CriteriosDesempate;
use App\Models\CampeonatoConfiguracaoModel;
use App\Models\LocaisModel;
use PDO;

final class CampeonatoConfiguracaoController extends BaseCampeonatoController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function atualizar(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        $campeonato = $cid ? $this->campeonatoDoUsuario($cid) : false;
        if (!$cid || !$campeonato) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $this->voltarComErro($cid, 'Sessão expirada. Confira os dados e tente novamente.');
        }
        $resultado = $this->validarConfiguracao($_POST);
        if ($resultado['erro'] !== null) {
            $this->voltarComErro($cid, $resultado['erro']);
        }
        $this->confirmarImpacto($cid, $campeonato);
        $criterios = CriteriosDesempate::normalizar((array) ($_POST['criterios_desempate'] ?? []));
        $disputaTerceiroLugar = isset($_POST['disputa_terceiro_lugar']);
        $duracaoPeriodo = filter_var($_POST['duracao_periodo_minutos'] ?? 20, FILTER_VALIDATE_INT);
        $duracaoPeriodo = $duracaoPeriodo === false ? 20 : $duracaoPeriodo;
        $prorrogacaoPermitida = isset($_POST['prorrogacao_permitida']);
        $ok = (new CampeonatoConfiguracaoModel($this->pdo))->atualizar(
            $cid,
            (int) $_SESSION['usuario_id'],
            $resultado['categoria'],
            $resultado['data_referencia'],
            $resultado['grupos'],
            $resultado['classificados'],
            $resultado['descricao'],
            $criterios ?? CriteriosDesempate::PADRAO,
            $disputaTerceiroLugar,
            $duracaoPeriodo,
            $prorrogacaoPermitida
        );
        if (!$ok) {
            $this->voltarComErro($cid, 'Não foi possível salvar as configurações. Tente novamente.');
        }
        $_SESSION['sucesso_gerenciamento'] = 'Configurações do campeonato atualizadas.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#configuracoes');
        exit;
    }

    public function criarLocal(string $id): void
    {
        $this->agirSobreLocal($id, 'criar');
    }

    public function atualizarLocal(string $id, string $idLocal): void
    {
        $this->agirSobreLocal($id, 'atualizar', $idLocal);
    }

    public function removerLocal(string $id, string $idLocal): void
    {
        $this->agirSobreLocal($id, 'remover', $idLocal);
    }

    private function validarConfiguracao(array $dados): array
    {
        $categoria = trim((string) ($dados['categoria'] ?? 'Livre'));
        $dataReferencia = trim((string) ($dados['data_referencia'] ?? ''));
        $grupos = filter_var($dados['quantidade_grupos'] ?? null, FILTER_VALIDATE_INT);
        $classificados = filter_var($dados['classificados_por_grupo'] ?? null, FILTER_VALIDATE_INT);
        $descricao = trim((string) ($dados['descricao'] ?? ''));
        $data = \DateTimeImmutable::createFromFormat('!Y-m-d', $dataReferencia);
        $dataValida = $data !== false && $data->format('Y-m-d') === $dataReferencia;
        if (!CategoriaSub::valida($categoria) || !$dataValida || $grupos === false || $grupos < 1 || $grupos > 8 || $classificados === false || $classificados < 1) {
            return ['erro' => 'Confira a categoria, a data de referência e as quantidades informadas.', 'categoria' => '', 'data_referencia' => '', 'grupos' => 0, 'classificados' => 0, 'descricao' => ''];
        }
        if (mb_strlen($descricao, 'UTF-8') > 10000) {
            return ['erro' => 'A descrição pode ter no máximo 10.000 caracteres.', 'categoria' => '', 'data_referencia' => '', 'grupos' => 0, 'classificados' => 0, 'descricao' => ''];
        }
        return ['erro' => null, 'categoria' => $categoria, 'data_referencia' => $dataReferencia, 'grupos' => $grupos, 'classificados' => $classificados, 'descricao' => $descricao];
    }

    private function confirmarImpacto(int $cid, array $campeonato): void
    {
        $gruposNovos = filter_var($_POST['quantidade_grupos'] ?? null, FILTER_VALIDATE_INT);
        $classificadosNovos = filter_var($_POST['classificados_por_grupo'] ?? null, FILTER_VALIDATE_INT);
        $gruposAlterados = $gruposNovos !== false && $gruposNovos !== (int) $campeonato['quantidade_grupos'];
        $classificadosAlterados = $classificadosNovos !== false && $classificadosNovos !== (int) $campeonato['classificados_por_grupo'];
        if (!$gruposAlterados && !$classificadosAlterados) {
            return;
        }
        $stmt = $this->pdo->prepare(
            'SELECT EXISTS(
                SELECT 1 FROM tb_partidas p
                JOIN tb_rodadas r ON r.id = p.id_rodada
                WHERE r.id_campeonato = :id
            )'
        );
        $stmt->execute([':id' => $cid]);
        if ($stmt->fetchColumn()) {
            $_SESSION['aviso_configuracao'] = 'O campeonato já possui sorteio ou partidas. Alterar grupos ou classificados pode exigir a remoção e recriação das rodadas.';
        }
    }

    private function agirSobreLocal(string $id, string $acao, ?string $idLocal = null): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        $lid = $idLocal === null ? null : $this->idValido($idLocal);
        $campeonato = $cid ? $this->campeonatoDoUsuario($cid) : false;
        if (!$cid || !$campeonato) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        }
        $model = new LocaisModel($this->pdo);
        if ($acao === 'remover') {
            $ok = $lid !== null && $model->remover($lid, $cid);
            $mensagem = $ok ? 'Local removido.' : 'Não foi possível remover o local.';
            $this->finalizarLocal($cid, $ok, $mensagem);
        }
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $endereco = trim((string) ($_POST['endereco'] ?? ''));
        $ordem = filter_var($_POST['ordem'] ?? 1, FILTER_VALIDATE_INT);
        if ($nome === '' || mb_strlen($nome, 'UTF-8') > 255 || mb_strlen($endereco, 'UTF-8') > 255 || $ordem === false || $ordem < 1) {
            $this->voltarComErro($cid, 'Informe o nome do local e uma ordem válida.');
        }
        $ok = $acao === 'criar'
            ? $model->criar($cid, $nome, $endereco, $ordem)
            : ($lid !== null && $model->atualizar($lid, $cid, $nome, $endereco, $ordem));
        $mensagem = $ok
            ? ($acao === 'criar' ? 'Local adicionado.' : 'Local atualizado.')
            : 'Não foi possível salvar o local.';
        $this->finalizarLocal($cid, $ok, $mensagem);
    }

    private function finalizarLocal(int $cid, bool $ok, string $mensagem): void
    {
        if (!$ok) {
            $this->voltarComErro($cid, $mensagem);
        }
        $_SESSION['sucesso_gerenciamento'] = $mensagem;
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#configuracoes');
        exit;
    }
}
