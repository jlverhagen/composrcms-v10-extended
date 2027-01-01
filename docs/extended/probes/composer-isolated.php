<?php
/** Owned synthetic loader fixtures; no Composer executable, dependencies or CMS bootstrap. */
if (PHP_SAPI !== 'cli') { exit(2); }
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
$core = $argv[1]; $scratch = $argv[2]; $checks = 0; $cases = 0; $failures = array();
function ck($value, $message) { ++$GLOBALS['checks']; if (!$value) { throw new RuntimeException($message); } }
function tc($name, $call) { ++$GLOBALS['cases']; try { $call(); } catch (Throwable $e) { $GLOBALS['failures'][] = array('case'=>$name, 'error'=>get_class($e).': '.$e->getMessage()); } }
function cms_version_number() { return 10.0; }
function get_file_base() { return $GLOBALS['base']; }
function get_custom_file_base() { throw new RuntimeException('Unexpected custom-base lookup'); }
require $core.'/sources_custom/hooks/systems/addon_registry/composer.php';
require $core.'/sources_custom/hooks/systems/startup/composer.php';
$registry = new Hook_addon_registry_composer();
tc('registry metadata and exact ownership', function () use ($registry) {
    ck($registry->get_version()===10.01 && $registry->get_category()==='Development', 'version and category');
    ck($registry->get_author()==='ocProducts' && is_string($registry->get_licence()), 'author and licence');
    ck($registry->get_chmod_array()===array() && $registry->get_chmod_array(true)===array(), 'no permissions requested');
    ck($registry->get_applicable_tutorials()===array() && $registry->get_copyright_attribution()===array(), 'metadata arrays');
    ck($registry->get_dependencies()===array('requires'=>array(),'recommends'=>array(),'conflicts_with'=>array()), 'no bundled dependency requirements');
    ck($registry->get_file_list()===array('sources_custom/hooks/systems/addon_registry/composer.php','sources_custom/hooks/systems/startup/composer.php'), 'exact two payloads');
    ck(strpos($registry->get_description(),'autoload')!==false && str_ends_with($registry->get_default_icon(),'/tool.png'), 'description and core-owned icon');
});
function setup_fixture($mode) {
    $id=$GLOBALS['cases']; $root=$GLOBALS['scratch'].'/root '.$id.'/CMS';
    mkdir($root,0700,true); $GLOBALS['base']=$root; $GLOBALS['included']=0; $GLOBALS['loaded']=array();
    file_put_contents($root.'/composer.json', '{"require":{"fixture/vendor":"1.0.0"}}');
    file_put_contents($root.'/composer.lock', '{"fixture":"preserved"}');
    $cwd=$GLOBALS['scratch'].'/unrelated '.$id; mkdir($cwd,0700,true); chdir($cwd);
    mkdir($cwd.'/vendor');file_put_contents($cwd.'/vendor/autoload.php','<?php throw new RuntimeException("Wrong working-directory loader");');
    if ($mode!=='missing') { mkdir($root.'/vendor'); }
    if ($mode==='directory') { mkdir($root.'/vendor/autoload.php'); }
    if ($mode==='good') {
        $class='W15ComposerFixture'.$id;
        file_put_contents($root.'/vendor/Class.php','<?php class '.$class.' { public function value() { return "native SPL synthetic fixture"; } }');
        $loader='<?php $GLOBALS["included"]++; $GLOBALS["loaded"][]=__FILE__; spl_autoload_register(function($class) { if($class==='.var_export($class,true).') { require_once __DIR__."/Class.php"; } }); return (object)array("synthetic"=>true);';
        file_put_contents($root.'/vendor/autoload.php',$loader);$GLOBALS['fixture_class']=$class;
    }
    if ($mode==='throw') { file_put_contents($root.'/vendor/autoload.php','<?php throw new RuntimeException("Synthetic loader exception");'); }
    if ($mode==='invalid') { file_put_contents($root.'/vendor/autoload.php','<?php invalid PHP syntax !'); }
    $before=array();foreach(array('composer.json','composer.lock','vendor/autoload.php','vendor/Class.php') as $file) { if(is_file($root.'/'.$file))$before[$file]=hash_file('sha256',$root.'/'.$file); }
    return array($root,$before);
}
function unchanged($root,$before) { foreach($before as $file=>$sha)ck(hash_file('sha256',$root.'/'.$file)===$sha,'owned site file retained '.$file); }
foreach(array('missing','directory','good','throw','invalid') as $mode) {
    foreach(array(array(),array(false,false,0),array(true,false,0),array(false,true,0)) as $args) {
        tc('loader '.$mode.' '.json_encode($args),function () use ($mode,$args) {
            list($root,$before)=setup_fixture($mode);$hook=new Hook_startup_composer();$error=null;$value='not run';
            try { $value=$hook->run(...$args); } catch(Throwable $e) { $error=$e; }
            if ($mode==='throw' || $mode==='invalid') {
                $hook->run();
                ck($error===null && $value===null,'bootstrap survives a broken loader');
            } else {
                ck($error===null && $value===null,'hook completes without returned loader value');
                ck($GLOBALS['included']===($mode==='good'?1:0),'only root file included');
                if($mode==='good') {
                    ck($GLOBALS['loaded']===array($root.'/vendor/autoload.php'),'absolute root path, independent of cwd');
                    $name=$GLOBALS['fixture_class'];$object=new $name();ck($object->value()==='native SPL synthetic fixture','native SPL class loading');
                }
            }
            unchanged($root,$before);
        });
    }
}
tc('repeated run is idempotent',function () {
    list($root,$before)=setup_fixture('good');$hook=new Hook_startup_composer();$start=count(spl_autoload_functions());$hook->run();$hook->run(true,true,0);
    ck($GLOBALS['included']===1,'loader included once');
    ck(count(spl_autoload_functions())===$start+1,'one SPL registration');unchanged($root,$before);
});
class FixturePrior254 {}
tc('preloaded site loader and an existing class', function () {
    list($root, $before) = setup_fixture('good');
    $prior = static function ($name) {
        if ($name === $GLOBALS['fixture_class']) {
            class_alias(FixturePrior254::class, $name);
        }
    };
    spl_autoload_register($prior, true, true);
    try {
        $name = $GLOBALS['fixture_class'];
        ck(new $name() instanceof FixturePrior254, 'prior class resolves');
        require $root.'/vendor/autoload.php';
        $chain = spl_autoload_functions();
        (new Hook_startup_composer())->run();
        ck($GLOBALS['included'] === 1, 'preloaded file is not executed twice');
        ck(spl_autoload_functions() === $chain, 'bridge does not reorder existing loaders');
        ck(new $name() instanceof FixturePrior254, 'already resolved class stays in use');
        unchanged($root, $before);
    } finally {
        spl_autoload_unregister($prior);
    }
});
chdir($core);
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'limits'=>'Synthetic bridge only. No dependency installation or real package acceptance.'),JSON_PRETTY_PRINT)."\n";
exit(count($failures)?1:0);
