<?php
require_once __DIR__ . "/../includes/config.php";
require_once "../includes/db.php";
require_once "../includes/functions.php";
require_once "../includes/auth.php";
requireAdmin();

$pdo = getDB();
$stats = $pdo
    ->query(
        "
    SELECT
        (SELECT COUNT(*) FROM noticias) AS total_noticias,
        (SELECT COUNT(*) FROM noticias WHERE publicada=1) AS noticias_pub,
        (SELECT COUNT(*) FROM times WHERE ativo=1) AS total_times,
        (SELECT COUNT(*) FROM jogadores WHERE ativo=1) AS total_jogadores,
        (SELECT COUNT(*) FROM jogos) AS total_jogos,
        (SELECT COUNT(*) FROM jogos WHERE status='finalizado') AS jogos_realizados,
        (SELECT COUNT(*) FROM jogos WHERE status='agendado') AS jogos_agendados,
        (SELECT COALESCE(SUM(gols_casa+gols_fora),0) FROM jogos WHERE status='finalizado') AS total_gols
",
    )
    ->fetch();

$ultNoticias = $pdo
    ->query(
        "SELECT n.id,n.titulo,n.publicada,n.publicado_em,a.nome AS autor FROM noticias n JOIN administradores a ON a.id=n.admin_id ORDER BY n.publicado_em DESC LIMIT 5",
    )
    ->fetchAll();
$ultJogos = $pdo
    ->query(
        "SELECT j.*,tc.sigla AS sigla_casa,tf.sigla AS sigla_fora FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id ORDER BY j.data_hora DESC LIMIT 5",
    )
    ->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Painel admin | Princes Cup News</title>
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap/bootstrap.min.css",
    ) ?>">
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap-icons/bootstrap-icons.css",
    ) ?>">
    <link rel="stylesheet" href="<?= h(estilo("style.css")) ?>">
    <link rel="stylesheet" href="../css/pro.css?v=<?= filemtime(
        __DIR__ . "/../css/pro.css",
    ) ?>">
