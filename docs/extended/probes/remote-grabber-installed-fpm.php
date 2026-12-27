<?php
// Private disposable fixture. Keep outside the document root beside the isolated site.
if (!preg_match('/^fresh-rg200\.[A-Za-z0-9]+$/', basename(__DIR__))) exit;
if (PHP_SAPI !== 'fpm-fcgi' || !file_exists(__DIR__.'/db.sock') || !isset($_SERVER['RG200'])) exit;
$FILE_BASE=__DIR__.'/site';
chdir($FILE_BASE);
$RELATIVE_PATH='';
$GLOBALS['EXTERNAL_CALL']=true;
$action200=$_SERVER['RG200'];
require $FILE_BASE.'/sources/global.php';
function ok200($value,$label) {
    if (!$value) throw new RuntimeException($label);
    $GLOBALS['passed200'][]=$label;
}
function outcome200($s) {echo "\nRG200 ".json_encode(array(PHP_VERSION,$s,$GLOBALS['passed200']??array()))."\n";}
try {
    require_code('addons');
    $db200=$GLOBALS['SITE_DB'];
    $addon200='remote_content_grabber';
    $identity200=$db200->query('SELECT DATABASE() AS db_name, @@datadir AS dd, @@skip_networking AS offline')[0];
    ok200($identity200['db_name']==='fresh_rehearsal' && realpath($identity200['dd'])===__DIR__.'/db' && intval($identity200['offline'])===1,'private');
    if (in_array($action200, array('plan','linked','updated','resume','replay','restored','finish','rollback','conflict'),true)) {
        ok200(addon_installed($addon200,true),'registered');
        require_code($addon200);
        ok200(realpath((new ReflectionClass('RemoteContentGrabber'))->getFileName())===realpath($FILE_BASE.'/sources_custom/remote_content_grabber.php'),'loader');
        class InstalledRG200 extends RemoteContentGrabber {
            public $events = array();
            protected function log($message) { $this->events[] = $message; }
            protected function new_handle() {
                $ch = curl_init();
                $port = intval($_SERVER['RGPORT']);
                ok200(curl_setopt_array($ch, array(
                    CURLOPT_CONNECT_TO=>array('images.invalid:443:127.0.0.1:'.$port),
                    CURLOPT_CAINFO=>__DIR__.'/cert.pem',
                )), 'local TLS');
                return $ch;
            }
            protected function checkpoint($phase) {
                if ($phase === $_SERVER['RG200']) { throw new RuntimeException('fixture stop '.$phase); }
            }
        }
        $ver200 = PHP_MAJOR_VERSION . PHP_MINOR_VERSION;
        $batch200 = $_SERVER['RGBATCH'];
        ok200((bool)preg_match('/\A[a-f0-9]{8}\z/', $batch200), 'batch');
        $name200 = 'rg200_'.$batch200.'_'.$ver200;
        $dir200 = __DIR__.'/'.$name200;
        $options200 = array('db'=>$db200,'table'=>$name200,'content_field'=>'body','where'=>array('active'=>1),
            'start_from_id'=>1,'end_before_id'=>104,'local_save_path'=>'uploads/website_specific/'.$name200,
            'testing_mode'=>$action200==='plan','journal_dir'=>$dir200,
            'trusted_hosts'=>array('images.invalid'=>'8.8.8.8'),'url_patterns'=>array('^https://images\.invalid/.*$'));
        $worker200 = new InstalledRG200($options200);
        if ($action200==='plan') {
            ok200($worker200->run()===array('rows'=>103,'candidates'=>2),'plan');
        } elseif (in_array($action200, array('linked','restored','updated'), true)) {
            try {
                if ($action200==='restored') { $worker200->rollback($_SERVER['RGKEY']); }
                else { $worker200->run(); }
                throw new RuntimeException('did not stop');
            } catch (RuntimeException $ex200) {
                if ($ex200->getMessage() !== 'fixture stop '.$action200) { throw $ex200; }
                ok200(true, 'stopped');
            }
        } elseif ($action200==='replay') {
            $worker200->run();
            ok200($worker200->events===array(),'no replay work');
        } elseif ($action200==='conflict') {
            ok200($worker200->rollback($_SERVER['RGKEY'])==='conflict','preserved edit');
        } elseif ($action200==='rollback') {
            ok200($worker200->rollback($_SERVER['RGKEY'])==='reverted','rolled back');
        } else {
            $want200 = ($action200==='finish') ? 'reverted' : 'applied';
            ok200($worker200->recover($_SERVER['RGKEY'])===$want200,'recovered '.$want200);
        }
        outcome200('pass');
    }
} catch(Throwable $e) {outcome200(array(get_class($e),$e->getMessage(),basename($e->getFile()),$e->getLine()));}
