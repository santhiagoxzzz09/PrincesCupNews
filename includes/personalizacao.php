<?php
require_once __DIR__ . '/comunidade.php';
function resumoTorcida(PDO $pdo, int $usuarioId): ?array
{
    if (!comunidadeDisponivel($pdo)) return null;
    $time = timeFavorito($pdo, $usuarioId);
    if (!$time) return null;
    $sql = 'SELECT j.*,tc.nome casa,tf.nome fora FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id WHERE (j.time_casa_id=? OR j.time_fora_id=?)';
    $st = $pdo->prepare($sql . " AND j.status='finalizado' ORDER BY j.data_hora DESC,j.id DESC LIMIT 1");
    $st->execute([$time['id'], $time['id']]);
    $ultimo = $st->fetch() ?: null;
    $st = $pdo->prepare($sql . " AND j.status='agendado' AND j.data_hora>=NOW() AND tc.ativo=1 AND tf.ativo=1 ORDER BY j.data_hora,j.id LIMIT 1");
    $st->execute([$time['id'], $time['id']]);
    return ['time' => $time, 'ultimo' => $ultimo, 'proximo' => $st->fetch() ?: null];
}
