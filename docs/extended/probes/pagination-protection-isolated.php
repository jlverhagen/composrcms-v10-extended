<?php
/** Actual startup hook/Core integer getter; no site bootstrap or requests sent. */
if(PHP_SAPI!=='cli'){exit(2);} $root=$argv[1];$checks=0;$cases=0;$failures=array();
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];try{$f();}catch(Throwable $e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
function cms_version_number(){return 10.0;}
function require_code($s){ck($s==='failure','integer error dependency');}
function _param_invalid(...$args){throw new InvalidArgumentException('fixture invalid parameter');}
// Explicit __param adapter: actual Core getter is loaded below; this is not its real parser.
function __param($map,$key,$default,$integer){ck($integer===true,'integer parser request');if(!isset($map[$key])||$map[$key]===''){if($default===false){throw new InvalidArgumentException('fixture missing parameter');}return $default;}if(!is_string($map[$key])){throw new InvalidArgumentException('fixture scalar string required');}return $map[$key];}
$s=file_get_contents($root.'/sources/global2.php');preg_match('/function get_param_integer\(.*?\n\}/s',$s,$m);ck(isset($m[0]),'actual Core getter source');eval($m[0]);
require $root.'/sources_custom/hooks/systems/addon_registry/pagination_protection.php';require $root.'/sources_custom/hooks/systems/startup/param_restrict.php';
tc('registry',function()use($root){$r=new Hook_addon_registry_pagination_protection();$files=$r->get_file_list();ck(count($files)===2&&count(array_unique($files))===2,'two payloads');foreach($files as $f){ck(is_file($root.'/'.$f),'payload exists');}ck($r->get_version()===10.0&&$r->get_dependencies()===array('requires'=>array(),'recommends'=>array(),'conflicts_with'=>array()),'version and no dependencies');foreach(array('get_category','get_author','get_licence','get_description','get_default_icon')as $m){ck($r->$m()!=='','metadata');}ck($r->get_chmod_array()===array()&&$r->get_applicable_tutorials()===array()&&$r->get_copyright_attribution()===array(),'registry arrays');});
$values=array(array('0','0'),array('1','1'),array('99','99'),array('100','100'),array('101','100'),array('99999','100'),array('-101','-101'),array('+101','100'),array('00101','100'),array('100.9','100.9'),array('101.1','100'),array('1e2','1e2'),array('1.01e2','100'),array(' 101 ','100'),array('',''),array('abc','abc'),array('101/','101/'),array('101#x','101#x'),array(array('101'),array('101')),array(null,null),array(true,true),array(101,101),array(101.5,101.5));
foreach(array('max','max_rows','forum_max','maximum','not_pagination_maximum','MAX','Max','start',123,'')as $key){foreach($values as $pair){tc('cap '.json_encode(array($key,$pair[0])),function()use($key,$pair){$_GET=array($key=>$pair[0],'unrelated'=>'unchanged');$_POST=array('max'=>'999');$_REQUEST=array('max'=>'999');$expected=(in_array($key,array('max','max_rows','forum_max','maximum','not_pagination_maximum'),true))?$pair[1]:$pair[0];$h=new Hook_startup_param_restrict();$h->run(false,false,0);ck($_GET[$key]===$expected,'expected GET value');ck($_GET['unrelated']==='unchanged'&&$_POST===array('max'=>'999')&&$_REQUEST===array('max'=>'999'),'request scope');$once=$_GET;$h->run(true,true,0);ck($_GET===$once,'idempotent and micro boot call shape');});}}
foreach(array(array('max=1000',array('max'=>'100')),array('max=1&max=1000',array('max'=>'100')),array('max%5B%5D=1000',array('max'=>array('1000'))),array('max=%2B101',array('max'=>'100')),array('MAX=1000&start=1000',array('MAX'=>'1000','start'=>'1000')),array('max_rows=101&forum_max=250',array('max_rows'=>'100','forum_max'=>'100')),array('123=999',array(123=>'999')))as $fixture){tc('native parse '.$fixture[0],function()use($fixture){parse_str($fixture[0],$_GET);(new Hook_startup_param_restrict())->run();ck($_GET===$fixture[1],'native parsed query result');});}
foreach(array(array('101',100),array('100.9',100),array('101/',101),array('101#x',101),array('1e2',100),array('-10',-10),array('',25))as $pair){tc('actual Core getter '.$pair[0],function()use($pair){$_GET=array('max'=>$pair[0]);(new Hook_startup_param_restrict())->run();ck(get_param_integer('max',25)===$pair[1],'Core getter after cap');});}
tc('empty GET',function(){$_GET=array();(new Hook_startup_param_restrict())->run();ck($_GET===array(),'empty unchanged');});
// Synthetic routes. Exercise the opt-in path separately from the legacy matrix.
function running_script($name){return $name === $GLOBALS['script186'];}
function get_zone_name(){return 'forum';}
function get_page_name(){return 'topicview';}
$GLOBALS['script186'] = 'index';
$rules = array('topic_max' => 5);
foreach (array(
    array('3', '3'), array('005', '5'), array('6', '5'), array('12/', '5'),
    array('12#abc', '5'), array('3.99', '3'), array('12e8', '5'), array('1e500', '5'),
    array('0', '1'), array('-2', '1'), array('', '1'), array('abc', '1'), array(array('88'), '1'),
) as $pair) {
    tc('configured ' . json_encode($pair), function () use ($pair, $rules) {
        $GLOBALS['SITE_INFO']['pagination_protection_limits'] = array('forum:topicview' => $rules);
        $_GET = array('topic_max' => $pair[0], 'max_thread_depth' => '205', 'max' => '190');
        $_POST = $_REQUEST = $_GET;
        (new Hook_startup_param_restrict())->run(false, false, 0);
        ck(get_param_integer('topic_max') === intval($pair[1]), 'Core integer value');
        ck($_GET === array('topic_max' => $pair[1], 'max_thread_depth' => '205', 'max' => '190'), 'exact keys');
        ck($_POST['topic_max'] === $pair[0] && $_REQUEST === $_POST, 'other inputs unchanged');
    });
}
foreach (array(
    array('index', 'site:topicview', $rules, '100'),
    array('index', 'forum:topicview', array(), '250'),
    array('index', 'forum:topicview', array('topic_max' => 0), '100'),
    array('index', 'forum:topicview', array('topic_max' => '5'), '100'),
    array('index', 'forum:topicview', $rules + array('max_views' => 7), '100'),
    array('index', 'forum:topicview', array('topic_max' => 200), '200'),
    array('other', 'forum:topicview', $rules, '100'),
) as $case) {
    tc('routing ' . json_encode($case), function () use ($case) {
        $GLOBALS['script186'] = $case[0];
        $GLOBALS['SITE_INFO']['pagination_protection_limits'] = array($case[1] => $case[2]);
        $_GET = array('topic_max' => '250');
        (new Hook_startup_param_restrict())->run();
        ck($_GET === array('topic_max' => $case[3]), 'route, validation or exemption');
    });
}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'cases'=>$cases,'failures'=>$failures,'limits'=>'Actual addon registry/startup hook and extracted actual Core get_param_integer body with explicit __param/error/dependency fixtures. Native parse_str and PHP scalar/numeric/array conversions. Core startup three-argument call shape exercised directly; no actual CMS startup ordering/parser cache/HTTP/POST enforcement/SQL/result-limit/auth/install/FPM/browser/security acceptance. Legacy GET behavior preserved. Configured page cases use synthetic routing.'))."\n";exit($failures?1:0);
