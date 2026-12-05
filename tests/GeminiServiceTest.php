<?php

declare(strict_types=1);

use App\Services\GeminiService;
use App\Services\GeminiServiceException;
use Gemini\Exceptions\ErrorException as GeminiApiException;
use Gemini\Data\Schema;
use Gemini\Data\GenerationConfig;
use Gemini\Enums\DataType;
use Gemini\Enums\ResponseMimeType;
use Gemini\Responses\GenerativeModel\GenerateContentResponse;
use Gemini\Resources\GenerativeModel;
use Gemini\Testing\ClientFake;
use PHPUnit\Framework\TestCase;

final class GeminiServiceTest extends TestCase
{
    public function testGeraTextoComOModeloConfigurado(): void
    {
        $cliente = new ClientFake([
            $this->respostaComTexto('Um campeonato organiza jogos entre equipes.'),
        ]);
        $servico = new GeminiService($cliente, 'gemini-3.5-flash-lite');

        $resposta = $servico->generateResponse('Explique um campeonato.');

        self::assertSame('Um campeonato organiza jogos entre equipes.', $resposta);
        $cliente->assertSent(
            resource: GenerativeModel::class,
            model: 'gemini-3.5-flash-lite',
            callback: static fn (string $metodo, array $parametros): bool =>
                $metodo === 'generateContent'
                && $parametros[0] === 'Explique um campeonato.'
        );
    }

    public function testRejeitaPromptVazioSemChamarAApi(): void
    {
        $cliente = new ClientFake();
        $servico = new GeminiService($cliente, 'gemini-3.5-flash-lite');

        try {
            $servico->generateResponse('   ');
            self::fail('Era esperado rejeitar um prompt vazio.');
        } catch (\InvalidArgumentException $erro) {
            self::assertSame('Informe um texto para enviar ao Gemini.', $erro->getMessage());
        }

        $cliente->assertNothingSent();
    }

    public function testConverteLimiteDeUsoEmErroSeguro(): void
    {
        $erroApi = new GeminiApiException([
            'code' => 429,
            'message' => 'Rate limit details must not be shown.',
            'status' => 'RESOURCE_EXHAUSTED',
        ]);
        $cliente = new ClientFake([$erroApi]);
        $servico = new GeminiService($cliente, 'gemini-3.5-flash-lite');

        try {
            $servico->generateResponse('Explique um campeonato.');
            self::fail('Era esperado informar o limite de uso.');
        } catch (GeminiServiceException $erro) {
            self::assertSame(
                'O limite de uso do Gemini foi atingido. Aguarde antes de tentar novamente.',
                $erro->getMessage()
            );
            self::assertStringNotContainsString('Rate limit details', $erro->getMessage());
        }
    }

    public function testRejeitaRespostaSemTexto(): void
    {
        $cliente = new ClientFake([
            $this->respostaComTexto('  '),
        ]);
        $servico = new GeminiService($cliente, 'gemini-3.5-flash-lite');

        $this->expectException(GeminiServiceException::class);
        $this->expectExceptionMessage(
            'O Gemini não retornou texto. Reformule a solicitação e tente novamente.'
        );

        $servico->generateResponse('Explique um campeonato.');
    }

    public function testRetornaRespostaEstruturadaComoArray(): void
    {
        $cliente = new ClientFake([
            $this->respostaComTexto('{"resposta":"Copa Interclasse"}'),
        ]);
        $servico = new GeminiService($cliente, 'gemini-3.5-flash-lite');
        $schema = new Schema(
            DataType::OBJECT,
            properties: ['resposta' => new Schema(DataType::STRING)],
            required: ['resposta']
        );

        $resultado = $servico->generateStructuredResponse('Qual é o nome?', $schema);

        self::assertSame(['resposta' => 'Copa Interclasse'], $resultado);
        $cliente->assertSent(
            resource: GenerativeModel::class,
            model: 'gemini-3.5-flash-lite',
            callback: static fn (string $metodo, array $parametros): bool =>
                $metodo === 'generateContent'
                && $parametros[0] === 'Qual é o nome?'
        );
        $cliente->assertFunctionCalled(
            resource: GenerativeModel::class,
            model: 'gemini-3.5-flash-lite',
            callback: static fn (string $metodo, array $parametros): bool =>
                $metodo === 'withGenerationConfig'
                && $parametros[0] instanceof GenerationConfig
                && $parametros[0]->responseMimeType === ResponseMimeType::APPLICATION_JSON
                && $parametros[0]->responseSchema === $schema
        );
    }

    public function testRejeitaJsonEstruturadoInvalido(): void
    {
        $cliente = new ClientFake([
            $this->respostaComTexto('isso não é JSON'),
        ]);
        $servico = new GeminiService($cliente, 'gemini-3.5-flash-lite');
        $schema = new Schema(DataType::OBJECT);

        $this->expectException(GeminiServiceException::class);
        $this->expectExceptionMessage(
            'O Gemini retornou uma resposta inválida. Tente novamente.'
        );

        $servico->generateStructuredResponse('Responda em JSON.', $schema);
    }

    private function respostaComTexto(string $texto): GenerateContentResponse
    {
        return GenerateContentResponse::fake([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => $texto],
                        ],
                    ],
                ],
            ],
        ]);
    }
}
