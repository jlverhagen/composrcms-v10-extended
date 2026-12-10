"""Compare physical CREATE TABLE definitions from two already captured private readable backups."""
import pathlib,tarfile,re,json
base=pathlib.Path('/root/composr-nusearch-live-20261209');schemas=[]
for name in ['before-addon.tar.gz','after-checkpoint.tar.gz']:
 with tarfile.open(base/name) as archive:
  raw=[archive.extractfile(member).read() for member in archive.getmembers() if member.isfile()]
  matches=[data.decode('utf-8') for data in raw if b'CREATE TABLE `cms_config`' in data];assert len(matches)==1
  schemas.append({m.group(1):re.sub(r'AUTO_INCREMENT=\d+','AUTO_INCREMENT=COUNTER',m.group(0)) for m in re.finditer(r'CREATE TABLE `([^`]+)`.*?;\n',matches[0],re.S)})
before,after=schemas
result={'before_tables':len(before),'after_tables':len(after),'added_tables':sorted(after.keys()-before.keys()),'removed_tables':sorted(before.keys()-after.keys()),'changed_existing_schema':sorted(k for k in before.keys()&after.keys() if before[k]!=after[k])}
(base/'independent-schema-comparison.json').write_text(json.dumps(result,indent=2))
(base/'db-meta-indices-schema-comparison.json').write_text(json.dumps({'before':before['cms_db_meta_indices'],'after':after['cms_db_meta_indices']},indent=2));print(json.dumps(result))
