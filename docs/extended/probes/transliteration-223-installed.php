<?php
// Disposable MyISAM installation only, one request per invocation.
if (PHP_SAPI !== 'cli' && !(PHP_SAPI === 'cgi-fcgi' && getenv('MONIKER223_STEP') === 'redirect' && empty($_SERVER['REMOTE_ADDR']))) {
    exit;
}
function verify223($ok, $label)
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
}
$FILE_BASE = dirname(__DIR__, 3);
$home = dirname($FILE_BASE);
verify223(preg_match('~^/var/tmp/lifecycle221\.[a-zA-Z0-9]{6}/core$~D', $FILE_BASE)
    && ini_get('mysqli.default_socket') === $home . '/db.sock'
    && count(file('/proc/net/dev')) === 3 && !function_exists('mail')
    && !ini_get('allow_url_fopen') && ini_get('sendmail_path') === '/bin/false'
    && fileowner($home) !== 0 && (fileperms($home) & 077) === 0, 'Isolation required');
chdir($FILE_BASE);
require $FILE_BASE . '/_config.php';
verify223($SITE_INFO['db_site'] === 'translation221' && $SITE_INFO['db_site_host'] === 'localhost'
    && $SITE_INFO['db_forums'] === 'translation221' && $SITE_INFO['db_forums_host'] === 'localhost', 'Private database required');
$private221 = new mysqli('localhost', $SITE_INFO['db_site_user'], $SITE_INFO['db_site_password'], 'translation221', 0, $home . '/db.sock');
verify223(realpath($private221->query('SELECT @@datadir')->fetch_row()[0]) === $home . '/db'
    && $private221->query("SELECT c_value FROM cms_config WHERE c_name='site_closed'")->fetch_row()[0] === '1', 'Unexpected database');
