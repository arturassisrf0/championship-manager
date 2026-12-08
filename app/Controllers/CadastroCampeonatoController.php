<?php

namespace App\Controllers;

use App\Core\UploadImagem;
use App\Domain\ValidacaoCadastroCampeonato;
use App\Models\CampeonatosModel;
use App\Models\User;
use App\Services\CadastroCampeonatoService;
use PDO;
use RuntimeException;
use Throwable;

class CadastroCampeonatoController extends BaseCampeonatoController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function showCreate(): void
    {
        $this->exigirLogin();
        $this->iniciarSessaoEPrepararCsrf();
        $this->renderForm();
    }

    public function create(): void
    {
        $this->exigirLogin();
        $this->iniciarSessaoEPrepararCsrf();

        if (!$this->validarTokenCsrf()) {
            $this->falharCadastro('Sessão expirada. Confira os dados e tente novamente.');
        }

        $dados = $this->validarDadosDoCadastro();
        $imagemUrl = $this->imagemDoCadastro();
        $idCampeonato = $this->registrarDadosDoCadastro($dados, $imagemUrl);
        $linkGerado = $this->criarLinkInicialInscricao($idCampeonato);

        unset($_SESSION['dados_campeonato'], $_SESSION['sucesso_campeonato']);
        $_SESSION['sucesso_gerenciamento'] = $linkGerado
            ? 'Campeonato criado. Compartilhe o link para as equipes se inscreverem.'
            : 'Campeonato criado. Gere o link de inscrição na aba Inscrições.';
        $this->redirecionarGerenciamento($idCampeonato);
    }

    private function criarLinkInicialInscricao(int $idCampeonato): bool
    {
        $token = bin2hex(random_bytes(32));
        $ok = (new CampeonatosModel())->salvarLinkInscricao(
            $idCampeonato,
            (int) $_SESSION['usuario_id'],
            hash('sha256', $token),
            null,
            0.0
        );
        if ($ok) {
            $_SESSION['link_inscricao'][$idCampeonato] = BASE_URL . '/inscricao/' . rawurlencode($token);
        }
        return $ok;
    }

    private function iniciarSessaoEPrepararCsrf(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    private function validarDadosDoCadastro(): array
    {
        try {
            $dados = ValidacaoCadastroCampeonato::validar($_POST);
        } catch (\InvalidArgumentException $erro) {
            $this->falharCadastro($erro->getMessage());
        }

        $_SESSION['dados_campeonato'] = $this->dadosParaFormulario($dados);

        return $dados;
    }

    private function imagemDoCadastro(): string
    {
        $upload = UploadImagem::salvar($_FILES['imagem_arquivo'] ?? null, 'campeonatos');
        if ($upload === false) {
            $this->falharCadastro(
                'Imagem inválida: use JPG, PNG ou WebP com até 5 MB. Selecione novamente.'
            );
        }

        return \is_string($upload) ? $upload : '';
    }

    private function registrarDadosDoCadastro(array $dados, string $imagemUrl): int
    {
        try {
            $servico = new CadastroCampeonatoService($this->pdo);

            return $servico->registrar(
                $dados,
                (int) $_SESSION['usuario_id'],
                $imagemUrl,
                $this->locaisDoPost()
            );
        } catch (Throwable $erro) {
            error_log('Falha ao criar campeonato: ' . \get_class($erro));
            $this->falharCadastro(
                'Não foi possível criar o campeonato. Confira os dados e tente novamente.'
            );
            throw $erro;
        }
    }

    private function renderForm(): void
    {
        $erro = $_SESSION['erro_campeonato'] ?? null;
        $sucesso = $_SESSION['sucesso_campeonato'] ?? null;
        $dados = $_SESSION['dados_campeonato'] ?? [];
        unset($_SESSION['erro_campeonato'], $_SESSION['sucesso_campeonato'], $_SESSION['dados_campeonato']);

        $modeloUsuario = new User();
        $usuario = $modeloUsuario->buscarPorId((int) $_SESSION['usuario_id']);
        $primeiraLetra = $usuario ? mb_substr($usuario['nome'], 0, 1, 'UTF-8') : '';

        $this->view('layouts/FormRegistrarCampeonato', [
            'erro' => $erro,
            'sucesso' => $sucesso,
            'dados' => $dados,
            'csrfToken' => $_SESSION['csrf_token'],
            'usuario' => $usuario,
            'primeiraLetra' => $primeiraLetra,
        ]);
    }

    private function locaisDoPost(): array
    {
        $nomes = $_POST['local_nome'] ?? [];
        $enderecos = $_POST['local_endereco'] ?? [];
        $ordens = $_POST['local_ordem'] ?? [];
        if (!\is_array($nomes) || !\is_array($enderecos) || !\is_array($ordens)) {
            throw new RuntimeException('Confira os locais informados.');
        }

        $nomes = array_values($nomes);
        $enderecos = array_values($enderecos);
        $ordens = array_values($ordens);
        $locais = [];

        foreach ($nomes as $indice => $nome) {
            $local = $this->localDoPost(
                $nome,
                $enderecos[$indice] ?? '',
                $ordens[$indice] ?? $indice + 1,
                $indice + 1
            );
            if ($local !== null) {
                $locais[] = $local;
            }
        }

        return $locais;
    }

    private function localDoPost(
        mixed $nome,
        mixed $endereco,
        mixed $ordem,
        int $ordemPadrao
    ): ?array {
        if (!\is_string($nome)) {
            throw new RuntimeException('Confira os nomes dos locais.');
        }

        $nome = trim($nome);
        if ($nome === '') {
            return null;
        }

        $ordem = filter_var($ordem ?? $ordemPadrao, FILTER_VALIDATE_INT);
        if (
            !\is_string($endereco)
            || mb_strlen($nome, 'UTF-8') > 255
            || mb_strlen($endereco, 'UTF-8') > 255
            || !\is_int($ordem)
            || $ordem < 1
        ) {
            throw new RuntimeException('Confira os dados dos locais.');
        }

        return [
            'nome' => $nome,
            'endereco' => trim($endereco),
            'ordem' => $ordem,
        ];
    }

    private function dadosParaFormulario(array $dados): array
    {
        foreach ([
            'nome',
            'data_inicio',
            'data_fim',
            'local',
            'descricao',
            'formato',
            'turnos',
            'quantidade_grupos',
            'classificados_por_grupo',
            'categoria',
            'ano_referencia',
        ] as $campo) {
            $valor = $dados[$campo] ?? '';
            $dados[$campo] = \is_string($valor) || \is_int($valor) ? (string) $valor : '';
        }

        foreach (['local_nome', 'local_endereco', 'local_ordem'] as $campo) {
            $valores = $_POST[$campo] ?? [];
            $dados[$campo] = \is_array($valores)
                ? array_values(array_filter($valores, 'is_string'))
                : [];
        }

        return $dados;
    }

    private function falharCadastro(string $mensagem): void
    {
        $_SESSION['erro_campeonato'] = $mensagem;
        $_SESSION['dados_campeonato'] = $this->dadosParaFormulario($_POST);
        header('Location: ' . BASE_URL . '/registrar-campeonato');
        exit;
    }

    private function redirecionarGerenciamento(int $idCampeonato): void
    {
        header('Location: ' . BASE_URL . '/campeonatos/' . $idCampeonato . '/gerenciar#inscricoes');
        exit;
    }
}
