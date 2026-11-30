<?php

declare(strict_types=1);

use App\Domain\CategoriaSub;
use PHPUnit\Framework\TestCase;

final class CategoriaSubTest extends TestCase
{
    public function testAceitaCategoriasConhecidas(): void
    {
        self::assertTrue(CategoriaSub::valida('Sub-13'));
        self::assertFalse(CategoriaSub::valida('Sub-12'));
    }

    public function testCalculaIdadeNaDataDeReferencia(): void
    {
        $nascimento = new DateTimeImmutable('2015-06-10');
        $referencia = new DateTimeImmutable('2026-12-31');
        self::assertSame(11, CategoriaSub::idadeEmAnos($nascimento, $referencia));
    }

    public function testSubAceitaIdadeNaFaixa(): void
    {
        self::assertTrue(CategoriaSub::idadeValida('Sub-13', 13));
        self::assertFalse(CategoriaSub::idadeValida('Sub-13', 14));
    }

    public function testVeteranoExigeQuarentaAnos(): void
    {
        self::assertTrue(CategoriaSub::idadeValida('Veterano', 40));
        self::assertFalse(CategoriaSub::idadeValida('Veterano', 39));
    }
}
