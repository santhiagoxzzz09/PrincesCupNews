<?php
/** Testes do lançamento lance a lance (admin/sumula.php). Uso: php tests/lances.php */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/estrutura.php';
require __DIR__ . '/../includes/sumula.php';
$pdo = getDB();
garantirEstruturaBanco($pdo);
$ok = 0;
function lcheck(bool $v, string $m): void { global $ok; if (!$v) throw new RuntimeException('FALHOU: ' . $m); echo "OK: $m\n"; $ok++; }
function lrejeita(callable $f, string $m): void { try { $f(); } catch (InvalidArgumentException $e) { lcheck(true, $m); return; } throw new RuntimeException('FALHOU: ' . $m); }
$pdo->beginTransaction();
try {
    $t = [];
    foreach (['Casa lance', 'Fora lance'] as $n) { $pdo->prepare('INSERT INTO times(nome,sigla) VALUES (?,?)')->execute([$n, 'TLC']); $t[] = (int) $pdo->lastInsertId(); }
    $j = [];
    foreach ([$t[0], $t[0], $t[1]] as $i => $time) { $pdo->prepare('INSERT INTO jogadores(time_id,nome,numero) VALUES (?,?,?)')->execute([$time, 'Atleta ' . $i, 10 + $i]); $j[] = $time . '_' . $pdo->lastInsertId(); }
    $pdo->prepare("INSERT INTO jogos(time_casa_id,time_fora_id,data_hora,status) VALUES (?,?,NOW(),'agendado')")->execute($t);
    $id = (int) $pdo->lastInsertId();
    $v = fn() => sumulaCarregar($pdo, $id)['versao'];
    $placar = fn() => $pdo->query("SELECT CONCAT(gols_casa,'x',gols_fora) FROM jogos WHERE id=$id")->fetchColumn();

    lrejeita(fn() => sumulaAdicionarGol($pdo, $id, $v(), $t[0], $j[0], 'normal', 10), 'Não aceita gol antes de iniciar');
    sumulaIniciar($pdo, $id, $v());
    lcheck($placar() === '0x0', 'Partida iniciada em 0 × 0');
    sumulaAdicionarGol($pdo, $id, $v(), $t[0], $j[0], 'normal', 12, $j[1]);
    lcheck($placar() === '1x0', 'Gol com assistência soma no placar');
    $l = sumulaLances(sumulaCarregar($pdo, $id));
    lcheck(count($l['gols']) === 1 && $l['gols'][0]['assistencia'] && $l['gols'][0]['minuto'] === 12, 'Gol aparece na lista com minuto e assistência');
    sumulaAdicionarGol($pdo, $id, $v(), $t[1], $j[0], 'contra', 30);
    lcheck($placar() === '1x1', 'Gol contra soma para o adversário');
    sumulaAdicionarGol($pdo, $id, $v(), $t[1], $j[2], 'penalti', 55);
    lcheck($placar() === '1x2', 'Pênalti registrado');
    $pen = $pdo->query("SELECT minuto FROM artilheiros WHERE jogo_id=$id AND tipo='penalti'")->fetchColumn();
    lcheck((int) $pen === 55, 'Pênalti guarda o minuto');
    lrejeita(fn() => sumulaAdicionarGol($pdo, $id, $v(), $t[0], $j[2], 'normal', 60), 'Recusa autor de outro time');
    lrejeita(fn() => sumulaAdicionarGol($pdo, $id, $v(), $t[0], $j[0], 'normal', 60, $j[0]), 'Recusa assistência do próprio autor');
    lrejeita(fn() => sumulaAdicionarGol($pdo, $id, $v(), $t[0], $j[0], 'normal', 60, $j[2]), 'Recusa assistência de jogador do outro time');
    lrejeita(fn() => sumulaAdicionarGol($pdo, $id, $v(), $t[1], $j[2], 'contra', 60), 'Gol contra exige jogador do time adversário');
    lrejeita(fn() => sumulaAdicionarGol($pdo, $id, $v(), $t[0], $j[0], 'normal', 200), 'Recusa minuto fora do intervalo');
    lrejeita(fn() => sumulaAdicionarGol($pdo, $id, 'versao-antiga', $t[0], $j[0], 'normal', 60), 'Recusa versão desatualizada (outra aba)');
    $gol = sumulaLances(sumulaCarregar($pdo, $id))['gols'][0];
    sumulaRemoverGol($pdo, $id, $v(), $gol['key'] . '|' . $gol['tipo'] . '|' . $gol['indice']);
    lcheck($placar() === '0x2', 'Remover gol corrige o placar');
    lcheck((int) $pdo->query("SELECT COUNT(*) FROM assistencias WHERE jogo_id=$id")->fetchColumn() === 0, 'Remover gol apaga a assistência ligada');
    sumulaEncerrar($pdo, $id, $v());
    lcheck($pdo->query("SELECT status FROM jogos WHERE id=$id")->fetchColumn() === 'finalizado', 'Partida encerrada');
    lrejeita(fn() => sumulaAdicionarGol($pdo, $id, $v(), $t[0], $j[0], 'normal', 80), 'Jogo encerrado não aceita gol além do placar oficial');
    echo "$ok verificações de lances concluídas.\n";
} finally {
    $pdo->rollBack();
}
