"""Deploy/restore only the pinned Core threaded-cache candidate on the test site."""
import hashlib,json,pathlib,shutil,stat,subprocess,sys
base=pathlib.Path('/root/composr-member-comments-live-20261209')
live=pathlib.Path('/home/composr/public_html/sources/forum/cns.php')
published='9ebaef6e5bcbd352901b30627e9bd19c291c861a440d7a55a58076b11056fd41'
candidate='3711f12f05facb477c4b53b410460f0215ce5192e8e2a7a763c5f49a3be40013'
digest=lambda p:hashlib.sha256(p.read_bytes()).hexdigest()
backup=base/'cns-published.php';st=live.stat()
if '--restore' in sys.argv:
    assert digest(live)==candidate,'unexpected live changes; preserve and inspect'
    assert digest(backup)==published
    shutil.copy2(backup,live)
    assert digest(live)==published
    original=json.loads((base/'driver-original-metadata.json').read_text())
    now=live.stat();assert (now.st_uid,now.st_gid,stat.S_IMODE(now.st_mode))==(original['uid'],original['gid'],original['mode'])
    print(json.dumps({'restored':published,'ownership_mode_preserved':True}))
else:
    assert digest(live)==published,'live driver differs from pinned published source'
    if backup.exists():
        assert digest(backup)==published and (base/'driver-original-metadata.json').is_file(),'retain unexpected backup and inspect'
    else:
        shutil.copy2(live,backup)
        (base/'driver-original-metadata.json').write_text(json.dumps({'uid':st.st_uid,'gid':st.st_gid,'mode':stat.S_IMODE(st.st_mode)}))
    text=live.read_text();needle='\n        global $TOPIC_IS_THREADED_CACHE;\n';assert text.count(needle)==1
    text=text.replace(needle,needle+"        $cache_key = ($topic_id === null) ? '' : $topic_id;\n")
    needle='array_key_exists($topic_id, $TOPIC_IS_THREADED_CACHE)';assert text.count(needle)==1
    text=text.replace(needle,'array_key_exists($cache_key, $TOPIC_IS_THREADED_CACHE)')
    needle='$TOPIC_IS_THREADED_CACHE[$topic_id]';assert text.count(needle)==3
    text=text.replace(needle,'$TOPIC_IS_THREADED_CACHE[$cache_key]')
    needle='     * Find whether a forum is threaded.\n     *\n     * @param  integer $topic_id The topic ID'
    assert text.count(needle)==1
    text=text.replace(needle,needle.replace('@param  integer $topic_id The topic ID','@param  ?integer $topic_id The topic ID (null: no comment topic exists yet)'))
    staged=base/'cns-candidate.php';staged.write_text(text);assert digest(staged)==candidate
    syntax={}
    for version in ['82','83','84','85']:
        result=subprocess.run(['/opt/remi/php'+version+'/root/usr/bin/php','-l',str(staged)],capture_output=True,text=True)
        syntax[version]={'exit':result.returncode,'stdout':result.stdout,'stderr':result.stderr}
        assert result.returncode==0
    (base/'candidate-driver-syntax.json').write_text(json.dumps(syntax,indent=2))
    live.write_text(text);assert digest(live)==candidate
    print(json.dumps({'deployed_candidate':candidate,'published_backup':published,'syntax_passes':len(syntax)}))
