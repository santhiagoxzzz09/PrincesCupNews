<?php
/**
 * PRINCES CUP NEWS — time.php
 * Página da equipe: identidade (cores do time), campanha, sequência, destaques, elenco e agenda.
 */
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
requirePortalAccess("time.php?id=" . (int) ($_GET["id"] ?? 0));
$pdo = getDB();
$id = (int) ($_GET["id"] ?? 0);
$st = $pdo->prepare("SELECT t.*,c.posicao,c.pontos,c.jogos,c.vitorias,c.empates,c.derrotas,c.gols_pro,c.gols_contra,c.saldo_gols,c.aproveitamento FROM times t LEFT JOIN classificacao c ON c.time_id=t.id WHERE t.id=?");
$st->execute([$id]);
$time = $st->fetch();
if (!$time) {
    http_response_code(404);
    $pageTitulo = "Equipe não encontrada";
    require "includes/header.php";
    echo '<div class="container py-5"><div class="empty-state"><h1>Equipe não encontrada</h1><a href="equipes.php" class="btn btn-primary">Ver equipes</a></div></div>';
    require "includes/footer.php";
    exit();
}
$pageTitulo = $time["nome"];
$pageDescricao = "Campanha, elenco, próximos jogos e resultados do " . $time["nome"] . " na Princes Cup.";
$pageClasse = "club-page";

$st = $pdo->prepare("SELECT j.*,COALESCE((SELECT SUM(gols) FROM artilheiros a JOIN jogos p ON p.id=a.jogo_id WHERE p.status='finalizado' AND a.tipo<>'contra' AND a.jogador_id=j.id),0) gols,COALESCE((SELECT SUM(quantidade) FROM assistencias a JOIN jogos p ON p.id=a.jogo_id WHERE p.status='finalizado' AND a.jogador_id=j.id),0) assistencias FROM jogadores j WHERE j.time_id=? AND j.ativo=1 ORDER BY FIELD(j.posicao,'Goleiro','Zagueiro','Lateral','Volante','Meia','Atacante'),j.numero,j.nome");
$st->execute([$id]);
$jogadores = $st->fetchAll();

$st = $pdo->prepare("SELECT j.*,tc.nome casa,tc.sigla casa_sigla,tc.escudo esc_casa,tf.nome fora,tf.sigla fora_sigla,tf.escudo esc_fora FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id WHERE j.time_casa_id=? OR j.time_fora_id=? ORDER BY j.data_hora ASC");
$st->execute([$id, $id]);
$todosJogos = $st->fetchAll();
$proximos = array_values(array_filter($todosJogos, fn($j) => in_array($j['status'], ['agendado', 'em_andamento', 'adiado'], true)));
$resultados = array_reverse(array_values(array_filter($todosJogos, fn($j) => $j['status'] === 'finalizado')));

/** Resultado do ponto de vista desta equipe: V, E ou D */
function resultadoDoTime(array $j, int $id): string
{
    $meus = (int) ($j['time_casa_id'] == $id ? $j['gols_casa'] : $j['gols_fora']);
    $deles = (int) ($j['time_casa_id'] == $id ? $j['gols_fora'] : $j['gols_casa']);
    return $meus > $deles ? 'V' : ($meus < $deles ? 'D' : 'E');
}
$forma = array_map(fn($j) => resultadoDoTime($j, $id), array_slice($resultados, 0, 5));

$artilheiro = null; $garcom = null;
foreach ($jogadores as $j) {
    if ($j['gols'] > 0 && (!$artilheiro || $j['gols'] > $artilheiro['gols'])) $artilheiro = $j;
    if ($j['assistencias'] > 0 && (!$garcom || $j['assistencias'] > $garcom['assistencias'])) $garcom = $j;
}
$setores = ['Goleiro' => 'Goleiros', 'Zagueiro' => 'Defesa', 'Lateral' => 'Defesa', 'Volante' => 'Meio-campo', 'Meia' => 'Meio-campo', 'Atacante' => 'Ataque'];
$elenco = [];
foreach ($jogadores as $j) $elenco[$setores[$j['posicao']] ?? 'Outros'][] = $j;

