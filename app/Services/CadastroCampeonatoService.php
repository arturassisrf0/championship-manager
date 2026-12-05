<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\CategoriaSub;
use App\Domain\CriteriosDesempate;
use App\Models\CampeonatosModel;
use App\Models\LocaisModel;
use PDO;
use RuntimeException;
use Throwable;

final class CadastroCampeonatoService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function registrar(
        array $dados,
        int $idOrganizador,
        string $imagemUrl,
        array $locais
    ): int {
        if (!$this->pdo->beginTransaction()) {
            throw new RuntimeException('Não foi possível iniciar o cadastro.');
        }

        try {
            $idCampeonato = $this->salvarCampeonato($dados, $idOrganizador, $imagemUrl);
            $this->salvarLocais($idCampeonato, $locais);
            $this->pdo->commit();

            return $idCampeonato;
        } catch (Throwable $erro) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $erro;
        }
    }

    private function salvarCampeonato(array $dados, int $idOrganizador, string $imagemUrl): int
    {
        $modelo = new CampeonatosModel($this->pdo);
        $id = $modelo->registrar(
            $dados['nome'],
            $dados['data_inicio'],
            $dados['data_fim'],
            $dados['local'],
            $dados['descricao'],
            $idOrganizador,
            $imagemUrl,
            $dados['formato'],
            $dados['turnos'],
            $dados['quantidade_grupos'],
            $dados['classificados_por_grupo'],
            $dados['categoria'],
            CategoriaSub::dataPadrao((string) $dados['ano_referencia']),
            CriteriosDesempate::PADRAO
        );

        if ($id === false) {
            throw new RuntimeException('O Model não conseguiu cadastrar o campeonato.');
        }

        return $id;
    }

    private function salvarLocais(int $idCampeonato, array $locais): void
    {
        $modelo = new LocaisModel($this->pdo);
        foreach ($locais as $local) {
            if (!$modelo->criar(
                $idCampeonato,
                $local['nome'],
                $local['endereco'],
                $local['ordem']
            )) {
                throw new RuntimeException('Não foi possível salvar um local do campeonato.');
            }
        }
    }
}
