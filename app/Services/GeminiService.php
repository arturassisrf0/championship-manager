<?php

declare(strict_types=1);

namespace App\Services;

use Gemini\Contracts\ClientContract;
use Gemini\Data\GenerationConfig;
use Gemini\Data\Schema;
use Gemini\Enums\ResponseMimeType;
use Gemini\Exceptions\ErrorException as GeminiApiException;
use Gemini\Exceptions\TransporterException;
use Gemini\Exceptions\UnserializableResponse;
use Gemini\Responses\GenerativeModel\GenerateContentResponse;
use GuzzleHttp\Client as HttpClient;
use InvalidArgumentException;
use JsonException;
use TypeError;
use ValueError;

final class GeminiService implements GeminiResponseGenerator
{
    private const MODELO_PADRAO = 'gemini-3.5-flash-lite';
    private const TEMPO_LIMITE_SEGUNDOS = 30;
    private const TEMPO_CONEXAO_SEGUNDOS = 5;

    private ClientContract $cliente;
    private string $modelo;

    public function __construct(?ClientContract $cliente = null, ?string $modelo = null)
    {
        $modeloConfigurado = $modelo ?? ($_ENV['GEMINI_MODEL'] ?? self::MODELO_PADRAO);

        if (!is_string($modeloConfigurado)) {
            throw new GeminiServiceException('A configuração GEMINI_MODEL é inválida.');
        }

        $this->modelo = $this->validarModelo($modeloConfigurado);

        if ($cliente !== null) {
            $this->cliente = $cliente;
            return;
        }

        $chaveApi = $_ENV['GEMINI_API_KEY'] ?? '';

        if (!is_string($chaveApi) || trim($chaveApi) === '') {
            throw new GeminiServiceException('Configure GEMINI_API_KEY no ambiente do servidor.');
        }

        $clienteHttp = new HttpClient([
            'connect_timeout' => self::TEMPO_CONEXAO_SEGUNDOS,
            'timeout' => self::TEMPO_LIMITE_SEGUNDOS,
        ]);

        $this->cliente = \Gemini::factory()
            ->withApiKey($chaveApi)
            ->withHttpClient($clienteHttp)
            ->make();
    }

    public function generateResponse(string $prompt): string
    {
        if (trim($prompt) === '') {
            throw new InvalidArgumentException('Informe um texto para enviar ao Gemini.');
        }

        return $this->extrairTexto(
            $this->solicitarResposta(
                $prompt,
                new GenerationConfig(maxOutputTokens: 512)
            )
        );
    }

    public function generateStructuredResponse(string $prompt, Schema $schema): array
    {
        if (trim($prompt) === '') {
            throw new InvalidArgumentException('Informe um texto para enviar ao Gemini.');
        }

        $texto = $this->extrairTexto(
            $this->solicitarResposta(
                $prompt,
                new GenerationConfig(
                    maxOutputTokens: 4096,
                    temperature: 0.3,
                    responseMimeType: ResponseMimeType::APPLICATION_JSON,
                    responseSchema: $schema
                )
            )
        );

        return $this->decodificarJson($texto);
    }

    private function solicitarResposta(string $prompt, GenerationConfig $configuracao): GenerateContentResponse
    {
        try {
            return $this->cliente
                ->generativeModel($this->modelo)
                ->withGenerationConfig($configuracao)
                ->generateContent($prompt);
        } catch (GeminiApiException $erro) {
            $this->lancarErroApi($erro);
        } catch (TransporterException $erro) {
            $this->lancarErroTransporte($erro);
        } catch (UnserializableResponse | TypeError | ValueError $erro) {
            $this->lancarRespostaInvalida($erro);
        }
    }

    private function decodificarJson(string $texto): array
    {
        try {
            $dados = json_decode($texto, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $erro) {
            $this->lancarJsonInvalido($erro);
        }

        if (!is_array($dados) || array_is_list($dados)) {
            $this->lancarJsonInvalido();
        }

        return $dados;
    }

    private function lancarJsonInvalido(?JsonException $erro = null): never
    {
        error_log('A API Gemini retornou JSON estruturado inválido.');

        throw new GeminiServiceException(
            'O Gemini retornou uma resposta inválida. Tente novamente.',
            0,
            $erro
        );
    }

    private function lancarErroApi(GeminiApiException $erro): never
    {
        $codigo = $erro->getErrorCode();

        error_log(sprintf(
            'Gemini API recusou a solicitação: código %d, status %s.',
            $codigo,
            $erro->getErrorStatus()
        ));

        throw new GeminiServiceException(
            $this->mensagemDeErroApi($codigo),
            $codigo,
            $erro
        );
    }

    private function lancarErroTransporte(TransporterException $erro): never
    {
        $causa = $erro->getPrevious();
        $tipoCausa = $causa !== null ? get_class($causa) : 'desconhecida';
        error_log('Falha de comunicação com a API Gemini: ' . $tipoCausa . '.');

        throw new GeminiServiceException(
            'O Gemini não respondeu dentro do prazo. Tente novamente mais tarde.',
            0,
            $erro
        );
    }

    private function lancarRespostaInvalida(
        UnserializableResponse | TypeError | ValueError $erro
    ): never {
        error_log('A API Gemini retornou uma resposta em formato inválido.');

        throw new GeminiServiceException(
            'O Gemini retornou uma resposta inválida. Tente novamente.',
            0,
            $erro
        );
    }

    private function validarModelo(string $modelo): string
    {
        $modelo = trim($modelo);

        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,99}$/D', $modelo) !== 1) {
            throw new GeminiServiceException('A configuração GEMINI_MODEL é inválida.');
        }

        return $modelo;
    }

    private function extrairTexto(GenerateContentResponse $resposta): string
    {
        foreach ($resposta->candidates as $candidato) {
            $partesTexto = [];

            foreach ($candidato->content->parts as $parte) {
                if ($parte->text === null || $parte->thought === true) {
                    continue;
                }

                $partesTexto[] = $parte->text;
            }

            $texto = trim(implode("\n", $partesTexto));

            if ($texto !== '') {
                return $texto;
            }
        }

        throw new GeminiServiceException(
            'O Gemini não retornou texto. Reformule a solicitação e tente novamente.',
            502
        );
    }

    private function mensagemDeErroApi(int $codigo): string
    {
        return match ($codigo) {
            400 => 'O Gemini não aceitou a solicitação. Revise o texto enviado.',
            401, 403 => 'O Gemini recusou a autenticação. Verifique a chave e as permissões do projeto.',
            404 => 'O modelo configurado não foi encontrado. Confira GEMINI_MODEL.',
            429 => 'O limite de uso do Gemini foi atingido. Aguarde antes de tentar novamente.',
            default => $codigo >= 500
                ? 'O Gemini está temporariamente indisponível. Tente novamente mais tarde.'
                : 'Não foi possível gerar uma resposta com o Gemini.',
        };
    }
}
