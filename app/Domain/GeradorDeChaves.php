<?php

namespace App\Domain;

final class GeradorDeChaves
{
    public static function cruzamentos(array $porGrupo, int $classificados): array|false
    {
        ksort($porGrupo);
        $grupos = array_values($porGrupo);
        $quantidadeGrupos = count($grupos);
        if ($quantidadeGrupos < 2 || $classificados < 1) {
            return false;
        }
        $total = $quantidadeGrupos * $classificados;
        if (($total & ($total - 1)) !== 0) {
            return false;
        }
        foreach ($grupos as $grupo) {
            if (count($grupo) < $classificados) {
                return false;
            }
        }
        $pares = [];
        if ($classificados === 1) {
            for ($i = 0; $i < $quantidadeGrupos; $i += 2) {
                if (!isset($grupos[$i + 1])) {
                    return false;
                }
                $pares[] = [(int) $grupos[$i][0]['id'], (int) $grupos[$i + 1][0]['id']];
            }
            return $pares;
        }
        for ($i = 0; $i < $quantidadeGrupos / 2; $i++) {
            $grupoEsquerda = $grupos[$i];
            $grupoDireita = $grupos[$quantidadeGrupos - 1 - $i];
            for ($posicao = 0; $posicao < $classificados; $posicao++) {
                $primeiro = (int) $grupoEsquerda[$posicao]['id'];
                $segundo = (int) $grupoDireita[$classificados - 1 - $posicao]['id'];
                $pares[] = [$primeiro, $segundo];
            }
        }
        if (count($pares) * 2 !== $total) {
            return false;
        }
        return $pares;
    }
}
