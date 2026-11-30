<?php

namespace App\Models;

use PDO;
use PDOException;

final class LocaisModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listar(int $idCampeonato): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, id_campeonato, nome, endereco, ordem
                 FROM tb_campeonato_locais
                 WHERE id_campeonato = :campeonato
                 ORDER BY ordem, id'
            );
            $stmt->execute([':campeonato' => $idCampeonato]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar locais: ' . $e->getMessage());
            return false;
        }
    }

    public function pertence(int $idLocal, int $idCampeonato): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT 1 FROM tb_campeonato_locais
                 WHERE id = :local AND id_campeonato = :campeonato'
            );
            $stmt->execute([':local' => $idLocal, ':campeonato' => $idCampeonato]);
            return (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Erro ao conferir local: ' . $e->getMessage());
            return false;
        }
    }

    public function criar(int $idCampeonato, string $nome, string $endereco, int $ordem): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO tb_campeonato_locais (id_campeonato, nome, endereco, ordem)
                 VALUES (:campeonato, :nome, :endereco, :ordem)'
            );
            $stmt->execute([
                ':campeonato' => $idCampeonato,
                ':nome' => $nome,
                ':endereco' => $endereco,
                ':ordem' => $ordem,
            ]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao criar local: ' . $e->getMessage());
            return false;
        }
    }

    public function atualizar(int $idLocal, int $idCampeonato, string $nome, string $endereco, int $ordem): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE tb_campeonato_locais
                 SET nome = :nome, endereco = :endereco, ordem = :ordem
                 WHERE id = :local AND id_campeonato = :campeonato'
            );
            $stmt->execute([
                ':nome' => $nome,
                ':endereco' => $endereco,
                ':ordem' => $ordem,
                ':local' => $idLocal,
                ':campeonato' => $idCampeonato,
            ]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao atualizar local: ' . $e->getMessage());
            return false;
        }
    }

    public function remover(int $idLocal, int $idCampeonato): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'DELETE FROM tb_campeonato_locais
                 WHERE id = :local AND id_campeonato = :campeonato'
            );
            $stmt->execute([':local' => $idLocal, ':campeonato' => $idCampeonato]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao remover local: ' . $e->getMessage());
            return false;
        }
    }
}
