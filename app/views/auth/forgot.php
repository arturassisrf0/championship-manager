<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Recupere o acesso à sua conta 1-2 Campeonatos.">
    <title>Recuperar senha | 1-2 Campeonatos</title>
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
        <section class="login-card card w-100 flex-lg-row" aria-labelledby="forgot-title">
            <aside class="brand-panel d-none d-lg-flex flex-column justify-content-center text-center col-lg-6">
                <img src="<?= BASE_URL ?>/assets/img/logo-12campeonatos3.webP" alt="1-2 Campeonatos" class="brand-logo mb-4">
                <p class="brand-headline brand-name">Vamos recuperar seu acesso.</p>
                <p class="lead-text mb-0">Você receberá um link seguro para criar uma nova senha.</p>
            </aside>
            <div class="col-lg-6 p-4 p-sm-5">
                <div class="mx-auto auth-inner">
                    <img src="<?= BASE_URL ?>/assets/img/logo-12campeonatos3.webP" alt="1-2 Campeonatos" class="brand-logo brand-logo-mobile d-lg-none mb-4">
                    <h1 id="forgot-title" class="display-6 fw-bold mb-1">Recuperar senha</h1>
                    <p class="auth-description mb-4">Informe seu e-mail para receber um link de redefinição.</p>
                    <?php if (!empty($sucesso)): ?>
                        <p class="alert alert-success" role="status"><?= htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if (!empty($erro)): ?>
                        <p class="alert alert-danger" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <form action="<?= BASE_URL ?>/esqueci-senha" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-4">
                            <label class="form-label" for="email">E-mail</label>
                            <div class="field">
                                <i class="bi bi-envelope field-icon" aria-hidden="true"></i>
                                <input type="email" id="email" name="email" class="form-control" placeholder="voce@exemplo.com" autocomplete="email" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-accent btn-lg w-100">Enviar link</button>
                    </form>
                    <p class="text-center small mt-4 mb-0"><a href="<?= BASE_URL ?>/login" class="link-quiet fw-semibold">Voltar ao login</a></p>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
