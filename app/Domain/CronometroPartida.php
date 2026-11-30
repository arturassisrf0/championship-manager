<?php

namespace App\Domain;

final class CronometroPartida
{
    public static function segundosDecorridos(
        int $duracaoPeriodos,
        int $periodoAtual,
        ?string $inicioAtual,
        int $segundosAcumulados,
        \DateTimeImmutable $agora
    ): int {
        $decorridos = $segundosAcumulados;
        if ($inicioAtual !== null) {
            $inicio = new \DateTimeImmutable($inicioAtual);
            $decorridos += max(0, $agora->getTimestamp() - $inicio->getTimestamp());
        }
        $limite = max(60, $duracaoPeriodos) * 60;
        return min($limite, $decorridos);
    }

    public static function formatar(int $segundos): string
    {
        $segundos = max(0, $segundos);
        $minutos = intdiv($segundos, 60);
        $resto = $segundos % 60;
        return str_pad((string) $minutos, 2, '0', STR_PAD_LEFT)
            . ':' . str_pad((string) $resto, 2, '0', STR_PAD_LEFT);
    }

    public static function minuto(int $segundos): int
    {
        return intdiv(max(0, $segundos), 60);
    }
}
