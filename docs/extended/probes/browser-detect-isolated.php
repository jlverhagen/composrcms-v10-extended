<?php
/** CLI-only browser parser and miniblock compatibility regression. No CMS/network/database. */
if (PHP_SAPI !== 'cli') { exit(2); }
error_reporting(E_ALL);
set_error_handler(function($n,$s,$f,$l) { if (error_reporting() & $n) { throw new ErrorException($s,0,$n,$f,$l); } return false; });
$root=$argv[1] ?? dirname(__DIR__,3); $mode=$argv[2] ?? 'fixed'; $checks=0; $diagnostics=array();
function check($ok,$label) { global $checks; if (!$ok) { throw new RuntimeException($label); } $checks++; }
function cms_version_number() { return 10.0; }
define('I_UNDERSTAND_SQL_INJECTION',1);define('I_UNDERSTAND_XSS',2);define('I_UNDERSTAND_PATH_INJECTION',4);
function i_solemnly_declare($flags) { check($flags===7,'declaration'); }
function require_code($name) { check($name==='browser_detect','parser requested'); }
function require_lang($name) { check($name==='browser_upgrade_suggest','language requested'); }
function do_lang($key,...$args) { $GLOBALS['lang_calls'][]=array($key,$args); return $key; }
function escape_html($text) { return htmlspecialchars($text,ENT_QUOTES,'UTF-8'); }
class BrowserFixtureTempcode { private $text; public function __construct($text){$this->text=$text;} public function evaluate_echo(){echo $this->text;} public function evaluate(){return $this->text;} }
function make_string_tempcode($text) { return new BrowserFixtureTempcode($text); }
function put_in_standard_box($text) { return new BrowserFixtureTempcode('BOX:'.$text->evaluate()); }
function attach_message($text,$type) { $GLOBALS['attached'][]=array($text->evaluate(),$type); }
require $root.'/sources_custom/browser_detect.php';
require $root.'/sources_custom/hooks/systems/addon_registry/browser_detect.php';
$r=new Hook_addon_registry_browser_detect();check(count($r->get_file_list())===4,'four payloads');
foreach($r->get_file_list() as $file){check(is_file($root.'/'.$file),'payload exists');}
check($r->get_version()===10.0 && $r->get_chmod_array()===array(),'registry defaults');
check($r->get_dependencies()['requires']===array(),'no dependencies');
$valid=array(
 array('Mozilla/5.0 (Windows NT 10.0) Firefox/123.0','Firefox'),
 array('Mozilla/5.0 (X11; Linux x86_64) Firefox/7.0','Firefox'),
 array('Mozilla/5.0 (Windows NT 10.0) Chrome/120.0.0.0 Safari/537.36','Chrome'),
 array('Mozilla/5.0 (Macintosh) Version/4.0 Safari/531.9','Safari'),
 array('Mozilla/5.0 (Windows NT 6.1; MSIE 8.0;)','Internet Explorer'),
 array('Opera/9.80 (Windows NT 6.0) Version/10.60','Opera'),
 array('Opera Mini/5.0','Opera Mini'),array('WebTV/2.6','WebTV'),
 array('BlackBerry9700/5.0.0.862','BlackBerry'),array('Googlebot/2.1','GoogleBot'),
 array('msnbot/2.0b','MSN Bot'),array('Slurp/3.0','Yahoo! Slurp'),
 array('W3C-checklink/4.81','W3C Validator'),array('W3C_Validator 1.3','W3C Validator'),
 array('NetPositive/2.2','NetPositive'),array('Galeon/2.0','Galeon'),
 array('Konqueror/4.1','Konqueror'),array('iCab/4.0','iCab'),array('OmniWeb/5.0','OmniWeb'),
 array('Phoenix/0.5','Phoenix'),array('Firebird/0.7','Firebird'),
 array('Firefox/2.0 Navigator/9.0','Netscape Navigator'),array('Netscape/7.0','Netscape Navigator'),
 array('Mozilla/5.0 Shiretoko/3.5','Shiretoko'),array('Mozilla/5.0 IceCat/3.6','IceCat'),
 array('NokiaN95/20.0 S60','Nokia S60 OSS Browser'),array('Lynx/2.8','Lynx'),
 array('Amaya/11.3','Amaya'),array('Mozilla/5.0','Mozilla'),
 array('iPhone Version/4.0 Mobile Safari/531','iPhone'),array('iPad Version/4.0 Safari/531','iPad'),
 array('iPod Version/4.0 Safari/531','iPod'),array('Android 2.2','Android'),
 array('Mozilla/4.0 (MSIE 6.0; AOL 9.0)','Internet Explorer')
);
foreach($valid as $case) {
 $b=new Browser($case[0]);check($b->getBrowser()===$case[1],'valid browser '.$case[0]);
 check(is_string($b->getVersion()) && is_string($b->getPlatform()),'parser text outputs');
 check($b->isBrowser($case[1]) && is_bool($b->isMobile()) && is_bool($b->isRobot()),'public queries');
 check(strpos((string)$b,'Browser Name:')!==false,'string summary');
}
unset($_SERVER['HTTP_USER_AGENT']);$b=new Browser();check($b->getBrowser()==='unknown' && $b->getUserAgent()==='','absent agent');
$_SERVER['HTTP_USER_AGENT']='';$b=new Browser();check($b->getVersion()==='unknown','empty agent');
$b->setUserAgent('Firefox/8.0');check($b->getBrowser()==='Firefox' && $b->getVersion()==='8.0','agent setter');
$b->setVersion('123.45.67');check($b->getVersion()==='123.45','version normalization');
$b->setAol(true);$b->setAolVersion('9.0!');check($b->isAol() && $b->getAolVersion()==='9.0','AOL setters');
$b->setPlatform('Linux');$b->setBrowser('Fixture');check($b->getPlatform()==='Linux' && $b->getBrowser()==='Fixture','metadata setters');
$b->reset();check(!$b->isAol() && $b->getBrowser()==='unknown','reset state');
$b->setUserAgent('Chrome/15.0 chromeframe');check($b->isChromeFrame(),'chrome frame');
// Exercise the HTML-only boundary with inert text, including entity-like input.
if ($mode !== 'baseline') {
    $agent = "Fixture <sample> & \"quoted\" 'single' &lt; Café";
    $_SERVER['HTTP_USER_AGENT'] = $agent;
    $summary = new Browser();
    $summary->setBrowser('Example & Co');
    $summary->setVersion('12.3');
    $summary->setPlatform('<Example>');
    $expected = "<strong>Browser Name:</strong>Example &amp; Co<br/>\n" .
                "<strong>Browser Version:</strong>12.3<br/>\n" .
                "<strong>Browser User Agent String:</strong>Fixture &lt;sample&gt; &amp; &quot;quoted&quot; &#039;single&#039; &amp;lt; Café<br/>\n" .
                "<strong>Platform:</strong>&lt;Example&gt;<br/>";
    check((string)$summary === $expected, 'summary markup and escaped request header');
    check((string)$summary === $expected, 'repeat rendering is stable');
    check($summary->getUserAgent() === $agent && $summary->getBrowser() === 'Example & Co' &&
          $summary->getPlatform() === '<Example>' && $summary->getVersion() === '12.3', 'unchanged parser fields');
    $custom = new class('Fixture') extends Browser {
        public function getVersion() { return 'version <one> & two'; }
    };
    check(strpos((string)$custom, 'version &lt;one&gt; &amp; two') !== false, 'custom version escaped');
    $summary->setUserAgent("before\xFF<after>");
    check(strpos((string)$summary, "before\xEF\xBF\xBD&lt;after&gt;") !== false, 'malformed UTF-8 substitution');
    unset($_SERVER['HTTP_USER_AGENT']);
}
$boundaries=array('BlackBerry','Googlebot','msnbot','Slurp','W3C-checklink','W3C_Validator','MSIE','MSPIE','Pocket','Chrome','WebTV','NetPositive','Galeon','Konqueror','iCab','Phoenix','Firebird','Amaya','Mozilla/4.0 AOL','Microsoft Internet Explorer','Safari','iPhone','iPad','iPod','Android','Firefox','Opera');
foreach($boundaries as $ua) {
 try { $b=new Browser($ua); check(is_string($b->getBrowser()) && is_string($b->getVersion()),'partial agent '.$ua); }
 catch(Throwable $e) { if($mode!=='baseline'){throw $e;} $diagnostics[$ua]=array('class'=>get_class($e),'message'=>$e->getMessage(),'line'=>$e->getLine()); }
}
function block_case($root,$ua,$map,$expected,$attach=false) {
 $_SERVER['HTTP_USER_AGENT']=$ua; $GLOBALS['attached']=array();$GLOBALS['lang_calls']=array();
 ob_start();try{require $root.'/sources_custom/miniblocks/browser_upgrade_suggest.php';}finally{$output=ob_get_clean();}
 check($output===($expected!=='' && !$attach ? 'BOX:'.$expected : ''),'block output '.$ua);
 check($GLOBALS['attached']===($expected!=='' && $attach ? array(array($expected,'warn')) : array()),'block attached '.$ua);
}
foreach(array(
 array('Firefox/7.0 Linux','UPGRADE_FIREFOX_LINUX'),array('Firefox/7.0 Windows','UPGRADE_FIREFOX'),
 array('Version/4.0 Safari/531 Macintosh','UPGRADE_SAFARI_MAC'),array('Version/4.0 Safari/531 Windows','UPGRADE_SAFARI'),
 array('Chrome/14.0 Linux','UPGRADE_CHROME_LINUX'),array('Chrome/14.0 Windows','UPGRADE_CHROME'),
 array('Opera/10.0','UPGRADE_OPERA')
) as $case){block_case($root,$case[0],array(),$case[1]);block_case($root,$case[0],array('attach'=>'1'),$case[1],true);}
foreach(array(5,6,7,8,9,10,11) as $version) {
 block_case($root,'MSIE '.$version.'.0',array('ie_needed'=>'12.0'),'UPGRADE_IE');
 $years=array(5=>'pre-2001',6=>'2001',7=>'2007',8=>'2009',9=>'2010',10=>'2012',11=>'2013');
 check($GLOBALS['lang_calls'][0][1]===array($years[$version]),'IE language year');
}
block_case($root,'Chrome/120.0 Safari/537',array(),'');
block_case($root,'Firefox/8.0',array(),'');
block_case($root,'Firefox/8.0',array('firefox_needed'=>'9.0'),'UPGRADE_FIREFOX');
block_case($root,'FixtureAgent',array(),'');
block_case($root,'Chrome/14.0',array('chrome_needed'=>'0'),'');
if($mode==='baseline'){check(count($diagnostics)>0,'expected baseline partial-agent errors');}
echo json_encode(array('php'=>PHP_VERSION,'mode'=>$mode,'checks'=>$checks,'valid_agents'=>count($valid),'partial_agents'=>count($boundaries),'block_cases'=>26,'diagnostics'=>$diagnostics),JSON_UNESCAPED_SLASHES)."\n";
