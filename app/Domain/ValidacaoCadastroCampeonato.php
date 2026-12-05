<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use InvalidArgumentException;

final class ValidacaoCadastroCampeonato
{
    public static function validar(array $entrada): array
    {
        $dados = self::normalizar($entrada);
        self::validarCoerencia($dados);

        return $dados;
    }

    private static function normalizar(array $entrada): array
    {
        $dataInicio = self::data($entrada, 'data_inicio', false);
        $anoReferencia = self::anoReferencia($entrada, $dataInicio);

        return [
            'nome' => self::texto($entrada, 'nome', 255, true),
            'data_inicio' => $dataInicio,
            'data_fim' => self::data($entrada, 'data_fim', true),
            'local' => self::texto($entrada, 'local', 255, false),
            'descricao' => self::texto($entrada, 'descricao', 10000, false),
            'formato' => self::opcao($entrada, 'formato', FormatoCompeticao::OPCOES, 'PONTOS_CORRIDOS'),
            'turnos' => self::inteiro($entrada, 'turnos', [1, 2], 1),
            'quantidade_grupos' => self::inteiro($entrada, 'quantidade_grupos', range(1, 8), 2),
            'classificados_por_grupo' => self::inteiro(
                $entrada,
                'classificados_por_grupo',
                range(1, 8),
                2
            ),
            'categoria' => self::opcao($entrada, 'categoria', CategoriaSub::OPCOES, 'Livre'),
            'ano_referencia' => $anoReferencia,
            'data_referencia' => CategoriaSub::dataPadrao((string) $anoReferencia),
            'criterios_desempate' => CriteriosDesempate::PADRAO,
        ];
    }

    private static function validarCoerencia(array $dados): void
    {
        self::validarDatas($dados['data_inicio'], $dados['data_fim']);
        self::validarGrupos($dados['formato'], $dados['quantidade_grupos']);
    }

    private static function texto(
        array $entrada,
        string $campo,
        int $limite,
        bool $obrigatorio
    ): string {
        $valor = $entrada[$campo] ?? '';
        if (!\is_string($valor)) {
            throw new InvalidArgumentException('Confira os campos de texto informados.');
        }

        $valor = trim($valor);
        if ($obrigatorio && $valor === '' || mb_strlen($valor, 'UTF-8') > $limite) {
            throw new InvalidArgumentException('Confira o nome, o local e a descrição informados.');
        }

        return $valor;
    }

    private static function data(array $entrada, string $campo, bool $opcional): ?string
    {
        $valor = $entrada[$campo] ?? '';
        if (!\is_string($valor)) {
            throw new InvalidArgumentException('Informe datas válidas para o campeonato.');
        }

        $valor = trim($valor);
        if ($valor === '' && $opcional) {
            return null;
        }

        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        if ($data === false || $data->format('Y-m-d') !== $valor) {
            throw new InvalidArgumentException('Informe datas válidas para o campeonato.');
        }

        return $valor;
    }

    private static function opcao(array $entrada, string $campo, array $opcoes, string $padrao): string
    {
        $valor = $entrada[$campo] ?? $padrao;
        if (!\is_string($valor) || !\in_array($valor, $opcoes, true)) {
            throw new InvalidArgumentException('Escolha uma opção disponível no sistema.');
        }

        return $valor;
    }

    private static function inteiro(array $entrada, string $campo, array $opcoes, int $padrao): int
    {
        $valor = filter_var($entrada[$campo] ?? $padrao, FILTER_VALIDATE_INT);
        if (!\is_int($valor) || !\in_array($valor, $opcoes, true)) {
            throw new InvalidArgumentException('Confira as quantidades informadas.');
        }

        return $valor;
    }

    private static function anoReferencia(array $entrada, string $dataInicio): int
    {
        $ano = filter_var(
            $entrada['ano_referencia'] ?? substr($dataInicio, 0, 4),
            FILTER_VALIDATE_INT
        );
        if (!\is_int($ano) || $ano < 1900 || $ano > 2200) {
            throw new InvalidArgumentException('O ano de referência deve estar entre 1900 e 2200.');
        }

        return $ano;
    }

    private static function validarDatas(?string $inicio, ?string $fim): void
    {
        if ($inicio === null || $fim !== null && $fim < $inicio) {
            throw new InvalidArgumentException(
                'A data de término não pode ser anterior à data de início.'
            );
        }
    }

    private static function validarGrupos(string $formato, int $grupos): void
    {
        if (!FormatoCompeticao::gruposMataMataValidos($formato, $grupos)) {
            throw new InvalidArgumentException(
                'Para grupos e mata-mata, escolha 2, 4 ou 8 grupos.'
            );
        }
    }
}
