<?php
require_once __DIR__ . '/comunidade.php';
/** A agenda pertence ao time como mandante ou visitante, independentemente do adversário estar ativo. */
function proximoJogoDoTime(PDO $pdo, int $timeId): ?array
{
    $st = $pdo->prepare("SELECT j.*,tc.nome casa,tf.nome fora,
            (j.data_hora < NOW()) AS horario_passado
        FROM jogos j
        JOIN times tc ON tc.id=j.time_casa_id
        JOIN times tf ON tf.id=j.time_fora_id
        WHERE (j.time_casa_id=? OR j.time_fora_id=?) AND j.status='agendado'
        ORDER BY (j.data_hora >= NOW()) DESC,
            CASE WHEN j.data_hora >= NOW() THEN j.data_hora END ASC,
            j.data_hora DESC, j.id ASC
        LIMIT 1");
    $st->execute([$timeId, $timeId]);
    return $st->fetch() ?: null;
}

function resumoTorcida(PDO $pdo, int $usuarioId): ?array
{
    if (!comunidadeDisponivel($pdo)) return null;
    $time = timeFavorito($pdo, $usuarioId);
    if (!$time) return null;
    $sql = 'SELECT j.*,tc.nome casa,tf.nome fora FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id WHERE (j.time_casa_id=? OR j.time_fora_id=?)';
    $st = $pdo->prepare($sql . " AND j.status='finalizado' ORDER BY j.data_hora DESC,j.id DESC LIMIT 1");
    $st->execute([$time['id'], $time['id']]);
    $ultimo = $st->fetch() ?: null;
    return ['time' => $time, 'ultimo' => $ultimo, 'proximo' => proximoJogoDoTime($pdo, (int) $time['id'])];
}
