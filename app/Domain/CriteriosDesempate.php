<?php

namespace App\Domain;

final class CriteriosDesempate
{
    public const OPCOES = [
        'PONTOS',
        'VITORIAS',
        'SALDO_GOLOS',
        'GOLS_PRO',
        'GOLS_CONTRA',
        'CONFRONTO_DIRETO',
        'CARTOES_VERMELHOS',
        'CARTOES_AMARELOS',
        'FALTAS',
        'SORTEIO',
    ];

    public const PADRAO = [
        'PONTOS',
        'VITORIAS',
        'CONFRONTO_DIRETO',
        'SALDO_GOLOS',
        'GOLS_PRO',
        'SORTEIO',
    ];

    public static function normalizar(array $lista): ?array
    {
        $lista = array_values(array_unique(array_map('strval', $lista)));
        if ($lista === []) {
            return null;
        }
        foreach ($lista as $criterio) {
            if (!in_array($criterio, self::OPCOES, true)) {
                return null;
            }
        }
        return $lista;
    }

    public static function jsonPadrao(): string
    {
        return json_encode(self::PADRAO, JSON_UNESCAPED_UNICODE);
    }
}
