<?php
/** Edição conjunta. Durante a partida, os gols salvos ajustam o placar. */
function sumulaCarregar(PDO $pdo,int $id): array {
    $st=$pdo->prepare('SELECT j.*,tc.nome casa,tf.nome fora FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id WHERE j.id=?');$st->execute([$id]);$j=$st->fetch();
    if (!$j) throw new InvalidArgumentException('Partida não encontrada.');
    $st=$pdo->prepare('SELECT * FROM artilheiros WHERE jogo_id=? ORDER BY id');$st->execute([$id]);$gols=$st->fetchAll();
    $st=$pdo->prepare('SELECT * FROM assistencias WHERE jogo_id=? ORDER BY id');$st->execute([$id]);$assists=$st->fetchAll();
    $rows=[];
    $add=function(int $time,int $player,array $p)use(&$rows){$key=$time.'_'.$player;if(!isset($rows[$key]))$rows[$key]=['time_id'=>$time,'jogador_id'=>$player,'nome'=>$p['nome'],'numero'=>$p['numero'],'ativo'=>(int)$p['ativo'],'historico'=>(int)$p['time_id']!==$time||!(int)$p['ativo'],'normal'=>0,'penalti'=>0,'falta'=>0,'contra'=>0,'assistencias'=>0,'minutos'=>['normal'=>[],'penalti'=>[],'falta'=>[],'contra'=>[],'assistencias'=>[]]];return $key;};
    $st=$pdo->prepare('SELECT * FROM jogadores WHERE time_id IN (?,?) AND ativo=1 ORDER BY nome,id');$st->execute([$j['time_casa_id'],$j['time_fora_id']]);
    foreach($st->fetchAll() as $p)$add((int)$p['time_id'],(int)$p['id'],$p);
    foreach ([[$gols,'gols'],[$assists,'assistencias']] as [$items,$kind]) foreach($items as $r){
        $st=$pdo->prepare('SELECT * FROM jogadores WHERE id=?');$st->execute([$r['jogador_id']]);$p=$st->fetch();
        if(!$p||!in_array((int)$r['time_id'],[(int)$j['time_casa_id'],(int)$j['time_fora_id']],true))throw new InvalidArgumentException('Há registros antigos de outra equipe nesta partida. Confira os dados antes de editar.');
        $key=$add((int)$r['time_id'],(int)$r['jogador_id'],$p);$field=$kind==='gols'?$r['tipo']:'assistencias';$amount=(int)$r[$kind==='gols'?'gols':'quantidade'];$rows[$key][$field]+=$amount;
        for($i=0;$i<$amount;$i++)$rows[$key]['minutos'][$field][]=($r['minuto']??null)===null?null:(int)$r['minuto'];
    }
    uasort($rows,fn($a,$b)=>strcmp($a['nome'],$b['nome'])?:$a['jogador_id']<=>$b['jogador_id']);
    $version=hash('sha256',json_encode([$j,$gols,$assists,$rows],JSON_UNESCAPED_UNICODE));
    return ['jogo'=>$j,'jogadores'=>$rows,'versao'=>$version];
}
function sumulaSalvar(PDO $pdo,int $id,array $post):void {
    executarTransacao($pdo,function()use($pdo,$id,$post){
        $st=$pdo->prepare('SELECT id FROM jogos WHERE id=? FOR UPDATE');$st->execute([$id]);
        $model=sumulaCarregar($pdo,$id);$j=$model['jogo'];
        if(!in_array($j['status'],['em_andamento','finalizado'],true))throw new InvalidArgumentException('Inicie a partida antes de registrar gols e assistências.');
        if(!is_string($post['versao']??null)||!hash_equals($model['versao'],$post['versao']))throw new InvalidArgumentException('A partida ou seus registros mudaram em outra aba. Recarregue a página para conferir os números antes de salvar.');
        $input=$post['jogadores']??[];if(!is_array($input)||count($input)!==count($model['jogadores'])||array_diff_key($input,$model['jogadores']))throw new InvalidArgumentException('A lista de jogadores está incompleta. Recarregue a página e tente novamente.');
        $values=[];$totals=[(int)$j['time_casa_id']=>['pro'=>0,'contra'=>0,'assistencias'=>0,'parada'=>0],(int)$j['time_fora_id']=>['pro'=>0,'contra'=>0,'assistencias'=>0,'parada'=>0]];
        foreach($model['jogadores'] as $key=>$p){
            if(!isset($input[$key])||!is_array($input[$key]))throw new InvalidArgumentException('Preencha os números de todos os jogadores.');
            foreach(['normal','penalti','falta','contra','assistencias'] as $field){
                $v=inteiroIntervalo($input[$key][$field]??'',0,99,$p['nome'].' — '.$field);$values[$key][$field]=$v;
                $totals[$p['time_id']][in_array($field,['contra','assistencias'],true)?$field:'pro']+=$v;
                if(in_array($field,['penalti','falta'],true))$totals[$p['time_id']]['parada']+=$v;
                if(in_array($field,['normal','assistencias'],true)||isset($post['eventos'][$key][$field])){
                    $postedMinutes=$post['eventos'][$key][$field]??null;
                    if($postedMinutes===null){
                        if($v>count($p['minutos'][$field]))throw new InvalidArgumentException('Informe o minuto de cada novo gol e assistência.');
                        $minutes=array_slice($p['minutos'][$field],0,$v);
                    }else{
                        if(!is_array($postedMinutes)||count($postedMinutes)!==$v)throw new InvalidArgumentException('Informe o minuto de cada gol e assistência.');
                        $postedMinutes=array_values($postedMinutes);
                        $minutes=[];
                        // Eventos antigos sem minuto podem continuar sem minuto; eventos novos precisam de minuto.
                        $semMinutoDisponiveis=count(array_filter($p['minutos'][$field],fn($m)=>$m===null));
                        foreach($postedMinutes as $index=>$minute){
                            if($minute===''||$minute===null){
                                if($semMinutoDisponiveis<=0)throw new InvalidArgumentException('Informe o minuto de cada novo gol e assistência.');
                                $semMinutoDisponiveis--;
                                $minutes[]=null;
                            }else{
                                $minutes[]=inteiroIntervalo($minute,0,150,'Minuto');
                            }
                        }
                    }
                    $values[$key]['minutos'][$field]=$minutes;
                }else{
                    $values[$key]['minutos'][$field]=$p['minutos'][$field];
                }
            }
        }
        $scores=[(int)$j['time_casa_id']=>(int)$j['gols_casa'],(int)$j['time_fora_id']=>(int)$j['gols_fora']];
        if($j['status']==='em_andamento') {
            $old=sumulaGolsPorTime($model);
            foreach($scores as $team=>$score){$opponent=$team===(int)$j['time_casa_id']?(int)$j['time_fora_id']:(int)$j['time_casa_id'];
                $scores[$team]=max(0,$score-$old[$team])+$totals[$team]['pro']+$totals[$opponent]['contra'];
                if($scores[$team]>99)throw new InvalidArgumentException('O placar máximo é 99 gols por equipe.');
            }
        }
        foreach([[(int)$j['time_casa_id'],(int)$j['time_fora_id'],(int)$j['gols_casa'],$j['casa']],[(int)$j['time_fora_id'],(int)$j['time_casa_id'],(int)$j['gols_fora'],$j['fora']]] as [$time,$opponent,$score,$name]){
            $score=$scores[$time];
            if($totals[$time]['pro']+$totals[$opponent]['contra']>$score)throw new InvalidArgumentException($name.': os gols registrados ultrapassam o placar de '.$score.'. Confira os números ou corrija o resultado do jogo.');
            if($totals[$time]['assistencias']>max(0,$score-$totals[$opponent]['contra']-$totals[$time]['parada']))throw new InvalidArgumentException($name.': há mais assistências que gols possíveis. Gols de pênalti, de falta e gols contra não recebem assistência.');
        }
        if($j['status']==='em_andamento') {
            $finish=($post['encerrar']??'')==='1';
            $pdo->prepare('UPDATE jogos SET gols_casa=?,gols_fora=?,status=?,fim_em=IF(?=1,NOW(),fim_em) WHERE id=?')->execute([$scores[(int)$j['time_casa_id']],$scores[(int)$j['time_fora_id']],$finish?'finalizado':'em_andamento',$finish?1:0,$id]);
            if($finish)recalcularClassificacao($pdo);
        }
        // Mantém os registros existentes quando nem a quantidade nem os minutos mudaram.
        foreach($model['jogadores'] as $key=>$p){
            foreach(['normal','penalti','falta','contra'] as $type){
                $v=$values[$key][$type];if($v===$p[$type]&&$values[$key]['minutos'][$type]===$p['minutos'][$type])continue;
                $pdo->prepare('DELETE FROM artilheiros WHERE jogo_id=? AND time_id=? AND jogador_id=? AND tipo=?')->execute([$id,$p['time_id'],$p['jogador_id'],$type]);
                for($i=0;$i<$v;$i++)$pdo->prepare('INSERT INTO artilheiros(jogo_id,time_id,jogador_id,tipo,gols,minuto) VALUES (?,?,?,?,1,?)')->execute([$id,$p['time_id'],$p['jogador_id'],$type,$values[$key]['minutos'][$type][$i]??null]);
            }
            $v=$values[$key]['assistencias'];if($v!==$p['assistencias']||$values[$key]['minutos']['assistencias']!==$p['minutos']['assistencias']){
                $pdo->prepare('DELETE FROM assistencias WHERE jogo_id=? AND time_id=? AND jogador_id=?')->execute([$id,$p['time_id'],$p['jogador_id']]);
                for($i=0;$i<$v;$i++)$pdo->prepare('INSERT INTO assistencias(jogo_id,time_id,jogador_id,quantidade,minuto) VALUES (?,?,?,1,?)')->execute([$id,$p['time_id'],$p['jogador_id'],$values[$key]['minutos']['assistencias'][$i]??null]);
            }
        }
    });
}

