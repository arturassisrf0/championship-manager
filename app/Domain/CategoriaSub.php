<?php

namespace App\Domain;

final class CategoriaSub
{
    public const OPCOES = [
        'Livre',
        'Sub-9',
        'Sub-11',
        'Sub-13',
        'Sub-15',
        'Sub-17',
        'Sub-20',
        'Veterano',
    ];

    public static function valida(string $categoria): bool
    {
        return in_array($categoria, self::OPCOES, true);
    }

    public static function dataPadrao(string $ano): string
    {
        return $ano . '-12-31';
    }

    public static function idadeEmAnos(\DateTimeImmutable $nascimento, \DateTimeImmutable $referencia): ?int
    {
        if ($nascimento > $referencia) {
            return null;
        }
        return $nascimento->diff($referencia)->y;
    }

    public static function idadeValida(string $categoria, int $idade): bool
    {
        if ($categoria === 'Livre') {
            return true;
        }
        if ($categoria === 'Veterano') {
            return $idade >= 40;
        }
        if (!str_starts_with($categoria, 'Sub-')) {
            return false;
        }
        $limite = filter_var(substr($categoria, 4), FILTER_VALIDATE_INT);
        return $limite !== false && $idade <= $limite;
    }

    public static function mensagemCategoria(string $categoria, int $idade): string
    {
        if (self::idadeValida($categoria, $idade)) {
            return '';
        }
        if ($categoria === 'Veterano') {
            return 'Este atleta tem ' . $idade . ' anos. Veterano exige pelo menos 40 anos.';
        }
        $limite = substr($categoria, 4);
        return 'Este atleta tem ' . $idade . ' anos e está fora da faixa máxima de ' . $limite . ' anos da categoria.';
    }
}
