<?php
$pageTitulo = "Notícias";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";

$pdo = getDB();
$busca = trim($_GET["q"] ?? "");
$categoria = trim($_GET["categoria"] ?? "");
$pagina = max(1, (int) ($_GET["p"] ?? 1));
$porPagina = 9;
$offset = ($pagina - 1) * $porPagina;

$where = ["n.publicada = 1"];
$params = [];
if ($busca) {
    $where[] = "(n.titulo LIKE ? OR n.subtitulo LIKE ? OR n.conteudo LIKE ?)";
    $like = "%{$busca}%";
    $params = array_merge($params, [$like, $like, $like]);
}
if (
    $categoria &&
    in_array($categoria, [
        "geral",
        "resultado",
        "entrevista",
        "transferencia",
        "curiosidade",
    ])
) {
    $where[] = "n.categoria = ?";
    $params[] = $categoria;
}
$whereSQL = "WHERE " . implode(" AND ", $where);

$stmtT = $pdo->prepare("SELECT COUNT(*) FROM noticias n $whereSQL");
$stmtT->execute($params);
$total = (int) $stmtT->fetchColumn();
$totalPags = max(1, ceil($total / $porPagina));
$stmt = $pdo->prepare(
    "SELECT n.*, a.nome AS autor FROM noticias n JOIN administradores a ON a.id=n.admin_id $whereSQL ORDER BY n.destaque DESC, n.publicado_em DESC LIMIT $porPagina OFFSET $offset",
);
$stmt->execute($params);
$noticias = $stmt->fetchAll();
$cats = [
    "geral" => "Geral",
    "resultado" => "Resultado",
    "entrevista" => "Entrevista",
    "transferencia" => "Transferência",
    "curiosidade" => "Curiosidade",
];

require_once "includes/header.php";
?>
<section class="page-hero page-hero-pro">
    <div class="container">
        <div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><span>Notícias</span></div>
        <span class="page-kicker">Central de conteúdo</span>
        <h1>Notícias</h1>
        <p>Informação oficial, resultados, entrevistas e bastidores da Princes Cup.</p>
    </div>
</section>

<div class="container section-spacing page-shell-pro">
    <div class="filter-bar-pro">
        <form method="get" action="noticias.php" class="filter-form-pro">
            <div class="filter-search-pro">
                <i class="bi bi-search"></i>
                <input type="search" name="q" placeholder="Buscar por título ou assunto" value="<?= h(
                    $busca,
                ) ?>">
            </div>
            <select name="categoria" aria-label="Categoria">
                <option value="">Todas as categorias</option>
                <?php foreach (
                    $cats
                    as $v => $l
                ): ?><option value="<?= $v ?>" <?= $categoria === $v
    ? "selected"
    : "" ?>><?= $l ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="btn-filter-pro">Aplicar filtros</button>
            <?php if (
                $busca ||
                $categoria
            ): ?><a href="noticias.php" class="clear-filter-pro">Limpar</a><?php endif; ?>
        </form>
    </div>

    <div class="editorial-heading page-list-heading">
        <div>
            <span class="eyebrow"><?= $busca || $categoria
                ? "Resultado da busca"
                : "Cobertura da competição" ?></span>
            <h2><?= $busca || $categoria
                ? $total .
                    " notícia" .
                    ($total === 1 ? "" : "s") .
                    " encontrada" .
                    ($total === 1 ? "" : "s")
                : "Últimas notícias" ?></h2>
        </div>
        <span class="list-count-pro"><?= $total ?> publicada<?= $total === 1
     ? ""
     : "s" ?></span>
    </div>

    <?php if ($noticias): ?>
    <div class="news-archive-grid">
        <?php foreach ($noticias as $i => $n): ?>
        <article class="archive-story <?= $i === 0 &&
        !$busca &&
        !$categoria &&
        $pagina === 1
            ? "archive-story-featured"
            : "" ?>">
            <a class="archive-story-image" href="noticia.php?slug=<?= h(
                $n["slug"],
            ) ?>" aria-label="<?= h($n["titulo"]) ?>">
                <?php if (
                    $n["imagem"] &&
                    file_exists("img/" . $n["imagem"])
                ): ?>
                    <img src="img/<?= h($n["imagem"]) ?>" alt="<?= h(
    $n["titulo"],
) ?>">
                <?php else: ?>
                    <div class="news-image-fallback">PRINCES CUP</div>
                <?php endif; ?>
            </a>
            <div class="archive-story-copy">
                <div class="archive-story-topline">
                    <span class="story-category"><?= labelCategoria(
                        $n["categoria"],
                    ) ?></span>
                    <?php if (
                        $n["destaque"]
                    ): ?><span class="featured-label-pro">Destaque</span><?php endif; ?>
                </div>
                <h3><a href="noticia.php?slug=<?= h($n["slug"]) ?>"><?= h(
    $n["titulo"],
) ?></a></h3>
                <?php if ($n["subtitulo"]): ?><p><?= h(
    $n["subtitulo"],
) ?></p><?php endif; ?>
                <div class="story-meta archive-meta">
                    <span><?= h($n["autor"]) ?></span>
                    <span><?= dataRelativa($n["publicado_em"]) ?></span>
                    <span><?= number_format(
                        $n["visualizacoes"],
                    ) ?> visualizações</span>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPags > 1): ?>
    <nav class="pagination-pro" aria-label="Paginação de notícias">
        <a class="pagination-control <?= $pagina <= 1
            ? "disabled"
            : "" ?>" href="?<?= http_build_query(
    array_merge($_GET, ["p" => max(1, $pagina - 1)]),
) ?>">Anterior</a>
        <div class="pagination-pages">
            <?php for ($i = 1; $i <= $totalPags; $i++): ?><a class="<?= $i ===
$pagina
    ? "active"
    : "" ?>" href="?<?= http_build_query(
    array_merge($_GET, ["p" => $i]),
) ?>"><?= $i ?></a><?php endfor; ?>
        </div>
        <a class="pagination-control <?= $pagina >= $totalPags
            ? "disabled"
            : "" ?>" href="?<?= http_build_query(
    array_merge($_GET, ["p" => min($totalPags, $pagina + 1)]),
) ?>">Próxima</a>
    </nav>
    <?php endif; ?>
    <?php else: ?>
    <div class="empty-state-pro archive-empty">
        <strong>Nenhuma notícia encontrada.</strong>
        <span>Tente alterar os filtros ou consulte todas as publicações.</span>
        <?php if (
            $busca ||
            $categoria
        ): ?><a href="noticias.php" class="clean-link">Ver todas as notícias</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php require_once "includes/footer.php"; ?>
