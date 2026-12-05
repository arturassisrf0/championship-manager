<?php

namespace App\Models;

use PDO;
use PDOException;

final class PainelTelevisaoModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function carregar(string $tokenHash): array|false|null
    {
        try {
            $campeonato = $this->buscarCampeonato($tokenHash);
            if ($campeonato === null) {
                return null;
            }

            $partidas = $this->buscarPartidas($tokenHash);
            $faltas = $this->buscarFaltas($tokenHash);
            if ($partidas === false || $faltas === false) {
                return false;
            }

            return [
                'campeonato' => $campeonato,
                'partidas' => $partidas,
                'faltas' => $faltas,
            ];
        } catch (PDOException $erro) {
            error_log('Erro ao carregar painel do telão: ' . $erro->getMessage());
            return false;
        }
    }

    private function buscarCampeonato(string $tokenHash): array|null
    {
        $consulta = $this->pdo->prepare(
            'SELECT id, nome, status, imagem_url, formato, classificados_por_grupo
             FROM tb_campeonatos
             WHERE token_publico_hash = :token'
        );
        $consulta->execute([':token' => $tokenHash]);
        $campeonato = $consulta->fetch(PDO::FETCH_ASSOC);

        return $campeonato ?: null;
    }

    private function buscarPartidas(string $tokenHash): array|false
    {
        $consulta = $this->pdo->prepare(
            'SELECT p.id, p.gols_time_mandante, p.gols_time_visitante, p.data_hora, p.status,
                    p.arbitro_principal, p.arbitro_auxiliar, p.id_time_saida_bola,
                    p.cronometro_periodo, p.cronometro_status, p.cronometro_inicio,
                    p.cronometro_acumulado, c.duracao_periodo_minutos,
                    r.numero, r.fase, r.etapa, r.grupo, r.tipo,
                    tm.id AS id_mandante, tm.nome AS time_mandante, tm.imagem_url AS imagem_mandante,
                    tv.id AS id_visitante, tv.nome AS time_visitante, tv.imagem_url AS imagem_visitante,
                    saida.nome AS time_saida_bola, l.nome AS local_nome, l.endereco AS local_endereco
             FROM tb_partidas p
             JOIN tb_rodadas r ON r.id = p.id_rodada
             JOIN tb_campeonatos c ON c.id = r.id_campeonato
             JOIN tb_times tm ON tm.id = p.id_time_mandante
             JOIN tb_times tv ON tv.id = p.id_time_visitante
             LEFT JOIN tb_times saida
                ON saida.id = p.id_time_saida_bola AND saida.id_campeonato = c.id
             LEFT JOIN tb_campeonato_locais l
                ON l.id = p.id_local AND l.id_campeonato = c.id
             WHERE c.token_publico_hash = :token
             ORDER BY p.data_hora, p.id'
        );
        $consulta->execute([':token' => $tokenHash]);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    private function buscarFaltas(string $tokenHash): array|false
    {
        $consulta = $this->pdo->prepare(
            'SELECT e.id_partida, e.id_time, e.periodo, COUNT(*) AS quantidade
             FROM tb_eventos_partida e
             JOIN tb_partidas p ON p.id = e.id_partida
             JOIN tb_rodadas r ON r.id = p.id_rodada
             JOIN tb_campeonatos c ON c.id = r.id_campeonato
             WHERE c.token_publico_hash = :token AND e.tipo = :tipo
             GROUP BY e.id_partida, e.id_time, e.periodo'
        );
        $consulta->execute([':token' => $tokenHash, ':tipo' => 'FALTA']);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }
}
