<?php

namespace App\Core;

final class Apresentacao
{
    public static function statusCampeonato(string $status): array
    {
        return match ($status) {
            'PLANEJADO' => ['Planejado', 'planejado'],
            'EM_ANDAMENTO' => ['Em andamento', 'andamento'],
            'FINALIZADO' => ['Finalizado', 'finalizado'],
            default => ['Desconhecido', 'neutro'],
        };
    }

    public static function statusPartida(string $status): array
    {
        return match ($status) {
            'AGENDADA' => ['Agendada', 'agendada'],
            'EM_ANDAMENTO' => ['Em andamento', 'andamento'],
            'FINALIZADA' => ['Encerrada', 'finalizada'],
            'CANCELADA' => ['Cancelada', 'cancelada'],
            default => ['Desconhecido', 'neutro'],
        };
    }

    public static function evento(string $tipo): string
    {
        return match ($tipo) {
            'GOL' => 'Gol',
            'CARTAO_AMARELO' => 'Cartão amarelo',
            'CARTAO_VERMELHO' => 'Cartão vermelho',
            default => 'Evento',
        };
    }

    public static function acaoEvento(string $tipo): string
    {
        return match ($tipo) {
            'GOL' => 'Gol',
            'CARTAO_AMARELO' => 'Cartão amarelo',
            'CARTAO_VERMELHO' => 'Cartão vermelho',
            default => 'Evento',
        };
    }
}
