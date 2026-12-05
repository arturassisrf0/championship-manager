<?php

namespace App\Models;

use PDO;
use PDOException;

class CampeonatosModel
{
    public function __construct(private ?PDO $conexaoInjetada = null)
    {
    }

    public function finalizar(int $idCampeonato, int $idOrganizador): bool
    {
        global $pdo;
        try {
            $pdo->beginTransaction();
            $stmt=$pdo->prepare('SELECT formato,turnos FROM tb_campeonatos WHERE id=:id AND id_organizador=:organizador AND status=\'EM_ANDAMENTO\' FOR UPDATE');
            $stmt->execute([':id'=>$idCampeonato, ':organizador'=>$idOrganizador]);
            $campeonato=$stmt->fetch(PDO::FETCH_ASSOC);
            if (!$campeonato) { $pdo->rollBack(); return false; }
            $formato=$campeonato['formato'];
            $todosFinalizados=$pdo->prepare("SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id AND p.status <> 'FINALIZADA'");
            $todosFinalizados->execute([':id'=>$idCampeonato]);
            if ((int)$todosFinalizados->fetchColumn() !== 0) { $pdo->rollBack(); return false; }

            $completo=false;
            if ($formato === 'PONTOS_CORRIDOS') {
                $stmt=$pdo->prepare('SELECT COUNT(*) FROM tb_times WHERE id_campeonato=:id'); $stmt->execute([':id'=>$idCampeonato]);
                $quantidade=(int)$stmt->fetchColumn();
                $esperado=(int)($quantidade * ($quantidade-1) / 2 * (int)$campeonato['turnos']);
                $stmt=$pdo->prepare("SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id AND r.fase='PONTOS_CORRIDOS' AND p.status='FINALIZADA'"); $stmt->execute([':id'=>$idCampeonato]);
                $jogados=(int)$stmt->fetchColumn();
                $stmt=$pdo->prepare("SELECT COUNT(*) FROM tb_times a JOIN tb_times b ON b.id_campeonato=a.id_campeonato AND b.id>a.id WHERE a.id_campeonato=:id AND (SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id2 AND r.fase='PONTOS_CORRIDOS' AND ((p.id_time_mandante=a.id AND p.id_time_visitante=b.id) OR (p.id_time_mandante=b.id AND p.id_time_visitante=a.id)))<>:turnos");
                $stmt->execute([':id'=>$idCampeonato, ':id2'=>$idCampeonato, ':turnos'=>(int)$campeonato['turnos']]);
                $completo=$quantidade>=2 && $esperado===$jogados && (int)$stmt->fetchColumn()===0;
            } elseif (in_array($formato, ['FASE_GRUPOS','GRUPOS_MATA_MATA'], true)) {
                $stmt=$pdo->prepare("SELECT COALESCE(SUM(q.quantidade*(q.quantidade-1)/2),0) FROM (SELECT grupo,COUNT(*) AS quantidade FROM tb_times WHERE id_campeonato=:id AND grupo IS NOT NULL GROUP BY grupo) q");
                $stmt->execute([':id'=>$idCampeonato]);
                $esperado=(int)$stmt->fetchColumn()*(int)$campeonato['turnos'];
                $stmt=$pdo->prepare("SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id AND r.fase='GRUPOS' AND p.status='FINALIZADA'"); $stmt->execute([':id'=>$idCampeonato]);
                $jogados=(int)$stmt->fetchColumn();
                $stmt=$pdo->prepare("SELECT COUNT(*) FROM tb_times a JOIN tb_times b ON b.id_campeonato=a.id_campeonato AND b.id>a.id AND b.grupo=a.grupo WHERE a.id_campeonato=:id AND a.grupo IS NOT NULL AND (SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id2 AND r.fase='GRUPOS' AND ((p.id_time_mandante=a.id AND p.id_time_visitante=b.id) OR (p.id_time_mandante=b.id AND p.id_time_visitante=a.id)))<>:turnos");
                $stmt->execute([':id'=>$idCampeonato, ':id2'=>$idCampeonato, ':turnos'=>(int)$campeonato['turnos']]);
                $gruposCompletos=$esperado>0 && $esperado===$jogados && (int)$stmt->fetchColumn()===0;
                if ($formato === 'FASE_GRUPOS') $completo=$gruposCompletos;
                else {
                    $stmt=$pdo->prepare("SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id AND r.fase='MATA_MATA' AND r.etapa=(SELECT MAX(etapa) FROM tb_rodadas WHERE id_campeonato=:id2 AND fase='MATA_MATA')");
                    $stmt->execute([':id'=>$idCampeonato, ':id2'=>$idCampeonato]); $finales=(int)$stmt->fetchColumn();
                    $stmt=$pdo->prepare("SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id AND r.fase='MATA_MATA' AND r.etapa=(SELECT MAX(etapa) FROM tb_rodadas WHERE id_campeonato=:id2 AND fase='MATA_MATA') AND p.status='FINALIZADA' AND (p.id_time_vencedor IS NOT NULL OR p.gols_time_mandante<>p.gols_time_visitante)");
                    $stmt->execute([':id'=>$idCampeonato, ':id2'=>$idCampeonato]);
                    $completo=$gruposCompletos && $finales===1 && (int)$stmt->fetchColumn()===1;
                }
            } else {
                $stmt=$pdo->prepare("SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id AND r.fase='MATA_MATA' AND r.etapa=(SELECT MAX(etapa) FROM tb_rodadas WHERE id_campeonato=:id2 AND fase='MATA_MATA')");
                $stmt->execute([':id'=>$idCampeonato, ':id2'=>$idCampeonato]); $finales=(int)$stmt->fetchColumn();
                $stmt=$pdo->prepare("SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id AND r.fase='MATA_MATA' AND r.etapa=(SELECT MAX(etapa) FROM tb_rodadas WHERE id_campeonato=:id2 AND fase='MATA_MATA') AND p.status='FINALIZADA' AND (p.id_time_vencedor IS NOT NULL OR p.gols_time_mandante<>p.gols_time_visitante)");
                $stmt->execute([':id'=>$idCampeonato, ':id2'=>$idCampeonato]);
                $completo=$finales===1 && (int)$stmt->fetchColumn()===1;
            }
            if (!$completo) { $pdo->rollBack(); return false; }
            $atualizar=$pdo->prepare("UPDATE tb_campeonatos SET status='FINALIZADO' WHERE id=:id AND id_organizador=:organizador AND status='EM_ANDAMENTO'");
            $atualizar->execute([':id'=>$idCampeonato, ':organizador'=>$idOrganizador]);
            $ok=$atualizar->rowCount()===1;
            if ($ok) $pdo->commit(); else $pdo->rollBack();
            return $ok;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Erro ao finalizar campeonato: ' . $e->getMessage());
            return false;
        }
    }

