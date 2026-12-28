<?php
/** Actual addon sources; database, permissions, forms and feedback use inert captured services. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root=$argv[1];$checks=0;$cases=0;$failures=array();
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];try{$f();}catch(Throwable $e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
class FixtureStop extends Exception{}
class Tempcode{public $name;public $params;public $text;public function __construct($text='',$name='',$params=array()){$this->text=$text;$this->name=$name;$this->params=$params;}public function attach($v){$this->text.=$v instanceof self?$v->evaluate():$v;}public function evaluate(){return $this->text;}public function is_empty(){return $this->text==='';}}
function get_db_type(){return 'mysqli';}
function get_db_site(){return 'fixture';}
function is_guest($member){return $member===1;}
class DBFixture{
 public $busy=false, $allowed=[10,11], $owner=2;
 public $calls=array();public $missing=false;public $empty=false;public $inherit=false;
 public function get_table_prefix(){return 'fixture_';}
 public function query_select($table,$fields,$where=null,...$rest){$this->calls[]=array('select',$table,$fields,$where);if($this->missing||$this->empty){return array();}if ($fields === ['id','t_assigned_to']) {
  ck($where === ['t_section'=>7], 'scoped lookup');
  return [['id'=>10,'t_assigned_to'=>null],['id'=>11,'t_assigned_to'=>2]];
 }
 if ($fields === ['id'] && isset($where['s_inheritable'])) {return $where['id']===8 ? [['id'=>8]] : [];}
 if ($fields === ['s_notes']) {
  ck($table === 'test_sections' && $where === ['id'=>8,'s_inheritable'=>1], 'inheritable source only');
  return [['s_notes'=>'Inherited notes']];
 }
 if ($fields === ['t_test']) {
  ck($where === ['t_section'=>8,'t_enabled'=>1], 'enabled children only');
  return [['t_test'=>'First <tag>'], ['t_test'=>'Second']];
 }
 if(strpos($table,'tests t')===0){return array(test_row());}if($table==='group_privileges'){return array(array('group_id'=>4));}if($fields===array('DISTINCT s_assigned_to')){return array(array('s_assigned_to'=>2),array('s_assigned_to'=>null),array('s_assigned_to'=>99));}if($fields===array('DISTINCT t_assigned_to')){return array(array('t_assigned_to'=>2));}return $table==='test_sections'?array(['s_assigned_to'=>$this->owner]+section_row()):array(test_row());}
 public function query_select_value($table,$field,...$rest){return $field==='COUNT(*)'?7:'Inherited notes';}
 public function query_value_if_there($q){$this->calls[]=array('sql',$q);return $this->busy?0:1;}
 public function query($q){$this->calls[]=array('sql',$q);if($this->empty){return array();}
 if (str_starts_with($q,'SELECT t.t_test,s.s_section')) {return $this->missing || !$this->allowed ? [] : [test_row()];}
 if (str_starts_with($q,'SELECT t.id,t.t_status')) {
  preg_match('/ IN \(([0-9,]+)\)/',$q,$m);
  return array_map(fn($id)=>['id'=>$id,'t_status'=>$id-10],array_intersect($this->allowed,explode(',',$m[1])));
 }
 if (str_starts_with($q,'UPDATE ')) {$this->calls[]=['status',$q];return null;}
 if (strpos($q, ' AS tester_id') !== false) {
  ck(strpos($q, 'COALESCE(t.t_assigned_to,s.s_assigned_to)') !== false && strpos($q, 't.t_enabled=1 AND s.s_inheritable=0') !== false, 'effective owner and runnable scope');
  return [
   ['tester_id'=>null,'t_status'=>0,'test_count'=>'2'],
   ['tester_id'=>'2','t_status'=>1,'test_count'=>3],
   ['tester_id'=>2,'t_status'=>2,'test_count'=>4],
   ['tester_id'=>99,'t_status'=>2,'test_count'=>1],
  ];
 }
 if ($this->inherit && !$GLOBALS['FORUM_DRIVER']->staff) {
  ck(strpos($q,'t.t_enabled=1') !== false && strpos($q,'ORDER BY s.s_section,s.id,t.id') !== false, 'enabled rows and stable section ordering');
 }
 $a=test_row();$a['t_inherit_section']=$this->inherit?8:null;$b=$a;$b['t_section']=3;$b['t_id']=11;$b['s_assigned_to']=3;$b['s_section']='Second';return array($a,$b);}
 public function query_insert($table,$map,...$rest){$this->calls[]=array('insert',$table,$map);return 7;}
 public function query_update(...$a){$this->calls[]=array_merge(array('update'),$a);}
 public function query_delete(...$a){$this->calls[]=array_merge(array('delete'),$a);}
 public function create_table(...$a){$this->calls[]=array_merge(array('create'),$a);}
 public function drop_table_if_exists(...$a){$this->calls[]=array_merge(array('drop'),$a);}
}
function get_forum_type(){return 'cns';}
function has_category_access($member,$type,$id){return $GLOBALS['FORUM_DRIVER']->visible;}
class ForumFixture{public $forum=6,$visible=true;public function forum_id_from_name($name){return $this->forum;}public $admin=null;public $staff=true;public function get_username($id){return $id===99?null:($id===null?'Guest':'Member '.strval($id));}public function is_staff($id){return $this->staff;}public function is_super_admin($id){return $this->admin??$this->staff;}public function get_super_admin_groups(){return array(1);}public function get_moderator_groups(){return array(4);}public function member_group_query($groups,$max){return array(2=>array('username'=>'Tester'));}public function mrow_username($r){return $r['username'];}}
function section_row(){return array('id'=>7,'s_section'=>'Section','s_notes'=>'Notes','s_inheritable'=>0,'s_assigned_to'=>2);}
function test_row(){return array_merge(section_row(),array('id'=>10,'t_id'=>10,'t_section'=>7,'t_test'=>'Description <tag>','t_assigned_to'=>null,'t_enabled'=>1,'t_status'=>0,'t_inherit_section'=>null));}
function reset_fixture(){$_GET=array();$_POST=array();$GLOBALS['FORUM_DB']=$GLOBALS['SITE_DB']=new DBFixture();$GLOBALS['FORUM_DRIVER']=new ForumFixture();$GLOBALS['templates']=array();$GLOBALS['effects']=array();$GLOBALS['denied']=array();$GLOBALS['collaboration']=false;}
function cms_version_number(){return 10.0;}
function do_lang($s,...$a){return $s;}
function do_lang_tempcode($s,...$a){return new Tempcode($s);}
function get_site_default_lang(){return 'EN';}
function require_code($s){}function require_lang($s){}function require_css($s){}
function i_solemnly_declare($s){}
foreach(array('I_UNDERSTAND_SQL_INJECTION'=>1,'I_UNDERSTAND_XSS'=>2,'I_UNDERSTAND_PATH_INJECTION'=>4)as$k=>$v){define($k,$v);}
function get_param_string($k,$d=null){return $_GET[$k]??$d;}
function get_param_integer($k,$d=null){return isset($_GET[$k])?(int)$_GET[$k]:$d;}
function post_param_string($k,$d=null){return $_POST[$k]??$d;}
function post_param_integer($k,$d=null){return isset($_POST[$k])?(int)$_POST[$k]:$d;}
function get_member(){return 2;}function get_ip_address(){return '192.0.2.1';}
function check_privilege($p){$GLOBALS['effects'][]=array('privilege',$p);if(in_array($p,$GLOBALS['denied'],true)){throw new FixtureStop('denied');}}
function has_privilege($m,$p){return !in_array($p,$GLOBALS['denied'],true);}
function has_submit_permission(...$a){return true;}
function addon_installed($s){return $GLOBALS['collaboration'];}
function get_module_zone($s){return 'site';}function get_page_zone(...$a){return 'site';}
function get_screen_title($s,...$a){return new Tempcode($s);}
function escape_html($s){return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function integer_format($v){return (string)$v;}
function make_string_tempcode($s){return new Tempcode($s);}
function do_template($s,$p){if(strpos($s,'TESTER_')===0){ck(is_file($GLOBALS['root'].'/themes/default/templates_custom/'.$s.'.tpl'),'actual template exists');}$v=new Tempcode($s,$s,$p);$GLOBALS['templates'][]=$v;return $v;}
function paragraph($s,...$a){return new Tempcode($s instanceof Tempcode?$s->evaluate():$s);}
function build_url($p,...$a){return new Tempcode(json_encode($p),'url',$p);}
function redirect_screen($title,$url,$message){return new Tempcode('redirect','redirect',array('url'=>$url));}
function inform_screen($title,$msg){return new Tempcode('inform');}
function warn_exit($msg){throw new FixtureStop('missing');}function inform_exit($msg){throw new FixtureStop('empty');}function access_denied($msg){throw new FixtureStop('denied');}
function get_self_url(){return 'https://fixture.invalid/site';}
function get_option($s){return $s==='bug_report_text'?'Bug: {1}':'Staff';}
function actualise_post_comment(...$a){$GLOBALS['effects'][]=array('comment',$a);}
function get_comments(...$a){$GLOBALS['effects'][]=array('comments',$a);return new Tempcode('comments');}
function collapse_1d_complexity($key,$rows){return array_column($rows,$key);}
function form_input_list_entry($id,$selected,$text){$GLOBALS['effects'][]=array('list_entry',$id,$selected);return new Tempcode('entry');}
function form_input_list(...$a){return new Tempcode('list');}function form_input_tick(...$a){return new Tempcode('tick');}function form_input_line(...$a){return new Tempcode('line');}function form_input_text(...$a){return new Tempcode('text');}
function url_default_parameters__enable(){}function url_default_parameters__disable(){}function clear_cms_autosave(){}
function add_privilege(...$a){$GLOBALS['effects'][]=array('add_privilege',$a);}function delete_privilege(...$a){$GLOBALS['effects'][]=array('delete_privilege',$a);}
foreach(array('sources_custom/hooks/systems/addon_registry/tester.php','site/pages/modules_custom/tester.php','sources_custom/hooks/systems/content_meta_aware/tester.php','sources_custom/hooks/systems/config/bug_report_text.php','sources_custom/hooks/systems/config/tester_forum_name.php','sources_custom/hooks/systems/page_groupings/tester.php')as$p){require $root.'/'.$p;}
function module_fixture(){$m=new Module_tester();$m->title=new Tempcode('Title');return $m;}
function assert_stop($f,$reason){try{$f();throw new RuntimeException('expected '.$reason);}catch(FixtureStop$e){ck($e->getMessage()===$reason,'controlled '.$reason);}}
reset_fixture();
tc('registry/config/content/menu',function(){
 reset_fixture();
 $r=new Hook_addon_registry_tester();$files=$r->get_file_list();ck(count($files)===18&&count(array_unique($files))===18,'eighteen payloads');foreach($files as$p){ck(is_file($GLOBALS['root'].'/'.$p),'payload exists');}ck($r->get_version()===10.0&&$r->get_dependencies()['requires']===array(),'metadata');
 foreach(array(new Hook_config_bug_report_text(),new Hook_config_tester_forum_name())as$c){ck($c->get_details()['addon']==='tester'&&is_string($c->get_default()),'config');}
 foreach(array(false,true)as$extended){foreach(array(null,'forum')as$zone){$d=(new Hook_content_meta_aware_tester())->info($zone,$extended);ck($d['table']==='tests'&&$d['module']==='tester','content metadata');ck(($d['archive_url']!==null)===$extended,'extended URL');}}
 foreach(array(false,true)as$flag){$GLOBALS['collaboration']=$flag;$menu=(new Hook_page_groupings_tester())->run();ck($menu[0][0]===($flag?'collaboration':'rich_content'),'menu grouping');}
 $ini=parse_ini_file($GLOBALS['root'].'/lang_custom/EN/tester.ini',true,INI_SCANNER_RAW);ck(isset($ini['strings']['TESTER_TESTS']),'native INI');
});
tc('install uninstall captured only',function(){reset_fixture();$m=module_fixture();ck($m->info()['version']===2&&count($m->get_entry_points())===5&&$m->get_wrapper_icon()!=='','module metadata');$m->install();ck(count($GLOBALS['SITE_DB']->calls)===2&&count($GLOBALS['effects'])===3,'captured schema/privileges');$m->uninstall();ck(count($GLOBALS['SITE_DB']->calls)===4&&count($GLOBALS['effects'])===6,'captured drops only');});
// The Hub also runs this probe against its exact pre-W15 source snapshot.
$historical = hash('sha256', trim(file_get_contents($root.'/site/pages/modules_custom/tester.php'))) === '88af8890c0502b9ca57f364f2f1bab044a608439b7f56da9984e3ef353e9f3fd';
foreach(array('go','_go','stats','add_test','_add_test','add','_add','edit','_edit','__edit','unknown')as$type){foreach(array(false,true)as$empty){tc('route '.$type.' '.(int)$empty,function()use($type,$empty,$historical){reset_fixture();$GLOBALS['SITE_DB']->empty=$empty;$_GET=array('type'=>$type,'id'=>7);$_POST=array('id'=>7,'assigned_to'=>-1,'section'=>'New','notes'=>'Note');$m=module_fixture();$m->pre_run();if(!$historical && $empty && $type==="_add_test"){assert_stop(function()use($m){$m->run();},"missing");}elseif($empty&&in_array($type,array('add_test','edit','_edit','__edit'),true)){assert_stop(function()use($m){$m->run();},in_array($type,array('_edit','__edit'),true)?'missing':'empty');}else{ck($m->run() instanceof Tempcode,'route returns');}});}}
foreach(array(false,true)as$missing){tc('report guard '.(int)$missing,function()use($missing){reset_fixture();$GLOBALS['SITE_DB']->missing=$missing;$_GET=array('type'=>'report','id'=>10);$m=module_fixture();if($missing){assert_stop(function()use($m){$m->pre_run();},'missing');ck(!array_intersect(['comment','comments'],array_column($GLOBALS['effects'],0)),'missing before feedback');}else{$m->pre_run();ck($m->id===10&&$m->test==='Description <tag>','actual row retained');ck($m->run()->name==='TESTER_REPORT','existing report succeeds');$effects=array_values(array_filter($GLOBALS['effects'],function($x){return $x[0]==='comments';}));ck($effects[0][1][5]==='Bug: Description <tag>','native replacement');}});}
foreach(array('go','stats','_go','report','add','_add','edit','_edit','__edit')as$type){tc('perform privilege '.$type,function()use($type){reset_fixture();$_GET=array('type'=>$type);$GLOBALS['denied']=array('perform_tests');$m=module_fixture();assert_stop(function()use($m){$m->run();},'denied');ck($GLOBALS['SITE_DB']->calls===array(),'run guard before route calls (pre_run separate)');});}
foreach(array('add','add_test','_add','_add_test')as$method){tc('add privilege '.$method,function()use($method){reset_fixture();$GLOBALS['denied']=array('add_tests');$m=module_fixture();assert_stop(function()use($m,$method){$m->$method();},'denied');ck($GLOBALS['SITE_DB']->calls===array(),'no write/read on add denial');});}
foreach(array('_edit','__edit')as$method){foreach(array(false,true)as$staff){tc('edit ownership '.$method.' '.(int)$staff,function()use($method,$staff){reset_fixture();$_GET=array('id'=>7);$_POST=array('delete'=>1);$GLOBALS['FORUM_DRIVER']->staff=$staff;$GLOBALS['denied']=array('edit_own_tests');$m=module_fixture();assert_stop(function()use($m,$method){$m->$method();},'denied');ck($GLOBALS['SITE_DB']->calls===array(),'privilege guard');});}}
if ($historical) {
tc('status captures existing permissive contract',function(){reset_fixture();$_POST=array('test_10'=>'2','test_11'=>'99','test_12'=>array('bad'),'test_bad'=>'1',17=>'0');module_fixture()->_go();$writes=array_values(array_filter($GLOBALS['SITE_DB']->calls,function($c){return $c[0]==='update';}));ck(count($writes)===2&&$writes[1][2]['t_status']===99,'known unconstrained status preserved; #215');});
foreach(array(-1,2)as$assignee){tc('new tests '.$assignee,function()use($assignee){reset_fixture();$_POST=array('add_1_test'=>'New <tag>','add_1_assigned_to'=>$assignee,'add_1_inherit_section'=>-1,'add_1_enabled'=>1,'junk'=>'ignored');module_fixture()->_add_new_tests(7);$c=$GLOBALS['SITE_DB']->calls;ck(count($c)===1&&$c[0][2]['t_section']===7&&$c[0][2]['t_inherit_section']===null,'new row contract');ck($c[0][2]['t_assigned_to']===($assignee===-1?null:2),'null assignee conversion');});}
tc('edit captures child update and delete',function(){reset_fixture();$_GET=array('id'=>7);$_POST=array('assigned_to'=>2,'section'=>'Edited','notes'=>'Notes','edit_10_test'=>'Changed','edit_10_assigned_to'=>-1,'edit_10_inherit_section'=>-1,'edit_11_test'=>'Delete','edit_11_delete'=>1);ck(module_fixture()->__edit() instanceof Tempcode,'edit result');$writes=array_values(array_filter($GLOBALS['SITE_DB']->calls,function($c){return in_array($c[0],array('update','delete'),true);}));ck(count($writes)===3&&$writes[1][2]['t_inherit_section']===null,'captured mutations only');});
tc('section delete captured only',function(){reset_fixture();$_GET=array('id'=>7);$_POST=array('delete'=>1);module_fixture()->__edit();$c=$GLOBALS['SITE_DB']->calls;ck($c[1][0]==='delete'&&$c[2][0]==='delete','two captured deletes');});
tc('inheritance limitation reproduced',function(){reset_fixture();$GLOBALS['SITE_DB']->inherit=true;module_fixture()->go();$t=array_values(array_filter($GLOBALS['templates'],function($t){return $t->name==='TESTER_TEST_SET';}));ck(count($t)===2&&isset($t[0]->params['TESTS'][0]['t_test'])&&!isset($t[0]->params['TESTS'][0]['T_TEST']),'known lowercase inherited row, not correctness acceptance; #215');});
tc('statistics limitation reproduced',function(){reset_fixture();$s=module_fixture()->stats();ck($s->params['NUM_TESTS']==='3','known last-tester totals replace global21; #215');});
} else {
    tc('metadata links use test IDs only',function () {
        reset_fixture();
        $hook=new Hook_content_meta_aware_tester();
        $info=$hook->info('forum',true);
        ck($info['archive_url']==='site:tester' && $info['add_url']==='site:tester:add_test','module zone');
        ck($info['edit_page_link_pattern']===null && $info['cms_page']===null && $info['submitter_field']===null,'no section or author alias');
        $GLOBALS['denied']=['add_tests'];
        ck($hook->info(null,true)['add_url']===null,'no add link');
        $GLOBALS['denied']=['perform_tests'];
        ck($hook->info(null,true)['archive_url']===null,'no archive link');
    });
    foreach ([null,6] as $forum) {
        tc('unavailable forum '.strval($forum),function () use ($forum) {
            reset_fixture();
            $GLOBALS['FORUM_DRIVER']->forum=$forum;
            $GLOBALS['FORUM_DRIVER']->visible=false;
            $_GET=['type'=>'report','id'=>10];
            $m=module_fixture();
            $m->pre_run();
            assert_stop(fn()=>$m->run(),$forum===null?'missing':'denied');
            ck(!array_intersect(['comment','comments'],array_column($GLOBALS['effects'],0)),'no feedback on forum rejection');
        });
    }
    function writes() {
        return array_values(array_filter($GLOBALS['SITE_DB']->calls, fn($c)=>in_array($c[0], ['insert','update','delete','status'], true)));
    }
    function submit_fixture($type, $post, $stop=null) {
        $_GET=['type'=>$type,'id'=>7];
        $_POST=$post;
        if ($stop===null) {
            ck(module_fixture()->run() instanceof Tempcode, 'completed');
        } else {
            assert_stop(fn()=>module_fixture()->run(), $stop);
            ck(writes()===[], 'rejected before all writes');
        }
    }
    foreach (['99','-1','01','1.0','2 ',['1'],true,1.0] as $value) {
        tc('invalid status '.json_encode($value), function () use ($value) {
            reset_fixture();
            submit_fixture('_go',['test_10'=>'1','test_11'=>$value],'missing');
        });
    }
    foreach (['bad','1e2','010','0','2147483648','11_more'] as $id) {
        tc('invalid test id '.$id, function () use ($id) {
            reset_fixture();
            submit_fixture('_go',['test_10'=>2,'test_'.$id=>1],'missing');
        });
    }
    foreach ([false,true] as $admin) {
        tc('staff override '.(int)$admin, function () use ($admin) {
            reset_fixture();
            $GLOBALS['FORUM_DRIVER']->admin=$admin;
            $_GET=['show_for_all'=>1,'tester'=>3];
            module_fixture()->go();
            submit_fixture('_go',['test_10'=>'2','test_11'=>'0']);
            ck(count(writes())===1 && str_contains(writes()[0][1],'WHEN 10 THEN 2 WHEN 11 THEN 0'),'single status statement');
            $_GET=['type'=>'report','id'=>10];
            $m=module_fixture();
            $m->pre_run();
            $GLOBALS['SITE_DB']->allowed=[];
            assert_stop(fn()=>$m->run(),'missing');
            ck(!array_intersect(['comment','comments'],array_column($GLOBALS['effects'],0)),'recheck before feedback');
            $queries=0;
            foreach ($GLOBALS['SITE_DB']->calls as $call) {
                if ($call[0]!=='sql' || !str_contains($call[1],'fixture_tests t')) {continue;}
                $queries++;
                ck(str_contains($call[1],'COALESCE(t.t_assigned_to,s.s_assigned_to)=2')===!$admin,'effective assignment');
                ck(str_contains($call[1],'t.t_enabled=1 AND s.s_inheritable=0'),'runnable only');
            }
            ck($queries===5,'list, read, write and both report checks');
        });
    }
    tc('busy lock',function () {
        reset_fixture();
        $GLOBALS['SITE_DB']->busy=true;
        submit_fixture('_go',['test_10'=>1],'denied');
    });
    tc('mixed status scope',function () {
        reset_fixture();
        submit_fixture('_go',['test_10'=>1,'test_12'=>0],'denied');
        ck(str_contains(end($GLOBALS['SITE_DB']->calls)[1],'RELEASE_LOCK'),'released on exception');
    });
    tc('unchanged results',function () {
        reset_fixture();
        submit_fixture('_go',['test_10'=>'0','test_11'=>'1']);
        ck(writes()===[],'no redundant update');
    });
    $section=['assigned_to'=>2,'section'=>'Edited','notes'=>'Notes'];
    $child=['edit_10_test'=>'Changed','edit_10_assigned_to'=>-1,'edit_10_inherit_section'=>8,'edit_10_enabled'=>1];
    $new=['add_1_test'=>'New','add_1_assigned_to'=>2,'add_1_inherit_section'=>-1,'add_1_enabled'=>1];
    foreach ([
        [['edit_12_test'=>'Other'],'denied'],
        [['edit_12_delete'=>1],'denied'],
        [['edit_010_test'=>'Duplicate'],'missing'],
        [['edit_10_inherit_section'=>7],'missing'],
        [['edit_10_inherit_section'=>9],'missing'],
        [['edit_10_enabled'=>2],'missing'],
        [['assigned_to'=>1],'denied'],
        [['edit_10_assigned_to'=>99],'denied'],
        [['add_1_assigned_to'=>99]+$new,'denied'],
    ] as [$bad,$reason]) {
        tc('reject edit '.json_encode($bad),function () use ($bad,$reason,$section,$child) {
            reset_fixture();
            submit_fixture('__edit',$bad+$section+$child,$reason);
        });
    }
    foreach (['_add_test','__edit','_edit'] as $type) {
        tc('foreign section '.$type,function () use ($type,$new) {
            reset_fixture();
            $GLOBALS['FORUM_DRIVER']->staff=false;
            $GLOBALS['SITE_DB']->owner=3;
            submit_fixture($type,['id'=>7,'delete'=>1]+$new,'denied');
        });
    }
    tc('add during edit requires add privilege',function () use ($new,$section) {
        reset_fixture();
        $GLOBALS['denied']=['add_tests'];
        submit_fixture('__edit',$section+$new,'denied');
    });
    tc('owned section writes',function () use ($section,$child,$new) {
        reset_fixture();
        $GLOBALS['FORUM_DRIVER']->staff=false;
        submit_fixture('__edit',$section+$child+$new+['edit_11_test'=>'Delete','edit_11_delete'=>1]);
        $w=writes();
        ck(count($w)===4 && $w[0][3]===['id'=>7,'s_assigned_to'=>2],'owner guard');
        ck($w[1][3]===['id'=>10,'t_section'=>7] && $w[1][2]['t_inherit_section']===8,'update scope');
        ck($w[2][2]===['id'=>11,'t_section'=>7],'delete scope');
        ck($w[3][2]['t_section']===7 && $w[3][2]['t_status']===0,'insert scope');
    });
    tc('section delete scope',function () {
        reset_fixture();
        submit_fixture('__edit',['delete'=>1]);
        ck(count(writes())===2 && writes()[1][2]===['t_section'=>7],'section children only');
    });
    function rendered($name) {
        return array_values(array_filter($GLOBALS['templates'], function ($t) use ($name) {
            return $t->name === $name;
        }));
    }
    tc('inherited rows and section ownership', function () {
        reset_fixture();
        $GLOBALS['SITE_DB']->inherit = true;
        $GLOBALS['FORUM_DRIVER']->staff = false;
        module_fixture()->go();
        $sets = rendered('TESTER_TEST_SET');
        ck(count($sets) === 2, 'two inherited sets');
        ck($sets[0]->params['TESTS'] === [['T_TEST'=>'First <tag>'], ['T_TEST'=>'Second']], 'row-level template keys');
        $sections = rendered('TESTER_GO_SECTION');
        ck($sections[0]->params['EDIT_TEST_SECTION_URL']->params['id'] === 7, 'previous owner');
        ck($sections[1]->params['EDIT_TEST_SECTION_URL']->is_empty(), 'other section');
    });
    tc('unavailable inherited section', function () {
        reset_fixture();
        $GLOBALS['SITE_DB']->inherit = true;
        $GLOBALS['SITE_DB']->missing = true;
        module_fixture()->go();
        ck(!rendered('TESTER_TEST_SET') && count(rendered('TESTER_GO_TEST')) === 2, 'parent tests preserved');
    });
    tc('global and effective tester totals', function () {
        reset_fixture();
        $screen = module_fixture()->stats()->params;
        ck([$screen['NUM_TESTS'], $screen['NUM_TESTS_SUCCESSFUL'], $screen['NUM_TESTS_FAILED'], $screen['NUM_TESTS_INCOMPLETE']] === ['10','3','5','2'], 'independent totals');
        $members = rendered('TESTER_STATISTICS_MEMBER');
        ck(count($members) === 3, 'three groups');
        ck($members[0]->params['TESTER'] === 'TEST_UNASSIGNED' && $members[0]->params['NUM_TESTS'] === '2', 'unassigned');
        ck($members[1]->params['TESTER'] === 'Member 2' && $members[1]->params['NUM_TESTS'] === '7', 'combined statuses');
        ck($members[2]->params['TESTER'] === 'UNKNOWN' && $members[2]->params['NUM_TESTS'] === '1', 'deleted member');
    });
    tc('empty statistics', function () {
        reset_fixture();
        $GLOBALS['SITE_DB']->empty = true;
        ck(module_fixture()->stats()->params['NUM_TESTS'] === '0' && !rendered('TESTER_STATISTICS_MEMBER'), 'zero totals');
    });
}
foreach(array(null,2,99)as$member){tc('form helpers '.json_encode($member),function()use($member){reset_fixture();$m=module_fixture();ck($m->get_tester_list($member) instanceof Tempcode,'tester list');ck($m->get_test_form_fields('edit_10','Test',$member,1,null) instanceof Tempcode,'test fields');ck($m->get_test_section_form_fields('Section','Notes',$member,0) instanceof Tempcode,'section fields');ck($m->get_section_list(7,true) instanceof Tempcode,'inheritable list');});}
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'limits'=>'Actual18-payload addon sources, native regex/array/string/INI; DB/schema/permissions/forum/form/Tempcode/feedback/UI effects captured. Install/uninstall are inert call records only. No real SQL/CMS/install/upgrade/uninstall/FPM/browser/feedback/access/security or full functional acceptance.'),JSON_PRETTY_PRINT)."\n";
exit(count($failures)?1:0);
