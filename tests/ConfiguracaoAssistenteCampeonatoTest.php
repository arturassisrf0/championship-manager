<?php

declare(strict_types=1);

use App\Domain\ConfiguracaoAssistenteCampeonato;
use PHPUnit\Framework\TestCase;

final class ConfiguracaoAssistenteCampeonatoTest extends TestCase
{
    public function testIniciaComCamposObrigatoriosPendentesEDefaultsDoCadastro(): void
    {
        $configuracao = ConfiguracaoAssistenteCampeonato::inicial();

        self::assertSame(
            ['nome', 'data_inicio', 'local', 'formato'],
            ConfiguracaoAssistenteCampeonato::camposPendentes($configuracao)
        );
        self::assertSame(1, $configuracao['turnos']);
        self::assertSame(2, $configuracao['quantidade_grupos']);
        self::assertSame('Livre', $configuracao['categoria']);
        self::assertArrayNotHasKey('quantidade_equipes', $configuracao);
    }

    public function testPreparaConfiguracaoCompletaEAplicaAnoPadrao(): void
    {
        $configuracao = ConfiguracaoAssistenteCampeonato::mesclar(
            ConfiguracaoAssistenteCampeonato::inicial(),
            [
                'nome' => 'Copa Interclasse 2027',
                'data_inicio' => '2027-06-10',
                'local' => 'Ginásio Municipal',
                'formato' => 'GRUPOS_MATA_MATA',
            ]
        );

        self::assertTrue(ConfiguracaoAssistenteCampeonato::prontaParaRevisao($configuracao));
        self::assertSame(2027, ConfiguracaoAssistenteCampeonato::paraRevisao($configuracao)['ano_referencia']);
    }

    public function testRejeitaGrupoIncompativelComGruposEMataMata(): void
    {
        $erros = [];

        $configuracao = ConfiguracaoAssistenteCampeonato::mesclar(
            ConfiguracaoAssistenteCampeonato::inicial(),
            [
                'nome' => 'Copa Interclasse',
                'formato' => 'GRUPOS_MATA_MATA',
                'quantidade_grupos' => 3,
            ],
            $erros
        );

        self::assertSame('Copa Interclasse', $configuracao['nome']);
        self::assertSame(2, $configuracao['quantidade_grupos']);
        self::assertContains(
            'Para grupos e mata-mata, escolha 2, 4 ou 8 grupos.',
            $erros
        );
    }

    public function testRejeitaTerminoAnteriorAoInicio(): void
    {
        $erros = [];

        $configuracao = ConfiguracaoAssistenteCampeonato::mesclar(
            ConfiguracaoAssistenteCampeonato::inicial(),
            [
                'data_inicio' => '2027-06-10',
                'data_fim' => '2027-06-09',
            ],
            $erros
        );

        self::assertSame('2027-06-10', $configuracao['data_inicio']);
        self::assertNull($configuracao['data_fim']);
        self::assertContains(
            'A data de término não pode ser anterior à data de início.',
            $erros
        );
    }
}
