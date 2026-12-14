<?php
// Private FPM fixture only. Use the retained isolated w15trickstr snapshot.
if (!isset($dir) || __DIR__ !== $dir || PHP_SAPI !== 'fpm-fcgi' ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    get_option('site_closed') !== '1' || !addon_installed('ai_agent_builder') || !addon_installed('trickstr') || !addon_installed('chat')) exit('fixture');
$db = $GLOBALS['SITE_DB'];
foreach ([$db, $GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath, @@skip_networking AS offline')[0];
    if ($info['dbname'] !== 'w15trickstr' || $info['basepath'] !== $dir.'/db/' || !$info['offline'] ||
        $conn->get_table_prefix() !== 'cms_') exit('database');
}
function w15_check($ok, $name) {
    if (!$ok) throw new RuntimeException($name);
    echo "PASS $name\n";
}
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
try {
    $case = $_SERVER['W15_PHASE'];
    w15_check(basename($dir) === 'review30', 'disposable runtime');
    $GLOBALS['MEMBER_CACHED'] = 2;
    w15_check($GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()), 'private actor');
    foreach (['failure','files','files2','abstract_file_manager','addons','addons2','form_templates',
        'extended_addon_confirmation','extended_addon_install_controller'] as $code) require_code($code);
    require_lang('addons');
    set_throw_errors();
    $tar = $dir.'/getid3.tar';
    $sha = '8a743adaae7befb263a20cbac7794904b7348dca761820eeb4d19c6c978073a5';
    $preview = extended_create_addon_confirmation($dir.'/w10',2,$tar,'extended-github-pilot','getid3',$sha);
    $expected = $preview['selectable_paths'];
    sort($expected);
    w15_check(count($expected)===86, 'signed inventory');
    require_code('zones');
    _solemnly_enter();
    try {
        [, $files] = inform_about_addon_install('getid3.tar',null,null,true,$tar);
        $html = $files->evaluate();
    } finally {
        _solemnly_leave();
    }
    preg_match_all('/name="file_\d+" value="([^"]*)"/', $html, $matches);
    $values = array_map(static fn($s)=>html_entity_decode($s,ENT_QUOTES | ENT_HTML5,'UTF-8'),$matches[1]);
    sort($values);
    echo 'MISMATCH '.count(array_diff($expected,$values))."\n";
    w15_check($values===$expected, 'literal checkbox round trip');
    foreach ([array_merge($values,[$values[0]]),['extra.txt']] as $bad) {
        try {
            extended_finish_addon_confirmation($dir.'/w10',2,$preview['token'],$bad);
            throw new LogicException('invalid selection accepted');
        } catch (RuntimeException $e) {
            w15_check(str_contains($e->getMessage(),'Unreviewed or duplicate'), 'strict rejection');
        }
    }
    $result = extended_finish_addon_confirmation($dir.'/w10',2,$preview['token'],$values);
    w15_check($result['selected_paths']===$values, 'confirmed');
    echo "DONE $case ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
