<?php
/**
 * PRINCES CUP NEWS — includes/header.php
 */
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/functions.php";
require_once __DIR__ . "/auth.php";

$pageTitulo = $pageTitulo ?? "Início";
$pageClasse = $pageClasse ?? "";
$pageDescricao = $pageDescricao ?? "Portal oficial da Princes Cup: notícias, jogos, classificação, equipes e estatísticas.";
$pageTipo = $pageTipo ?? "website";
// Páginas pessoais não devem aparecer em buscadores.
$pageRobots = $pageRobots ?? (in_array(basename($_SERVER["SCRIPT_NAME"] ?? ""), ["perfil.php", "minha-atividade.php", "404.php"], true) ? "noindex" : "");
// Imagem usada quando o link é compartilhado (WhatsApp, redes sociais).
$origemSite = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off" ? "https" : "http") . "://" . preg_replace('/[^A-Za-z0-9.:\\[\\]-]/', "", $_SERVER["HTTP_HOST"] ?? "localhost");
$pageImagemAbs = $origemSite . url($pageImagem ?? "img/escudos/logo.jpg");
// Endereço oficial da página, sem parâmetros de filtro que geram conteúdo repetido.
$consultaCanonica = array_intersect_key($_GET, array_flip(["id", "slug"]));
$pageCanonica = $origemSite . ($_SERVER["SCRIPT_NAME"] ?? "/") . ($consultaCanonica ? "?" . http_build_query($consultaCanonica) : "");

$pdo = getDB();
$contaHeader = null;
$avatarHeader = null;
if (isLogado() && !isAdmin()) {
    $consultaConta = $pdo->prepare('SELECT nome,email,avatar,senha FROM usuarios WHERE id=? AND ativo=1');
    $consultaConta->execute([$_SESSION['usuario_id']]);
    $contaHeader = $consultaConta->fetch();
    if (!$contaHeader || !hash_equals(hash('sha256', $contaHeader['senha']), $_SESSION['usuario_auth'] ?? '')) {
        unset($_SESSION['usuario_id'], $_SESSION['usuario_nome']);
    } else {
        $arquivoAvatar = $contaHeader['avatar'];
        if ($arquivoAvatar && basename($arquivoAvatar) === $arquivoAvatar && is_file(__DIR__.'/../img/usuarios/'.$arquivoAvatar)) {
            $avatarHeader = url('img/usuarios/'.rawurlencode($arquivoAvatar));
        }
    }
}
$totalTimesPortal = (int) $pdo
    ->query("SELECT COUNT(*) FROM times")
    ->fetchColumn();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitulo) ?> | Princes Cup News</title>
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap/bootstrap.min.css",
    ) ?>">
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap-icons/bootstrap-icons.css",
    ) ?>">
    <link rel="stylesheet" href="<?= h(estilo("style.css")) ?>">
    <link rel="stylesheet" href="<?= url(
        "css/pro.css?v=" . filemtime(__DIR__ . "/../css/pro.css"),
    ) ?>">
    <meta name="description" content="<?= h($pageDescricao) ?>">
    <link rel="canonical" href="<?= h($pageCanonica) ?>">
<?php if ($pageRobots !== ""): ?>    <meta name="robots" content="<?= h($pageRobots) ?>">
<?php endif; ?>
    <meta property="og:url" content="<?= h($pageCanonica) ?>">
    <meta property="og:site_name" content="Princes Cup News">
    <meta property="og:type" content="<?= h($pageTipo) ?>">
    <meta property="og:title" content="<?= h($pageTitulo) ?> | Princes Cup News">
    <meta property="og:description" content="<?= h($pageDescricao) ?>">
    <meta property="og:image" content="<?= h($pageImagemAbs) ?>">
    <meta property="og:locale" content="pt_BR">
    <meta name="twitter:card" content="summary_large_image">
<?= temaCss() ?>
</head>
<body class="<?= h($pageClasse) ?>">

