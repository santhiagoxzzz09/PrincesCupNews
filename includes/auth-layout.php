<?php
/**
 * PRINCES CUP NEWS — includes/auth-layout.php
 * Moldura das telas de conta (esqueci a senha, redefinir senha): painel da marca + cartão do formulário.
 */
function authInicio(string $titulo, string $descricao, string $icone = 'bi-person-lock'): void
{
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: no-referrer');
    ?><!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex">
    <title><?= h($titulo) ?> | Princes Cup News</title>
    <link rel="stylesheet" href="<?= url('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= url('vendor/bootstrap-icons/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= h(estilo('style.css')) ?>">
    <link rel="stylesheet" href="<?= h(estilo('pro.css')) ?>">
<?= temaCss() ?>
</head>
<body class="auth-page login-page pc-auth-split">
<aside class="pc-auth-hero" aria-hidden="true">
    <a href="<?= url('index.php') ?>" class="pc-auth-hero-brand" tabindex="-1">
        <img src="<?= url('img/escudos/logo.jpg') ?>" alt="">
        <span><strong>PRINCES CUP</strong><small>NEWS · <?= h(APP_SEASON) ?></small></span>
    </a>
    <div class="pc-auth-hero-copy">
        <span class="pc-kicker">Temporada <?= h(APP_SEASON) ?></span>
        <p class="pc-auth-hero-title">Todo o campeonato<br><em>na palma da mão.</em></p>
        <ul>
            <li><i class="bi bi-calendar2-week"></i> Jogos e resultados ao vivo</li>
            <li><i class="bi bi-trophy"></i> Classificação automática</li>
            <li><i class="bi bi-newspaper"></i> Notícias da competição</li>
        </ul>
    </div>
    <small class="pc-auth-hero-foot"><?= h(APP_CITY) ?></small>
</aside>
<main class="auth-card login-card recovery-card pc-auth-card">
    <a href="<?= url('index.php') ?>" class="login-brand pc-auth-mobile-brand">
        <img src="<?= url('img/escudos/logo.jpg') ?>" alt="" class="login-brand-mark">
        <span class="login-brand-copy"><strong>PRINCES CUP</strong><small>NEWS · SUA CONTA</small></span>
    </a>
    <span class="pc-auth-icon"><i class="bi <?= h($icone) ?>" aria-hidden="true"></i></span>
    <h1 class="auth-title"><?= h($titulo) ?></h1>
    <p class="auth-sub"><?= h($descricao) ?></p>
<?php
}

function authFim(string $tipo = 'usuario', bool $mostrarVoltar = true): void
{
    if ($mostrarVoltar): ?>
    <p class="pc-auth-voltar"><a href="<?= url($tipo === 'admin' ? 'login.php?tipo=admin' : 'login.php') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar ao login</a></p>
<?php endif; ?>
</main>
<script<?= nonce() ?>>
document.querySelectorAll('form[data-loading-form]').forEach(f => f.addEventListener('submit', () => {
    const b = f.querySelector('button[type=submit]');
    if (b) { b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Enviando…'; }
}));
</script>
</body>
</html>
<?php
}