function sumulaGolsPorTime(array $model):array {
    $j=$model['jogo'];$totals=[(int)$j['time_casa_id']=>0,(int)$j['time_fora_id']=>0];
    foreach($model['jogadores'] as $p){$t=$p['time_id'];$opponent=$t===(int)$j['time_casa_id']?(int)$j['time_fora_id']:(int)$j['time_casa_id'];$totals[$t]+=$p['normal']+$p['penalti']+$p['falta'];$totals[$opponent]+=$p['contra'];}return $totals;
}
function sumulaIniciar(PDO $pdo,int $id,string $version):void {
 executarTransacao($pdo,function()use($pdo,$id,$version){
    $st=$pdo->prepare('SELECT id FROM jogos WHERE id=? FOR UPDATE');$st->execute([$id]);$m=sumulaCarregar($pdo,$id);
    if($m['jogo']['status']!=='agendado'||!hash_equals($m['versao'],$version))throw new InvalidArgumentException('O jogo foi alterado. Recarregue a página antes de iniciar.');
    foreach($m['jogadores'] as $p)if($p['normal']+$p['penalti']+$p['falta']+$p['contra']+$p['assistencias']>0)throw new InvalidArgumentException('Este jogo agendado tem registros antigos. Confira-os antes de iniciar.');
    $pdo->prepare("UPDATE jogos SET status='em_andamento',gols_casa=0,gols_fora=0,inicio_em=NOW(),fim_em=NULL,intervalo_em=NULL,segundo_tempo_em=NULL WHERE id=?")->execute([$id]);
 });
}

