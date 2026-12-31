<?php
// Destructive test of synthetic records only. Each phase needs a fresh CLI bootstrap.
if (PHP_SAPI !== 'cli' || !defined('PRIVATE_FIELD_MATCH_235') || PRIVATE_FIELD_MATCH_235 !== true
    || !is_file(__DIR__.'/package-fixture.flag') || get_option('site_closed') !== '1'
    || get_file_base() !== __DIR__.'/core' || ini_get('sendmail_path') !== '/bin/false') {
    exit(2);
}
$GLOBALS['MEMBER_CACHED'] = 2;
foreach (['caches','permissions','cns_groups','cns_members','cns_groups_action','cns_groups_action2','cns_members_action','cns_members_action2'] as $code) {
    require_code($code);
}
require_lang('cns');
$db = $GLOBALS['FORUM_DB'];
$op = $argv[1];
$check = static function ($ok, $label) {
    if (!$ok) {
        throw new RuntimeException($label);
    }
};
$check($GLOBALS['PERSISTENT_CACHE'] instanceof Persistent_caching_filecache, 'filesystem cache required');
$check($GLOBALS['FORUM_DRIVER']->is_super_admin(2) && !$GLOBALS['FORUM_DRIVER']->is_super_admin(5), 'fixture roles');
$check(has_zone_access(2,'adminzone'), 'admin zone preserved');
$name = 'usergroup_field_match';
$registry = 'sources_custom/hooks/systems/addon_registry/'.$name.'.php';
$hook = 'sources_custom/hooks/systems/cns_implicit_usergroups/'.$name.'.php';
$registered = static fn() => $GLOBALS['SITE_DB']->query_select_value_if_there('addons','addon_name',['addon_name'=>$name]) !== null;
$state = __DIR__.'/field235.json';
$priv = 'fixture_field_match_235';
if (in_array($op,['old','new'],true)) {
    $base = __DIR__.'/'.$op;
    require_once $base.'/'.$registry;
    $r = new Hook_addon_registry_usergroup_field_match();
    $check($r->get_file_list()===[$registry,$hook],'registry');
    create_addon($op.'.tar',[$registry,$hook],$name,'','',$r->get_author(),'Extended',strval($r->get_version()),
        $r->get_category(),'',$r->get_licence(),$r->get_description(),'exports/addons',null,$base);
    $check(copy('exports/addons/'.$op.'.tar',__DIR__.'/'.$op.'.tar'),'package');
} elseif (in_array($op,['install','upgrade','reinstall'],true)) {
    $version = $op === 'install' ? 'old' : 'new';
    $check($registered()===($op==='upgrade'),'prior registration');
    install_addon($name.'-10.x.tar',null,true,true,__DIR__.'/'.$version.'.tar');
    $check($registered(),'registration');
    foreach ([$registry,$hook] as $path) {
        $check(file_get_contents($path)===file_get_contents(__DIR__.'/'.$version.'/'.$path),'file '.$path);
    }
} elseif ($op==='setup') {
    $check(!file_exists($state) && !$db->query_select('group_privileges',['group_id'],['privilege'=>$priv]),'fresh fixture');
    $g = cns_make_group('Field235', open_membership:1, comes_with_permissions:false);
    $f = cns_make_custom_field('Choice235',default:'Other|Field235',type:'list');
    $check($g>0 && $f>0,'created');
    file_put_contents($state,json_encode([$g,$f]));
    $db->query_insert('group_privileges',['group_id'=>$g,'privilege'=>$priv,'the_page'=>'','module_the_name'=>'','category_name'=>'','the_value'=>1]);
    cns_set_custom_field(5,$f,'Field235','list');
    cns_set_custom_field(6,$f,'Other','list');
    persistent_cache_set('FIELD235_PROBE','warm');
} else {
    [$g,$f] = json_decode(file_get_contents($state),true);
    if ($op==='warm') {
        persistent_cache_set('FIELD235_PROBE','warm');
    } elseif (!in_array($op,['removed','again','legacy-first'],true)) {
        $check(persistent_cache_get('FIELD235_PROBE')==='warm','cache persistence');
    }
    $key = 'field_'.$f;
    $explicit = !str_starts_with($op,'legacy');
    $check(($GLOBALS['SITE_INFO'][$name] ?? null) === ($explicit ? [[$f,'Field235',$g]] : null),'bootstrap mapping');
    $verify = static function ($expected) use ($g,$priv,$check) {
        $a = isset(cns_get_members_groups(5,false,false,true)[$g]);
        $b = in_array($g,$GLOBALS['FORUM_DRIVER']->get_members_groups(5,false),true);
        $c = has_privilege(5,$priv,'');
        $check([$a,$b,$c]===[$expected,$expected,$expected],'membership/driver/privilege '.json_encode([$a,$b,$c]));
        $check(!has_privilege(6,$priv,''),'control member');
        $check(!isset(cns_get_members_groups(5,false,false,false)[$g]),'no conventional membership');
    };
    switch ($op) {
        case 'legacy-first':
        case 'warm':
        case 'again':
        case 'legacy-on':
        case 'on':
            $verify(true);
            break;
        case 'legacy-off':
        case 'off':
            $verify(false);
            break;
        case 'grant':
        case 'revoke':
            $grant = $op==='grant';
            $verify(!$grant);
            cns_set_custom_field(5,$f,$grant?'Field235':'Other','list');
            $verify($grant);
            break;
        case 'legacy-warm':
            $verify(true);
            $check(is_array(persistent_cache_get('OPEN_GROUPS')) && is_array(persistent_cache_get('LIST_CPFS')),'legacy cache not populated');
            break;
        case 'legacy-rename':
        case 'legacy-restore':
        case 'close':
        case 'open':
        case 'rename':
        case 'restore':
            $verify(!in_array($op,['open','legacy-restore'],true));
            $title = in_array($op,['legacy-rename','rename','close','open'],true) ? 'Renamed235' : 'Field235';
            $args = array_fill(0,27,null);
            $args[0]=$g;
            $args[1]=$title;
            $args[25]=$op==='close'?0:1;
            cns_edit_group(...$args);
            $verify(!in_array($op,['close','legacy-rename'],true));
            break;
        case 'legacy-drop':
        case 'legacy-add':
        case 'drop':
        case 'add':
            $add = str_ends_with($op,'add');
            $verify(!$add);
            cns_edit_custom_field($f,'Choice235','',$add?'Other|Field235':'Other',0,0,0,0,0,0,0,1,'','list',0,'');
            $verify($add);
            break;
        case 'remove':
            $verify(true);
            uninstall_addon($name);
            $check(!$registered() && !is_file($registry) && !is_file($hook),'addon removal');
            $verify(false);
            break;
        case 'removed':
            $check(!$registered() && !isset(find_all_hooks('systems','cns_implicit_usergroups')[$name]),'removed discovery');
            $verify(false);
            break;
        case 'delete-group':
            $verify(true);
            $check($db->query_select_value('f_groups','g_name',['id'=>$g])==='Field235' && $g>10,'synthetic group');
            cns_delete_group($g,4);
            $verify(false);
            break;
        case 'delete-field':
            $verify(true);
            $check($db->query_select_value('f_custom_fields','cf_name',['id'=>$f])==='Choice235','synthetic field');
            cns_delete_custom_field($f);
            $verify(false);
            break;
        default:
            throw new RuntimeException('Unknown phase');
    }
    if (!in_array($op,['delete-field','grant','revoke','off'],true) && $db->query_select_value_if_there('f_custom_fields','id',['id'=>$f])!==null) {
        $check($db->query_select_value('f_member_custom_fields',$key,['mf_member_id'=>5])==='Field235','stored choice changed');
    }
    $check($db->query_select_value('f_members','m_primary_group',['id'=>5])===4 && has_zone_access(2,'adminzone'),'preserved roles');
}
echo "PASS ".$op."\n";
