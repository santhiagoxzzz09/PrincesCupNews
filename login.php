<?php
$pageTitulo = "Login";
require_once __DIR__ . "/includes/config.php";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
require_once "includes/limite-login.php";
$retorno = retornoSeguro($_POST["retorno"] ?? $_GET["retorno"] ?? "index.php");
require_once "includes/admin-migration.php";
$tipo = ($_POST["tipo"] ?? $_GET["tipo"] ?? "usuario") === "admin" ? "admin" : "usuario";

if (isAdmin()) {
    header("Location: admin/index.php");
    exit();
}
if (isLogado() && $tipo !== "admin") {
    header("Location: " . $retorno);
    exit();
}

$erro = "";
$acesso = $_GET["acesso"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
    $email = trim($_POST["email"] ?? "");
    $senha = $_POST["senha"] ?? "";

    if (!$email || !$senha) {
        $erro = "Preencha e-mail e senha.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "E-mail inválido.";
    } elseif (($esperaLogin = minutosBloqueioLogin(getDB(), $tipo, $email)) > 0) {
        $erro = "Muitas tentativas seguidas. Aguarde " . $esperaLogin . ($esperaLogin === 1 ? " minuto" : " minutos") . " e tente de novo, ou use \"Esqueci minha senha\".";
    } else {
        $pdo = getDB();
        if ($tipo === "admin") {
            migrarHashAdminDemonstracao($pdo);
            $stmt = $pdo->prepare(
                "SELECT * FROM administradores WHERE email=? AND ativo=1 LIMIT 1",
            );
            $stmt->execute([$email]);
            $admin = $stmt->fetch();
            $senhaValida = $admin && password_verify($senha, $admin["senha"]);
            if ($admin && $senhaValida) {
                limparFalhasLogin($pdo, $tipo, $email);
                session_regenerate_id(true);
                unset($_SESSION["usuario_id"], $_SESSION["usuario_nome"]);
                $_SESSION["admin_id"] = $admin["id"];
                $_SESSION["admin_auth"] = hash("sha256", $admin["senha"]);
                $_SESSION["admin_nome"] = $admin["nome"];
                $_SESSION["admin_nivel"] = $admin["nivel"];
                $pdo->prepare(
                    "UPDATE administradores SET ultimo_acesso=NOW() WHERE id=?",
                )->execute([$admin["id"]]);
                redirecionar(
                    "admin/index.php",
                    "Bem-vindo ao painel, " . $admin["nome"] . "!",
                );
            } else {
                registrarFalhaLogin($pdo, $tipo, $email);
                $erro = "Credenciais de administrador inválidas.";
            }
        } else {
            $stmt = $pdo->prepare(
                "SELECT * FROM usuarios WHERE email=? AND ativo=1 LIMIT 1",
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user && password_verify($senha, $user["senha"])) {
                limparFalhasLogin($pdo, $tipo, $email);
                session_regenerate_id(true);
                $_SESSION["usuario_id"] = $user["id"];
                $_SESSION["usuario_auth"] = hash("sha256", $user["senha"]);
                $_SESSION["usuario_nome"] = $user["nome"];
                redirecionar($retorno, "Bem-vindo, " . $user["nome"] . "!");
            } else {
                registrarFalhaLogin($pdo, $tipo, $email);
                $erro = "E-mail ou senha incorretos.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Login | Princes Cup News</title>
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap/bootstrap.min.css",
    ) ?>">
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap-icons/bootstrap-icons.css",
    ) ?>">
    <link rel="stylesheet" href="<?= h(url("css/style.css?v=" . filemtime(__DIR__ . "/css/style.css"))) ?>">
    <link rel="stylesheet" href="<?= h(url("css/pro.css?v=" . filemtime(__DIR__ . "/css/pro.css"))) ?>">
<?= temaCss() ?>
</head>
<body class="auth-page login-page">
<div class="auth-card login-card">
    <div class="auth-logo">
        <a href="index.php" class="login-brand">
            <img src="<?= url(
                "img/escudos/logo.jpg",
            ) ?>" alt="" class="login-brand-mark">
            <span class="login-brand-copy"><strong>PRINCES CUP</strong><small>NEWS · TEMPORADA <?= h(APP_SEASON) ?></small></span>
        </a>
    </div>
    <span class="login-eyebrow">Acesso ao portal</span>
    <h1 class="auth-title">Fazer login</h1>
    <p class="auth-sub">Comente nas notícias e acompanhe seu time favorito.</p>

    <?php if ($acesso === "restrito"): ?>
        <div class="alert alert-warning"><i class="bi bi-shield-exclamation"></i> Crie uma conta ou entre para consultar as informações do campeonato.</div>
    <?php endif; ?>
    <?php if ($erro): ?>
        <div class="alert alert-danger" role="alert"><i class="bi bi-x-circle" aria-hidden="true"></i> <?= h(
            $erro,
        ) ?></div>
    <?php endif; ?>

    <div class="btn-group w-100 mb-4 login-type-switch" role="group" aria-label="Tipo de acesso">
        <input type="radio" class="btn-check" name="tipo" form="formLogin" id="tipoUsuario" value="usuario" <?= $tipo === "usuario" ? "checked" : "" ?>>
        <label class="btn login-type-option" for="tipoUsuario"><i class="bi bi-person"></i> Usuário</label>
        <input type="radio" class="btn-check" name="tipo" form="formLogin" id="tipoAdmin" value="admin" <?= $tipo === "admin" ? "checked" : "" ?>>
        <label class="btn login-type-option" for="tipoAdmin"><i class="bi bi-shield-lock"></i> Administrador</label>
    </div>

    <form method="post" action="login.php" id="formLogin" novalidate>
        <?= inputCsrf() ?>
        <input type="hidden" name="retorno" value="<?= h($retorno) ?>">
        <div class="mb-3">
            <label class="form-label" for="email">E-mail</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                <input type="email" class="form-control" id="email" name="email" placeholder="seu@email.com" autocomplete="email" value="<?= h(
                    $_POST["email"] ?? "",
                ) ?>" required autofocus>
            </div>
        </div>
        <div class="mb-4">
            <label class="form-label" for="senha">Senha</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                <input type="password" class="form-control" id="senha" name="senha" placeholder="••••••••" autocomplete="current-password" required>
                <button type="button" class="input-group-text bg-light border-start-0" id="toggleSenha" aria-label="Mostrar ou ocultar senha" style="cursor:pointer;"><i class="bi bi-eye" id="iconeOlho"></i></button>
            </div>
        </div>
        <p class="text-end mb-3"><a href="esqueci-senha.php?tipo=<?= h($tipo) ?>" class="small" id="link-recuperacao">Esqueci minha senha</a></p>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-700" id="btnEntrar"><i class="bi bi-box-arrow-in-right"></i> Entrar</button>
    </form>
    <hr class="my-4">
    <p class="text-center text-muted small mb-3">Não tem conta? <a href="<?= h(url('cadastro.php?retorno=' . rawurlencode($retorno))) ?>" class="fw-600 text-azul">Cadastre-se gratuitamente</a></p>
    <p class="text-center mb-3"><a href="index.php" class="text-muted small"><i class="bi bi-arrow-left"></i> Voltar ao portal</a></p>

</div>
<script src="<?= url("vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script<?= nonce() ?>>
document.querySelectorAll('input[name=tipo]').forEach(input => input.addEventListener('change', () => { document.getElementById('link-recuperacao').href = 'esqueci-senha.php?tipo=' + input.value; }));
document.getElementById('toggleSenha').addEventListener('click', () => {
    const i = document.getElementById('senha');
    const ic = document.getElementById('iconeOlho');
    i.type = i.type==='password'?'text':'password';
    ic.className = i.type==='password'?'bi bi-eye':'bi bi-eye-slash';
});
</script>
</body>
</html>
