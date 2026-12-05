<?php

declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;

final class ConfiguracaoAssistenteCampeonato
{
    public const ROTULOS_PENDENTES = [
        'nome' => 'nome do campeonato',
        'data_inicio' => 'data de início',
        'local' => 'local principal',
        'formato' => 'formato de disputa',
    ];

    public static function inicial(): array
    {
        return [
            'nome' => null,
            'data_inicio' => null,
            'data_fim' => null,
            'local' => null,
            'descricao' => '',
            'formato' => null,
            'turnos' => 1,
            'quantidade_grupos' => 2,
            'classificados_por_grupo' => 2,
            'categoria' => 'Livre',
            'ano_referencia' => null,
        ];
    }

    public static function mesclar(array $atual, array $novosDados, array &$erros = []): array
    {
        $configuracao = array_replace(self::inicial(), $atual);
        $erros = [];

        foreach (array_keys(self::inicial()) as $campo) {
            if (!array_key_exists($campo, $novosDados) || $novosDados[$campo] === null) {
                continue;
            }

            try {
                self::atualizarCampo($configuracao, $campo, $novosDados[$campo]);
            } catch (InvalidArgumentException $erro) {
                $erros[] = $erro->getMessage();
            }
        }

        self::validarCoerencia($configuracao, $atual, $novosDados, $erros);

        return $configuracao;
    }

    public static function camposPendentes(array $configuracao): array
    {
        $pendentes = [];

        foreach (self::ROTULOS_PENDENTES as $campo => $rotulo) {
            if (!is_string($configuracao[$campo] ?? null) || trim($configuracao[$campo]) === '') {
                $pendentes[] = $campo;
            }
        }

        return $pendentes;
    }

    public static function prontaParaRevisao(array $configuracao): bool
    {
        return self::camposPendentes($configuracao) === [];
    }

    public static function paraRevisao(array $configuracao): array
    {
        if (
            $configuracao['ano_referencia'] === null
            && self::dataValida($configuracao['data_inicio'] ?? null)
        ) {
            $configuracao['ano_referencia'] = (int) substr($configuracao['data_inicio'], 0, 4);
        }

        return $configuracao;
    }

    private static function atualizarCampo(array &$configuracao, string $campo, mixed $valor): void
    {
        switch ($campo) {
            case 'nome':
            case 'local':
                self::atualizarTextoObrigatorio($configuracao, $campo, $valor);
                break;
            case 'data_inicio':
                self::atualizarData($configuracao, $campo, $valor, false);
                break;
            case 'data_fim':
                self::atualizarData($configuracao, $campo, $valor, true);
                break;
            case 'descricao':
                self::atualizarDescricao($configuracao, $valor);
                break;
            case 'formato':
                self::atualizarOpcao($configuracao, $campo, $valor, FormatoCompeticao::OPCOES);
                break;
            case 'categoria':
                self::atualizarOpcao($configuracao, $campo, $valor, CategoriaSub::OPCOES);
                break;
            case 'turnos':
                self::atualizarInteiro($configuracao, $campo, $valor, [1, 2]);
                break;
            case 'quantidade_grupos':
                self::atualizarInteiro($configuracao, $campo, $valor, range(1, 8));
                break;
            case 'classificados_por_grupo':
                self::atualizarInteiro($configuracao, $campo, $valor, range(1, 8));
                break;
            case 'ano_referencia':
                self::atualizarAno($configuracao, $valor);
                break;
        }
    }

    private static function atualizarTextoObrigatorio(
        array &$configuracao,
        string $campo,
        mixed $valor
    ): void {
        if (!is_string($valor)) {
            throw new InvalidArgumentException('Confira o nome e o local informados.');
        }

        $valor = trim($valor);
        if ($valor === '') {
            return;
        }

        if (mb_strlen($valor, 'UTF-8') > 255) {
            throw new InvalidArgumentException('O nome e o local podem ter até 255 caracteres.');
        }

        $configuracao[$campo] = $valor;
    }

