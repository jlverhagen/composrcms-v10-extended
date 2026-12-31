<?php
namespace W15FieldMatch;
/** Native hook and extracted Core group bodies; owned SQLite fixtures only. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root=$argv[1];$mode=$argv[2];$checks=0;$cases=0;$failures=array();
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new \ErrorException($s,0,$n,$f,$l);}return false;});
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new \RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];try{$f();}catch(\Throwable $e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
function source($p){$s=file_get_contents($p);eval('namespace '.__NAMESPACE__.';'.substr($s,strpos($s,'<?php')+5));}
function core_function($path,$name){$ts=token_get_all(file_get_contents($path));for($i=0;$i<count($ts);$i++){if(!is_array($ts[$i])||$ts[$i][0]!==T_FUNCTION){continue;}$j=$i+1;while(is_array($ts[$j])&&$ts[$j][0]===T_WHITESPACE){$j++;}if(!is_array($ts[$j])||$ts[$j][1]!==$name){continue;}$c='';$d=0;$opened=false;for($j=$i;$j<count($ts);$j++){$t=$ts[$j];$c.=is_array($t)?$t[1]:$t;if($t==='{'){$d++;$opened=true;}if($t==='}'){$d--;if($opened&&$d===0){eval('namespace '.__NAMESPACE__.';'.$c);return;}}}}throw new \RuntimeException('missing Core helper');}

// The hook's global function_exists guard mirrors a loaded translation service.
if ($mode !== 'early') { eval('namespace { function get_translated_text($v,$db=null){return $v;} }'); }
function get_translated_text($v,$db=null){return $v;}
function cms_version_number(){return 10.0;}
function persistent_cache_get($k){$GLOBALS['cache_reads'][]=$k;return $GLOBALS['pc'][$k]??null;}
function persistent_cache_set($k,$v){$GLOBALS['pc'][$k]=$v;}
function require_code(...$a){}function get_member(){return 2;}function is_guest($id){return $id===0;}
function db_get_first_id(){return 1;}function cns_is_ldap_member($id){return false;}
function find_all_hooks(...$a){return array('usergroup_field_match'=>'sources_custom');}
function object_factory($s){return new Hook_implicit_usergroups_usergroup_field_match();}
function get_db_type(){return 'sqlite';}
function db_string_equal_to($field,$value){return $field.'='.$GLOBALS['FORUM_DB']->db->quote($value);}
class DatabaseFixture {
 public $db;public $calls=array();
 function __construct(){ $this->db=new \PDO('sqlite::memory:');$this->db->setAttribute(\PDO::ATTR_ERRMODE,\PDO::ERRMODE_EXCEPTION);
 foreach(array('CREATE TABLE f_group_members(gm_group_id INTEGER,gm_member_id INTEGER,gm_validated INTEGER)', 'CREATE TABLE f_groups(id INTEGER,g_name TEXT,g_open_membership INTEGER)', 'CREATE TABLE f_custom_fields(id INTEGER,cf_default TEXT,cf_type TEXT)', 'CREATE TABLE f_member_custom_fields(mf_member_id INTEGER,field_1 TEXT,field_2 TEXT,field_4 TEXT)', 'CREATE TABLE f_members(id INTEGER,m_username TEXT,m_primary_group INTEGER)')as$s){$this->db->exec($s);}
 $this->db->exec("INSERT INTO f_groups VALUES(10,'Alpha',1),(11,'Beta',1),(12,'Closed',0),(13,'0',1),(14,'No match',1)");
 $this->db->exec("INSERT INTO f_custom_fields VALUES(1,'Alpha|Beta|Closed','list'),(2,'Alpha|Other','list'),(4,'0','list'),(5,'Closed','short_text')");
 $this->db->exec("INSERT INTO f_members VALUES(2,'Two',3),(3,'Three',3),(4,'Four',3)");
 $this->db->exec("INSERT INTO f_member_custom_fields VALUES(2,'Alpha','Alpha','0'),(3,'Beta','Alpha','1'),(4,'Other','Other','1'),(99,'Alpha','Other','1')"); }
 function get_table_prefix(){return '';}
 function query_select($t,$cols,$where=array(),$extra='',$max=null,$start=0){
 $this->calls[]=array($t,$cols,$where,$extra,$max,$start);
 if(strpos($t,'f_group_members m LEFT JOIN')===0){return array();}
 $sql='SELECT '.implode(',',$cols).' FROM '.$t;$params=array();$parts=array();foreach($where as$k=>$v){$parts[]=$k.'=?';$params[]=$v;}
 if($parts){$sql.=' WHERE '.implode(' AND ',$parts);}$sql.=' '.$extra;
 if($max!==null || $start){$sql.=' LIMIT '.($max===null?'-1':strval($max)).' OFFSET '.strval($start);}
 $q=$this->db->prepare($sql);$q->execute($params);return $q->fetchAll(\PDO::FETCH_ASSOC); }
 function query_select_value($t,$col,$where,$extra=''){$r=$this->query_select($t,array($col),$where,$extra);return array_values($r[0])[0];}
 function query_select_value_if_there($t,$col,$where){$r=$this->query_select($t,array($col),$where);return $r?array_values($r[0])[0]:null;}
}
class ForumFixture {
 function get_member_row($id){if($GLOBALS['mode']==='false-orphan'&&$id===99){return false;}if($GLOBALS['mode']==='empty-orphan'&&$id===99){return array();}$r=$GLOBALS['FORUM_DB']->query_select('f_members',array('*'),array('id'=>$id));return $r?$r[0]:null;}
 function get_member_row_field($id,$f){return $f==='m_primary_group'?3:0;}
}
$GLOBALS['pc']=array();$GLOBALS['cache_reads']=array();$GLOBALS['FORUM_DB']=new DatabaseFixture();$GLOBALS['FORUM_DRIVER']=new ForumFixture();$GLOBALS['CNS_DRIVER']=$GLOBALS['FORUM_DRIVER'];$GLOBALS['GROUP_MEMBERS_CACHE']=array();$GLOBALS['LDAP_CONNECTION']=null;$GLOBALS['PROBATION_GROUP_CACHE']=false;
if($mode==='null-default'){$GLOBALS['FORUM_DB']->db->exec("INSERT INTO f_custom_fields VALUES(3,NULL,'list')");}
if($mode==='empty'){$GLOBALS['FORUM_DB']->db->exec('DELETE FROM f_groups');}
if($mode==='duplicate'){$GLOBALS['FORUM_DB']->db->exec("INSERT INTO f_groups VALUES(15,'Alpha',1)");}
if($mode==='cached'){$GLOBALS['pc']['OPEN_GROUPS']=$GLOBALS['FORUM_DB']->query_select('f_groups',array('id','g_name'),array('g_open_membership'=>1));$GLOBALS['pc']['LIST_CPFS']=$GLOBALS['FORUM_DB']->query_select('f_custom_fields',array('id','cf_default'),array('cf_type'=>'list'));$GLOBALS['FORUM_DB']->db->exec('DELETE FROM f_groups');}
source($root.'/sources_custom/hooks/systems/cns_implicit_usergroups/usergroup_field_match.php');source($root.'/sources_custom/hooks/systems/addon_registry/usergroup_field_match.php');
core_function($root.'/sources/cns_groups.php','cns_invalidate_implicit_membership');core_function($root.'/sources/cns_groups.php','cns_get_members_groups');core_function($root.'/sources/cns_groups2.php','cns_get_group_members_raw');core_function($root.'/sources/cns_groups2.php','cns_get_group_members_raw_count');
$h=new Hook_implicit_usergroups_usergroup_field_match();$alpha=$mode==='duplicate'?15:10;
tc('registry',function()use($root){$r=new Hook_addon_registry_usergroup_field_match();ck(count($r->get_file_list())===2,'two payloads');foreach($r->get_file_list()as$p){ck(is_file($root.'/'.$p),'payload present');}ck($r->get_dependencies()['requires']===array(),'dependency unchanged');});
tc('bound groups',function()use($h,$mode,$alpha){ck($h->get_bound_group_ids()=== (($mode==='empty'||$mode==='early')?array():array($alpha,11,13)),'name/list/type/open-group binding including numeric zero');});
foreach(array('list','count','within')as$method){tc('unbound '.$method,function()use($h,$method){$v=$method==='list'?$h->get_member_list(999):($method==='count'?$h->get_member_list_count(999):$h->is_member_within(2,999));ck($v===($method==='list'?array():($method==='count'?0:false)),'unbound empty result');});}
if($mode!=='early'&&$mode!=='empty'){
 tc('deduplicated list and orphan guard',function()use($h,$alpha){$v=$h->get_member_list($alpha);ck(array_keys($v)===array(2,3),'union de-dupes and ignores orphan');ck($v[2]['m_username']==='Two','real fixture member');});
 tc('single and union count',function()use($h,$alpha){ck($h->get_member_list_count(11)===1,'single CPF native count');ck($h->get_member_list_count($alpha)===2,'union excludes orphan');});
 foreach(array(2=>true,3=>true,4=>false,98=>false,99=>false)as$id=>$yes){tc('member '.$id,function()use($h,$id,$yes,$alpha){$exclusive=false;ck($h->is_member_within($id,$alpha,$exclusive)===$yes,'OR match');ck($exclusive===false,'not exclusive');});}
 tc('zero and closed',function()use($h){ck($h->is_member_within(2,13)===true,'zero option valid');ck($h->is_member_within(2,12)===false,'closed group not bound');});
 foreach(array(array(null,0,array(2,3)),array(1,0,array(2)),array(1,1,array(3)),array(0,0,array()))as$pg){tc('paging '.json_encode($pg),function()use($h,$alpha,$pg){ck(array_keys($h->get_member_list($alpha,$pg[0],$pg[1]))===$pg[2],'global offset after union');});}
 tc('Core member groups',function()use($alpha){$v=cns_get_members_groups(2,false,false,true);ck(isset($v[$alpha])&&isset($v[13])&&isset($v[3]),'implicit plus primary');ck(cns_get_members_groups(2,false,false,false)===array(3=>true),'implicit opt-out');ck(cns_get_members_groups(0,false,false,true)===array(1=>true),'guest');});
 foreach(array(false,true)as$detailed){tc('Core list '.json_encode($detailed),function()use($alpha,$detailed){$v=cns_get_group_members_raw($alpha,false,$detailed,true);ck(count($v)===2,'no orphan passed to Core');ck($detailed?($v[0]['gm_member_id']===2&&$v[0]['implicit']===true):$v===array(2,3),'native Core list result');});}
 tc('Core count',function()use($alpha){ck(cns_get_group_members_raw_count($alpha,false,false,true)===2,'Core count agrees with list');});
 tc('interleaved union pages',function()use($h,$alpha){
    $db=$GLOBALS['FORUM_DB']->db;
    $db->exec("INSERT INTO f_members VALUES(8,'Eight',3),(5,'Five',3),(7,'Seven',3)");
    $db->exec("INSERT INTO f_member_custom_fields VALUES(8,'Alpha','Other','1'),(5,'Other','Alpha','1'),(7,'Alpha','Alpha','1'),(1,'Beta','Alpha','1')");
    ck($h->get_member_list_count(11)===1,'single orphan excluded');
    ck($h->get_member_list_count($alpha)===5,'distinct count');
    foreach(array(0=>array(2,3),2=>array(5,7),4=>array(8),6=>array()) as $offset=>$ids){
        ck(array_keys($h->get_member_list($alpha,2,$offset))===$ids,'bounded ordered page '.$offset);
    }
    ck(array_keys($h->get_member_list($alpha,null,2))===array(5,7,8),'offset without maximum');
 });
 tc('same-request member edits',function()use($h,$alpha){
    $db=$GLOBALS['FORUM_DB']->db;
    $db->exec("UPDATE f_member_custom_fields SET field_1='Other',field_2='Other' WHERE mf_member_id=2");
    cns_invalidate_implicit_membership(2);
    ck(!$h->is_member_within(2,$alpha),'removed from hook');
    ck(!isset(cns_get_members_groups(2,false,false,true)[$alpha]),'removed from Core');
    $db->exec("UPDATE f_member_custom_fields SET field_1='Alpha' WHERE mf_member_id=2");
    cns_invalidate_implicit_membership(2);
    ck(isset(cns_get_members_groups(2,false,false,true)[$alpha]),'restored in Core');
 });
 tc('explicit rules and return to legacy',function()use($h,$alpha){
    $db=$GLOBALS['FORUM_DB']->db;
    $db->exec('ALTER TABLE f_groups ADD g_is_super_admin INTEGER DEFAULT 0');
    $db->exec('ALTER TABLE f_groups ADD g_is_super_moderator INTEGER DEFAULT 0');
    $db->exec('ALTER TABLE f_custom_fields ADD cf_encrypted INTEGER DEFAULT 0');
    // Cached scenario deliberately emptied the source tables earlier.
    $db->exec("INSERT INTO f_groups(id,g_name,g_open_membership) VALUES (40,'Alpha',1)");
    $db->exec("INSERT INTO f_groups(id,g_name,g_open_membership,g_is_super_admin,g_is_super_moderator) VALUES (41,'Staff',1,1,0),(42,'Mods',1,0,1),(43,'Closed',0,0,0),(1,'Guests',1,0,0)");
    $use=static function($rules){
        $GLOBALS['SITE_INFO']['usergroup_field_match']=$rules;
        cns_invalidate_implicit_membership();
    };
    foreach([null,false,[],['bad'],[[1,'Alpha',41],[1,'Alpha',42],[1,'Alpha',43],[1,'Alpha',1],[1,'Alpha',999],[5,'Closed',40],['1','Alpha',40],[1,'Alpha','40'],[1,'alpha',40],[4,0,40],[4,'',40],[1,'Alpha',40,0]]] as $bad){
        $use($bad);
        ck($h->get_bound_group_ids()===[],'invalid rules cannot enable name matching');
    }
    $use([[1,'Alpha',40],[2,'Alpha',40]]);
    ck(array_keys($h->get_member_list(40,2,2))===[5,7],'explicit union page');
    ck($h->get_member_list_count(40)===5,'explicit union count');
    $use([[4,'0',40],[4,'0',40],null]);
    ck($h->get_bound_group_ids()===[40],'only configured group');
    ck($h->is_member_within(2,40) && !$h->is_member_within(3,40),'literal zero');
    ck(isset(cns_get_members_groups(2,false,false,true)[40]),'Core sees explicit group');
    ck(!isset(cns_get_members_groups(2,false,false,true)[$alpha]),'no legacy grant');
    $db->exec("UPDATE f_groups SET g_name='Renamed' WHERE id=40");
    cns_invalidate_implicit_membership();
    ck($h->is_member_within(2,40),'stable group ID after rename');
    $db->exec('UPDATE f_custom_fields SET cf_encrypted=1 WHERE id=4');
    cns_invalidate_implicit_membership();
    ck(!$h->is_member_within(2,40),'encrypted field not eligible');
    unset($GLOBALS['SITE_INFO']['usergroup_field_match']);
    cns_invalidate_implicit_membership();
    ck($h->get_bound_group_ids()===[$alpha,11,13],'legacy restored');
 });
 tc('same-request structure',function()use($h,$alpha){
    $GLOBALS['FORUM_DB']->db->exec('DELETE FROM f_custom_fields');
    unset($GLOBALS['pc']['LIST_CPFS']);
    cns_invalidate_implicit_membership();
    ck($h->get_bound_group_ids()===array(),'definition removed');
    ck(!isset(cns_get_members_groups(2,false,false,true)[$alpha]),'no stale Core membership');
 });
}
echo json_encode(array('php'=>PHP_VERSION,'scenario'=>$mode,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'sqlite_select_calls'=>count($GLOBALS['FORUM_DB']->calls),'limits'=>'Actual hook/registry and exact extracted Core group helper bodies. Named translation/cache/forum/loader services; native PDO SQLite on owned synthetic schema. No real CMS/bootstrap/install/FPM/browser/MySQL/users/groups/profile/authorization/security or lifecycle acceptance. Global paging and existing-member counts tested. Legacy duplicate name selection preserved #235.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
