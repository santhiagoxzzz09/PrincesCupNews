<?php
/**
 * PRINCES CUP NEWS — equipes.php
 * Times do campeonato com busca, ordenação e o comparador "Mano a mano"
 * (marque dois times para ver o duelo de números e o confronto direto).
 */
$pageTitulo = "Equipes";
$pageDescricao = "Conheça as equipes da Princes Cup, seus elencos e campanhas, e compare dois times lado a lado.";
$pageClasse = "teams-page";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
requirePortalAccess("equipes.php");
$pdo = getDB();
$times = $pdo->query("SELECT t.*,c.posicao,c.pontos,c.jogos,c.vitorias,c.empates,c.derrotas,c.gols_pro,c.gols_contra,c.saldo_gols,c.aproveitamento,(SELECT COUNT(*) FROM jogadores j WHERE j.time_id=t.id AND j.ativo=1) elenco FROM times t LEFT JOIN classificacao c ON c.time_id=t.id WHERE t.ativo=1 ORDER BY (c.posicao IS NULL),c.posicao,t.nome")->fetchAll();
$finalizados = $pdo->query("SELECT id,time_casa_id,time_fora_id,gols_casa,gols_fora,data_hora,rodada FROM jogos WHERE status='finalizado' ORDER BY data_hora DESC")->fetchAll();
$artilheiros = $pdo->query("SELECT a.time_id,p.id,COALESCE(p.apelido,p.nome) nome,SUM(a.gols) gols FROM artilheiros a JOIN jogadores p ON p.id=a.jogador_id JOIN jogos g ON g.id=a.jogo_id WHERE g.status='finalizado' AND a.tipo<>'contra' GROUP BY a.time_id,p.id ORDER BY gols DESC,nome")->fetchAll();

$topPorTime = [];
foreach ($artilheiros as $a) if (!isset($topPorTime[$a['time_id']])) $topPorTime[$a['time_id']] = $a;
$forma = [];
foreach ($finalizados as $j) {
    foreach (['casa' => 'fora', 'fora' => 'casa'] as $eu => $ele) {
        $tid = (int) $j['time_' . $eu . '_id'];
        if (count($forma[$tid] ?? []) >= 5) continue;
        $m = (int) $j['gols_' . $eu]; $d = (int) $j['gols_' . $ele];
        $forma[$tid][] = $m > $d ? 'V' : ($m < $d ? 'D' : 'E');
    }
}
$cor = fn($c, $p) => preg_match('/^#[0-9a-f]{6}$/i', (string) $c) ? $c : $p;

// Dados para o comparador (somente números públicos)
$dados = [];
foreach ($times as $t) {
    $dados[(int) $t['id']] = [
        'id' => (int) $t['id'], 'nome' => $t['nome'], 'sigla' => $t['sigla'], 'escudo' => escudoTime($t['escudo'], $t['sigla']),
        'cor' => $cor($t['cor_primaria'], '#d6b548'), 'posicao' => (int) $t['posicao'], 'pontos' => (int) $t['pontos'], 'jogos' => (int) $t['jogos'],
        'vitorias' => (int) $t['vitorias'], 'empates' => (int) $t['empates'], 'derrotas' => (int) $t['derrotas'],
        'gols_pro' => (int) $t['gols_pro'], 'gols_contra' => (int) $t['gols_contra'], 'saldo' => (int) $t['saldo_gols'],
        'aproveitamento' => round((float) $t['aproveitamento']), 'forma' => array_reverse($forma[(int) $t['id']] ?? []),
        'artilheiro' => isset($topPorTime[$t['id']]) ? ['nome' => $topPorTime[$t['id']]['nome'], 'gols' => (int) $topPorTime[$t['id']]['gols']] : null,
    ];
}
$jogosJson = array_map(fn($j) => ['id' => (int) $j['id'], 'c' => (int) $j['time_casa_id'], 'f' => (int) $j['time_fora_id'], 'gc' => (int) $j['gols_casa'], 'gf' => (int) $j['gols_fora'], 'data' => date('d/m/Y', strtotime($j['data_hora'])), 'rodada' => (int) $j['rodada']], $finalizados);
require_once "includes/header.php";
?>
<section class="page-hero page-hero-pro tm-hero">
    <div class="container">
        <div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><span>Times</span></div>
        <h1>Times do campeonato</h1>
        <p>Abra um time para ver elenco e jogos, ou marque dois para comparar mano a mano.</p>
    </div>
