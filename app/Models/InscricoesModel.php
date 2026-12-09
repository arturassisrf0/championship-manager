<?php

namespace App\Models;

use App\Domain\StatusInscricao;
use PDO;
use PDOException;

final class InscricoesModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function buscarPorResponsavel(int $idCampeonato, int $idResponsavel): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT i.*, c.nome AS nome_campeonato, c.valor_inscricao
                 FROM tb_inscricoes i
                 JOIN tb_campeonatos c ON c.id = i.id_campeonato
                 WHERE i.id_campeonato = :campeonato AND i.id_responsavel = :responsavel'
            );
            $stmt->execute([':campeonato' => $idCampeonato, ':responsavel' => $idResponsavel]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao buscar inscrição: ' . $e->getMessage());
            return false;
        }
    }

    public function criarOuBuscar(int $idCampeonato, int $idResponsavel): array|false
    {
        $existente = $this->buscarPorResponsavel($idCampeonato, $idResponsavel);
        if (is_array($existente)) {
            return $existente;
        }
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO tb_inscricoes (id_campeonato, id_responsavel, nome_time)
                 VALUES (:campeonato, :responsavel, '')
                 ON CONFLICT (id_campeonato, id_responsavel) DO NOTHING
                 RETURNING *"
            );
            $stmt->execute([':campeonato' => $idCampeonato, ':responsavel' => $idResponsavel]);
            $inscricao = $stmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($inscricao)) {
                return $this->buscarPorResponsavel($idCampeonato, $idResponsavel);
            }
            return false;
        } catch (PDOException $e) {
            error_log('Erro ao iniciar inscrição: ' . $e->getMessage());
            return false;
        }
    }

    public function salvarRascunho(int $idInscricao, int $idResponsavel, string $nomeTime, string $imagemTime, array $atletas, bool $consentimento): bool
    {
        if ($nomeTime === '' || $atletas === [] || !$consentimento) {
            return false;
        }
        try {
            $this->pdo->beginTransaction();
            $lock = $this->pdo->prepare(
                "SELECT status FROM tb_inscricoes
                 WHERE id = :inscricao AND id_responsavel = :responsavel
                 FOR UPDATE"
            );
            $lock->execute([':inscricao' => $idInscricao, ':responsavel' => $idResponsavel]);
            $status = $lock->fetchColumn();
            if (!is_string($status) || $status === StatusInscricao::CONFIRMADA) {
                $this->pdo->rollBack();
                return false;
            }
            $update = $this->pdo->prepare(
                'UPDATE tb_inscricoes
                 SET nome_time = :nome, imagem_time = :imagem,
                     consentimento_lgpd = :consentimento,
                     status = CASE WHEN status = \'RECUSADA\' THEN \'RASCUNHO\' ELSE status END,
                     motivo_recusa = NULL, atualizado_em = NOW()
                 WHERE id = :inscricao AND id_responsavel = :responsavel'
            );
            $update->execute([
                ':nome' => $nomeTime,
                ':imagem' => $imagemTime,
                ':consentimento' => $consentimento,
                ':inscricao' => $idInscricao,
                ':responsavel' => $idResponsavel,
            ]);
            $this->pdo->prepare('DELETE FROM tb_inscricao_atletas WHERE id_inscricao = :inscricao')
                ->execute([':inscricao' => $idInscricao]);
            $atleta = $this->pdo->prepare(
                'INSERT INTO tb_inscricao_atletas (id_inscricao, nome, numero, posicao, cpf, data_nascimento)
                 VALUES (:inscricao, :nome, :numero, :posicao, :cpf, :data_nascimento)'
            );
            foreach ($atletas as $item) {
                $atleta->execute([
                    ':inscricao' => $idInscricao,
                    ':nome' => $item['nome'],
                    ':numero' => $item['numero'],
                    ':posicao' => $item['posicao'],
                    ':cpf' => $item['cpf'],
                    ':data_nascimento' => $item['data_nascimento'],
                ]);
            }
            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Erro ao salvar inscrição: ' . $e->getMessage());
            return false;
        }
    }

    public function listarAtletas(int $idInscricao): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, nome, numero, posicao, cpf, data_nascimento,
                        excecao_sub, justificativa_excecao
                 FROM tb_inscricao_atletas
                 WHERE id_inscricao = :inscricao
                 ORDER BY numero'
            );
            $stmt->execute([':inscricao' => $idInscricao]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar atletas da inscrição: ' . $e->getMessage());
            return false;
        }
    }

    public function enviar(int $idInscricao, int $idResponsavel, bool $temPagamento, ?string $comprovanteNome, ?string $comprovanteCaminho, ?float $valorPago): bool
    {
        try {
            $inscricao = $this->buscarPorResponsavelId($idInscricao, $idResponsavel);
            if (!is_array($inscricao) || $inscricao['nome_time'] === '') {
                return false;
            }
            $atletas = $this->listarAtletas($idInscricao);
            if (!is_array($atletas) || $atletas === []) {
                return false;
            }
            $proximo = $temPagamento ? StatusInscricao::PAGAMENTO_ENVIADO : StatusInscricao::ENVIADA;
            if (!StatusInscricao::podeTransitar($inscricao['status'], $proximo)) {
                return false;
            }
            $stmt = $this->pdo->prepare(
                'UPDATE tb_inscricoes
                 SET status = :status, comprovante_nome = :comprovante_nome,
                     comprovante_caminho = :comprovante_caminho,
                     valor_pago = :valor_pago, atualizado_em = NOW()
                 WHERE id = :inscricao AND id_responsavel = :responsavel'
            );
            $stmt->execute([
                ':status' => $proximo,
                ':comprovante_nome' => $comprovanteNome,
                ':comprovante_caminho' => $comprovanteCaminho,
                ':valor_pago' => $valorPago,
                ':inscricao' => $idInscricao,
                ':responsavel' => $idResponsavel,
            ]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao enviar inscrição: ' . $e->getMessage());
            return false;
        }
    }

    public function listarPorCampeonato(int $idCampeonato, ?string $status = null): array|false
    {
        try {
            $sql = 'SELECT i.*, u.nome AS responsavel_nome, u.email AS responsavel_email
                    FROM tb_inscricoes i
                    JOIN tb_usuarios u ON u.id = i.id_responsavel
                    WHERE i.id_campeonato = :campeonato';
            $params = [':campeonato' => $idCampeonato];
            if ($status !== null && $status !== '') {
                $sql .= ' AND i.status = :status';
                $params[':status'] = $status;
            }
            $sql .= ' ORDER BY i.atualizado_em DESC';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar inscrições: ' . $e->getMessage());
            return false;
        }
    }

    public function buscarPorIdDoOrganizador(int $idInscricao, int $idOrganizador): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT i.*, c.valor_inscricao, c.nome AS nome_campeonato,
                        u.nome AS responsavel_nome, u.email AS responsavel_email
                 FROM tb_inscricoes i
                 JOIN tb_campeonatos c ON c.id = i.id_campeonato
                 JOIN tb_usuarios u ON u.id = i.id_responsavel
                 WHERE i.id = :inscricao AND c.id_organizador = :organizador'
            );
            $stmt->execute([':inscricao' => $idInscricao, ':organizador' => $idOrganizador]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao buscar inscrição do organizador: ' . $e->getMessage());
            return false;
        }
    }

    public function confirmar(int $idInscricao, int $idOrganizador): bool
    {
        try {
            $this->pdo->beginTransaction();
            $stmtInscricao = $this->pdo->prepare(
                'SELECT i.*, c.valor_inscricao, c.nome AS nome_campeonato
                 FROM tb_inscricoes i
                 JOIN tb_campeonatos c ON c.id = i.id_campeonato
                 WHERE i.id = :inscricao AND c.id_organizador = :organizador
                 FOR UPDATE OF i'
            );
            $stmtInscricao->execute([
                ':inscricao' => $idInscricao,
                ':organizador' => $idOrganizador,
            ]);
            $inscricao = $stmtInscricao->fetch(PDO::FETCH_ASSOC);
            if (!is_array($inscricao)) {
                $this->pdo->rollBack();
                return false;
            }
            if (!StatusInscricao::podeConfirmar(
                (string) $inscricao['status'],
                (float) $inscricao['valor_inscricao'],
                !empty($inscricao['comprovante_caminho'])
            )) {
                $this->pdo->rollBack();
                return false;
            }
            $atletas = $this->listarAtletas($idInscricao);
            if (!is_array($atletas) || $atletas === []) {
                $this->pdo->rollBack();
                return false;
            }
            $time = $this->pdo->prepare(
                'INSERT INTO tb_times (id_campeonato, nome, imagem_url)
                 VALUES (:campeonato, :nome, :imagem)
                 RETURNING id'
            );
            $time->execute([
                ':campeonato' => $inscricao['id_campeonato'],
                ':nome' => $inscricao['nome_time'],
                ':imagem' => $inscricao['imagem_time'],
            ]);
            $idTime = (int) $time->fetchColumn();
            $atleta = $this->pdo->prepare(
                'INSERT INTO tb_atletas (nome, cpf, data_nascimento, excecao_sub, justificativa_excecao)
                 VALUES (:nome, :cpf, :data_nascimento, :excecao_sub, :justificativa)
                 RETURNING id'
            );
            $vinculo = $this->pdo->prepare(
                'INSERT INTO tb_time_atletas (id_time, id_atleta, numero, posicao)
                 VALUES (:time, :atleta, :numero, :posicao)'
            );
            foreach ($atletas as $item) {
                $atleta->execute([
                    ':nome' => $item['nome'],
                    ':cpf' => $item['cpf'],
                    ':data_nascimento' => $item['data_nascimento'],
                    ':excecao_sub' => (bool) $item['excecao_sub'],
                    ':justificativa' => $item['justificativa_excecao'],
                ]);
                $idAtleta = (int) $atleta->fetchColumn();
                $vinculo->execute([
                    ':time' => $idTime,
                    ':atleta' => $idAtleta,
                    ':numero' => $item['numero'],
                    ':posicao' => $item['posicao'],
                ]);
            }
            $update = $this->pdo->prepare(
                'UPDATE tb_inscricoes
                 SET status = :confirmada, id_time_confirmado = :time, atualizado_em = NOW()
                 WHERE id = :inscricao AND status = :status_enviada'
            );
            $update->execute([
                ':confirmada' => StatusInscricao::CONFIRMADA,
                ':time' => $idTime,
                ':inscricao' => $idInscricao,
                ':status_enviada' => $inscricao['status'],
            ]);
            if ($update->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }
            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Erro ao confirmar inscrição: ' . $e->getMessage());
            return false;
        }
    }

    public function recusar(int $idInscricao, int $idOrganizador, string $motivo): bool
    {
        if ($motivo === '') {
            return false;
        }
        try {
            $inscricao = $this->buscarPorIdDoOrganizador($idInscricao, $idOrganizador);
            if (!is_array($inscricao) || !StatusInscricao::podeTransitar(
                (string) $inscricao['status'],
                StatusInscricao::RECUSADA
            )) {
                return false;
            }
            $stmt = $this->pdo->prepare(
                'UPDATE tb_inscricoes
                 SET status = :recusada, motivo_recusa = :motivo, atualizado_em = NOW()
                 WHERE id = :inscricao'
            );
            $stmt->execute([
                ':recusada' => StatusInscricao::RECUSADA,
                ':motivo' => $motivo,
                ':inscricao' => $idInscricao,
            ]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao recusar inscrição: ' . $e->getMessage());
            return false;
        }
    }

    public function listarConfirmadasDaEquipe(int $idResponsavel): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT i.*, c.nome AS nome_campeonato, c.status AS status_campeonato
                 FROM tb_inscricoes i
                 JOIN tb_campeonatos c ON c.id = i.id_campeonato
                 WHERE i.id_responsavel = :responsavel
                   AND i.status = :confirmada
                 ORDER BY c.data_inicio DESC'
            );
            $stmt->execute([
                ':responsavel' => $idResponsavel,
                ':confirmada' => StatusInscricao::CONFIRMADA,
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar campeonatos da equipe: ' . $e->getMessage());
            return false;
        }
    }

    public function cpfExisteNoCampeonato(int $idCampeonato, string $cpf, ?int $idInscricaoIgnorada = null): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT 1
                 FROM tb_atletas a
                 JOIN tb_time_atletas ta ON ta.id_atleta = a.id
                 JOIN tb_times t ON t.id = ta.id_time
                 WHERE t.id_campeonato = :campeonato AND a.cpf = :cpf
                 LIMIT 1'
            );
            $stmt->execute([':campeonato' => $idCampeonato, ':cpf' => $cpf]);
            if ($stmt->fetchColumn() !== false) {
                return true;
            }
            $sql = 'SELECT 1
                    FROM tb_inscricao_atletas ia
                    JOIN tb_inscricoes i ON i.id = ia.id_inscricao
                    WHERE i.id_campeonato = :campeonato AND ia.cpf = :cpf';
            $params = [':campeonato' => $idCampeonato, ':cpf' => $cpf];
            if ($idInscricaoIgnorada !== null) {
                $sql .= ' AND i.id <> :inscricao';
                $params[':inscricao'] = $idInscricaoIgnorada;
            }
            $sql .= ' LIMIT 1';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Erro ao verificar CPF no campeonato: ' . $e->getMessage());
            return true;
        }
    }

    public function aprovarExcecao(int $idInscricao, int $idOrganizador, int $idAtletaInscricao, string $justificativa): bool
    {
        if ($justificativa === '') {
            return false;
        }
        try {
            $inscricao = $this->buscarPorIdDoOrganizador($idInscricao, $idOrganizador);
            if (!is_array($inscricao)) {
                return false;
            }
            $stmt = $this->pdo->prepare(
                'UPDATE tb_inscricao_atletas ia
                 SET excecao_sub = TRUE, justificativa_excecao = :justificativa
                 FROM tb_inscricoes i
                 WHERE ia.id_inscricao = i.id
                   AND ia.id = :atleta
                   AND i.id = :inscricao'
            );
            $stmt->execute([
                ':justificativa' => $justificativa,
                ':atleta' => $idAtletaInscricao,
                ':inscricao' => $idInscricao,
            ]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao aprovar exceção da categoria: ' . $e->getMessage());
            return false;
        }
    }

    private function buscarPorResponsavelId(int $idInscricao, int $idResponsavel): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT i.*, c.valor_inscricao
                 FROM tb_inscricoes i
                 JOIN tb_campeonatos c ON c.id = i.id_campeonato
                 WHERE i.id = :inscricao AND i.id_responsavel = :responsavel'
            );
            $stmt->execute([':inscricao' => $idInscricao, ':responsavel' => $idResponsavel]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao buscar inscrição por responsável: ' . $e->getMessage());
            return false;
        }
    }
}
