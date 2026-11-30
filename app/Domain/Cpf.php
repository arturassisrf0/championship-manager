<?php

namespace App\Domain;

final class Cpf
{
    public static function apenasDigitos(string $cpf): string
    {
        return preg_replace('/\D/', '', $cpf) ?? '';
    }

    public static function valida(string $cpf): bool
    {
        $cpf = self::apenasDigitos($cpf);
        if (strlen($cpf) !== 11) {
            return false;
        }
        if (preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
            return false;
        }
        for ($digitoValidador = 9; $digitoValidador < 11; $digitoValidador++) {
            $soma = 0;
            for ($indice = 0; $indice < $digitoValidador; $indice++) {
                $soma += (int) $cpf[$indice] * (($digitoValidador + 1) - $indice);
            }
            $resto = ($soma * 10) % 11;
            if ($resto === 10) {
                $resto = 0;
            }
            if ($resto !== (int) $cpf[$digitoValidador]) {
                return false;
            }
        }
        return true;
    }

    public static function mascarado(string $cpf): string
    {
        $cpf = self::apenasDigitos($cpf);
        if (strlen($cpf) !== 11) {
            return '';
        }
        return '***.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-**';
    }
}
