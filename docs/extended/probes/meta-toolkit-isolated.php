<?php
/** CLI-only source fixtures. Never bootstrap a site or open a database connection. */
if (PHP_SAPI !== 'cli') { exit(2); }
$source = $argv[1]; $sandbox = $argv[2]; $mode = $argv[3] ?? 'main';
$checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($ok, $message) { ++$GLOBALS['checks']; if (!$ok) { throw new RuntimeException($message); } }
function tc($name, $fn) { ++$GLOBALS['cases']; try { $fn(); } catch (Throwable $e) { $GLOBALS['failures'][] = array('case' => $name, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
function function_source($path, $name, $rename = null) {
    $s = file_get_contents($GLOBALS['source'] . '/' . $path);
    preg_match('/function ' . preg_quote($name, '/') . '\(/', $s, $m, PREG_OFFSET_CAPTURE);
    ck(isset($m[0]), 'source function ' . $name);
    $tokens = token_get_all('<?php ' . substr($s, $m[0][1])); $out = ''; $depth = 0; $started = false;
    foreach (array_slice($tokens, 1) as $t) {
        $out .= is_array($t) ? $t[1] : $t;
        if ($t === '{' || (is_array($t) && in_array($t[0], array(T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES)))) { ++$depth; $started = true; }
        if ($t === '}' && --$depth === 0 && $started) { break; }
    }
    if ($rename !== null) { $out = preg_replace('/function ' . preg_quote($name, '/') . '\(/', 'function ' . $rename . '(', $out, 1); }
    return $out;
}
function get_file_base() { return $GLOBALS['sandbox']; }
function get_custom_file_base() { return get_file_base(); }
function get_charset() { return 'utf-8'; }
function cms_version_number() { return 10.0; }
function require_code($code) { $GLOBALS['requires'][] = $code; }
function get_param_integer($key, $default = null) { return $GLOBALS['params'][$key] ?? $default; }
function get_param_string($key, $default = null) { return $GLOBALS['params'][$key] ?? $default; }
function post_param_integer($key, $default = null) { return $GLOBALS['post'][$key] ?? $default; }
function post_param_string($key, $default = null) { return $GLOBALS['post'][$key] ?? $default; }
function get_db_type() { return 'mysqli'; }
function get_db_site() { throw new RuntimeException('No real database credentials'); }
function get_db_site_user() { return 'fixture'; }
function get_db_site_host() { return 'offline.invalid'; }
function get_base_url() { return 'https://offline.invalid'; }
function get_domain() { return 'offline.invalid'; }
function get_site_name() { return 'Fixture'; }
function get_mime_type($ext, $download = false) { ck($ext === 'tar' && $download, 'TAR content type adapter'); return 'application/x-tar'; }
function fallback_lang() { return 'EN'; }
function get_lang_file_map($lang, $file, $ignore) { $p = get_file_base() . '/lang/' . $lang . '/' . $file . '.ini'; return is_file($p) ? (parse_ini_file($p, true, INI_SCANNER_RAW)['strings'] ?? array()) : array(); }
function get_value($key) { return null; }
function db_get_first_id() { return 1; }
function filter_naughty_harsh($s) { return $s; }
function collapse_1d_complexity($key, $rows) { return array_column($rows, $key); }
function find_all_hooks($system, $type) { return $GLOBALS['hooks'][$type] ?? array(); }
function object_factory($name, $ignore = false) { if ($name === 'Database_Static_mysqli') { return new MetaMysql(); } return new $name(); }
class Hook_addon_registry_fixture_core { public function get_file_list() { return array('sources/blocks/fixture.php', 'missing.php'); } }
class Hook_addon_registry_fixture_custom { public function get_file_list() { return array('sources_custom/blocks/fixture.php'); } }
class Hook_config_fixture { public function get_details() { return array('human_name' => 'CONFIG_OPTION_FIXTURE'); } }
class MetaDB {
    public $connection_write = array('fixture-connection');
    public function get_table_prefix() { return 'cms_'; }
    public function query_select($table, $fields, ...$rest) { ck($table === 'db_meta', 'metadata-only query'); if ($fields === array('DISTINCT m_table')) { return array_map(function ($t) { return array('m_table' => $t); }, $GLOBALS['tables']); } return $GLOBALS['metadata']; }
    public function query_delete(...$args) { $GLOBALS['deletes'][] = $args; }
    public function table_exists($table) { return in_array($table, array('cache', 'bank')); }
}
function i_solemnly_declare($flags) {}
function escape_header($s, $filename = false) { return $s; }
function escape_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function php_function_allowed($f) { return false; }
function cms_ob_end_clean() {}
function disable_php_memory_limit() {}
function get_sql_dump($file, $drops, $status, $skip, $only, $conn, $type) { ck(is_resource($file) && $drops && !$status && $skip === null && $only === null && $conn === null && $type === 'mysqli', 'Core exporter call contract'); fwrite($file, "FIXTURE SQL\n"); }
function tar_open($path, $mode) { $GLOBALS['tar_path'] = $path; ck($mode === 'wb', 'write TAR'); return 'captured-tar'; }
function tar_add_folder(...$args) { $GLOBALS['tar_folders'][] = $args; }
function tar_add_file(...$args) { $GLOBALS['tar_files'][] = $args; }
function tar_close($tar) { ck($tar === 'captured-tar', 'TAR close'); if ($GLOBALS['tar_path'] !== null) { file_put_contents($GLOBALS['tar_path'], 'FIXTURE TAR'); } }
function create_zip_file($files, $download) { ck($download === true, 'zip download'); $GLOBALS['zip_files'] = $files; }
function get_timezoned_date(...$args) { return 'fixture'; }
function get_screen_title(...$args) { return new MetaTemplate('title'); }
function make_string_tempcode($s) { return new MetaTemplate($s); }
function get_page_zone(...$args) { return 'adminzone'; }
function static_evaluate_tempcode($s) { return (string)$s; }
function symbol_tempcode(...$args) { return ''; }
function build_url(...$args) { return 'fixture-url'; }
class MetaTemplate { private $s; public function __construct($s) { $this->s=$s; } public function evaluate_echo() { echo $this->s; } public function __toString() { return $this->s; } }
function require_all_lang() {}
function find_all_langs() { return array('EN'=>true,'ZZ'=>true); }
function get_self_url(...$args) { return 'fixture-url'; }
function do_lang($s) { return $s; }
function integer_format($n) { return (string)$n; }
function check_master_password($p) { return $p === 'fixture-secret'; }
function warn_exit($s) { throw new RuntimeException($s); }
function deldir_contents(...$args) { $GLOBALS['removed_dirs'][] = $args; }
function delete_value($s) { $GLOBALS['removed_values'][]=$s; }
function persistent_cache_delete($s) { $GLOBALS['cache_removed'][]=$s; }
function http_download_file($url, ...$args) { $GLOBALS['http'][]=array($url,$args); $GLOBALS['HTTP_MESSAGE']=$GLOBALS['http_code']; file_put_contents(get_file_base().'/_config.php','fixture generated config'); return $GLOBALS['http_code']==='200' ? 'fixture success' : 'fixture failure'; }
function should_ignore_file($path, ...$args) { return in_array(basename($path),array('.','..')); }
foreach (array('I_UNDERSTAND_SQL_INJECTION'=>1,'I_UNDERSTAND_XSS'=>2,'I_UNDERSTAND_PATH_INJECTION'=>4,'IGNORE_CUSTOM_DIR_GROWN_CONTENTS'=>1,'IGNORE_NONBUNDLED_EXTREMELY_SCATTERED'=>2,'IGNORE_CUSTOM_ZONES'=>4,'IGNORE_CUSTOM_THEMES'=>8,'IGNORE_NON_EN_SCATTERED_LANGS'=>16,'IGNORE_BUNDLED_UNSHIPPED_VOLATILE'=>32,'IGNORE_USER_CUSTOMISE'=>64) as $n=>$v) { define($n,$v); }
foreach (array('init__database_relations','get_table_purpose_flags','get_table_descriptions','get_relation_map','table_has_purpose_flag') as $fn) { eval(function_source('sources/database_relations.php',$fn,in_array($fn,array('get_table_purpose_flags','get_table_descriptions','get_relation_map')) ? 'non_overridden__'.$fn : null)); }
init__database_relations();
require $source.'/sources/database/shared/mysql.php';
class MetaMysql extends Database_super_mysql { public function db_create_table($table, $fields, $db, $raw, $save=false) { ck($db === $GLOBALS['SITE_DB']->connection_write && is_string($raw) && $save===false, 'actual Core driver argument contract'); return parent::db_create_table($table,$fields,$db,$raw,$save); } }
require $source.'/sources_custom/database_relations.php';
eval(function_source('sources/lang_compile.php', '_get_lang_file_map'));
require $source.'/sources_custom/string_scan.php';
require $source.'/sources_custom/install_headless.php';
require $source.'/sources_custom/hooks/systems/addon_registry/meta_toolkit.php';
require $source.'/sources_custom/hooks/systems/page_groupings/meta_toolkit.php';
eval(function_source('data_custom/cleanout.php','cleanup'));
eval(function_source('delete_alien_files.php','force_keep'));
eval(function_source('delete_alien_files.php','do_dir'));
$GLOBALS['SITE_DB']=new MetaDB(); $GLOBALS['metadata']=array(); $GLOBALS['tables']=array(); $GLOBALS['hooks']=array(); $GLOBALS['params']=array(); $GLOBALS['post']=array();
$GLOBALS['requires']=array(); $GLOBALS['tar_folders']=array(); $GLOBALS['tar_files']=array(); $GLOBALS['zip_files']=array(); $GLOBALS['deletes']=array(); $GLOBALS['removed_dirs']=array(); $GLOBALS['removed_values']=array(); $GLOBALS['cache_removed']=array(); $GLOBALS['SITE_INFO']=array();
if ($mode === 'coverage') {
    $GLOBALS['params']['lang'] = 'ZZ';
    ob_start();
    require $source . '/adminzone/pages/minimodules_custom/string_scan.php';
    $html = ob_get_clean();
    $rows = meta_language_coverage('ZZ');
    ck($rows['a.ini'] === array(3, array('DUPLICATE'), array('EMPTY_VALUE'), array('EXTRA')), 'missing in first file, empty and zero distinct');
    ck($rows['b.ini'] === array(1, array(), array(), array()), 'present in second file');
    ck($rows['addon.ini'] === array(1, array('CUSTOM_ONLY'), array(), array()), 'custom reference');
    ck($rows['pack.ini'] === array(1, array(), array(), array()), 'custom language pack covers core');
    ck(!isset($rows['linked.ini']), 'linked file skipped');
    ck(strpos($html, 'a&amp;b.ini') !== false && strpos($html, 'a&b.ini') === false, 'escaped file');
    ck(strpos($html, 'PRIVATE_FIXTURE_VALUE') === false, 'values omitted');
    ck(strpos($html, 'File coverage for ZZ') !== false, 'selected language');
    $categories = array_merge($admin, $public, $shared, $unknown);
    ck(count(array_keys($categories, 'DUPLICATE', true)) === 1, 'one classification per key');
    echo 'Coverage OK ' . PHP_VERSION . PHP_EOL;
    exit();
}
if ($mode !== 'main') {
    register_shutdown_function(function () { file_put_contents(get_file_base().'/state.json',json_encode(array('checks'=>$GLOBALS['checks'],'tar_folders'=>$GLOBALS['tar_folders'],'tar_files'=>$GLOBALS['tar_files'],'zip_files'=>$GLOBALS['zip_files'],'requires'=>$GLOBALS['requires']))); });
    $_GET['testing']=1;
    $GLOBALS['tables']=array('sample','f_orphan');
    $GLOBALS['metadata']=array(array('m_table'=>'sample','m_name'=>'id','m_type'=>'*AUTO'));
    if ($mode==='upgrade') { $GLOBALS['params']['type']='go'; $GLOBALS['post']['cutoff_days']=100; $GLOBALS['post']['addon_fixture_core']=1; $GLOBALS['hooks']['addon_registry']=array('fixture_core'=>'sources'); }
    $pages=array('sql'=>'sql_dump','tar'=>'tar_dump','schema'=>'sql_schema_generate','schemas'=>'sql_schema_generate_by_addon','tables'=>'sql_show_tables_by_addon','strings'=>'string_scan','upgrade'=>'admin_generate_adhoc_upgrade');
    require $source.'/adminzone/pages/minimodules_custom/'.$pages[$mode].'.php'; exit();
}
tc('registry and menu',function () { $r=new Hook_addon_registry_meta_toolkit(); $files=$r->get_file_list(); ck(count($files)===15&&count(array_unique($files))===15,'15 unique payloads'); foreach($files as $f){ck(is_file($GLOBALS['source'].'/'.$f),'payload exists');} foreach(array('get_category','get_author','get_licence','get_description','get_default_icon') as $m){ck($r->$m()!=='','metadata');} ck($r->get_version()===10.0 && $r->get_dependencies()['requires']===array(),'registry contract'); $menu=(new Hook_page_groupings_meta_toolkit())->run(); ck(count($menu)===5,'five menu entries'); });
tc('actual Core metadata overrides',function () { ck(count(get_table_purpose_flags())>count(non_overridden__get_table_purpose_flags()),'extra table purpose flags'); ck((get_table_purpose_flags()['members_mentors'] & TABLE_PURPOSE__NON_BUNDLED)!==0,'mentor nonbundled flag'); ck(get_table_descriptions()===non_overridden__get_table_descriptions(),'description parity'); ck(get_relation_map()===non_overridden__get_relation_map(),'relation map parity'); });
tc('metadata grouping',function () { $GLOBALS['metadata']=array(array('m_table'=>'z','m_name'=>'id','m_type'=>'*AUTO'),array('m_table'=>'a','m_name'=>'name','m_type'=>'ID_TEXT')); $t=get_all_innodb_tables(); ck(array_keys($t)===array('a','z','anything'),'sorted metadata plus synthetic wildcard table'); ck($t['z']===array('id'=>'*AUTO'),'metadata field types'); });
foreach(array(0,1) as $custom){tc('addon table discovery '.$custom,function () use($custom){$GLOBALS['params']['include_custom']=$custom;$GLOBALS['tables']=array('sample','custom_table','f_orphan','orphan');$GLOBALS['hooks']['addon_registry']=array('fixture_core'=>'sources','fixture_custom'=>'sources_custom');$r=get_innodb_tables_by_addon();ck(in_array('sample',$r['fixture_core']),'core discovery');ck(isset($r['fixture_custom'])===($custom===1),'custom gate');ck(in_array('f_orphan',$r['core_cns'])&&in_array('orphan',$r['core']),'orphan classification');});}
foreach(array('present','missing') as $relation){tc('schema relation '.$relation,function ()use($relation){$GLOBALS['params']['include_custom']=0;$all=array('sample'=>array('id'=>'*AUTO','member'=>'MEMBER'),'f_members'=>array('id'=>'*AUTO'));if($relation==='missing'){unset($all['f_members']);}$sql=get_innodb_table_sql(array('sample'=>$all['sample']),$all);ck(strpos($sql,'CREATE TABLE cms_sample')!==false&&strpos($sql,'InnoDB')!==false,'actual Core generated table SQL');ck((strpos($sql,'REFERENCES cms_f_members')!==false)===($relation==='present'),'only available related table');});}
tc('language native recursion from unrelated cwd',function (){chdir(sys_get_temp_dir());$files=find_files_in_dir('site');sort($files);ck($files===array('site/nested/deep.php','site/top.php'),'absolute native directory recursion');ck(find_files_in_dir('missing-zone')===array(),'missing zone safe');$strings=find_strings($files);sort($strings);ck($strings===array('DEEP','PUBLIC','TEMPLATE'),'native source string scan');});
foreach(array(false,true) as $guess){foreach(array(false,true) as $exists){tc('language classification '.(int)$guess.(int)$exists,function ()use($guess,$exists){$GLOBALS['hooks']=array();$r=string_scan('ZZ',$guess,$exists);ck(count($r)===6,'classification tuple');ck(isset($r[4]['PUBLIC'])&&!isset($r[4]['DEEP']),'target language availability');ck($r[5]['PUBLIC']==='fixture.ini','source file ownership');$all=array_merge($r[0],$r[1],$r[2],$r[3]);ck(in_array('PUBLIC',$all)&&in_array('DEEP',$all),'classification retains existing strings');});}}
foreach(array(false,true) as $valid){tc('cleanup captured authorization '.(int)$valid,function ()use($valid){$GLOBALS['post']['password']=$valid?'fixture-secret':'wrong';$GLOBALS['hooks']=array();$GLOBALS['deletes']=array();$GLOBALS['removed_dirs']=array();try{cleanup();ck($valid,'invalid master password rejected');}catch(RuntimeException $e){if($valid){throw $e;}ck(strpos($e->getMessage(),'Access denied')!==false,'password rejection');}ck((count($GLOBALS['deletes'])>0)===$valid,'captured deletion calls gated');if($valid){ck(count($GLOBALS['removed_dirs'])===3,'three captured attachment/temp directories');ck(in_array(array('attachments'),$GLOBALS['deletes']),'attachments captured, never deleted');ck(in_array(array('bank'),$GLOBALS['deletes']),'aggressive table captured');}});}
foreach(array('200','500') as $status){foreach(array(false,true) as $index){tc('headless captured HTTP '.$status.(int)$index,function ()use($status,$index){file_put_contents(get_file_base().'/_config.php','original fixture config');$GLOBALS['http']=array();$GLOBALS['http_code']=$status;$ok=do_install_to('fixture_db','fixture_user','fixture_password','cms_',true,'cns',null,null,null,null,null,null,$index);ck($ok===($status==='200'),'HTTP result propagation');ck(file_get_contents(get_file_base().'/_config.php')==='original fixture config'&&!is_file(get_file_base().'/_config.php.bak'),'owned config restored');$calls=$GLOBALS['http'];ck(count($calls)===($status==='200'?10+(int)$index:1),'installer stages and optional index');if($status==='200'){ck($calls[1][1][4]['send_error_emails_ocproducts']==='0','legacy error email off');}});}}
tc('alien scanner suggests only',function (){$_SERVER['argv']=array('fixture');ck(force_keep('keep.php',array('keep.php'))&&force_keep('lang/EN/a.ini',array('#^lang/EN/#'))&&!force_keep('alien.txt',array()),'preservation rules');$GLOBALS['GFILE_ARRAY']=array();do_dir('scan/');ck(isset($GLOBALS['GFILE_ARRAY']['scan/alien.txt'])&&isset($GLOBALS['GFILE_ARRAY']['scan/nested/child.php']),'native recursive inventory');ck(is_file(get_file_base().'/scan/alien.txt'),'no deletion by inventory');});
tc('SQL exporter no shell path',function (){ $s=file_get_contents($GLOBALS['source'].'/adminzone/pages/minimodules_custom/sql_dump.php');ck(strpos($s,'shell_exec(')===false && strpos($s,'get_db_site_password(')===false,'no credential-bearing shell shortcut'); });
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'cases'=>$cases,'failures'=>$failures,'limits'=>'Actual addon helpers/minimodules and actual Core metadata/MySQL SQL generator with named DB/config/language/routing/Tempcode/HTTP/TAR/ZIP/export services. Native owned fixture file reads and config rename/restoration only. SQL never executed; shell export disabled. Cleanup calls captured; no real site bootstrap, database, backup/restore, installation, notification, auth/CSRF, override loader, FPM, browser or security acceptance.'))."\n";
exit($failures?1:0);
