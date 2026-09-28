<?php
require_once __DIR__ . "/config.php";

function podeAdministrar(string $pagina): bool
{
    $nivel = $_SESSION["admin_nivel"] ?? "";
    if ($nivel === "super") {
        return true;
    }
    $permitidas = [
        "editor" => ["index.php", "noticias.php", "comentarios.php"],
        "moderador" => [
            "index.php",
            "times.php",
            "jogadores.php",
            "jogos.php",
            "classificacao.php",
            "estatisticas.php",
            "comentarios.php",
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
    if (!in_array($pagina, ['index.php', 'perfil.php', 'noticia.php', 'time.php', 'equipes.php', 'minha-atividade.php', 'jogo.php'], true)) return 'perfil.php';
    parse_str($partes['query'] ?? '', $query);
    $parametros = [];
    if ($pagina === 'noticia.php' && is_string($query['slug'] ?? null)) $parametros['slug'] = mb_substr($query['slug'], 0, 255);
    if (in_array($pagina, ['time.php', 'jogo.php'], true) && is_scalar($query['id'] ?? null)) $parametros['id'] = max(0, (int) $query['id']);
    $fragmento = in_array($partes['fragment'] ?? '', ['comentarios', 'meu-time'], true) ? '#' . $partes['fragment'] : '';
    return $pagina . ($parametros ? '?' . http_build_query($parametros) : '') . $fragmento;
}

function requireLogin(string $retorno = 'perfil.php'): void
{
    if (!empty($_SESSION['usuario_id'])) {
        $st = getDB()->prepare('SELECT senha FROM usuarios WHERE id=? AND ativo=1');
        $st->execute([$_SESSION['usuario_id']]);
        $senha = $st->fetchColumn();
        if ($senha && hash_equals(hash('sha256', $senha), $_SESSION['usuario_auth'] ?? '')) return;
        unset($_SESSION['usuario_id'], $_SESSION['usuario_nome']);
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