$private221->close();
unset($SITE_INFO);
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
$_SERVER['HTTP_HOST'] = 'translation221.invalid';
$_SERVER['REQUEST_METHOD'] = 'GET';
$step223 = getenv('MONIKER223_STEP') ?: '';
$source223 = getenv('MONIKER223_SOURCE') ?: '';
$previous223 = $source223 === 'intl' ? 'suka' : 'shchuka';
$next223 = $source223 === 'intl' ? 'shchuka' : 'suka';
if ($step223 !== '') {
    verify223(in_array($source223, ['fallback','intl'], true), 'Source engine required');
    $_GET = ['page'=>'polls', 'type'=>'view', 'id'=>in_array($step223, ['canonical','active'], true) ? $next223 : $previous223];
    $_SERVER['REQUEST_METHOD'] = $step223 === 'post' ? 'POST' : 'GET';
}
require $FILE_BASE . '/sources/global.php';
verify223(get_db_site() === 'translation221' && get_option('site_closed') === '1', 'Closed site required');
require_code('site');
require_code('urls2');
require_code('character_sets');
require_code('hooks/systems/startup/transliteration');
(new Hook_startup_transliteration())->run();
$native = extension_loaded('intl');
verify223(($argv[1] ?? getenv('MONIKER223_ENGINE')) === ($native ? 'intl' : 'fallback'), 'Unexpected runtime');
verify223((new ReflectionFunction('transliterator_transliterate'))->isInternal() === $native, 'Unexpected engine');
verify223(get_charset() === 'utf-8', 'UTF-8 only');
foreach (['moniker_transliteration', 'url_monikers_enabled'] as $option) {
    get_option($option);
    $GLOBALS['CONFIG_OPTIONS_CACHE'][$option]['c_value'] = '1';
}
$db = $GLOBALS['SITE_DB'];
if ($step223 !== '') {
    // Never use existing content or operate outside this disposable ID pair.
    $where = ['m_resource_page'=>'polls','m_resource_type'=>'view'];
    $rows = static function () use ($db,$where) {
        return $db->query_select('url_id_monikers', ['*'], $where, 'ORDER BY id');
    };
    foreach (['9223001','9223002'] as $id) {
        verify223($db->query_select_value('poll','COUNT(*)',['id'=>(int)$id]) === 0, 'ID already in use');
    }
    $before = $rows();
    foreach ($before as $row) {
        verify223(in_array($row['m_resource_id'], ['9223001','9223002'], true)
            && in_array($row['m_moniker'], ['shchuka','suka','shchuka-2','suka-2'], true), 'Unexpected poll moniker');
    }
    $make = static function ($id, $title, $new) {
        return suggest_new_idmoniker_for('polls','view',$id,'site',$title,$new);
    };
    $current = static function () {
        return find_id_moniker(['page'=>'polls','type'=>'view','id'=>'9223001'], 'site');
    };
    if ($step223 === 'seed') {
        verify223(!$before && $make('9223001','Щука',true) === $previous223, 'Unexpected initial mapping');
    } elseif ($step223 === 'edit') {
        verify223(count($before) === 1 && $current() === $previous223 && _generate_moniker('Щука') === $next223, 'Mapping change required');
        verify223($make('9223001','Щука',false) === $next223 && count($rows()) === 2, 'Edit did not retain history');
    } elseif ($step223 === 'reclaim') {
        verify223(count($before) === 2 && $current() === $next223, 'Require history');
        $other = $make('9223002',$previous223,true);
        verify223($other === $previous223 . '-2' && count($rows()) === 3, 'Historical alias reassigned');
        echo 'SECOND ' . $other . PHP_EOL;
    } elseif ($step223 === 'return') {
        verify223(count($before) === 3 && $current() === $next223, 'Missing migration history');
        verify223($make('9223001','Щука',false) === $previous223 && count($rows()) === 3, 'Original owner could not reactivate');
        verify223(find_id_via_url_moniker('poll', $previous223 . '-2') === '9223002', 'Suffix changed during reactivation');
    } elseif ($step223 === 'clear') {
        foreach ($before as $row) {
            $db->query_delete('url_id_monikers', $where + ['id'=>$row['id'],'m_resource_id'=>$row['m_resource_id'],'m_moniker'=>$row['m_moniker']]);
        }
        verify223(!$rows(), 'Synthetic rows remain');
    } else {
        verify223(in_array($step223, ['read','canonical','active','old','post','redirect','after'], true) && $before, 'Unknown or empty fixture');
        $expected = $step223 === 'read' ? $previous223 : $next223;
        verify223($current() === $expected, 'Stored canonical changed on lookup');
        process_url_monikers('polls', !in_array($step223, ['old','after'], true));
        verify223($step223 !== 'redirect', 'Expected a redirect');
        $owner = find_id_via_url_moniker('poll', $step223 === 'active' || $step223 === 'canonical' ? $next223 : $previous223);
        verify223($owner === $_GET['id'] && $before === $rows(), 'Resolution changed rows or disagreed');
        verify223($owner === '9223001', 'Unexpected owner');
        if ($step223 === 'after') {
            echo 'OWNER ' . $owner . PHP_EOL;
        }
    }
    echo 'PASS ' . $step223 . PHP_EOL;
    exit;
}
$case = getenv('MONIKER223_CASE') ?: '';
if ($case === 'timeout') {
    $scope = ['m_resource_page'=>'race223','m_resource_type'=>'view'];
    $before = $db->query_select('url_id_monikers', ['*'], $scope);
    verify223(!$before, 'empty namespace');
    $got = suggest_new_idmoniker_for('race223','view','1','site','Café',true);
    verify223($got === '' && !$db->query_select('url_id_monikers', ['*'], $scope), 'unexpected write on contention');
    echo "PASS timeout\n";
    exit;
}
if ($case === 'race' || $case === 'check' || $case === 'cleanup') {
    $scope = ['m_resource_page'=>'race223','m_resource_type'=>'view'];
    $all = static function () use ($db,$scope) {
        return $db->query_select('url_id_monikers', ['*'], $scope);
    };
    if ($case === 'race') {
        $worker = getenv('MONIKER223_WORKER');
        $gate = $home . '/race223-' . getenv('MONIKER223_BATCH');
        verify223(preg_match('/^[1-8]$/D', $worker) && preg_match('/^[a-f0-9]{12}$/D', getenv('MONIKER223_BATCH'))
            && is_dir($gate) && !$all(), 'fresh gate and namespace required');
        $title = 'Café';
        _generate_moniker($title);
        file_put_contents($gate . '/' . $worker, 'ready');
        $until = microtime(true) + 20;
        while (!file_exists($gate . '/go')) {
            verify223(microtime(true) < $until, 'gate timeout');
            usleep(1000);
        }
        $result = suggest_new_idmoniker_for('race223','view',$worker,'site',$title,true);
        echo 'PASS worker ' . $worker . ' ' . $result . PHP_EOL;
        exit;
    }
    $records = $all();
    foreach ($records as $r) {
        verify223(preg_match('/^[1-8]$/D', $r['m_resource_id']) && preg_match('/^cafe(-[0-9]+)?$/D', $r['m_moniker']), 'unexpected owner');
    }
    if ($case === 'cleanup') {
        foreach ($records as $r) {
            $db->query_delete('url_id_monikers', $scope + ['id'=>$r['id']]);
        }
        verify223(!$all(), 'cleanup');
    } else {
        $names = array_column($records, 'm_moniker');
        echo count($names) . ' rows, ' . count(array_unique($names)) . ' unique' . PHP_EOL;
        verify223(count($records) === 8 && count(array_unique($names)) === 8
            && count(array_unique(array_column($records,'m_resource_id'))) === 8, 'lost or duplicate registration');
    }
    echo 'PASS ' . $case . PHP_EOL;
    exit;
}
if ($case === 'nested') {
    $scope = ['m_resource_page'=>'galleries','m_resource_type'=>'browse'];
    $all = static function () use ($db,$scope) {
        return $db->query_select('url_id_monikers', ['*'], $scope);
    };
    verify223(!$all(), 'empty gallery namespace required');
    load_moniker_hooks();
    $pattern = '_SEARCH:galleries:browse:_WILD';
    verify223($GLOBALS['CONTENT_OBS'][$pattern]['parent_category_field'] === 'parent_id', 'gallery hook');
    $GLOBALS['CONTENT_OBS'][$pattern]['table'] = 'gallery_fixture223';
    $table = get_table_prefix() . 'gallery_fixture223';
    $db->query("CREATE TEMPORARY TABLE " . $table . " (name VARCHAR(30), parent_id VARCHAR(30), fullname VARCHAR(30))");
    $parents = ['a'=>'root','b'=>'root','aa'=>'a','bb'=>'b','x'=>'aa','y'=>'bb','z'=>'aa','w'=>'aa'];
    foreach ($parents as $name=>$parent) {
        $db->query("INSERT INTO " . $table . " VALUES ('" . $name . "','" . $parent . "','Fixture')");
    }
    $make = static function ($id,$title,$expected,$new=true) {
        $got = suggest_new_idmoniker_for('galleries','browse',$id,'site',$title,$new);
        echo $id . ' ' . $got . PHP_EOL;
        verify223($got === $expected, 'expected ' . $expected);
    };
    try {
        $make('a','North','north');
        $make('b','South','south');
        $make('aa','Park','north/park');
        $make('bb','Park','south/park');
        $make('x','Café','north/park/cafe');
        $make('y','Cafe','south/park/cafe');
        $make('z','Cafe','north/park/cafe-2');
        $make('x','Tea','north/park/tea',false);
        $make('w','Cafe','north/park/cafe-3');
        $db->query("UPDATE " . $table . " SET parent_id='aa' WHERE name='y'");
        $make('y','Cafe','north/park/cafe-4',false);
        verify223(find_id_via_url_moniker('gallery','north/park/cafe') === 'x'
            && find_id_via_url_moniker('gallery','south/park/cafe') === 'y', 'nested alias ownership');
    } finally {
        foreach ($all() as $row) {
            if (isset($parents[$row['m_resource_id']])) {
                $db->query_delete('url_id_monikers', $scope + ['id'=>$row['id']]);
            }
        }
    }
    verify223(!$all(), 'nested cleanup');
    echo "PASS nested\n";
    exit;
}
$page = 'probe223_' . bin2hex(random_bytes(6));
$where = ['m_resource_page'=>$page];
$count = static function ($extra = []) use ($db, $where) {
    return $db->query_select_value('url_id_monikers', 'COUNT(*)', $where + $extra);
};
verify223($count() === 0, 'Require unused synthetic page');
try {
    $make = static function ($id, $title, $new = false) use ($page) {
        return suggest_new_idmoniker_for($page, 'view', $id, 'site', $title, $new);
    };
    verify223($make('1', 'CAFÉ', true) === 'cafe', 'first stem');
    verify223($make('2', 'Cafe', true) === 'cafe-2', 'second stem');
    verify223($make('1', 'CAFÉ') === 'cafe' && $count() === 2, 'repeat');
    verify223($make('1', 'Tea') === 'tea' && $count(['m_moniker'=>'cafe','m_deprecated'=>1]) === 1, 'rename history');
    verify223($make('1', 'Cafe') === 'cafe' && $count(['m_moniker'=>'cafe','m_deprecated'=>0]) === 1, 'reactivation');
    verify223($count(['m_resource_id'=>'2','m_moniker'=>'cafe-2','m_deprecated'=>0]) === 1, 'other resource preserved');
    $db->query_update('url_id_monikers', ['m_manually_chosen'=>1], $where + ['m_resource_id'=>'2']);
    verify223($make('2', 'Coffee') === 'cafe-2', 'stored manual choice');
    $stem = $make('3', 'Щука', true);
    verify223($stem === _generate_moniker('Щука'), 'persisted stem');
} finally {
    $db->query_delete('url_id_monikers', $where);
}
verify223($count() === 0, 'fixture cleanup');
echo 'PASS ' . PHP_VERSION . ' ' . $argv[1] . ' ' . $stem . PHP_EOL;
