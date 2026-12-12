<?php

namespace App\Models;

use PDO;
use PDOException;

class PartidasModel
{
    public function atualizarDados(int $idPartida, int $idOrganizador, int $idMandante, int $idVisitante, string $dataHora, ?int $idLocal = null): bool
    {
        global $pdo;
        try {
            $stmt=$pdo->prepare("UPDATE tb_partidas p
                SET id_time_mandante=:mandante_update,
                    id_time_visitante=:visitante_update,
                    data_hora=:data,
                    id_local=:local,
                    horario_publicado=CASE WHEN p.data_hora <> CAST(:data_horario_compare AS TIMESTAMP) THEN FALSE ELSE horario_publicado END,
                    confirmacao_mandante_em=NULL,
                    confirmacao_visitante_em=NULL,
                    confirmacao_mandante_usuario=NULL,
                    confirmacao_visitante_usuario=NULL
                FROM tb_rodadas r JOIN tb_campeonatos c ON c.id=r.id_campeonato
                JOIN tb_times tm ON tm.id=:mandante_check AND tm.id_campeonato=c.id
                JOIN tb_times tv ON tv.id=:visitante_check AND tv.id_campeonato=c.id
                WHERE p.id_rodada=r.id AND p.id=:partida AND c.id_organizador=:organizador AND p.status='AGENDADA' AND :mandante_compare<>:visitante_compare");
            $stmt->execute([
                ':mandante_update' => $idMandante,
                ':visitante_update' => $idVisitante,
                ':data' => $dataHora,
                ':mandante_check' => $idMandante,
                ':visitante_check' => $idVisitante,
                ':partida' => $idPartida,
                ':organizador' => $idOrganizador,
                ':mandante_compare' => $idMandante,
                ':visitante_compare' => $idVisitante,
                ':local' => $idLocal,
                ':data_horario_compare' => $dataHora,
            ]);
            return $stmt->rowCount()===1;
        } catch (PDOException $e) { error_log('Erro ao editar partida: '.$e->getMessage()); return false; }
    }

    public function excluir(int $idPartida, int $idOrganizador): bool
    {
        global $pdo;
        try {
            $stmt=$pdo->prepare('DELETE FROM tb_partidas p USING tb_rodadas r,tb_campeonatos c WHERE p.id_rodada=r.id AND r.id_campeonato=c.id AND p.id=:partida AND c.id_organizador=:organizador');
            $stmt->execute([':partida'=>$idPartida,':organizador'=>$idOrganizador]);
            return $stmt->rowCount()===1;
        } catch (PDOException $e) { error_log('Erro ao excluir partida: '.$e->getMessage()); return false; }
    }

    public function transicionarStatus(int $idPartida, int $idOrganizador, string $acao, ?int $idVencedorDesempate = null): bool
    {
        global $pdo;
        $mudancas = ['INICIAR'=>['AGENDADA','EM_ANDAMENTO'],'ENCERRAR'=>['EM_ANDAMENTO','FINALIZADA'],'CANCELAR'=>['AGENDADA','CANCELADA'],'REABRIR'=>['FINALIZADA','EM_ANDAMENTO']];
        if (!isset($mudancas[$acao])) return false;
        [$atual,$proximo]=$mudancas[$acao];
        try {
            $pdo->beginTransaction();
            $dados = $pdo->prepare('SELECT p.id_time_mandante,p.id_time_visitante,p.gols_time_mandante,p.gols_time_visitante,r.fase FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada JOIN tb_campeonatos c ON c.id=r.id_campeonato WHERE p.id=:partida AND c.id_organizador=:organizador AND p.status=:atual FOR UPDATE OF p');
            $dados->execute([':partida'=>$idPartida, ':organizador'=>$idOrganizador, ':atual'=>$atual]);
            $partida=$dados->fetch(PDO::FETCH_ASSOC);
            if (!$partida) { $pdo->rollBack(); return false; }
            $idVencedor = null;
            if ($acao === 'ENCERRAR' && $partida['fase'] === 'MATA_MATA') {
                $mandante=(int)$partida['id_time_mandante']; $visitante=(int)$partida['id_time_visitante'];
                $golsMandante=(int)$partida['gols_time_mandante']; $golsVisitante=(int)$partida['gols_time_visitante'];
                if ($golsMandante === $golsVisitante) {
                    if (!in_array($idVencedorDesempate, [$mandante,$visitante], true)) { $pdo->rollBack(); return false; }
                    $idVencedor=$idVencedorDesempate;
                } else {
                    $idVencedor=$golsMandante > $golsVisitante ? $mandante : $visitante;
                }
            }
            $stmt=$pdo->prepare('UPDATE tb_partidas p SET status=:proximo,id_time_vencedor=:vencedor FROM tb_rodadas r,tb_campeonatos c WHERE p.id_rodada=r.id AND r.id_campeonato=c.id AND p.id=:partida AND c.id_organizador=:organizador AND p.status=:atual');
            $stmt->execute([':proximo'=>$proximo, ':vencedor'=>$idVencedor, ':partida'=>$idPartida, ':organizador'=>$idOrganizador, ':atual'=>$atual]);
            $alterada=$stmt->rowCount()===1;
            if ($alterada) $pdo->commit(); else $pdo->rollBack();
            return $alterada;
        } catch (\Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('Erro ao alterar status da partida: '.$e->getMessage()); return false; }
    }

    public function listarPorRodada(int $idRodada): array|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'SELECT p.id, p.id_rodada, p.id_time_vencedor, r.numero AS numero_rodada, r.fase, r.etapa, r.grupo, r.tipo, p.gols_time_mandante, p.gols_time_visitante,
                        p.data_hora, p.status, p.id_local, p.arbitro_principal, p.arbitro_auxiliar,
                        p.id_capitao_mandante, p.id_capitao_visitante, p.id_time_saida_bola,
                        p.horario_publicado, p.confirmacao_mandante_em, p.confirmacao_visitante_em,
                        p.cronometro_periodo, p.cronometro_status, p.cronometro_inicio, p.cronometro_acumulado,
                        (p.token_sumula_hash IS NOT NULL) AS tem_link_sumula,
                        tm.id AS id_time_mandante, tm.nome AS time_mandante, tm.imagem_url AS imagem_mandante,
                        tv.id AS id_time_visitante, tv.nome AS time_visitante, tv.imagem_url AS imagem_visitante
                 FROM tb_partidas p JOIN tb_rodadas r ON r.id = p.id_rodada
                 JOIN tb_times tm ON tm.id = p.id_time_mandante
                 JOIN tb_times tv ON tv.id = p.id_time_visitante
                 WHERE p.id_rodada = :id_rodada
                 ORDER BY p.data_hora, p.id'
            );
            $stmt->execute([':id_rodada' => $idRodada]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar partidas: ' . $e->getMessage());
            return false;
        }
    }

    public function criar(int $idRodada, int $idMandante, int $idVisitante, string $dataHora, ?int $idLocal = null): int|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO tb_partidas (id_rodada, id_time_mandante, id_time_visitante, data_hora, status, id_local)
                 VALUES (:id_rodada, :mandante, :visitante, :data_hora, 'AGENDADA', :local)
                 RETURNING id"
            );
            $stmt->execute([
                ':id_rodada' => $idRodada,
                ':mandante' => $idMandante,
                ':visitante' => $idVisitante,
                ':data_hora' => $dataHora,
                ':local' => $idLocal,
            ]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Erro ao criar partida: ' . $e->getMessage());
            return false;
        }
    }

    public function buscarDetalhe(int $idPartida): array|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'SELECT p.id, p.id_rodada, p.id_time_vencedor, p.gols_time_mandante, p.gols_time_visitante,
                        p.data_hora, p.status, p.id_local, p.arbitro_principal, p.arbitro_auxiliar,
                        p.id_capitao_mandante, p.id_capitao_visitante, p.id_time_saida_bola,
                        p.horario_publicado, p.confirmacao_mandante_em, p.confirmacao_visitante_em,
                        p.confirmacao_mandante_usuario, p.confirmacao_visitante_usuario,
                        p.cronometro_periodo, p.cronometro_status, p.cronometro_inicio, p.cronometro_acumulado,
                        (p.token_sumula_hash IS NOT NULL) AS tem_link_sumula, r.numero AS numero_rodada, r.fase, r.etapa, r.grupo,
                        c.id AS id_campeonato, c.nome AS nome_campeonato,
                        c.duracao_periodo_minutos, c.prorrogacao_permitida,
                        tm.id AS id_time_mandante, tm.nome AS time_mandante, tm.imagem_url AS imagem_mandante,
                        tv.id AS id_time_visitante, tv.nome AS time_visitante, tv.imagem_url AS imagem_visitante
                 FROM tb_partidas p
                 JOIN tb_rodadas r ON r.id = p.id_rodada
                 JOIN tb_campeonatos c ON c.id = r.id_campeonato
                 JOIN tb_times tm ON tm.id = p.id_time_mandante
                 JOIN tb_times tv ON tv.id = p.id_time_visitante
                 WHERE p.id = :id_partida'
            );
            $stmt->execute([':id_partida' => $idPartida]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao buscar partida: ' . $e->getMessage());
            return false;
        }
    }

    public function buscarPorTokenSumula(string $tokenHash): array|false
    {
        global $pdo;
        try {
            $stmt = $pdo->prepare(
                'SELECT p.id, p.id_rodada, p.gols_time_mandante, p.gols_time_visitante,
                        p.data_hora, p.status, p.id_local, p.arbitro_principal, p.arbitro_auxiliar,
                        p.id_capitao_mandante, p.id_capitao_visitante, p.id_time_saida_bola,
                        p.horario_publicado, p.cronometro_periodo, p.cronometro_status,
                        p.cronometro_inicio, p.cronometro_acumulado,
                        r.numero AS numero_rodada,
                        c.id AS id_campeonato, c.nome AS nome_campeonato, c.imagem_url AS imagem_campeonato,
                        tm.id AS id_time_mandante, tm.nome AS time_mandante, tm.imagem_url AS imagem_mandante,
                        tv.id AS id_time_visitante, tv.nome AS time_visitante, tv.imagem_url AS imagem_visitante
                 FROM tb_partidas p JOIN tb_rodadas r ON r.id = p.id_rodada
                 JOIN tb_campeonatos c ON c.id = r.id_campeonato
                 JOIN tb_times tm ON tm.id = p.id_time_mandante
                 JOIN tb_times tv ON tv.id = p.id_time_visitante
                 WHERE p.token_sumula_hash = :token'
            );
            $stmt->execute([':token' => $tokenHash]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao buscar súmula compartilhada: ' . $e->getMessage());
            return false;
        }
    }

    public function salvarTokenSumula(int $idPartida, int $idOrganizador, ?string $tokenHash): bool
    {
        global $pdo;
        try {
            $stmt = $pdo->prepare(
                'UPDATE tb_partidas p SET token_sumula_hash = :token
                 FROM tb_rodadas r, tb_campeonatos c
                 WHERE p.id_rodada = r.id AND r.id_campeonato = c.id
                   AND p.id = :partida AND c.id_organizador = :organizador'
            );
            $stmt->execute([':token' => $tokenHash, ':partida' => $idPartida, ':organizador' => $idOrganizador]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao salvar link da súmula: ' . $e->getMessage());
            return false;
        }
    }

    public function atualizarStatus(int $idPartida, int $idOrganizador, string $status): bool
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'UPDATE tb_partidas p SET status = :status
                 FROM tb_rodadas r, tb_campeonatos c
                 WHERE p.id_rodada = r.id AND r.id_campeonato = c.id
                   AND p.id = :id_partida AND c.id_organizador = :id_organizador'
            );
            $stmt->execute([
                ':status' => $status,
                ':id_partida' => $idPartida,
                ':id_organizador' => $idOrganizador,
            ]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao atualizar status da partida: ' . $e->getMessage());
            return false;
        }
    }

    public function listarEventos(int $idPartida): array|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'SELECT e.id, e.id_atleta, e.tipo, e.minuto, e.periodo, e.id_time,
                        COALESCE(a.nome, \'Atleta não informado\') AS nome_atleta,
                        ta.numero,
                        COALESCE(t.nome, tt.nome) AS nome_time
                 FROM tb_eventos_partida e
                 LEFT JOIN tb_atletas a ON a.id = e.id_atleta
                 LEFT JOIN tb_time_atletas ta ON ta.id_atleta = a.id
                 LEFT JOIN tb_times t ON t.id = ta.id_time
                 LEFT JOIN tb_times tt ON tt.id = e.id_time
                 WHERE e.id_partida = :id_partida
                   AND t.id IN (
                       SELECT id_time_mandante FROM tb_partidas WHERE id = :partida_mandante
                       UNION
                       SELECT id_time_visitante FROM tb_partidas WHERE id = :partida_visitante
                   )
                 ORDER BY e.minuto, e.id'
            );
            $stmt->execute([
                ':id_partida' => $idPartida,
                ':partida_mandante' => $idPartida,
                ':partida_visitante' => $idPartida,
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar eventos da partida: ' . $e->getMessage());
            return false;
        }
    }

    public function classificacao(int $idCampeonato): array|false
    {
        global $pdo;
        try {
            $stmt = $pdo->prepare(
                "WITH participacoes AS (
                    SELECT p.id AS id_partida, p.id_time_mandante AS id_time,
                           p.gols_time_mandante AS gols_pro, p.gols_time_visitante AS gols_contra
                    FROM tb_partidas p JOIN tb_rodadas r ON r.id = p.id_rodada
                    WHERE r.id_campeonato = :campeonato_mandante AND r.fase IN ('PONTOS_CORRIDOS','GRUPOS') AND p.status = 'FINALIZADA'
                    UNION ALL
                    SELECT p.id AS id_partida, p.id_time_visitante AS id_time,
                           p.gols_time_visitante AS gols_pro, p.gols_time_mandante AS gols_contra
                    FROM tb_partidas p JOIN tb_rodadas r ON r.id = p.id_rodada
                    WHERE r.id_campeonato = :campeonato_visitante AND r.fase IN ('PONTOS_CORRIDOS','GRUPOS') AND p.status = 'FINALIZADA'
                )
                SELECT t.id, t.nome, t.imagem_url, t.grupo,
                       COUNT(x.id_partida) AS jogos,
                       COUNT(x.id_partida) FILTER (WHERE x.gols_pro > x.gols_contra) AS vitorias,
                       COUNT(x.id_partida) FILTER (WHERE x.gols_pro = x.gols_contra) AS empates,
                       COUNT(x.id_partida) FILTER (WHERE x.gols_pro < x.gols_contra) AS derrotas,
                       COALESCE(SUM(x.gols_pro), 0) AS gols_pro,
                       COALESCE(SUM(x.gols_contra), 0) AS gols_contra,
                       COALESCE(SUM(x.gols_pro - x.gols_contra), 0) AS saldo,
                       COALESCE(SUM(CASE WHEN x.gols_pro > x.gols_contra THEN 3 WHEN x.gols_pro = x.gols_contra THEN 1 ELSE 0 END), 0) AS pontos
                FROM tb_times t LEFT JOIN participacoes x ON x.id_time = t.id
                WHERE t.id_campeonato = :campeonato_times
                GROUP BY t.id, t.nome, t.imagem_url, t.grupo
                "
            );
            $stmt->execute([
                ':campeonato_mandante' => $idCampeonato,
                ':campeonato_visitante' => $idCampeonato,
                ':campeonato_times' => $idCampeonato,
            ]);
            $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $eventos = $pdo->prepare(
                'SELECT ta.id_time,
                        COUNT(*) FILTER (WHERE e.tipo = \'CARTAO_AMARELO\') AS cartoes_amarelos,
                        COUNT(*) FILTER (WHERE e.tipo = \'CARTAO_VERMELHO\') AS cartoes_vermelhos,
                        COUNT(*) FILTER (WHERE e.tipo = \'FALTA\') AS faltas
                 FROM tb_eventos_partida e
                 JOIN tb_atletas a ON a.id = e.id_atleta
                 JOIN tb_time_atletas ta ON ta.id_atleta = a.id
                 JOIN tb_partidas p ON p.id = e.id_partida
                 JOIN tb_rodadas r ON r.id = p.id_rodada
                 JOIN tb_times t ON t.id = ta.id_time
                 WHERE r.id_campeonato = :campeonato AND p.status = \'FINALIZADA\'
                   AND ta.id_time IN (p.id_time_mandante, p.id_time_visitante)
                 GROUP BY ta.id_time'
            );
            $eventos->execute([':campeonato' => $idCampeonato]);
            $eventosPorTime = [];
            foreach ($eventos->fetchAll(PDO::FETCH_ASSOC) as $evento) {
                $eventosPorTime[(int) $evento['id_time']] = [
                    'cartoes_amarelos' => (int) $evento['cartoes_amarelos'],
                    'cartoes_vermelhos' => (int) $evento['cartoes_vermelhos'],
                    'faltas' => (int) $evento['faltas'],
                ];
            }

            $confrontosStmt = $pdo->prepare(
                'SELECT p.id_time_mandante AS mandante,
                        p.id_time_visitante AS visitante,
                        p.gols_time_mandante AS gols_mandante,
                        p.gols_time_visitante AS gols_visitante
                 FROM tb_partidas p
                 JOIN tb_rodadas r ON r.id = p.id_rodada
                 WHERE r.id_campeonato = :campeonato
                   AND r.fase IN (\'PONTOS_CORRIDOS\',\'GRUPOS\')
                   AND p.status = \'FINALIZADA\''
            );
            $confrontosStmt->execute([':campeonato' => $idCampeonato]);
            $confrontos = $confrontosStmt->fetchAll(PDO::FETCH_ASSOC);

            $criteriosStmt = $pdo->prepare('SELECT criterios_desempate FROM tb_campeonatos WHERE id = :id');
            $criteriosStmt->execute([':id' => $idCampeonato]);
            $valor = $criteriosStmt->fetchColumn();
            $criterios = is_string($valor) ? json_decode($valor, true) : [];
            $criterios = is_array($criterios) ? $criterios : \App\Domain\CriteriosDesempate::PADRAO;

            foreach ($linhas as &$linha) {
                $idTime = (int) $linha['id'];
                $linha['cartoes_amarelos'] = $eventosPorTime[$idTime]['cartoes_amarelos'] ?? 0;
                $linha['cartoes_vermelhos'] = $eventosPorTime[$idTime]['cartoes_vermelhos'] ?? 0;
                $linha['faltas'] = $eventosPorTime[$idTime]['faltas'] ?? 0;
                $linha['jogos'] = (int) $linha['jogos'];
                $linha['vitorias'] = (int) $linha['vitorias'];
                $linha['empates'] = (int) $linha['empates'];
                $linha['derrotas'] = (int) $linha['derrotas'];
                $linha['gols_pro'] = (int) $linha['gols_pro'];
                $linha['gols_contra'] = (int) $linha['gols_contra'];
                $linha['saldo'] = (int) $linha['saldo'];
                $linha['pontos'] = (int) $linha['pontos'];
            }
            unset($linha);

            $porGrupo = [];
            foreach ($linhas as $linha) {
                $grupo = $linha['grupo'] ?? 'GERAL';
                $porGrupo[$grupo][] = $linha;
            }
            ksort($porGrupo);
            $ordenadas = [];
            foreach ($porGrupo as $grupo => $tabela) {
                $ordenadas = array_merge(
                    $ordenadas,
                    \App\Domain\CriteriosClassificacao::ordenar($tabela, $criterios, $confrontos)
                );
            }
            return $ordenadas;
        } catch (PDOException $e) {
            error_log('Erro ao calcular classificacao: ' . $e->getMessage());
            return false;
        }
    }

    public function campeaoMataMata(int $idCampeonato): array|false|null
    {
        global $pdo;
        try {
            $stmt=$pdo->prepare("SELECT p.id_time_vencedor,p.id_time_mandante,p.id_time_visitante,p.gols_time_mandante,p.gols_time_visitante,p.status
                FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada
                WHERE r.id_campeonato=:id AND r.fase='MATA_MATA'
                  AND r.tipo='FINAL'
                  AND r.etapa=(SELECT MAX(etapa) FROM tb_rodadas WHERE id_campeonato=:id_max AND fase='MATA_MATA' AND tipo='FINAL')");
            $stmt->execute([':id'=>$idCampeonato, ':id_max'=>$idCampeonato]);
            $partidas=$stmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($partidas)!==1 || $partidas[0]['status']!=='FINALIZADA') return null;
            $partida=$partidas[0];
            $idVencedor=$partida['id_time_vencedor'] !== null
                ? (int)$partida['id_time_vencedor']
                : ((int)$partida['gols_time_mandante'] > (int)$partida['gols_time_visitante']
                    ? (int)$partida['id_time_mandante']
                    : ((int)$partida['gols_time_visitante'] > (int)$partida['gols_time_mandante'] ? (int)$partida['id_time_visitante'] : null));
            if ($idVencedor === null) return null;
            $time=$pdo->prepare('SELECT id,nome,imagem_url FROM tb_times WHERE id=:id AND id_campeonato=:campeonato');
            $time->execute([':id'=>$idVencedor, ':campeonato'=>$idCampeonato]);
            $resultado=$time->fetch(PDO::FETCH_ASSOC);
            return $resultado ?: null;
        } catch (PDOException $e) {
            error_log('Erro ao identificar campeao do mata-mata: '.$e->getMessage());
            return false;
        }
    }

    public function registrarEvento(int $idPartida, ?int $idAtleta, string $tipo, int $minuto, ?int $idTimeInformado = null, string $origem = 'ORGANIZADOR'): bool
    {
        global $pdo;

        try {
            $pdo->beginTransaction();

            $status = $pdo->prepare('SELECT status FROM tb_partidas WHERE id = :id FOR UPDATE');
            $status->execute([':id' => $idPartida]);
            if ($status->fetchColumn() !== 'EM_ANDAMENTO') { $pdo->rollBack(); return false; }

            $idTimeAtleta = null;
            if ($idAtleta !== null) {
                $stmtTime = $pdo->prepare(
                'SELECT t.id
                 FROM tb_partidas p
                 JOIN tb_times t ON t.id IN (p.id_time_mandante, p.id_time_visitante)
                 JOIN tb_time_atletas ta ON ta.id_time = t.id AND ta.id_atleta = :id_atleta
                 WHERE p.id = :id_partida'
                );
                $stmtTime->execute([':id_atleta' => $idAtleta, ':id_partida' => $idPartida]);
                $idTimeAtleta = $stmtTime->fetchColumn();
            }
            if ($idTimeAtleta === false || ($idAtleta === null && $idTimeInformado === null)) {
                $pdo->rollBack();
                return false;
            }
            if ($idTimeAtleta === null) {
                $validaTime = $pdo->prepare(
                    'SELECT 1 FROM tb_partidas p
                     WHERE p.id = :partida
                       AND :time IN (p.id_time_mandante, p.id_time_visitante)'
                );
                $validaTime->execute([':partida' => $idPartida, ':time' => $idTimeInformado]);
                if (!$validaTime->fetchColumn()) {
                    $pdo->rollBack();
                    return false;
                }
                $idTimeAtleta = $idTimeInformado;
            }

            $periodoStmt = $pdo->prepare(
                'SELECT cronometro_periodo FROM tb_partidas WHERE id = :partida'
            );
            $periodoStmt->execute([':partida' => $idPartida]);
            $periodo = (int) $periodoStmt->fetchColumn();

            $stmtEvento = $pdo->prepare(
                'INSERT INTO tb_eventos_partida (id_atleta, id_partida, tipo, minuto, periodo, id_time, origem)
                 VALUES (:id_atleta, :id_partida, :tipo, :minuto, :periodo, :id_time, :origem)'
            );
            $stmtEvento->execute([
                ':id_atleta' => $idAtleta,
                ':id_partida' => $idPartida,
                ':tipo' => $tipo,
                ':minuto' => $minuto,
                ':periodo' => $periodo,
                ':id_time' => $idTimeAtleta,
                ':origem' => $origem
            ]);

            if ($tipo === 'GOL') {
                $stmtPartida = $pdo->prepare(
                    'SELECT id_time_mandante FROM tb_partidas WHERE id = :id_partida'
                );
                $stmtPartida->execute([':id_partida' => $idPartida]);
                $idMandante = (int) $stmtPartida->fetchColumn();
                $colunaPlacar = (int) $idTimeAtleta === $idMandante
                    ? 'gols_time_mandante'
                    : 'gols_time_visitante';

                // O nome da coluna vem apenas de uma escolha interna, nunca do formulário.
                $pdo->prepare("UPDATE tb_partidas SET {$colunaPlacar} = {$colunaPlacar} + 1 WHERE id = :id")
                    ->execute([':id' => $idPartida]);
            }

            $pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Erro ao registrar evento da súmula: ' . $e->getMessage());
            return false;
        }
    }

    public function atualizarEvento(int $idEvento, int $idPartida, int $idAtleta, string $tipo, int $minuto): bool
    {
        global $pdo;
        try {
            $pdo->beginTransaction();
            $old=$pdo->prepare("SELECT e.tipo,e.id_atleta FROM tb_eventos_partida e JOIN tb_partidas p ON p.id=e.id_partida WHERE e.id=:evento AND e.id_partida=:partida AND p.status <> 'FINALIZADA' FOR UPDATE OF e,p");
            $old->execute([':evento'=>$idEvento,':partida'=>$idPartida]); $evento=$old->fetch(PDO::FETCH_ASSOC);
            if (!$evento) { $pdo->rollBack(); return false; }
            $team=$this->timeDoAtletaNaPartida($idPartida,$idAtleta);
            if ($team===false) { $pdo->rollBack(); return false; }
            if ($evento['tipo']==='GOL') $this->ajustarPlacar($idPartida,(int)$evento['id_atleta'],-1);
            if ($tipo==='GOL') $this->ajustarPlacar($idPartida,$idAtleta,1);
            $stmt=$pdo->prepare('UPDATE tb_eventos_partida SET id_atleta=:atleta,tipo=:tipo,minuto=:minuto WHERE id=:evento AND id_partida=:partida');
            $stmt->execute([':atleta'=>$idAtleta,':tipo'=>$tipo,':minuto'=>$minuto,':evento'=>$idEvento,':partida'=>$idPartida]);
            $pdo->commit(); return true;
        } catch (\Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); error_log('Erro ao editar evento: '.$e->getMessage()); return false; }
    }

    public function excluirEvento(int $idEvento, int $idPartida): bool
    {
        global $pdo;
        try {
            $pdo->beginTransaction();
            $stmt=$pdo->prepare("SELECT e.tipo,e.id_atleta FROM tb_eventos_partida e JOIN tb_partidas p ON p.id=e.id_partida WHERE e.id=:evento AND e.id_partida=:partida AND p.status <> 'FINALIZADA' FOR UPDATE OF e,p");
            $stmt->execute([':evento'=>$idEvento,':partida'=>$idPartida]); $evento=$stmt->fetch(PDO::FETCH_ASSOC);
            if (!$evento) { $pdo->rollBack(); return false; }
            if ($evento['tipo']==='GOL') $this->ajustarPlacar($idPartida,(int)$evento['id_atleta'],-1);
            $pdo->prepare('DELETE FROM tb_eventos_partida WHERE id=:evento AND id_partida=:partida')->execute([':evento'=>$idEvento,':partida'=>$idPartida]);
            $pdo->commit(); return true;
        } catch (\Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); error_log('Erro ao excluir evento: '.$e->getMessage()); return false; }
    }

    private function timeDoAtletaNaPartida(int $idPartida,int $idAtleta): int|false
    {
        global $pdo;
        $stmt=$pdo->prepare('SELECT t.id FROM tb_partidas p JOIN tb_times t ON t.id IN (p.id_time_mandante,p.id_time_visitante) JOIN tb_time_atletas ta ON ta.id_time=t.id AND ta.id_atleta=:atleta WHERE p.id=:partida');
        $stmt->execute([':atleta'=>$idAtleta,':partida'=>$idPartida]); $id=$stmt->fetchColumn();
        return $id===false ? false : (int)$id;
    }

    private function ajustarPlacar(int $idPartida,int $idAtleta,int $delta): void
    {
        global $pdo;
        $team=$this->timeDoAtletaNaPartida($idPartida,$idAtleta);
        if ($team===false) throw new \RuntimeException('Atleta não pertence à partida.');
        $stmt=$pdo->prepare('SELECT id_time_mandante FROM tb_partidas WHERE id=:partida'); $stmt->execute([':partida'=>$idPartida]);
        $coluna=(int)$stmt->fetchColumn()===$team?'gols_time_mandante':'gols_time_visitante';
        $pdo->prepare("UPDATE tb_partidas SET {$coluna}=GREATEST(0,{$coluna}+:delta) WHERE id=:partida")->execute([':delta'=>$delta,':partida'=>$idPartida]);
    }
}
