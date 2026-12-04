<?php
/** Testes do intervalo da partida (relógio, súmula e linha do tempo). Uso: php tests/intervalo.php */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/estrutura.php';
require __DIR__ . '/../includes/sumula.php';
$pdo = getDB();
garantirEstruturaBanco($pdo);
$ok = 0;
function icheck(bool $v, string $m): void { global $ok; if (!$v) throw new RuntimeException('FALHOU: ' . $m); echo "OK: $m\n"; $ok++; }
function irejeita(callable $f, string $m): void { try { $f(); } catch (InvalidArgumentException $e) { icheck(true, $m); return; } throw new RuntimeException('FALHOU: ' . $m); }

// ---- Relógio (sem banco) ----
$agora = 1_800_000_000;
$d = fn(int $seg) => date('Y-m-d H:i:s', $agora - $seg);
$r = relogioPartida(['inicio_em' => $d(600)], $agora);
icheck($r['fase'] === '1t' && $r['minuto'] === 10 && $r['fim'] === null, '1º tempo: relógio corre normalmente');
$r = relogioPartida(['inicio_em' => $d(1800), 'intervalo_em' => $d(330)], $agora); // intervalo aos 24min30s
icheck($r['fase'] === 'intervalo' && $r['minuto_intervalo'] === 25 && $r['minuto'] === 25, 'Intervalo: relógio para no minuto em andamento (25′)');
$r = relogioPartida(['inicio_em' => $d(3000), 'intervalo_em' => $d(1530), 'segundo_tempo_em' => $d(600)], $agora);
icheck($r['fase'] === '2t' && $r['minuto'] === 35, '2º tempo: continua do minuto do intervalo, sem contar a pausa');
$r = relogioPartida(['inicio_em' => $d(3000), 'intervalo_em' => $d(1530), 'fim_em' => $d(100)], $agora);
icheck($r['fase'] === 'fim' && $r['minuto'] === 25, 'Encerrada durante o intervalo: relógio fica no minuto do intervalo');
icheck(relogioPartida(['inicio_em' => null]) === null, 'Partida não iniciada não tem relógio');
icheck(str_contains(relogioPartidaHtml(relogioPartida(['inicio_em' => $d(900), 'intervalo_em' => $d(60)]), 'x'), 'data-clock-intervalo="1"'), 'HTML do relógio avisa o intervalo para o JavaScript');

// ---- Súmula (banco, desfeito no final) ----
$pdo->beginTransaction();
try {
    $t = [];
    foreach (['Casa intervalo', 'Fora intervalo'] as $n) { $pdo->prepare('INSERT INTO times(nome,sigla) VALUES (?,?)')->execute([$n, 'TIV']); $t[] = (int) $pdo->lastInsertId(); }
    $j = [];
    foreach ([$t[0], $t[1]] as $i => $time) { $pdo->prepare('INSERT INTO jogadores(time_id,nome,numero) VALUES (?,?,?)')->execute([$time, 'Atleta iv ' . $i, 10 + $i]); $j[] = $time . '_' . $pdo->lastInsertId(); }
    $pdo->prepare("INSERT INTO jogos(time_casa_id,time_fora_id,data_hora,status) VALUES (?,?,NOW(),'agendado')")->execute($t);
    $id = (int) $pdo->lastInsertId();
    $v = fn() => sumulaCarregar($pdo, $id)['versao'];
    $jogo = fn() => $pdo->query("SELECT * FROM jogos WHERE id=$id")->fetch();

    irejeita(fn() => sumulaIniciarIntervalo($pdo, $id, $v()), 'Não inicia intervalo antes de a partida começar');
    sumulaIniciar($pdo, $id, $v());
    irejeita(fn() => sumulaIniciarSegundoTempo($pdo, $id, $v()), 'Não começa o 2º tempo sem intervalo');
    // simula 1º tempo de 20 minutos
    $pdo->exec("UPDATE jogos SET inicio_em = NOW() - INTERVAL 1230 SECOND WHERE id=$id");
    sumulaAdicionarGol($pdo, $id, $v(), $t[0], $j[0], 'normal', 12);
    $r = sumulaAdicionarGol($pdo, $id, $v(), $t[0], $j[0], 'normal', null);
    icheck($r['minuto'] === 21, 'Sem minuto informado, o gol ao vivo usa o relógio (20min30s de jogo → 21′)');
    irejeita(fn() => sumulaIniciarIntervalo($pdo, $id, 'versao-velha'), 'Recusa intervalo com versão desatualizada');
    sumulaIniciarIntervalo($pdo, $id, $v());
    icheck(relogioPartida($jogo())['fase'] === 'intervalo', 'Intervalo iniciado');
    irejeita(fn() => sumulaIniciarIntervalo($pdo, $id, $v()), 'Não inicia o intervalo duas vezes');
    $r = sumulaAdicionarGol($pdo, $id, $v(), $t[1], $j[1], 'normal', null);
    icheck($pdo->query("SELECT CONCAT(gols_casa,'x',gols_fora) FROM jogos WHERE id=$id")->fetchColumn() === '2x1', 'Dá para registrar gol durante o intervalo');
    icheck($r['minuto'] === 21, 'Gol no intervalo entra no minuto em que o 1º tempo acabou');
    sumulaIniciarSegundoTempo($pdo, $id, $v());
    $r = relogioPartida($jogo());
    icheck($r['fase'] === '2t' && $r['minuto'] === 21, '2º tempo começa do minuto em que o 1º acabou');
    $r = sumulaAdicionarGol($pdo, $id, $v(), $t[1], $j[1], 'normal', null);
    icheck($r['minuto'] === 22, 'Primeiro gol do 2º tempo vem depois do intervalo (22′)');
    irejeita(fn() => sumulaIniciarSegundoTempo($pdo, $id, $v()), 'Não começa o 2º tempo duas vezes');
    sumulaEncerrar($pdo, $id, $v());
    icheck(relogioPartida($jogo())['fase'] === 'fim', 'Partida encerrada depois do 2º tempo');
    // Uma partida nova começa sem intervalo marcado
    $pdo->exec("DELETE FROM artilheiros WHERE jogo_id=$id");
    $pdo->exec("UPDATE jogos SET status='agendado', gols_casa=NULL, gols_fora=NULL WHERE id=$id");
    sumulaIniciar($pdo, $id, $v());
    $g = $jogo();
    icheck($g['intervalo_em'] === null && $g['segundo_tempo_em'] === null, 'Nova partida começa sem intervalo marcado');
} finally {
    $pdo->rollBack();
}
echo "$ok verificações de intervalo concluídas.\n";