/**
 * Minuto em que um gol registrado AGORA entra na súmula, pelo relógio da partida.
 * Segue a contagem do futebol: com 24min10s de jogo o gol é do 25′.
 * No intervalo (ou depois do apito final dele), vale o minuto em que o 1º tempo acabou.
 */
function sumulaMinutoDoGol(array $jogo, ?int $agora = null): ?int
{
    $r = relogioPartida($jogo, $agora);
    if (!$r) return null;
    if ($r['fase'] === 'intervalo') return max(1, min(150, (int) $r['minuto_intervalo']));
    return max(1, min(150, $r['minuto'] + 1));
}

/* =====================================================================
   INTERVALO
   O relógio para no intervalo e volta a contar no 2º tempo, de onde parou.
   ===================================================================== */

/** Começa o intervalo (só no 1º tempo de uma partida em andamento). */
function sumulaIniciarIntervalo(PDO $pdo, int $id, string $versao): void
{
    executarTransacao($pdo, function () use ($pdo, $id, $versao) {
        $pdo->prepare('SELECT id FROM jogos WHERE id=? FOR UPDATE')->execute([$id]);
        $m = sumulaCarregar($pdo, $id); $j = $m['jogo'];
        if ($j['status'] !== 'em_andamento') throw new InvalidArgumentException('Só é possível iniciar o intervalo de uma partida em andamento.');
        if (!hash_equals($m['versao'], $versao)) throw new InvalidArgumentException('A partida mudou em outra aba ou aparelho. Confira o placar e tente de novo.');
        if (!empty($j['intervalo_em'])) throw new InvalidArgumentException('O intervalo desta partida já foi iniciado.');
        $pdo->prepare('UPDATE jogos SET intervalo_em=NOW(), segundo_tempo_em=NULL WHERE id=?')->execute([$id]);
    });
}

