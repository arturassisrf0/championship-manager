<?php

namespace App\Domain;

final class StatusInscricao
{
    public const RASCUNHO = 'RASCUNHO';
    public const ENVIADA = 'ENVIADA';
    public const PAGAMENTO_ENVIADO = 'PAGAMENTO_ENVIADO';
    public const CONFIRMADA = 'CONFIRMADA';
    public const RECUSADA = 'RECUSADA';

    public static function podeTransitar(string $atual, string $proximo): bool
    {
        $permitidas = [
            self::RASCUNHO => [self::ENVIADA, self::PAGAMENTO_ENVIADO, self::RECUSADA],
            self::ENVIADA => [self::PAGAMENTO_ENVIADO, self::CONFIRMADA, self::RECUSADA],
            self::PAGAMENTO_ENVIADO => [self::CONFIRMADA, self::RECUSADA],
            self::CONFIRMADA => [],
            self::RECUSADA => [self::RASCUNHO],
        ];
        return in_array($proximo, $permitidas[$atual] ?? [], true);
    }

    public static function podeConfirmar(string $status, float $valor, bool $temComprovante): bool
    {
        if (!in_array($status, [self::ENVIADA, self::PAGAMENTO_ENVIADO], true)) {
            return false;
        }

        if ($valor > 0) {
            return $status === self::PAGAMENTO_ENVIADO && $temComprovante;
        }

        return true;
    }

    public static function etiqueta(string $status): string
    {
        return match ($status) {
            self::RASCUNHO => 'Rascunho',
            self::ENVIADA => 'Enviada',
            self::PAGAMENTO_ENVIADO => 'Pagamento enviado',
            self::CONFIRMADA => 'Confirmada',
            self::RECUSADA => 'Recusada',
            default => 'Desconhecida',
        };
    }
}
