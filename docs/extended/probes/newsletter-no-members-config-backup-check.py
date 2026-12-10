"""Compare private config field hashes to the fresh SQL backup without printing values."""
import hashlib,json,pathlib,re,tarfile
base=pathlib.Path('/root/composr-newsletter-no-members-live-20261209')
private=pathlib.Path('/home/composr/w15-newsletter-no-members-live-20261209')
current=json.loads((private/'current-config-field-hashes.json').read_text())
with tarfile.open(base/'before-addon.tar.gz') as archive:
    matches=[]
    for member in archive.getmembers():
        if not member.isfile():continue
        raw=archive.extractfile(member).read()
        if b'CREATE TABLE `cms_config`' in raw:matches.append(raw.decode('utf-8'))
assert len(matches)==1,'expected one SQL database member'
sql=matches[0]
create=re.search(r'CREATE TABLE `cms_config` \((.*?)\n\)',sql,re.S)
assert create
columns=re.findall(r'^\s+`([^`]+)`',create.group(1),re.M)
assert 'c_name' in columns
rows=[]
for match in re.finditer(r'INSERT INTO `cms_config` VALUES\s*',sql):
    pos=match.end()
    while True:
        while sql[pos].isspace() or sql[pos]==',':pos+=1
        if sql[pos]==';':break
        assert sql[pos]=='(';pos+=1;values=[]
        while True:
            while sql[pos].isspace():pos+=1
            if sql[pos]=="'":
                pos+=1;value=[]
                while True:
                    ch=sql[pos];pos+=1
                    if ch=='\\':
                        ch=sql[pos];pos+=1
                        value.append({'0':'\0','n':'\n','r':'\r','b':'\b','t':'\t','Z':'\x1a'}.get(ch,ch))
                    elif ch=="'":
                        if sql[pos]=="'":value.append("'");pos+=1
                        else:break
                    else:value.append(ch)
                value=''.join(value)
            else:
                end=pos
                while sql[end] not in ',)':end+=1
                value=sql[pos:end].strip();pos=end
                if value=='NULL':value=None
            values.append(value)
            while sql[pos].isspace():pos+=1
            if sql[pos]==')':pos+=1;break
            assert sql[pos]==',';pos+=1
        assert len(values)==len(columns)
        rows.append(dict(zip(columns,values)))
assert len(rows)>100
before={row['c_name']:{key:None if value is None else hashlib.sha256(value.encode('utf-8')).hexdigest() for key,value in row.items()} for row in rows}
assert len(before)==len(rows),'duplicate config names in SQL backup'
changed={name:[key for key,value in row.items() if current.get(name,{}).get(key)!=value] for name,row in before.items() if current.get(name)!=row}
result={'backup_config_rows':len(before),'current_config_rows':len(current),'removed_names':sorted(set(before)-set(current)),'added_names':sorted(set(current)-set(before)),'changed_existing_fields':changed,'values_disclosed':False}
(base/'config-backup-comparison.json').write_text(json.dumps(result,indent=2))
(private/'config-backup-comparison.json').write_text(json.dumps(result,indent=2))
print(json.dumps(result))
