<?php

namespace App\Controllers;

use App\Core\UploadImagem;
use App\Domain\CategoriaSub;
use App\Domain\Cpf;
use App\Models\TimesModel;

class TimesController extends BaseCampeonatoController
{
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
        $cpfs = $_POST['atleta_cpf'] ?? [];
        $datas = $_POST['atleta_data_nascimento'] ?? [];
        if ($nome === '' || mb_strlen($nome, 'UTF-8') > 255 || !is_array($nomes) || !is_array($numeros) || !is_array($posicoes))
            $this->voltarComErroTime($cid, 'Confira os dados do time, a URL da imagem e os atletas.');
        $atletas = [];
        $cpfPorAtleta = [];
        $avisosCategoria = [];
        foreach ($nomes as $i => $nomeAtleta) {
            $nomeAtleta = trim((string) $nomeAtleta);
            if ($nomeAtleta === '' && trim((string) ($numeros[$i] ?? '')) === '')
                continue;
            $numeroTexto = trim((string) ($numeros[$i] ?? ''));
            $numero = $numeroTexto === '' ? null : filter_var($numeroTexto, FILTER_VALIDATE_INT);
            $posicao = $posicoes[$i] ?? '';
            $cpf = Cpf::apenasDigitos((string) ($cpfs[$i] ?? ''));
            $dataNascimento = (string) ($datas[$i] ?? '');
            $dataObjeto = \DateTimeImmutable::createFromFormat('!Y-m-d', $dataNascimento);
            $dataValida = $dataObjeto !== false && $dataObjeto->format('Y-m-d') === $dataNascimento;
            if ($nomeAtleta === '' || mb_strlen($nomeAtleta, 'UTF-8') > 100
                || ($numeroTexto !== '' && ($numero === false || $numero < 1 || $numero > 99))
                || !in_array($posicao, ['Goleiro', 'Fixo', 'Ala', "Piv\u{00F4}"], true))
                $this->voltarComErroTime($cid, 'Confira os dados do atleta ' . ($nomeAtleta !== '' ? '"' . $nomeAtleta . '"' : '#' . ((int) $i + 1)) . ': nome, numero entre 1 e 99 e posicao.');
            if (!Cpf::valida($cpf) || !$dataValida) {
                $this->voltarComErroTime($cid, 'Informe um CPF válido e a data de nascimento do atleta ' . $nomeAtleta . '.');
            }
            if (isset($cpfPorAtleta[$cpf])) {
                $this->voltarComErroTime($cid, 'O CPF ' . Cpf::mascarado($cpf) . ' foi informado mais de uma vez nesta inscrição.');
            }
            $cpfPorAtleta[$cpf] = true;
            if ((new TimesModel())->cpfExisteNoCampeonato($cid, $cpf)) {
                $this->voltarComErroTime($cid, 'O CPF ' . Cpf::mascarado($cpf) . ' já está cadastrado em outro time deste campeonato.');
            }
            $referencia = $this->campeonatoDoUsuario($cid)['data_referencia'] ?? null;
            if (is_string($referencia) && $referencia !== '') {
                $referenciaObjeto = new \DateTimeImmutable($referencia);
                $idade = CategoriaSub::idadeEmAnos($dataObjeto, $referenciaObjeto);
                $mensagem = $idade !== null ? CategoriaSub::mensagemCategoria((string) ($this->campeonatoDoUsuario($cid)['categoria'] ?? 'Livre'), $idade) : '';
                if ($mensagem !== '') {
                    $avisosCategoria[] = $nomeAtleta . ': ' . $mensagem;
                }
            }
            $atletas[] = [
                'nome' => $nomeAtleta,
                'numero' => $numero,
                'posicao' => $posicao,
                'cpf' => $cpf,
                'data_nascimento' => $dataNascimento,
            ];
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
        if ($avisosCategoria !== []) {
            $_SESSION['sucesso_gerenciamento'] .= ' Avisos de categoria: ' . implode(' ', $avisosCategoria);
        }
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#times');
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
        $numeroTexto = trim((string) ($_POST['numero'] ?? ''));
        $numero = $numeroTexto === '' ? null : filter_var($numeroTexto, FILTER_VALIDATE_INT);
        $posicao = $_POST['posicao'] ?? '';
        $cpf = Cpf::apenasDigitos((string) ($_POST['cpf'] ?? ''));
        $dataNascimento = (string) ($_POST['data_nascimento'] ?? '');
        $dataObjeto = \DateTimeImmutable::createFromFormat('!Y-m-d', $dataNascimento);
        $dataValida = $dataObjeto !== false && $dataObjeto->format('Y-m-d') === $dataNascimento;
        if (
            $nome === '' || mb_strlen($nome, 'UTF-8') > 255
            || ($numeroTexto !== '' && ($numero === false || $numero < 1 || $numero > 99))
            || !in_array($posicao, ['Goleiro', 'Fixo', 'Ala', 'Pivô'], true)
            || !Cpf::valida($cpf) || !$dataValida
            || (new TimesModel())->cpfExisteNoCampeonato($cid, $cpf, $aid)
            || !(new TimesModel())->atualizarAtleta($tid, $aid, $nome, $numero, $posicao, $cpf, $dataNascimento)
        )
            $this->voltarComErro($cid, 'Confira nome, CPF, data de nascimento, posição e camisa do atleta.');
        $_SESSION['sucesso_gerenciamento'] = 'Atleta atualizado.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#times');
        exit;
    }

    public function adicionarAtleta(string $idCampeonato, string $idTime): void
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
        $numeroTexto = trim((string) ($_POST['numero'] ?? ''));
        $numero = $numeroTexto === '' ? null : filter_var($numeroTexto, FILTER_VALIDATE_INT);
        $posicao = $_POST['posicao'] ?? '';
        $cpf = Cpf::apenasDigitos((string) ($_POST['cpf'] ?? ''));
        $dataNascimento = (string) ($_POST['data_nascimento'] ?? '');
        $dataObjeto = \DateTimeImmutable::createFromFormat('!Y-m-d', $dataNascimento);
        $dataValida = $dataObjeto !== false && $dataObjeto->format('Y-m-d') === $dataNascimento;
        if (
            $nome === '' || mb_strlen($nome, 'UTF-8') > 255
            || ($numeroTexto !== '' && ($numero === false || $numero < 1 || $numero > 99))
            || !in_array($posicao, ['Goleiro', 'Fixo', 'Ala', 'Pivô'], true)
            || !Cpf::valida($cpf) || !$dataValida
            || (new TimesModel())->cpfExisteNoCampeonato($cid, $cpf)
            || !(new TimesModel())->adicionarAtleta($tid, $nome, $numero, $posicao, $cpf, $dataNascimento)
        )
            $this->voltarComErro($cid, 'Confira nome, número e posição do atleta (o número deve ser único no time).');
        $_SESSION['sucesso_gerenciamento'] = 'Atleta adicionado ao time.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#times');
        exit;
    }

    public function aprovarExcecao(string $idCampeonato, string $idTime, string $idAtleta): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $tid = $this->idValido($idTime);
        $aid = $this->idValido($idAtleta);
        if (!$cid || !$tid || !$aid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        }
        $justificativa = trim((string) ($_POST['justificativa'] ?? ''));
        if (!(new TimesModel())->aprovarExcecao($tid, $aid, $cid, $justificativa)) {
            $this->voltarComErro($cid, 'Informe uma justificativa para aprovar a exceção.');
        }
        $_SESSION['sucesso_gerenciamento'] = 'Exceção de categoria aprovada e registrada.';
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

    private function voltarComErroTime(int $id, string $mensagem): void
    {
        $_SESSION['erro_time'] = $mensagem;
        $_SESSION['dados_time'] = $_POST;
        header('Location: ' . BASE_URL . '/campeonatos/' . $id . '/times/novo');
        exit;
    }

}