</section>

<section class="section-spacing page-shell-pro tm-shell">
    <div class="container">
        <div class="tm-toolbar">
            <label class="tm-search"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">Buscar time</span><input type="search" id="tmBusca" placeholder="Buscar time ou cidade" autocomplete="off"></label>
            <div class="tm-sort" role="group" aria-label="Ordenar times">
                <button type="button" class="is-on" data-ordem="posicao" aria-pressed="true">Classificação</button>
                <button type="button" data-ordem="nome" aria-pressed="false">A–Z</button>
                <button type="button" data-ordem="gols" aria-pressed="false">Mais gols</button>
            </div>
        </div>

        <div class="tm-grid" id="tmGrid">
            <?php foreach ($times as $t): $d = $dados[(int) $t['id']]; ?>
            <article class="tm-card" data-id="<?= $d['id'] ?>" data-nome="<?= h(mb_strtolower($t['nome'] . ' ' . $t['sigla'] . ' ' . $t['cidade'])) ?>" data-posicao="<?= $d['posicao'] ?: 99 ?>" data-gols="<?= $d['gols_pro'] ?>" style="--team: <?= h($d['cor']) ?>; --team2: <?= h($cor($t['cor_secundaria'], '#ffffff')) ?>;">
                <a class="tm-card-link" href="time.php?id=<?= $d['id'] ?>">
                    <span class="tm-pos"><?= $d['posicao'] ? $d['posicao'] . 'º' : '–' ?></span>
                    <span class="tm-crest"><?= $d['escudo'] ?></span>
                    <span class="tm-name"><strong><?= h($t['nome']) ?></strong><small><?= h($t['cidade'] ?: 'Princes Cup') ?> · <?= (int) $t['elenco'] ?> jogadores</small></span>
                    <span class="tm-pts" data-pontos="<?= (int) $d['pontos'] ?>" data-gols="<?= (int) $d['gols_pro'] ?>"><strong><?= $d['pontos'] ?></strong><small><?= (int) $d['pontos'] === 1 ? 'pt' : 'pts' ?></small></span>
                </a>
                <div class="tm-card-foot">
                    <span class="tm-form" aria-label="Últimos jogos">
                        <?php if ($d['forma']): foreach ($d['forma'] as $r): ?><b class="f-<?= strtolower($r) ?>"><?= $r ?></b><?php endforeach; else: ?><small>Sem jogos ainda</small><?php endif; ?>
                    </span>
                    <button type="button" class="tm-compare-btn" data-comparar="<?= $d['id'] ?>" aria-pressed="false"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Comparar</span></button>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <p class="tm-none" id="tmNada" hidden>Nenhum time encontrado com essa busca.</p>

        <section class="tm-duel" id="tmDuelo" hidden aria-live="polite" aria-labelledby="tmDueloTitulo"></section>
    </div>
</section>

<div class="tm-dock" id="tmDock" hidden>
    <div class="tm-dock-slots" id="tmSlots"></div>
    <button type="button" class="btn btn-primary" id="tmVer" disabled><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Comparar</button>
    <button type="button" class="tm-dock-clear" id="tmLimpar" aria-label="Limpar seleção"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
</div>

<script id="tmDados" type="application/json"><?= json_encode(['times' => $dados, 'jogos' => $jogosJson], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= url('js/equipes.js?v=' . filemtime(__DIR__ . '/js/equipes.js')) ?>" defer></script>
<?php require_once "includes/footer.php"; ?>
