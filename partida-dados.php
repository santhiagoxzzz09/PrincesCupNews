<?php
require_once 'includes/db.php';require_once 'includes/functions.php';require_once 'includes/icones-esporte.php';require_once 'includes/auth.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);header('Allow: GET');echo json_encode(['erro'=>'Método inválido']);exit;}
if(!isPortalAuthenticated()){$retorno='jogo.php?id='.max(0,(int)($_GET['id']??0));http_response_code(401);echo json_encode(['erro'=>'Acesso restrito','login'=>url('login.php?acesso=restrito&retorno='.rawurlencode($retorno))],JSON_UNESCAPED_UNICODE);exit;}
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
try{
 $pdo=getDB();$pdo->beginTransaction();$id=max(0,(int)($_GET['id']??0));
 $st=$pdo->prepare('SELECT j.*,tc.nome casa,tc.sigla sigla_casa,tc.escudo esc_casa,tf.nome fora,tf.sigla sigla_fora,tf.escudo esc_fora FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id WHERE j.id=?');$st->execute([$id]);$jogo=$st->fetch();
 if(!$jogo){$pdo->rollBack();http_response_code(404);echo json_encode(['erro'=>'Partida não encontrada']);exit;}
 $statusNome=['agendado'=>'Agendado','em_andamento'=>'Em andamento','finalizado'=>'Finalizado','adiado'=>'Adiado','cancelado'=>'Cancelado'][$jogo['status']];$temPlacar=in_array($jogo['status'],['em_andamento','finalizado'],true);$grupos=['gols'=>[],'assistencias'=>[],'cartoes'=>[]];
 if($temPlacar)foreach(['gols'=>'artilheiros','assistencias'=>'assistencias','cartoes'=>'cartoes'] as $chave=>$table){$st=$pdo->prepare("SELECT e.*,p.nome,p.apelido,t.nome equipe FROM $table e JOIN jogadores p ON p.id=e.jogador_id JOIN times t ON t.id=e.time_id WHERE e.jogo_id=? ORDER BY (e.minuto IS NULL),e.minuto,e.id");$st->execute([$id]);$grupos[$chave]=$st->fetchAll();}
 $pdo->commit();ob_start();require 'includes/partida-painel.php';$html=ob_get_clean();echo json_encode(['versao'=>hash('sha256',$html),'html'=>$html],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();error_log($e->getMessage());http_response_code(503);echo json_encode(['erro'=>'Atualização indisponível']);}
