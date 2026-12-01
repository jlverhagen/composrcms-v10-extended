<?php
/** Actual CMS class loading and Tempcode, request-local language and synthetic parameters. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $FILE_BASE = '/home/composr/public_html'; chdir($FILE_BASE);
$_SERVER['SCRIPT_FILENAME'] = $FILE_BASE . '/index.php'; $RELATIVE_PATH = ''; $FORCE_INVISIBLE_GUEST = false; $EXTERNAL_CALL = false; $KNOWN_UTF8 = true;
require $FILE_BASE . '/sources/global.php'; require_code('tempcode_compiler'); require_code('crud_module'); require_code('notifications');
error_reporting(E_ALL); set_error_handler(function ($n,$s,$f,$l) { if (error_reporting() & $n) { throw new ErrorException($s,0,$n,$f,$l); } return false; });
$checks = 0; $cases = 0;
function dn_check($ok,$label) { global $checks; if (!$ok) { throw new RuntimeException($label); } ++$checks; }
$strings = parse_ini_file($root . '/lang_custom/EN/disastr.ini',true,INI_SCANNER_RAW)['strings'];
foreach ($strings as $key=>$value) { $GLOBALS['LANGUAGE_STRINGS_CACHE']['EN'][$key] = $value; }
$GLOBALS['LANG_REQUESTED_LANG']['EN']['disastr'] = true; $GLOBALS['LANG_LOADED_LANG']['EN']['disastr'] = true;
require $root . '/adminzone/pages/modules_custom/admin_disastr.php'; require $root . '/sources_custom/hooks/systems/notifications/got_disease.php';
dn_check(is_subclass_of('Module_admin_disastr','Standard_crud_module'),'native CRUD parent'); dn_check((new Module_admin_disastr())->info()['version'] === 3,'native metadata');
dn_check(isset((new Hook_notification_got_disease())->list_handled_codes()['got_disease']),'native notification parent');
function dn_render($root,$name,$params) { $tpl = template_to_tempcode(file_get_contents($root . '/themes/default/templates_custom/' . $name . '.tpl'),0,false,'W15_' . $name,'default','EN'); return $tpl->bind($params,'W15_' . $name)->evaluate('EN'); }
foreach (array('','https://fixture.invalid/?a=1&b=2') as $url) {
    $html = dn_render($root,'POINTSTORE_DISASTR',array('NEXT_URL'=>$url));
    dn_check(strpos($html,'Diseases cures and immunisations') !== false,'language title');
    dn_check((strpos($html,'https://fixture.invalid/') !== false) === ($url !== ''),'conditional link');
    if ($url !== '') { dn_check(strpos($html,'a=1&amp;b=2') !== false,'URL escaping'); } ++$cases;
}
foreach (array(false,true) as $warning) { foreach (array('', '<table><tr><td>Fixture</td></tr></table>') as $fields) {
    $params = array('TITLE'=>make_string_tempcode('<h1>Fixture title</h1>'),'FIELDS'=>$fields);
    if ($warning) { $params['WARNING_DETAILS'] = make_string_tempcode('<p>Fixture warning</p>'); }
    $html = dn_render($root,'POINTSTORE_DISASTR_DISEASES',$params);
    dn_check(strpos($html,'Fixture title') !== false,'title'); dn_check($fields === '' || strpos($html,$fields) !== false,'fields');
    dn_check((strpos($html,'Fixture warning') !== false) === $warning,'warning branch'); ++$cases;
}}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'template_cases'=>$cases,'actual_cms_classes_and_tempcode'=>true,'site_closed'=>get_option('site_closed'),'diagnostics'=>array()),JSON_UNESCAPED_SLASHES) . "\n";
