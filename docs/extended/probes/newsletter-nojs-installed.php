<?php
// Private FastCGI only. Keep outside every served tree.

$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !preg_match('/^nojs-8'.PHP_MINOR_VERSION.'-[a-z]$/D', basename($dir)) ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'w15.invalid' || !empty($_COOKIE) ||
    !in_array($phase, ['form','remove-form','again-form','import','remove','again'], true)) exit('isolation');
$test = new \mysqli('localhost','composr','','w15trickstr');
if ($test->query('SELECT @@datadir,@@skip_networking')->fetch_row() !== [$dir.'/db/','1']) exit('db');
$test->close();
chdir(__DIR__);
$FILE_BASE = __DIR__;
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
ob_start();
require __DIR__.'/sources/global.php';
if (\get_option('site_closed') !== '1' || !\addon_installed('newsletter')) exit('fixture');
foreach ([$GLOBALS['SITE_DB'], $GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath, @@skip_networking AS offline')[0];
    if ($info['dbname'] !== 'w15trickstr' || $info['basepath'] !== $dir.'/db/' || !$info['offline']) exit('database');
}

function verify_newsletter($ok, $label) {
    if (!$ok) throw new RuntimeException($label);
    $GLOBALS['passed'][] = $label;
}
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $file, $line) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $file, $line);
    return false;
});
try {
    require_code('failure');
    set_throw_errors();
    foreach (['newsletter','crud_module','global4','zones','uploads','adminzone/pages/modules/admin_newsletter.php'] as $dep) require_code($dep);
    require_lang('newsletter');
    require_lang('cns');
    $GLOBALS['NOTIFICATIONS_ON'] = false;
    $GLOBALS['CONFIG_OPTIONS_CACHE']['stats_when_closed'] = ['c_value'=>'0','_cached_string_value'=>'0'];
    $GLOBALS['CONFIG_OPTIONS_CACHE']['detect_javascript'] = ['c_value'=>'1','_cached_string_value'=>'1'];
    verify_newsletter(!has_js(),'no-js');
    $db = $GLOBALS['SITE_DB'];
    $email = 'w15-nojs-8'.PHP_MINOR_VERSION.'@example.invalid';
    $level = str_starts_with($phase, 'remove') ? 0 : 4;
    $mod = new Module_admin_newsletter();
    $mod->title = get_screen_title('IMPORT_NEWSLETTER_SUBSCRIBERS');
    verify_newsletter($db->query_select_value('newsletters','COUNT(*)',['id'=>1]) == 1, 'list');
    $checkRows = static function ($active) use ($db, $email) {
        $who = ['email'=>$email];
        $rows = $db->query_select('newsletter_subscribe',['newsletter_id','the_level'],$who);
        verify_newsletter(count($rows) === (int)$active, 'subscriptions');
        verify_newsletter($db->query_select_value('newsletter_subscribers','COUNT(*)',$who) == (int)$active, 'subscribers');
        if ($active) verify_newsletter($rows[0]['newsletter_id'] === 1 && $rows[0]['the_level'] === 4, 'selected level');
    };
    $checkRows(str_starts_with($phase,'remove'));
    if (str_ends_with($phase,'form')) {
        verify_newsletter(!$_POST && !$_FILES, 'GET');
        $html = $mod->import_subscribers()->evaluate();
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        verify_newsletter($dom->loadHTML($html, LIBXML_NONET), 'markup');
        $xp = new DOMXPath($dom);
        $form = '//form[@method="post" and @enctype="multipart/form-data"]';
        verify_newsletter($xp->query($form)->length === 1, 'multipart');
        verify_newsletter($xp->query($form.'//input[@name="file" and @type="file" and not(@disabled)]')->length === 1, 'upload');
        foreach (['id'=>1,'level'=>$level] as $name=>$val) {
            verify_newsletter($xp->query($form.'//select[@name="'.$name.'"]/option[@value="'.$val.'" and @selected]')->length === 1, $name);
        }
        verify_newsletter($xp->query($form.'//input[@name="lang" and @value="EN"]')->length === 1, 'lang');
        verify_newsletter($xp->query($form.'//*[@type="submit" and not(@disabled)]')->length>0,'submit');
        $body='';
        $sep=$phase==='again-form'?';':',';
        foreach ($xp->query($form.'//*[self::input or self::select or self::textarea][@name and not(@disabled)]') as $control) {
            $name=$control->getAttribute('name');
            $type=$control->getAttribute('type');
            if (in_array($type,['button','reset','submit','image'])) continue;
            if (in_array($type,['radio','checkbox']) && !$control->hasAttribute('checked')) continue;
            verify_newsletter(preg_match('/^[a-zA-Z0-9_\[\]-]+$/D',$name),'control');
            $body.="--W15boundary\r\nContent-Disposition: form-data; name=\"$name\"";
            if ($type==='file') {
                verify_newsletter($name==='file','file name');
                $body.="; filename=\"fixture.csv\"\r\nContent-Type: text/csv\r\n\r\nEmail".$sep."Forename\r\n".$email.$sep."Fixture\r\n\r\n";
                continue;
            }
            $value=$control->getAttribute('value');
            if ($control->tagName==='select') $value=$xp->query('.//option[@selected]',$control)->item(0)->getAttribute('value');
            if ($control->tagName==='textarea') $value=$control->textContent;
            $body.="\r\n\r\n".$value."\r\n";
        }
        echo "\nBODY ".base64_encode($body."--W15boundary--\r\n")."\n";
    } else {
        verify_newsletter(post_param_integer('id') === 1 && post_param_integer('level') === $level && post_param_string('lang') === 'EN', 'fields');
        verify_newsletter(get_param_integer('keep_debug_tasks') === 1, 'immediate');
        verify_newsletter(is_uploaded_file($_FILES['file']['tmp_name']) && !is_plupload(true), 'native');
        $del = $phase === 'again' ? ';' : ',';
        verify_newsletter(file_get_contents($_FILES['file']['tmp_name']) === "Email".$del."Forename\r\n".$email.$del."Fixture\r\n", 'owned');
        $result = $mod->import_subscribers()->evaluate();
        verify_newsletter(strlen(strip_tags($result)) > 0, 'result');
        $checkRows($level === 4);
    }
    echo "\nDONE $phase ".PHP_VERSION.' '.count($GLOBALS['passed'])."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.count($GLOBALS['passed'] ?? [])."\n";
} finally {
    restore_error_handler();
}
