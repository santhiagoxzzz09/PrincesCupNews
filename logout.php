<?php
require_once __DIR__ . "/includes/config.php";
require_once "includes/functions.php";
require_once "includes/auth.php";

// Só sai com o token da própria sessão (link do menu) ou confirmando no botão abaixo.
$token = $_POST["csrf_token"] ?? $_GET["t"] ?? "";
$logado = isAdmin() || isLogado();
if ($logado && !validarCsrf(is_string($token) ? $token : "")) {
    http_response_code(200);
    ?><!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Sair da conta | Princes Cup News</title>
    <link rel="stylesheet" href="<?= h(url("vendor/bootstrap/bootstrap.min.css")) ?>">
    <link rel="stylesheet" href="<?= h(url("vendor/bootstrap-icons/bootstrap-icons.css")) ?>">
    <link rel="stylesheet" href="<?= h(estilo("style.css")) ?>">
    <link rel="stylesheet" href="<?= h(estilo("pro.css")) ?>">
<?= temaCss() ?>
</head>
<body class="auth-page login-page">
<main class="auth-card login-card">
    <h1 class="auth-title">Sair da conta?</h1>
    <p class="auth-sub">Confirme para encerrar a sua sessão no Princes Cup News.</p>
    <form method="post" action="<?= h(url("logout.php")) ?>">
        <?= inputCsrf() ?>
        <button type="submit" class="btn btn-primary w-100 py-2"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sair</button>
    </form>
    <p class="text-center mt-3 mb-0"><a href="<?= h(url("index.php")) ?>" class="text-muted small"><i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar ao portal</a></p>
</main>
</body>
</html>
<?php
    exit();
}

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), "", [
        "expires" => time() - 42000,
        "path" => $p["path"],
        "domain" => $p["domain"],
        "secure" => $p["secure"],
        "httponly" => $p["httponly"],
        "samesite" => $p["samesite"] ?: "Lax",
    ]);
}
session_destroy();
header("Location: " . url("login.php"));
exit();
