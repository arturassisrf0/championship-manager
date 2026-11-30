<?php

namespace App\Controllers;

use App\Core\UploadImagem;
use App\Domain\CategoriaSub;
use App\Domain\CriteriosDesempate;
use App\Domain\ModeloDescricao;
use App\Models\CampeonatosModel;
use App\Models\LocaisModel;
use App\Models\User;
use PDO;

class CadastroCampeonatoController extends BaseCampeonatoController
{
    public function __construct(private PDO $pdo)
    {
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
        $categoria = trim((string) ($_POST['categoria'] ?? 'Livre'));
        $anoReferencia = trim((string) ($_POST['ano_referencia'] ?? substr($dataInicio, 0, 4)));
        $dataReferencia = $anoReferencia !== '' ? CategoriaSub::dataPadrao($anoReferencia) : '';
        if (preg_match('/^\d{4}$/', $anoReferencia) !== 1) {
            $dataReferencia = '';
        }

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
            'categoria' => $categoria,
            'ano_referencia' => $anoReferencia,
        ];

        $inicioValido = $this->dataValida($dataInicio);
        $fimValido = $dataFim === '' || $this->dataValida($dataFim);

        if (
            $nome === '' || mb_strlen($nome, 'UTF-8') > 255
            || mb_strlen($local, 'UTF-8') > 255 || mb_strlen($descricao, 'UTF-8') > 10000
            || !$inicioValido || !$fimValido
            || !in_array($formato, ['PONTOS_CORRIDOS', 'FASE_GRUPOS', 'MATA_MATA', 'GRUPOS_MATA_MATA'], true)
            || !in_array($turnos, [1, 2], true)
            || !is_int($quantidadeGrupos) || $quantidadeGrupos < 1 || $quantidadeGrupos > 8
            || !is_int($classificadosPorGrupo) || $classificadosPorGrupo < 1
            || !CategoriaSub::valida($categoria)
            || $dataReferencia === ''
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
            $classificadosPorGrupo,
            $categoria,
            $dataReferencia,
            CriteriosDesempate::PADRAO
        );

        if ($id === false) {
            $_SESSION['erro_campeonato'] = 'Não foi possível criar o campeonato. Tente novamente.';
            header('Location: ' . BASE_URL . '/registrar-campeonato');
            exit;
        }

        $nomesLocais = $_POST['local_nome'] ?? [];
        $enderecosLocais = $_POST['local_endereco'] ?? [];
        $ordensLocais = $_POST['local_ordem'] ?? [];
        if (is_array($nomesLocais)) {
            $locais = new LocaisModel($this->pdo);
            foreach ($nomesLocais as $indice => $nomeLocal) {
                $nomeLocal = trim((string) $nomeLocal);
                if ($nomeLocal === '') {
                    continue;
                }
                $enderecoLocal = trim((string) ($enderecosLocais[$indice] ?? ''));
                $ordemLocal = filter_var($ordensLocais[$indice] ?? $indice + 1, FILTER_VALIDATE_INT);
                if ($ordemLocal === false) {
                    $ordemLocal = $indice + 1;
                }
                $locais->criar($id, $nomeLocal, $enderecoLocal, $ordemLocal);
            }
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
