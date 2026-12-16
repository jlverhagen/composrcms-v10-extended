#!/bin/sh
set -eu
umask 077
mkdir "$1"
sed -e 's/nativeprofile31-/points31-/g' -e "s/'installprofile_generator','cold','warm','inspect'/'external_db_login','before','first','again','fresh'/g" -e '/    if (!in_array($phase/,$d' native-profile-installed.php >"$1/fixture.php"
cat >>"$1/fixture.php" <<'PHP'
    $rows=fn()=>$db->query_select('f_members',['id','m_email_address','m_dob_day','m_dob_month','m_dob_year'],['m_username'=>'W15Sample']);
    if ($phase==='external_db_login') {
        early(!$rows() && is_guest() && !$registered($phase),'fresh');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'installed');
        $settings=['db_type'=>'mysqli','db_name'=>'provider152','db_host'=>'localhost','db_user'=>'reader152',
            'db_password'=>file_get_contents($dir.'/reader.key'),'table'=>'sample_members','username_field'=>'label',
            'email_address_field'=>'mail','password_field'=>'material','dob_field'=>'birth'];
        foreach ($settings as $k=>$value) {
            $key='external_db_login__'.$k;
            early(get_value($key,null,true)===null,'unconfigured');
            set_value($key,$value,true);
        }
    } elseif ($phase==='before') {
        early(is_guest() && !$rows(),'guest before');
        require_code('external_db');
        $provider=external_db();
        early($provider->query('SELECT DATABASE() AS dbname')[0]['dbname']==='provider152','separate database');
        early($provider->query('SELECT label FROM sample_members')===[['label'=>'W15Sample']],'sample');
    } elseif ($phase==='fresh') {
        early(is_guest() && count($rows())===1,'new cookie jar');
    } else {
        $member=get_member();
        $records=$rows();
        early(!is_guest($member) && count($records)===1 && $records[0]['id']===$member,'identity');
        $r=$records[0];
        early($r['m_email_address']==='sample@example.invalid' && [$r['m_dob_year'],$r['m_dob_month'],$r['m_dob_day']]===[1992,2,29],'profile');
        early((int)$db->query_select_value('sessions','COUNT(*)',['member_id'=>$member,'session_confirmed'=>1])>0,'confirmed');
        early(!$GLOBALS['FORUM_DRIVER']->is_super_admin($member),'ordinary');
        if ($phase==='first') file_put_contents($dir.'/identity',(string)$member);
        else early(file_get_contents($dir.'/identity')===(string)$member,'same member');
    }
PHP
sed -n '/^    echo .*PASS/,$p' native-profile-installed.php >>"$1/fixture.php"
sed -e 's/code in (200,)/code == (302 if label=="submit" else 200)/' -e 's/nativeprofile31-/points31-/g' -e 's/3a366e16d4a4135397382c19ba9d2cc81bb28b4f1fa1e3a68263bc0992ba8303/3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f/' -e "s/'installprofile_generator'/'external_db_login'/g" -e '/^    request(name,phase=name)/,$d' native-profile-installed.py >"$1/run.py"
cat >>"$1/run.py" <<'PY'
assert len(payload)==8 and d.name.endswith('-'+work.name.removeprefix('points109-'))
sql=['mariadb','--no-defaults','--socket='+str(d/'db.sock'),'-N','-B']
def database(statement):
    return subprocess.run(sql,input=statement.encode(),capture_output=True,check=True).stdout.decode().strip()
assert database('SELECT @@datadir,@@skip_networking')==str(d)+'/db/\t1'
reader=secrets.token_hex(24)
sample=secrets.token_hex(24)
key=d/'reader.key'
with key.open('x') as out: out.write(reader)
key.chmod(0o400)
os.chown(key,root.stat().st_uid,root.stat().st_gid)
database(f"""CREATE DATABASE provider152;
CREATE TABLE provider152.sample_members (id INT PRIMARY KEY,label VARCHAR(50) UNIQUE,mail VARCHAR(80),material VARBINARY(80),birth VARCHAR(10));
INSERT INTO provider152.sample_members VALUES (1,'W15Sample','sample@example.invalid','{sample}','1992-02-29');
CREATE USER 'reader152'@'localhost' IDENTIFIED BY '{reader}';
GRANT SELECT ON provider152.sample_members TO 'reader152'@'localhost';""")
request(name,phase=name)
for path,data in payload.items(): assert path.read_bytes()==data==(core/path.relative_to(root)).read_bytes()
request('before',phase='before')
zone=root/'sources/hooks/systems/sitemap/zone.php'
original=zone.read_bytes()
marker=b'        $page_details = _request_page($zone_default_page, $zone);'
assert original.count(marker)==1 and hashlib.sha256(original).hexdigest()=='44f6911120d0622ae6325859e7f896ead3c4e9734e4275641876782f0a85b55b'
zone.write_bytes(original.replace(marker,b"        require_code('site');\n"+marker))
assert hashlib.sha256(zone.read_bytes()).hexdigest()=='15d30bdc71e84c0b5b4503d1d2e6a0dc81a57d5df7c028e9f44f77d8810d448b'
page=request('form','page=login')
assert 'login_username' in page
action=re.search(r'<form[^>]*action="([^"]+)"',page)[1]
params=urllib.parse.parse_qs(urllib.parse.urlsplit(action).query)
assert params['page']==['login'] and params['type']==['login']
response=request('submit',urllib.parse.urlsplit(action).query,{'login_username':'W15Sample','password':sample,'redirect':'http://fresh.invalid/index.php?page=start'})
assert sample not in response and jar and 'Location: http://fresh.invalid/index.php' in response
assert any(k.startswith('cms_session__') for k in jar)
home=request('home','page=start')
assert 'W15Sample' in home and 'Log out' in home
request('first',phase='first')
request('again',phase='again')
jar.clear()
request('fresh',phase='fresh')
for path,data in payload.items(): assert path.read_bytes()==data
assert database('SELECT COUNT(*) FROM provider152.sample_members')=='1'
for output in pathlib.Path.cwd().glob('*.out'):
    data=output.read_bytes()
    assert sample.encode() not in data and reader.encode() not in data
print('verified',len(payload))
PY
