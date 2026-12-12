<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Core\Mailer;
use App\Domain\PerfilUsuario;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        $this->iniciarSessao();
        $this->garantirTokenCsrf();
        $erro = $_SESSION['erro_login'] ?? null;
        $sucesso = $_SESSION['sucesso_registro'] ?? null;
        unset($_SESSION['erro_login']);
        unset($_SESSION['sucesso_registro']);

        $this->view('auth/login', ['erro' => $erro, 'sucesso' => $sucesso, 'csrfToken' => $_SESSION['csrf_token']]);
    }

    public function showRegister(): void
    {
        $this->iniciarSessao();
        $this->renderRegister();
    }


    public function register(): void
    {
        $this->iniciarSessao();

        $nome = is_string($_POST['nome'] ?? null) ? trim($_POST['nome']) : '';
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
        $perfil = is_string($_POST['perfil'] ?? null) ? $_POST['perfil'] : '';
        $erros = [];

        if (!$this->validarTokenCsrf()) {
            $erros['csrf'] = 'A sessão expirou. Confira os dados e tente novamente.';
        }
        if ($nome === '' || mb_strlen($nome, 'UTF-8') > 255) {
            $erros['nome'] = 'Informe seu nome, com no máximo 255 caracteres.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $erros['email'] = 'Informe um e-mail válido, com no máximo 255 caracteres.';
        }
        if (strlen($senha) < 8) {
            $erros['senha'] = 'A senha precisa ter pelo menos 8 caracteres.';
        }
        if (!PerfilUsuario::valida($perfil)) {
            $erros['perfil'] = 'Escolha se deseja organizar campeonatos ou inscrever uma equipe.';
        }
        if ($erros !== []) {
            $this->renderRegisterComErro($nome, $email, $perfil, $erros);
            return;
        }

        $resultado = (new User())->RegistrarUsuario($nome, $email, $senha, $perfil);

        if ($resultado === 'email_existente') {
            $this->renderRegisterComErro($nome, $email, $perfil, ['email' => 'Já existe uma conta cadastrada com esse e-mail.']);
            return;
        }

        if (!$resultado) {
            $this->renderRegisterComErro($nome, $email, $perfil, ['geral' => 'Não foi possível criar sua conta. Tente novamente.']);
            return;
        }

        $_SESSION['sucesso_registro'] = 'Conta criada com sucesso. Faça login para continuar.';
        if (!empty($_SESSION['redir_inscricao']) && $perfil === PerfilUsuario::EQUIPE) {
            $_SESSION['sucesso_registro'] = 'Conta criada. Faça login para continuar a inscrição.';
        }
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    public function login(): void
    {
        $this->iniciarSessao();
        $rateLimiter = $this->getRateLimiter();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $chave = 'login_' . $email . '_' . $ip;

        if (!$rateLimiter->check($chave, 'LOGIN', 5, 300)) {
            http_response_code(429);
            echo 'Muitas tentativas. Tente novamente em 5 minutos.';
            exit;
        }

        if (!$this->validarTokenCsrf()) {
            $rateLimiter->registrar($chave, 'LOGIN');
            $_SESSION['erro_login'] = 'A sessão expirou. Tente novamente.';
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
        $usuario = (new User())->BuscarPorEmail($email);

        if (!$usuario || !password_verify($senha, $usuario['senha'])) {
            $rateLimiter->registrar($chave, 'LOGIN');
            $_SESSION['erro_login'] = 'E-mail ou senha inválidos';
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        $_SESSION['usuario_perfil'] = $usuario['perfil'] ?? PerfilUsuario::ORGANIZADOR;
        $_SESSION['autenticado'] = true;

        if (!empty($_SESSION['redir_inscricao'])) {
            $destino = $_SESSION['redir_inscricao'];
            unset($_SESSION['redir_inscricao']);
            header('Location: ' . BASE_URL . $destino);
            exit;
        }
        header('Location: ' . BASE_URL . '/home');
        exit;
    }

    public function forgotForm(): void
    {
        $this->iniciarSessao();
        $this->garantirTokenCsrf();
        $erro = $_SESSION['erro_forgot'] ?? null;
        $sucesso = $_SESSION['sucesso_forgot'] ?? null;
        unset($_SESSION['erro_forgot'], $_SESSION['sucesso_forgot']);

        $this->view('auth/forgot', ['erro' => $erro, 'sucesso' => $sucesso, 'csrfToken' => $_SESSION['csrf_token']]);
    }

    public function forgotSend(): void
    {
        $this->iniciarSessao();
        $rateLimiter = $this->getRateLimiter();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $chave = 'forgot_' . $email . '_' . $ip;

        if (!$rateLimiter->check($chave, 'FORGOT', 3, 3600)) {
            http_response_code(429);
            echo 'Muitas tentativas. Tente novamente mais tarde.';
            exit;
        }

        if (!$this->validarTokenCsrf()) {
            $rateLimiter->registrar($chave, 'FORGOT');
            $_SESSION['erro_forgot'] = 'A sessão expirou. Tente novamente.';
            header('Location: ' . BASE_URL . '/esqueci-senha');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $rateLimiter->registrar($chave, 'FORGOT');
            $_SESSION['erro_forgot'] = 'Informe um e-mail válido.';
            header('Location: ' . BASE_URL . '/esqueci-senha');
            exit;
        }

        $userModel = new User();
        if ($userModel->BuscarPorEmail($email)) {
            $token = $userModel->CriarTokenReset($email);

            if ($token !== false) {
                $url = $this->urlBase();
                if ($url !== '') {
                    $link = $url . '/redefinir-senha?token=' . $token;
                    (new Mailer())->sendPasswordReset($email, $link);
                }
            }
        }
        $_SESSION['sucesso_forgot'] = 'Se o e-mail estiver cadastrado, enviamos um link de redefinição. (verifique a caixa de Spam)';
        header('Location: ' . BASE_URL . '/esqueci-senha');
        exit;
    }

    public function resetForm(): void
    {
        $this->iniciarSessao();
        $this->garantirTokenCsrf();
        $token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';

        if (!(new User())->BuscarResetValido($token)) {
            $_SESSION['erro_login'] = 'Link inválido ou expirado.';
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $erro = $_SESSION['erro_reset'] ?? null;
        unset($_SESSION['erro_reset']);

        $this->view('auth/reset', ['token' => $token, 'erro' => $erro, 'csrfToken' => $_SESSION['csrf_token'], 'erros' => []]);
    }

    public function resetSave(): void
    {
        $this->iniciarSessao();
        $token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

        $userModel = new User();
        $reset = $userModel->BuscarResetValido($token);

        if (!$reset) {
            $_SESSION['erro_login'] = 'Link inválido ou expirado.';
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $erros = [];
        if (!$this->validarTokenCsrf()) {
            $erros['password'] = 'A sessão expirou. Confira os dados e tente novamente.';
        } elseif (strlen($password) < 8) {
            $erros['password'] = 'A senha precisa ter pelo menos 8 caracteres.';
        }
        if ($password !== $confirm) {
            $erros['password_confirm'] = 'As senhas precisam ser iguais.';
        }
        if ($erros !== []) {
            $this->renderResetComErro($token, $erros);
            return;
        }

        if (!$userModel->AtualizarSenha($reset['email'], $password)) {
            $this->renderResetComErro($token, ['password' => 'Não foi possível atualizar a senha. Tente novamente.']);
            return;
        }
        $_SESSION['sucesso_registro'] = 'Senha alterada! Faça login.';
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    private function urlBase(): string
    {
        if (!empty($_ENV['APP_URL'])) {
            return $_ENV['APP_URL'];
        }
        
        error_log('APP_URL não configurada no .env');
        return '';
    }

    public function logout(): void
    {
        $this->iniciarSessao();
        if (!$this->validarTokenCsrf()) {
            http_response_code(403);
            echo 'Sessão expirada. Entre novamente e tente sair.';
            return;
        }
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        session_destroy();
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    protected function iniciarSessao(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    protected function garantirTokenCsrf(): void
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    protected function validarTokenCsrf(): bool
    {
        $this->garantirTokenCsrf();
        $token = $_POST['csrf_token'] ?? '';
        return is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
    }

    private function renderRegister(): void
    {
        $this->garantirTokenCsrf();
        $dados = $_SESSION['dados_registro'] ?? [];
        if ($dados === [] && !empty($_SESSION['redir_inscricao'])) {
            $dados['perfil'] = PerfilUsuario::EQUIPE;
        }
        $erros = $_SESSION['erros_registro'] ?? [];
        $erro = $_SESSION['erro_registro'] ?? ($erros['csrf'] ?? null);
        unset($_SESSION['erro_registro'], $_SESSION['dados_registro'], $_SESSION['erros_registro']);
        $this->view('auth/register', [
            'erro' => $erro,
            'dados' => $dados,
            'erros' => $erros,
            'csrfToken' => $_SESSION['csrf_token'],
        ]);
    }

    private function renderRegisterComErro(string $nome, string $email, string $perfil, array $erros): void
    {
        $_SESSION['dados_registro'] = ['nome' => $nome, 'email' => $email, 'perfil' => $perfil];
        $_SESSION['erros_registro'] = $erros;
        $_SESSION['erro_registro'] = $erros['geral'] ?? null;
        $this->renderRegister();
    }

    private function renderResetComErro(string $token, array $erros): void
    {
        $this->garantirTokenCsrf();
        $this->view('auth/reset', [
            'token' => $token,
            'erro' => null,
            'erros' => $erros,
            'csrfToken' => $_SESSION['csrf_token'],
        ]);
    }
}

?>
