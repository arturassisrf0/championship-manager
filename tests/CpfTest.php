<?php

declare(strict_types=1);

use App\Domain\Cpf;
use PHPUnit\Framework\TestCase;

final class CpfTest extends TestCase
{
    public function testValidaCpfComDigitosCorretos(): void
    {
        self::assertTrue(Cpf::valida('529.982.247-25'));
    }

    public function testRejeitaSequenciasRepetidas(): void
    {
        self::assertFalse(Cpf::valida('111.111.111-11'));
    }

    public function testRejeitaCpfComDigitoVerificadorErrado(): void
    {
        self::assertFalse(Cpf::valida('52998224724'));
    }

    public function testMascaraCpf(): void
    {
        self::assertSame('***.982.247-**', Cpf::mascarado('52998224725'));
    }
}
