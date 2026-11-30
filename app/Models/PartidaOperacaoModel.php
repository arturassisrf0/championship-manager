<?php

namespace App\Models;

use PDO;
use PDOException;

final class PartidaOperacaoModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function atualizarDadosDaPartida(
        int $idPartida,
        int $idOrganizador,
        ?int $idLocal,
        string $arbitroPrincipal,
        string $arbitroAuxiliar,
        ?int $idCapitaoMandante,
        ?int $idCapitaoVisitante,
        ?int $idTimeSaidaBola
    ): bool {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE tb_partidas p
                 SET id_local = :local,
                     arbitro_principal = :arbitro,
                     arbitro_auxiliar = :auxiliar,
                     id_capitao_mandante = :capitao_mandante,
                     id_capitao_visitante = :capitao_visitante,
                     id_time_saida_bola = :saida_bola
                 FROM tb_rodadas r, tb_campeonatos c
                 WHERE p.id_rodada = r.id
                   AND r.id_campeonato = c.id
                   AND p.id = :partida
                   AND c.id_organizador = :organizador'
            );
            $stmt->execute([
                ':local' => $idLocal,
                ':arbitro' => $arbitroPrincipal,
                ':auxiliar' => $arbitroAuxiliar,
                ':capitao_mandante' => $idCapitaoMandante,
                ':capitao_visitante' => $idCapitaoVisitante,
                ':saida_bola' => $idTimeSaidaBola,
                ':partida' => $idPartida,
                ':organizador' => $idOrganizador,
            ]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao atualizar dados da partida: ' . $e->getMessage());
            return false;
        }
    }

    public function publicarHorario(int $idPartida, int $idOrganizador): bool
    {
        try {
            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare(
                'UPDATE tb_partidas p
                 SET horario_publicado = TRUE
                 FROM tb_rodadas r, tb_campeonatos c
                 WHERE p.id_rodada = r.id
                   AND r.id_campeonato = c.id
                   AND p.id = :partida
                   AND c.id_organizador = :organizador'
            );
            $stmt->execute([':partida' => $idPartida, ':organizador' => $idOrganizador]);
            if ($stmt->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }
            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Erro ao publicar horário: ' . $e->getMessage());
            return false;
        }
    }

    public function confirmarHorario(int $idPartida, int $idResponsavel, int $idTime): bool
    {
        try {
            $this->pdo->beginTransaction();
            $lock = $this->pdo->prepare(
                'SELECT p.id, p.data_hora, p.horario_publicado
                 FROM tb_partidas p
                 WHERE p.id = :partida
                 FOR UPDATE'
            );
            $lock->execute([':partida' => $idPartida]);
            $partida = $lock->fetch(PDO::FETCH_ASSOC);
            if (!is_array($partida) || !$partida['horario_publicado']) {
                $this->pdo->rollBack();
                return false;
            }
            $responsavel = $this->pdo->prepare(
                'SELECT 1
                 FROM tb_inscricoes i
                 JOIN tb_times t ON t.id_campeonato = i.id_campeonato
                 WHERE i.id_responsavel = :responsavel
                   AND i.status = \'CONFIRMADA\'
                   AND i.id_time_confirmado = :time
                   AND t.id = :time'
            );
            $responsavel->execute([':responsavel' => $idResponsavel, ':time' => $idTime]);
            if (!$responsavel->fetchColumn()) {
                $this->pdo->rollBack();
                return false;
            }
            $confirmacao = $this->pdo->prepare(
                'INSERT INTO tb_confirmacoes_horario
                    (id_partida, id_responsavel, id_time, data_hora_partida)
                 VALUES (:partida, :responsavel, :time, :data_hora)
                 ON CONFLICT (id_partida, id_responsavel)
                 DO UPDATE SET confirmado_em = NOW(), data_hora_partida = EXCLUDED.data_hora_partida'
            );
            $confirmacao->execute([
                ':partida' => $idPartida,
                ':responsavel' => $idResponsavel,
                ':time' => $idTime,
                ':data_hora' => $partida['data_hora'],
            ]);
            $lado = $this->pdo->prepare(
                'SELECT id_time_mandante, id_time_visitante
                 FROM tb_partidas
                 WHERE id = :partida'
            );
            $lado->execute([':partida' => $idPartida]);
            $times = $lado->fetch(PDO::FETCH_ASSOC);
            if (is_array($times) && (int) $times['id_time_mandante'] === $idTime) {
                $this->pdo->prepare(
                    'UPDATE tb_partidas
                     SET confirmacao_mandante_em = NOW(), confirmacao_mandante_usuario = :responsavel
                     WHERE id = :partida'
                )->execute([':responsavel' => $idResponsavel, ':partida' => $idPartida]);
            } elseif (is_array($times) && (int) $times['id_time_visitante'] === $idTime) {
                $this->pdo->prepare(
                    'UPDATE tb_partidas
                     SET confirmacao_visitante_em = NOW(), confirmacao_visitante_usuario = :responsavel
                     WHERE id = :partida'
                )->execute([':responsavel' => $idResponsavel, ':partida' => $idPartida]);
            }
            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Erro ao confirmar horário: ' . $e->getMessage());
            return false;
        }
    }

    public function alterarHorario(int $idPartida, int $idOrganizador, string $novoHorario): bool
    {
        try {
            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare(
                'UPDATE tb_partidas p
                 SET data_hora = :data,
                     horario_publicado = FALSE,
                     confirmacao_mandante_em = NULL,
                     confirmacao_visitante_em = NULL,
                     confirmacao_mandante_usuario = NULL,
                     confirmacao_visitante_usuario = NULL
                 FROM tb_rodadas r, tb_campeonatos c
                 WHERE p.id_rodada = r.id
                   AND r.id_campeonato = c.id
                   AND p.id = :partida
                   AND c.id_organizador = :organizador'
            );
            $stmt->execute([
                ':data' => $novoHorario,
                ':partida' => $idPartida,
                ':organizador' => $idOrganizador,
            ]);
            if ($stmt->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }
            $this->pdo->prepare(
                'DELETE FROM tb_confirmacoes_horario WHERE id_partida = :partida'
            )->execute([':partida' => $idPartida]);
            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Erro ao alterar horário: ' . $e->getMessage());
            return false;
        }
    }

    public function listarEmailsDasEquipes(int $idPartida): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT DISTINCT u.email
                 FROM tb_partidas p
                 JOIN tb_rodadas r ON r.id = p.id_rodada
                 JOIN tb_inscricoes i ON i.id_campeonato = r.id_campeonato
                 JOIN tb_usuarios u ON u.id = i.id_responsavel
                 WHERE p.id = :partida
                   AND i.status = \'CONFIRMADA\'
                   AND i.id_time_confirmado IN (p.id_time_mandante, p.id_time_visitante)'
            );
            $stmt->execute([':partida' => $idPartida]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            error_log('Erro ao listar responsáveis das equipes: ' . $e->getMessage());
            return false;
        }
    }

    public function obterCronometro(int $idPartida): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT cronometro_periodo, cronometro_status, cronometro_inicio,
                        cronometro_acumulado
                 FROM tb_partidas
                 WHERE id = :partida'
            );
            $stmt->execute([':partida' => $idPartida]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao obter cronômetro: ' . $e->getMessage());
            return false;
        }
    }

    public function iniciarCronometro(int $idPartida, int $idOrganizador): bool
    {
        return $this->acaoCronometro($idPartida, $idOrganizador, 'INICIAR');
    }

    public function pausarCronometro(int $idPartida, int $idOrganizador): bool
    {
        return $this->acaoCronometro($idPartida, $idOrganizador, 'PAUSAR');
    }

    public function encerrarPeriodo(int $idPartida, int $idOrganizador): bool
    {
        return $this->acaoCronometro($idPartida, $idOrganizador, 'ENCERRAR_PERIODO');
    }

    private function acaoCronometro(int $idPartida, int $idOrganizador, string $acao): bool
    {
        try {
            $this->pdo->beginTransaction();
            $lock = $this->pdo->prepare(
                'SELECT p.id, p.cronometro_periodo, p.cronometro_status,
                        p.cronometro_inicio, p.cronometro_acumulado
                 FROM tb_partidas p
                 JOIN tb_rodadas r ON r.id = p.id_rodada
                 JOIN tb_campeonatos c ON c.id = r.id_campeonato
                 WHERE p.id = :partida
                   AND c.id_organizador = :organizador
                 FOR UPDATE'
            );
            $lock->execute([':partida' => $idPartida, ':organizador' => $idOrganizador]);
            $partida = $lock->fetch(PDO::FETCH_ASSOC);
            if (!is_array($partida)) {
                $this->pdo->rollBack();
                return false;
            }
            $agora = new \DateTimeImmutable('now');
            $status = (string) $partida['cronometro_status'];
            $acumulado = (int) $partida['cronometro_acumulado'];
            $inicio = $partida['cronometro_inicio'];
            $periodo = (int) $partida['cronometro_periodo'];

            if ($acao === 'INICIAR' && $status === 'PARADO') {
                $status = 'RODANDO';
                $inicio = $agora->format('Y-m-d H:i:s');
            } elseif ($acao === 'PAUSAR' && $status === 'RODANDO') {
                $acumulado += max(0, $agora->getTimestamp() - (new \DateTimeImmutable((string) $inicio))->getTimestamp());
                $status = 'PAUSADO';
                $inicio = null;
            } elseif ($acao === 'ENCERRAR_PERIODO') {
                if ($status === 'RODANDO') {
                    $acumulado += max(0, $agora->getTimestamp() - (new \DateTimeImmutable((string) $inicio))->getTimestamp());
                }
                $periodo++;
                $acumulado = 0;
                $status = 'PARADO';
                $inicio = null;
            } else {
                $this->pdo->rollBack();
                return false;
            }
            $update = $this->pdo->prepare(
                'UPDATE tb_partidas
                 SET cronometro_periodo = :periodo,
                     cronometro_status = :status,
                     cronometro_inicio = :inicio,
                     cronometro_acumulado = :acumulado
                 WHERE id = :partida'
            );
            $update->execute([
                ':periodo' => $periodo,
                ':status' => $status,
                ':inicio' => $inicio,
                ':acumulado' => $acumulado,
                ':partida' => $idPartida,
            ]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Erro ao controlar cronômetro: ' . $e->getMessage());
            return false;
        }
    }
}
