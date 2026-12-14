<?php
if(PHP_SAPI!=='fpm-fcgi'||get_db_site()!=='w15tester'||!addon_installed('tester')||get_option('site_closed')!=='1')exit('clone only');
require_once __DIR__.'/site/site/pages/modules_custom/tester.php';
$db=$GLOBALS['SITE_DB'];
$GLOBALS['MEMBER_CACHED']=2;
if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))exit('admin fixture unavailable');
$step=$_SERVER['W15_STEP'];
$types=['create'=>'_add','append'=>'_add_test','fail'=>'_go','pass'=>'_go','update'=>'__edit','remove'=>'__edit','missing'=>'report','filtered'=>'go'];
$tag='W15Tester'.PHP_MINOR_VERSION;
$sections=$db->query_select('test_sections',['id'],['s_section'=>$tag]);
$sid=$sections?$sections[0]['id']:0;
$rows=$db->query_select('tests',['*'],['t_section'=>$sid],'ORDER BY id');
$tid=$rows?$rows[0]['id']:0;
$_GET=['page'=>'tester','type'=>$types[$step]??$step,'id'=>(string)($step==='missing'?2147483601:($step==='report'?$tid:$sid)),'show_for_all'=>'1','show_successful'=>$step==='filtered'?'0':'1'];
$_POST=[];
$base=['section'=>$tag,'notes'=>'Fixture notes','assigned_to'=>'2'];
$fields=function($p,$label){
 return [$p.'test'=>$label,$p.'assigned_to'=>'2',$p.'enabled'=>'1',$p.'inherit_section'=>'-1'];
};
if($step==='create'&&!$sid)$_POST=$base+$fields('add_1_','AlphaCheck');
if($step==='append'&&count($rows)===1)$_POST=['id'=>(string)$sid]+$fields('add_1_','BetaCheck');
if($step==='update'&&$tid)$_POST=$base+$fields('edit_'.$tid.'_','GammaCheck');
if($step==='remove'&&$sid)$_POST=['delete'=>'1'];
if(in_array($step,['pass','fail'])&&$tid)$_POST=['test_'.$tid=>$step==='pass'?'1':'2'];
if(isset($types[$step])&&!$_POST&&!in_array($step,['missing','filtered']))exit('fixture state');
if($step==='create'&&isset($_SERVER['W15_NULL'])){
 if($_SERVER['W15_NULL']==='section')$_POST['assigned_to']='-1';
 if($_SERVER['W15_NULL']==='test')$_POST['add_1_assigned_to']='-1';
}
$_REQUEST=$_GET+$_POST;
$m=new Module_tester();
set_error_handler(function($n,$msg,$file,$line){
 if(error_reporting()&$n)throw new ErrorException($msg,0,$n,$file,$line);
 return false;
});
try{
 $m->pre_run();
 if($step==='missing')throw new RuntimeException('missing row accepted');
 $screen=$m->run();
 $html=$screen->evaluate();
 $result=$db->query_select('tests',['*'],['t_section'=>$sid],'ORDER BY id');
 $ok=match($step){
 'create'=>$db->query_select_value('test_sections','COUNT(*)',['s_section'=>$tag])==1&&$db->query_select_value('tests','COUNT(*)',['t_test'=>'AlphaCheck'])==1,
 'append'=>count($result)===2&&$result[1]['t_test']==='BetaCheck',
 'update'=>$result[0]['t_test']==='GammaCheck',
 'fail','pass'=>$result[0]['t_status']===($step==='pass'?1:2),
 'go','_edit'=>str_contains($html,'AlphaCheck')&&str_contains($html,'BetaCheck'),
 'filtered'=>!str_contains($html,'AlphaCheck')&&str_contains($html,'BetaCheck'),
 'report'=>$m->test==='AlphaCheck'&&str_contains($html,'AlphaCheck'),
 'remove'=>!$result&&!$db->query_select('test_sections',['id'],['id'=>$sid]),
 'add_test'=>!is_null($db->query_select_value_if_there('test_sections','s_assigned_to',['id'=>$sid]))?strlen($html)>80:str_contains($html,'Unassigned'),
 default=>strlen($html)>80,
 };
 echo "\n".($ok?'PASS ':'FAIL ').$step.' '.strlen($html)."\n";
}catch(Throwable $e){
 echo "\nFAIL ".$step.' '.get_class($e).' '.$e->getMessage().' '.basename($e->getFile()).':'.$e->getLine()."\n";
}finally{restore_error_handler();}
