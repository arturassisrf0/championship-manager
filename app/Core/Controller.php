<?php
namespace App\Core;

abstract class Controller
{
    protected function view(string $name, array $data = []): void
    {
        extract($data);
        require __DIR__ . '/../views/' . $name . '.php';
    }

    protected function exigirLogin(): void
    {
        $this->iniciarSessao();

        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        if (
            ($_SESSION['autenticado'] ?? false) !== true
            || !isset($_SESSION['usuario_id'])
            || !ctype_digit((string) $_SESSION['usuario_id'])
        ) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
        $this->garantirTokenCsrf();
    }

    protected function getRateLimiter(): RateLimiter
    {
        global $pdo;
        return new RateLimiter($pdo);
    }

    protected function iniciarSessao(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    protected function garantirTokenCsrf(): void
    {
        $this->iniciarSessao();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    protected function validarTokenCsrf(): bool
    {
        $this->garantirTokenCsrf();
        $token = $_POST['csrf_token'] ?? '';
        return is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
