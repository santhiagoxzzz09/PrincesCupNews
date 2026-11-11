<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../includes/db.php';require __DIR__.'/../includes/functions.php';require __DIR__.'/../includes/sumula.php';
$pdo=getDB();function scheck(bool $v,string $m){if(!$v)throw new RuntimeException($m);echo "OK: $m\n";}function sreject(callable $f,string $m){try{$f();}catch(InvalidArgumentException $e){scheck(true,$m);return;}throw new RuntimeException($m);}
function spost(array $model):array{$d=['versao'=>$model['versao'],'jogadores'=>[],'eventos'=>[]];foreach($model['jogadores'] as $key=>$row){foreach(['normal','penalti','falta','contra','assistencias'] as $f)$d['jogadores'][$key][$f]=$row[$f];foreach(['normal','assistencias'] as $f)$d['eventos'][$key][$f]=array_map(fn($minute)=>$minute===null?'':(string)$minute,$row['minutos'][$f]);}return $d;}
$pdo->beginTransaction();try{
 $teams=[];$players=[];foreach(['Casa teste','Fora teste'] as $name){$pdo->prepare('INSERT INTO times(nome,sigla) VALUES (?,?)')->execute([$name,'TST']);$teams[]=(int)$pdo->lastInsertId();}
 foreach([$teams[0],$teams[0],$teams[1]] as $t){$pdo->prepare('INSERT INTO jogadores(time_id,nome) VALUES (?,?)')->execute([$t,'Jogador '.$t.' '.count($players)]);$players[]=(int)$pdo->lastInsertId();}
 $pdo->prepare("INSERT INTO jogos(time_casa_id,time_fora_id,data_hora,status,gols_casa,gols_fora) VALUES (?,?,NOW(),'finalizado',3,1)")->execute($teams);$id=(int)$pdo->lastInsertId();
 $key=$teams[0].'_'.$players[0];$other=$teams[0].'_'.$players[1];$away=$teams[1].'_'.$players[2];$m=sumulaCarregar($pdo,$id);$d=spost($m);$d['jogadores'][$key]['normal']=1;$d['jogadores'][$key]['penalti']=1;$d['jogadores'][$other]['assistencias']=1;$d['jogadores'][$away]['contra']=1;$d['jogadores'][$away]['normal']=1;$d['eventos'][$key]['normal']=['23'];$d['eventos'][$other]['assistencias']=['24'];$d['eventos'][$away]['normal']=['45'];
 sumulaSalvar($pdo,$id,$d);scheck((int)$pdo->query("SELECT SUM(gols) FROM artilheiros WHERE jogo_id=$id")->fetchColumn()===4,'Salva gols dos dois times e gol contra na mesma operação');
 scheck((int)$pdo->query("SELECT SUM(quantidade) FROM assistencias WHERE jogo_id=$id")->fetchColumn()===1,'Salva assistências junto com os gols');
 $st=$pdo->prepare("SELECT minuto FROM artilheiros WHERE jogo_id=? AND jogador_id=? AND tipo='normal'");$st->execute([$id,$players[0]]);scheck((int)$st->fetchColumn()===23,'Salva minuto do gol individualmente');
 $st=$pdo->prepare('SELECT minuto FROM assistencias WHERE jogo_id=? AND jogador_id=?');$st->execute([$id,$players[1]]);scheck((int)$st->fetchColumn()===24,'Salva minuto da assistência individualmente');
 sreject(fn()=>sumulaSalvar($pdo,$id,$d),'Envio antigo não duplica nem sobrescreve');
 $m=sumulaCarregar($pdo,$id);$d=spost($m);$before=$pdo->query("SELECT GROUP_CONCAT(id ORDER BY id) FROM artilheiros WHERE jogo_id=$id")->fetchColumn();sumulaSalvar($pdo,$id,$d);scheck($before===$pdo->query("SELECT GROUP_CONCAT(id ORDER BY id) FROM artilheiros WHERE jogo_id=$id")->fetchColumn(),'Salvar sem alterações preserva IDs');
 $d['eventos'][$key]['normal']=['26'];sumulaSalvar($pdo,$id,$d);$st=$pdo->prepare("SELECT minuto FROM artilheiros WHERE jogo_id=? AND jogador_id=? AND tipo='normal'");$st->execute([$id,$players[0]]);scheck((int)$st->fetchColumn()===26&&(int)$pdo->query("SELECT SUM(gols) FROM artilheiros WHERE jogo_id=$id")->fetchColumn()===4,'Permite corrigir o minuto sem alterar o placar ou os totais');$m=sumulaCarregar($pdo,$id);$d=spost($m);$before=$pdo->query("SELECT GROUP_CONCAT(id ORDER BY id) FROM artilheiros WHERE jogo_id=$id")->fetchColumn();
 $bad=$d;$bad['jogadores'][$key]['normal']=5;sreject(fn()=>sumulaSalvar($pdo,$id,$bad),'Não permite gols acima do placar');
 scheck($before===$pdo->query("SELECT GROUP_CONCAT(id ORDER BY id) FROM artilheiros WHERE jogo_id=$id")->fetchColumn(),'Erro não deixa alteração parcial');
 $bad=$d;$bad['jogadores'][$other]['assistencias']=3;sreject(fn()=>sumulaSalvar($pdo,$id,$bad),'Não permite assistência em gol contra do adversário');
 $bad=$d;unset($bad['jogadores'][$away]);sreject(fn()=>sumulaSalvar($pdo,$id,$bad),'Rejeita formulário incompleto sem apagar números');
 $bad=$d;$bad['jogadores'][$key]['normal']=-1;sreject(fn()=>sumulaSalvar($pdo,$id,$bad),'Rejeita números negativos');
 $bad=spost($m);$bad['eventos'][$key]['normal']=[''];sreject(fn()=>sumulaSalvar($pdo,$id,$bad),'Exige minuto ao alterar evento que já possui tempo registrado');
 $bad=spost($m);$bad['eventos'][$key]['normal']=['151'];sreject(fn()=>sumulaSalvar($pdo,$id,$bad),'Rejeita minutos acima de 150');
 $bad=spost($m);$bad['jogadores'][$key]['normal']++;unset($bad['eventos'][$key]['normal']);sreject(fn()=>sumulaSalvar($pdo,$id,$bad),'Exige minuto ao adicionar gol sem informar o evento');
 $d['jogadores'][$key]['normal']=0;$d['eventos'][$key]['normal']=[];$d['jogadores'][$other]['normal']=1;$d['eventos'][$other]['normal']=['20'];$d['jogadores'][$other]['assistencias']=0;$d['eventos'][$other]['assistencias']=[];sumulaSalvar($pdo,$id,$d);scheck((int)$pdo->query("SELECT COUNT(*) FROM assistencias WHERE jogo_id=$id")->fetchColumn()===0,'Zerar assistência remove apenas o registro correspondente');
 scheck((int)$pdo->query("SELECT SUM(gols) FROM artilheiros WHERE jogo_id=$id AND tipo='penalti'")->fetchColumn()===1,'Correção preserva tipo especial de gol');
 $pdo->prepare('UPDATE jogadores SET ativo=0 WHERE id=?')->execute([$players[0]]);$m=sumulaCarregar($pdo,$id);scheck(isset($m['jogadores'][$key])&&$m['jogadores'][$key]['historico'],'Preserva jogador inativo com histórico');sumulaSalvar($pdo,$id,spost($m));
 $pdo->exec("UPDATE jogos SET status='agendado' WHERE id=$id");$m=sumulaCarregar($pdo,$id);sreject(fn()=>sumulaSalvar($pdo,$id,spost($m)),'Exige jogo iniciado ou finalizado');

 $pdo->prepare("INSERT INTO jogos(time_casa_id,time_fora_id,data_hora,status) VALUES (?,?,NOW(),'agendado')")->execute($teams);$liveId=(int)$pdo->lastInsertId();
 $m=sumulaCarregar($pdo,$liveId);sumulaIniciar($pdo,$liveId,$m['versao']);$m=sumulaCarregar($pdo,$liveId);scheck($m['jogo']['status']==='em_andamento'&&(int)$m['jogo']['gols_casa']===0&&$m['jogo']['inicio_em']!==null,'Inicia partida em 0 a 0 e inicia o relógio');
 // O jogador inativo do teste anterior volta ao elenco.
 $pdo->prepare('UPDATE jogadores SET ativo=1 WHERE id=?')->execute([$players[0]]);$m=sumulaCarregar($pdo,$liveId);$d=spost($m);$d['jogadores'][$key]['normal']=1;$d['eventos'][$key]['normal']=['1'];$d['jogadores'][$other]['assistencias']=1;$d['eventos'][$other]['assistencias']=['1'];sumulaSalvar($pdo,$liveId,$d);
 $m=sumulaCarregar($pdo,$liveId);scheck((int)$m['jogo']['gols_casa']===1&&$m['jogo']['status']==='em_andamento','Gol em andamento atualiza placar sem encerrar');
 $d=spost($m);$d['jogadores'][$away]['contra']=1;sumulaSalvar($pdo,$liveId,$d);$m=sumulaCarregar($pdo,$liveId);scheck((int)$m['jogo']['gols_casa']===2,'Gol contra atualiza adversário durante a partida');
 $d=spost($m);$d['jogadores'][$away]['contra']=0;sumulaSalvar($pdo,$liveId,$d);$m=sumulaCarregar($pdo,$liveId);scheck((int)$m['jogo']['gols_casa']===1,'Correção também reduz placar em andamento');
 $d=spost($m);$d['encerrar']='1';sumulaSalvar($pdo,$liveId,$d);$m=sumulaCarregar($pdo,$liveId);scheck($m['jogo']['status']==='finalizado'&&$m['jogo']['fim_em']!==null,'Salva, encerra a partida e congela o relógio');
 // Dados parciais legados: gol oficial sem autor não desaparece.
 $pdo->prepare("INSERT INTO jogos(time_casa_id,time_fora_id,data_hora,status,gols_casa,gols_fora) VALUES (?,?,NOW(),'em_andamento',2,0)")->execute($teams);$partialId=(int)$pdo->lastInsertId();$m=sumulaCarregar($pdo,$partialId);sumulaSalvar($pdo,$partialId,spost($m));scheck((int)sumulaCarregar($pdo,$partialId)['jogo']['gols_casa']===2,'Salvar não apaga gols oficiais sem autor');
}finally{$pdo->rollBack();}echo "Testes de súmula concluídos; dados revertidos.\n";
