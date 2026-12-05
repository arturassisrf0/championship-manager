<?php

declare(strict_types=1);

namespace App\Models;

use PDO;
use RuntimeException;
use Throwable;
use UnexpectedValueException;

final class CampeonatoAssistenteModel
{
    private const LIMITE_HISTORICO = 20;

    public function __construct(private PDO $pdo)
    {
    }

    public function criar(int $idUsuario, array $configuracao, string $mensagemInicial): int
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO tb_assistente_conversas (id_usuario, configuracao)
                 VALUES (:id_usuario, CAST(:configuracao AS JSONB))
                 RETURNING id"
            );
            $stmt->execute([
                ':id_usuario' => $idUsuario,
                ':configuracao' => json_encode(
                    $configuracao,
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                ),
            ]);
            $idConversa = (int) $stmt->fetchColumn();

            $this->inserirMensagem($idConversa, 'ASSISTENTE', $mensagemInicial);
            $this->pdo->commit();

            return $idConversa;
        } catch (Throwable $erro) {
            $this->reverterTransacao();
            throw $erro;
        }
    }

    public function buscarPorIdEUsuario(int $idConversa, int $idUsuario): array|false
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, titulo, configuracao, status, versao
             FROM tb_assistente_conversas
             WHERE id = :id AND id_usuario = :id_usuario'
        );
        $stmt->execute([
            ':id' => $idConversa,
            ':id_usuario' => $idUsuario,
        ]);
        $conversa = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($conversa === false) {
            return false;
        }

        $conversa['configuracao'] = $this->decodificarConfiguracao($conversa['configuracao']);
        $conversa['versao'] = (int) $conversa['versao'];

        return $conversa;
    }

    public function listarRecentes(int $idUsuario): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, titulo, status, atualizada_em
             FROM tb_assistente_conversas
             WHERE id_usuario = :id_usuario
             ORDER BY atualizada_em DESC, id DESC
             LIMIT 12'
        );
        $stmt->execute([':id_usuario' => $idUsuario]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarMensagens(int $idConversa, int $idUsuario): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT mensagem.autor, mensagem.conteudo
             FROM (
                 SELECT m.id, m.autor, m.conteudo
                 FROM tb_assistente_mensagens m
                 INNER JOIN tb_assistente_conversas c ON c.id = m.id_conversa
                 WHERE c.id = :id_conversa AND c.id_usuario = :id_usuario
                 ORDER BY m.id DESC
                 LIMIT ' . self::LIMITE_HISTORICO . '
             ) AS mensagem
             ORDER BY mensagem.id ASC'
        );
        $stmt->execute([
            ':id_conversa' => $idConversa,
            ':id_usuario' => $idUsuario,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function salvarInteracao(
        int $idConversa,
        int $idUsuario,
        int $versaoEsperada,
        string $mensagemUsuario,
        string $mensagemAssistente,
        array $configuracao,
        bool $prontaParaRevisao
    ): void {
        $this->pdo->beginTransaction();

        try {
            $versaoAtual = $this->buscarVersaoBloqueada($idConversa, $idUsuario);
            $this->validarVersao($versaoAtual, $versaoEsperada);
            $this->atualizarConversa(
                $idConversa,
                $idUsuario,
                $versaoEsperada,
                $mensagemUsuario,
                $configuracao,
                $prontaParaRevisao
            );
            $this->inserirMensagem($idConversa, 'USUARIO', $mensagemUsuario);
            $this->inserirMensagem($idConversa, 'ASSISTENTE', $mensagemAssistente);
            $this->pdo->commit();
        } catch (Throwable $erro) {
            $this->reverterTransacao();
            throw $erro;
        }
    }

    private function buscarVersaoBloqueada(int $idConversa, int $idUsuario): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT versao
             FROM tb_assistente_conversas
             WHERE id = :id AND id_usuario = :id_usuario
             FOR UPDATE'
        );
        $stmt->execute([
            ':id' => $idConversa,
            ':id_usuario' => $idUsuario,
        ]);
        $versao = $stmt->fetchColumn();

        if ($versao === false) {
            throw new RuntimeException('A conversa não foi encontrada.');
        }

        return (int) $versao;
    }

    private function validarVersao(int $versaoAtual, int $versaoEsperada): void
    {
        if ($versaoAtual !== $versaoEsperada) {
            throw new RuntimeException(
                'Esta conversa foi atualizada em outra janela. Atualize a página antes de continuar.'
            );
        }
    }

    private function atualizarConversa(
        int $idConversa,
        int $idUsuario,
        int $versao,
        string $titulo,
        array $configuracao,
        bool $prontaParaRevisao
    ): void {
        $stmt = $this->pdo->prepare(
            "UPDATE tb_assistente_conversas
             SET titulo = CASE WHEN versao = 0 THEN :titulo ELSE titulo END,
                 configuracao = CAST(:configuracao AS JSONB),
                 status = :status,
                 versao = versao + 1,
                 atualizada_em = CURRENT_TIMESTAMP
             WHERE id = :id AND id_usuario = :id_usuario AND versao = :versao"
        );
        $stmt->execute([
            ':titulo' => mb_substr(trim($titulo), 0, 255, 'UTF-8'),
            ':configuracao' => json_encode(
                $configuracao,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ),
            ':status' => $prontaParaRevisao ? 'PRONTO_REVISAO' : 'COLETANDO',
            ':id' => $idConversa,
            ':id_usuario' => $idUsuario,
            ':versao' => $versao,
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Não foi possível atualizar a conversa. Atualize a página.');
        }
    }

    private function inserirMensagem(int $idConversa, string $autor, string $conteudo): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tb_assistente_mensagens (id_conversa, autor, conteudo)
             VALUES (:id_conversa, :autor, :conteudo)'
        );
        $stmt->execute([
            ':id_conversa' => $idConversa,
            ':autor' => $autor,
            ':conteudo' => $conteudo,
        ]);
    }

    private function decodificarConfiguracao(mixed $configuracao): array
    {
        if (!is_string($configuracao)) {
            throw new UnexpectedValueException('A configuração salva da conversa é inválida.');
        }

        $dados = json_decode($configuracao);
        if (!$dados instanceof \stdClass) {
            throw new UnexpectedValueException('A configuração salva da conversa é inválida.');
        }

        return get_object_vars($dados);
    }

    private function reverterTransacao(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }
}