/** Termina o intervalo e começa o 2º tempo. */
function sumulaIniciarSegundoTempo(PDO $pdo, int $id, string $versao): void
{
    executarTransacao($pdo, function () use ($pdo, $id, $versao) {
        $pdo->prepare('SELECT id FROM jogos WHERE id=? FOR UPDATE')->execute([$id]);
        $m = sumulaCarregar($pdo, $id); $j = $m['jogo'];
        if ($j['status'] !== 'em_andamento' || empty($j['intervalo_em']) || !empty($j['segundo_tempo_em'])) throw new InvalidArgumentException('O 2º tempo só pode começar depois do intervalo.');
        if (!hash_equals($m['versao'], $versao)) throw new InvalidArgumentException('A partida mudou em outra aba ou aparelho. Confira o placar e tente de novo.');
        $pdo->prepare('UPDATE jogos SET segundo_tempo_em=GREATEST(NOW(), intervalo_em) WHERE id=?')->execute([$id]);
    });
}


/* =====================================================================
   LANÇAMENTO LANCE A LANCE
   Atalhos para registrar ou desfazer UM gol por vez. Tudo passa por
   sumulaSalvar(), então placar, validações e versão continuam iguais.
   ===================================================================== */

/** Monta o formulário completo com os números atuais (ponto de partida para um lance). */
function sumulaPostBase(array $model): array
{
    $post = ['versao' => $model['versao'], 'jogadores' => [], 'eventos' => []];
    foreach ($model['jogadores'] as $key => $p) {
        foreach (['normal','penalti','falta','contra','assistencias'] as $f) {
            $post['jogadores'][$key][$f] = (string) $p[$f];
            $post['eventos'][$key][$f] = array_map(fn($m) => $m === null ? '' : (string) $m, $p['minutos'][$f]);
        }
    }
    return $post;
}

/**
 * Registra um gol.
 * $timeGol = time que ganha o gol no placar. Em gol contra, o autor é do time adversário.
 */
function sumulaAdicionarGol(PDO $pdo, int $id, string $versao, int $timeGol, string $autor, string $tipo, $minuto, string $assistente = ''): array
{
    if (!in_array($tipo, ['normal','penalti','falta','contra'], true)) throw new InvalidArgumentException('Escolha como foi o gol.');
    $model = sumulaCarregar($pdo, $id);
    $j = $model['jogo'];
    if (!hash_equals($model['versao'], $versao)) throw new InvalidArgumentException('A partida mudou em outra aba ou aparelho. A página foi atualizada; registre o gol novamente.');
    if (!in_array($j['status'], ['em_andamento','finalizado'], true)) throw new InvalidArgumentException('Inicie a partida antes de registrar gols.');
    $casa = (int) $j['time_casa_id']; $fora = (int) $j['time_fora_id'];
    if (!in_array($timeGol, [$casa, $fora], true)) throw new InvalidArgumentException('Time inválido.');
    $adversario = $timeGol === $casa ? $fora : $casa;
    if (!isset($model['jogadores'][$autor])) throw new InvalidArgumentException('Escolha quem marcou o gol.');
    $timeAutor = (int) $model['jogadores'][$autor]['time_id'];
    if ($tipo === 'contra' && $timeAutor !== $adversario) throw new InvalidArgumentException('No gol contra, escolha o jogador do time adversário que marcou contra.');
    if ($tipo !== 'contra' && $timeAutor !== $timeGol) throw new InvalidArgumentException('Escolha um jogador do time que fez o gol.');
    // Partida ao vivo sem minuto informado: usa o minuto do relógio da partida
    if (($minuto === null || $minuto === '') && $j['status'] === 'em_andamento') $minuto = sumulaMinutoDoGol($j);
    $minuto = inteiroIntervalo((string) $minuto, 0, 150, 'Minuto');

    $post = sumulaPostBase($model);
    $post['jogadores'][$autor][$tipo] = (string) ((int) $post['jogadores'][$autor][$tipo] + 1);
    $post['eventos'][$autor][$tipo][] = (string) $minuto;
    $nomeAssistente = null;
    if ($assistente !== '') {
        if ($tipo !== 'normal') throw new InvalidArgumentException(['penalti' => 'Gol de pênalti', 'falta' => 'Gol de falta', 'contra' => 'Gol contra'][$tipo] . ' não tem assistência.');
        if (!isset($model['jogadores'][$assistente]) || (int) $model['jogadores'][$assistente]['time_id'] !== $timeGol) throw new InvalidArgumentException('A assistência precisa ser de um jogador do mesmo time.');
        if ($assistente === $autor) throw new InvalidArgumentException('O autor do gol não pode dar a assistência para ele mesmo.');
        $post['jogadores'][$assistente]['assistencias'] = (string) ((int) $post['jogadores'][$assistente]['assistencias'] + 1);
        $post['eventos'][$assistente]['assistencias'][] = (string) $minuto;
        $nomeAssistente = $model['jogadores'][$assistente]['nome'];
    }
    sumulaSalvar($pdo, $id, $post);
    return ['autor' => $model['jogadores'][$autor]['nome'], 'assistente' => $nomeAssistente, 'minuto' => $minuto];
}

