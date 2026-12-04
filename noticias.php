<?php
/**
 * PRINCES CUP NEWS — noticias.php
 * Lista de notícias. A busca por texto vem do campo do cabeçalho (?q=);
 * nesta página fica só o filtro por categoria.
 */
$pageTitulo = "Notícias";
$pageDescricao = "Notícias da Princes Cup: resultados, entrevistas, transferências e bastidores do campeonato.";
$pageClasse = "news-page";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
requirePortalAccess("noticias.php");

$pdo = getDB();
$busca = is_string($_GET["q"] ?? null) ? trim($_GET["q"]) : "";
$busca = mb_substr($busca, 0, 100);
$cats = [
    "geral" => ["Geral", "bi-newspaper"],
    "resultado" => ["Resultados", "bi-trophy"],
    "entrevista" => ["Entrevistas", "bi-mic"],
    "transferencia" => ["Transferências", "bi-arrow-left-right"],
    "curiosidade" => ["Curiosidades", "bi-lightbulb"],
];
$categoria = is_string($_GET["categoria"] ?? null) && isset($cats[$_GET["categoria"]]) ? $_GET["categoria"] : "";
$pagina = max(1, (int) ($_GET["p"] ?? 1));
$porPagina = 9;

$where = ["n.publicada = 1"];
$params = [];
if ($busca !== "") {
    $where[] = "(n.titulo LIKE ? OR n.subtitulo LIKE ? OR n.conteudo LIKE ?)";
    $like = "%" . addcslashes($busca, "%_\\") . "%";
    array_push($params, $like, $like, $like);
}
$paramsSemCategoria = $params;
$whereSemCategoria = "WHERE " . implode(" AND ", $where);
if ($categoria !== "") {
    $where[] = "n.categoria = ?";
    $params[] = $categoria;
}
$whereSQL = "WHERE " . implode(" AND ", $where);

// Quantidade por categoria (respeita a busca do cabeçalho)
$st = $pdo->prepare("SELECT n.categoria, COUNT(*) total FROM noticias n $whereSemCategoria GROUP BY n.categoria");
$st->execute($paramsSemCategoria);
$porCategoria = array_column($st->fetchAll(), "total", "categoria");
$totalGeral = array_sum($porCategoria);

$total = $categoria !== "" ? (int) ($porCategoria[$categoria] ?? 0) : $totalGeral;
$totalPags = max(1, (int) ceil($total / $porPagina));
$pagina = min($pagina, $totalPags);
$offset = ($pagina - 1) * $porPagina;
$stmt = $pdo->prepare("SELECT n.*, a.nome AS autor FROM noticias n JOIN administradores a ON a.id=n.admin_id $whereSQL ORDER BY n.destaque DESC, n.publicado_em DESC LIMIT $porPagina OFFSET $offset");
$stmt->execute($params);
$noticias = $stmt->fetchAll();

$filtrando = $busca !== "" || $categoria !== "";
$destaque = !$filtrando && $pagina === 1 && $noticias ? array_shift($noticias) : null;
$maisLidas = $pdo->query("SELECT titulo, slug, visualizacoes FROM noticias WHERE publicada=1 ORDER BY visualizacoes DESC LIMIT 4")->fetchAll();

/** Link mantendo a busca do cabeçalho */
function linkNoticias(array $extra): string
{
    global $busca;
    $q = array_filter(["q" => $busca] + $extra, fn($v) => $v !== "" && $v !== null && $v !== 1);
    return "noticias.php" . ($q ? "?" . http_build_query($q) : "");
}
function imagemNoticia(?string $arquivo, string $titulo): string
{
    if ($arquivo && basename($arquivo) === $arquivo && file_exists(__DIR__ . "/img/" . $arquivo)) {
        return '<img src="img/' . h(rawurlencode($arquivo)) . '" alt="" loading="lazy">';
    }
    return '<span class="nw-fallback" aria-hidden="true"><i class="bi bi-newspaper news-fallback-icone"></i></span>';
}
function minutosLeitura(string $html): int
{
    return max(1, (int) round(str_word_count(strip_tags($html)) / 200));
}

require_once "includes/header.php";
?>
<section class="page-hero page-hero-pro nw-hero">
    <div class="container">
        <div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><span>Notícias</span></div>
        <h1>Notícias</h1>
        <p>Resultados, entrevistas e bastidores da Princes Cup.</p>
    </div>
</section>

