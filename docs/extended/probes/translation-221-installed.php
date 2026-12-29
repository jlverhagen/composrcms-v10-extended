<?php
// Disposable MyISAM installation only, one request per invocation.
if (PHP_SAPI !== 'cli') {
    exit;
}
function verify221($ok, $label)
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
}
$FILE_BASE = dirname(__DIR__, 3);
$home = dirname($FILE_BASE);
verify221(preg_match('~^/var/tmp/lifecycle221\.[a-zA-Z0-9]{6}/core$~D', $FILE_BASE)
    && ini_get('mysqli.default_socket') === $home . '/db.sock'
    && count(file('/proc/net/dev')) === 3 && !function_exists('mail')
    && !ini_get('allow_url_fopen') && ini_get('sendmail_path') === '/bin/false'
    && fileowner($home) !== 0 && (fileperms($home) & 077) === 0, 'Isolation required');
chdir($FILE_BASE);
require $FILE_BASE . '/_config.php';
verify221($SITE_INFO['db_site'] === 'translation221' && $SITE_INFO['db_site_host'] === 'localhost'
    && $SITE_INFO['db_forums'] === 'translation221' && $SITE_INFO['db_forums_host'] === 'localhost', 'Private database required');
$private221 = new mysqli('localhost', $SITE_INFO['db_site_user'], $SITE_INFO['db_site_password'], 'translation221', 0, $home . '/db.sock');
verify221(realpath($private221->query('SELECT @@datadir')->fetch_row()[0]) === $home . '/db'
    && $private221->query("SELECT c_value FROM cms_config WHERE c_name='site_closed'")->fetch_row()[0] === '1', 'Unexpected database');
$private221->close();
unset($SITE_INFO);
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
$_SERVER['HTTP_HOST'] = 'translation221.invalid';
$action221 = $argv[1];
$_SERVER['REQUEST_METHOD'] = 'GET';
// Run with the named cURL functions disabled in php.ini. These local
// replacements never open a socket and accept only the synthetic fixture.
verify221(!function_exists('curl_init') && !function_exists('curl_exec'), 'Synthetic transport required');
$GLOBALS['sent221'] = 0;
if (!function_exists('curl_init')) {
    function curl_init($url) { return (object)['url'=>$url]; }
    function curl_setopt_array($h, $options) { $h->options = $options; return true; }
    function curl_getinfo($h, $field) { return 200; }
    function curl_exec($h) {
        $base = 'https://translation.googleapis.com/language/translate/v2';
        verify221(in_array('X-Goog-Api-Key: synthetic-key', $h->options[CURLOPT_HTTPHEADER], true),'synthetic only');
        if ($h->url === $base.'/languages') {
            $body = '{"data":{"languages":[{"language":"fr"},{"language":"en"}]}}';
        } else {
            verify221($h->url === $base && json_decode($h->options[CURLOPT_POSTFIELDS],true)['q'] === 'Salut','payload');
            ++$GLOBALS['sent221'];
            $body = '{"data":{"translations":[{"translatedText":"Hi221"}]}}';
        }
        return $h->options[CURLOPT_WRITEFUNCTION]($h,$body) === strlen($body);
    }
}
require $FILE_BASE . '/sources/global.php';
verify221(get_db_site() === 'translation221' && get_option('site_closed') === '1', 'Closed site required');
require_code('site');

