<?php

namespace App\Controllers;

use App\Core\UploadImagem;
use App\Domain\StatusInscricao;
use App\Domain\Cpf;
use App\Domain\CategoriaSub;
use App\Models\CampeonatosModel;
use App\Models\InscricoesModel;
use PDO;

final class InscricaoController extends BaseCampeonatoController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function abrir(string $token): void
    {
        $campeonato = (new CampeonatosModel())->buscarPorTokenInscricao(hash('sha256', $token));
        if (!is_array($campeonato)) {
            http_response_code(404);
            echo 'Link de inscrição não encontrado.';
            return;
        }
        if ($this->inscricaoExpirada($campeonato)) {
            http_response_code(410);
            echo 'O prazo para esta inscrição terminou.';
            return;
        }
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!($this->equipeAutenticada())) {
            $_SESSION['redir_inscricao'] = '/inscricao/' . rawurlencode($token);
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
        $model = new InscricoesModel($this->pdo);
        $inscricao = $model->criarOuBuscar((int) $campeonato['id'], (int) $_SESSION['usuario_id']);
        if (!is_array($inscricao)) {
            http_response_code(500);
            echo 'Não foi possível abrir a inscrição.';
            return;
        }
        $atletas = $model->listarAtletas((int) $inscricao['id']);
        if (!is_array($atletas)) {
            http_response_code(500);
            echo 'Não foi possível carregar os atletas da inscrição. Verifique se as migrações do banco de dados estão atualizadas.';
            return;
        }
        $this->garantirTokenCsrf();
        $this->view('inscricao/equipe', [
            'campeonato' => $campeonato,
            'inscricao' => $inscricao,
            'atletas' => $atletas,
            'token' => $token,
            'csrfToken' => $_SESSION['csrf_token'],
            'erros' => $_SESSION['erros_inscricao'] ?? [],
            'dados' => $_SESSION['dados_inscricao'] ?? [],
        ]);
        unset($_SESSION['erros_inscricao'], $_SESSION['dados_inscricao']);
    }

    public function salvar(string $token): void
    {
        $this->exigirLoginEquipe();
        $campeonato = (new CampeonatosModel())->buscarPorTokenInscricao(hash('sha256', $token));
        if (!is_array($campeonato)) {
            http_response_code(404);
            return;
        }
        if ($this->inscricaoExpirada($campeonato)) {
            $this->renderErroInscricao($token, ['geral' => 'O prazo para esta inscrição terminou.']);
        }
        if (!$this->validarTokenCsrf()) {
            $this->renderErroInscricao($token, ['geral' => 'A sessão expirou. Tente novamente.']);
            return;
        }
        $model = new InscricoesModel($this->pdo);
        $inscricao = $model->criarOuBuscar((int) $campeonato['id'], (int) $_SESSION['usuario_id']);
        if (!is_array($inscricao)) {
            $this->renderErroInscricao($token, ['geral' => 'Não foi possível carregar sua inscrição.']);
            return;
        }
        $resultado = $this->validarFormulario($_POST, $campeonato, (int) $inscricao['id']);
        if ($resultado['erro'] !== null) {
            $this->renderErroInscricao($token, $resultado['erros'], $_POST);
            return;
        }
        $imagem = UploadImagem::salvar($_FILES['imagem_arquivo'] ?? null, 'times');
        if ($imagem === false) {
            $this->renderErroInscricao($token, ['imagem' => 'Use JPG, PNG ou WebP com até 5 MB.'], $_POST);
            return;
        }
        $imagemUrl = is_string($imagem) ? $imagem : (string) ($inscricao['imagem_time'] ?? '');
        $ok = $model->salvarRascunho(
            (int) $inscricao['id'],
            (int) $_SESSION['usuario_id'],
            $resultado['nome'],
            $imagemUrl,
            $resultado['atletas'],
            true
        );
        if (!$ok) {
            $this->renderErroInscricao($token, ['geral' => 'Não foi possível salvar. Tente novamente.'], $_POST);
            return;
        }
        $_SESSION['sucesso_inscricao'] = 'Dados do time salvos como rascunho.';
        if ($resultado['avisos_categoria'] !== []) {
            $_SESSION['sucesso_inscricao'] .= ' Avisos de categoria: ' . implode(' ', $resultado['avisos_categoria']);
        }
        header('Location: ' . BASE_URL . '/inscricao/' . rawurlencode($token));
        exit;
    }

    public function enviar(string $token): void
    {
        $this->exigirLoginEquipe();
        $campeonato = (new CampeonatosModel())->buscarPorTokenInscricao(hash('sha256', $token));
        if (!is_array($campeonato)) {
            http_response_code(404);
            return;
        }
        if ($this->inscricaoExpirada($campeonato)) {
            $this->renderErroInscricao($token, ['geral' => 'O prazo para esta inscrição terminou.']);
        }
        if (!$this->validarTokenCsrf()) {
            $this->renderErroInscricao($token, ['geral' => 'A sessão expirou. Tente novamente.']);
            return;
        }
        $model = new InscricoesModel($this->pdo);
        $inscricao = $model->buscarPorResponsavel((int) $campeonato['id'], (int) $_SESSION['usuario_id']);
        if (!is_array($inscricao)) {
            $this->renderErroInscricao($token, ['geral' => 'Preencha os dados antes de enviar.']);
            return;
        }
        if (!$inscricao['consentimento_lgpd']) {
            $this->renderErroInscricao($token, ['consentimento' => 'Aceite o consentimento LGPD antes de enviar.']);
            return;
        }
        $valor = (float) $campeonato['valor_inscricao'];
        if ($valor > 0 && $inscricao['comprovante_caminho'] === null) {
            $this->renderErroInscricao($token, ['comprovante' => 'Envie o comprovante de pagamento antes de enviar.']);
            return;
        }
        $ok = $model->enviar(
            (int) $inscricao['id'],
            (int) $_SESSION['usuario_id'],
            $valor > 0,
            $inscricao['comprovante_nome'],
            $inscricao['comprovante_caminho'],
            $valor > 0 ? $valor : null
        );
        if (!$ok) {
            $this->renderErroInscricao($token, ['geral' => 'Não foi possível enviar a inscrição. Confira os dados.']);
            return;
        }
        $_SESSION['sucesso_inscricao'] = $valor > 0
            ? 'Inscrição enviada com comprovante para análise.'
            : 'Inscrição enviada para análise.';
        header('Location: ' . BASE_URL . '/inscricao/' . rawurlencode($token));
        exit;
    }

    public function comprovante(string $token): void
    {
        $this->exigirLoginEquipe();
        $campeonato = (new CampeonatosModel())->buscarPorTokenInscricao(hash('sha256', $token));
        if (!is_array($campeonato)) {
            http_response_code(404);
            return;
        }
        if ($this->inscricaoExpirada($campeonato)) {
            $this->renderErroInscricao($token, ['geral' => 'O prazo para esta inscrição terminou.']);
        }
        if (!$this->validarTokenCsrf()) {
            $this->renderErroInscricao($token, ['geral' => 'A sessão expirou. Tente novamente.']);
            return;
        }
        $arquivo = $_FILES['comprovante'] ?? null;
        $resultado = $this->salvarComprovante($arquivo);
        if ($resultado['erro'] !== null) {
            $this->renderErroInscricao($token, ['comprovante' => $resultado['erro']]);
            return;
        }
        $model = new InscricoesModel($this->pdo);
        $inscricao = $model->buscarPorResponsavel((int) $campeonato['id'], (int) $_SESSION['usuario_id']);
        if (!is_array($inscricao)) {
            @unlink($resultado['caminho']);
            $this->renderErroInscricao($token, ['comprovante' => 'Abra a inscrição antes de anexar o comprovante.']);
            return;
        }
        $stmt = $this->pdo->prepare(
            'UPDATE tb_inscricoes
             SET comprovante_nome = :nome, comprovante_caminho = :caminho,
                 status = CASE WHEN status = \'RASCUNHO\' THEN \'RASCUNHO\' ELSE status END,
                 atualizado_em = NOW()
             WHERE id = :inscricao AND id_responsavel = :responsavel'
        );
        $stmt->execute([
            ':nome' => $resultado['nome'],
            ':caminho' => $resultado['caminho'],
            ':inscricao' => $inscricao['id'],
            ':responsavel' => (int) $_SESSION['usuario_id'],
        ]);
        $_SESSION['sucesso_inscricao'] = 'Comprovante anexado.';
        header('Location: ' . BASE_URL . '/inscricao/' . rawurlencode($token));
        exit;
    }

    public function confirmarHorarioEquipe(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLoginEquipe();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        if (!$cid || !$pid) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            http_response_code(403);
            echo 'Sessão expirada.';
            return;
        }
        $match = (new \App\Models\PartidasModel())->buscarDetalhe($pid);
        if (!is_array($match) || (int) $match['id_campeonato'] !== $cid) {
            http_response_code(404);
            return;
        }
        $idTime = 0;
        $inscricao = $this->buscarInscricaoConfirmadaDoUsuario((int) $_SESSION['usuario_id'], $cid);
        if (is_array($inscricao)) {
            $idTime = (int) $inscricao['id_time_confirmado'];
        }
        if ($idTime === 0
            || !in_array($idTime, [(int) $match['id_time_mandante'], (int) $match['id_time_visitante']], true)) {
            http_response_code(403);
            echo 'Somente uma equipe desta partida pode confirmar o horário.';
            return;
        }
        $operacao = new \App\Models\PartidaOperacaoModel($this->pdo);
        if (!$operacao->confirmarHorario($pid, (int) $_SESSION['usuario_id'], $idTime)) {
            http_response_code(409);
            echo 'O horário ainda não foi publicado ou não pôde ser confirmado.';
            return;
        }
        $_SESSION['sucesso_home'] = 'Horário confirmado. O organizador verá seu aceite.';
        header('Location: ' . BASE_URL . '/meus-campeonatos');
        exit;
    }

    private function buscarInscricaoConfirmadaDoUsuario(int $idResponsavel, int $idCampeonato): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id_time_confirmado
                 FROM tb_inscricoes
                 WHERE id_responsavel = :responsavel
                   AND id_campeonato = :campeonato
                   AND status = \'CONFIRMADA\''
            );
            $stmt->execute([':responsavel' => $idResponsavel, ':campeonato' => $idCampeonato]);
            return $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log('Erro ao buscar inscrição confirmada: ' . $e->getMessage());
            return false;
        }
    }

    public function meusCampeonatos(): void
    {
        $this->exigirLoginEquipe();
        $model = new InscricoesModel($this->pdo);
        $confirmadas = $model->listarConfirmadasDaEquipe((int) $_SESSION['usuario_id']);
        $todas = $this->listarTodasDaEquipe((int) $_SESSION['usuario_id']);
        $partidasPendentes = $this->listarPartidasParaConfirmar((int) $_SESSION['usuario_id']);
        if ($confirmadas === false || $todas === false || $partidasPendentes === false) {
            http_response_code(500);
            echo 'Não foi possível carregar suas inscrições.';
            return;
        }
        $this->garantirTokenCsrf();
        $this->view('inscricao/meus-campeonatos', [
            'confirmadas' => $confirmadas,
            'todas' => $todas,
            'partidasPendentes' => $partidasPendentes,
            'csrfToken' => $_SESSION['csrf_token'],
        ]);
    }

    public function confirmar(string $idCampeonato, string $idInscricao): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $iid = $this->idValido($idInscricao);
        if (!$cid || !$iid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $_SESSION['erro_inscricoes'] = 'A sessão expirou. Tente novamente.';
            $this->redirecionarInscricoes($cid);
            return;
        }
        $model = new InscricoesModel($this->pdo);
        $inscricao = $model->buscarPorIdDoOrganizador($iid, (int) $_SESSION['usuario_id']);
        if (!is_array($inscricao) || (int) $inscricao['id_campeonato'] !== $cid) {
            http_response_code(404);
            return;
        }
        if (!StatusInscricao::podeConfirmar(
            (string) $inscricao['status'],
            (float) $inscricao['valor_inscricao'],
            !empty($inscricao['comprovante_caminho'])
        )) {
            $_SESSION['erro_inscricoes'] = (float) $inscricao['valor_inscricao'] > 0
                ? 'Para confirmar, a equipe precisa enviar o comprovante de pagamento junto com a inscrição.'
                : 'Esta inscrição não está aguardando confirmação.';
            $this->redirecionarInscricoes($cid);
            return;
        }
        if (!$model->confirmar($iid, (int) $_SESSION['usuario_id'])) {
            $_SESSION['erro_inscricoes'] = 'Não foi possível confirmar a inscrição. Confira os dados do time e dos atletas e tente novamente.';
            $this->redirecionarInscricoes($cid);
            return;
        }
        (new \App\Core\Mailer())->sendStatusInscricao(
            $inscricao['responsavel_email'],
            $inscricao['nome_campeonato'],
            'CONFIRMADA',
            ''
        );
        $_SESSION['sucesso_inscricoes'] = 'Inscrição confirmada. O time entrou no campeonato.';
        $this->redirecionarInscricoes($cid);
    }

    public function recusar(string $idCampeonato, string $idInscricao): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $iid = $this->idValido($idInscricao);
        if (!$cid || !$iid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $_SESSION['erro_inscricoes'] = 'A sessão expirou. Tente novamente.';
            $this->redirecionarInscricoes($cid);
            return;
        }
        $motivo = trim((string) ($_POST['motivo'] ?? ''));
        $model = new InscricoesModel($this->pdo);
        $inscricao = $model->buscarPorIdDoOrganizador($iid, (int) $_SESSION['usuario_id']);
        if (!is_array($inscricao) || (int) $inscricao['id_campeonato'] !== $cid) {
            http_response_code(404);
            return;
        }
        if (!$model->recusar($iid, (int) $_SESSION['usuario_id'], $motivo)) {
            $_SESSION['erro_inscricoes'] = 'Informe o motivo da recusa.';
            $this->redirecionarInscricoes($cid);
            return;
        }
        (new \App\Core\Mailer())->sendStatusInscricao(
            $inscricao['responsavel_email'],
            $inscricao['nome_campeonato'],
            'RECUSADA',
            $motivo
        );
        $_SESSION['sucesso_inscricoes'] = 'Inscrição recusada. O responsável verá o motivo.';
        $this->redirecionarInscricoes($cid);
    }

    public function aprovarExcecao(string $idCampeonato, string $idInscricao, string $idAtleta): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $iid = $this->idValido($idInscricao);
        $aid = $this->idValido($idAtleta);
        if (!$cid || !$iid || !$aid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf()) {
            $_SESSION['erro_inscricoes'] = 'A sessão expirou. Tente novamente.';
            $this->redirecionarInscricoes($cid);
            return;
        }
        $justificativa = trim((string) ($_POST['justificativa'] ?? ''));
        $model = new InscricoesModel($this->pdo);
        $inscricao = $model->buscarPorIdDoOrganizador($iid, (int) $_SESSION['usuario_id']);
        if (!is_array($inscricao) || (int) $inscricao['id_campeonato'] !== $cid
            || !$model->aprovarExcecao($iid, (int) $_SESSION['usuario_id'], $aid, $justificativa)) {
            $_SESSION['erro_inscricoes'] = 'Informe uma justificativa para aprovar a exceção.';
            $this->redirecionarInscricoes($cid);
            return;
        }
        $_SESSION['sucesso_inscricoes'] = 'Exceção de categoria aprovada e registrada.';
        $this->redirecionarInscricoes($cid);
    }

    public function baixarComprovanteOrganizador(string $idCampeonato, string $idInscricao): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $iid = $this->idValido($idInscricao);
        if (!$cid || !$iid) {
            http_response_code(404);
            return;
        }
        $model = new InscricoesModel($this->pdo);
        $inscricao = $model->buscarPorIdDoOrganizador($iid, (int) $_SESSION['usuario_id']);
        if (!is_array($inscricao) || (int) $inscricao['id_campeonato'] !== $cid) {
            http_response_code(404);
            return;
        }
        $this->entregarComprovante((string) $inscricao['comprovante_caminho'], (string) $inscricao['comprovante_nome']);
    }

    private function equipeAutenticada(): bool
    {
        return (($_SESSION['autenticado'] ?? false) === true)
            && (($_SESSION['usuario_perfil'] ?? '') === 'EQUIPE');
    }

    private function exigirLoginEquipe(): void
    {
        $this->exigirLogin();
        if (($_SESSION['usuario_perfil'] ?? '') !== 'EQUIPE') {
            http_response_code(403);
            echo 'Esta área é destinada à equipe responsável pela inscrição.';
            exit;
        }
    }

    private function inscricaoExpirada(array $campeonato): bool
    {
        if (empty($campeonato['inscricao_limite'])) {
            return false;
        }
        $limite = new \DateTimeImmutable((string) $campeonato['inscricao_limite']);
        $agora = new \DateTimeImmutable('now');
        return $limite < $agora;
    }

    private function validarFormulario(array $dados, array $campeonato, int $idInscricao): array
    {
        $nomeEnviado = $dados['nome_time'] ?? '';
        $nome = is_string($nomeEnviado) ? trim($nomeEnviado) : '';
        $nomes = $dados['atleta_nome'] ?? [];
        $numeros = $dados['atleta_numero'] ?? [];
        $posicoes = $dados['atleta_posicao'] ?? [];
        $cpfs = $dados['atleta_cpf'] ?? [];
        $datas = $dados['atleta_data_nascimento'] ?? [];
        $erros = [];
        if ($nome === '' || mb_strlen($nome, 'UTF-8') > 255) {
            $erros['nome_time'] = 'Informe o nome do time, com até 255 caracteres.';
        }
        if (
            !is_array($nomes)
            || !is_array($numeros)
            || !is_array($posicoes)
            || !is_array($cpfs)
            || !is_array($datas)
        ) {
            if (!isset($dados['consentimento_lgpd'])) {
                $erros['consentimento'] = 'Você precisa aceitar o uso dos dados da equipe.';
            }
            return [
                'erro' => 'Confira os dados destacados.',
                'erros' => array_merge($erros, ['atletas' => 'Confira os dados dos atletas e tente novamente.']),
                'nome' => $nome,
                'atletas' => [],
                'avisos_categoria' => [],
            ];
        }
        $atletas = [];
        $numerosUsados = [];
        $cpfsUsados = [];
        $avisosCategoria = [];
        foreach ($nomes as $indice => $nomeAtleta) {
            $numeroEnviado = $numeros[$indice] ?? '';
            $posicaoEnviada = $posicoes[$indice] ?? '';
            $cpfEnviado = $cpfs[$indice] ?? '';
            $dataEnviada = $datas[$indice] ?? '';
            if (
                !is_string($nomeAtleta)
                || !is_string($numeroEnviado)
                || !is_string($posicaoEnviada)
                || !is_string($cpfEnviado)
                || !is_string($dataEnviada)
            ) {
                $erros['atletas'] = 'Confira os dados de cada atleta e tente novamente.';
                continue;
            }
            $nomeAtleta = trim($nomeAtleta);
            $numeroTexto = trim($numeroEnviado);
            $numero = $numeroTexto === '' ? null : filter_var($numeroTexto, FILTER_VALIDATE_INT);
            $posicao = $posicaoEnviada;
            $cpf = Cpf::apenasDigitos($cpfEnviado);
            $dataNascimento = $dataEnviada;
            $dataObjeto = \DateTimeImmutable::createFromFormat('!Y-m-d', $dataNascimento);
            $dataValida = $dataObjeto !== false && $dataObjeto->format('Y-m-d') === $dataNascimento;
            if ($nomeAtleta === '' && $numeroTexto === '' && $cpf === '') {
                continue;
            }
            if ($nomeAtleta === '' || mb_strlen($nomeAtleta, 'UTF-8') > 255
                || ($numeroTexto !== '' && ($numero === false || $numero < 1 || $numero > 99))
                || !in_array($posicao, ['Goleiro', 'Fixo', 'Ala', 'Pivô'], true)
                || !Cpf::valida($cpf) || !$dataValida) {
                $erros['atletas'] = 'Confira nome, CPF, data de nascimento, camisa opcional e posição de cada atleta.';
                continue;
            }
            if ($numero !== null && isset($numerosUsados[$numero])) {
                $erros['atletas'] = 'Não repita o número da camisa.';
                continue;
            }
            if (isset($cpfsUsados[$cpf])) {
                $erros['atletas'] = 'Não repita o CPF de um atleta.';
                continue;
            }
            $cpfsUsados[$cpf] = true;
            $model = new InscricoesModel($this->pdo);
            if ($model->cpfExisteNoCampeonato((int) $campeonato['id'], $cpf, $idInscricao)) {
                $erros['atletas'] = 'O CPF ' . Cpf::mascarado($cpf) . ' já está cadastrado neste campeonato.';
                continue;
            }
            $referencia = (string) ($campeonato['data_referencia'] ?? '');
            if ($referencia !== '') {
                $idade = CategoriaSub::idadeEmAnos($dataObjeto, new \DateTimeImmutable($referencia));
                $mensagem = $idade !== null
                    ? CategoriaSub::mensagemCategoria((string) ($campeonato['categoria'] ?? 'Livre'), $idade)
                    : '';
                if ($mensagem !== '') {
                    $avisosCategoria[] = $nomeAtleta . ': ' . $mensagem;
                }
            }
            if ($numero !== null) {
                $numerosUsados[$numero] = true;
            }
            $atletas[] = [
                'nome' => $nomeAtleta,
                'numero' => $numero,
                'posicao' => $posicao,
                'cpf' => $cpf,
                'data_nascimento' => $dataNascimento,
            ];
        }
        if ($atletas === []) {
            $erros['atletas'] = 'Cadastre pelo menos um atleta.';
        }
        if (!isset($dados['consentimento_lgpd'])) {
            $erros['consentimento'] = 'Você precisa aceitar o uso dos dados da equipe.';
        }
        return [
            'erro' => $erros === [] ? null : 'Confira os dados destacados.',
            'erros' => $erros,
            'nome' => $nome,
            'atletas' => $atletas,
            'avisos_categoria' => $avisosCategoria,
        ];
    }

    private function salvarComprovante(mixed $arquivo): array
    {
        if (!is_array($arquivo) || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['erro' => 'Selecione o comprovante.', 'nome' => null, 'caminho' => null];
        }
        if (($arquivo['size'] ?? 0) > 5 * 1024 * 1024) {
            return ['erro' => 'O comprovante deve ter até 5 MB.', 'nome' => null, 'caminho' => null];
        }
        $tipo = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $arquivo['tmp_name']);
        if (!in_array($tipo, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            return ['erro' => 'Use PDF, JPG ou PNG válido.', 'nome' => null, 'caminho' => null];
        }
        $diretorio = dirname(__DIR__, 2) . '/storage/comprovantes';
        if (!is_dir($diretorio) && !mkdir($diretorio, 0755, true)) {
            return ['erro' => 'Não foi possível preparar o armazenamento.', 'nome' => null, 'caminho' => null];
        }
        $extensao = match ($tipo) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
        };
        $nome = bin2hex(random_bytes(16)) . '.' . $extensao;
        $caminho = $diretorio . '/' . $nome;
        if (!move_uploaded_file($arquivo['tmp_name'], $caminho)) {
            return ['erro' => 'Não foi possível salvar o comprovante.', 'nome' => null, 'caminho' => null];
        }
        return ['erro' => null, 'nome' => basename((string) $arquivo['name']), 'caminho' => $caminho];
    }

    private function renderErroInscricao(string $token, array $erros, array $dados = []): void
    {
        $_SESSION['erros_inscricao'] = $erros;
        $_SESSION['dados_inscricao'] = $dados;
        header('Location: ' . BASE_URL . '/inscricao/' . rawurlencode($token));
        exit;
    }

    private function listarPartidasParaConfirmar(int $idResponsavel): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT p.id, p.data_hora, p.horario_publicado,
                        c.id AS id_campeonato, c.nome AS nome_campeonato,
                        tm.nome AS time_mandante, tv.nome AS time_visitante,
                        i.id_time_confirmado,
                        ch.confirmado_em
                 FROM tb_inscricoes i
                 JOIN tb_campeonatos c ON c.id = i.id_campeonato
                 JOIN tb_rodadas r ON r.id_campeonato = c.id
                 JOIN tb_partidas p ON p.id_rodada = r.id
                 JOIN tb_times tm ON tm.id = p.id_time_mandante
                 JOIN tb_times tv ON tv.id = p.id_time_visitante
                 LEFT JOIN tb_confirmacoes_horario ch
                   ON ch.id_partida = p.id
                  AND ch.id_responsavel = i.id_responsavel
                 WHERE i.id_responsavel = :responsavel
                   AND i.status = \'CONFIRMADA\'
                   AND i.id_time_confirmado IN (p.id_time_mandante, p.id_time_visitante)
                   AND p.horario_publicado = TRUE
                 ORDER BY p.data_hora'
            );
            $stmt->execute([':responsavel' => $idResponsavel]);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log('Erro ao listar partidas para confirmar horário: ' . $e->getMessage());
            return false;
        }
    }

    private function listarTodasDaEquipe(int $idResponsavel): array|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT i.*, c.nome AS nome_campeonato
                 FROM tb_inscricoes i
                 JOIN tb_campeonatos c ON c.id = i.id_campeonato
                 WHERE i.id_responsavel = :responsavel
                 ORDER BY i.atualizado_em DESC'
            );
            $stmt->execute([':responsavel' => $idResponsavel]);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log('Erro ao listar inscrições da equipe: ' . $e->getMessage());
            return false;
        }
    }

    private function redirecionarInscricoes(int $cid): void
    {
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/inscricoes');
        exit;
    }

    private function entregarComprovante(string $caminho, string $nome): void
    {
        if ($caminho === '' || !is_file($caminho)) {
            http_response_code(404);
            echo 'Comprovante não encontrado.';
            return;
        }
        $tipo = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $caminho) ?: 'application/octet-stream';
        header('Content-Type: ' . $tipo);
        header('Content-Disposition: inline; filename="' . basename($nome) . '"');
        header('Content-Length: ' . (string) filesize($caminho));
        readfile($caminho);
        exit;
    }
}
