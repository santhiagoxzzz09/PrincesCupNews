<?php
require_once __DIR__ . "/config.php";

function podeAdministrar(string $pagina): bool
{
    $nivel = $_SESSION["admin_nivel"] ?? "";
    if ($pagina === "comentarios.php") {
        return false;
    }
    if ($nivel === "super") {
        return true;
    }
    $permitidas = [
        "editor" => ["index.php", "noticias.php"],
        "moderador" => [
            "index.php",
            "times.php",
            "jogadores.php",
            "jogos.php",
            "classificacao.php",
            "estatisticas.php",
            "sumula.php",
        ],
    ];
    return in_array($pagina, $permitidas[$nivel] ?? [], true);
}

function requireAdmin(): void
{
    if (!isset($_SESSION["admin_id"]) || empty($_SESSION["admin_id"])) {
        header("Location: " . url("login.php?tipo=admin&acesso=restrito"));
        exit();
    }
    if (!isset($_SESSION["_regenerated"])) {
        session_regenerate_id(true);
        $_SESSION["_regenerated"] = time();
    } elseif (time() - $_SESSION["_regenerated"] > 1800) {
        session_regenerate_id(true);
        $_SESSION["_regenerated"] = time();
    }
    $st = getDB()->prepare(
        "SELECT nome,nivel,senha FROM administradores WHERE id=? AND ativo=1",
    );
    $st->execute([$_SESSION["admin_id"]]);
    $admin = $st->fetch();
    if (!$admin || !hash_equals(hash("sha256", $admin["senha"]), $_SESSION["admin_auth"] ?? "")) {
        unset(
            $_SESSION["admin_id"],
            $_SESSION["admin_nome"],
            $_SESSION["admin_nivel"],
        );
        header("Location: " . url("login.php?tipo=admin"));
        exit();
    }
    $_SESSION["admin_nivel"] = $admin["nivel"];
    $_SESSION["admin_nome"] = $admin["nome"];
    if (!podeAdministrar(basename($_SERVER["SCRIPT_NAME"] ?? ""))) {
        http_response_code(403);
        exit("Seu perfil não tem permissão para acessar esta área.");
    }
}

/** Somente destinos conhecidos do portal; nunca redireciona a sites externos. */
function retornoSeguro($destino): string
{
    if (!is_string($destino) || strlen($destino) > 1000 || preg_match('/[\x00-\x20\\\\]/', $destino)) return 'perfil.php';
    $partes = parse_url($destino);
    if ($partes === false || isset($partes['scheme']) || isset($partes['host']) || isset($partes['user'])) return 'perfil.php';
    $pagina = $partes['path'] ?? '';
    if (!in_array($pagina, ['index.php', 'perfil.php', 'noticia.php', 'noticias.php', 'time.php', 'jogador.php', 'equipes.php', 'jogos.php', 'jogo.php', 'classificacao.php', 'estatisticas.php', 'minha-atividade.php'], true)) return 'perfil.php';
    parse_str($partes['query'] ?? '', $query);
    $parametros = [];
    if ($pagina === 'noticia.php' && is_string($query['slug'] ?? null)) $parametros['slug'] = mb_substr($query['slug'], 0, 255);
    if (in_array($pagina, ['time.php', 'jogador.php', 'jogo.php'], true) && is_scalar($query['id'] ?? null)) $parametros['id'] = max(0, (int) $query['id']);
    $fragmento = in_array($partes['fragment'] ?? '', ['comentarios', 'meu-time'], true) ? '#' . $partes['fragment'] : '';
    return $pagina . ($parametros ? '?' . http_build_query($parametros) : '') . $fragmento;
}

function isPortalAuthenticated(): bool
{
    if (isAdmin()) {
        $st = getDB()->prepare(
            "SELECT nome,nivel,senha FROM administradores WHERE id=? AND ativo=1",
        );
        $st->execute([$_SESSION["admin_id"]]);
        $admin = $st->fetch();
        if ($admin && hash_equals(hash("sha256", $admin["senha"]), $_SESSION["admin_auth"] ?? "")) {
            $_SESSION["admin_nivel"] = $admin["nivel"];
            $_SESSION["admin_nome"] = $admin["nome"];
            return true;
        }
        unset(
            $_SESSION["admin_id"],
            $_SESSION["admin_auth"],
            $_SESSION["admin_nome"],
            $_SESSION["admin_nivel"],
        );
    }

    return isUsuarioAutenticado();
}

