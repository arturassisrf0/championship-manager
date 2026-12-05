<?php

namespace App\Models;

use PDO;
use PDOException;

class TimesModel
{
    public function buscarAtletaNoTime(int $idAtleta, int $idTime): bool
    {
        global $pdo;
        try {
            $stmt = $pdo->prepare(
                'SELECT 1 FROM tb_time_atletas
                 WHERE id_atleta = :atleta AND id_time = :time'
            );
            $stmt->execute([':atleta' => $idAtleta, ':time' => $idTime]);
            return (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Erro ao verificar atleta do time: ' . $e->getMessage());
            return false;
        }
    }
    public function aprovarExcecao(int $idTime, int $idAtleta, int $idCampeonato, string $justificativa): bool
    {
        global $pdo;
        if ($justificativa === '') {
            return false;
        }
        try {
            $stmt = $pdo->prepare(
                'UPDATE tb_atletas a
                 SET excecao_sub = TRUE, justificativa_excecao = :justificativa
                 FROM tb_time_atletas ta
                 JOIN tb_times t ON t.id = ta.id_time
                 WHERE ta.id_atleta = a.id
                   AND ta.id_time = :time
                   AND a.id = :atleta
                   AND t.id_campeonato = :campeonato'
            );
            $stmt->execute([
                ':justificativa' => $justificativa,
                ':time' => $idTime,
                ':atleta' => $idAtleta,
                ':campeonato' => $idCampeonato,
            ]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao aprovar exceção do atleta: ' . $e->getMessage());
            return false;
        }
    }
    public function cpfExisteNoCampeonato(int $idCampeonato, string $cpf, ?int $idAtletaIgnorado = null): bool
    {
        global $pdo;
        try {
            $sql = 'SELECT EXISTS (
                        SELECT 1
                        FROM tb_atletas a
                        JOIN tb_time_atletas ta ON ta.id_atleta = a.id
                        JOIN tb_times t ON t.id = ta.id_time
                        WHERE t.id_campeonato = :campeonato AND a.cpf = :cpf';
            $params = [':campeonato' => $idCampeonato, ':cpf' => $cpf];
            if ($idAtletaIgnorado !== null) {
                $sql .= ' AND a.id <> :atleta';
                $params[':atleta'] = $idAtletaIgnorado;
            }
            $sql .= ')';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Erro ao verificar CPF no campeonato: ' . $e->getMessage());
            return true;
        }
    }
    public function adicionarAtleta(int $idTime, string $nome, ?int $numero, string $posicao, string $cpf, string $dataNascimento): bool
    {
        global $pdo;
        try {
            $pdo->beginTransaction();
            $time = $pdo->prepare('SELECT id FROM tb_times WHERE id = :time FOR UPDATE');
            $time->execute([':time' => $idTime]);
            if ($time->fetchColumn() === false) {
                $pdo->rollBack();
                return false;
            }

            $atleta = $pdo->prepare('INSERT INTO tb_atletas (nome, cpf, data_nascimento) VALUES (:nome, :cpf, :data_nascimento) RETURNING id');
            $atleta->execute([':nome' => $nome, ':cpf' => $cpf, ':data_nascimento' => $dataNascimento]);
            $idAtleta = (int) $atleta->fetchColumn();

            $vinculo = $pdo->prepare(
                'INSERT INTO tb_time_atletas (id_time, id_atleta, numero, posicao)
                 VALUES (:time, :atleta, :numero, :posicao)'
            );
            $vinculo->execute([
                ':time' => $idTime,
                ':atleta' => $idAtleta,
                ':numero' => $numero,
                ':posicao' => $posicao,
            ]);

            $pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Erro ao adicionar atleta ao time: ' . $e->getMessage());
            return false;
        }
    }

    public function atualizarAtleta(int $idTime, int $idAtleta, string $nome, ?int $numero, string $posicao, string $cpf, string $dataNascimento): bool
    {
        global $pdo;
        try {
            $pdo->beginTransaction();
            $stmt=$pdo->prepare('UPDATE tb_atletas a SET nome=:nome,cpf=:cpf,data_nascimento=:data_nascimento FROM tb_time_atletas ta WHERE ta.id_atleta=a.id AND ta.id_time=:time AND a.id=:atleta');
            $stmt->execute([':nome'=>$nome, ':cpf'=>$cpf, ':data_nascimento'=>$dataNascimento, ':time'=>$idTime, ':atleta'=>$idAtleta]);
            if ($stmt->rowCount()!==1) { $pdo->rollBack(); return false; }
            $stmt=$pdo->prepare('UPDATE tb_time_atletas SET numero=:numero,posicao=:posicao WHERE id_time=:time AND id_atleta=:atleta');
            $stmt->execute([':numero'=>$numero,':posicao'=>$posicao,':time'=>$idTime,':atleta'=>$idAtleta]);
            $pdo->commit(); return true;
        } catch (PDOException $e) { if($pdo->inTransaction())$pdo->rollBack(); error_log('Erro ao editar atleta: '.$e->getMessage()); return false; }
    }

    public function excluirAtleta(int $idTime,int $idAtleta): bool
    {
        global $pdo;
        try {
            $pdo->beginTransaction();
            $check=$pdo->prepare('SELECT 1 FROM tb_time_atletas WHERE id_time=:time AND id_atleta=:atleta FOR UPDATE');
            $check->execute([':time'=>$idTime,':atleta'=>$idAtleta]);
            if (!$check->fetchColumn()) { $pdo->rollBack(); return false; }
            $eventos=$pdo->prepare('SELECT COUNT(*) FROM tb_eventos_partida WHERE id_atleta=:atleta');
            $eventos->execute([':atleta'=>$idAtleta]);
            if ((int)$eventos->fetchColumn()>0) { $pdo->rollBack(); return false; }
            $pdo->prepare('DELETE FROM tb_time_atletas WHERE id_time=:time AND id_atleta=:atleta')->execute([':time'=>$idTime,':atleta'=>$idAtleta]);
            $pdo->prepare('DELETE FROM tb_atletas WHERE id=:atleta')->execute([':atleta'=>$idAtleta]);
            $pdo->commit(); return true;
        } catch (PDOException $e) { if($pdo->inTransaction())$pdo->rollBack(); error_log('Erro ao excluir atleta: '.$e->getMessage()); return false; }
    }

    public function excluirTime(int $idTime,int $idCampeonato): bool
    {
        global $pdo;
        try {
            $pdo->beginTransaction();
            $jogos=$pdo->prepare('SELECT COUNT(*) FROM tb_partidas WHERE id_time_mandante=:mandante OR id_time_visitante=:visitante');
            $jogos->execute([':mandante'=>$idTime,':visitante'=>$idTime]);
            if ((int)$jogos->fetchColumn()>0) { $pdo->rollBack(); return false; }
            $ids=$pdo->prepare('SELECT id_atleta FROM tb_time_atletas WHERE id_time=:time'); $ids->execute([':time'=>$idTime]); $atletas=$ids->fetchAll(PDO::FETCH_COLUMN);
            $del=$pdo->prepare('DELETE FROM tb_times WHERE id=:time AND id_campeonato=:campeonato'); $del->execute([':time'=>$idTime,':campeonato'=>$idCampeonato]);
            if ($del->rowCount()!==1) { $pdo->rollBack(); return false; }
            foreach($atletas as $idAtleta) $pdo->prepare('DELETE FROM tb_atletas WHERE id=:id')->execute([':id'=>$idAtleta]);
            $pdo->commit(); return true;
        } catch (PDOException $e) { if($pdo->inTransaction())$pdo->rollBack(); error_log('Erro ao excluir time: '.$e->getMessage()); return false; }
    }

    public function atualizarIdentidade(int $idTime, int $idCampeonato, string $nome, string $imagemUrl): bool
    {
        global $pdo;
        try {
            $stmt = $pdo->prepare('UPDATE tb_times SET nome = :nome, imagem_url = :imagem WHERE id = :time AND id_campeonato = :campeonato');
            $stmt->execute([':nome'=>$nome, ':imagem'=>$imagemUrl, ':time'=>$idTime, ':campeonato'=>$idCampeonato]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao atualizar identidade do time: ' . $e->getMessage());
            return false;
        }
    }

    public function listarPorCampeonato(int $idCampeonato): array|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'SELECT id, nome, imagem_url, grupo FROM tb_times WHERE id_campeonato = :id_campeonato ORDER BY nome'
            );
            $stmt->execute([':id_campeonato' => $idCampeonato]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar times: ' . $e->getMessage());
            return false;
        }
    }

    public function listarAtletasPorTime(int $idTime): array|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'SELECT a.id, a.nome, ta.numero, ta.posicao, a.cpf, a.data_nascimento,
                        a.excecao_sub, a.justificativa_excecao
                 FROM tb_time_atletas ta
                 JOIN tb_atletas a ON a.id = ta.id_atleta
                 WHERE ta.id_time = :id_time
                 ORDER BY ta.numero'
            );
            $stmt->execute([':id_time' => $idTime]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar atletas do time: ' . $e->getMessage());
            return false;
        }
    }

    public function buscarPorIdNoCampeonato(int $idTime, int $idCampeonato): array|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'SELECT id, id_campeonato, nome, imagem_url FROM tb_times
                 WHERE id = :id_time AND id_campeonato = :id_campeonato'
            );
            $stmt->execute([':id_time' => $idTime, ':id_campeonato' => $idCampeonato]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao buscar time: ' . $e->getMessage());
            return false;
        }
    }

    public function registrarComAtletas(int $idCampeonato, string $nome, array $atletas, string $imagemUrl = ''): int|false
    {
        global $pdo;

        try {
            $pdo->beginTransaction();
            $idTime = $this->registrarComAtletasNaTransacao(
                $pdo,
                $idCampeonato,
                $nome,
                $atletas,
                $imagemUrl
            );
            $pdo->commit();

            return $idTime;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Erro ao registrar time e atletas: ' . $e->getMessage());
            return false;
        }
    }

    public function registrarComAtletasNaTransacao(
        PDO $pdo,
        int $idCampeonato,
        string $nome,
        array $atletas,
        string $imagemUrl = ''
    ): int {
        if (!$pdo->inTransaction()) {
            throw new \LogicException('A gravação de time requer uma transação ativa.');
        }

        $stmtTime = $pdo->prepare(
            'INSERT INTO tb_times (id_campeonato, nome, imagem_url)
             VALUES (:id_campeonato, :nome, :imagem_url) RETURNING id'
        );
        $stmtTime->execute([
            ':id_campeonato' => $idCampeonato,
            ':nome' => $nome,
            ':imagem_url' => $imagemUrl,
        ]);
        $idTime = (int) $stmtTime->fetchColumn();

        $this->inserirAtletasDoTime($pdo, $idTime, $atletas);

        return $idTime;
    }

    private function inserirAtletasDoTime(PDO $pdo, int $idTime, array $atletas): void
    {
        $stmtAtleta = $pdo->prepare(
            'INSERT INTO tb_atletas (nome, cpf, data_nascimento)
             VALUES (:nome, :cpf, :data_nascimento) RETURNING id'
        );
        $stmtVinculo = $pdo->prepare(
            'INSERT INTO tb_time_atletas (id_time, id_atleta, numero, posicao)
             VALUES (:id_time, :id_atleta, :numero, :posicao)'
        );

        foreach ($atletas as $atleta) {
            $stmtAtleta->execute([
                ':nome' => $atleta['nome'],
                ':cpf' => $atleta['cpf'],
                ':data_nascimento' => $atleta['data_nascimento'],
            ]);
            $idAtleta = (int) $stmtAtleta->fetchColumn();

            $stmtVinculo->execute([
                ':id_time' => $idTime,
                ':id_atleta' => $idAtleta,
                ':numero' => $atleta['numero'],
                ':posicao' => $atleta['posicao'],
            ]);
        }
    }
}
