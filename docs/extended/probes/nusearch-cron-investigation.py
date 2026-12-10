"""Read scheduler and retained historical cron evidence; never execute the site scheduler."""
import pathlib,subprocess,json,os
assert os.geteuid()==0
base=pathlib.Path('/root/composr-nusearch-resume-20261209')
command='/home/composr/public_html/data/cron_bridge.php'
schedules=[{'line':i,'text':line} for i,line in enumerate(pathlib.Path('/etc/crontab').read_text().splitlines(),1) if command in line]
log_lines=[line for line in pathlib.Path('/var/log/cron').read_text(errors='replace').splitlines() if command in line and '18:35:02' in line and ('Dec  9' in line or 'Dec 9' in line)]
r=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@1796862800','--until','@1796863020','--no-pager','-o','json'],capture_output=True,text=True)
assert r.returncode==0
messages=[json.loads(line) for line in r.stdout.splitlines() if line.strip()]
result={'source':'/etc/crontab','schedules':schedules,'dispatch_records':log_lines,'journal_tag':'composr-v10-test-cron','messages':[{'epoch_us':row.get('__REALTIME_TIMESTAMP'),'message':row.get('MESSAGE','')}for row in messages]}
with (base/'cron-bridge-confirmed.json').open('x') as f:json.dump(result,f,indent=2)
with (base/'cron-bridge-confirmed-output.jsonl').open('x') as f:f.write(r.stdout)
print(json.dumps({'schedules':schedules,'dispatch_records':len(log_lines),'journal_messages':len(messages)}))