<?= temaCss() ?>
</head>
<body>
<div id="sidebarOverlay"></div>
<div class="admin-layout">
    <?php include "includes/sidebar.php"; ?>
    <div class="admin-content">
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle" aria-label="Abrir menu"><i class="bi bi-list"></i></button>
                <h1 class="h5 mb-0 fw-700">Painel admin</h1>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="../index.php" class="btn btn-sm btn-outline-primary" target="_blank"><i class="bi bi-globe"></i> Ver portal</a>
                <div class="d-flex align-items-center gap-2">
                    <div class="admin-avatar"><?= strtoupper(
                        substr($_SESSION["admin_nome"] ?? "A", 0, 1),
                    ) ?></div>
                    <div class="d-none d-md-block"><div style="font-size:.82rem;font-weight:600;"><?= h(
                        $_SESSION["admin_nome"] ?? "",
                    ) ?></div><div style="font-size:.72rem;color:var(--cinza);"><?= h(
    $_SESSION["admin_nivel"] ?? "",
) ?></div></div>
                </div>
            </div>
        </div>
        <div class="admin-page-content admin-dashboard-page">
            <?= flashMsg() ?>
            <div class="admin-page-intro admin-dashboard-intro"><span class="admin-intro-kicker">Painel de controle</span><h4>Visão geral do campeonato</h4><p class="mb-0">Acompanhe o conteúdo, as equipes e a operação da Princes Cup em um só lugar.</p></div>

            <!-- CARDS ESTATÍSTICAS -->
            <div class="row g-3 mb-4 admin-dashboard-kpis">
                <div class="col-6 col-md-3"><div class="admin-stat-card"><div class="d-flex justify-content-between align-items-start"><div><p class="text-muted small mb-1">Notícias</p><div class="admin-stat-num"><?= $stats[
                    "total_noticias"
                ] ?></div><small class="text-muted"><?= $stats[
    "noticias_pub"
] ?> publicadas</small></div><div class="admin-kpi-icon"><i class="bi bi-file-earmark-text"></i></div></div></div></div>
                <div class="col-6 col-md-3"><div class="admin-stat-card vermelho"><div class="d-flex justify-content-between align-items-start"><div><p class="text-muted small mb-1">Times</p><div class="admin-stat-num" style="color:var(--vermelho);"><?= $stats[
                    "total_times"
                ] ?></div><small class="text-muted"><?= $stats[
    "total_jogadores"
] ?> jogadores</small></div><div class="admin-kpi-icon"><i class="bi bi-shield"></i></div></div></div></div>
                <div class="col-6 col-md-3"><div class="admin-stat-card verde"><div class="d-flex justify-content-between align-items-start"><div><p class="text-muted small mb-1">Jogos</p><div class="admin-stat-num" style="color:#16a34a;"><?= $stats[
                    "total_jogos"
                ] ?></div><small class="text-muted"><?= $stats[
    "jogos_realizados"
] ?> realizados</small></div><div class="admin-kpi-icon"><i class="bi bi-calendar3"></i></div></div></div></div>
                <div class="col-6 col-md-3"><div class="admin-stat-card laranja"><div class="d-flex justify-content-between align-items-start"><div><p class="text-muted small mb-1">Gols</p><div class="admin-stat-num" style="color:#d97706;"><?= $stats[
                    "total_gols"
                ] ?></div><small class="text-muted"><?= $stats[
    "jogos_agendados"
] ?> agendados</small></div><div class="admin-kpi-icon"><i class="bi bi-graph-up"></i></div></div></div></div>
            </div>

            <!-- AÇÕES RÁPIDAS -->
            <div class="row g-3 mb-4">
                <div class="col-12"><div class="card admin-dashboard-actions"><div class="admin-actions-heading"><div><span>Ações</span><h6 class="mb-0">Atalhos de gestão</h6></div></div><div class="admin-quick-actions">
                    <a href="noticias.php?acao=nova" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Nova notícia</a>
                    <a href="jogos.php?acao=novo" class="btn btn-success btn-sm"><i class="bi bi-plus-circle"></i> Novo jogo</a>
                    <a href="times.php?acao=novo" class="btn btn-warning btn-sm"><i class="bi bi-plus-circle"></i> Novo time</a>
                    <a href="jogadores.php?acao=novo" class="btn btn-info btn-sm"><i class="bi bi-plus-circle"></i> Novo jogador</a>
                    <a href="classificacao.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-repeat"></i> Gerenciar classificação</a>
                    <a href="estatisticas.php" class="btn btn-outline-secondary btn-sm"><i class="bi pc-ico-cartao"></i> Cartões</a>
                </div></div></div>
            </div>

            <!-- TABELAS RÁPIDAS -->
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header-pc"><div class="icon-circle"><i class="bi bi-newspaper"></i></div>Últimas notícias<a href="noticias.php" class="btn btn-sm btn-outline-light ms-auto" style="font-size:.72rem;">Ver todas</a></div>
                        <div class="card-body p-0">
                            <?php if ($ultNoticias): ?>
                            <div class="table-responsive"><table class="table table-hover mb-0" style="font-size:.85rem;">
                                <thead style="background:#f8f9fa;"><tr><th class="px-3 py-2">Título</th><th class="px-2 py-2 text-center">Status</th><th class="px-2 py-2 text-center">Ação</th></tr></thead>
                                <tbody><?php foreach ($ultNoticias as $n): ?>
                                <tr><td class="px-3 py-2"><div class="fw-600" style="font-size:.82rem;"><?= h(
                                    truncar($n["titulo"], 40),
                                ) ?></div><small class="text-muted"><?= dataFormatada(
    $n["publicado_em"],
) ?></small></td>
                                <td class="text-center py-2"><?php if (
                                    $n["publicada"]
                                ): ?><span class="badge bg-success">Publicada</span><?php else: ?><span class="badge bg-secondary">Rascunho</span><?php endif; ?></td>
                                <td class="text-center py-2"><a href="noticias.php?editar=<?= $n[
                                    "id"
                                ] ?>" class="btn btn-xs btn-outline-primary" style="padding:2px 8px;font-size:.72rem;"><i class="bi bi-pencil"></i></a></td></tr>
                                <?php endforeach; ?></tbody>
                            </table></div>
                            <?php else: ?><p class="text-muted text-center p-4 mb-0">Nenhuma notícia cadastrada.</p><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header-pc"><div class="icon-circle"><i class="bi bi-calendar3"></i></div>Últimos jogos<a href="jogos.php" class="btn btn-sm btn-outline-light ms-auto" style="font-size:.72rem;">Ver todos</a></div>
                        <div class="card-body p-0">
                            <?php if ($ultJogos): ?>
                            <div class="table-responsive"><table class="table table-hover mb-0" style="font-size:.85rem;">
                                <thead style="background:#f8f9fa;"><tr><th class="px-3 py-2">Partida</th><th class="py-2 text-center">Placar</th><th class="py-2 text-center">Status</th><th class="py-2 text-center">Ação</th></tr></thead>
                                <tbody><?php
                                $cores = [
                                    "finalizado" => "success",
                                    "agendado" => "primary",
                                    "em_andamento" => "danger",
                                    "adiado" => "warning",
                                    "cancelado" => "secondary",
                                ];
                                $labels = [
                                    "finalizado" => "Finalizado",
                                    "agendado" => "Agendado",
                                    "em_andamento" => "Em andamento",
                                    "adiado" => "Adiado",
                                    "cancelado" => "Cancelado",
                                ];
                                foreach ($ultJogos as $j): ?>
                                <tr><td class="px-3 py-2"><div class="fw-600" style="font-size:.82rem;"><?= h(
                                    $j["sigla_casa"],
                                ) ?> × <?= h(
     $j["sigla_fora"],
 ) ?></div><small class="text-muted">Rd.<?= $j["rodada"] ?> — <?= dataFormatada(
     $j["data_hora"],
 ) ?></small></td>
                                <td class="text-center py-2 fw-800"><?= $j[
                                    "status"
                                ] === "finalizado"
                                    ? $j["gols_casa"] . " × " . $j["gols_fora"]
                                    : "—" ?></td>
                                <td class="text-center py-2"><span class="badge bg-<?= $cores[
                                    $j["status"]
                                ] ?? "secondary" ?>"><?= $labels[
    $j["status"]
] ?? $j["status"] ?></span></td>
                                <td class="text-center py-2"><a href="jogos.php?editar=<?= $j[
                                    "id"
                                ] ?>" class="btn btn-xs btn-outline-primary" style="padding:2px 8px;font-size:.72rem;"><i class="bi bi-pencil"></i></a></td></tr>
                                <?php endforeach;
                                ?></tbody>
                            </table></div>
                            <?php else: ?><p class="text-muted text-center p-4 mb-0">Nenhum jogo cadastrado.</p><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="<?= url("vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script src="../js/main.js?v=<?= filemtime(__DIR__ . "/../js/main.js") ?>"></script>
</body>
</html>
