<?php

declare(strict_types=1);

namespace App\Domain;

final class FormatoCompeticao
{
    public const OPCOES = [
        'PONTOS_CORRIDOS',
        'FASE_GRUPOS',
        'MATA_MATA',
        'GRUPOS_MATA_MATA',
    ];

    public static function valido(string $formato): bool
    {
        return in_array($formato, self::OPCOES, true);
    }

    public static function gruposMataMataValidos(string $formato, int $quantidade): bool
    {
        return $formato !== 'GRUPOS_MATA_MATA'
            || in_array($quantidade, [2, 4, 8], true);
    }

    public static function quantidadeEquipesCompativel(
        string $formato,
        int $quantidadeEquipes,
        int $quantidadeGrupos,
        int $classificadosPorGrupo
    ): bool {
        if (!self::valido($formato) || $quantidadeEquipes < 2) {
            return false;
        }

        if ($formato === 'MATA_MATA') {
            return self::potenciaDeDois($quantidadeEquipes);
        }

        if ($formato === 'PONTOS_CORRIDOS') {
            return true;
        }

        if (
            $quantidadeGrupos < 1
            || $quantidadeEquipes < $quantidadeGrupos * 3
            || !self::gruposMataMataValidos($formato, $quantidadeGrupos)
        ) {
            return false;
        }

        if ($formato === 'FASE_GRUPOS') {
            return true;
        }

        return $classificadosPorGrupo > 0
            && intdiv($quantidadeEquipes, $quantidadeGrupos) >= $classificadosPorGrupo
            && self::potenciaDeDois($quantidadeGrupos * $classificadosPorGrupo);
    }

    private static function potenciaDeDois(int $quantidade): bool
    {
        return $quantidade > 0 && ($quantidade & ($quantidade - 1)) === 0;
    }
}