    private static function atualizarData(
        array &$configuracao,
        string $campo,
        mixed $valor,
        bool $opcional
    ): void {
        if (!is_string($valor)) {
            throw new InvalidArgumentException('Informe as datas no formato dia, mês e ano.');
        }

        $valor = trim($valor);
        if ($valor === '' && $opcional) {
            $configuracao[$campo] = null;
            return;
        }

        if (!self::dataValida($valor)) {
            throw new InvalidArgumentException('Informe uma data válida para o campeonato.');
        }

        $configuracao[$campo] = $valor;
    }

    private static function atualizarDescricao(array &$configuracao, mixed $valor): void
    {
        if (!is_string($valor) || mb_strlen($valor, 'UTF-8') > 10000) {
            throw new InvalidArgumentException('A descrição pode ter no máximo 10.000 caracteres.');
        }

        $configuracao['descricao'] = trim($valor);
    }

    private static function atualizarOpcao(
        array &$configuracao,
        string $campo,
        mixed $valor,
        array $opcoes
    ): void {
        if (!is_string($valor) || !in_array($valor, $opcoes, true)) {
            throw new InvalidArgumentException('Escolha uma opção disponível no sistema.');
        }

        $configuracao[$campo] = $valor;
    }

    private static function atualizarInteiro(
        array &$configuracao,
        string $campo,
        mixed $valor,
        array $opcoes
    ): void {
        if (!is_int($valor) || !in_array($valor, $opcoes, true)) {
            throw new InvalidArgumentException('Confira as quantidades informadas.');
        }

        $configuracao[$campo] = $valor;
    }

    private static function atualizarAno(array &$configuracao, mixed $valor): void
    {
        if (!is_int($valor) || $valor < 1900 || $valor > 2200) {
            throw new InvalidArgumentException('O ano de referência deve estar entre 1900 e 2200.');
        }

        $configuracao['ano_referencia'] = $valor;
    }

    private static function validarCoerencia(
        array &$configuracao,
        array $atual,
        array $novosDados,
        array &$erros
    ): void {
        self::validarDatasCoerentes($configuracao, $atual, $novosDados, $erros);
        self::validarGruposCoerentes($configuracao, $atual, $novosDados, $erros);
        $erros = array_values(array_unique($erros));
    }

    private static function validarDatasCoerentes(
        array &$configuracao,
        array $atual,
        array $novosDados,
        array &$erros
    ): void {
        $inicio = $configuracao['data_inicio'];
        $fim = $configuracao['data_fim'];

        if ($fim === null || $inicio === null || $fim >= $inicio) {
            return;
        }

        $campoNovo = isset($novosDados['data_fim']) ? 'data_fim' : 'data_inicio';
        $configuracao[$campoNovo] = $atual[$campoNovo] ?? null;
        $erros[] = 'A data de término não pode ser anterior à data de início.';
    }

    private static function validarGruposCoerentes(
        array &$configuracao,
        array $atual,
        array $novosDados,
        array &$erros
    ): void {
        $formato = (string) $configuracao['formato'];
        $quantidade = (int) $configuracao['quantidade_grupos'];

        if (FormatoCompeticao::gruposMataMataValidos($formato, $quantidade)) {
            return;
        }

        $campoNovo = isset($novosDados['quantidade_grupos'])
            ? 'quantidade_grupos'
            : 'formato';
        $configuracao[$campoNovo] = $atual[$campoNovo] ?? self::inicial()[$campoNovo];
        $erros[] = 'Para grupos e mata-mata, escolha 2, 4 ou 8 grupos.';
    }

    private static function dataValida(mixed $data): bool
    {
        if (!is_string($data)) {
            return false;
        }

        $dataObjeto = \DateTimeImmutable::createFromFormat('!Y-m-d', $data);

        return $dataObjeto !== false && $dataObjeto->format('Y-m-d') === $data;
    }
}
