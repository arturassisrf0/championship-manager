<?php

namespace App\Domain;

final class PerfilUsuario
{
    public const ORGANIZADOR = 'ORGANIZADOR';
    public const EQUIPE = 'EQUIPE';

    public static function valida(string $perfil): bool
    {
        return in_array($perfil, [self::ORGANIZADOR, self::EQUIPE], true);
    }
}
