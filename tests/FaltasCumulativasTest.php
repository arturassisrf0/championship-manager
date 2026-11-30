<?php

declare(strict_types=1);

use App\Domain\FaltasCumulativas;
use PHPUnit\Framework\TestCase;

final class FaltasCumulativasTest extends TestCase
{
    public function testContaSomenteTimeEPeriodo(): void
    {
        $eventos = [
            ['id_time'=>10,'periodo'=>1,'tipo'=>'FALTA'],
            ['id_time'=>10,'periodo'=>2,'tipo'=>'FALTA'],
            ['id_time'=>11,'periodo'=>1,'tipo'=>'FALTA'],
        ];
        self::assertSame(1, FaltasCumulativas::contar($eventos, 10, 1));
    }

    public function testDestacaNaQuintaFalta(): void
    {
        self::assertTrue(FaltasCumulativas::semDireitoATiroLivre(5));
        self::assertStringContainsString('tiro livre', FaltasCumulativas::mensagem(5));
    }
}
