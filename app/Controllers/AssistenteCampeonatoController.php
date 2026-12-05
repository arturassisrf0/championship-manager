<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Domain\ConfiguracaoAssistenteCampeonato;
use App\Models\CampeonatoAssistenteModel;
use App\Services\CampeonatoAssistantService;
use App\Services\GeminiService;
use App\Services\GeminiServiceException;
use PDO;
use PDOException;
use RuntimeException;
use UnexpectedValueException;

final class AssistenteCampeonatoController extends Controller
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $this->exigirLogin();
        $this->redirecionarEquipe();

        $idUsuario = (int) $_SESSION['usuario_id'];
        $modelo = new CampeonatoAssistenteModel($this->pdo);
        $conversas = $modelo->listarRecentes($idUsuario);
        [$conversa, $erro] = $this->selecionarConversa($modelo, $idUsuario, $conversas);
        $mensagens = $this->mensagensDaConversa($modelo, $conversa, $idUsuario);
        $configuracao = $conversa['configuracao'] ?? ConfiguracaoAssistenteCampeonato::inicial();

        $this->view('assistente-campeonato/index', [
            'csrfToken' => $_SESSION['csrf_token'],
            'conversas' => $conversas,
            'conversa' => $conversa,
            'mensagens' => $mensagens,
            'configuracao' => $configuracao,
            'pendentes' => ConfiguracaoAssistenteCampeonato::camposPendentes($configuracao),
            'erro' => $erro,
        ]);
    }

    public function criar(): void
    {
        $this->exigirLogin();
        if (!$this->acessoApiPermitido()) {
            return;
        }

        $mensagemInicial = 'Olá! Vou ajudar você a preparar o campeonato. Qual será o nome dele?';

        try {
            $idConversa = (new CampeonatoAssistenteModel($this->pdo))->criar(
                (int) $_SESSION['usuario_id'],
                ConfiguracaoAssistenteCampeonato::inicial(),
                $mensagemInicial
            );
        } catch (PDOException $erro) {
            error_log('Falha ao iniciar conversa do assistente: ' . get_class($erro));
            $this->responderJson(500, ['erro' => 'Não foi possível iniciar a conversa. Tente novamente.']);
            return;
        }

        $this->responderJson(201, [
            'conversa_id' => $idConversa,
            'titulo' => 'Nova configuração',
            'mensagens' => [
                ['autor' => 'ASSISTENTE', 'conteudo' => $mensagemInicial],
            ],
            'configuracao' => ConfiguracaoAssistenteCampeonato::inicial(),
            'informacoes_pendentes' => array_keys(
                ConfiguracaoAssistenteCampeonato::ROTULOS_PENDENTES
            ),
            'proxima_etapa' => 'COLETAR_DADOS',
            'pronta_para_revisao' => false,
        ]);
    }

    public function enviarMensagem(string $id): void
    {
        $this->exigirLogin();
        if (!$this->acessoApiPermitido()) {
            return;
        }

        $entrada = $this->validarEntradaMensagem($id);
        if ($entrada === false) {
            return;
        }

        $this->processarMensagem($entrada['id'], $entrada['mensagem']);
    }

    private function selecionarConversa(
        CampeonatoAssistenteModel $modelo,
        int $idUsuario,
        array $conversas
    ): array {
        $solicitado = filter_var($_GET['conversa'] ?? null, FILTER_VALIDATE_INT);
        if ($solicitado !== false && $solicitado !== null) {
            $conversa = $modelo->buscarPorIdEUsuario((int) $solicitado, $idUsuario);
            $erro = $conversa === false
                ? 'Essa conversa não foi encontrada. Escolha uma conversa da lista ou inicie outra.'
                : null;

            return [$conversa, $erro];
        }

        if ($conversas === []) {
            return [false, null];
        }

        return [
            $modelo->buscarPorIdEUsuario((int) $conversas[0]['id'], $idUsuario),
            null,
        ];
    }

    private function mensagensDaConversa(
        CampeonatoAssistenteModel $modelo,
        array|false $conversa,
        int $idUsuario
    ): array {
        if ($conversa === false) {
            return [];
        }

        return $modelo->listarMensagens((int) $conversa['id'], $idUsuario);
    }

    private function validarEntradaMensagem(string $id): array|false
    {
        $idConversa = filter_var($id, FILTER_VALIDATE_INT);
        $mensagem = $_POST['mensagem'] ?? null;

        if (
            $idConversa === false
            || $idConversa < 1
            || !is_string($mensagem)
            || trim($mensagem) === ''
            || mb_strlen(trim($mensagem), 'UTF-8') > 1000
        ) {
            $this->responderJson(422, [
                'erro' => 'Escreva uma mensagem de até 1.000 caracteres para continuar.',
            ]);

            return false;
        }

        return ['id' => $idConversa, 'mensagem' => trim($mensagem)];
    }

    private function processarMensagem(int $idConversa, string $mensagem): void
    {
        $idUsuario = (int) $_SESSION['usuario_id'];
        $modelo = new CampeonatoAssistenteModel($this->pdo);

        try {
            $conversa = $modelo->buscarPorIdEUsuario($idConversa, $idUsuario);
            if ($conversa === false) {
                $this->responderJson(404, ['erro' => 'Essa conversa não foi encontrada.']);
                return;
            }

            $resultado = $this->gerarERegistrarResposta(
                $modelo,
                $conversa,
                $idConversa,
                $idUsuario,
                $mensagem
            );
            $this->responderJson(200, $resultado);
        } catch (GeminiServiceException $erro) {
            $this->responderFalhaGemini($erro);
        } catch (UnexpectedValueException $erro) {
            error_log('Resposta estruturada inválida no assistente: ' . get_class($erro));
            $this->responderJson(
                502,
                ['erro' => 'O assistente não conseguiu interpretar a resposta. Tente novamente.']
            );
            return;
        } catch (PDOException $erro) {
            error_log('Falha ao salvar conversa do assistente: ' . get_class($erro));
            $this->responderJson(500, ['erro' => 'Não foi possível salvar esta mensagem. Tente novamente.']);
        } catch (RuntimeException $erro) {
            $this->responderJson(409, ['erro' => $erro->getMessage()]);
        }
    }

    private function gerarERegistrarResposta(
        CampeonatoAssistenteModel $modelo,
        array $conversa,
        int $idConversa,
        int $idUsuario,
        string $mensagem
    ): array {
        $resultado = $this->assistente()->responder(
            $mensagem,
            $modelo->listarMensagens($idConversa, $idUsuario),
            $conversa['configuracao']
        );
        $modelo->salvarInteracao(
            $idConversa,
            $idUsuario,
            $conversa['versao'],
            $mensagem,
            $resultado['mensagem'],
            $resultado['configuracao'],
            $resultado['pronta_para_revisao']
        );

        return $resultado;
    }

    private function responderFalhaGemini(GeminiServiceException $erro): void
    {
        $status = $erro->getCode() === 429 ? 429 : 502;
        $this->responderJson($status, ['erro' => $erro->getMessage()]);
    }

    private function assistente(): CampeonatoAssistantService
    {
        return new CampeonatoAssistantService(new GeminiService());
    }

    private function ehOrganizador(): bool
    {
        return ($_SESSION['usuario_perfil'] ?? '') === 'ORGANIZADOR';
    }

    private function acessoApiPermitido(): bool
    {
        if (!$this->ehOrganizador()) {
            $this->responderJson(403, ['erro' => 'Somente organizadores podem preparar campeonatos.']);
            return false;
        }

        if (!$this->validarCsrf()) {
            $this->responderJson(419, ['erro' => 'Sua sessão expirou. Atualize a página e tente novamente.']);
            return false;
        }

        return true;
    }

    private function redirecionarEquipe(): void
    {
        if (!$this->ehOrganizador()) {
            header('Location: ' . BASE_URL . '/meus-campeonatos');
            exit;
        }
    }

    private function validarCsrf(): bool
    {
        $tokenEnviado = $_POST['csrf_token'] ?? '';
        $tokenSessao = $_SESSION['csrf_token'] ?? '';

        return is_string($tokenEnviado)
            && is_string($tokenSessao)
            && $tokenSessao !== ''
            && hash_equals($tokenSessao, $tokenEnviado);
    }

    private function responderJson(int $status, array $dados): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
