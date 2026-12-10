<?php
/** Actual Core hook with named tree/DB/access/XML fixture services; no native CMS acceptance. */
if (PHP_SAPI !== 'cli') { exit(2); }
$source=$argv[1]??dirname(__DIR__,3).'/sources/hooks/systems/ajax_tree/choose_forum.php';
$checks=0;$cases=0;$failures=array();
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
function ck($ok,$name){global $checks;++$checks;if(!$ok)throw new RuntimeException($name);}
function require_code($name){if(!in_array($name,array('cns_forums','cns_forums2'),true))throw new RuntimeException('Unexpected dependency');}
function cns_get_forum_tree(...$args){return $args[5]?array($GLOBALS['owned_tree'],''):$GLOBALS['owned_tree'];}
function has_actual_page_access(...$args){return true;}
function get_value(...$args){return '0';}
function collapse_2d_complexity($key,$value,$rows){$out=array();foreach($rows as$row)$out[$row[$key]]=$row[$value];return $out;}
function xmlentities($s){return htmlspecialchars($s,ENT_QUOTES|ENT_XML1,'UTF-8');}
function cns_may_post_topic($id){return true;}
class OwnedForumDb{public $rows=array();public function query_select($table,$fields){if($table!=='f_forum_groupings'||$fields!==array('id','c_title'))throw new RuntimeException('Unexpected SQL request');return $this->rows;}}
$GLOBALS['FORUM_DB']=new OwnedForumDb();require $source;$hook=new Hook_choose_forum();
foreach(array(false,true)as$emptyKey)foreach(array(false,true)as$compound)foreach(array(null,'',0,'0',1,'1',999)as$group){
 ++$cases;$label=json_encode(array('empty_key'=>$emptyKey,'compound'=>$compound,'group'=>$group));
 try{
  $rows=array(array('id'=>0,'c_title'=>'Zero & group'),array('id'=>1,'c_title'=>'One <group>'));
  if($emptyKey)$rows[]=array('id'=>'','c_title'=>'Empty "group"');$GLOBALS['FORUM_DB']->rows=$rows;
  $GLOBALS['owned_tree']=array(array('id'=>91,'compound_list'=>'91,92','title'=>'Owned <forum>','group'=>$group,'child_count'=>0));
  $xml=$hook->run(null,array('compound_list'=>$compound,'levels_to_expand'=>0,'addable_filter'=>false));
  $want=$group===null||$group===''?($emptyKey?'Empty "group"':''):(strval($group)==='0'?'Zero & group':(strval($group)==='1'?'One <group>':''));
  ck(strpos($xml,'description="'.xmlentities($want).'"')!==false,'description preserves null/empty/zero/existing/missing semantics');
  ck(strpos($xml,'id="'.($compound?'91,92':'91').'" title="Owned &lt;forum&gt;"')!==false,'actual encoded node output');
  ck(strpos($xml,'has_children="false" selectable="true"')!==false,'node flags');
  ck(substr($xml,-9)==='</result>','complete XML result');
 }catch(Throwable $e){$failures[]=array('case'=>$label,'error'=>get_class($e),'message'=>$e->getMessage());}
}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'cases'=>$cases,'failures'=>$failures,'source_sha256'=>hash_file('sha256',$source),'scope'=>'Actual full Core choose_forum hook; named in-memory forum tree/SQL/access/XML services. No native CMS/MySQL/FPM/browser acceptance.'))."\n";
exit(count($failures)?1:0);
