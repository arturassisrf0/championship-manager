<?php

namespace App\Core;

use PDO;

final class RateLimiter
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function check(string $chave, string $tipo, int $limite = 5, int $intervaloSegundos = 600): bool
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM tb_tentativas 
            WHERE criada_em < NOW() - INTERVAL '" . (int)$intervaloSegundos . " seconds'
        ");
        $stmt->execute();

        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) 
            FROM tb_tentativas 
            WHERE chave = :chave AND tipo = :tipo
        ");
        $stmt->execute(['chave' => $chave, 'tipo' => $tipo]);
        $tentativas = (int) $stmt->fetchColumn();

        return $tentativas < $limite;
    }

    public function registrar(string $chave, string $tipo): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO tb_tentativas (chave, tipo) 
            VALUES (:chave, :tipo)
        ");
        $stmt->execute(['chave' => $chave, 'tipo' => $tipo]);
    }
}
