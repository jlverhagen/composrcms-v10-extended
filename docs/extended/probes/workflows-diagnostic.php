<?php
namespace W15Workflows;
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1];$scratch=$argv[2];$mode=$argv[3]??'helpers';$checks=0;$cases=0;$failures=array();$observed=array();$override_results=array();
error_reporting(E_ALL);date_default_timezone_set('UTC');set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){$GLOBALS['native_errors'][]=array('severity'=>$n,'message'=>$s);return true;}return false;});
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new \RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];$GLOBALS['native_errors']=array();try{$f();ck($GLOBALS['native_errors']===array(),'no unexpected native diagnostics');}catch(\Throwable$e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
function source($p){$s=file_get_contents($p);eval('namespace '.__NAMESPACE__.';use Exception;'.substr($s,strpos($s,'<?php')+5));}

function core_class($path,$name){$ts=token_get_all(file_get_contents($path));for($i=0;$i<count($ts);$i++){if(!is_array($ts[$i])||$ts[$i][0]!==T_CLASS){continue;}$j=$i+1;while(is_array($ts[$j])&&$ts[$j][0]===T_WHITESPACE){$j++;}if(!is_array($ts[$j])||$ts[$j][1]!==$name){continue;}$c='';$depth=0;$opened=false;for($j=$i;$j<count($ts);$j++){$t=$ts[$j];$c.=is_array($t)?$t[1]:$t;if($t==='{'){$depth++;$opened=true;}if($t==='}'){$depth--;if($opened&&$depth===0){eval('namespace '.__NAMESPACE__.';'.$c);return;}}}}throw new \RuntimeException('missing Core class');}
function core_function($path,$name){$ts=token_get_all(file_get_contents($path));for($i=0;$i<count($ts);$i++){if(!is_array($ts[$i])||$ts[$i][0]!==T_FUNCTION){continue;}$j=$i+1;while(is_array($ts[$j])&&$ts[$j][0]===T_WHITESPACE){$j++;}if(!is_array($ts[$j])||$ts[$j][1]!==$name){continue;}$c='';$d=0;$opened=false;for($j=$i;$j<count($ts);$j++){$t=$ts[$j];$c.=is_array($t)?$t[1]:$t;if($t==='{'){$d++;$opened=true;}if($t==='}'){$d--;if($opened&&$d===0){eval('namespace '.__NAMESPACE__.';'.$c);return;}}}}throw new \RuntimeException('missing Core helper');}


class Tempcode{public $name;public $params;public $pieces=array();function __construct($n='',$p=array()){$this->name=$n;$this->params=$p;}function attach($v){$this->pieces[]=$v;}}
class FixtureStop extends \RuntimeException{}
function require_code(...$a){}function require_lang(...$a){}function get_file_base(){return $GLOBALS['root'];}
function i_solemnly_declare(...$a){}function cms_version_number(){return 10.0;}
function critical_error($code,...$a){throw new FixtureStop($code.': '.implode(' ',$a));}function warn_exit($s){throw new FixtureStop('WARN '.$s);}function fatal_exit($s){throw new FixtureStop('FATAL '.$s);}
function get_param_integer($name){return 20;}
function build_url($params,$zone){return '/fixture';}
function get_screen_title($name){return new Tempcode('title');}
function get_member(){return $GLOBALS['actor']??2;}function is_guest(...$a){return ($a[0]??null)===1 || ($GLOBALS['guest']??false);}function get_module_zone($m){return 'adminzone';}function has_actual_page_access(...$a){return ($a[0]??null)!==4 && $GLOBALS['access'];}
function do_lang($s,...$a){return $s;}function do_lang_tempcode($s,...$a){return $s;}function do_notification_lang($s,...$a){$GLOBALS['body_args']=$a;return $s;}
function get_site_default_lang(){return 'EN';}function get_translated_text($s,...$a){return 'Translated '.strval($s);}function escape_html($s){return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function post_param_string($key,$default=null){return $GLOBALS['post'][$key]??$default;}function post_param_integer($key,$default=null){return isset($GLOBALS['post'][$key])?intval($GLOBALS['post'][$key]):$default;}
function either_param_integer($key,$default=null){return post_param_integer($key,$default);}function cms_srv($s){return 'https://fixture.invalid/ref';}function get_timezoned_date(...$a){return 'FIXTURE DATE';}
function db_escape_string($s){return $s;}function get_table_prefix(){return 'fixture_';}function module_installed($s){return $GLOBALS['installed'];}
function delete_lang($id){$GLOBALS['effects'][]=array('delete_lang',$id);}function insert_lang($k,$s,...$a){return array($k=>700);}function lang_remap($k,...$a){return array($k=>700);}
function dispatch_notification(...$a){$GLOBALS['effects'][]=array('notification',$a);}function redirect_screen($title,$url,$message){return new Tempcode('redirect',array('url'=>$url,'message'=>$message));}
function form_input_hidden($n,$v){return new Tempcode('hidden',array('name'=>$n,'value'=>$v));}function form_input_list_entry(...$a){return new Tempcode('entry',$a);}function form_input_list(...$a){return new Tempcode('list',$a);}
function do_template($name,$params){return new Tempcode($name,$params);}function _form_input(...$a){return new Tempcode('field',$a);}function get_form_field_tabindex($v){return $v??1;}function filter_form_field_default($n,$v){return $v;}
class ForumFixture{function is_super_admin($m){return $m===9;}function get_usergroup_list(...$args){return array(5=>'Editorial',6=>'Art');}function get_members_groups($member){return $GLOBALS['permitted'] && $member!==17?array($member===18?6:5):array(8);}function member_group_query($g){$GLOBALS['effects'][]=array('group_query',$g);return $GLOBALS['members']??($GLOBALS['permitted']?array(array('id'=>2)):array());}function get_username($m){return 'Fixture member';}}
class ContentFixture{function info(){return $GLOBALS['content_info'];}}function get_content_object($type){return new ContentFixture();}
class DatabaseFixture{
 public $interrupt=null;
 function stop($t){if($this->interrupt===$t)throw new FixtureStop('interrupted');}
 public $tables=array();public $installed=true;public $effects=array();
 function table_exists($t){return $this->installed && isset($this->tables[$t]);}
 function get_table_prefix(){return 'fixture_';}
 function query_select($t,$cols,$where=null,$extra='',$max=null,$start=0){$rows=$this->tables[$t]??array();$rows=array_values(array_filter($rows,function($row)use($where){foreach($where??array()as$k=>$v){if(($row[$k]??null)!=$v){return false;}}return true;}));if(strpos($extra,'ORDER BY the_position')!==false){usort($rows,function($a,$b){return $a['the_position']<=>$b['the_position'];});}return array_slice($rows,$start,$max);}
 function query_select_value($t,$col,$where=null,...$rest){$rows=$this->query_select($t,array($col),$where);if($col==='COUNT(*)'){return count($rows);}if($col==='MAX(the_position)'){return $rows?max(array_column($rows,'the_position')):null;}return $rows?($rows[0][$col]??null):null;}
 function query_select_value_if_there(...$a){return $this->query_select_value(...$a);}
 function query_insert(...$a){$this->tables[$a[0]][]=$a[1]+['id'=>42];$this->effects[]=array('insert',$a);$this->stop($a[0]);return 42;}
 function query_update(...$a){foreach($this->tables[$a[0]] as $n=>$r)if(!array_diff_assoc(array_combine(array_map(fn($k)=>trim(str_replace('BINARY ','',$k),'`'),array_keys($a[2])),$a[2]),$r))$this->tables[$a[0]][$n]=$a[1]+$r;$this->effects[]=array('update',$a);$this->stop($a[0]);}
 function query_delete(...$a){if(isset($this->tables[$a[0]]))$this->tables[$a[0]]=array_filter($this->tables[$a[0]],fn($r)=>array_diff_assoc($a[1],$r));$this->effects[]=array('delete',$a);}
 function query(...$a){if(str_contains($a[0],'GET_LOCK'))return [['acquired'=>1]];if(str_contains($a[0],'RELEASE_LOCK'))return [];throw new \RuntimeException('unexpected query');}
 function create_table(...$a){$this->effects[]=array('create',$a);}function drop_table_if_exists(...$a){$this->effects[]=array('drop',$a);}
}
foreach(array('I_UNDERSTAND_SQL_INJECTION'=>1,'I_UNDERSTAND_XSS'=>2,'I_UNDERSTAND_PATH_INJECTION'=>4)as$k=>$v){define(__NAMESPACE__.'\\'.$k,$v);}
source($root.'/sources_custom/workflows.php');source($root.'/sources_custom/workflows2.php');source($root.'/sources_custom/form_templates.php');source($root.'/sources_custom/hooks/systems/addon_registry/workflows.php');
core_class($root.'/sources/notifications.php','Hook_Notification');source($root.'/sources_custom/hooks/systems/notifications/workflow_step.php');
source($root.'/sources/crud_module.php');source($root.'/adminzone/pages/modules_custom/admin_workflow.php');source($root.'/adminzone/pages/modules_custom/admin_unvalidated.php');
source($root.'/sources_custom/hooks/modules/admin_unvalidated/images.php');source($root.'/sources_custom/hooks/modules/admin_unvalidated/videos.php');
function reset_fixture(){$GLOBALS['guest']=false;$GLOBALS['SITE_DB']=new DatabaseFixture();$GLOBALS['SITE_DB']->tables=array('modules'=>[['module_the_name'=>'admin_workflow','module_version'=>3]],'workflows'=>array(array('id'=>1,'workflow_name'=>101,'is_default'=>1)),'workflow_approval_points'=>array(array('id'=>10,'workflow_id'=>1,'workflow_approval_name'=>201,'the_position'=>1)),'workflow_permissions'=>array(array('workflow_approval_point_id'=>10,'usergroup'=>5)),'workflow_content'=>array(array('id'=>20,'workflow_id'=>1,'content_type'=>'gallery','content_id'=>'gallery-A','notes'=>'','original_submitter'=>3)),'workflow_content_status'=>array(),'galleries'=>array(array('name'=>'gallery-A','validated'=>0)));$GLOBALS['FORUM_DRIVER']=new ForumFixture();$GLOBALS['post']=array('workflow_id'=>1,'content_id'=>'20','workflow_notes'=>'Fixture notes','approval_10'=>1,'send_author'=>0,'return_url'=>'/fixture');$GLOBALS['content_info']=array('table'=>'galleries','id_field'=>'name','id_field_numeric'=>false);$GLOBALS['effects']=array();$GLOBALS['access']=true;$GLOBALS['installed']=true;$GLOBALS['permitted']=false;$_POST=array();}
reset_fixture();
tc('actual class declarations and metadata',function()use($root){$r=new Hook_addon_registry_workflows();ck(count($r->get_file_list())===18,'18 payloads');foreach($r->get_file_list()as$p){ck(is_file($root.'/'.$p),'payload exists');}ck($r->get_dependencies()['requires']===array('unvalidated','galleries'),'dependencies');ck((new Module_admin_workflow()) instanceof Standard_crud_module,'real CRUD parent');ck((new Hook_notification_workflow_step()) instanceof Hook_Notification,'real notification parent');ck(isset((new Hook_notification_workflow_step())->list_handled_codes()['workflow_step']),'notification code');});
tc('schema effects captured',function(){reset_fixture();$GLOBALS['SITE_DB']->tables=[];$m=new Module_admin_workflow();$m->install();$m->uninstall();ck(count($GLOBALS['SITE_DB']->effects)===14,'seven creates/seven drops captured, no DB execution');});
foreach(array(false,true)as$allowed){tc('choose permission '.json_encode($allowed),function()use($allowed){reset_fixture();$GLOBALS['access']=$allowed;ck(can_choose_workflow()===$allowed,'page-access service');});}
foreach(array(0,1,2)as$count){tc('default workflow '.$count,function()use($count){reset_fixture();$GLOBALS['SITE_DB']->tables['workflows']=array();for($i=1;$i<=$count;$i++){$GLOBALS['SITE_DB']->tables['workflows'][]=array('id'=>$i,'workflow_name'=>100+$i,'is_default'=>$i===1?1:0);}ck(count(get_all_workflows())===$count,'native mapping');ck(get_default_workflow()===($count===0?null:1),'default result');});}
tc('ambiguous defaults',function(){reset_fixture();$GLOBALS['SITE_DB']->tables['workflows'][]=array('id'=>2,'workflow_name'=>102,'is_default'=>1);ck(get_default_workflow()===null,'multiple defaults');});
tc('ordered approval lookups',function(){reset_fixture();$GLOBALS['SITE_DB']->tables['workflow_approval_points'][]=array('id'=>11,'workflow_id'=>1,'workflow_approval_name'=>202,'the_position'=>0);ck(array_keys(get_all_approval_points(1))===array(11,10),'position order');ck(get_usergroups_for_approval_point(10)===array(5),'allowed groups');ck(get_approval_point_position(10)===1&&get_approval_point_position(999)===null,'position lookup');ck(get_workflow_content_id('gallery','gallery-A')===20,'content lookup');ck(get_workflow_of_content('gallery','gallery-A')===1,'workflow lookup');});
tc('approval insert helper',function(){reset_fixture();ck(add_approval_point_to_workflow(array('workflow_approval_name'=>203),1)===42,'insert return');ck($GLOBALS['SITE_DB']->effects[0][1][1]['the_position']===2,'append position');});
tc('checkbox helper',function(){reset_fixture();$p=form_input_various_ticks(array(array('Label','approve',true,'Description',true)),'Description');ck($p->name==='field','captured form wrapper');$out=$p->params[3]->pieces[0]->params['OUT'];ck($out[0]['CHECKED']===true&&$out[0]['DISABLED']==='1','five-field disabled tick');});
foreach(array(false,true)as$installed){tc('unvalidated hooks '.json_encode($installed),function()use($installed){reset_fixture();$GLOBALS['installed']=$installed;foreach(array(new Hook_unvalidated_images(),new Hook_unvalidated_videos())as$h){$i=$h->info();ck($installed?$i['uses_workflow']===true:$i===null,'galleries gate');}});}
tc('single workflow hidden selection',function(){reset_fixture();$p=workflow_choose_ui();ck($p->name==='hidden'&&$p->params['value']==='wf_1','temporary array accepted by native current, no diagnostic assumed');});
function media_fixture($type) {
    reset_fixture();
    $GLOBALS['permitted'] = true;
    $GLOBALS['content_info'] = array('table'=>$type.'s','id_field'=>'id','id_field_numeric'=>true,'validated_field'=>'validated');
    $tables = &$GLOBALS['SITE_DB']->tables;
    $tables['workflow_content'][0]['content_type'] = $type;
    $tables['workflow_content'][0]['content_id'] = '7';
    $tables[$type.'s'] = array(array('id'=>7,'validated'=>0,'cat'=>'gallery-A'));
}
function writes_to($table) {
    return array_values(array_filter($GLOBALS['SITE_DB']->effects, function($e)use($table){return $e[1][0]===$table;}));
}
function revision_fixture(){
    $row=$GLOBALS['SITE_DB']->tables['workflow_content'][0];
    $target=workflow_gallery_target($row['content_type'],$row['content_id']);
    $GLOBALS['post']['review_revision']=workflow_review_revision($row,$target);
}
function expect_refusal() {
    try {
        workflow_update_handler();
        ck(false, 'expected refusal');
    } catch (FixtureStop $e) {
        ck(in_array($e->getMessage(),array('WARN MISSING_RESOURCE','WARN ACCESS_DENIED'),true),'expected refusal reason');
    }
    ck(!$GLOBALS['SITE_DB']->effects && !$GLOBALS['effects'],'no writes or notices');
}
foreach (array('missing','existing','foreign','duplicate','unknown','binding','ambiguous','orphan','removed','category','guest','empty','wrong code') as $case) {
    tc('refuse '.$case,function()use($case){
        media_fixture('image');
        $t = &$GLOBALS['SITE_DB']->tables;
        $row = array('workflow_content_id'=>20,'workflow_approval_point_id'=>10,'status_code'=>0);
        switch ($case) {
            case 'missing': $GLOBALS['permitted']=false; break;
            case 'existing': $GLOBALS['permitted']=false; $t['workflow_content_status'][]=$row; break;
            case 'foreign': $row['workflow_approval_point_id']=99; $t['workflow_content_status'][]=$row; break;
            case 'duplicate': $t['workflow_content_status']=array($row,$row); break;
            case 'unknown': $row['status_code']=9; $t['workflow_content_status'][]=$row; break;
            case 'binding': $GLOBALS['post']['workflow_id']=2; break;
            case 'ambiguous': $t['workflow_content'][]=array('id'=>21)+$t['workflow_content'][0]; break;
            case 'orphan': $t['workflows']=array(); break;
            case 'removed': $t['images']=array(); break;
            case 'category': $GLOBALS['access']=false; break;
            case 'guest': $GLOBALS['guest']=true; break;
            case 'empty': $t['workflow_approval_points']=array(); break;
            case 'wrong code': $GLOBALS['post']['approval_10']=2; break;
        }
        expect_refusal();
    });
}
foreach (array('image','video') as $type) {
    foreach (array('new','pending','withdraw','unassigned','preserve','notes') as $case) {
        tc($type.' '.$case,function()use($case,$type){
            media_fixture($type);
            $t = &$GLOBALS['SITE_DB']->tables;
            $row = array('workflow_content_id'=>20,'workflow_approval_point_id'=>10,'status_code'=>0);
            if ($case==='pending') $t['workflow_content_status'][]=$row;
            if ($case==='withdraw' || $case==='notes') {
                $row['status_code']=1;
                $t['workflow_content_status'][]=$row;
                if ($case==='withdraw') {
                    $t[$type.'s'][0]['validated']=1;
                    unset($GLOBALS['post']['approval_10']);
                }
            }
            if ($case==='unassigned' || $case==='preserve') {
                $t['workflow_approval_points'][]=array('id'=>11,'workflow_id'=>1,'workflow_approval_name'=>202,'the_position'=>2);
                $t['workflow_permissions'][]=array('workflow_approval_point_id'=>11,'usergroup'=>6);
                if ($case==='preserve') {
                    $row['workflow_approval_point_id']=11;
                    $row['status_code']=1;
                    $t['workflow_content_status'][]=$row;
                } else {
                    $GLOBALS['post']['approval_11']=1;
                }
            }
            revision_fixture();workflow_update_handler();
            $status=writes_to('workflow_content_status');
            $media=writes_to($type.'s');
            ck(count($status)===($case==='notes'?0:1),'only a permitted change');
            if ($status) {
                ck($status[0][0]===(in_array($case,array('pending','withdraw'))?'update':'insert'),'correct operation');
                ck($status[0][1][1]['approved_by']===2,'reviewer');
                ck(($status[0][1][2]['workflow_approval_point_id']??$status[0][1][1]['workflow_approval_point_id'])===10,'own point');
            }
            ck(count($media)===(in_array($case,array('unassigned','notes'))?0:1),'validation count');
            if ($media) ck($media[0][1][2]['id']===7 && isset($media[0][1][2]['validated']) && $media[0][1][1]['validated']===($case==='withdraw'?0:1),'typed validation');
            ck(!$GLOBALS['effects'],'no unsolicited notification');
        });
    }
}
foreach (array('gallery-A','007','0') as $key) {
    tc('gallery '.$key,function()use($key){
        reset_fixture();
        $GLOBALS['permitted']=true;
        $t=&$GLOBALS['SITE_DB']->tables;
        $t['galleries']=array(array('name'=>$key));
        $t['workflow_content'][0]['content_id']=$key;
        revision_fixture();workflow_update_handler();
        ck(!writes_to('galleries') && count(writes_to('workflow_content_status'))===1,'container decision only');
        $t['workflow_content']=array();
        $GLOBALS['SITE_DB']->effects=array();
        ck(add_content_to_workflow('gallery',$key,1)===42,'attach');
        ck(writes_to('workflow_content')[0][1][1]['content_id']===$key,'exact name');
    });
}
foreach (array('attached','orphan status','last point','unused point','unused workflow','absent') as $case) {
    tc('definition '.$case,function()use($case){
        reset_fixture();
        $t=&$GLOBALS['SITE_DB']->tables;
        if ($case!=='attached') $t['workflow_content']=array();
        if ($case!=='last point') $t['workflow_approval_points'][]=array('id'=>11,'workflow_id'=>1,'workflow_approval_name'=>202,'the_position'=>2);
        if ($case==='orphan status') $t['workflow_content_status'][]=array('workflow_content_id'=>90,'workflow_approval_point_id'=>10,'status_code'=>0);
        if ($case==='attached'||$case==='orphan status') {
            try { delete_workflow(1); ck(false,'in-use workflow'); }
            catch (FixtureStop $e) { ck($e->getMessage()==='WARN WORKFLOW_DEFINITION_IN_USE','in-use workflow retained'); }
        }
        if ($case==='unused workflow') {
            delete_workflow(1);
            ck(count(writes_to('workflows'))===1 && count(writes_to('workflow_permissions'))===2,'unused only');
        } elseif ($case==='unused point') {
            delete_approval_point(10);
            ck(writes_to('workflow_approval_points')[0][1][1]===array('id'=>10,'workflow_id'=>1),'exact point');
            ck(writes_to('workflow_permissions')[0][1][1]===array('workflow_approval_point_id'=>10),'exact groups');
            ck(!writes_to('workflows'),'parent retained');
        } elseif ($case==='absent') {
            delete_approval_point(404);
            delete_workflow(404);
            ck(!$GLOBALS['SITE_DB']->effects && !$GLOBALS['effects'],'absent is a no-op');
        } else {
            try { delete_approval_point(10); ck(false,'protected point'); }
            catch (FixtureStop $e) { ck($e->getMessage()==='WARN WORKFLOW_POINT_IN_USE','point retained'); }
            ck(!$GLOBALS['SITE_DB']->effects && !$GLOBALS['effects'],'no deletion');
        }
        ck(!writes_to('workflow_content_status') && !writes_to('workflow_content'),'no implicit decision');
    });
}
tc('preserve assignments',function(){
    reset_fixture();
    ck(add_content_to_workflow('gallery','gallery-A',1,true)===20,'repeat');
    $GLOBALS['SITE_DB']->tables['workflows'][]=array('id'=>2,'workflow_name'=>102,'is_default'=>0);
    try { add_content_to_workflow('gallery','gallery-A',2,true); ck(false,'reassignment must preserve history'); }
    catch (FixtureStop $e) { ck($e->getMessage()==='WARN WORKFLOW_BINDING_CONFLICT','reassignment held'); }
    ck(!$GLOBALS['SITE_DB']->effects,'original assignment retained');
});
foreach (array('metadata','change','missing','unknown','duplicate','structure','different id') as $case) {
    tc('admin edit '.$case,function()use($case){
        reset_fixture();
        $GLOBALS['post']=['id'=>1,'name'=>'Review','points'=>'Translated 201','is_default'=>1];
        if (in_array($case,['change','missing','unknown'],true)) $GLOBALS['post']['redefined']=1;
        if ($case==='change') $_POST['groups_0']=[6=>'1'];
        if ($case==='unknown') $_POST['groups_0']=[99=>'1'];
        if ($case==='duplicate') $GLOBALS['post']['points'].="\nTranslated 201";
        if ($case==='structure') $GLOBALS['post']['points']='Replacement';
        $GLOBALS['post']['workflow_revision']=workflow_definition_revision(1);
        $module=new Module_admin_workflow();
        try {
            $module->edit_actualisation($case==='different id'?'2':'1');
            ck(in_array($case,['metadata','change'],true),'only supported edits');
            $groups=writes_to('workflow_permissions');
            if ($case==='metadata') ck(!$groups,'existing grants preserved');
            else ck(count($groups)===2 && $groups[0][1][1]['usergroup']===6 && $groups[1][1][1]['usergroup']===5,'exact grant changes');
            ck(!writes_to('workflow_approval_points') && !writes_to('workflow_content_status'),'same point identity');
        } catch (FixtureStop $e) {
            ck(!in_array($case,['metadata','change'],true) && !$GLOBALS['SITE_DB']->effects,'invalid edit stopped before any write');
        }
    });
}
tc('direct helper',function(){
    media_fixture('video');
    $GLOBALS['SITE_DB']->tables['workflow_content_status'][]=['workflow_content_id'=>20,'workflow_approval_point_id'=>10,'status_code'=>0];
    $GLOBALS['permitted']=false;
    try {approve_content_for_point(20,10);ck(false,'denied');} catch(FixtureStop $e){ck(!$GLOBALS['SITE_DB']->effects,'unchanged');}
    $GLOBALS['permitted']=true;
    approve_content_for_point(20,10);
    ck(writes_to('workflow_content_status')[0][1][1]['approved_by']===2,'recorded actor');
});
foreach (['image','video'] as $kind) {
    tc('ordinary reviewers '.$kind,function()use($kind){
        media_fixture($kind);
        $db=$GLOBALS['SITE_DB'];
        $db->tables['workflow_approval_points'][]=['id'=>11,'workflow_id'=>1,'workflow_approval_name'=>202,'the_position'=>2];
        $db->tables['workflow_permissions'][]=['workflow_approval_point_id'=>11,'usergroup'=>6];
        $GLOBALS['post']['approval_11']=1;
        try {
            $GLOBALS['actor']=17;
            revision_fixture();
            expect_refusal();
            $GLOBALS['actor']=5;
            revision_fixture();
            workflow_update_handler();
            ck(workflow_status_snapshot(20)===[10=>[1,5]],'only first group applied');
            ck($db->tables[$kind.'s'][0]['validated']===0,'waiting on next group');
            $GLOBALS['actor']=18;
            unset($GLOBALS['post']['approval_10']);
            revision_fixture();
            workflow_update_handler();
            ck(workflow_status_snapshot(20)===[10=>[1,5],11=>[1,18]],'separate reviewers');
            ck($db->tables[$kind.'s'][0]['validated']===1,'all points satisfied');
            $GLOBALS['actor']=5;
            revision_fixture();
            workflow_update_handler();
            ck(workflow_status_snapshot(20)===[10=>[0,5],11=>[1,18]],'withdrawal retains other decision');
            ck($db->tables[$kind.'s'][0]['validated']===0 && !workflow_pending(20),'withdrawn and complete');
        } finally {
            $GLOBALS['actor']=2;
        }
    });
}
function has_zone_access($id,$zone){return $id!==7;}
function _get_notification_ob_for_code($code){
    return new class {
        function list_members_who_have_enabled($code,$category,$ids,$start,$max){
            return $start===0 ? [[1=>2,2=>2,3=>0,4=>2,5=>2,7=>2],true] : [[5=>2,8=>2],false];
        }
    };
}
foreach (['image','video'] as $kind) {
    tc('bound staff notification '.$kind,function()use($kind){
        media_fixture($kind);
        ck(!workflow_send_validation_request($kind.'s','99',2) && !$GLOBALS['effects'],'unbound uses Core');
        ck(workflow_send_validation_request($kind.'s','7',2),'bound request handled');
        $args=$GLOBALS['effects'][0][1];
        ck(count($GLOBALS['effects'])===1 && $args[4]===[5,8] && $args[8]===true,'staff preference and access intersection');
        ck($args[0]==='needs_validation' && $args[2]==='APPROVAL_EMAIL_SUBJECT' && $args[3]==='WORKFLOW_PRIVATE_NOTICE','no private fields');
        $GLOBALS['SITE_DB']->tables[$kind.'s'][0]['validated']=1;
        ck(workflow_send_validation_request($kind.'s','7',2) && count($GLOBALS['effects'])===1,'no stale notice');
    });
}
tc('private notices',function(){
    media_fixture('image');
    $GLOBALS['members']=[['id'=>1],['id'=>2],['id'=>3],['id'=>4],['id'=>5],['id'=>5],['id'=>17]];
    $GLOBALS['post']+=['send_5'=>1,'send_99'=>1,'http_referer'=>'https://fixture.invalid/private'];
    $GLOBALS['post']['send_author']=1;
    revision_fixture();
    workflow_update_handler();
    $notices=array_values(array_filter($GLOBALS['effects'],fn($e)=>$e[0]==='notification'));
    ck(count($notices)===1,'one notice');
    $args=$notices[0][1];
    ck($args[4]===[3,5],'exclude guest, sender, denied category, suspended group and duplicates');
    ck($args[3]==='WORKFLOW_PRIVATE_NOTICE' && $GLOBALS['body_args']===[null,null,null,'EN'],'no notes, decisions or URL');
    ck(!str_contains(json_encode($notices),'Fixture notes'),'private notes');
    ck(in_array(['group_query',[5]],$GLOBALS['effects'],true),'only actual workflow groups');
    unset($GLOBALS['members']);
});
tc('stale review and definition',function(){
    media_fixture('image');
    revision_fixture();
    $db=$GLOBALS['SITE_DB'];
    $db->tables['workflow_content'][0]['notes']='other review';
    try {workflow_update_handler();ck(false,'stale review accepted');}
    catch(FixtureStop $e){ck($e->getMessage()==='WARN WORKFLOW_CONFLICT' && !$db->effects,'protect intervening edit');}
    $GLOBALS['post']=['id'=>1,'name'=>'Second','points'=>'Translated 201','workflow_revision'=>workflow_definition_revision(1)];
    $db->tables['workflow_permissions'][0]['usergroup']=6;
    try {(new Module_admin_workflow())->edit_actualisation('1');ck(false,'stale admin edit accepted');}
    catch(FixtureStop $e){ck($e->getMessage()==='WARN WORKFLOW_CONFLICT' && !$db->effects,'protect changed grants');}
});
foreach (['workflow_content_status','workflow_content','videos'] as $stop) {
    tc('recover after '.$stop,function()use($stop){
        media_fixture('video');
        $db=$GLOBALS['SITE_DB'];
        $GLOBALS['post']['send_author']=1;
        revision_fixture();
        $db->interrupt=$stop;
        try {workflow_update_handler();ck(false,'interruption absent');}
        catch(FixtureStop $e){ck($e->getMessage()==='interrupted','expected interruption');}
        $db->interrupt=null;
        ck(workflow_pending(20)!==null && !$GLOBALS['effects'],'pending with no notice');
        $GLOBALS['post']['workflow_resume']=1;
        $GLOBALS['post']['workflow_notes']='unrelated new note';
        $GLOBALS['actor']=8;
        try {workflow_update_handler();ck(false,'other actor resumed');}
        catch(FixtureStop $e){ck($e->getMessage()==='WARN WORKFLOW_CONFLICT','actor bound');}
        $GLOBALS['actor']=2;
        $GLOBALS['permitted']=false;
        try {workflow_update_handler();ck(false,'permission lost');}
        catch(FixtureStop $e){ck($e->getMessage()==='WARN ACCESS_DENIED','permission rechecked');}
        $GLOBALS['permitted']=true;
        workflow_update_handler();
        ck(workflow_pending(20)===null && !$GLOBALS['effects'],'no recovery notice');
        ck(count(writes_to('workflow_content_status'))===1 && count(writes_to('videos'))===1,'no repeated writes');
        ck(count(writes_to('workflow_content'))===1 && !str_contains($db->tables['workflow_content'][0]['notes'],'unrelated'),'original decision only');
        try {workflow_update_handler();ck(false,'replayed');}
        catch(FixtureStop $e){ck($e->getMessage()==='WARN WORKFLOW_CONFLICT','done once');}
    });
}
foreach (['images','videos'] as $table) {
    tc('admin archive '.$table,function()use($table){
        media_fixture(substr($table,0,-1));
        $db=$GLOBALS['SITE_DB'];
        revision_fixture();
        $db->interrupt='workflow_content_status';
        try {workflow_update_handler();ck(false,'interruption absent');}
        catch(FixtureStop $e){ck($e->getMessage()==='interrupted','status interruption');}
        $db->interrupt=null;
        try {workflow_recovery_preview(20);ck(false,'reviewer archive');}
        catch(FixtureStop $e){ck($e->getMessage()==='WARN ACCESS_DENIED','administrator only');}
        $GLOBALS['actor']=9;
        $module=new Module_admin_workflow();
        $preview=$module->run_start('recover');
        ck($preview->name==='FORM_SCREEN' && workflow_pending(20)!==null,'read-only confirmation');
        $revision=$preview->params['HIDDEN']->params['value'];
        $db->tables[$table][0]['title']='Changed';
        try {workflow_abandon(20,$revision);ck(false,'stale archive');}
        catch(FixtureStop $e){ck($e->getMessage()==='WARN WORKFLOW_CONFLICT','preview expired');}
        $db->interrupt='workflow_recovery';
        try {workflow_abandon(20,workflow_recovery_preview(20)[0]);ck(false,'archive interruption absent');}
        catch(FixtureStop $e){ck($e->getMessage()==='interrupted','archive interruption');}
        $db->interrupt=null;
        $GLOBALS['actor']=2;
        $GLOBALS['post']['workflow_resume']=1;
        try {workflow_update_handler();ck(false,'archived decision resumed');}
        catch(FixtureStop $e){ck($e->getMessage()==='WARN WORKFLOW_CONFLICT','archive blocks resume');}
        $GLOBALS['actor']=9;
        $preview=$module->run_start('recover');
        $GLOBALS['post']=['abandon'=>1,'recovery_revision'=>$preview->params['HIDDEN']->params['value']];
        ck($module->run_start('recover')->name==='redirect','admin route');
        ck(workflow_pending(20)===null && count($db->tables['workflow_recovery'])===1,'archive once');
        ck(workflow_status_snapshot(20)[10]===[0,2] && !$GLOBALS['effects'] && !writes_to($table),'fresh review needed without publication');
        $GLOBALS['actor']=2;
    });
}
tc('legacy pending decision without a binding',function(){
    media_fixture('image');
    $db=$GLOBALS['SITE_DB'];
    $db->tables['workflow_content']=[];
    $db->tables['workflow_pending']=[['wp_content'=>20,'wp_plan'=>json_encode(['actor'=>2,'changes'=>[10=>1]])]];
    $GLOBALS['actor']=9;
    $preview=workflow_recovery_preview(20);
    ck($preview[2]===null,'no replacement target inferred');
    workflow_abandon(20,$preview[0]);
    ck(!workflow_pending(20) && count($db->tables['workflow_recovery'])===1 && !writes_to('images'),'no media change');
    $GLOBALS['actor']=2;
});
tc('stale writer after uninstall',function(){
    reset_fixture();
    unset($GLOBALS['SITE_DB']->tables['modules']);
    try {workflow_locked(function(){ck(false,'writer after uninstall');});ck(false,'no refusal');}
    catch(FixtureStop $e){ck($e->getMessage()==='WARN MISSING_RESOURCE','registration checked');}
});
foreach(['gallery','image','video'] as $type){
    tc('delete and restore '.$type,function()use($type){
        if ($type==='gallery') {reset_fixture();$GLOBALS['permitted']=true;} else {media_fixture($type);}
        $db=$GLOBALS['SITE_DB'];
        $table=$type==='gallery'?'galleries':$type.'s';
        $id=$db->tables['workflow_content'][0]['content_id'];
        revision_fixture();
        $db->interrupt='workflow_content_status';
        try {workflow_update_handler();ck(false,'missing interruption');}
        catch(FixtureStop $e){ck($e->getMessage()==='interrupted','interrupted');}
        $db->interrupt=null;
        $raw=workflow_pending(20);
        $GLOBALS['actor']=9;
        $saved=$db->tables[$table];
        $db->tables[$table]=[];
        $revision=workflow_recovery_preview(20)[0];
        $db->tables[$table]=$saved;
        try {workflow_abandon(20,$revision);ck(false,'restored item');}
        catch(FixtureStop $e){ck(workflow_pending(20)===$raw && $e->getMessage()==='WARN WORKFLOW_CONFLICT','restore invalidates confirmation');}
        $db->tables[$table]=[];
        $db->interrupt='workflow_recovery';
        try {remove_content_from_workflows($type,$id);ck(false,'archive write missing');}
        catch(FixtureStop $e){ck($e->getMessage()==='interrupted','archive interrupted');}
        $db->interrupt=null;
        $prior=$db->tables['workflow_content'][0]['notes'];
        $db->tables['workflow_content'][0]['notes']='Intervening edit';
        try {workflow_abandon(20,workflow_recovery_preview(20)[0]);ck(false,'changed archive');}
        catch(FixtureStop $e){ck($e->getMessage()==='WARN WORKFLOW_CONFLICT' && workflow_pending(20)===$raw,'archive mismatch retained');}
        $db->tables['workflow_content'][0]['notes']=$prior;
        workflow_abandon(20,workflow_recovery_preview(20)[0]);
        ck(count($db->tables['workflow_recovery'])===1 && json_decode($db->tables['workflow_recovery'][0]['wr_plan'],true)['pending']===$raw,'original decision preserved once');
        ck(!workflow_pending(20) && !$db->tables['workflow_content'] && !$db->tables['workflow_content_status'] && !$GLOBALS['effects'],'detached without notification');
        $GLOBALS['actor']=2;
    });
}
tc('noncanonical media keys',function(){
    media_fixture('video');
    foreach (array('07','7x','+7','7.0','0','-7','',str_repeat('9',30)) as $key) {
        ck(workflow_gallery_target('video',$key)===null,'not a media key');
    }
});
// Transform exact current Core source with real Core override machinery, never execute gallery operations.
core_function($root.'/sources/global.php','override_str_replace_exactly');source($root.'/sources/override_api.php');
foreach(array(array('sources_custom/galleries2.php','sources/galleries2.php','init__galleries2'),array('cms/pages/modules_custom/cms_galleries.php','cms/pages/modules/cms_galleries.php','init__cms__pages__modules_custom__cms_galleries'),array('site/pages/modules_custom/galleries.php','site/pages/modules/galleries.php','init__site__pages__modules_custom__galleries'))as$tr){source($root.'/'.$tr[0]);reset_fixture();$original=file_get_contents($root.'/'.$tr[1]);$fn=__NAMESPACE__.'\\'.$tr[2];foreach(array(false,true)as$installed){tc('override '.$tr[2].' '.json_encode($installed),function()use($tr,$original,$fn,$installed,$scratch){reset_fixture();$GLOBALS['SITE_DB']->installed=$installed;try{$out=$fn($original);if(!$installed){ck($out===$original,'uninstalled source unchanged');}else{ck($out!==$original,'installed source transformed');if($tr[2]==='init__galleries2'){ck(substr_count($out,"get_workflow_of_content('gallery', \$cat)")===4,'media inherit category on add and edit');}file_put_contents($scratch.'/'.str_replace('/','_',$tr[1]),$out);}$GLOBALS['override_results'][]=array('override'=>$tr[0],'installed'=>$installed,'result'=>'transformed','changed'=>$out!==$original);}catch(FixtureStop$e){ck($installed&&strpos($e->getMessage(),'CORRUPT_OVERRIDE')===0,'native override failure only');$GLOBALS['override_results'][]=array('override'=>$tr[0],'installed'=>$installed,'result'=>'native_override_failure','error'=>$e->getMessage());}});}}
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'harness_failures'=>$failures,'observed_unsupported_behaviors'=>$observed,'override_results'=>$override_results,'captured_missing_status_effects'=>$GLOBALS['observed_effects']??array(),'compatibility_accepted'=>false,'limits'=>'Actual candidate addon helpers/forms/registry/admin and unvalidated declarations, real Core CRUD/notification parents and override API/exact replacement helper against actual Core gallery sources. Native PHP strings/arrays only. All DB/schema/approval/validation/deletion/language/notification/member/form/redirect services captured; no SQL or real users/content/approvals/definition changes. Successful transformed source syntax checked separately, never gallery-executed. No real CMS/bootstrap/override-loader/Tempcode/install/FPM/browser/authorization/security/exploitability/visual/lifecycle acceptance. Diagnostic defects require #243 review; owner excluded pending repair/replacement; no selection addition.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
