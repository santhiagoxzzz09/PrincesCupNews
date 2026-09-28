<?php
$pageTitulo = 'Times';
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$pdo = getDB();

$times = $pdo->query("
    SELECT t.*, c.pontos, c.jogos, c.vitorias, c.empates, c.derrotas,
           c.gols_pro, c.gols_contra, c.saldo_gols, c.posicao,
           (SELECT COUNT(*) FROM jogadores j WHERE j.time_id = t.id AND j.ativo = 1) AS total_jogadores
    FROM times t
    LEFT JOIN classificacao c ON c.time_id = t.id
    WHERE t.ativo = 1
    ORDER BY c.posicao ASC
")->fetchAll();

require_once 'includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumb-pc">
            <a href="/PrincesCupNews/index.php">Início</a><span class="sep">/</span><span>Times</span>
        </div>
        <h1><i class="bi bi-shield-fill me-2"></i>Times</h1>
        <p>Conheça todos os participantes do Princes Cup 2025</p>
    </div>
</section>

<div class="container section-spacing">
    <div class="row g-4">
        <?php foreach ($times as $t): ?>
        <div class="col-sm-6 col-lg-4 col-xl-3">
            <a href="/PrincesCupNews/time.php?id=<?= $t['id'] ?>" class="text-decoration-none">
                <div class="card h-100 text-center p-4">
                    <!-- Escudo -->
                    <div class="mx-auto mb-3"
                         style="width:80px;height:80px;border-radius:14px;overflow:hidden;
                                background:<?= h($t['cor_primaria'] ?? '#0d0d0d') ?>;
                                display:flex;align-items:center;justify-content:center;
                                border:2px solid var(--borda);">
                        <?php if ($t['escudo'] && file_exists('img/escudos/'.$t['escudo'])): ?>
                            <img src="/PrincesCupNews/img/escudos/<?= h($t['escudo']) ?>"
                                 style="width:68px;height:68px;object-fit:contain;">
                        <?php else: ?>
                            <span style="font-size:1.4rem;font-weight:900;color:<?= h($t['cor_secundaria'] ?? '#fff') ?>;">
                                <?= h($t['sigla']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <h5 class="fw-800 mb-1" style="font-size:.95rem;color:var(--preto);"><?= h($t['nome']) ?></h5>
                    <?php if ($t['cidade']): ?>
                        <p class="text-muted small mb-2">
                            <i class="bi bi-geo-alt"></i> <?= h($t['cidade']) ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($t['posicao']): ?>
                    <div class="mb-3">
                        <span style="font-size:.72rem;font-weight:700;text-transform:uppercase;
                                     letter-spacing:.06em;color:var(--cinza);">Classificação</span>
                        <div style="font-size:1.5rem;font-weight:900;color:var(--preto);">
                            <?= $t['posicao'] ?>º
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-center gap-3 mb-3">
                        <div class="text-center">
                            <div style="font-size:1rem;font-weight:800;color:var(--preto);"><?= $t['pontos'] ?? 0 ?></div>
                            <div style="font-size:.65rem;color:var(--cinza);text-transform:uppercase;">Pts</div>
                        </div>
                        <div class="text-center">
                            <div style="font-size:1rem;font-weight:800;color:var(--preto);"><?= $t['jogos'] ?? 0 ?></div>
                            <div style="font-size:.65rem;color:var(--cinza);text-transform:uppercase;">Jogos</div>
                        </div>
                        <div class="text-center">
                            <div style="font-size:1rem;font-weight:800;color:#16a34a;"><?= $t['vitorias'] ?? 0 ?></div>
                            <div style="font-size:.65rem;color:var(--cinza);text-transform:uppercase;">Vitórias</div>
                        </div>
                        <div class="text-center">
                            <div style="font-size:1rem;font-weight:800;color:var(--preto);"><?= $t['total_jogadores'] ?></div>
                            <div style="font-size:.65rem;color:var(--cinza);text-transform:uppercase;">Jogadores</div>
                        </div>
                    </div>

                    <div class="mt-auto">
                        <span class="btn btn-sm btn-primary w-100">
                            <i class="bi bi-arrow-right"></i> Ver elenco
                        </span>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>

        <?php if (!$times): ?>
        <div class="col-12">
            <div class="card p-5 text-center text-muted">
                <i class="bi bi-shield" style="font-size:3rem;"></i>
                <h5 class="mt-3">Nenhum time cadastrado ainda.</h5>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
