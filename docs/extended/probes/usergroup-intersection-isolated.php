<?php
namespace W15Intersection;
/** Native developer example and exact Core group bodies; owned SQLite only. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1];$mode=$argv[2];$checks=0;$cases=0;$failures=array();$observations=array();$current=-1;
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new \ErrorException($s,0,$n,$f,$l);}return false;});
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new \RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];try{$f();}catch(\Throwable $e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
function source($p){$s=file_get_contents($p);eval('namespace '.__NAMESPACE__.';'.substr($s,strpos($s,'<?php')+5));}
function core_function($path,$name){$ts=token_get_all(file_get_contents($path));for($i=0;$i<count($ts);$i++){if(!is_array($ts[$i])||$ts[$i][0]!==T_FUNCTION){continue;}$j=$i+1;while(is_array($ts[$j])&&$ts[$j][0]===T_WHITESPACE){$j++;}if(!is_array($ts[$j])||$ts[$j][1]!==$name){continue;}$c='';$d=0;$opened=false;for($j=$i;$j<count($ts);$j++){$t=$ts[$j];$c.=is_array($t)?$t[1]:$t;if($t==='{'){$d++;$opened=true;}if($t==='}'){$d--;if($opened&&$d===0){eval('namespace '.__NAMESPACE__.';'.$c);return;}}}}throw new \RuntimeException('missing Core helper');}


function cms_version_number(){return 10.0;}function require_code(...$a){}
function get_member(){return $GLOBALS['current'];}function is_guest($id){return $id===0;}
function db_get_first_id(){return 1;}function cns_is_ldap_member($id){return false;}
function find_all_hooks(...$a){return array('usergroup_intersection'=>'sources_custom');}
function object_factory($s){return new ConfiguredHook();}
class DatabaseFixture{
 public $db;public $calls=array();public $prefix;
 function __construct($prefix){$this->prefix=$prefix;$this->db=new \PDO('sqlite::memory:');$this->db->setAttribute(\PDO::ATTR_ERRMODE,\PDO::ERRMODE_EXCEPTION);
 foreach(array('f_groups(id INTEGER,g_hidden INTEGER,g_order INTEGER)', 'f_members(id INTEGER,m_username TEXT,m_primary_group INTEGER,m_on_probation_until INTEGER)', 'f_group_members(gm_group_id INTEGER,gm_member_id INTEGER,gm_validated INTEGER)')as$s){$this->db->exec('CREATE TABLE '.$prefix.$s);}
 foreach(array(1,3,5,7,8,11)as$id){$this->db->exec('INSERT INTO '.$prefix.'f_groups VALUES('.$id.',0,'.$id.')');}
 }
 function get_table_prefix(){return $this->prefix;}
 function query($sql,$max=null,$start=0){$this->calls[]=$sql;if($max!==null||$start){$sql.=' LIMIT '.($max===null?'-1':strval($max)).' OFFSET '.strval($start);}$q=$this->db->query($sql);return $q->fetchAll(\PDO::FETCH_ASSOC);}
 function query_value_if_there($sql){$r=$this->query($sql);return $r?array_values($r[0])[0]:null;}
 function query_select($t,$cols,$where=array(),$extra='',$max=null,$start=0){$sql='SELECT '.implode(',',$cols).' FROM '.$this->prefix.$t;$parts=array();foreach($where as$k=>$v){$parts[]=$k.'='.$this->db->quote(strval($v));}if($parts){$sql.=' WHERE '.implode(' AND ',$parts);}return $this->query($sql.' '.$extra,$max,$start);}
 function query_select_value($t,$col,$where){$r=$this->query_select($t,array($col),$where);return array_values($r[0])[0];}
 function query_select_value_if_there($t,$col,$where){$r=$this->query_select($t,array($col),$where);return $r?array_values($r[0])[0]:null;}
}
class ForumFixture{
 function get_member_row_field($id,$f){return $GLOBALS['FORUM_DB']->query_select_value_if_there('f_members',$f,array('id'=>$id));}
}
source($root.'/sources_custom/hooks/systems/cns_implicit_usergroups/usergroup_intersection.php');source($root.'/sources_custom/hooks/systems/addon_registry/usergroup_intersection.php');
core_function($root.'/sources/global3.php','list_to_map');core_function($root.'/sources/cns_groups.php','cns_get_members_groups');core_function($root.'/sources/cns_groups2.php','cns_get_group_members_raw');core_function($root.'/sources/cns_groups2.php','cns_get_group_members_raw_count');
class ConfiguredHook extends Hook_implicit_usergroups_usergroup_intersection{
 public function get_intersected_group_ids(){switch($GLOBALS['mode']){case 'empty':return array();case 'single':return array(5);case 'duplicate':return array(5,5);default:return parent::get_intersected_group_ids();}}
 public function predicate(){return $this->_where();}
}
$db=new DatabaseFixture($mode==='prefix'?'fixture_':'');$GLOBALS['FORUM_DB']=$db;$GLOBALS['FORUM_DRIVER']=new ForumFixture();$GLOBALS['CNS_DRIVER']=$GLOBALS['FORUM_DRIVER'];$GLOBALS['LDAP_CONNECTION']=null;$GLOBALS['PROBATION_GROUP_CACHE']=false;$GLOBALS['IS_VIA_BACKDOOR']=false;$GLOBALS['GROUP_MEMBERS_CACHE']=array();
$h=new ConfiguredHook();$specs=array();$expected=array();$id=2;
foreach(array(3,5,7,8)as$primary){for($mask=0;$mask<8;$mask++){$groups=array($primary);$q=$db->db->prepare('INSERT INTO '.$db->prefix.'f_members VALUES(?,?,?,0)');$q->execute(array($id,'Fixture '.$id,$primary));foreach(array(5,7,8)as$i=>$g){$valid=($mask&(1<<$i))?1:0;$db->db->exec('INSERT INTO '.$db->prefix.'f_group_members VALUES('.$g.','.$id.','.$valid.')');if($valid){$groups[]=$g;}}
 // Duplicate secondary rows should not alter an EXISTS intersection or Core membership map.
 if($mask===7){$db->db->exec('INSERT INTO '.$db->prefix.'f_group_members VALUES(5,'.$id.',1)');}
 $yes=true;foreach($h->get_intersected_group_ids()as$g){$yes=$yes&&in_array($g,$groups,true);}if($yes){$expected[]=$id;}$specs[]=array($id,$yes);$id++;}}
tc('registry and default mapping',function()use($root,$h){$r=new Hook_addon_registry_usergroup_intersection();ck($h->get_bound_group_ids()===array(11),'existing target');ck((new Hook_implicit_usergroups_usergroup_intersection())->get_intersected_group_ids()===array(5,7,8),'existing source groups');ck($r->get_dependencies()['requires']===array('Conversr'),'dependency');ck(strpos($r->get_description(),'Example')!==false,'developer example');foreach($r->get_file_list()as$p){ck(is_file($root.'/'.$p),'payload exists');}});
if($mode==='empty'){
 tc('empty current-member diagnostic',function()use($h){$GLOBALS['current']=2;ck($h->is_member_within(2,11)===true,'empty current input vacuously true, policy #237');});
 foreach(array('list','count','other')as$method){tc('empty SQL diagnostic '.$method,function()use($h,$method){$GLOBALS['current']=-1;$caught=false;try{if($method==='list'){$h->get_member_list(11);}elseif($method==='count'){$h->get_member_list_count(11);}else{$h->is_member_within(2,11);}}catch(\PDOException$e){$caught=true;$GLOBALS['observations'][]=array('case'=>'empty '.$method,'native_error'=>$e->getMessage());}ck($caught,'empty configured input yields invalid SQL, not compatibility acceptance #237');});}
}else{
 foreach($specs as$s){list($member,$yes)=$s;
 tc('current '.$member,function()use($h,$member,$yes){$GLOBALS['current']=$member;$GLOBALS['GROUP_MEMBERS_CACHE']=array();$exclusive=false;ck($h->is_member_within($member,11,$exclusive)===$yes,'actual Core conventional groups');ck($exclusive===false,'exclusive unchanged');});
 tc('other '.$member,function()use($h,$member,$yes){$GLOBALS['current']=-1;$exclusive=null;ck($h->is_member_within($member,11,$exclusive)===$yes,'actual SQL EXISTS predicate');ck($exclusive===null,'exclusive unset');});
 tc('Core groups '.$member,function()use($member,$yes){$GLOBALS['current']=$member;$GLOBALS['GROUP_MEMBERS_CACHE']=array();$v=cns_get_members_groups($member,false,false,true);ck(isset($v[11])===$yes,'implicit group assembled without recursive hook');$v=cns_get_members_groups($member,false,false,false);ck(!isset($v[11]),'implicit opt-out');});
 }
 tc('SQL list/count',function()use($h,$expected){$v=$h->get_member_list(11);ck(array_keys($v)===$expected,'Core list_to_map native rows');ck($h->get_member_list_count(11)===count($expected),'native COUNT');foreach($v as$k=>$row){ck($row['id']===$k,'mapped row IDs');}});
 foreach(array(array(null,0),array(0,0),array(2,0),array(2,1),array(null,2),array(2,100))as$pg){tc('native paging '.json_encode($pg),function()use($h,$expected,$pg){ck(array_keys($h->get_member_list(11,$pg[0],$pg[1]))===array_slice($expected,$pg[1],$pg[0]),'native SQLite LIMIT/OFFSET on fixture insertion order, no production ordering guarantee');});}
 foreach(array(false,true)as$detailed){tc('Core list '.json_encode($detailed),function()use($expected,$detailed){$v=cns_get_group_members_raw(11,false,$detailed,true);ck(count($v)===count($expected),'Core implicit list count');$ids=$detailed?array_column($v,'gm_member_id'):$v;ck($ids===$expected,'Core result IDs');if($detailed){foreach($v as$r){ck($r['implicit']===true,'implicit marker');}}});}
 tc('Core count',function()use($expected){ck(cns_get_group_members_raw_count(11,false,false,true)===count($expected),'Core implicit count');});
 tc('absent other member',function()use($h){$GLOBALS['current']=-1;ck($h->is_member_within(999,11)===false,'missing member');});
 tc('guest Core groups',function(){ck(cns_get_members_groups(0,false,false,true)===array(1=>true),'guest bypass');});
}
echo json_encode(array('php'=>PHP_VERSION,'scenario'=>$mode,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'diagnostic_observations'=>$observations,'matching_fixture_members'=>count($expected),'database_select_calls'=>count($db->calls),'limits'=>'Actual unmodified developer hook/registry and extracted Core list_to_map/group helper bodies; native PDO SQLite with owned synthetic primary/validated and unvalidated/duplicate secondary rows. Named DB adapter/forum/current-member/loader services; LDAP and probation disabled, group caches reset. No production SQL/MySQL/CMS/bootstrap/install/FPM/browser/accounts/groups/profile writes/authorization/security or lifecycle acceptance. Hardcoded IDs, empty-input and probation path policies remain #237.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