    public function excluir(int $idCampeonato, int $idOrganizador): bool
    {
        global $pdo;
        try {
            $pdo->beginTransaction();
            $check=$pdo->prepare('SELECT id FROM tb_campeonatos WHERE id=:id AND id_organizador=:organizador FOR UPDATE');
            $check->execute([':id'=>$idCampeonato, ':organizador'=>$idOrganizador]);
            if (!$check->fetchColumn()) { $pdo->rollBack(); return false; }
            $pdo->prepare('DELETE FROM tb_eventos_partida WHERE id_partida IN (SELECT p.id FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id)')->execute([':id'=>$idCampeonato]);
            $pdo->prepare('DELETE FROM tb_partidas WHERE id_rodada IN (SELECT id FROM tb_rodadas WHERE id_campeonato=:id)')->execute([':id'=>$idCampeonato]);
            $pdo->prepare('DELETE FROM tb_rodadas WHERE id_campeonato=:id')->execute([':id'=>$idCampeonato]);
            $pdo->prepare('DELETE FROM tb_times WHERE id_campeonato=:id')->execute([':id'=>$idCampeonato]);
            $pdo->prepare('DELETE FROM tb_campeonatos WHERE id=:id AND id_organizador=:organizador')->execute([':id'=>$idCampeonato, ':organizador'=>$idOrganizador]);
            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Erro ao excluir campeonato: '.$e->getMessage());
            return false;
        }
    }

