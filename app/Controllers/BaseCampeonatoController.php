<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\CampeonatosModel;

abstract class BaseCampeonatoController extends Controller
{
    protected function idValido(string $id): int|false
    {
        $v = filter_var($id, FILTER_VALIDATE_INT);
        return $v !== false && $v > 0 ? $v : false;
    }
    protected function campeonatoDoUsuario(int $id): array|false
    {
        return (new CampeonatosModel())->buscarPorIdEOrganizador($id, (int) $_SESSION['usuario_id']);
    }
    protected function garantirTokenCsrf(): void
    {
        if (empty($_SESSION['csrf_token']))
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    protected function validarTokenCsrf(): bool
    {
        $this->garantirTokenCsrf();
        $token = $_POST['csrf_token'] ?? '';
        return is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
    }
    protected function voltarComErro(int $id, string $mensagem): void
    {
        $_SESSION['erro_gerenciamento'] = $mensagem;
        header('Location: ' . BASE_URL . '/campeonatos/' . $id . '/gerenciar');
        exit;
    }
}
