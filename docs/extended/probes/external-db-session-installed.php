<?php
// Private FPM fixture only. Use the retained isolated w15trickstr snapshot.
if (!isset($dir) || __DIR__ !== $dir || PHP_SAPI !== 'fpm-fcgi' ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    basename($dir)!=='provider-8'.PHP_MINOR_VERSION || get_option('site_closed') !== '1' || !addon_installed('external_db_login')) exit('fixture');
$db = $GLOBALS['SITE_DB'];
foreach ([$db, $GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath, @@skip_networking AS offline')[0];
    if ($info['dbname'] !== 'w15trickstr' || $info['basepath'] !== $dir.'/db/' || !$info['offline'] ||
        $conn->get_table_prefix() !== 'cms_') exit('database');
}
function w15_check($ok, $name) {
    if (!$ok) throw new RuntimeException($name);
    $GLOBALS['w15_pass'][] = $name;
}
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
try {
    $phase = $_SERVER['W15_PHASE'];
    require_code('failure');
    set_throw_errors();
    require_code('notifications');
    $GLOBALS['NOTIFICATIONS_ON']=false;
    $forum=$GLOBALS['FORUM_DRIVER'];
    $read=static fn($name)=>$db->query_select('f_members',['id','m_email_address','m_dob_year','m_dob_month','m_dob_day'],['m_username'=>$name]);
    if ($phase==='configure') {
        w15_check(is_guest() && !$read('W15Session') && !$read('W15Direct'),'empty fixture');
        $options=['db_type'=>'mysqli','db_name'=>'w15trickstr','db_host'=>'localhost','db_user'=>'composr','db_password'=>'',
            'username_field'=>'label','email_address_field'=>'mail','password_field'=>'material','dob_field'=>'birth',
            'table'=>'tbllogin','session_name'=>'w15_demo'];
        foreach ($options as $key=>$value) {
            $field='external_db_login__'.$key;
            w15_check(get_value($field,null,true)===null,'unused '.$key);
            set_value($field,$value,true);
        }
        $db->query('CREATE TABLE tbllogin (Userid int primary key,label varchar(40),mail varchar(80),material varchar(80),birth varchar(10))');
        $db->query('CREATE TABLE tblUserSession (IDUser int,IDSession varchar(50))');
        $db->query("INSERT INTO tbllogin VALUES (1,'W15Session','session@example.invalid','".bin2hex(random_bytes(24))."','1992-02-29'),(2,'W15Direct','direct@example.invalid','".bin2hex(random_bytes(24))."','')");
        $db->query("INSERT INTO tblUserSession VALUES (1,'fixture-session')");
    } elseif (in_array($phase,['none','empty','missing','first','repeat'],true)) {
        $id=get_member();
        w15_check(W15ProviderResponse::$calls===($phase==='none'?0:1),'provider calls');
        $rows=$read('W15Session');
        if (in_array($phase,['none','empty','missing'],true)) {
            w15_check(is_guest($id) && !$rows,'no external member');
        } else {
            w15_check(!is_guest($id) && count($rows)===1 && $rows[0]['id']===$id,'resolved member');
            $row=$rows[0];
            w15_check([$row['m_dob_year'],$row['m_dob_month'],$row['m_dob_day']] === [1992,2,29],'date');
            w15_check($row['m_email_address']==='session@example.invalid','email');
            w15_check((int)$db->query_select_value('sessions','COUNT(*)',['member_id'=>$id])>0,'CMS session');
            if ($phase==='first') {
                file_put_contents($dir.'/member.txt',(string)$id);
                $db->query("UPDATE tbllogin SET birth='2001-01-01' WHERE Userid=1");
                $db->query_update('f_members',['m_password_change_code'=>'fixture'],['id'=>$id]);
            } else {
                w15_check((int)file_get_contents($dir.'/member.txt')===$id,'same member');
                w15_check($db->query_select_value('f_members','m_password_change_code',['id'=>$id])==='','existing member sync');
            }
        }
    } else {
        [$kind,$page]=explode('-',$phase,2);
        w15_check(in_array($page,['login','join','lost_password'],true),'controller');
        require_code('zones');
        require_code('form_templates');
        require_once get_file_base().'/pages/modules/'.$page.'.php';
        require_once get_file_base().'/pages/modules_custom/'.$page.'.php';
        $class='Mx_'.$page;
        $module=new $class();
        $key='external_'.$page.'_url';
        w15_check(is_guest(),'guest start');
        if ($kind==='redirect' || $kind==='post') {
            set_value($key,'https://provider.invalid/'.$page,true);
        }
        if ($kind==='post') {
            w15_check(cms_srv('REQUEST_METHOD')==='POST' && !$read('W15Direct'),'direct start');
            $value=bin2hex(random_bytes(24));
            $db->query("UPDATE tbllogin SET material='".$value."' WHERE Userid=2");
            $_POST=['login_username'=>'W15Direct','password'=>$value,'redirect'=>'https://w15.invalid/'];
            require_code('users_active_actions');
            handle_active_login('W15Direct');
            $direct=$read('W15Direct');
            w15_check(count($direct)===1 && $direct[0]['id']===get_member(),'active identity');
            w15_check((int)$db->query_select_value('sessions','COUNT(*)',['member_id'=>get_member(),'session_confirmed'=>1])>0,'confirmed session');
        }
        $module->pre_run();
        w15_check($GLOBALS['OUTPUT_STREAMING']===false,'streaming disabled');
        if ($kind==='redirect') header('X-W15-Ready: '.$page);
        $html=$module->run()->evaluate();
        w15_check($kind!=='redirect' && strlen($html)>60,'render');
        if ($kind==='post') {
            w15_check($module->feedback['id']===get_member(),'controller feedback');
            w15_check(!str_contains($html,$value),'no form echo');
        } else {
            w15_check(str_contains($html,'<form') || ($page==='join' && str_contains($html,'step2')),'stock screen');
        }
    }
    echo "\nDONE $phase ".PHP_VERSION.' '.count($GLOBALS['w15_pass'])."\n";
} catch (Throwable $e) {
    foreach ($e->getTrace() as $frame) if (($frame['file']??'')===__FILE__) echo "\nAT ".$frame['line']."\n";
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.count($GLOBALS['w15_pass']??[])."\n";
} finally {
    restore_error_handler();
}