<div class="container nw-shell">
    <nav class="nw-chips" aria-label="Filtrar por categoria">
        <a href="<?= h(linkNoticias([])) ?>" class="<?= $categoria === "" ? "is-on" : "" ?>" <?= $categoria === "" ? 'aria-current="page"' : "" ?>>
            <i class="bi bi-grid" aria-hidden="true"></i> Todas <b><?= $totalGeral ?></b>
        </a>
        <?php foreach ($cats as $valor => [$rotulo, $icone]): $qtd = (int) ($porCategoria[$valor] ?? 0); ?>
            <a href="<?= h(linkNoticias(["categoria" => $valor])) ?>" class="nw-chip-<?= $valor ?> <?= $categoria === $valor ? "is-on" : "" ?> <?= $qtd === 0 ? "is-empty" : "" ?>" <?= $categoria === $valor ? 'aria-current="page"' : "" ?>>
                <i class="bi <?= $icone ?>" aria-hidden="true"></i> <?= $rotulo ?> <b><?= $qtd ?></b>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($busca !== ""): ?>
        <div class="nw-searching">
            <span><i class="bi bi-search" aria-hidden="true"></i> Resultados para <b>“<?= h($busca) ?>”</b> · <?= $total ?> notícia<?= $total === 1 ? "" : "s" ?></span>
            <a href="<?= h($categoria ? "noticias.php?categoria=" . $categoria : "noticias.php") ?>"><i class="bi bi-x-lg" aria-hidden="true"></i> Limpar busca</a>
        </div>
    <?php endif; ?>

    <?php if (!$destaque && !$noticias): ?>
        <div class="nw-empty">
            <i class="bi bi-newspaper" aria-hidden="true"></i>
            <h2>Nenhuma notícia por aqui</h2>
            <p><?= $filtrando ? "Tente outra categoria ou outra palavra na busca lá em cima." : "As notícias publicadas pela organização aparecem aqui." ?></p>
            <?php if ($filtrando): ?><a href="noticias.php" class="btn btn-primary">Ver todas as notícias</a><?php endif; ?>
        </div>
    <?php else: ?>

        <?php if ($destaque): ?>
        <article class="nw-lead">
            <a class="nw-lead-img" href="noticia.php?slug=<?= h($destaque["slug"]) ?>" tabindex="-1" aria-hidden="true"><?= imagemNoticia($destaque["imagem"], $destaque["titulo"]) ?></a>
            <div class="nw-lead-copy">
                <div class="nw-tags"><?= labelCategoria($destaque["categoria"]) ?><?php if ($destaque["destaque"]): ?><span class="nw-star"><i class="bi bi-star-fill" aria-hidden="true"></i> Destaque</span><?php endif; ?></div>
                <h2><a href="noticia.php?slug=<?= h($destaque["slug"]) ?>"><?= h($destaque["titulo"]) ?></a></h2>
                <?php if ($destaque["subtitulo"]): ?><p><?= h($destaque["subtitulo"]) ?></p><?php endif; ?>
                <div class="nw-meta">
                    <span><i class="bi bi-person" aria-hidden="true"></i> <?= h($destaque["autor"]) ?></span>
                    <span><i class="bi bi-clock" aria-hidden="true"></i> <?= dataRelativa($destaque["publicado_em"]) ?></span>
                    <span><i class="bi bi-book" aria-hidden="true"></i> <?= minutosLeitura($destaque["conteudo"]) ?> min de leitura</span>
                </div>
                <a class="btn btn-primary nw-read" href="noticia.php?slug=<?= h($destaque["slug"]) ?>">Ler notícia <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
        </article>
        <?php endif; ?>

        <div class="nw-layout">
            <div class="nw-grid">
                <?php foreach ($noticias as $n): ?>
                <article class="nw-card">
                    <a class="nw-card-img" href="noticia.php?slug=<?= h($n["slug"]) ?>" tabindex="-1" aria-hidden="true"><?= imagemNoticia($n["imagem"], $n["titulo"]) ?></a>
                    <div class="nw-card-body">
                        <div class="nw-tags"><?= labelCategoria($n["categoria"]) ?><?php if ($n["destaque"]): ?><span class="nw-star"><i class="bi bi-star-fill" aria-hidden="true"></i></span><?php endif; ?></div>
                        <h3><a href="noticia.php?slug=<?= h($n["slug"]) ?>"><?= h($n["titulo"]) ?></a></h3>
                        <?php if ($n["subtitulo"]): ?><p><?= h($n["subtitulo"]) ?></p><?php endif; ?>
                        <div class="nw-meta">
                            <span><?= dataRelativa($n["publicado_em"]) ?></span>
                            <span><i class="bi bi-eye" aria-hidden="true"></i> <?= number_format((int) $n["visualizacoes"], 0, ",", ".") ?></span>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <?php if ($maisLidas && !$filtrando): ?>
            <aside class="nw-side" aria-labelledby="nw-mais-lidas">
                <h2 id="nw-mais-lidas"><i class="bi bi-fire" aria-hidden="true"></i> Mais lidas</h2>
                <ol>
                    <?php foreach ($maisLidas as $i => $m): ?>
                        <li><a href="noticia.php?slug=<?= h($m["slug"]) ?>"><span><?= $i + 1 ?></span><strong><?= h($m["titulo"]) ?></strong><small><?= number_format((int) $m["visualizacoes"], 0, ",", ".") ?> leituras</small></a></li>
                    <?php endforeach; ?>
                </ol>
            </aside>
            <?php endif; ?>
        </div>

        <?php if ($totalPags > 1): ?>
        <nav class="nw-pages round-tabs-pro" aria-label="Páginas de notícias">
            <?php if ($pagina > 1): ?><a href="<?= h(linkNoticias(["categoria" => $categoria, "p" => $pagina - 1])) ?>" rel="prev"><i class="bi bi-arrow-left" aria-hidden="true"></i> Anterior</a><?php endif; ?>
            <?php for ($i = 1; $i <= $totalPags; $i++): ?>
                <a class="<?= $i === $pagina ? "active" : "" ?>" href="<?= h(linkNoticias(["categoria" => $categoria, "p" => $i])) ?>" <?= $i === $pagina ? 'aria-current="page"' : "" ?>>Página <?= $i ?></a>
            <?php endfor; ?>
            <?php if ($pagina < $totalPags): ?><a href="<?= h(linkNoticias(["categoria" => $categoria, "p" => $pagina + 1])) ?>" rel="next">Próxima <i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php endif; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php require_once "includes/footer.php"; ?>