$db = $GLOBALS['SITE_DB'];
require_code('addons');
require_code('addons2');
require_code('database_action');
require_code('config2');
// The fixture has two reviewed source directories outside the web root.
// Each operation runs in a new process to avoid reusing old registry code.
if (in_array($action221, ['build-old','build-new','load-old','load-new','remove','seed-old','verify-new'], true)) {
    require_code('abstract_file_manager');
    require_code('tar');
    require_code('files');
    $which = str_ends_with($action221, '-old') ? 'old' : 'new';
    $source = $home . '/' . $which;
    $archive = $home . '/' . $which . '.tar';
    $where = ['addon_name'=>'translation'];
    $installed = static function () use ($db,$where) {
        return $db->query_select_value_if_there('addons', 'addon_version', $where);
    };
    if (str_starts_with($action221,'build-')) {
        verify221(!file_exists($archive) && !file_exists('exports/addons/translation.tar'), 'fresh output');
        require $source . '/sources_custom/hooks/systems/addon_registry/translation.php';
        $hook = new Hook_addon_registry_translation();
        $files = $hook->get_file_list();
        verify221(count($files) === ($which === 'old' ? 5 : 9), 'registry count');
        $version = number_format($hook->get_version(), 2, '.', '');
        create_addon('translation.tar',$files,'translation','','',$hook->get_author(),'',$version,
            $hook->get_category(),'', $hook->get_licence(),$hook->get_description(),'exports/addons',null,$source);
        verify221(rename('exports/addons/translation.tar',$archive), 'private archive');
        $tar = tar_open($archive,'rb');
        $members = array_column(tar_get_directory($tar),'path');
        tar_close($tar);
        $expected = array_merge($files,['addon.inf']);
        sort($members);
        sort($expected);
        verify221($members === $expected, 'exact members');
        file_put_contents($archive.'.sha256',hash_file('sha256',$archive));
        echo "PASS $version archive ".count($members)." members\n";
    } elseif (str_starts_with($action221,'load-')) {
        verify221(realpath($archive) === $archive && hash_file('sha256',$archive) === file_get_contents($archive.'.sha256'), 'archive digest');
        install_addon('translation.tar', null, true, true, $archive);
        verify221(floatval($installed()) === ($which === 'old' ? 10.0 : 10.01), 'registered version');
        $rows = $db->query_select('addons_files',['filename'],$where);
        verify221(count($rows) === ($which === 'old' ? 5 : 9), 'registered inventory');
        foreach ($rows as $row) {
            $path = $row['filename'];
            verify221(is_file($path) && hash_file('sha256',$path) === hash_file('sha256',$source.'/'.$path), 'payload '.$path);
        }
        echo "PASS installed $which with exact bytes\n";
    } elseif ($action221 === 'seed-old') {
        verify221(floatval($installed()) === 10.0 && !$db->table_exists('translation_recent',true), 'legacy install');
        $db->query_insert('translation_cache', ['t_lang_from'=>'FR','t_lang_to'=>'EN','t_text'=>'Bonjour','t_context'=>2,'t_text_result'=>'Welcome']);
        echo "PASS historical row\n";
    } elseif ($action221 === 'remove') {
        verify221(floatval($installed()) === 10.01, 'remove candidate only');
        $paths = array_column($db->query_select('addons_files',['filename'],$where),'filename');
        verify221(count($paths) === 9,'complete installation');
        foreach ($paths as $path) {
            verify221(hash_file('sha256',$path) === hash_file('sha256',$source.'/'.$path),'preserve edited files');
        }
        uninstall_addon('translation');
        verify221($installed() === null && $db->query_select_value('translation_cache','COUNT(*)') === 1,'removal and history');
        foreach ($paths as $path) {
            verify221(!file_exists($path),'removed '.$path);
        }
        echo "PASS removed files with history intact\n";
    } else {
        verify221(floatval($installed()) === 10.01 && $db->table_exists('translation_recent',true)
            && $db->table_exists('translation_budget',true) && $db->query_select_value('translation_cache','COUNT(*)') === 1
            && get_option('translation_reader_requests') === '0', 'candidate state');
        echo "PASS upgraded schema, history and opt-in default\n";
    }
    exit;
}
require_code('translation');
require_code('tempcode_compiler');
require_code('hooks/systems/addon_registry/translation');
$registry = new Hook_addon_registry_translation();
function symbol221($string)
{
    return template_to_tempcode('{$PROVIDE_WITH_TRANSLATION,'.$string.',2,FR}')->evaluate();
}
if ($action221 === 'install') {
    verify221(!$db->table_exists('translation_cache', true), 'clean fixture required');
    reinstall_addon_soft('translation');
    verify221($db->query_select_value_if_there('addons','addon_name',['addon_name'=>'translation']) === 'translation', 'registered');
    verify221(get_option('translation_reader_requests') === '0', 'off by default');
    verify221(str_contains(do_lang('translation_reader:TRANSLATION_REVIEW'), 'Google'), 'language file');
    echo "PASS native install and configuration\n";
    exit;
}
verify221(addon_installed('translation') && defined('TRANS_TEXT_CONTEXT_html_inline'), 'startup');
verify221(user_lang() === 'EN', 'locale');
verify221(in_array(get_option('google_translate_api_key'), ['', 'synthetic-key'], true), 'synthetic fixture only');
$map = ['t_lang_from'=>'FR','t_lang_to'=>'EN','t_text'=>'Bonjour','t_context'=>2];
if ($action221 === 'legacy') {
    verify221($db->query_select_value('translation_cache','COUNT(*)') === 0, 'empty cache');
    $db->query_insert('translation_cache', $map + ['t_text_result'=>'Welcome']);
    $db->drop_table_if_exists('translation_recent');
    $db->drop_table_if_exists('translation_budget');
    $db->query_update('addons', ['addon_version'=>'10.00'], ['addon_name'=>'translation']);
    echo "PASS legacy schema fixture\n";
    exit;
}
if ($action221 === 'upgrade') {
    verify221(upgrade_addon_soft('translation') === 1, 'native upgrade');
    $registry->install(10.0);
    verify221($db->query_select_value('translation_cache','COUNT(*)') === 1, 'preserved legacy');
    echo "PASS upgrade and repeated install\n";
    exit;
}
if ($action221 === 'test') {
    set_option('translation_reader_requests', '0');
    set_option('google_translate_api_key', 'synthetic-key');
    register_shutdown_function(static function () {
        set_option('translation_reader_requests', '0');
        set_option('google_translate_api_key', '');
    });
    $legacy = symbol221('Bonjour');
    verify221(str_starts_with($legacy, 'Bonjour (<span lang="en-x-mtfrom-fr">Welcome</span> <a ') && str_contains($legacy, 'alt="Powered by Google Translate"'), 'exact legacy match');
    verify221(symbol221('bonjour') === 'bonjour', 'case sensitive');
    verify221(translate_text('Bonjour ',2,'FR','EN') === null, 'space sensitive');
    verify221(symbol221('Salut') === 'Salut', 'default disabled');
    set_option('translation_reader_requests','1');
    $html = symbol221('Salut');
    verify221(str_contains($html, 'Translate with Google') && str_contains($html, '24 hours'), 'review');
    verify221(preg_match('/name="csrf_token" value="([^"]+)"/', $html, $a)
        && preg_match('/name="translation_request" value="([^"]+)"/', $html, $b), 'native form');
    $_POST = ['csrf_token'=>$a[1],'translation_request'=>$b[1]];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    verify221(str_contains(symbol221('Salut'), 'Hi221'), 'confirmed translation');
    $result = $db->query_select('translation_recent',['*']);
    verify221(count($result) === 1 && strlen($result[0]['r_key']) === 64 && $result[0]['r_result'] === 'Hi221'
        && $result[0]['r_expires'] > time()+86000, 'new cache');
    set_option('translation_reader_requests','0');
    verify221(str_contains(symbol221('Salut'), 'Hi221') && $GLOBALS['sent221'] === 1,'warm hit');
    $db->query_update('translation_recent',['r_expires'=>time()-1],['r_key'=>$result[0]['r_key']]);
    verify221(symbol221('Salut') === 'Salut' && $db->query_select_value('translation_recent','COUNT(*)') === 0,'expiry');
    echo "PASS native Tempcode review, POST, cache hit, exact matching and expiry\n";
    exit;
}
if ($action221 === 'cleanup') {
    require_code('hooks/systems/cron/translation_expiry');
    foreach ([-60,3600] as $delta) {
        $db->query_insert('translation_recent',['r_key'=>hash('sha256',strval($delta)), 'r_expires'=>time()+$delta,'r_result'=>'test']);
    }
    $hook = new Hook_cron_translation_expiry();
    $hook->run();
    $hook->run();
    verify221($db->query_select_value('translation_recent','COUNT(*)') === 1, 'purge only expired');
    require_code('hooks/systems/cleanup/translation_recent');
    $clear = new Hook_cleanup_translation_recent();
    verify221($clear->info()['type'] === 'cache' && str_contains($clear->info()['title']->evaluate(), 'translations'), 'native cache action');
    $before = $db->query_select('translation_budget',['*']);
    $clear->run();
    $clear->run();
    verify221($db->query_select_value('translation_recent','COUNT(*)') === 0
        && $before === $db->query_select('translation_budget',['*']), 'bounded clear preserves usage');
    verify221($db->query_select_value('translation_cache','COUNT(*)') === 1,'legacy intact');
    echo "PASS expiry and native cache clear\n";
    exit;
}
if ($action221 === 'reinstall') {
    $before = $db->query_select('translation_budget',['*']);
    reinstall_addon_soft('translation');
    verify221($db->query_select('translation_budget',['*']) === $before
        && $db->query_select_value('translation_cache','COUNT(*)') === 1,'reinstall preserves existing data');
    echo "PASS soft reinstall preserves budget and historical translations\n";
    exit;
}
if ($action221 === 'prime') {
    // A single remaining daily request, independent of minute boundaries.
    $minute = intdiv(time(),60);
    $data = ['minute'=>$minute,'day'=>intdiv($minute,1440),'calls'=>499,'bytes'=>0,'actors'=>[]];
    $db->query_update('translation_budget',['b_revision'=>500,'b_data'=>json_encode($data)],['b_id'=>1]);
    echo "PASS primed daily limit\n";
    exit;
}
if ($action221 === 'reset-budget') {
    $db->query_update('translation_budget',['b_revision'=>0,'b_data'=>'{}'],['b_id'=>1]);
    echo "PASS fixture reset\n";
    exit;
}
if ($action221 === 'reserve') {
    echo translation_reserve(100) ? "RESERVED\n" : "LIMITED\n";
    exit;
}
throw new RuntimeException('Unexpected action');
