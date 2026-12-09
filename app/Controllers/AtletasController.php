<?php

namespace App\Controllers;

use App\Domain\Cpf;
use App\Domain\CategoriaSub;
use App\Models\AtletasModel;
use App\Models\TimesModel;
use App\Models\CampeonatosModel;

class AtletasController extends BaseCampeonatoController
{
    public function listarAtletas(string $idCampeonato, string $idTime): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $tid = $this->idValido($idTime);
        if (!$cid || !$tid || !$this->campeonatoDoUsuario($cid) || !(new TimesModel())->buscarPorIdNoCampeonato($tid, $cid)) {
            http_response_code(404);
            return;
        }
        $atletasModel = new AtletasModel();
        $atletas = $atletasModel->listarPorTime($tid);
        if ($atletas === false) {
            http_response_code(500);
            echo 'Não foi possível carregar os atletas.';
            return;
        }
        $this->garantirTokenCsrf();
        $this->view('atletas/listar', [
            'atletas' => $atletas,
            'idCampeonato' => $cid,
            'idTime' => $tid,
            'csrfToken' => $_SESSION['csrf_token'],
        ]);
    }

    public function showFormAtleta(string $idCampeonato, string $idTime, string $idAtleta = ''): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $tid = $this->idValido($idTime);
        if (!$cid || !$tid || !$this->campeonatoDoUsuario($cid) || !(new TimesModel())->buscarPorIdNoCampeonato($tid, $cid)) {
            http_response_code(404);
            return;
        }
        $atleta = null;
        if ($idAtleta !== '') {
            $aid = $this->idValido($idAtleta);
            if (!$aid) {
                http_response_code(404);
                return;
            }
            $atletasModel = new AtletasModel();
            $atleta = $atletasModel->buscarPorId($aid);
            if (!$atleta || (int) $atleta['id_time'] !== $tid) {
                http_response_code(404);
                return;
            }
        }
        $campeonato = (new CampeonatosModel())->buscarPorId($cid);
        $categoriaId = $campeonato ? (int) $campeonato['id_categoria'] : 0;
        $this->garantirTokenCsrf();
        $this->view('atletas/formulario', [
            'atleta' => $atleta,
            'idCampeonato' => $cid,
            'idTime' => $tid,
            'categoriaId' => $categoriaId,
            'csrfToken' => $_SESSION['csrf_token'],
            'erro' => $_SESSION['erro_atleta'] ?? null,
            'dados' => $_SESSION['dados_atleta'] ?? [],
        ]);
        unset($_SESSION['erro_atleta'], $_SESSION['dados_atleta']);
    }

    public function salvarAtleta(string $idCampeonato, string $idTime, string $idAtleta = ''): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $tid = $this->idValido($idTime);
        if (!$cid || !$tid || !$this->campeonatoDoUsuario($cid) || !(new TimesModel())->buscarPorIdNoCampeonato($tid, $cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $this->voltarComErro($cid, $tid, 'Sessão expirada. Tente novamente.');
        }
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $numero = trim((string) ($_POST['numero'] ?? ''));
        $posicao = trim((string) ($_POST['posicao'] ?? ''));
        $cpf = trim((string) ($_POST['cpf'] ?? ''));
        $dataNascimento = trim((string) ($_POST['data_nascimento'] ?? ''));
        $excecaoSub = isset($_POST['excecao_sub']) ? 1 : 0;
        $justificativaExcecao = trim((string) ($_POST['justificativa_excecao'] ?? ''));

        if ($nome === '' || $numero === '' || $posicao === '' || $dataNascimento === '') {
            $this->voltarComErro($cid, $tid, 'Preencha nome, número, posição e data de nascimento.');
        }
        if (!preg_match('/^\d{1,2}$/', $numero) || (int) $numero < 1 || (int) $numero > 99) {
            $this->voltarComErro($cid, $tid, 'Número da camisa deve ser entre 1 e 99.');
        }
        if ($cpf !== '' && !Cpf::validar($cpf)) {
            $this->voltarComErro($cid, $tid, 'CPF inválido.');
        }
        $nascimento = \DateTimeImmutable::createFromFormat('Y-m-d', $dataNascimento);
        if (!$nascimento) {
            $this->voltarComErro($cid, $tid, 'Data de nascimento inválida.');
        }
        $idade = (int) (new \DateTimeImmutable('now'))->diff($nascimento)->y;
        if ($idade < 5 || $idade > 80) {
            $this->voltarComErro($cid, $tid, 'Idade do atleta deve estar entre 5 e 80 anos.');
        }
        if ($excecaoSub === 1 && $justificativaExcecao === '') {
            $this->voltarComErro($cid, $tid, 'Informe a justificativa para a exceção de categoria.');
        }

        $campeonato = (new CampeonatosModel())->buscarPorId($cid);
        $categoriaId = $campeonato ? (int) $campeonato['id_categoria'] : 0;
        if ($categoriaId > 0) {
            $categoriaSub = new CategoriaSub($categoriaId);
            $categoriaSub->idadeMinima = (int) ($campeonato['idade_minima'] ?? 0);
            $categoriaSub->idadeMaxima = (int) ($campeonato['idade_maxima'] ?? 0);
            $categoriaSub->idadeMaximaExcecao = (int) ($campeonato['idade_maxima_excecao'] ?? 0);
            if (!$categoriaSub->dentroDaCategoria($idade)) {
                if ($excecaoSub !== 1 || $idade > $categoriaSub->idadeMaximaExcecao) {
                    $this->voltarComErro($cid, $tid, "Idade {$idade} anos fora da categoria (limite: {$categoriaSub->idadeMaximaExcecao} com exceção).");
                }
            }
        }

        $atletasModel = new AtletasModel();
        if ($idAtleta !== '') {
            $aid = $this->idValido($idAtleta);
            if (!$aid) {
                $this->voltarComErro($cid, $tid, 'Atleta não encontrado.');
            }
            $ok = $atletasModel->atualizar($aid, $nome, $numero, $posicao, $cpf, $dataNascimento, $excecaoSub, $justificativaExcecao);
            if (!$ok) {
                $this->voltarComErro($cid, $tid, 'Não foi possível atualizar o atleta. Verifique se o número já existe no time.');
            }
            $_SESSION['sucesso_gerenciamento'] = 'Atleta atualizado.';
        } else {
            $ok = $atletasModel->adicionarAtleta($tid, $nome, $numero, $posicao, $cpf, $dataNascimento, $excecaoSub, $justificativaExcecao);
            if (!$ok) {
                $this->voltarComErro($cid, $tid, 'Não foi possível adicionar o atleta. Verifique se o número já existe no time.');
            }
            $_SESSION['sucesso_gerenciamento'] = 'Atleta adicionado ao time.';
        }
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
        if (!$this->validarTokenCsrf()) {
            $this->voltarComErro($cid, $tid, 'Sessão expirada. Tente novamente.');
        }
        $atletasModel = new AtletasModel();
        if (!$atletasModel->excluir($aid, $tid)) {
            $this->voltarComErro($cid, $tid, 'Este atleta possui eventos em súmulas e não pode ser removido.');
        }
        $_SESSION['sucesso_gerenciamento'] = 'Atleta removido.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#times');
        exit;
    }

    public function aprovarExcecao(string $idCampeonato, string $idTime, string $idAtleta): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $tid = $this->idValido($idTime);
        $aid = $this->idValido($idAtleta);
        if (!$cid || !$tid || !$aid || !$this->campeonatoDoUsuario($cid) || !(new TimesModel())->buscarPorIdNoCampeonato($tid, $cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $this->voltarComErro($cid, $tid, 'Sessão expirada. Tente novamente.');
        }
        $justificativa = trim((string) ($_POST['justificativa'] ?? ''));
        $atletasModel = new AtletasModel();
        if (!$atletasModel->aprovarExcecao($aid, $tid, $cid, $justificativa)) {
            $this->voltarComErro($cid, $tid, 'Informe uma justificativa para aprovar a exceção.');
        }
        $_SESSION['sucesso_gerenciamento'] = 'Exceção de categoria aprovada e registrada.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#times');
        exit;
    }

    private function voltarComErro(int $idCampeonato, int $idTime, string $mensagem): void
    {
        $_SESSION['erro_atleta'] = $mensagem;
        $_SESSION['dados_atleta'] = $_POST;
        header('Location: ' . BASE_URL . '/campeonatos/' . $idCampeonato . '/times/' . $idTime . '/atletas/novo');
        exit;
    }
}