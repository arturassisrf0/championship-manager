<?php

declare(strict_types=1);

use App\Domain\CronometroPartida;
use PHPUnit\Framework\TestCase;

final class CronometroPartidaTest extends TestCase
{
    public function testFormataTempo(): void
    {
        self::assertSame('20:00', CronometroPartida::formatar(1200));
    }

    public function testCalculaTempoRodandoComTimestamps(): void
    {
        $agora = new DateTimeImmutable('2026-11-30 12:10:30');
        $inicio = '2026-11-30 12:10:00';
        self::assertSame(30, CronometroPartida::segundosDecorridos(20, 1, $inicio, 0, $agora));
    }

    public function testLimitaAoFimDoPeriodo(): void
    {
        $agora = new DateTimeImmutable('2026-11-30 13:00:00');
        self::assertSame(1200, CronometroPartida::segundosDecorridos(20, 1, null, 1300, $agora));
    }
}
