<?php

namespace App\Controllers;

use PDO;

final class RegulamentoController extends BaseCampeonatoController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function upload(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        $campeonato = $cid ? $this->campeonatoDoUsuario($cid) : false;
        if (!$cid || !$campeonato) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        }
        $arquivo = $_FILES['regulamento'] ?? null;
        if (!is_array($arquivo) || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->voltarComErro($cid, 'Selecione um regulamento em PDF com até 10 MB.');
        }
        if (($arquivo['size'] ?? 0) > 10 * 1024 * 1024) {
            $this->voltarComErro($cid, 'O regulamento é grande demais. Escolha um PDF de até 10 MB.');
        }
        $tipo = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $arquivo['tmp_name']);
        if ($tipo !== 'application/pdf') {
            $this->voltarComErro($cid, 'O arquivo não é um PDF válido. Exporte o documento como PDF.');
        }
        $diretorio = dirname(__DIR__, 2) . '/storage/regulamentos';
        if (!is_dir($diretorio) && !mkdir($diretorio, 0755, true)) {
            $this->voltarComErro($cid, 'Não foi possível preparar o armazenamento do regulamento.');
        }
        $nome = bin2hex(random_bytes(16)) . '.pdf';
        $destino = $diretorio . '/' . $nome;
        if (!move_uploaded_file($arquivo['tmp_name'], $destino)) {
            $this->voltarComErro($cid, 'Não foi possível salvar o PDF. Tente novamente.');
        }
        $stmt = $this->pdo->prepare(
            'UPDATE tb_campeonatos
             SET regulamento_nome = :nome, regulamento_caminho = :caminho
             WHERE id = :id AND id_organizador = :organizador'
        );
        $stmt->execute([
            ':nome' => basename((string) $arquivo['name']),
            ':caminho' => $destino,
            ':id' => $cid,
            ':organizador' => (int) $_SESSION['usuario_id'],
        ]);
        if ($stmt->rowCount() !== 1) {
            @unlink($destino);
            $this->voltarComErro($cid, 'Não foi possível vincular o regulamento ao campeonato.');
        }
        $this->removerAntigo((string) ($campeonato['regulamento_caminho'] ?? ''));
        $_SESSION['sucesso_gerenciamento'] = 'Regulamento enviado.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#configuracoes');
        exit;
    }

    public function remover(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        $campeonato = $cid ? $this->campeonatoDoUsuario($cid) : false;
        if (!$cid || !$campeonato) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        }
        $stmt = $this->pdo->prepare(
            'UPDATE tb_campeonatos
             SET regulamento_nome = NULL, regulamento_caminho = NULL
             WHERE id = :id AND id_organizador = :organizador'
        );
        $stmt->execute([':id' => $cid, ':organizador' => (int) $_SESSION['usuario_id']]);
        $this->removerAntigo((string) ($campeonato['regulamento_caminho'] ?? ''));
        $_SESSION['sucesso_gerenciamento'] = 'Regulamento removido.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#configuracoes');
        exit;
    }

    public function baixar(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        $campeonato = $cid ? $this->campeonatoDoUsuario($cid) : false;
        if (!$cid || !$campeonato) {
            http_response_code(404);
            return;
        }
        $this->entregar((string) ($campeonato['regulamento_caminho'] ?? ''), (string) ($campeonato['regulamento_nome'] ?? 'regulamento.pdf'));
    }

    public function baixarPublico(string $token): void
    {
        $hash = hash('sha256', $token);
        $stmt = $this->pdo->prepare(
            'SELECT regulamento_caminho, regulamento_nome
             FROM tb_campeonatos
             WHERE token_publico_hash = :hash'
        );
        $stmt->execute([':hash' => $hash]);
        $arquivo = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$arquivo) {
            http_response_code(404);
            echo 'Regulamento não encontrado.';
            return;
        }
        $this->entregar((string) ($arquivo['regulamento_caminho'] ?? ''), (string) ($arquivo['regulamento_nome'] ?? 'regulamento.pdf'));
    }

    private function entregar(string $caminho, string $nome): void
    {
        if ($caminho === '' || !is_file($caminho)) {
            http_response_code(404);
            echo 'Regulamento não encontrado.';
            return;
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . basename($nome) . '"');
        header('Content-Length: ' . (string) filesize($caminho));
        readfile($caminho);
        exit;
    }

    private function removerAntigo(string $caminho): void
    {
        $base = realpath(dirname(__DIR__, 2) . '/storage/regulamentos');
        $alvo = realpath($caminho);
        if ($base !== false && $alvo !== false && str_starts_with($alvo, $base . DIRECTORY_SEPARATOR)) {
            @unlink($alvo);
        }
    }
}
