#!/bin/sh
set -eu
umask 077
mkdir "$1"
echo f8dc100d73ec727675a12defdae75aec3697e8fb37457d827400dbdc5cc3dbef >"$1/sha82"
echo fea26601ad4ac287acf9a0fbf11bd2a8afa54c42d6b4163d2b580bbb3c147c83 >"$1/sha83"
echo 4c91ac565a94a63bcef8c3d532ddc23e34986a68557b5167bd70181e5ce1e8ac >"$1/sha84"
echo 3ff9f88c61abe7ae9195c1f7542059b8f23199e806cff35c2f217d30972f1e76 >"$1/sha85"
sed -e 's/nativeprofile31-/points31-/g' -e "s/'installprofile_generator','cold','warm','inspect'/'import','verify'/g" -e '/    \$registered =/,$d' native-profile-installed.php >"$1/fixture.php"
cat >>"$1/fixture.php" <<'PHP'
    foreach (['config2','users_inactive_occasionals','tar','zones','zones2'] as $code) require_code($code);
    $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
    if ($phase==='import') {
        early(!addon_installed('installprofile_generator'),'fresh');
        create_session($admin,1);
        set_option('site_name','W15 destination');
        set_option('staff_address','wizard@example.invalid');
        set_option('forum_posts_per_page',get_default_option('forum_posts_per_page'));
        early(get_option('forum_posts_per_page')!=='37','before');
        set_value('setupwizard_completed','0');
        install_addon('mycustomprofile-10.x.tar',null,true,true,$dir.'/profile.tar');
    } else {
        early(get_member()===$admin,'session');
        early(get_value('setupwizard_completed')==='1','completed');
        early(get_option('forum_posts_per_page')==='37','applied');
        early(get_option('site_name')==='W15 destination' && get_option('staff_address')==='wizard@example.invalid','identity');
        early(addon_installed('news') && addon_installed('news_shared'),'news');
        $start=__DIR__.'/site/pages/comcode_custom/'.get_site_default_lang().'/start.txt';
        early(substr_count(file_get_contents($start),'[block max="7"]main_news[/block]')===1,'page');
    }
PHP
sed -n '/^    echo .*PASS/,$p' native-profile-installed.php >>"$1/fixture.php"
sed -e 's/nativeprofile31-/points31-/g' -e 's/code in (200,)/code in ((200,302,303) if label=="step10" else (200,))/' -e '/    if phase in ("cold"/,/    if phase:/{ /    if phase:/{p;};d; }' -e '/^import tarfile/,$d' native-profile-installed.py >"$1/run.py"
cat >>"$1/run.py" <<'PY'
import hashlib,tarfile,io
source=d.parent.parent/('points31-'+v+'-safeprof4')
def archive(label):
    data=(source/(label+'.out')).read_bytes().split(b'\r\n\r\n',1)[1]
    with tarfile.open(fileobj=io.BytesIO(data),mode='r:') as tar:
        assert sorted(tar.getnames())==['addon.inf','sources_custom/hooks/modules/admin_setupwizard_installprofiles/mycustomprofile.php']
        assert all(m.isfile() for m in tar)
        members={m.name:tar.extractfile(m).read() for m in tar}
    assert b'W15CANARY' not in data
    return data,members
reviewed,files=archive('cold')
assert files==archive('warm')[1]
assert hashlib.sha256(reviewed).hexdigest()==(pathlib.Path(sys.argv[4])/('sha'+v)).read_text().strip()
target=d/'profile.tar'
with target.open('xb') as out: out.write(reviewed)
target.chmod(0o400)
os.chown(target,root.stat().st_uid,root.stat().st_gid)
request('imported',phase='import')
def wizard(step,params=None):
    query='page=admin_setupwizard&type='+('browse' if step==1 else 'step'+str(step))
    return request('step'+str(step),query,params,zone='adminzone/')
page=wizard(1)
fields={'proceed':'1'}
for step in range(2,11):
    token=re.search(r'name="csrf_token"[^>]*value="([^"]+)"',page)
    assert token,step
    if step==4:
        assert 'My Custom installprofile' in page
        fields.update(installprofile='mycustomprofile',site_name='W15 destination',header_text='W15 destination',skip_3='1')
    if step==5:
        fields.update(skip_4='1',addon_news='1',addon_news_shared='1')
    if step==6: fields.update(skip_5='1')
    if step==7:
        select=page.split('name="block_SITE_main_news">',1)[1].split('</select>',1)[0]
        assert '<option selected="selected" value="YES">' in select
        fields.update(block_SITE_main_news='YES')
    if step in (8,9,10): fields['skip_'+str(step-1)]='1'
    fields['csrf_token']=token[1]
    page=wizard(step,fields)
    assert 'step'+str(step+1) in page,step
finish=wizard(11)
assert 'Congratulations, the Setup Wizard has now completed!' in finish
request('verify',phase='verify')
for name,data in files.items():
    if name!='addon.inf': assert (root/name).read_bytes()==data
print('verified',len(files))
PY
