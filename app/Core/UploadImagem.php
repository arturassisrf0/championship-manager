<?php

namespace App\Core;

final class UploadImagem
{
    private const TAMANHO_MAXIMO = 5_000_000;
    private const TIPOS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function salvar(?array $arquivo, string $categoria): string|false|null
    {
        if ($arquivo === null || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !isset($arquivo['tmp_name'], $arquivo['size'])
            || (int) $arquivo['size'] < 1
            || (int) $arquivo['size'] > self::TAMANHO_MAXIMO
            || !is_uploaded_file($arquivo['tmp_name'])) {
            return false;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $tipo = $finfo->file($arquivo['tmp_name']);
        if (!isset(self::TIPOS[$tipo]) || @getimagesize($arquivo['tmp_name']) === false) {
            return false;
        }

        $categoria = in_array($categoria, ['campeonatos', 'times'], true) ? $categoria : 'outros';
        $pasta = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $categoria;
        if (!is_dir($pasta) && !mkdir($pasta, 0755, true) && !is_dir($pasta)) {
            return false;
        }

        $nome = bin2hex(random_bytes(16)) . '.' . self::TIPOS[$tipo];
        if (!move_uploaded_file($arquivo['tmp_name'], $pasta . DIRECTORY_SEPARATOR . $nome)) {
            return false;
        }

        return BASE_URL . '/uploads/' . $categoria . '/' . $nome;
    }
}
