<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Crie sua conta na plataforma 1-2 Campeonatos.">
    <title>Criar conta | 1-2 Campeonatos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Semi+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/login.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home.css">
</head>
<body>
    <?php require dirname(__DIR__) . '/layouts/navbar.php'; ?>
    <main class="auth-main min-vh-100 d-flex align-items-center justify-content-center p-3 p-md-4">
        <section class="login-card card w-100 flex-lg-row" aria-labelledby="register-title">
            <aside class="brand-panel d-none d-lg-flex flex-column justify-content-center text-center col-lg-6">
                <img src="<?= BASE_URL ?>/assets/img/logo-12campeonatos3.webP" alt="1-2 Campeonatos" class="brand-logo mb-4">
                <p class="brand-headline brand-name">Seu campeonato começa aqui.</p>
                <p class="lead-text mb-0">Organize as partidas e acompanhe cada etapa em um só lugar.</p>
            </aside>
            <div class="col-lg-6 p-4 p-sm-5">
                <div class="mx-auto auth-inner">
                    <img src="<?= BASE_URL ?>/assets/img/logo-12campeonatos3.webP" alt="1-2 Campeonatos" class="brand-logo brand-logo-mobile d-lg-none mb-4">
                    <h1 id="register-title" class="display-6 fw-bold mb-1">Criar conta</h1>
                    <p class="auth-description mb-4">Organize campeonatos ou inscreva sua equipe por um link.</p>
                    <?php if (!empty($erro)): ?>
                        <p class="alert alert-danger" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <form action="<?= BASE_URL ?>/register" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-3">
                            <label class="form-label" for="nome">Nome</label>
                            <div class="field">
                                <i class="bi bi-person field-icon" aria-hidden="true"></i>
                                <input type="text" id="nome" name="nome" class="form-control <?= isset($erros['nome']) ? 'is-invalid' : '' ?>" placeholder="Seu nome" autocomplete="name" maxlength="255" required value="<?= htmlspecialchars($dados['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>" aria-describedby="nome-erro" <?= isset($erros['nome']) ? 'aria-invalid="true" data-field-invalid' : '' ?>>
                                <div class="invalid-feedback" id="nome-erro"><?= htmlspecialchars($erros['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="email">E-mail</label>
                            <div class="field">
                                <i class="bi bi-envelope field-icon" aria-hidden="true"></i>
                                <input type="email" id="email" name="email" class="form-control <?= isset($erros['email']) ? 'is-invalid' : '' ?>" placeholder="voce@exemplo.com" autocomplete="email" maxlength="255" required value="<?= htmlspecialchars($dados['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" aria-describedby="email-erro" <?= isset($erros['email']) ? 'aria-invalid="true" data-field-invalid' : '' ?>>
                                <div class="invalid-feedback" id="email-erro"><?= htmlspecialchars($erros['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>
                        <fieldset class="mb-3">
                            <legend class="form-label">Como você quer usar o sistema?</legend>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" id="perfil-organizador" name="perfil" value="ORGANIZADOR" <?= ($dados['perfil'] ?? 'ORGANIZADOR') === 'ORGANIZADOR' ? 'checked' : '' ?> required <?= isset($erros['perfil']) ? 'data-field-invalid aria-describedby="perfil-erro"' : '' ?>>
                                <label class="form-check-label" for="perfil-organizador">Quero organizar campeonatos</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" id="perfil-equipe" name="perfil" value="EQUIPE" <?= ($dados['perfil'] ?? '') === 'EQUIPE' ? 'checked' : '' ?> required>
                                <label class="form-check-label" for="perfil-equipe">Quero inscrever minha equipe</label>
                            </div>
                            <div class="text-danger small mt-1" id="perfil-erro"><?= htmlspecialchars($erros['perfil'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                        </fieldset>
                        <div class="mb-4">
                            <label class="form-label" for="senha">Senha</label>
                            <div class="field">
                                <i class="bi bi-lock field-icon" aria-hidden="true"></i>
                                <input type="password" id="senha" name="senha" class="form-control has-toggle <?= isset($erros['senha']) ? 'is-invalid' : '' ?>" placeholder="Pelo menos 8 caracteres" autocomplete="new-password" minlength="8" required aria-describedby="senha-erro" <?= isset($erros['senha']) ? 'aria-invalid="true" data-field-invalid' : '' ?>>
                                <button type="button" class="btn-toggle" data-password-toggle aria-label="Mostrar senha" aria-controls="senha" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                                <div class="invalid-feedback" id="senha-erro"><?= htmlspecialchars($erros['senha'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-accent btn-lg w-100">Criar conta</button>
                    </form>
                    <p class="text-center small mt-4 mb-0 auth-footer">Já tem uma conta? <a href="<?= BASE_URL ?>/login" class="link-quiet fw-semibold">Entrar</a></p>
                </div>
            </div>
        </section>
    </main>
    <script src="<?= BASE_URL ?>/assets/js/senha.js"></script>
</body>
</html>
