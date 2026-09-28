<?php
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";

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
    header("Location: noticias.php");
    exit();
}

$pdo->prepare(
    "UPDATE noticias SET visualizacoes=visualizacoes+1 WHERE id=?",
)->execute([$noticia["id"]]);

$rel = $pdo->prepare(
    "SELECT id,titulo,slug,imagem,categoria,publicado_em FROM noticias WHERE publicada=1 AND categoria=? AND id!=? ORDER BY publicado_em DESC LIMIT 3",
);
$rel->execute([$noticia["categoria"], $noticia["id"]]);
$relacionadas = $rel->fetchAll();

$pageTitulo = $noticia["titulo"];
require_once "includes/header.php";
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
        <div class="col-lg-8">
            <article class="card p-0" style="overflow:hidden;">
                <?php if (
                    $noticia["imagem"] &&
                    file_exists("img/" . $noticia["imagem"])
                ): ?>
                <img src="img/<?= h($noticia["imagem"]) ?>" alt="<?= h(
    $noticia["titulo"],
) ?>" style="width:100%;max-height:450px;object-fit:cover;">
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
                            <button class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText('<?= $url ?>').then(()=>alert('Link copiado!'))"><i class="bi bi-link-45deg"></i> Copiar link</button>
                        </div>
                    </div>
                </div>
            </article>
            <?php include "includes/comentarios-noticia.php"; ?>
            <div class="d-flex justify-content-between mt-4 gap-3">
                <a href="noticias.php" class="btn btn-outline-primary"><i class="bi bi-arrow-left"></i> Todas as notícias</a>
                <?php if (
                    isAdmin()
                ): ?><a href="admin/noticias.php?editar=<?= $noticia[
    "id"
] ?>" class="btn btn-warning"><i class="bi bi-pencil"></i> Editar notícia</a><?php endif; ?>
            </div>
        </div>
        <div class="col-lg-4">
            <?php if ($relacionadas): ?>
            <div class="card mb-4">
                <div class="card-header-pc"><div class="icon-circle"><i class="bi bi-newspaper"></i></div>Notícias Relacionadas</div>
                <div class="card-body p-0">
                    <?php foreach ($relacionadas as $r): ?>
                    <a href="noticia.php?slug=<?= h(
                        $r["slug"],
                    ) ?>" class="d-flex gap-3 p-3 text-decoration-none" style="border-bottom:1px solid var(--borda);" onmouseover="this.style.background='#f8f9fa'" onmouseout="this.style.background=''">
                        <div style="width:60px;height:60px;flex-shrink:0;border-radius:8px;overflow:hidden;background:linear-gradient(135deg,var(--azul),var(--azul-claro));display:flex;align-items:center;justify-content:center;font-size:1.5rem;color:rgba(255,255,255,.3);">
                            <?php if (
                                $r["imagem"] &&
                                file_exists("img/" . $r["imagem"])
                            ): ?><img src="img/<?= h(
    $r["imagem"],
) ?>" style="width:100%;height:100%;object-fit:cover;"><?php else: ?><i class="bi bi-file-earmark-text"></i><?php endif; ?>
                        </div>
                        <div><p class="mb-1" style="font-size:.85rem;font-weight:700;color:var(--preto);line-height:1.3;"><?= h(
                            truncar($r["titulo"], 60),
                        ) ?></p><small class="text-muted"><i class="bi bi-clock"></i> <?= dataRelativa(
    $r["publicado_em"],
) ?></small></div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            <div class="card">
                <div class="card-header-pc"><div class="icon-circle"><i class="bi bi-grid"></i></div>Acesso Rápido</div>
                <div class="card-body"><div class="d-grid gap-2">
                    <a href="classificacao.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-list-ol"></i> Classificação</a>
                    <a href="jogos.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-calendar3"></i> Jogos</a>
                    <a href="estatisticas.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-bar-chart"></i> Estatísticas</a>
                </div></div>
            </div>
        </div>
    </div>
</div>
<?php require_once "includes/footer.php"; ?>
