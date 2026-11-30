<?php

declare(strict_types=1);

use App\Domain\CriteriosClassificacao;
use PHPUnit\Framework\TestCase;

final class CriteriosClassificacaoTest extends TestCase
{
    public function testAplicaPontosSaldoEGolsEmOrdem(): void
    {
        $linhas = [
            ['id'=>1,'nome'=>'Azul','pontos'=>6,'vitorias'=>2,'empates'=>0,'derrotas'=>0,'saldo'=>2,'gols_pro'=>4,'gols_contra'=>2,'cartoes_vermelhos'=>0,'cartoes_amarelos'=>0,'faltas'=>0],
            ['id'=>2,'nome'=>'Verde','pontos'=>6,'vitorias'=>2,'empates'=>0,'derrotas'=>0,'saldo'=>4,'gols_pro'=>5,'gols_contra'=>1,'cartoes_vermelhos'=>0,'cartoes_amarelos'=>0,'faltas'=>0],
        ];
        $ordenadas = CriteriosClassificacao::ordenar($linhas, ['PONTOS','VITORIAS','SALDO_GOLOS','GOLS_PRO','SORTEIO']);
        self::assertSame(2, (int) $ordenadas[0]['id']);
    }

    public function testMenosCartoesPodeDesempatar(): void
    {
        $linhas = [
            ['id'=>1,'nome'=>'Azul','pontos'=>3,'vitorias'=>1,'empates'=>0,'derrotas'=>1,'saldo'=>0,'gols_pro'=>1,'gols_contra'=>1,'cartoes_vermelhos'=>1,'cartoes_amarelos'=>0,'faltas'=>0],
            ['id'=>2,'nome'=>'Verde','pontos'=>3,'vitorias'=>1,'empates'=>0,'derrotas'=>1,'saldo'=>0,'gols_pro'=>1,'gols_contra'=>1,'cartoes_vermelhos'=>0,'cartoes_amarelos'=>0,'faltas'=>0],
        ];
        $ordenadas = CriteriosClassificacao::ordenar($linhas, ['PONTOS','CARTOES_VERMELHOS','SORTEIO']);
        self::assertSame(2, (int) $ordenadas[0]['id']);
    }
}
