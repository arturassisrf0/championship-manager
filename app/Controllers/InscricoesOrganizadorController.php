<?php

namespace App\Controllers;

use App\Domain\StatusInscricao;
use App\Models\CampeonatosModel;
use App\Models\InscricoesModel;
use PDO;

final class InscricoesOrganizadorController extends BaseCampeonatoController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listar(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        $campeonato = $cid ? $this->campeonatoDoUsuario($cid) : false;
        if (!$cid || !$campeonato) {
            http_response_code(404);
            return;
        }
        $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
        $model = new InscricoesModel($this->pdo);
        $inscricoes = $model->listarPorCampeonato($cid, $status);
        if ($inscricoes === false) {
            http_response_code(500);
            echo 'Não foi possível carregar as inscrições.';
            return;
        }
        foreach ($inscricoes as &$inscricao) {
            $inscricao['atletas'] = $model->listarAtletas((int) $inscricao['id']);
        }
        unset($inscricao);
        $this->garantirTokenCsrf();
        $this->view('inscricao/organizador', [
            'campeonatoId' => $cid,
            'campeonato' => $campeonato,
            'inscricoes' => $inscricoes,
            'statusFiltro' => $status,
            'csrfToken' => $_SESSION['csrf_token'],
            'sucesso' => $_SESSION['sucesso_inscricoes'] ?? null,
            'erro' => $_SESSION['erro_inscricoes'] ?? null,
        ]);
        unset($_SESSION['sucesso_inscricoes'], $_SESSION['erro_inscricoes']);
    }

    public function gerarLink(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $_SESSION['erro_gerenciamento'] = 'A sessão expirou. Tente novamente.';
            $this->redirecionar($cid);
            return;
        }
        $token = bin2hex(random_bytes(32));
        $limite = trim((string) ($_POST['inscricao_limite'] ?? ''));
        $limiteBanco = null;
        if ($limite !== '') {
            $data = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $limite);
            if ($data && $data->format('Y-m-d\TH:i') === $limite) {
                $limiteBanco = $data->format('Y-m-d H:i:s');
            }
        }
        $valor = filter_var($_POST['valor_inscricao'] ?? 0, FILTER_VALIDATE_FLOAT);
        if ($valor === false || $valor < 0) {
            $_SESSION['erro_gerenciamento'] = 'Informe um valor válido, igual a zero ou maior.';
            $this->redirecionar($cid);
            return;
        }
        $ok = (new CampeonatosModel())->salvarLinkInscricao(
            $cid,
            (int) $_SESSION['usuario_id'],
            hash('sha256', $token),
            $limiteBanco,
            (float) $valor
        );
        if (!$ok) {
            $_SESSION['erro_gerenciamento'] = 'Não foi possível criar o link de inscrição.';
            $this->redirecionar($cid);
            return;
        }
        $_SESSION['link_inscricao'][$cid] = BASE_URL . '/inscricao/' . rawurlencode($token);
        $_SESSION['sucesso_gerenciamento'] = 'Link de inscrição criado.';
        $this->redirecionar($cid);
    }

    public function revogarLink(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $_SESSION['erro_gerenciamento'] = 'A sessão expirou. Tente novamente.';
            $this->redirecionar($cid);
            return;
        }
        $ok = (new CampeonatosModel())->revogarLinkInscricao(
            $cid,
            (int) $_SESSION['usuario_id']
        );
        unset($_SESSION['link_inscricao'][$cid]);
        $_SESSION['sucesso_gerenciamento'] = $ok
            ? 'Link de inscrição revogado.'
            : 'Não foi possível revogar o link.';
        $this->redirecionar($cid);
    }

    private function redirecionar(int $cid): void
    {
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#inscricoes');
        exit;
    }
}
