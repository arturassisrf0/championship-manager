<?php

declare(strict_types=1);

use App\Domain\PerfilUsuario;
use PHPUnit\Framework\TestCase;

final class PerfilUsuarioTest extends TestCase
{
    public function testAceitaOsPerfisDisponiveis(): void
    {
        self::assertTrue(PerfilUsuario::valida(PerfilUsuario::ORGANIZADOR));
        self::assertTrue(PerfilUsuario::valida(PerfilUsuario::EQUIPE));
    }

    public function testRejeitaPerfilDesconhecido(): void
    {
        self::assertFalse(PerfilUsuario::valida('VISITANTE'));
    }
}
