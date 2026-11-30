<?php

declare(strict_types=1);

use App\Domain\ModeloDescricao;
use PHPUnit\Framework\TestCase;

final class ModeloDescricaoTest extends TestCase
{
    public function testGeraModeloComDadosInformados(): void
    {
        $texto = ModeloDescricao::gerar([
            'nome' => 'Copa Verão',
            'categoria' => 'Sub-13',
            'formato' => 'Fase de grupos',
            'data_inicio' => '2026-12-01',
            'data_fim' => '2026-12-20',
            'local' => 'Ginásio Central',
        ]);

        self::assertStringContainsString('Copa Verão', $texto);
        self::assertStringContainsString('Sub-13', $texto);
        self::assertStringContainsString('Ginásio Central', $texto);
    }
}
