<?php
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
$slugRetorno = is_string($_GET["slug"] ?? null) ? rawurlencode($_GET["slug"]) : "";
requirePortalAccess("noticia.php?slug=" . $slugRetorno);

$pdo = getDB();
$slug = trim($_GET["slug"] ?? "");
if (!$slug) {
    header("Location: noticias.php");
    exit();
}

$stmt = $pdo->prepare(
    "SELECT n.*, a.nome AS autor FROM noticias n JOIN administradores a ON a.id=n.admin_id WHERE n.slug=? AND n.publicada=1 LIMIT 1",
);
$stmt->execute([$slug]);
$noticia = $stmt->fetch();
if (!$noticia) {
    require __DIR__ . "/404.php";
    exit();
}

// Conta uma leitura por visita: atualizar a página (F5) não infla o número.
$lidas = $_SESSION["pcn_noticias_lidas"] ?? [];
if (!in_array((int) $noticia["id"], $lidas, true)) {
    $pdo->prepare(
        "UPDATE noticias SET visualizacoes=visualizacoes+1 WHERE id=?",
    )->execute([$noticia["id"]]);
    $noticia["visualizacoes"]++;
    $lidas[] = (int) $noticia["id"];
    $_SESSION["pcn_noticias_lidas"] = array_slice($lidas, -200);
}

$rel = $pdo->prepare(
    "SELECT id,titulo,slug,imagem,categoria,publicado_em FROM noticias WHERE publicada=1 AND categoria=? AND id!=? ORDER BY publicado_em DESC LIMIT 3",
);
$rel->execute([$noticia["categoria"], $noticia["id"]]);
$relacionadas = $rel->fetchAll();

