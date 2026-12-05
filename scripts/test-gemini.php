<?php

declare(strict_types=1);

use App\Services\GeminiService;
use App\Services\GeminiServiceException;
use Dotenv\Dotenv;

$raizProjeto = dirname(__DIR__);

require $raizProjeto . '/vendor/autoload.php';

Dotenv::createMutable($raizProjeto)->safeLoad();

try {
    $servico = new GeminiService();
    $resposta = $servico->generateResponse(
        'Explique brevemente o que é um campeonato de futsal.'
    );

    fwrite(STDOUT, $resposta . PHP_EOL);
} catch (GeminiServiceException $erro) {
    fwrite(STDERR, $erro->getMessage() . PHP_EOL);
    exit(1);
}