/**
 * Lista os gols da partida em ordem de minuto, já ligando cada gol à assistência
 * do mesmo time no mesmo minuto (quando houver).
 */
function sumulaLances(array $model): array
{
    $j = $model['jogo']; $casa = (int) $j['time_casa_id']; $fora = (int) $j['time_fora_id'];
    $gols = []; $assists = [];
    foreach ($model['jogadores'] as $key => $p) {
        foreach (['normal','penalti','falta','contra'] as $tipo) {
            for ($i = 0; $i < $p[$tipo]; $i++) {
                $timeGol = $tipo === 'contra' ? ($p['time_id'] === $casa ? $fora : $casa) : $p['time_id'];
                $gols[] = ['key' => $key, 'tipo' => $tipo, 'indice' => $i, 'minuto' => $p['minutos'][$tipo][$i] ?? null,
                    'nome' => $p['nome'], 'numero' => $p['numero'], 'time_autor' => $p['time_id'], 'time_gol' => $timeGol, 'assistencia' => null];
            }
        }
        for ($i = 0; $i < $p['assistencias']; $i++) {
            $assists[] = ['key' => $key, 'indice' => $i, 'minuto' => $p['minutos']['assistencias'][$i] ?? null, 'nome' => $p['nome'], 'time' => $p['time_id'], 'usada' => false];
        }
    }
    usort($gols, fn($a, $b) => [($a['minuto'] === null ? 999 : $a['minuto']), $a['nome']] <=> [($b['minuto'] === null ? 999 : $b['minuto']), $b['nome']]);
    foreach ($gols as &$g) {
        if ($g['tipo'] !== 'normal') continue; // pênalti, falta e gol contra não têm assistência
        foreach ($assists as &$a) {
            if (!$a['usada'] && $a['time'] === $g['time_gol'] && $a['minuto'] === $g['minuto'] && $a['key'] !== $g['key']) {
                $a['usada'] = true; $g['assistencia'] = $a; break;
            }
        }
        unset($a);
    }
    unset($g);
    $soltas = array_values(array_filter($assists, fn($a) => !$a['usada']));
    return ['gols' => $gols, 'assistencias_soltas' => $soltas];
}

/** Desfaz um gol (e a assistência ligada a ele). $lance = "key|tipo|indice". */
function sumulaRemoverGol(PDO $pdo, int $id, string $versao, string $lance): void
{
    $model = sumulaCarregar($pdo, $id);
    if (!hash_equals($model['versao'], $versao)) throw new InvalidArgumentException('A partida mudou em outra aba ou aparelho. Confira a lista atualizada antes de excluir.');
    $alvo = null;
    foreach (sumulaLances($model)['gols'] as $g) {
        if ($g['key'] . '|' . $g['tipo'] . '|' . $g['indice'] === $lance) { $alvo = $g; break; }
    }
    if (!$alvo) throw new InvalidArgumentException('Este gol não foi encontrado. A lista foi atualizada.');
    $post = sumulaPostBase($model);
    $post['jogadores'][$alvo['key']][$alvo['tipo']] = (string) ((int) $post['jogadores'][$alvo['key']][$alvo['tipo']] - 1);
    array_splice($post['eventos'][$alvo['key']][$alvo['tipo']], $alvo['indice'], 1);
    if ($alvo['assistencia']) {
        $a = $alvo['assistencia'];
        $post['jogadores'][$a['key']]['assistencias'] = (string) ((int) $post['jogadores'][$a['key']]['assistencias'] - 1);
        array_splice($post['eventos'][$a['key']]['assistencias'], $a['indice'], 1);
    }
    sumulaSalvar($pdo, $id, $post);
}

/** Encerra a partida mantendo os números atuais. */
function sumulaEncerrar(PDO $pdo, int $id, string $versao): void
{
    $model = sumulaCarregar($pdo, $id);
    if ($model['jogo']['status'] !== 'em_andamento') throw new InvalidArgumentException('Só é possível encerrar uma partida em andamento.');
    if (!hash_equals($model['versao'], $versao)) throw new InvalidArgumentException('A partida mudou em outra aba ou aparelho. Confira o placar antes de encerrar.');
    $post = sumulaPostBase($model);
    $post['encerrar'] = '1';
    sumulaSalvar($pdo, $id, $post);
}
