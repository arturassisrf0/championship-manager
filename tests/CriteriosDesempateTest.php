<?php

declare(strict_types=1);

use App\Domain\CriteriosDesempate;
use PHPUnit\Framework\TestCase;

final class CriteriosDesempateTest extends TestCase
{
    public function testNormalizaListaValida(): void
    {
        $lista = ['PONTOS', 'VITORIAS', 'PONTOS', 'SALDO_GOLOS'];
        self::assertSame(['PONTOS', 'VITORIAS', 'SALDO_GOLOS'], CriteriosDesempate::normalizar($lista));
    }

    public function testRejeitaOpcaoDesconhecida(): void
    {
        self::assertNull(CriteriosDesempate::normalizar(['PONTOS', 'CRITERIO_INVALIDO']));
    }

    public function testPadraoEstaDisponivel(): void
    {
        self::assertNotNull(json_decode(CriteriosDesempate::jsonPadrao(), true));
    }
}