$pageTitulo = $noticia["titulo"];
$pageTipo = "article";
$pageDescricao = truncar((string) ($noticia["subtitulo"] ?: $noticia["conteudo"]), 155);
if ($noticia["imagem"] && basename($noticia["imagem"]) === $noticia["imagem"] && is_file(__DIR__ . "/img/" . $noticia["imagem"])) {
    $pageImagem = "img/" . rawurlencode($noticia["imagem"]);
}
require_once "includes/header.php";
$dadosNoticia = [
    "@context" => "https://schema.org",
    "@type" => "NewsArticle",
    "headline" => $noticia["titulo"],
    "description" => $pageDescricao,
    "datePublished" => date("c", strtotime((string) $noticia["publicado_em"])),
    "dateModified" => date("c", strtotime((string) ($noticia["atualizado_em"] ?: $noticia["publicado_em"]))),
    "author" => ["@type" => "Person", "name" => $noticia["autor"] ?? "Princes Cup News"],
    "publisher" => ["@type" => "Organization", "name" => "Princes Cup News"],
    "image" => [$pageImagemAbs],
    "mainEntityOfPage" => $pageCanonica,
];
?>
<script type="application/ld+json"<?= nonce() ?>><?= json_encode($dadosNoticia, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php
?>
<div style="position:fixed;top:0;left:0;z-index:9999;height:3px;background:var(--vermelho);width:0%;transition:width .1s;" id="readingProgress"></div>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><a href="noticias.php">Notícias</a><span class="sep">/</span><span><?= h(
            truncar($noticia["titulo"], 40),
        ) ?></span></div>
        <div class="d-flex align-items-center gap-2 mb-2"><?=
        labelCategoria($noticia["categoria"]);
        if (
            $noticia["destaque"]
        ): ?><span class="badge-destaque"><i class="bi bi-star-fill"></i> Destaque</span><?php endif;
        ?></div>
        <h1 style="font-size:clamp(1.4rem,4vw,2rem);font-weight:800;color:#fff;line-height:1.3;"><?= h(
            $noticia["titulo"],
        ) ?></h1>
        <?php if (
            $noticia["subtitulo"]
        ): ?><p style="color:rgba(255,255,255,.7);margin-top:8px;"><?= h(
    $noticia["subtitulo"],
) ?></p><?php endif; ?>
        <div class="d-flex flex-wrap gap-3 mt-3" style="font-size:.82rem;color:rgba(255,255,255,.6);">
            <span><i class="bi bi-person"></i> <?= h(
                $noticia["autor"],
            ) ?></span>
            <span><i class="bi bi-calendar3"></i> <?= dataFormatada(
                $noticia["publicado_em"],
                true,
            ) ?></span>
            <span><i class="bi bi-eye"></i> <?= number_format(
                $noticia["visualizacoes"],
            ) ?> visualizações</span>
        </div>
    </div>
</section>
<div class="container section-spacing article-page-shell">
    <div class="row g-4">
        <div class="col-12 col-xl-10 mx-auto">
            <article class="card p-0" style="overflow:hidden;">
                <?php if (
                    $noticia["imagem"] &&
                    file_exists("img/" . $noticia["imagem"])
                ): ?>
                <img class="article-cover" src="img/<?= h($noticia["imagem"]) ?>" alt="<?= h(
    $noticia["titulo"],
) ?>">
                <?php endif; ?>
                <div class="card-body p-4 p-lg-5">
                    <div class="noticia-body"><?= sanitizarNoticia(
                        $noticia["conteudo"],
                    ) ?></div>
                    <div class="mt-5 pt-4" style="border-top:2px solid var(--borda);">
                        <p class="fw-700 mb-3">Compartilhar:</p>
                        <?php $url =
                            "http" .
                            (!empty($_SERVER["HTTPS"]) ? "s" : "") .
                            "://" .
                            $_SERVER["HTTP_HOST"] .
                            url("noticia.php?slug=" . urlencode($slug)); ?>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="https://wa.me/?text=<?= urlencode(
                                $noticia["titulo"],
                            ) .
                                "%20" .
                                urlencode(
                                    $url,
                                ) ?>" target="_blank" class="btn btn-sm btn-success"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode(
                                $url,
                            ) ?>" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-facebook"></i> Facebook</a>
                            <a href="https://twitter.com/intent/tweet?text=<?= urlencode(
                                $noticia["titulo"],
                            ) ?>&amp;url=<?= urlencode(
                                $url,
                            ) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-share-x"><i class="bi bi-twitter-x" aria-hidden="true"></i> Twitter</a>
                            <button type="button" class="btn btn-sm btn-share-instagram" data-compartilhar-instagram data-url="<?= h($url) ?>" data-titulo="<?= h($noticia["titulo"]) ?>"><i class="bi bi-instagram" aria-hidden="true"></i> <span>Instagram</span></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-copiar="<?= $url ?>"><i class="bi bi-link-45deg" aria-hidden="true"></i> <span>Copiar link</span></button>
                        </div>
                    </div>
                </div>
            </article>
            <?php include "includes/comentarios-noticia.php"; ?>
            <nav class="match-detail-actions" aria-label="Mais opções">
                <a href="jogos.php" class="match-navigation-link"><i class="bi bi-calendar3" aria-hidden="true"></i><span>Calendário completo</span></a>
                <a href="classificacao.php" class="match-navigation-link"><i class="bi bi-list-ol" aria-hidden="true"></i><span>Ver classificação</span></a>
                <a href="index.php" class="match-navigation-link"><i class="bi bi-house-door" aria-hidden="true"></i><span>Voltar ao início</span></a>
            </nav>
            <?php if ($relacionadas): ?>
            <section class="related-news mt-5" aria-labelledby="related-news-title">
                <h2 id="related-news-title" class="section-title">Notícias relacionadas</h2>
                <div class="related-news-grid">
                    <?php foreach ($relacionadas as $r): ?>
                    <a href="noticia.php?slug=<?= h($r["slug"]) ?>" class="related-news-card">
                        <?php if ($r["imagem"] && file_exists("img/" . $r["imagem"])): ?>
                            <img src="img/<?= h($r["imagem"]) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="related-news-fallback" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>
                        <?php endif; ?>
                        <span class="related-news-copy"><strong><?= h(truncar($r["titulo"], 60)) ?></strong><small><i class="bi bi-clock" aria-hidden="true"></i> <?= dataRelativa($r["publicado_em"]) ?></small></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once "includes/footer.php"; ?>
