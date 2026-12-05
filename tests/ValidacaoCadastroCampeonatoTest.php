<?php

declare(strict_types=1);

use App\Domain\ValidacaoCadastroCampeonato;
use PHPUnit\Framework\TestCase;

final class ValidacaoCadastroCampeonatoTest extends TestCase
{
    public function testValidaConfiguracaoCompletaParaCriacao(): void
    {
        $dados = ValidacaoCadastroCampeonato::validar($this->entrada([
            'formato' => 'MATA_MATA',
        ]));

        self::assertSame('Copa Teste', $dados['nome']);
        self::assertSame('2027-06-10', $dados['data_inicio']);
        self::assertNull($dados['data_fim']);
        self::assertSame('', $dados['local']);
        self::assertSame(2027, $dados['ano_referencia']);
        self::assertSame('2027-12-31', $dados['data_referencia']);
    }

    public function testRejeitaConfiguracaoIncompleta(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ValidacaoCadastroCampeonato::validar($this->entrada(['nome' => '']));
    }

    public function testRejeitaFormatoQueNaoExiste(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ValidacaoCadastroCampeonato::validar($this->entrada(['formato' => 'CORRIDA_INVALIDA']));
    }

    public function testRejeitaTresGruposNoFormatoComMataMata(): void
    {
        $this->expectExceptionMessage('Para grupos e mata-mata, escolha 2, 4 ou 8 grupos.');
        ValidacaoCadastroCampeonato::validar($this->entrada([
            'formato' => 'GRUPOS_MATA_MATA',
            'quantidade_grupos' => '3',
        ]));
    }

    private function entrada(array $sobrescritos = []): array
    {
        return array_replace([
            'nome' => 'Copa Teste',
            'data_inicio' => '2027-06-10',
            'data_fim' => '',
            'local' => '',
            'descricao' => '',
            'formato' => 'PONTOS_CORRIDOS',
            'turnos' => '1',
            'quantidade_grupos' => '2',
            'classificados_por_grupo' => '2',
            'categoria' => 'Livre',
            'ano_referencia' => '2027',
        ], $sobrescritos);
    }
}
