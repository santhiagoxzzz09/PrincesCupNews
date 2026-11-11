<?php
require_once __DIR__ . "/includes/config.php";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
$retorno = retornoSeguro($_POST["retorno"] ?? $_GET["retorno"] ?? "index.php");

if (isLogado() || isAdmin()) {
    header("Location: index.php");
    exit();
}

$erro = "";
$sucesso = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
    $nome = trim($_POST["nome"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $senha = $_POST["senha"] ?? "";
    $senha2 = $_POST["senha2"] ?? "";

    if (!$nome || !$email || !$senha || !$senha2) {
        $erro = "Preencha todos os campos.";
    } elseif (mb_strlen($nome) < 3 || mb_strlen($nome) > 100) {
        $erro = "O nome deve ter de 3 a 100 caracteres.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $erro = "E-mail inválido.";
    } elseif (mb_strlen($senha) < 8) {
        $erro = "A senha deve ter pelo menos 8 caracteres.";
    } elseif ($senha !== $senha2) {
        $erro = "As senhas não coincidem.";
    } else {
        $pdo = getDB();
        $check = $pdo->prepare("SELECT id FROM usuarios WHERE email=? LIMIT 1");
        $check->execute([$email]);
        if ($check->fetch()) {
            $erro = "Este e-mail já está cadastrado.";
        } else {
            $hash = password_hash($senha, PASSWORD_BCRYPT, ["cost" => 12]);
            $pdo->prepare(
                "INSERT INTO usuarios (nome,email,senha) VALUES (?,?,?)",
            )->execute([$nome, $email, $hash]);
            $sucesso = "Cadastro realizado! Faça login para acessar o portal.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro | Princes Cup News</title>
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap/bootstrap.min.css",
    ) ?>">
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap-icons/bootstrap-icons.css",
    ) ?>">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/pro.css">
<?= temaCss() ?>
</head>
<body class="auth-page login-page register-page">
<div class="auth-card login-card register-card">
    <div class="auth-logo">
        <a href="index.php" class="login-brand">
            <img src="<?= url(
                "img/escudos/logo.jpg",
            ) ?>" alt="" class="login-brand-mark">
            <span class="login-brand-copy"><strong>PRINCES CUP</strong><small>NEWS · TEMPORADA 2026</small></span>
        </a>
    </div>
    <span class="login-eyebrow">Faça parte da competição</span>
    <h2 class="auth-title">Criar Conta</h2>
    <p class="auth-sub">Crie sua conta para comentar e salvar seu time favorito.</p>

    <?php if (
        $erro
    ): ?><div class="alert alert-danger"><i class="bi bi-x-circle"></i> <?= h(
    $erro,
) ?></div><?php endif; ?>
    <?php if ($sucesso): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle"></i> <?= h(
            $sucesso,
        ) ?></div>
        <a href="<?= h(url('login.php?retorno=' . rawurlencode($retorno))) ?>" class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right"></i> Fazer Login</a>
    <?php else: ?>
    <form method="post" action="cadastro.php" novalidate>
        <?= inputCsrf() ?>
        <input type="hidden" name="retorno" value="<?= h($retorno) ?>">
        <div class="mb-3">
            <label class="form-label" for="nome">Nome completo</label>
            <div class="input-group"><span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
            <input type="text" class="form-control" id="nome" name="nome" placeholder="Seu nome" value="<?= h(
                $_POST["nome"] ?? "",
            ) ?>" required autofocus></div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="email">E-mail</label>
            <div class="input-group"><span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
            <input type="email" class="form-control" id="email" name="email" placeholder="seu@email.com" value="<?= h(
                $_POST["email"] ?? "",
            ) ?>" required></div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="senha">Senha</label>
            <div class="input-group"><span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
            <input type="password" class="form-control" id="senha" name="senha" placeholder="Mínimo 8 caracteres" required minlength="8">
            <button type="button" class="input-group-text bg-light border-start-0" data-toggle-password="senha" aria-label="Mostrar senha" style="cursor:pointer;"><i class="bi bi-eye" aria-hidden="true"></i></button></div>
        </div>
        <div class="mb-4">
            <label class="form-label" for="senha2">Confirmar senha</label>
            <div class="input-group"><span class="input-group-text bg-light"><i class="bi bi-lock-fill"></i></span>
            <input type="password" class="form-control" id="senha2" name="senha2" placeholder="Repita a senha" required>
            <button type="button" class="input-group-text bg-light border-start-0" data-toggle-password="senha2" aria-label="Mostrar senha de confirmação" style="cursor:pointer;"><i class="bi bi-eye" aria-hidden="true"></i></button></div>
        </div>
        <button type="submit" class="btn w-100 py-2 fw-700 register-submit"><i class="bi bi-person-plus"></i> Criar Conta</button>
    </form>
    <?php endif; ?>
    <hr class="my-4">
    <p class="text-center text-muted small mb-0">Já tem conta? <a href="<?= h(url('login.php?retorno=' . rawurlencode($retorno))) ?>" class="fw-600 text-azul">Fazer login</a></p>
    <p class="text-center mt-2"><a href="index.php" class="text-muted small"><i class="bi bi-arrow-left"></i> Voltar ao portal</a></p>
</div>
<script src="<?= url("vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script>
document.querySelectorAll('[data-toggle-password]').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);
        const icon = button.querySelector('i');
        const mostrar = input.type === 'password';
        input.type = mostrar ? 'text' : 'password';
        icon.className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
        button.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
    });
});
</script>
</body>
</html>
