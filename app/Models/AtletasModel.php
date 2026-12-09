<?php

namespace App\Models;

use App\Domain\Cpf;
use App\Domain\CategoriaSub;
use PDO;
use PDOException;

final class AtletasModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listarPorTime(int $idTime): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT a.id, a.nome, a.cpf, a.data_nascimento, a.excecao_sub, a.justificativa_excecao, ta.numero, ta.posicao
                 FROM tb_atletas a
                 JOIN tb_time_atletas ta ON ta.id_atleta = a.id
                 WHERE ta.id_time = :time
                 ORDER BY ta.numero NULLS LAST, a.nome'
            );
            $stmt->execute([':time' => $idTime]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar atletas do time: ' . $e->getMessage());
            return false;
        }
    }

    public function buscarPorId(int $idAtleta): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, nome, cpf, data_nascimento, excecao_sub, justificativa_excecao
                 FROM tb_atletas
                 WHERE id = :id'
            );
            $stmt->execute([':id' => $idAtleta]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao buscar atleta: ' . $e->getMessage());
            return false;
        }
    }

    public function criar(string $nome, ?string $cpf, ?string $dataNascimento, bool $excecaoSub = false, ?string $justificativa = null): int|false
    {
        if ($cpf !== null && !Cpf::valida($cpf)) {
            error_log('CPF inválido ao criar atleta: ' . $cpf);
            return false;
        }

        if ($dataNascimento === null || $dataNascimento === '') {
            error_log('Data de nascimento é obrigatória');
            return false;
        }

        if ($excecaoSub && ($justificativa === null || $justificativa === '')) {
            error_log('Justificativa obrigatória para exceção de categoria sub');
            return false;
        }

        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO tb_atletas (nome, cpf, data_nascimento, excecao_sub, justificativa_excecao)
                 VALUES (:nome, :cpf, :data_nascimento, :excecao_sub, :justificativa)
                 RETURNING id'
            );
            $stmt->execute([
                ':nome' => $nome,
                ':cpf' => $cpf,
                ':data_nascimento' => $dataNascimento,
                ':excecao_sub' => $excecaoSub ? 1 : 0,
                ':justificativa' => $justificativa,
            ]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Erro ao criar atleta: ' . $e->getMessage());
            return false;
        }
    }

    public function atualizar(int $idAtleta, string $nome, ?string $cpf, ?string $dataNascimento, bool $excecaoSub = false, ?string $justificativa = null): bool
    {
        if ($cpf !== null && !Cpf::valida($cpf)) {
            error_log('CPF inválido ao atualizar atleta: ' . $cpf);
            return false;
        }

        if ($dataNascimento === null || $dataNascimento === '') {
            error_log('Data de nascimento é obrigatória');
            return false;
        }

        if ($excecaoSub && ($justificativa === null || $justificativa === '')) {
            error_log('Justificativa obrigatória para exceção de categoria sub');
            return false;
        }

        try {
            $stmt = $this->pdo->prepare(
                'UPDATE tb_atletas
                 SET nome = :nome, cpf = :cpf, data_nascimento = :data_nascimento, excecao_sub = :excecao_sub, justificativa_excecao = :justificativa
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $idAtleta,
                ':nome' => $nome,
                ':cpf' => $cpf,
                ':data_nascimento' => $dataNascimento,
                ':excecao_sub' => $excecaoSub ? 1 : 0,
                ':justificativa' => $justificativa,
            ]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao atualizar atleta: ' . $e->getMessage());
            return false;
        }
    }

    public function excluir(int $idAtleta): bool
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM tb_atletas WHERE id = :id');
            $stmt->execute([':id' => $idAtleta]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao excluir atleta: ' . $e->getMessage());
            return false;
        }
    }

    public function vincularAoTime(int $idTime, int $idAtleta, ?int $numero, string $posicao): bool
    {
        if ($numero !== null && ($numero < 1 || $numero > 99)) {
            error_log('Número de camisa inválido: ' . $numero);
            return false;
        }

        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO tb_time_atletas (id_time, id_atleta, numero, posicao)
                 VALUES (:time, :atleta, :numero, :posicao)
                 ON CONFLICT (id_time, id_atleta) DO UPDATE SET numero = :numero, posicao = :posicao'
            );
            $stmt->execute([
                ':time' => $idTime,
                ':atleta' => $idAtleta,
                ':numero' => $numero,
                ':posicao' => $posicao,
            ]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('Erro ao vincular atleta ao time: ' . $e->getMessage());
            return false;
        }
    }

    public function desvincularDoTime(int $idTime, int $idAtleta): bool
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM tb_time_atletas WHERE id_time = :time AND id_atleta = :atleta');
            $stmt->execute([':time' => $idTime, ':atleta' => $idAtleta]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao desvincular atleta do time: ' . $e->getMessage());
            return false;
        }
    }

    public function cpfExisteNoTime(int $idTime, string $cpf, ?int $idAtletaIgnorado = null): bool
    {
        try {
            $sql = 'SELECT 1
                    FROM tb_atletas a
                    JOIN tb_time_atletas ta ON ta.id_atleta = a.id
                    WHERE ta.id_time = :time AND a.cpf = :cpf';
            $params = [':time' => $idTime, ':cpf' => $cpf];
            if ($idAtletaIgnorado !== null) {
                $sql .= ' AND a.id <> :atleta';
                $params[':atleta'] = $idAtletaIgnorado;
            }
            $sql .= ' LIMIT 1';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Erro ao verificar CPF no time: ' . $e->getMessage());
            return true;
        }
    }

    public function validarIdadeCategoria(int $idCampeonato, string $dataNascimento, string $categoria): array
    {
        try {
            $stmt = $this->pdo->prepare('SELECT data_inicio FROM tb_campeonatos WHERE id = :id');
            $stmt->execute([':id' => $idCampeonato]);
            $dataInicio = $stmt->fetchColumn();
            if (!$dataInicio) {
                return ['valido' => false, 'mensagem' => 'Campeonato não encontrado'];
            }

            $nascimento = new \DateTimeImmutable($dataNascimento);
            $referencia = new \DateTimeImmutable($dataInicio);
            $idade = CategoriaSub::idadeEmAnos($nascimento, $referencia);
            $valido = CategoriaSub::idadeValida($categoria, $idade);

            return [
                'valido' => $valido,
                'idade' => $idade,
                'categoria' => $categoria,
                'referencia' => $dataInicio,
            ];
        } catch (\Exception $e) {
            error_log('Erro ao validar idade para categoria: ' . $e->getMessage());
            return ['valido' => false, 'mensagem' => 'Erro ao validar idade'];
        }
    }

    public function buscarPorCpf(string $cpf): array|false
    {
        if (!Cpf::valida($cpf)) {
            return false;
        }
        try {
            $stmt = $this->pdo->prepare('SELECT id, nome, cpf, data_nascimento, excecao_sub, justificativa_excecao FROM tb_atletas WHERE cpf = :cpf');
            $stmt->execute([':cpf' => $cpf]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao buscar atleta por CPF: ' . $e->getMessage());
            return false;
        }
    }

    public function anonimizarDados(int $idAtleta): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE tb_atletas
                 SET cpf = NULL, data_nascimento = NULL, excecao_sub = FALSE, justificativa_excecao = NULL
                 WHERE id = :id'
            );
            $stmt->execute([':id' => $idAtleta]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao anonimizar dados do atleta: ' . $e->getMessage());
            return false;
        }
    }
}