$cor = preg_match('/^#[0-9a-f]{6}$/i', (string) $time['cor_primaria']) ? $time['cor_primaria'] : '#d6b548';
$cor2 = preg_match('/^#[0-9a-f]{6}$/i', (string) $time['cor_secundaria']) ? $time['cor_secundaria'] : '#ffffff';
$aprov = (float) ($time['aproveitamento'] ?? 0);
require "includes/header.php";
?>
<section class="ct-hero" style="--team: <?= h($cor) ?>; --team2: <?= h($cor2) ?>;">
    <div class="container">
        <nav class="breadcrumb-pc ct-crumbs" aria-label="Você está em"><a href="index.php">Início</a><span class="sep">/</span><a href="equipes.php">Times</a><span class="sep">/</span><span><?= h($time['sigla']) ?></span></nav>
        <div class="ct-hero-main">
            <div class="ct-crest"><?= escudoTime($time["escudo"], $time["sigla"]) ?></div>
            <div class="ct-id">
                <span class="ct-tag"><?= $time['ativo'] ? 'Equipe oficial' : 'Equipe inativa' ?> · <?= h($time['sigla']) ?></span>
                <h1><?= h($time["nome"]) ?></h1>
                <p>
                    <?php if ($time['cidade']): ?><span><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= h($time['cidade']) ?></span><?php endif; ?>
                    <?php if ($time['fundacao']): ?><span><i class="bi bi-flag" aria-hidden="true"></i> Fundado em <?= h((string) $time['fundacao']) ?></span><?php endif; ?>
                    <span class="ct-colors" title="Cores do time"><i style="background: <?= h($cor) ?>"></i><i style="background: <?= h($cor2) ?>"></i></span>
                </p>
            </div>
            <div class="ct-rank">
                <strong><?= $time['posicao'] ? (int) $time['posicao'] . 'º' : '–' ?></strong>
                <span>na classificação</span>
                <?php if ($forma): ?><span class="ct-form" aria-label="Últimos resultados"><?php foreach ($forma as $r): ?><b class="f-<?= strtolower($r) ?>"><?= $r ?></b><?php endforeach; ?></span><?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="ct-body" style="--team: <?= h($cor) ?>;">
    <div class="container">
        <?php include "includes/favorito-time.php"; ?>

        <div class="ct-stats">
            <div class="ct-stat ct-stat-main"><strong><?= (int) $time['pontos'] ?></strong><span>Pontos</span></div>
            <div class="ct-stat"><strong><?= (int) $time['jogos'] ?></strong><span>Jogos</span></div>
            <div class="ct-stat ct-ved"><strong><span class="f-v"><?= (int) $time['vitorias'] ?></span>-<span class="f-e"><?= (int) $time['empates'] ?></span>-<span class="f-d"><?= (int) $time['derrotas'] ?></span></strong><span>V · E · D</span></div>
            <div class="ct-stat"><strong><?= (int) $time['gols_pro'] ?><small>:<?= (int) $time['gols_contra'] ?></small></strong><span>Gols pró : contra</span></div>
            <div class="ct-stat"><strong><?= ((int) $time['saldo_gols'] > 0 ? '+' : '') . (int) $time['saldo_gols'] ?></strong><span>Saldo</span></div>
            <div class="ct-stat ct-aprov">
                <strong><?= round($aprov) ?>%</strong><span>Aproveitamento</span>
                <i class="ct-aprov-bar" aria-hidden="true"><b style="width: <?= max(0, min(100, round($aprov))) ?>%"></b></i>
            </div>
        </div>

        <?php if ($artilheiro || $garcom): ?>
        <div class="ct-highlights">
            <?php foreach ([[$artilheiro, 'Artilheiro do time', 'gols', 'gol', 'gols', 'pc-ico-bola'], [$garcom, 'Garçom do time', 'assistencias', 'assistência', 'assistências', 'bi-arrow-return-right']] as [$p, $titulo, $campo, $sing, $plur, $icone]): if (!$p) continue; ?>
                <a class="ct-highlight" href="jogador.php?id=<?= (int) $p['id'] ?>">
                    <span class="ct-hl-photo"><?= fotoJogador($p['foto'], $p['nome']) ?></span>
                    <span class="ct-hl-text"><small><i class="bi <?= $icone ?>" aria-hidden="true"></i> <?= $titulo ?></small><strong><?= h($p['apelido'] ?: $p['nome']) ?></strong></span>
                    <span class="ct-hl-num"><?= (int) $p[$campo] ?><small><?= (int) $p[$campo] === 1 ? $sing : $plur ?></small></span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="ct-columns">
            <section class="ct-panel" aria-labelledby="ct-elenco">
                <header><h2 id="ct-elenco">Elenco</h2><span><?= count($jogadores) ?> jogadores</span></header>
                <?php if (!$jogadores): ?><p class="ct-empty">Nenhum jogador cadastrado.</p><?php endif; ?>
                <?php foreach (['Goleiros', 'Defesa', 'Meio-campo', 'Ataque', 'Outros'] as $setor): if (empty($elenco[$setor])) continue; ?>
                    <h3 class="ct-sector"><?= $setor ?></h3>
                    <ul class="ct-roster">
                        <?php foreach ($elenco[$setor] as $j): ?>
                            <li><a href="jogador.php?id=<?= (int) $j['id'] ?>">
                                <span class="ct-num"><?= $j['numero'] !== null ? (int) $j['numero'] : '–' ?></span>
                                <span class="ct-photo"><?= fotoJogador($j['foto'], $j['nome']) ?></span>
                                <span class="ct-name"><strong><?= h($j['apelido'] ?: $j['nome']) ?></strong><small><?= h($j['posicao']) ?></small></span>
                                <span class="ct-ga" aria-label="<?= (int) $j['gols'] ?> gols e <?= (int) $j['assistencias'] ?> assistências"><b title="Gols"><?= (int) $j['gols'] ?></b><b title="Assistências"><?= (int) $j['assistencias'] ?></b></span>
                            </a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endforeach; ?>
                <?php if ($jogadores): ?><p class="ct-roster-legend"><span><b>G</b> gols</span><span><b>A</b> assistências</span></p><?php endif; ?>
            </section>

            <div class="ct-side">
                <?php foreach ([['Próximos jogos', $proximos, 'bi-calendar-event', 'Nenhum jogo agendado.'], ['Resultados', $resultados, 'bi-flag', 'Ainda sem jogos encerrados.']] as [$titulo, $lista, $icone, $vazio]): ?>
                <section class="ct-panel">
                    <header><h2><i class="bi <?= $icone ?>" aria-hidden="true"></i> <?= $titulo ?></h2><span><?= count($lista) ?></span></header>
                    <?php if (!$lista): ?><p class="ct-empty"><?= $vazio ?></p><?php else: ?>
                    <ul class="ct-games">
                        <?php foreach ($lista as $j):
                            $casa = (int) $j['time_casa_id'] === $id;
                            $adv = $casa ? $j['fora'] : $j['casa'];
                            $advEsc = $casa ? $j['esc_fora'] : $j['esc_casa'];
                            $advSig = $casa ? $j['fora_sigla'] : $j['casa_sigla'];
                            $res = $j['status'] === 'finalizado' ? resultadoDoTime($j, $id) : null; ?>
                            <li><a href="jogo.php?id=<?= (int) $j['id'] ?>">
                                <span class="ct-g-date"><strong><?= date('d/m', strtotime($j['data_hora'])) ?></strong><small><?= $j['status'] === 'em_andamento' ? '<em>Ao vivo</em>' : date('H:i', strtotime($j['data_hora'])) ?></small></span>
                                <span class="ct-g-opp"><?= escudoTime($advEsc, $advSig) ?><span><small><?= $casa ? 'em casa contra' : 'fora contra' ?></small><strong><?= h($adv) ?></strong></span></span>
                                <?php if ($res): ?>
                                    <span class="ct-g-score f-<?= strtolower($res) ?>"><?= $casa ? (int) $j['gols_casa'] . '–' . (int) $j['gols_fora'] : (int) $j['gols_fora'] . '–' . (int) $j['gols_casa'] ?></span>
                                <?php else: ?>
                                    <span class="ct-g-score is-next"><i class="bi bi-chevron-right" aria-hidden="true"></i></span>
                                <?php endif; ?>
                            </a></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </section>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php require "includes/footer.php"; ?>
