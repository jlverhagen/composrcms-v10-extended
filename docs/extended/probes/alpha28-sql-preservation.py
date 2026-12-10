"""Compare private SQL backups by physical primary key, never disclose values."""
import json
from pathlib import Path
import re
import tarfile

base=Path('/root/composr-alpha28-installed-20261210')
private=Path('/home/composr/w15-alpha28-live-20261210')
def sql(path):
    with tarfile.open(path) as t:
        matches=[t.extractfile(m).read().decode() for m in t.getmembers() if m.isfile() and m.name.endswith('.sql')]
    if len(matches)!=1:
        with tarfile.open(path) as t:
            matches=[]
            for m in t.getmembers():
                if not m.isfile():continue
                raw=t.extractfile(m).read()
                if b'CREATE TABLE `cms_config`' in raw:matches.append(raw.decode())
    assert len(matches)==1
    return matches[0]

def table(text,name):
    create=re.search(r'CREATE TABLE `'+re.escape(name)+r'` \((.*?)\n\).*?;\n',text,re.S)
    assert create,name
    columns=re.findall(r'^\s+`([^`]+)`',create[1],re.M)
    pk=re.search(r'PRIMARY KEY \(([^\n]+)\)',create[1])
    keys=re.findall(r'`([^`]+)`',pk[1]) if pk else []
    rows=[]
    for match in re.finditer(r'INSERT INTO `'+re.escape(name)+r'` VALUES\s*',text):
        pos=match.end()
        while True:
            while text[pos].isspace() or text[pos]==',':pos+=1
            if text[pos]==';':break
            assert text[pos]=='(';pos+=1;values=[]
            while True:
                while text[pos].isspace():pos+=1
                if text[pos]=="'":
                    pos+=1;value=[]
                    while True:
                        ch=text[pos];pos+=1
                        if ch=='\\':
                            ch=text[pos];pos+=1
                            value.append({'0':'\0','n':'\n','r':'\r','b':'\b','t':'\t','Z':'\x1a'}.get(ch,ch))
                        elif ch=="'":
                            if text[pos]=="'":value.append("'");pos+=1
                            else:break
                        else:value.append(ch)
                    value=''.join(value)
                else:
                    end=pos
                    while text[end] not in ',)':end+=1
                    value=text[pos:end].strip();pos=end
                    if value=='NULL':value=None
                values.append(value)
                while text[pos].isspace():pos+=1
                if text[pos]==')':pos+=1;break
                assert text[pos]==',';pos+=1
            assert len(values)==len(columns),(name,len(values),len(columns))
            rows.append(dict(zip(columns,values)))
    assert keys,name
    mapped={tuple(row[k] for k in keys):row for row in rows}
    assert len(mapped)==len(rows)
    return columns,keys,mapped

def compare(left,right,names):
    a,b=sql(left),sql(right)
    schemas=lambda s:{m[1]:re.sub(r'AUTO_INCREMENT=\d+','AUTO_INCREMENT=COUNTER',m[0]) for m in re.finditer(r'CREATE TABLE `([^`]+)`.*?;\n',s,re.S)}
    sa,sb=schemas(a),schemas(b)
    report={'before_tables':len(sa),'after_tables':len(sb),'added_tables':sorted(sb.keys()-sa.keys()),'removed_tables':sorted(sa.keys()-sb.keys()),'changed_schema':sorted(k for k in sa.keys()&sb.keys() if sa[k]!=sb[k]),'tables':{}}
    for name in names:
        ca,ka,ra=table(a,'cms_'+name);cb,kb,rb=table(b,'cms_'+name)
        assert ca==cb and ka==kb
        fields={}
        for key in ra.keys()&rb.keys():
            for field in ca:
                if ra[key][field]!=rb[key][field]:fields[field]=fields.get(field,0)+1
        report['tables'][name]={'before_rows':len(ra),'after_rows':len(rb),'added_keys':len(rb.keys()-ra.keys()),'removed_keys':len(ra.keys()-rb.keys()),'changed_fields':fields}
    return report

names=json.loads((private/'snapshot-diagnostic.json').read_text())['changed_keys']
report={'helper_to_preupgrade':compare(Path('/root/composr-nusearch-helper-live-20261210/after-resume.tar.gz'),base/'before-upgrade.tar.gz',names), 'preupgrade_to_postupgrade':compare(base/'before-upgrade.tar.gz',base/'before-csv.tar.gz',names)}
(base/'upgrade-data-field-comparison.json').write_text(json.dumps(report,indent=2)+'\n')
print(json.dumps(report))
