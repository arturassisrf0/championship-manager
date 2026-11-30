<?php

namespace App\Models;

use PDO;
use PDOException;

final class CampeonatoConfiguracaoModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function atualizar(
        int $idCampeonato,
        int $idOrganizador,
        string $categoria,
        string $dataReferencia,
        int $grupos,
        int $classificados,
        string $descricao,
        array $criterios,
        bool $disputaTerceiroLugar = false,
        int $duracaoPeriodoMinutos = 20,
        bool $prorrogacaoPermitida = false
    ): bool {
        try {
            $sql = 'UPDATE tb_campeonatos
                    SET categoria = :categoria,
                        data_referencia = :data_referencia,
                        quantidade_grupos = :grupos,
                        classificados_por_grupo = :classificados,
                        descricao = :descricao,
                        criterios_desempate = CAST(:criterios AS JSONB),
                        disputa_terceiro_lugar = :terceiro,
                        duracao_periodo_minutos = :duracao,
                        prorrogacao_permitida = :prorrogacao
                    WHERE id = :id AND id_organizador = :organizador';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':categoria' => $categoria,
                ':data_referencia' => $dataReferencia,
                ':grupos' => $grupos,
                ':classificados' => $classificados,
                ':descricao' => $descricao,
                ':criterios' => json_encode($criterios, JSON_UNESCAPED_UNICODE),
                ':terceiro' => $disputaTerceiroLugar,
                ':duracao' => $duracaoPeriodoMinutos,
                ':prorrogacao' => $prorrogacaoPermitida,
                ':id' => $idCampeonato,
                ':organizador' => $idOrganizador,
            ]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Erro ao atualizar configuração do campeonato: ' . $e->getMessage());
            return false;
        }
    }

    public function criterios(int $idCampeonato): array
    {
        try {
            $stmt = $this->pdo->prepare('SELECT criterios_desempate FROM tb_campeonatos WHERE id = :id');
            $stmt->execute([':id' => $idCampeonato]);
            $valor = $stmt->fetchColumn();
            return is_string($valor) ? json_decode($valor, true) ?: [] : [];
        } catch (PDOException $e) {
            error_log('Erro ao carregar critérios: ' . $e->getMessage());
            return [];
        }
    }
}
