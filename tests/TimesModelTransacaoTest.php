<?php

declare(strict_types=1);

use App\Models\TimesModel;
use PHPUnit\Framework\TestCase;

final class TimesModelTransacaoTest extends TestCase
{
    public function testRegistraTimeEAtletasDentroDaTransacaoRecebida(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec(
            'CREATE TABLE tb_times (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_campeonato INTEGER NOT NULL,
                nome TEXT NOT NULL,
                imagem_url TEXT NOT NULL
            )'
        );
        $pdo->exec(
            'CREATE TABLE tb_atletas (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nome TEXT NOT NULL,
                cpf TEXT NOT NULL,
                data_nascimento TEXT NOT NULL
            )'
        );
        $pdo->exec(
            'CREATE TABLE tb_time_atletas (
                id_time INTEGER NOT NULL,
                id_atleta INTEGER NOT NULL,
                numero INTEGER,
                posicao TEXT NOT NULL
            )'
        );

        $pdo->beginTransaction();
        $idTime = (new TimesModel())->registrarComAtletasNaTransacao(
            $pdo,
            7,
            'Estrela Azul',
            [[
                'nome' => 'Ana Silva',
                'cpf' => '52998224725',
                'data_nascimento' => '2010-03-10',
                'numero' => null,
                'posicao' => 'Ala',
            ]]
        );

        self::assertGreaterThan(0, $idTime);
        self::assertTrue($pdo->inTransaction());
        self::assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM tb_times')->fetchColumn());
        self::assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM tb_atletas')->fetchColumn());
        self::assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM tb_time_atletas')->fetchColumn());

        $pdo->rollBack();

        self::assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM tb_times')->fetchColumn());
        self::assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM tb_atletas')->fetchColumn());
        self::assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM tb_time_atletas')->fetchColumn());
    }

    public function testExigeTransacaoAtiva(): void
    {
        $this->expectException(LogicException::class);
        (new TimesModel())->registrarComAtletasNaTransacao(
            new PDO('sqlite::memory:'),
            7,
            'Estrela Azul',
            []
        );
    }
}
