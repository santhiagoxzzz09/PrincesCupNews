<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/personalizacao.php';
$p = getDB(); $ok = 0;
function conferirTorcida(bool $condicao, string $caso): void {
    global $ok;
    if (!$condicao) throw new RuntimeException('FALHOU: '.$caso);
    echo "OK: $caso\n"; $ok++;
}
function partidaTeste(PDO $p, int $casa, int $fora, int $dias, string $status = 'agendado'): int {
    $p->prepare('INSERT INTO jogos(time_casa_id,time_fora_id,data_hora,status) VALUES(?,?,DATE_ADD(NOW(), INTERVAL ? DAY),?)')->execute([$casa,$fora,$dias,$status]);
    return (int) $p->lastInsertId();
}
$p->beginTransaction();
try {
    $times=[];
    foreach (['Torcida A','Torcida B','Torcida C','Torcida D'] as $nome) {
        $p->prepare('INSERT INTO times(nome,sigla) VALUES(?,?)')->execute([$nome,'TST']);
        $times[]=(int)$p->lastInsertId();
    }
    conferirTorcida(proximoJogoDoTime($p,$times[0])===null,'Equipe sem agendamento retorna vazio');
    $outro=partidaTeste($p,$times[2],$times[3],1);
    conferirTorcida(proximoJogoDoTime($p,$times[0])===null,'Partida de outras equipes é ignorada');
    $visitante=partidaTeste($p,$times[1],$times[0],2);
    $mandante=partidaTeste($p,$times[0],$times[1],4);
    conferirTorcida((int)proximoJogoDoTime($p,$times[0])['id']===$visitante,'Considera favorito como visitante e escolhe menor data futura');
    $maisProximo=partidaTeste($p,$times[0],$times[1],1);
    conferirTorcida((int)proximoJogoDoTime($p,$times[0])['id']===$maisProximo,'Considera favorito como mandante');
    $pendente=partidaTeste($p,$times[0],$times[1],-1);
    conferirTorcida((int)proximoJogoDoTime($p,$times[0])['id']===$maisProximo,'Agendamento passado não esconde próximo jogo futuro');
    $p->exec("UPDATE jogos SET status='cancelado' WHERE id=$maisProximo");
    conferirTorcida((int)proximoJogoDoTime($p,$times[0])['id']===$visitante,'Ignora partida cancelada');
    $p->exec("UPDATE jogos SET status='finalizado',gols_casa=0,gols_fora=0 WHERE id=$visitante");
    conferirTorcida((int)proximoJogoDoTime($p,$times[0])['id']===$mandante,'Ignora partida finalizada');
    $p->exec("UPDATE jogos SET status='adiado' WHERE id=$mandante");
    $r=proximoJogoDoTime($p,$times[0]);
    conferirTorcida((int)$r['id']===$pendente && (int)$r['horario_passado']===1,'Sem jogo futuro, mantém agendamento pendente com aviso');
    partidaTeste($p,$times[1],$times[0],-3);
    conferirTorcida((int)proximoJogoDoTime($p,$times[0])['id']===$pendente,'Entre pendências, escolhe a mais recente');
    $p->exec("UPDATE jogos SET status='agendado' WHERE id=$mandante");
    $p->exec('UPDATE times SET ativo=0 WHERE id='.$times[1]);
    conferirTorcida((int)proximoJogoDoTime($p,$times[0])['id']===$mandante,'Adversário inativo não oculta partida ainda agendada no calendário');
    $duplicada=partidaTeste($p,$times[0],$times[1],4);
    $p->exec("UPDATE jogos a JOIN jogos b ON b.id=$mandante SET a.data_hora=b.data_hora WHERE a.id=$duplicada");
    conferirTorcida((int)proximoJogoDoTime($p,$times[0])['id']===$mandante,'Empate de horário mantém ordem pelo ID');
    $p->prepare('INSERT INTO usuarios(nome,email,senha) VALUES(?,?,?)')->execute(['Torcida teste','torcida-'.bin2hex(random_bytes(6)).'@example.com',password_hash('TesteTorcida2026',PASSWORD_BCRYPT)]);
    $uid=(int)$p->lastInsertId();salvarFavorito($p,$uid,$times[0]);
    conferirTorcida((int)resumoTorcida($p,$uid)['proximo']['id']===$mandante,'Resumo usa a busca compartilhada');
    salvarFavorito($p,$uid,$times[2]);
    conferirTorcida((int)resumoTorcida($p,$uid)['proximo']['id']===$outro,'Trocar favorito atualiza o jogo escolhido');
    echo "$ok verificações de torcida concluídas.\n";
} finally { if ($p->inTransaction()) $p->rollBack(); }
