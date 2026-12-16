#!/bin/sh
set -eu
umask 077
mkdir "$1"
cat > "$1/body" <<'PHP'
            $member=fn($name)=>$db->query_select_value('f_members','id',['m_username'=>'Seed'.$name]);
            $a=$member('Alpha');
            $b=$member('Bravo');
            $c=$member('Charlie');
            $field=find_cpf_field_id(do_lang('RELATED_CPF'));
            $perm=fn($id)=>['member_id'=>$id,'field_id'=>$field];
            switch ($phase) {
                case 'change': cns_set_custom_field($b,$field,'Green','short_text'); break;
                case 'restore': cns_set_custom_field($b,$field,'Blue','short_text'); break;
                case 'clear': cns_set_custom_field($b,$field,'','short_text'); break;
                case 'hidepeer': case 'hideowner':
                    $db->query_insert('f_member_cpf_perms',$perm($phase==='hidepeer'?$b:$a)+['guest_view'=>0,'member_view'=>0,'friend_view'=>0,'group_view'=>'']);
                    break;
                case 'friend':
                    early(addon_installed('chat'),'friends available');
                    $db->query_insert('chat_friends',['member_likes'=>$b,'member_liked'=>$c,'date_and_time'=>time()]);
                    $db->query_update('f_member_cpf_perms',['friend_view'=>1],$perm($b));
                    break;
                case 'group':
                    $groups=array_diff($GLOBALS['FORUM_DRIVER']->get_members_groups($c),$GLOBALS['FORUM_DRIVER']->get_members_groups(1));
                    early(!empty($groups),'member group');
                    $db->query_update('f_member_cpf_perms',['friend_view'=>0,'group_view'=>(string)reset($groups)],$perm($b));
                    break;
                case 'revoke':
                    $db->query_update('f_member_cpf_perms',['group_view'=>''],$perm($b));
                    break;
                case 'showpeer': $db->query_delete('f_member_cpf_perms',$perm($b)); break;
                case 'moveowner': cns_set_custom_field($a,$field,'Green','short_text'); break;
                case 'purge': require_code('caches'); decache('main_multi_content'); break;
                case 'clearowner': cns_set_custom_field($a,$field,'','short_text'); break;
                default:
                    [$role,$mode,$want]=explode('_',$phase);
                    echo 'profile='.$a.' ';
                    $viewer=['admin'=>$admin,'owner'=>$a,'member'=>$c,'guest'=>1,'peer'=>$b][$role];
                    $GLOBALS['MEMBER_CACHED']=$viewer;
                    early(get_member()===$viewer,'viewer');
                    $active=$hook->is_active($a,$viewer);
                    early($active===($want!=='off'),'activation');
                    if ($active) {
                        early($hook->render_tab($a,$viewer,true)[1]===null,'lazy');
                        if ($mode==='ajax') {
                            require_code('hooks/systems/snippets/profile_tab');
                            $_GET['member_id']=(string)$a;
                            $_GET['tab']='related';
                            $html=(new Hook_snippet_profile_tab())->run()->evaluate();
                        } else {
                            $html=$hook->render_tab($a,$viewer,false)[1]->evaluate();
                        }
                        early(trim($html)!=='' && !str_contains($html,'SeedAlpha'),'content');
                        early(str_contains($html,'SeedBravo')===($want==='blue'),'Bravo');
                        early(str_contains($html,'SeedCharlie')===($want==='green'),'Charlie');
                    }
            }
PHP
sed -e "s/!in_array(\$phase,\['psds'.*true)/!preg_match('~^[a-z_]+$~D',\$phase)/" \
    -e "s/if (!in_array(\$phase,\['setup'.*/if (\$phase==='related_members') {/" \
    -e "s/'psds','iotds','purrrr','related_members'/'related_members'/;s/'iotds',//" \
    -e '/^            early(get_member()/r '"$1/body" -e '/^            early(get_member()/,/^            echo .images/d' seeds-109-installed.php > "$1/fixture.php"
sed -e '/^target=/,/^os.chown(target/d' -e "s/'psds','iotds','purrrr','related_members'/'related_members'/" -e "s@zone+'index.php'@zone+'snippet.php'@" -e '/^for phase in /,$d' seeds-109-installed.py > "$1/run.py"
cat >> "$1/run.py" <<'PY'
for path,data in payload.items(): assert path.read_bytes()==data
request('setup',phase='setup')
hook=root/'sources_custom/hooks/systems/profiles_tabs/related.php'
if not d.name.endswith('stock'):
    payload[hook]=(core/hook.relative_to(root)).read_bytes()
    hook.write_bytes(payload[hook])
phases="""admin_direct_blue admin_direct_blue guest_direct_blue member_ajax_blue owner_ajax_blue
change admin_direct_none member_ajax_none restore admin_direct_blue hidepeer
guest_direct_none member_ajax_none owner_direct_none peer_ajax_blue admin_ajax_blue
showpeer guest_ajax_blue clear admin_direct_none restore member_direct_blue
hidepeer friend member_ajax_blue owner_direct_none guest_direct_none
group member_direct_blue guest_ajax_none revoke member_ajax_none showpeer
hideowner guest_direct_off member_direct_off owner_ajax_blue admin_direct_blue
moveowner owner_ajax_green purge owner_direct_green clearowner owner_direct_off admin_direct_off""".split()
for i,phase in enumerate(phases):
    raw=request('step'+str(i),phase=phase)
    if i in (0,1,6,9,19):
        profile=re.search(r'profile=(\d+)',raw)[1]
        ajax=request('ajax'+str(i),'snippet=profile_tab&tab=related&member_id='+profile,zone='data/')
        assert ('SeedBravo' in ajax)==(i in (0,1,9)) and 'SeedCharlie' not in ajax
for path,data in payload.items(): assert path.read_bytes()==data
print('verified',len(payload))
PY
