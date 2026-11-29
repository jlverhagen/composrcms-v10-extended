<?php
if (PHP_SAPI !== 'cli' || !isset($argv[1])) { exit(2); }
error_reporting(E_ALL);
set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
class ProbeDone extends Exception {}
function require_code($s){}
function require_lang($s){}
function post_param_integer($n,$d=null){return isset($GLOBALS['post'][$n])?intval($GLOBALS['post'][$n]):$d;}
function post_param_string($n,$d=null){return $GLOBALS['post'][$n]??$d;}
function get_member(){return $GLOBALS['viewer'] ?? 6;}
function has_zone_access($m,$z){return $GLOBALS['admin'] ?? false;}
function prepare_for_known_ajax_response(){}
function get_charset(){return 'utf-8';}
function get_table_prefix(){return 'fixture_';}
function get_activity_querying_sql($viewer,$mode,$ids){return array($mode!=='none','1=1');}
function cms_safe_exit_flow(){throw new ProbeDone();}
$GLOBALS['FORUM_DRIVER']=new class{function get_guest_id(){return 1;}};
$GLOBALS['SITE_DB']=new class{
 public $queries=array(); public $owner=6; public $deleted=array();
 function query_select_value_if_there($t,$f,$w){return $this->owner;}
 function query_delete($t,$w,$x,$limit){$this->deleted[]=$w;}
 function query($s,$max){$this->queries[]=$s;return array();}
};
require $argv[1];
$cases=array(array(null,-1),array('',-1),array('-1',-1),array('0',0),array('17',17),array(' 8 ',8),array('invalid-cursor',0));
foreach($cases as $case){
 $GLOBALS['post']=array('mode'=>'all');if($case[0]!==null)$GLOBALS['post']['last_id']=$case[0];
 $GLOBALS['SITE_DB']->queries=array();
 ob_start();try{activities_ajax_update_list_handler();}catch(ProbeDone $e){}$xml=ob_get_clean();
 $query=$GLOBALS['SITE_DB']->queries[0];
 if(strpos($query,' AND id>'.strval($case[1]).')')===false)throw new RuntimeException('Cursor not normalized: '.json_encode($case[0]));
 $dom=new DOMDocument();if(!$dom->loadXML($xml,LIBXML_NONET)||$dom->getElementsByTagName('success')->item(0)->textContent!=='2')throw new RuntimeException('Invalid no-new XML');
}
$GLOBALS['post']=array('mode'=>'none');$GLOBALS['SITE_DB']->queries=array();
ob_start();try{activities_ajax_update_list_handler();}catch(ProbeDone $e){}$xml=ob_get_clean();
if(count($GLOBALS['SITE_DB']->queries)!==0||strpos($xml,'NU - No feeds to select from.')===false)throw new RuntimeException('No-selection path');
$removals=array(array(6,6,false,'1',true),array(6,7,false,'0',false),array(6,7,true,'1',true),array(1,6,false,'0',false),array(6,null,false,'0',false));
foreach($removals as $case){
 $GLOBALS['viewer']=$case[0];$GLOBALS['SITE_DB']->owner=$case[1];$GLOBALS['admin']=$case[2];$GLOBALS['SITE_DB']->deleted=array();$GLOBALS['post']=array('removal_id'=>'99');
 ob_start();try{activities_ajax_removal_handler();}catch(ProbeDone $e){}$xml=ob_get_clean();
 $dom=new DOMDocument();if(!$dom->loadXML($xml,LIBXML_NONET)||$dom->getElementsByTagName('success')->item(0)->textContent!==$case[3])throw new RuntimeException('Removal XML result');
 if((count($GLOBALS['SITE_DB']->deleted)===1)!==$case[4])throw new RuntimeException('Removal authorization');
}
echo json_encode(array('php'=>PHP_VERSION,'status'=>'pass','cursor_cases'=>7,'removal_cases'=>5,'no_selection'=>true))."\n";
