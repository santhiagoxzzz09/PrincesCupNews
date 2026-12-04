<?php
/** Página exibida quando o endereço não existe (ver ErrorDocument no .htaccess). */
http_response_code(404);
$pageTitulo = "Página não encontrada";
$pageClasse = "not-found-page";
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/functions.php";
require_once __DIR__ . "/includes/auth.php";
require __DIR__ . "/includes/header.php";
?>
<div class="container section-spacing page-shell-pro">
    <div class="community-panel empty-participation not-found-panel">
        <span class="not-found-code" aria-hidden="true">404</span>
        <h1>Página não encontrada</h1>
        <p>O endereço pode ter sido digitado errado ou a página foi movida. Escolha um dos caminhos abaixo para continuar acompanhando a Princes Cup.</p>
        <div class="not-found-links">
            <a class="btn btn-primary" href="<?= h(url("index.php")) ?>"><i class="bi bi-house" aria-hidden="true"></i> Página inicial</a>
            <a class="btn btn-outline-primary" href="<?= h(url("noticias.php")) ?>"><i class="bi bi-newspaper" aria-hidden="true"></i> Notícias</a>
            <a class="btn btn-outline-primary" href="<?= h(url("jogos.php")) ?>"><i class="bi bi-calendar3" aria-hidden="true"></i> Jogos e resultados</a>
        </div>
    </div>
</div>
<?php require __DIR__ . "/includes/footer.php"; ?>