    public function proximasPartidasPorOrganizador(int $idOrganizador, int $limite = 5): array|false
    {
        global $pdo;
        try {
            $stmt=$pdo->prepare("SELECT p.id, p.data_hora, p.status, p.gols_time_mandante, p.gols_time_visitante,
                        c.id AS id_campeonato, c.nome AS nome_campeonato,
                        tm.nome AS time_mandante, tv.nome AS time_visitante
                 FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada
                 JOIN tb_campeonatos c ON c.id=r.id_campeonato
                 JOIN tb_times tm ON tm.id=p.id_time_mandante
                 JOIN tb_times tv ON tv.id=p.id_time_visitante
                 WHERE c.id_organizador=:organizador AND p.status IN ('AGENDADA','EM_ANDAMENTO')
                 ORDER BY CASE WHEN p.status='EM_ANDAMENTO' THEN 0 ELSE 1 END, p.data_hora
                 LIMIT :limite");
            $stmt->bindValue(':organizador',$idOrganizador,PDO::PARAM_INT);
            $stmt->bindValue(':limite',$limite,PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar próximas partidas: '.$e->getMessage());
            return false;
        }
    }

    public function atualizarIdentidade(int $idCampeonato, int $idOrganizador, string $nome, string $imagemUrl): bool
    {
        global $pdo;
        try {
            $stmt = $pdo->prepare('UPDATE tb_campeonatos SET nome = :nome, imagem_url = :imagem WHERE id = :id AND id_organizador = :organizador');
            $stmt->execute([':nome'=>$nome, ':imagem'=>$imagemUrl, ':id'=>$idCampeonato, ':organizador'=>$idOrganizador]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao atualizar identidade do campeonato: ' . $e->getMessage());
            return false;
        }
    }

    public function buscarPorTokenPublico(string $tokenHash): array|false
    {
        global $pdo;
        try {
            $stmt = $pdo->prepare('SELECT id, nome, data_inicio, data_fim, status, local, descricao, imagem_url, formato, turnos, quantidade_grupos, classificados_por_grupo, categoria, data_referencia, criterios_desempate, regulamento_nome, regulamento_caminho, disputa_terceiro_lugar, duracao_periodo_minutos, prorrogacao_permitida FROM tb_campeonatos WHERE token_publico_hash = :token');
            $stmt->execute([':token' => $tokenHash]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao consultar campeonato público: ' . $e->getMessage());
            return false;
        }
    }

    public function salvarTokenPublico(int $idCampeonato, int $idOrganizador, ?string $tokenHash): bool
    {
        global $pdo;
        try {
            $stmt = $pdo->prepare('UPDATE tb_campeonatos SET token_publico_hash = :token WHERE id = :id AND id_organizador = :organizador');
            $stmt->execute([':token' => $tokenHash, ':id' => $idCampeonato, ':organizador' => $idOrganizador]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao salvar link público: ' . $e->getMessage());
            return false;
        }
    }

    public function buscarPorIdEOrganizador(int $idCampeonato, int $idOrganizador): array|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'SELECT id, nome, data_inicio, data_fim, status, local, descricao, imagem_url, formato, turnos, quantidade_grupos, classificados_por_grupo, categoria, data_referencia, criterios_desempate, regulamento_nome, regulamento_caminho, token_inscricao_hash, inscricao_limite, valor_inscricao, disputa_terceiro_lugar, duracao_periodo_minutos, prorrogacao_permitida,
                        (token_publico_hash IS NOT NULL) AS tem_link_publico
                 FROM tb_campeonatos
                 WHERE id = :id AND id_organizador = :id_organizador'
            );
            $stmt->execute([':id' => $idCampeonato, ':id_organizador' => $idOrganizador]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao buscar campeonato do organizador: ' . $e->getMessage());
            return false;
        }
    }

    public function buscarPorOrganizador(int $idOrganizador): array|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'SELECT id, nome, data_inicio, data_fim, status
                 FROM tb_campeonatos
                 WHERE id_organizador = :id_organizador
                 ORDER BY data_inicio DESC'
            );
            $stmt->execute([':id_organizador' => $idOrganizador]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar campeonatos: ' . $e->getMessage());
            return false;
        }
    }

    public function buscarPaginaPorOrganizador(int $idOrganizador, int $limite, int $offset, ?string $status = null, ?string $termoBusca = null): array|false
    {
        global $pdo;

        try {
            $condicoes = ['id_organizador = :id_organizador'];
            $parametros = [':id_organizador' => $idOrganizador];

            if ($status !== null && $status !== '') {
                $condicoes[] = 'status = :status';
                $parametros[':status'] = $status;
            }

            if ($termoBusca !== null && $termoBusca !== '') {
                $condicoes[] = 'nome ILIKE :termoBusca';
                $parametros[':termoBusca'] = '%' . $termoBusca . '%';
            }

            $sql = 'SELECT c.id, c.nome, c.data_inicio, c.data_fim, c.status,
                           (SELECT COUNT(*) FROM tb_times t WHERE t.id_campeonato=c.id) AS total_times,
                           (SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=c.id) AS total_partidas,
                           (SELECT MIN(p.data_hora) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=c.id AND p.status=\'AGENDADA\' AND p.data_hora >= NOW()) AS proxima_partida
                    FROM tb_campeonatos c
                    WHERE ' . implode(' AND ', $condicoes) . '
                    ORDER BY data_inicio DESC, id DESC
                    LIMIT :limite OFFSET :offset';

            $stmt = $pdo->prepare($sql);

            foreach ($parametros as $placeholder => $valor) {
                $tipo = $placeholder === ':id_organizador' ? PDO::PARAM_INT : PDO::PARAM_STR;
                $stmt->bindValue($placeholder, $valor, $tipo);
            }

            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar página de campeonatos: ' . $e->getMessage());
            return false;
        }
    }

    public function contarPorOrganizador(int $idOrganizador, ?string $status = null, ?string $termoBusca = null): int|false
    {
        global $pdo;

        try {
            $condicoes = ['id_organizador = :id_organizador'];
            $parametros = [':id_organizador' => $idOrganizador];

            if ($status !== null && $status !== '') {
                $condicoes[] = 'status = :status';
                $parametros[':status'] = $status;
            }

            if ($termoBusca !== null && $termoBusca !== '') {
                $condicoes[] = 'nome ILIKE :termoBusca';
                $parametros[':termoBusca'] = '%' . $termoBusca . '%';
            }

            $sql = 'SELECT COUNT(*)
                    FROM tb_campeonatos
                    WHERE ' . implode(' AND ', $condicoes);

            $stmt = $pdo->prepare($sql);
            foreach ($parametros as $placeholder => $valor) {
                $tipo = $placeholder === ':id_organizador' ? PDO::PARAM_INT : PDO::PARAM_STR;
                $stmt->bindValue($placeholder, $valor, $tipo);
            }
            $stmt->execute();

            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Erro ao contar campeonatos do organizador: ' . $e->getMessage());
            return false;
        }
    }

    public function registrar(
        string $nome,
        string $dataInicio,
        ?string $dataFim,
        string $local,
        string $descricao,
        int $idOrganizador,
        string $imagemUrl = '',
        string $formato = 'PONTOS_CORRIDOS',
        int $turnos = 1,
        int $quantidadeGrupos = 2,
        int $classificadosPorGrupo = 2,
        string $categoria = 'Livre',
        ?string $dataReferencia = null,
        array $criterios = []
    ): int|false {
        try {
            $stmt = $this->conexaoDeRegistro()->prepare(
                "INSERT INTO tb_campeonatos (nome, data_inicio, data_fim, status, id_organizador, local, descricao, imagem_url, formato, turnos, quantidade_grupos, classificados_por_grupo, categoria, data_referencia, criterios_desempate)
                 VALUES (:nome, :data_inicio, :data_fim, 'PLANEJADO', :id_organizador, :local, :descricao, :imagem_url, :formato, :turnos, :quantidade_grupos, :classificados_por_grupo, :categoria, :data_referencia, CAST(:criterios AS JSONB))
                 RETURNING id"
            );
            $stmt->execute([
                ':nome' => $nome,
                ':data_inicio' => $dataInicio,
                ':data_fim' => $dataFim,
                ':id_organizador' => $idOrganizador,
                ':local' => $local,
                ':descricao' => $descricao,
                ':imagem_url' => $imagemUrl,
                ':formato' => $formato,
                ':turnos' => $turnos,
                ':quantidade_grupos' => $quantidadeGrupos,
                ':classificados_por_grupo' => $classificadosPorGrupo,
                ':categoria' => $categoria,
                ':data_referencia' => $dataReferencia,
                ':criterios' => json_encode($criterios, JSON_UNESCAPED_UNICODE),
            ]);

            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Erro ao cadastrar campeonato: ' . $e->getMessage());
            return false;
        }
    }

    private function conexaoDeRegistro(): PDO
    {
        if ($this->conexaoInjetada instanceof PDO) {
            return $this->conexaoInjetada;
        }

        global $pdo;
        if (!$pdo instanceof PDO) {
            throw new \RuntimeException('A conexão do banco não está disponível.');
        }

        return $pdo;
    }

    public function contarPorOrganizadorEStatus(int $idOrganizador, string $status): int|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*)
                 FROM tb_campeonatos
                 WHERE id_organizador = :id_organizador
                   AND status = :status'
            );
            $stmt->execute([
                ':id_organizador' => $idOrganizador,
                ':status' => $status,
            ]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Erro ao contar campeonatos: ' . $e->getMessage());
            return false;
        }
    }

    public function iniciarCampeonatosNaData(int $idOrganizador, string $dataAtual): int|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                "UPDATE tb_campeonatos
                 SET status = 'EM_ANDAMENTO'
                 WHERE id_organizador = :id_organizador
                   AND status = 'PLANEJADO'
                   AND data_inicio <= :data_atual"
            );
            $stmt->execute([
                ':id_organizador' => $idOrganizador,
                ':data_atual' => $dataAtual,
            ]);

            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log('Erro ao iniciar campeonatos pela data: ' . $e->getMessage());
            return false;
        }
    }

    public function salvarLinkInscricao(int $idCampeonato, int $idOrganizador, ?string $tokenHash, ?string $limite, float $valorInscricao): bool
    {
        global $pdo;
        try {
            $stmt = $pdo->prepare(
                'UPDATE tb_campeonatos
                 SET token_inscricao_hash = :token,
                     inscricao_limite = :limite,
                     valor_inscricao = :valor
                 WHERE id = :id AND id_organizador = :organizador'
            );
            $stmt->execute([
                ':token' => $tokenHash,
                ':limite' => $limite,
                ':valor' => $valorInscricao,
                ':id' => $idCampeonato,
                ':organizador' => $idOrganizador,
            ]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao salvar link de inscrição: ' . $e->getMessage());
            return false;
        }
    }

    public function revogarLinkInscricao(int $idCampeonato, int $idOrganizador): bool
    {
        global $pdo;
        try {
            $stmt = $pdo->prepare(
                'UPDATE tb_campeonatos
                 SET token_inscricao_hash = NULL,
                     inscricao_limite = NULL
                 WHERE id = :id AND id_organizador = :organizador'
            );
            $stmt->execute([
                ':id' => $idCampeonato,
                ':organizador' => $idOrganizador,
            ]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao revogar link de inscrição: ' . $e->getMessage());
            return false;
        }
    }

    public function buscarPorTokenInscricao(string $tokenHash): array|false
    {
        global $pdo;
        try {
            $stmt = $pdo->prepare(
                'SELECT id, nome, data_inicio, data_fim, categoria, data_referencia, inscricao_limite,
                        valor_inscricao
                 FROM tb_campeonatos
                 WHERE token_inscricao_hash = :token'
            );
            $stmt->execute([':token' => $tokenHash]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao buscar campeonato por link de inscrição: ' . $e->getMessage());
            return false;
        }
    }
}
