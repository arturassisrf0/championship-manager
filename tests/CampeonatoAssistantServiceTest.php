<?php

declare(strict_types=1);

use App\Domain\ConfiguracaoAssistenteCampeonato;
use App\Services\CampeonatoAssistantService;
use App\Services\GeminiResponseGenerator;
use Gemini\Data\Schema;
use PHPUnit\Framework\TestCase;

final class CampeonatoAssistantServiceTest extends TestCase
{
    public function testRecalculaPendenciasNoServidorEConcluiConfiguracao(): void
    {
        $gerador = new RespostaEstruturadaFake([
            'mensagem' => 'A configuração está pronta para revisar.',
            'dados_coletados' => [
                'nome' => 'Copa Interclasse 2027',
                'data_inicio' => '2027-06-10',
                'data_fim' => null,
                'local' => 'Ginásio Municipal',
                'descricao' => '',
                'formato' => 'GRUPOS_MATA_MATA',
                'turnos' => 1,
                'quantidade_grupos' => 2,
                'classificados_por_grupo' => 2,
                'categoria' => 'Livre',
                'ano_referencia' => null,
            ],
            'informacoes_pendentes' => ['nome'],
            'proxima_etapa' => 'COLETAR_DADOS',
            'pronta_para_revisao' => false,
        ]);
        $servico = new CampeonatoAssistantService($gerador);

        $resultado = $servico->responder(
            'Quero uma Copa Interclasse no dia 10 de junho de 2027, no Ginásio Municipal, com grupos e mata-mata.',
            [],
            ConfiguracaoAssistenteCampeonato::inicial()
        );

        self::assertSame([], $resultado['informacoes_pendentes']);
        self::assertSame('REVISAR', $resultado['proxima_etapa']);
        self::assertTrue($resultado['pronta_para_revisao']);
        self::assertSame(2027, $resultado['configuracao']['data_inicio'] === '2027-06-10'
            ? ConfiguracaoAssistenteCampeonato::paraRevisao($resultado['configuracao'])['ano_referencia']
            : null);
    }

    public function testMantemDadosAnterioresQuandoOModeloRetornaNulos(): void
    {
        $configuracaoAtual = ConfiguracaoAssistenteCampeonato::mesclar(
            ConfiguracaoAssistenteCampeonato::inicial(),
            [
                'nome' => 'Copa do Bairro',
                'data_inicio' => '2027-07-01',
            ]
        );
        $gerador = new RespostaEstruturadaFake([
            'mensagem' => 'Qual será o local principal?',
            'dados_coletados' => [
                'nome' => null,
                'data_inicio' => null,
                'data_fim' => null,
                'local' => null,
                'descricao' => null,
                'formato' => null,
                'turnos' => null,
                'quantidade_grupos' => null,
                'classificados_por_grupo' => null,
                'categoria' => null,
                'ano_referencia' => null,
            ],
            'informacoes_pendentes' => ['local'],
            'proxima_etapa' => 'COLETAR_DADOS',
            'pronta_para_revisao' => false,
        ]);
        $servico = new CampeonatoAssistantService($gerador);

        $resultado = $servico->responder('Ainda estou decidindo.', [], $configuracaoAtual);

        self::assertSame('Copa do Bairro', $resultado['configuracao']['nome']);
        self::assertSame('2027-07-01', $resultado['configuracao']['data_inicio']);
        self::assertSame(['local', 'formato'], $resultado['informacoes_pendentes']);
    }
}

final class RespostaEstruturadaFake implements GeminiResponseGenerator
{
    public function __construct(private array $resposta)
    {
    }

    public function generateStructuredResponse(string $prompt, Schema $schema): array
    {
        return $this->resposta;
    }
}