<a href="#conteudo" class="skip-link">Pular para o conteúdo</a>
<!-- HEADER -->
<header class="site-header">
    <div class="container">
        <div class="header-inner">
            <a href="<?= url(
                "index.php",
            ) ?>" class="site-logo" aria-label="Princes Cup News - Início">
                <div class="logo-mark"><img src="<?= url(
                    "img/escudos/logo.jpg",
                ) ?>" alt=""></div>
                <div class="logo-text">
                    <span class="logo-princes">PRINCES CUP</span>
                    <span class="logo-cup">NEWS <em>• <?= h(
                        APP_SEASON,
                    ) ?></em></span>
                </div>
            </a>

            <form action="<?= url(
                "noticias.php",
            ) ?>" method="get" class="header-search portal-search d-none d-lg-flex" role="search">
                <i class="bi bi-search search-icon" aria-hidden="true"></i>
                <input type="search" name="q" class="form-control" placeholder="Buscar notícias" value="<?= h(
                    $_GET["q"] ?? "",
                ) ?>" aria-label="Buscar notícias">
                <button type="button" class="search-clear" aria-label="Limpar busca" title="Limpar busca" hidden><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                <button type="submit" class="search-submit">Buscar</button>
            </form>

            <div class="header-user">
                <?php if (isAdmin() || isLogado()): ?>
                    <details class="account-menu">
                        <summary class="account-trigger" aria-label="Abrir menu da conta" title="Minha conta">
                            <span class="account-avatar <?= isAdmin() ? 'account-avatar-admin' : '' ?>">
                                <?php if ($avatarHeader): ?>
                                    <img src="<?= h($avatarHeader) ?>" alt="" width="42" height="42">
                                <?php else: ?>
                                    <i class="bi <?= isAdmin() ? 'bi-shield-lock-fill' : 'bi-person-fill' ?>" aria-hidden="true"></i>
                                <?php endif; ?>
                            </span>
                            <i class="bi bi-chevron-down account-chevron" aria-hidden="true"></i>
                        </summary>
                        <div class="account-dropdown">
                            <div class="account-dropdown-identity">
                                <small><?= isAdmin() ? 'ADMINISTRAÇÃO' : 'MINHA CONTA' ?></small>
                                <strong><?= h(isAdmin() ? ($_SESSION['admin_nome'] ?? 'Administrador') : $contaHeader['nome']) ?></strong>
                                <span><?= h(isAdmin() ? 'Gerencie o portal e a competição' : $contaHeader['email']) ?></span>
                            </div>
                            <?php if (isAdmin()): ?>
                                <a href="<?= url('admin/index.php') ?>"><i class="bi bi-grid-1x2" aria-hidden="true"></i> Painel administrativo</a>
                            <?php else: ?>
                                <a href="<?= url('perfil.php') ?>"><i class="bi bi-person-gear" aria-hidden="true"></i> Meu perfil</a>
                                <a href="<?= url('minha-atividade.php') ?>"><i class="bi bi-chat-square-text" aria-hidden="true"></i> Meus comentários</a>
                                <a href="<?= url('perfil.php#meu-time') ?>"><i class="bi bi-star" aria-hidden="true"></i> Meu time favorito</a>
                                <a href="<?= url('perfil.php#avatar') ?>"><i class="bi bi-camera" aria-hidden="true"></i> Alterar foto</a>
                            <?php endif; ?>
                            <div class="account-dropdown-divider"></div>
                            <a href="<?= h(urlSair()) ?>"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sair da conta</a>
                        </div>
                    </details>
                <?php else: ?>
                    <a href="<?= url(
                        "login.php",
                    ) ?>" class="account-link"><i class="bi bi-person" aria-hidden="true"></i><span>Entrar</span></a>
                    <a href="<?= url(
                        "cadastro.php",
                    ) ?>" class="header-cta d-none d-md-inline-flex">Criar conta</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<!-- NAVEGAÇÃO PRINCIPAL -->
<nav class="site-nav navbar navbar-expand-lg" aria-label="Navegação principal">
    <div class="container">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu" aria-controls="navMenu" aria-expanded="false" aria-label="Abrir menu">
            <i class="bi bi-list" aria-hidden="true"></i><span>Menu</span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link <?= $pageTitulo ===
                "Início"
                    ? 'active" aria-current="page'
                    : "" ?>" href="<?= url("index.php") ?>">Início</a></li>
                <li class="nav-item"><a class="nav-link <?= $pageTitulo ===
                "Notícias"
                    ? 'active" aria-current="page'
                    : "" ?>" href="<?= url("noticias.php") ?>">Notícias</a></li>
                <li class="nav-item"><a class="nav-link <?= $pageTitulo ===
                "Jogos"
                    ? 'active" aria-current="page'
                    : "" ?>" href="<?= url("jogos.php") ?>">Jogos e resultados</a></li>
                <li class="nav-item"><a class="nav-link <?= $pageTitulo ===
                "Classificação"
                    ? 'active" aria-current="page'
                    : "" ?>" href="<?= url(
    "classificacao.php",
) ?>">Classificação</a></li>
                <li class="nav-item"><a class="nav-link <?= $pageTitulo ===
                "Estatísticas"
                    ? 'active" aria-current="page'
                    : "" ?>" href="<?= url(
    "estatisticas.php",
) ?>">Estatísticas</a></li>
                <li class="nav-item"><a class="nav-link <?= $pageTitulo ===
                "Equipes"
                    ? 'active" aria-current="page'
                    : "" ?>" href="<?= url("equipes.php") ?>">Times</a></li>
                <li class="nav-item"><a class="nav-link <?= $pageTitulo ===
                "Sobre"
                    ? 'active" aria-current="page'
                    : "" ?>" href="<?= url("sobre.php") ?>">Sobre</a></li>
            </ul>
            <div class="nav-meta d-none d-xl-flex">
                <span>Princes Cup · <?= h(APP_SEASON) ?></span>
            </div>
            <form action="<?= url(
                "noticias.php",
            ) ?>" method="get" class="portal-search d-flex d-lg-none mobile-search mt-3 mb-2" role="search">
                <i class="bi bi-search search-icon" aria-hidden="true"></i><input type="search" name="q" class="form-control" placeholder="Buscar notícias" aria-label="Buscar notícias" value="<?= h(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>">
                <button type="button" class="search-clear" aria-label="Limpar busca" title="Limpar busca" hidden><i class="bi bi-x-lg" aria-hidden="true"></i></button><button type="submit" class="search-submit">Buscar</button>
            </form>
        </div>
    </div>
</nav>

<?php
$flash = flashMsg();
if ($flash): ?><div class="container mt-3"><?= $flash ?></div><?php endif;
?>
<main class="site-main" id="conteudo" tabindex="-1">
