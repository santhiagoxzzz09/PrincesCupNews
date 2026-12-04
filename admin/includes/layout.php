<?php
/** Estrutura compartilhada das páginas administrativas revisadas. */
function adminInicio(string $titulo): void
{
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= h($titulo) ?> | Princes Cup News</title>
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap/bootstrap.min.css",
    ) ?>">
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap-icons/bootstrap-icons.css",
    ) ?>">
    <link rel="stylesheet" href="<?= h(estilo("style.css")) ?>">
    <link rel="stylesheet" href="<?= url(
        "css/pro.css?v=" . filemtime(__DIR__ . "/../../css/pro.css"),
    ) ?>">
<?= temaCss() ?>
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . "/sidebar.php"; ?>
    <div class="admin-content">
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary d-lg-none" id="sidebarToggle" aria-label="Abrir menu"><i class="bi bi-list"></i></button>
                <h1 class="h5 mb-0"><?= h($titulo) ?></h1>
            </div>
            <a href="<?= url(
                "index.php",
            ) ?>" class="btn btn-sm btn-outline-primary">Ver portal</a>
        </div>
        <main class="admin-page-content">
            <?= flashMsg() ?>
<?php
}
function adminFim(): void
{
    ?>
        </main>
    </div>
</div>
<script src="<?= url("vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script src="<?= url(
    "js/main.js?v=" . filemtime(__DIR__ . "/../../js/main.js"),
) ?>"></script>
</body>
</html>
<?php
}
