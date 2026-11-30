<?php

namespace App\Domain;

final class FaltasCumulativas
{
    public static function contar(array $eventos, int $idTime, int $periodo): int
    {
        $total = 0;
        foreach ($eventos as $evento) {
            if ((int) ($evento['id_time'] ?? 0) === $idTime
                && (int) ($evento['periodo'] ?? 1) === $periodo
                && ($evento['tipo'] ?? '') === 'FALTA') {
                $total++;
            }
        }
        return $total;
    }

    public static function semDireitoATiroLivre(int $faltas): bool
    {
        return $faltas >= 5;
    }

    public static function mensagem(int $faltas): string
    {
        if ($faltas === 5) {
            return 'A partir daqui, a próxima falta pode ser tiro livre direto.';
        }
        if ($faltas > 5) {
            return 'Faltas acumuladas atingiram a fase de tiro livre direto.';
        }
        return '';
    }
}
