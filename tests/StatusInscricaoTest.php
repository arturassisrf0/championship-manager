<?php

declare(strict_types=1);

use App\Domain\StatusInscricao;
use PHPUnit\Framework\TestCase;

final class StatusInscricaoTest extends TestCase
{
    public function testPermiteEnvioGratuito(): void
    {
        self::assertTrue(StatusInscricao::podeTransitar(
            StatusInscricao::RASCUNHO,
            StatusInscricao::ENVIADA
        ));
    }

    public function testPermitePagamentoAntesDaConfirmacao(): void
    {
        self::assertTrue(StatusInscricao::podeTransitar(
            StatusInscricao::ENVIADA,
            StatusInscricao::PAGAMENTO_ENVIADO
        ));
        self::assertTrue(StatusInscricao::podeTransitar(
            StatusInscricao::PAGAMENTO_ENVIADO,
            StatusInscricao::CONFIRMADA
        ));
    }

    public function testNaoPermiteConfirmacaoDiretaDeConfirmada(): void
    {
        self::assertFalse(StatusInscricao::podeTransitar(
            StatusInscricao::CONFIRMADA,
            StatusInscricao::RECUSADA
        ));
    }
}