function isUsuarioAutenticado(): bool
{
    if (!isLogado()) {
        return false;
    }
    $st = getDB()->prepare(
        "SELECT senha FROM usuarios WHERE id=? AND ativo=1",
    );
    $st->execute([$_SESSION["usuario_id"]]);
    $senha = $st->fetchColumn();
    if ($senha && hash_equals(hash("sha256", $senha), $_SESSION["usuario_auth"] ?? "")) {
        return true;
    }
    unset(
        $_SESSION["usuario_id"],
        $_SESSION["usuario_auth"],
        $_SESSION["usuario_nome"],
    );
    return false;
}

function requirePortalAccess(string $retorno = "index.php"): void
{
    if (isPortalAuthenticated()) {
        return;
    }
    $retorno = retornoSeguro($retorno);
    $retornoQuery = rawurlencode($retorno);
    http_response_code(401);
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Acesso para usuários | Princes Cup News</title>
    <link rel="stylesheet" href="<?= h(url("vendor/bootstrap/bootstrap.min.css")) ?>">
    <link rel="stylesheet" href="<?= h(url("vendor/bootstrap-icons/bootstrap-icons.css")) ?>">
    <link rel="stylesheet" href="<?= h(url("css/style.css")) ?>">
    <link rel="stylesheet" href="<?= h(url("css/pro.css?v=" . filemtime(__DIR__ . "/../css/pro.css"))) ?>">
<?= temaCss() ?>
</head>
<body class="auth-page login-page portal-access-page">
    <main class="portal-access-shell">
        <section class="auth-card login-card register-card portal-access-card" role="status" aria-labelledby="portal-access-title">
            <div class="auth-logo">
                <a href="<?= h(url("index.php")) ?>" class="login-brand">
                    <img src="<?= h(url("img/escudos/logo.jpg")) ?>" alt="" class="login-brand-mark">
                    <span class="login-brand-copy"><strong>PRINCES CUP</strong><small>NEWS · TEMPORADA <?= h(APP_SEASON) ?></small></span>
                </a>
            </div>
            <span class="login-eyebrow">Faça parte da competição</span>
            <h1 class="auth-title" id="portal-access-title">Acompanhe a Princes Cup</h1>
            <p class="auth-sub">Entre ou crie sua conta grátis para consultar notícias, jogos, classificação e estatísticas do campeonato.</p>
            <div class="portal-access-actions">
                <a class="btn btn-primary portal-access-login" href="<?= h(url("login.php?acesso=restrito&retorno=" . $retornoQuery)) ?>"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Fazer login</a>
                <a class="btn btn-outline-primary portal-access-register" href="<?= h(url("cadastro.php?retorno=" . $retornoQuery)) ?>"><i class="bi bi-person-plus" aria-hidden="true"></i> Criar conta</a>
            </div>
            <hr class="my-4">
            <p class="text-center mb-0"><a class="portal-access-back" href="<?= h(url("index.php")) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar para o início</a></p>
        </section>
    </main>
</body>
</html>
<?php
    exit();
}

function requireLogin(string $retorno = 'perfil.php'): void
{
    if (isUsuarioAutenticado()) {
        return;
    }
    header('Location: ' . url('login.php?acesso=restrito&retorno=' . rawurlencode(retornoSeguro($retorno))));
    exit();
}

function csrfToken(): string
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function validarCsrf(string $token): bool
{
    return isset($_SESSION["csrf_token"]) &&
        hash_equals($_SESSION["csrf_token"], $token);
}

function inputCsrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' .
        h(csrfToken()) .
        '">';
}

function exigirCsrf(): void
{
    if (!validarCsrf($_POST["csrf_token"] ?? "")) {
        http_response_code(419);
        exit("Sessão expirada. Volte à página e tente novamente.");
    }
}
