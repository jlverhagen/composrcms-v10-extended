<?php
namespace W15Static;
/** Actual addon source in a fixture namespace. Native source-file metadata uses owned scratch only. */
if (PHP_SAPI !== 'cli') { exit(2); }
$GLOBALS['root'] = $argv[1]; $GLOBALS['scratch'] = $argv[2]; $GLOBALS['checks'] = 0; $GLOBALS['cases'] = 0; $GLOBALS['failures'] = array(); $GLOBALS['generated'] = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new \ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new \RuntimeException($s); } }
function tc($s, $f) { ++$GLOBALS['cases']; $l = ob_get_level(); try { $f(); } catch (\Throwable $e) { while (ob_get_level() > $l) { ob_end_clean(); } $GLOBALS['failures'][] = array('case' => $s, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
class StreamStop extends \Exception {} class WarnStop extends \Exception {}
class Tempcode { public $text; public function __construct($s = '') { $this->text = $s; } public function evaluate() { return $this->text; } public function evaluate_echo() { echo $this->text; } }
class DatabaseFixture {
    public $calls = array(); public $missing = false;
    public function query_select($table, $fields, $where, $extra, $max) {
        $this->calls[] = array($table, $fields, $where); if ($this->missing) { return array(); }
        if ($table === 'attachments') { return array(array('id' => 4, 'a_url' => 'uploads/file.bin', 'a_thumb_url' => 'uploads/thumb.bin', 'a_original_filename' => "caf\xc3\xa9.bin")); }
        return array(array('id' => 4, 'url' => $GLOBALS['remote_file'] ? 'https://remote.invalid/file.bin' : 'uploads/file.bin', 'original_filename' => "caf\xc3\xa9.bin"));
    }
}
class ForumFixture { public function get_theme($s) { return $GLOBALS['theme']; } public function get_guest_id() { return 0; } }
function load_source($path, $entry = false) {
    $code = ''; foreach (token_get_all(file_get_contents($path)) as $t) {
        if (is_array($t) && $t[0] === T_OPEN_TAG) { continue; }
        if ($entry && is_array($t) && $t[0] === T_EXIT) { $code .= 'throw new StreamStop'; } else { $code .= is_array($t) ? $t[1] : $t; }
    }
    eval('namespace ' . __NAMESPACE__ . ';' . $code);
}
function cms_version_number() { return 10.0; }
function i_solemnly_declare($x) { ck($x === 7, 'declaration'); }
function disable_php_memory_limit() { $GLOBALS['effects']['limits'][] = true; }
function php_function_allowed($s) { return false; }
function require_code($s) { $GLOBALS['effects']['requires'][] = $s; }
function require_lang($s) { $GLOBALS['effects']['langs'][] = $s; }
function addon_installed($s) { return $GLOBALS['staff']; }
function get_option($s) { return $GLOBALS['options'][$s] ?? ''; }
function set_option($s, $v) { $GLOBALS['effects']['settings'][] = array($s, $v); }
function get_param_integer($s, $default = 0) { return $GLOBALS['params'][$s] ?? $default; }
function get_param_string($s, $default = '') { return $GLOBALS['params'][$s] ?? $default; }
function warn_exit($s) { throw new WarnStop($s); }
function get_site_name() { return 'Fixture Site'; }
function get_charset() { return 'UTF-8'; }
function escape_html($s) { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function escape_header($s, $filename) { return $s; }
function header($s) { $GLOBALS['effects']['headers'][] = $s; }
function mixed() { return null; }
function get_forum_type() { return $GLOBALS['forum_type']; }
function get_base_url() { return 'https://fixture.invalid'; }
function get_file_base() { return $GLOBALS['scratch']; }
function get_custom_file_base() { return $GLOBALS['scratch']; }
function get_page_zone(...$args) { return 'adminzone'; }
function make_string_tempcode($s) { return new Tempcode($s); }
function static_evaluate_tempcode($s) { return $s->evaluate(); }
function get_screen_title($s, $translate) { return new Tempcode($s); }
function get_member() { return $GLOBALS['member']; }
function create_session($id) { $GLOBALS['effects']['sessions'][] = $id; $GLOBALS['member'] = $id; }
function clear_permissions_runtime_cache() { $GLOBALS['effects']['permissions'][] = true; }
function retrieve_sitemap_node(...$args) { $GLOBALS['effects']['sitemap'][] = $args; if ($GLOBALS['sitemap_throw']) { throw new \RuntimeException('fixture sitemap failure'); } _page_link_to_static(array('page_link' => ':start', 'extra_meta' => array('add_date' => 1, 'edit_date' => 2))); }
function get_directory_contents($path, ...$args) {
    if (strpos($path, '/lang_custom/') !== false) { return strpos($path, '/UT') !== false ? array('a') : array('a','b','c','d','e'); }
    if (substr($path, -8) === '/uploads') { return array('images','downloads','attachments','attachments_thumbs','misc'); }
    return array('fixture.css','fixture.js','not-exported.php');
}
function find_all_langs() { return $GLOBALS['langs']; }
function fallback_lang() { return 'EN'; }
function get_zone_default_page($zone) { return 'start'; }
function page_link_decode($link) { $a = array('page' => 'start'); $parts = explode(':', $link); if (isset($parts[1]) && $parts[1] !== '') { $a['page'] = $parts[1]; } foreach ($parts as $p) { if (strpos($p, '=') !== false) { list($k,$v) = explode('=', $p, 2); $a[$k]=$v; } } return array('', $a, ''); }
function _build_url($a, $zone, ...$rest) { return get_base_url() . '/' . $GLOBALS['target_path'] . ($GLOBALS['query_url'] ? '?dynamic=1' : (isset($a['keep_lang']) ? '?keep_lang=' . $a['keep_lang'] . '&max=10000' : '')); }
function build_url($a, $zone, ...$rest) { return new Tempcode(get_base_url() . '/mailer_temp.htm'); }
function get_session_cookie() { return 'fixture_session'; }
function get_rand_password() { return 'synthetic-cookie'; }
function http_download_file(...$args) { $GLOBALS['effects']['http'][] = $args; if (strpos($args[0], 'mailer_temp') !== false) { return $GLOBALS['mailer_fail'] ? null : '<html><head><title>Old</title></head><body>' . $GLOBALS['last_generated'] . '</body></html>'; } return $GLOBALS['http_data']; }
function preg_replace_callback($pattern, $callback, $text) { return \preg_replace_callback($pattern, __NAMESPACE__ . '\\' . $callback, $text); }
function url_is_local($s) { return strpos($s, 'http://') !== 0 && strpos($s, 'https://') !== 0; }
function tar_open($path, $mode) { $GLOBALS['effects']['tar_open'][] = array($path,$mode); return array('directory' => array()); }
function tar_add_file(&$tar, $path, $data, $mode, $mtime, $from_file, ...$rest) { $tar['directory'][] = array('path' => $path); $GLOBALS['effects']['files'][] = array($path,$data,$mode,$mtime,$from_file); }
function tar_add_folder(...$args) { $GLOBALS['effects']['folders'][] = $args; }
function tar_close($tar) { $GLOBALS['effects']['tar_close'][] = true; }
function cms_tempnam() { return get_custom_file_base() . '/fixture-export.tar'; }
function file_exists($path) { if (strpos($path, '/data_custom/sitemaps/') !== false) { return $GLOBALS['has_sitemap']; } return false; }
function mkdir(...$args) { $GLOBALS['effects']['mkdir'][] = $args; return true; }
function fix_permissions($s) { $GLOBALS['effects']['fix'][] = $s; }
function sync_file($s) { $GLOBALS['effects']['sync'][] = $s; }
function tar_extract_to_folder(...$args) { $GLOBALS['effects']['extract'][] = $args; }
function unlink($s) { $GLOBALS['effects']['unlink'][] = $s; return true; }
function cms_file_put_contents_safe($path, $data, $flags) { $GLOBALS['effects']['writes'][] = $path; $GLOBALS['last_generated'] = $data; $hash = sha1($data); if (!isset($GLOBALS['generated'][$hash])) { $p = $GLOBALS['scratch'] . '/generated-' . $hash . '.php'; \file_put_contents($p, $data); $GLOBALS['generated'][$hash] = $p; } }
function do_lang($s, ...$args) { if ($s === 'UNKNOWN') { return 'Unknown'; } if ($s === 'CONTACT_US_NOTIFICATION_SUBJECT') { return 'Contact xxx'; } if ($s === 'CONTACT_US_NOTIFICATION_MESSAGE') { return 'From aaa: bbb'; } return $s; }
function comcode_to_clean_text($s) { return $s; }
foreach (array('I_UNDERSTAND_SQL_INJECTION'=>1,'I_UNDERSTAND_XSS'=>2,'I_UNDERSTAND_PATH_INJECTION'=>4,'SITEMAP_GATHER_TIMES'=>1,'SITEMAP_GEN_CHECK_PERMS'=>2,'FILE_WRITE_FIX_PERMISSIONS'=>1) as $k=>$v) { define($k,$v); }
load_source($GLOBALS['root'] . '/sources_custom/static_export.php');
load_source($GLOBALS['root'] . '/sources_custom/hooks/systems/addon_registry/static_export.php');
load_source($GLOBALS['root'] . '/sources_custom/hooks/systems/page_groupings/static_export.php');
function reset_fixture() {
    $GLOBALS['effects'] = array_fill_keys(array('limits','requires','langs','settings','headers','sessions','permissions','sitemap','http','tar_open','files','folders','tar_close','mkdir','fix','sync','extract','unlink','writes'), array());
    $GLOBALS['SITE_DB'] = new DatabaseFixture(); $GLOBALS['FORUM_DRIVER'] = new ForumFixture(); $GLOBALS['STATIC_EXPORT_TAR'] = array('directory'=>array()); $GLOBALS['STATIC_EXPORT_WARNINGS'] = array();
    $GLOBALS['params'] = array('do__headers'=>0); $GLOBALS['staff'] = true; $GLOBALS['options'] = array('url_scheme'=>'HTM','staff_address'=>'staff@example.invalid','website_email'=>'site@example.invalid','detect_lang_browser'=>'1');
    $GLOBALS['langs'] = array('EN'=>true); $GLOBALS['theme']='default'; $GLOBALS['forum_type']='none'; $GLOBALS['member']=7; $GLOBALS['sitemap_throw']=false; $GLOBALS['query_url']=false; $GLOBALS['target_path']='docs/browse.htm'; $GLOBALS['remote_file']=false; $GLOBALS['mailer_fail']=false; $GLOBALS['has_sitemap']=false;
    $GLOBALS['http_data']='<html><head><base href="https://fixture.invalid/" /></head><body><form action="x.php" method="post"></form><script src="https://fixture.invalid/ajax.js"></script></body></html>';
}
function run_entry() { ob_start(); try { load_source($GLOBALS['root'] . '/adminzone/pages/minimodules_custom/static_export.php', true); } catch (StreamStop $e) {} finally { $out=ob_get_clean(); } return $out; }
function own_files() { if (!\is_dir($GLOBALS['scratch'] . '/uploads/catalogues')) { \mkdir($GLOBALS['scratch'] . '/uploads/catalogues',0700,true); } foreach (array('uploads/file.bin','uploads/thumb.bin','uploads/catalogues/item.bin') as $p) { \file_put_contents($GLOBALS['scratch'].'/'.$p,'owned fixture'); } }
function files_named($name) { return array_values(array_filter($GLOBALS['effects']['files'],function($f)use($name){return $f[0]===$name;})); }
tc('registry/menu',function(){reset_fixture();$r=new Hook_addon_registry_static_export();ck(count($r->get_file_list())===4,'four payloads');ck($r->get_dependencies()['requires']===array('staff_messaging'),'staff dependency');ck($r->get_version()===10.0 && $r->get_chmod_array()===array(),'metadata');foreach(array('get_author','get_category','get_description','get_licence','get_default_icon')as$m){ck($r->$m()!=='','metadata text');}$links=(new Hook_page_groupings_static_export())->run();ck(count($links)===2 && $links[1][2][1]['dir']==='1','menu stream/directory links');});
foreach(array('','abc',"a\x00\x1f\x7f\x80\xc3\xa9.txt")as$name){tc('ascii '.bin2hex($name),function()use($name){$out=_static_export_make_ascii($name);ck(strlen($out)===strlen($name),'byte count retained');for($i=0;$i<strlen($name);$i++){ck($out[$i]===((ord($name[$i])<32||ord($name[$i])>127)?'_':$name[$i]),'native byte boundary');}});}
foreach(array('attachment','dload','catalogue_file')as$type){foreach(array(false,true)as$save){foreach(array('existing','missing_row','missing_file','remote')as$mode){tc('dependency '.json_encode(array($type,$save,$mode)),function()use($type,$save,$mode){reset_fixture();own_files();$GLOBALS['params']['save__deps_files']=$save?1:0;$GLOBALS['SITE_DB']->missing=$mode==='missing_row';$GLOBALS['remote_file']=$mode==='remote';if($mode==='missing_file'){\unlink($GLOBALS['scratch'].'/uploads/file.bin');\unlink($GLOBALS['scratch'].'/uploads/catalogues/item.bin');}$url='https://fixture.invalid/'.$type.'.php?id=4';$m=array('"'.$url.'"',$url,$type,$type==='catalogue_file'?'item.bin':'4','original.bin');$out=_static_export_scriptrep_callback($m);$missing=($mode==='missing_row'&&$type!=='catalogue_file')||($mode==='missing_file'&&$save);if($missing){ck($out==='"'.$url.'"'&&$GLOBALS['effects']['files']===array(),'unresolved source preserved');}elseif($mode==='remote'&&$type==='dload'){ck($out==='"https://remote.invalid/file.bin"'&&$GLOBALS['effects']['files']===array(),'remote retained');}else{ck(strpos($out,'/'.$type.'.php')===false,'dependency URL rewritten');ck(count($GLOBALS['effects']['files'])===($save?1:0),'archive capture gate');if($save){ck($GLOBALS['effects']['files'][0][4]===true && \is_file($GLOBALS['effects']['files'][0][1]),'owned source path archived');}}});}}}
tc('attachment thumbnail',function(){reset_fixture();own_files();$u='https://fixture.invalid/attachment.php?id=4&thumb=1';$out=_static_export_scriptrep_callback(array('"'.$u.'"',$u,'attachment','4'));ck(strpos($out,'thumbnail__4__')!==false && substr($GLOBALS['effects']['files'][0][1],-9)==='thumb.bin','thumbnail selection');});
foreach(array('null','self','filter','query','http_fail','duplicate','optional_dates','normal')as$mode){tc('sitemap callback '.$mode,function()use($mode){reset_fixture();$node=array('page_link'=>':start','extra_meta'=>array('add_date'=>1,'edit_date'=>2));if($mode==='null'){$node['page_link']=null;}if($mode==='self'){$node['page_link']='adminzone:static_export';}if($mode==='filter'){$GLOBALS['params']['only_page_links']=':other';}if($mode==='query'){$GLOBALS['query_url']=true;}if($mode==='http_fail'){$GLOBALS['http_data']=null;}if($mode==='duplicate'){$GLOBALS['STATIC_EXPORT_TAR']['directory'][]=array('path'=>'docs/browse.htm');}if($mode==='optional_dates'){unset($node['extra_meta']);}_page_link_to_static($node);$kept=in_array($mode,array('optional_dates','normal'),true);ck(count($GLOBALS['effects']['files'])===($kept?1:0),'callback no-op/filter/export');if($kept){$out=$GLOBALS['effects']['files'][0][1];ck(strpos($out,'<base ')===false&&strpos($out,'action="../mailer.php"')!==false,'actual regex form/base rewriting');ck(count($GLOBALS['STATIC_EXPORT_WARNINGS'])===2,'form/AJAX warnings');}});}
foreach(array(0,1)as$dir){foreach(array(0,1)as$guess){tc('date mode '.$dir.$guess,function()use($dir,$guess){reset_fixture();$GLOBALS['params']+=array('dir'=>$dir,'guess_dates'=>$guess);_page_link_to_static(array('page_link'=>':start','extra_meta'=>array('add_date'=>1,'edit_date'=>2)));$mtime=$GLOBALS['effects']['files'][0][3];ck(($mtime===2)===($dir===0&&$guess===1),'current date semantics preserved');});}}
foreach(array('staff','scheme','stats','closed','feedback','preview')as$mode){tc('preflight '.$mode,function()use($mode){reset_fixture();if($mode==='staff'){$GLOBALS['staff']=false;}if($mode==='scheme'){$GLOBALS['options']['url_scheme']='RAW';}if($mode==='stats'){$GLOBALS['options']['show_inline_stats']='1';}if($mode==='closed'){$GLOBALS['options']['site_closed']='1';}if($mode==='feedback'){$GLOBALS['options']['is_on_comments']='1';}if($mode==='preview'){$GLOBALS['options']['enable_previews']='1';}try{run_entry();throw new \RuntimeException('expected preflight stop');}catch(WarnStop$e){ck($GLOBALS['effects']['tar_open']===array(),'preflight before archive');ck(count($GLOBALS['effects']['settings'])===($mode==='staff'?0:($mode==='feedback'?3:1)),'existing persistent settings side effects captured, NOT accepted as safe');if($mode==='closed'){ck($GLOBALS['effects']['settings']===array(array('site_closed','0')),'existing site-open behavior reproduced in fixture only');}}});}
foreach(array(0,1)as$dir){foreach(array(false,true)as$multi){foreach(array(false,true)as$mailfail){tc('entry export '.json_encode(array($dir,$multi,$mailfail)),function()use($dir,$multi,$mailfail){reset_fixture();$GLOBALS['params']['dir']=$dir;$GLOBALS['mailer_fail']=$mailfail;$GLOBALS['theme']='fixture';$GLOBALS['has_sitemap']=true;if($multi){$GLOBALS['langs']=array('EN'=>true,'FR'=>true,'UT'=>true);}$out=run_entry();ck($GLOBALS['effects']['settings']===array(),'ready export no settings change');ck($GLOBALS['effects']['sessions']===array(0,7)&&$GLOBALS['member']===7,'normal guest switch/restoration captured');ck(count($GLOBALS['effects']['sitemap'])===1&&count($GLOBALS['effects']['extract'])===($dir?1:0),'sitemap/extraction capture');ck(count(files_named('robots.txt'))===1&&count(files_named('.htaccess'))===1,'generated controls captured');$mailers=array_filter($GLOBALS['effects']['files'],function($f){return substr($f[0],-10)==='mailer.php';});ck(count($mailers)===($mailfail?0:($multi?2:1)),'mailer HTTP success/failure gate');ck(count($GLOBALS['effects']['writes'])===($multi?2:1),'temporary page writes captured');ck(count($GLOBALS['effects']['unlink'])===($multi?2:1)+($dir?1:0),'temporary cleanup captured only');if($mailfail){ck(strpos(implode('|',$GLOBALS['STATIC_EXPORT_WARNINGS']),'Could not download')!==false,'HTTP failure logged');}ck($dir===0||strpos($out,'SUCCESS')!==false,'directory status');});}}}
tc('entry saves disabled',function(){reset_fixture();$GLOBALS['params']+=array('save__pages'=>0,'save__uploads'=>0,'save__mailer'=>0,'save__redirects'=>0,'save__htaccess'=>0,'save__warnings'=>0);run_entry();ck($GLOBALS['effects']['http']===array()&&$GLOBALS['effects']['writes']===array()&&$GLOBALS['effects']['folders']===array(),'disabled stages inert');ck(count($GLOBALS['effects']['files'])===1&&$GLOBALS['effects']['files'][0][0]==='robots.txt','robots still generated');});
tc('existing exceptional guest restoration gap',function(){reset_fixture();$GLOBALS['sitemap_throw']=true;try{run_entry();}catch(\RuntimeException$e){ck($e->getMessage()==='fixture sitemap failure'&&$GLOBALS['effects']['sessions']===array(0)&&$GLOBALS['member']===0,'known missing finally reproduced only, deferred #210');}});
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$GLOBALS['checks'],'cases'=>$GLOBALS['cases'],'failures'=>$GLOBALS['failures'],'generated_mailer_files'=>array_values($GLOBALS['generated']),'limits'=>'Actual four addon sources in fixture namespace. Only native regex/string/date/owned-file metadata and generated PHP syntax; SQL/config/session/HTTP/sitemap/TAR/headers/temp writes/deletes/directory extraction/mail/UI are captured adapters. Entry exit is replaced by fixture exception; callback string namespace resolved by fixture dispatcher. No real CMS/FPM/browser/SQL/export archive/extraction/site changes/guest privacy/path/mail/security or deployment acceptance. Existing auto-open/settings and exceptional guest gap preserved and logged #210.'),JSON_PRETTY_PRINT)."\n";
exit(count($GLOBALS['failures'])?1:0);
