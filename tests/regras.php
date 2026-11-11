<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/auth.php';
$pdo = getDB();
$ok = 0;
function verificar(bool $condicao, string $caso): void {
    global $ok;
    if (!$condicao) throw new RuntimeException('FALHOU: '.$caso);
    $ok++; echo "OK: $caso\n";
}
function rejeitar(callable $acao, string $caso): void {
    try { $acao(); } catch (InvalidArgumentException $e) { verificar(true,$caso); return; }
    verificar(false,$caso);
}
// Todos os registros de teste são revertidos, inclusive quando uma asserção falha.
$pdo->beginTransaction();
try {
    $ids=[];
    foreach (['Casa de teste','Visitante de teste','Outra equipe de teste'] as $nome) {
        $pdo->prepare('INSERT INTO times(nome,sigla) VALUES(?,?)')->execute([$nome,'TST']);
        $ids[]=(int)$pdo->lastInsertId();
    }
    $atletas=[];
    foreach ($ids as $time) {
        $pdo->prepare('INSERT INTO jogadores(time_id,nome) VALUES(?,?)')->execute([$time,'Atleta de teste']);
        $atletas[]=(int)$pdo->lastInsertId();
    }
    $dados=['rodada'=>3,'time_casa'=>$ids[0],'time_fora'=>$ids[1],'data_hora'=>'2026-09-26T12:00','gols_casa'=>'2','gols_fora'=>'1','status'=>'finalizado'];
    rejeitar(fn()=>salvarJogo($pdo,array_replace($dados,['gols_fora'=>''])),'Finalizado exige dois placares');
    rejeitar(fn()=>salvarJogo($pdo,array_replace($dados,['time_fora'=>$ids[0]])),'Equipes distintas');
    rejeitar(fn()=>salvarJogo($pdo,array_replace($dados,['gols_casa'=>'-1'])),'Não aceita placar negativo');
    rejeitar(fn()=>salvarJogo($pdo,array_replace($dados,['data_hora'=>'2026-02-30T12:00'])),'Rejeita data inexistente');
    rejeitar(fn()=>salvarJogo($pdo,array_replace($dados,['status'=>'inventado'])),'Valida status');
    salvarJogo($pdo,$dados);
    $jogo=(int)$pdo->query('SELECT MAX(id) FROM jogos')->fetchColumn();
    rejeitar(fn()=>salvarJogo($pdo,array_replace($dados,['time_casa'=>$ids[0],'time_fora'=>$ids[2]])),'Impede que uma equipe jogue duas vezes na mesma rodada');
    rejeitar(fn()=>salvarJogo($pdo,array_replace($dados,['time_casa'=>$ids[1],'time_fora'=>$ids[0]])),'Impede repetir a equipe mesmo invertendo mandante e visitante');
    salvarJogo($pdo,array_replace($dados,['edit_id'=>$jogo]),true);
    verificar((int)$pdo->query('SELECT COUNT(*) FROM jogos WHERE rodada=3 AND (time_casa_id IN ('.$ids[0].','.$ids[1].') OR time_fora_id IN ('.$ids[0].','.$ids[1].'))')->fetchColumn()===1,'Editar uma partida não conflita com ela mesma');
    $st=$pdo->prepare('SELECT pontos,gols_pro,gols_contra FROM classificacao WHERE time_id=?');$st->execute([$ids[0]]);$c=$st->fetch();
    verificar((int)$c['pontos']===3 && (int)$c['gols_pro']===2 && (int)$c['gols_contra']===1,'Resultado atualiza classificação');
    salvarJogo($pdo,array_replace($dados,['edit_id'=>$jogo,'status'=>'agendado','gols_casa'=>'0','gols_fora'=>'0']),true);
    $st=$pdo->prepare('SELECT status,gols_casa,gols_fora FROM jogos WHERE id=?');$st->execute([$jogo]);$preservado=$st->fetch();
    verificar($preservado['status']==='finalizado' && (int)$preservado['gols_casa']===2 && (int)$preservado['gols_fora']===1,'Agendamento preserva status e placar já registrados');
    $agendamento=['rodada'=>4,'time_casa'=>$ids[0],'time_fora'=>$ids[1],'data_hora'=>'2026-10-01T12:00','status'=>'agendado'];
    salvarJogo($pdo,$agendamento,true);
    rejeitar(fn()=>salvarJogo($pdo,array_replace($agendamento,['status'=>'finalizado','gols_casa'=>'3','gols_fora'=>'2']),true),'Agendamento não permite lançar status nem placar final');
    $st=$pdo->prepare('SELECT status,gols_casa,gols_fora FROM jogos WHERE id=(SELECT MAX(id) FROM jogos)');$st->execute();$novoAgendamento=$st->fetch();
    verificar($novoAgendamento['status']==='agendado' && $novoAgendamento['gols_casa']===null && $novoAgendamento['gols_fora']===null,'Agendamento cria partida sem resultado');
    rejeitar(fn()=>salvarEstatistica($pdo,'salvar_gol',['jogador_id'=>$atletas[2],'jogo_id'=>$jogo,'gols'=>1,'tipo'=>'normal']),'Atleta externo não pode marcar na partida');
    rejeitar(fn()=>salvarEstatistica($pdo,'salvar_gol',['jogador_id'=>$atletas[0],'jogo_id'=>$jogo,'gols'=>3,'tipo'=>'normal']),'Gols não ultrapassam placar');
    salvarEstatistica($pdo,'salvar_gol',['jogador_id'=>$atletas[0],'jogo_id'=>$jogo,'gols'=>1,'tipo'=>'normal']);
    salvarEstatistica($pdo,'salvar_gol',['jogador_id'=>$atletas[1],'jogo_id'=>$jogo,'gols'=>1,'tipo'=>'contra']);
    rejeitar(fn()=>salvarEstatistica($pdo,'salvar_gol',['jogador_id'=>$atletas[0],'jogo_id'=>$jogo,'gols'=>1,'tipo'=>'normal']),'Gol contra ocupa placar do adversário');
    $st=$pdo->prepare("SELECT COALESCE(SUM(gols),0) FROM artilheiros WHERE jogador_id=? AND tipo<>'contra'");$st->execute([$atletas[1]]);
    verificar((int)$st->fetchColumn()===0,'Gol contra não entra na artilharia');
    rejeitar(fn()=>salvarJogo($pdo,array_replace($dados,['edit_id'=>$jogo,'gols_casa'=>1])),'Não reduz placar abaixo dos eventos');
    rejeitar(fn()=>salvarJogo($pdo,array_replace($dados,['edit_id'=>$jogo,'status'=>'agendado'])),'Não reabre jogo com eventos vinculados');
    salvarEstatistica($pdo,'salvar_assist',['jogador_id'=>$atletas[0],'jogo_id'=>$jogo,'quantidade'=>1]);
    salvarEstatistica($pdo,'salvar_cartao',['jogador_id'=>$atletas[1],'jogo_id'=>$jogo,'tipo'=>'amarelo','minuto'=>20]);
    excluirJogo($pdo,$jogo);
    foreach(['artilheiros','assistencias','cartoes'] as $tabela) {
        $st=$pdo->prepare("SELECT COUNT(*) FROM $tabela WHERE jogo_id=?");$st->execute([$jogo]);
        verificar((int)$st->fetchColumn()===0,'Exclusão limpa '.$tabela);
    }
    $st=$pdo->prepare('SELECT pontos,jogos FROM classificacao WHERE time_id=?');$st->execute([$ids[0]]);$c=$st->fetch();
    verificar((int)$c['pontos']===0 && (int)$c['jogos']===0,'Exclusão recalcula tabela');
    $html=sanitizarNoticia('<p onclick="alert(1)">Texto <strong>válido</strong><script>alert(1)</script><a href="javascript:alert(1)">link</a><img src=x onerror=alert(1)></p>');
    verificar(str_contains($html,'<strong>válido</strong>') && !preg_match('/onclick|script|onerror|javascript|<img/',$html),'Sanitização preserva formatação e remove conteúdo ativo');
    $_SESSION['admin_nivel']='editor'; verificar(podeAdministrar('noticias.php') && !podeAdministrar('usuarios.php') && !podeAdministrar('jogos.php'),'Editor restrito a conteúdo');
    $_SESSION['admin_nivel']='moderador'; verificar(podeAdministrar('jogos.php') && !podeAdministrar('usuarios.php') && !podeAdministrar('noticias.php'),'Moderador restrito ao campeonato');
    $_SESSION['admin_nivel']='super'; verificar(podeAdministrar('usuarios.php'),'Super gerencia usuários');
    recalcularClassificacao($pdo);
    $primeiro=$pdo->query('SELECT time_id,posicao,pontos FROM classificacao ORDER BY pontos DESC,saldo_gols DESC,gols_pro DESC,time_id ASC')->fetchAll();
    recalcularClassificacao($pdo);
    verificar($primeiro===$pdo->query('SELECT time_id,posicao,pontos FROM classificacao ORDER BY pontos DESC,saldo_gols DESC,gols_pro DESC,time_id ASC')->fetchAll(),'Recálculo repetido mantém resultado');
    echo "\n{$ok} verificações concluídas.\n";
} finally {
    if($pdo->inTransaction()) $pdo->rollBack();
}
