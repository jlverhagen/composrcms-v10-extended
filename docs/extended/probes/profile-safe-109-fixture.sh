#!/bin/sh
set -eu
umask 077
mkdir "$1"
sed -e 's/nativeprofile31-/points31-/g' -e "s/'cold','warm'/'seed','duplicate'/g" -e "s/'duplicate','inspect'/'duplicate','import','inspect'/g" -e '/if ($phase===.cold.)/,$d' native-profile-installed.php >"$1/fixture.php"
cat >>"$1/fixture.php" <<'PHP'
        if ($phase==='import') {
            install_addon('mycustomprofile-10.x.tar',null,true,true,$dir.'/profile.tar');
        } elseif ($phase==='inspect') {
            $file='hooks/modules/admin_setupwizard_installprofiles/mycustomprofile';
            $bits=extract_module_functions(__DIR__.'/sources_custom/'.$file.'.php',['info','get_addon_list','field_defaults','default_blocks','block_options','install_code']);
            foreach ($bits as $bit) early(is_string($bit),'parse');
            require_code($file);
            $obj=object_factory('Hook_admin_setupwizard_installprofiles_mycustomprofile',true);
            early($obj->info()['title']==='My Custom installprofile' && $obj->get_addon_list()===[null,[],[]] && $obj->field_defaults()===[],'defaults');
            early($obj->default_blocks()['YES']===['main_news'] && $obj->block_options()===['main_news'=>['max'=>'7']],'layout');
            set_option('forum_posts_per_page','42');
            $obj->install_code();
            early(get_option('forum_posts_per_page')==='42','preserve');
            set_option('forum_posts_per_page',get_default_option('forum_posts_per_page'));
            $obj->install_code();
            early(get_option('forum_posts_per_page')==='37' && get_option('site_closed')==='1' && get_option('site_name')==='W15CANARY destination','apply');
        } else {
            $page=get_custom_file_base().'/pages/comcode_custom/'.get_site_default_lang().'/start.txt';
            $block='[block max="7"]main_news[/block]';
            if ($phase==='seed') {
                require_code('users_inactive_occasionals');
                create_session($db->query_select_value('f_members','id',['m_username'=>'W01Admin']),1);
                set_option('site_name',"W15CANARY \"test\"\nline");
                set_option('backup_server_password','W15CANARY-private');
                early(get_option('backup_server_password')==='W15CANARY-private','synthetic password');
                set_option('staff_address','W15CANARY@example.invalid');
                set_option('forum_posts_per_page','37');
                if (is_file($page)) early(copy($page,$dir.'/original-start.txt'),'backup');
                early(file_put_contents($page,$block)>0,'page');
            } else {
                set_option('site_name','W15CANARY destination');
                set_option('forum_posts_per_page','101');
                early(file_put_contents($page,$block.$block)>0,'duplicate');
            }
        }
    }
PHP
sed -n '/^    echo .*PASS/,$p' native-profile-installed.php >>"$1/fixture.php"
sed -e 's/nativeprofile31-/points31-/g' -e 's/3a366e16d4a4135397382c19ba9d2cc81bb28b4f1fa1e3a68263bc0992ba8303/3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f/' -e 's/if phase in ("cold","warm"):/if label in ("cold","warm","limited"):/' -e '/^previous=/,$d' native-profile-installed.py >"$1/run.py"
cat >>"$1/run.py" <<'PY'
for path,data in payload.items(): assert path.read_bytes()==data
candidate=root/'adminzone/pages/minimodules_custom/installprofile_generator.php'
assert candidate in payload
payload[candidate]=(work/'candidate.php').read_bytes()
candidate.write_bytes(payload[candidate])
request('seed',phase='seed')
def route(label,fields=None):
    return request(label,'page=installprofile_generator',fields,zone='adminzone/')
def review(page):
    assert 'Download reviewed profile' in page
    fields=dict(re.findall(r'name="(reviewed_profile|csrf_token)"[^>]*value="([^"]*)"',page))
    assert len(fields['reviewed_profile'])==64
    return fields
page=route('preview')
fields=review(page)
assert 'Included main_news' in page and 'Forum posts per page 37' in page
previous=None
for label in ['cold','warm','limited']:
    if label=='limited':
        request('duplicate',phase='duplicate')
        stale=route('stale',fields)
        fields=review(stale)
        assert 'Included main_news' not in stale and 'Forum posts per page omitted' in stale
    body=route(label,fields)
    assert b'W15CANARY' not in body
    with tarfile.open(fileobj=io.BytesIO(body),mode='r:') as tar:
        assert sorted(tar.getnames())==['addon.inf',hook] and all(m.isfile() for m in tar)
        members={m.name:tar.extractfile(m).read() for m in tar}
    if label=='limited':
        assert b'main_news' not in members[hook] and b'set_option(' not in members[hook]
        break
    assert previous is None or members==previous
    previous=members
    reviewed=body
    php=members[hook]
    result=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-n','-l'],input=php,capture_output=True)
    assert result.returncode==0 and b'No syntax errors' in result.stdout and not result.stderr
target=d/'profile.tar'
with target.open('xb') as out: out.write(reviewed)
target.chmod(0o400)
os.chown(target,root.stat().st_uid,root.stat().st_gid)
request('imported',phase='import')
wizard=request('wizard','page=admin_setupwizard&type=step3',{'proceed':'1','csrf_token':fields['csrf_token']},zone='adminzone/')
assert 'My Custom installprofile' in wizard
addons=request('selection','page=admin_setupwizard&type=step4',{'installprofile':'mycustomprofile','csrf_token':re.search(r'name="csrf_token"[^>]*value="([^"]+)"',wizard)[1]},zone='adminzone/')
assert 'step5' in addons
layout=request('layout','page=admin_setupwizard&type=step6',{'installprofile':'mycustomprofile','addon_news':'1','addon_news_shared':'1','csrf_token':re.search(r'name="csrf_token"[^>]*value="([^"]+)"',addons)[1]},zone='adminzone/')
assert 'step7' in layout and 'main_news' in layout
request('inspect',phase='inspect')
for path,data in payload.items(): assert path.read_bytes()==data
print('verified',len(payload))
PY
