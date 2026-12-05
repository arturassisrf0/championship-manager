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
}
