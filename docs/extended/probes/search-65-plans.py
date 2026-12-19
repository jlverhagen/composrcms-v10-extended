"""Run on an empty socket-only schema via a mysql -NB compatible client, never on the site."""
import sys, subprocess, statistics
client=sys.argv[1:]
def run(sql):
    return subprocess.check_output(client,input="SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;"+sql+';\n',text=True,timeout=60).splitlines()
if not __debug__ or run('SELECT @@skip_networking,DATABASE()')!=['1\tfixture65']:
    raise RuntimeError('Private fixture65 database required')
for engine in ['MyISAM','InnoDB']:
    news='items'+engine
    keywords='terms'+engine
    run(f"""
    CREATE TABLE {news}(id INT PRIMARY KEY,news_category INT,date_and_time INT,title TEXT,news TEXT,news_article TEXT,FULLTEXT(title,news,news_article)) ENGINE={engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    CREATE TABLE {keywords}(meta_for_type VARCHAR(20),meta_for_id VARCHAR(80),meta_keyword TEXT,INDEX(meta_for_type,meta_for_id),INDEX(meta_keyword(250)),FULLTEXT(meta_keyword)) ENGINE={engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    CREATE TABLE series{engine}(n INT);
    INSERT INTO series{engine} VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9);
    INSERT INTO {news} SELECT i,IF(i%4=0,2,1),i,'title',IF(i<=2000,'quartzmark','filler'),'article'
        FROM (SELECT 1+a.n+b.n*10+c.n*100+d.n*1000 i FROM series{engine} a,series{engine} b,series{engine} c,series{engine} d) x;
    INSERT INTO {keywords} SELECT 'news',id,IF(id<=2000,'quartzmark','splitmark') FROM {news} WHERE id<=4000;
    ANALYZE TABLE {news},{keywords}""")
    for word in ['quartzmark','splitmark']:
        body=f" FROM {news} r WHERE r.news_category IN (1) AND MATCH(r.title,r.news,r.news_article) AGAINST ('quartzmark' IN BOOLEAN MODE)"
        meta=f" FROM {news} r JOIN {keywords} m ON m.meta_for_type='news' AND m.meta_for_id=CAST(r.id AS CHAR) WHERE m.meta_keyword='{word}' AND r.news_category IN (1)"
        queries=['SELECT DISTINCT r.id,r.news_category'+meta+' LIMIT 1000']  # First branch fills the cap.
        small_tags=run('SELECT DISTINCT r.id,r.news_category'+meta+' AND r.id<=2500 LIMIT 1000')
        small_news=run('SELECT r.id,r.news_category'+body+' AND r.id<=800 LIMIT 1000')
        assert len(small_news)==600
        if word=='splitmark':
            assert len(set(small_tags+small_news))==975
        original=['SELECT COUNT(*) FROM (SELECT 1'+part+' LIMIT 1000) c' for part in [meta,body]]
        original.append('SELECT COUNT(*) FROM (SELECT DISTINCT r.id'+meta+' AND NOT EXISTS (SELECT 1 FROM (SELECT r.id'+body+' LIMIT 1000) hits WHERE hits.id=r.id) LIMIT 1000) t')
        for q in queries+['SELECT r.id,r.news_category'+body+' LIMIT 1000']:
            for row in run('EXPLAIN '+q):
                print(engine,word,'plan',row)
        for batch in [original,queries]:
            sql=';'.join(['SET @stamp=NOW(6)']+batch+["SELECT CONCAT('ms=',TIMESTAMPDIFF(MICROSECOND,@stamp,NOW(6))/1000)"])
            result=run(';'.join([sql]*4))
            times=[float(x[3:]) for x in result if x.startswith('ms=')]
            if batch==queries:
                ids={int(x.split()[0]) for x in result if not x.startswith('ms=')}
                assert len(ids)==1000
                assert len(run('SELECT DISTINCT r.*'+meta+' ORDER BY r.date_and_time DESC,r.id ASC LIMIT 1'))==1
            print(engine,word,len(batch),'queries median ms',statistics.median(times[1:]),flush=True)
