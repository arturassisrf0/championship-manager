<?php

namespace App\Domain;

final class CriteriosClassificacao
{
    public static function ordenar(array $linhas, array $criterios, array $confrontos = []): array
    {
        if ($criterios === []) {
            $criterios = CriteriosDesempate::PADRAO;
        }
        usort($linhas, static function (array $a, array $b) use ($criterios, $confrontos): int {
            foreach ($criterios as $criterio) {
                $comparacao = match ($criterio) {
                    'PONTOS' => (int) $b['pontos'] <=> (int) $a['pontos'],
                    'VITORIAS' => (int) $b['vitorias'] <=> (int) $a['vitorias'],
                    'SALDO_GOLOS' => (int) $b['saldo'] <=> (int) $a['saldo'],
                    'GOLS_PRO' => (int) $b['gols_pro'] <=> (int) $a['gols_pro'],
                    'GOLS_CONTRA' => (int) $a['gols_contra'] <=> (int) $b['gols_contra'],
                    'CONFRONTO_DIRETO' => self::compararConfrontoDireto($a, $b, $confrontos),
                    'CARTOES_VERMELHOS' => (int) $a['cartoes_vermelhos'] <=> (int) $b['cartoes_vermelhos'],
                    'CARTOES_AMARELOS' => (int) $a['cartoes_amarelos'] <=> (int) $b['cartoes_amarelos'],
                    'FALTAS' => (int) $a['faltas'] <=> (int) $b['faltas'],
                    'SORTEIO' => strcasecmp((string) $a['nome'], (string) $b['nome']),
                    default => 0,
                };
                if ($comparacao !== 0) {
                    return $comparacao;
                }
            }
            return strcasecmp((string) $a['nome'], (string) $b['nome']);
        });
        return $linhas;
    }

    private static function compararConfrontoDireto(array $a, array $b, array $confrontos): int
    {
        $idA = (int) $a['id'];
        $idB = (int) $b['id'];
        $pontosA = 0;
        $pontosB = 0;
        $saldoA = 0;
        $saldoB = 0;
        $golsA = 0;
        $golsB = 0;
        foreach ($confrontos as $partida) {
            $mandante = (int) $partida['mandante'];
            $visitante = (int) $partida['visitante'];
            $golsMandante = (int) $partida['gols_mandante'];
            $golsVisitante = (int) $partida['gols_visitante'];
            if ($mandante !== $idA && $visitante !== $idA && $mandante !== $idB && $visitante !== $idB) {
                continue;
            }
            if (($mandante === $idA && $visitante === $idB) || ($mandante === $idB && $visitante === $idA)) {
                if ($mandante === $idA) {
                    $golsA += $golsMandante;
                    $golsB += $golsVisitante;
                    $saldoA += $golsMandante - $golsVisitante;
                    $saldoB += $golsVisitante - $golsMandante;
                    $pontosA += $golsMandante > $golsVisitante ? 3 : ($golsMandante === $golsVisitante ? 1 : 0);
                    $pontosB += $golsVisitante > $golsMandante ? 3 : ($golsMandante === $golsVisitante ? 1 : 0);
                } else {
                    $golsA += $golsVisitante;
                    $golsB += $golsMandante;
                    $saldoA += $golsVisitante - $golsMandante;
                    $saldoB += $golsMandante - $golsVisitante;
                    $pontosA += $golsVisitante > $golsMandante ? 3 : ($golsMandante === $golsVisitante ? 1 : 0);
                    $pontosB += $golsMandante > $golsVisitante ? 3 : ($golsMandante === $golsVisitante ? 1 : 0);
                }
            }
        }
        $comparacao = $pontosB <=> $pontosA;
        if ($comparacao !== 0) {
            return $comparacao;
        }
        $comparacao = $saldoB <=> $saldoA;
        if ($comparacao !== 0) {
            return $comparacao;
        }
        return $golsB <=> $golsA;
    }
}
