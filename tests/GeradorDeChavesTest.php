<?php

declare(strict_types=1);

use App\Domain\GeradorDeChaves;
use PHPUnit\Framework\TestCase;

final class GeradorDeChavesTest extends TestCase
{
    public function testGeraCruzesPadraoComDoisGrupos(): void
    {
        $grupos = [
            'A' => [['id'=>1],['id'=>3]],
            'B' => [['id'=>2],['id'=>4]],
        ];
        $pares = GeradorDeChaves::cruzamentos($grupos, 2);
        self::assertSame([[1,4],[3,2]], $pares);
    }

    public function testRejeitaQuantidadeIncompleta(): void
    {
        $grupos = [
            'A' => [['id'=>1]],
            'B' => [],
        ];
        self::assertFalse(GeradorDeChaves::cruzamentos($grupos, 1));
    }
}
