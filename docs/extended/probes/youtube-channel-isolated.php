<?php
namespace W15YouTube;
use DateTime;use DateInterval;use Exception;
if(PHP_SAPI!=='cli'){exit(2);}
// Keep the captured stream harness for the historical source supplied by Hub.
if (!isset($argv[3])) {
    require __DIR__ . '/youtube-channel-cron.php';
    exit;
}
$root=$argv[1];$source_root=$argv[3]??$root;$vectors_path=$argv[2];$checks=0;$cases=0;$failures=array();$vectors=array();
error_reporting(E_ALL);date_default_timezone_set('UTC');set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new \ErrorException($s,0,$n,$f,$l);}return false;});
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new \RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];try{$f();}catch(\Throwable$e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
function source($p){$s=\file_get_contents($p);eval('namespace '.__NAMESPACE__.';use DateTime;use DateInterval;use Exception;'.substr($s,strpos($s,'<?php')+5));}
function core_function($path,$name){$ts=token_get_all(\file_get_contents($path));for($i=0;$i<count($ts);$i++){if(!is_array($ts[$i])||$ts[$i][0]!==T_FUNCTION){continue;}$j=$i+1;while(is_array($ts[$j])&&$ts[$j][0]===T_WHITESPACE){$j++;}if(!is_array($ts[$j])||$ts[$j][1]!==$name){continue;}$c='';$d=0;$opened=false;for($j=$i;$j<count($ts);$j++){$t=$ts[$j];$c.=is_array($t)?$t[1]:$t;if($t==='{'){$d++;$opened=true;}if($t==='}'){$d--;if($opened&&$d===0){eval('namespace '.__NAMESPACE__.';'.$c);return;}}}}throw new \RuntimeException('missing Core helper');}

class Tempcode{public $name;public $params;public $pieces=array();function __construct($n='',$p=array()){$this->name=$n;$this->params=$p;}function attach($x){$this->pieces[]=$x;}}
function do_template($n,$p){return new Tempcode($n,$p);}function i_solemnly_declare(...$a){}function cms_version_number(){return 10.0;}
function get_option($k,$missing=false){return $GLOBALS['options'][$k]??null;}
function delete_config_option($k){$GLOBALS['deleted'][]=$k;}
function file_get_contents($url,...$a){$parts=parse_url($url);ck($parts['scheme']==='https'&&$parts['host']==='www.googleapis.com','only captured v3 API host');parse_str($parts['query'],$q);$method=basename($parts['path']);$GLOBALS['requests'][]=array('method'=>$method,'query'=>$q);if(isset($GLOBALS['transport'][$method])){return $GLOBALS['transport'][$method];}if($method==='channels'){return json_encode(array('items'=>array(array('contentDetails'=>array('relatedPlaylists'=>array('uploads'=>'PLfixture'))))));}if($method==='playlistItems'){return json_encode(array('pageInfo'=>array('totalResults'=>is_array($GLOBALS['entries'])?count($GLOBALS['entries']):3),'items'=>$GLOBALS['entries']));}if($method==='videos'){return json_encode($GLOBALS['metadata'][$q['id']]??video_fixture());}throw new \RuntimeException('unexpected endpoint');}
function entry_fixture($id='videoA',$privacy='public') {
    $thumbs = array(
        'default'=>array('url'=>'https://i.ytimg.com/vi/'.$id.'/default.jpg','width'=>120,'height'=>90),
        'medium'=>array('url'=>'https://i.ytimg.com/vi/'.$id.'/mqdefault.jpg','width'=>320,'height'=>180),
        'high'=>array('url'=>'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg','width'=>480,'height'=>360),
    );
    $snippet = array('title'=>'Fixture video','description'=>'Fixture description','channelTitle'=>'Fixture channel','channelId'=>'UCfixture','publishedAt'=>'2026-12-05T12:00:00Z','resourceId'=>array('videoId'=>$id),'thumbnails'=>$thumbs);
    return array('status'=>array('privacyStatus'=>$privacy),'snippet'=>$snippet);
}

function video_fixture($duration='PT2M3S'){return array('items'=>array(array('contentDetails'=>array('duration'=>$duration),'statistics'=>array('viewCount'=>'10','favoriteCount'=>'0','likeCount'=>'8','dislikeCount'=>'2'),'status'=>array('embeddable'=>true))));}
function reset_fixture(){$GLOBALS['entries']=array(entry_fixture());$GLOBALS['metadata']=array();$GLOBALS['transport']=array();$GLOBALS['requests']=array();$GLOBALS['deleted']=array();$GLOBALS['options']=array('youtube_channel_block_api_key'=>'synthetic-key','youtube_channel_block_update_time'=>'60','channel_update_time'=>null);}
function run_block($map=array()){$map+=array('playlist_id'=>'PLfixture');$p=(new Block_youtube_channel())->run($map);$main=$p->params;unset($main['CONTENT']);$styles=array();foreach($p->params['CONTENT']->pieces as$piece){$styles[]=$piece->params;}$GLOBALS['vectors'][]=array('main'=>$main,'styles'=>$styles);return $p;}
foreach(array('I_UNDERSTAND_SQL_INJECTION'=>1,'I_UNDERSTAND_XSS'=>2,'I_UNDERSTAND_PATH_INJECTION'=>4)as$k=>$v){define(__NAMESPACE__.'\\'.$k,$v);}
source($source_root.'/sources_custom/blocks/youtube_channel.php');source($source_root.'/sources_custom/hooks/systems/addon_registry/youtube_channel_integration_block.php');source($source_root.'/sources_custom/hooks/systems/config/youtube_channel_block_api_key.php');source($source_root.'/sources_custom/hooks/systems/config/youtube_channel_block_update_time.php');core_function($root.'/sources/global3.php','float_to_raw_string');
reset_fixture();
tc('registry/config/cache',function()use($root){$r=new Hook_addon_registry_youtube_channel_integration_block();ck(count($r->get_file_list())===12,'12 payloads');foreach($r->get_file_list()as$f){ck(is_file($root.'/'.$f),'payload exists');}ck((new Hook_config_youtube_channel_block_api_key())->get_default()==='','empty credential default');ck((new Hook_config_youtube_channel_block_update_time())->get_default()==='60','TTL default');ck((new Block_youtube_channel())->caching_environment()['ttl']===60,'configured TTL');});
foreach(array(null,'old')as$old){tc('registry legacy config '.json_encode($old),function()use($old){reset_fixture();$GLOBALS['options']['channel_update_time']=$old;(new Hook_addon_registry_youtube_channel_integration_block())->install();ck($GLOBALS['deleted']===($old===null?array():array('channel_update_time')),'delete captured only');});}
tc('valid playlist',function(){reset_fixture();$p=run_block();ck($p->name==='BLOCK_YOUTUBE_CHANNEL','main template');ck($p->params['CHANNEL_ERROR']==='','valid fixture no error');$s=$p->params['CONTENT']->pieces[0]->params;ck($s['DURATION_NUMERIC']==='00:02:03','native DateInterval formatting');ck($s['VIDEO_TITLE']==='Fixture video'&&$s['VIDEO_URL']==='https://www.youtube.com/watch?v=videoA','video values');ck(count($GLOBALS['requests'])===2,'playlist and per-video captured requests');});
foreach(array('id=UCfixture','username=fixture','fixture')as$name){tc('channel mode '.$name,function()use($name){reset_fixture();$p=run_block(array('name'=>$name));ck(count($GLOBALS['requests'])===3,'channels/playlist/video');ck($p->params['CHANNEL_ERROR']==='','resolved upload playlist');});}
tc('empty playlist',function(){reset_fixture();$GLOBALS['entries']=array();$p=run_block();ck($p->params['CHANNEL_NAME']==='','channel name initialized on empty response');ck($p->params['CHANNEL_ERROR']!=='','expected empty playlist error');});
foreach(array('channels','playlistItems','videos')as$method){tc('failed transport '.$method,function()use($method){reset_fixture();$GLOBALS['transport'][$method]=false;$p=run_block($method==='channels'?array('name'=>'fixture'):array());ck($p->params['CHANNEL_ERROR']!=='','controlled missing-data error');});}
foreach(array('start_video','max_videos','show_player','thumbnail','nothumbplayer')as$key){foreach(array('nonsense','2.5','-5','99')as$value){tc('numeric '.$key.' '.$value,function()use($key,$value){reset_fixture();$p=run_block(array($key=>$value));ck($p instanceof Tempcode,'numeric parameter handled');});}}
foreach(array('private','unlisted')as$privacy){tc('privacy '.$privacy,function()use($privacy){reset_fixture();$GLOBALS['entries']=array(entry_fixture('videoA',$privacy));$p=run_block();ck(count($p->params['CONTENT']->pieces)===0,'nonpublic omitted');ck(count($GLOBALS['requests'])===1,'no private metadata lookup');});}
foreach(array(null,array(),array('snippet'=>array('resourceId'=>array('videoId'=>'videoA'))),array('status'=>array('privacyStatus'=>'public'),'snippet'=>array()))as$i=>$row){tc('malformed row '.$i,function()use($row){reset_fixture();$GLOBALS['entries']=array($row);$p=run_block();ck(count($p->params['CONTENT']->pieces)===0,'malformed row omitted');});}
tc('non-array items',function(){reset_fixture();$GLOBALS['transport']['playlistItems']='{"pageInfo":{"totalResults":1},"items":{"invalid":true}}';$p=run_block();ck(count($p->params['CONTENT']->pieces)===0,'invalid collection omitted');});
foreach(array('channels','videos')as$method){tc('non-array '.$method,function()use($method){reset_fixture();$GLOBALS['transport'][$method]='{"items":{"invalid":true}}';$p=run_block($method==='channels'?array('name'=>'fixture'):array());ck($p->params['CHANNEL_ERROR']!=='','invalid endpoint collection controlled');});}
foreach(array('title','description','publishedAt','thumbnails')as$key){tc('missing snippet '.$key,function()use($key){reset_fixture();unset($GLOBALS['entries'][0]['snippet'][$key]);$p=run_block();ck(count($p->params['CONTENT']->pieces)===1,'missing optional snippet handled');});}
foreach(range(0,7)as$t){tc('sparse thumbnail '.$t,function()use($t){reset_fixture();$p=run_block(array('thumbnail'=>strval($t)));$s=$p->params['CONTENT']->pieces[0]->params;ck(is_string($s['THUMBNAIL'])&&$s['THUMBNAIL']!=='','selected thumbnail populated');foreach(range(0,7)as$i){ck(is_string($s['THUMBNAIL_'.$i])&&$s['THUMBNAIL_'.$i]!=='','all URLs have fallback');ck(is_string($s['THUMBWIDTH_'.$i])&&$s['THUMBWIDTH_'.$i]!=='','all widths normalized');}});}
tc('cache partitioning', function () {
    reset_fixture();
    $base = block_youtube_channel__cache_on(array());
    foreach (array('embed_allowed' => '0', 'template_style' => 'compact', 'api_key' => 'block-key') as $key => $value) {
        $other = block_youtube_channel__cache_on(array($key => $value));
        ck($base !== $other, 'partition ' . $key);
        ck(strpos(serialize($other), 'block-key') === false, 'no inline credential');
    }
    ck(strpos(serialize($base), 'synthetic-key') === false, 'no site credential');
    $GLOBALS['options']['youtube_channel_block_api_key'] = 'rotated';
    ck($base !== block_youtube_channel__cache_on(array()), 'site key rotation');
    ck(block_youtube_channel__cache_on(array('name'=>'a','title'=>'b')) === block_youtube_channel__cache_on(array('title'=>'b','name'=>'a')), 'stable parameter order');
});
foreach(array('PT0S'=>'00:00:00','PT1S'=>'00:00:01','PT1M'=>'00:01:00','PT1H'=>'01:00:00','PT25H1M2S'=>'25:01:02','P1D'=>'24:00:00','P2DT3H4S'=>'51:00:04','PT1H5S'=>'01:00:05','PT65M'=>'01:05:00')as$duration=>$expected){tc('duration '.$duration,function()use($duration,$expected){reset_fixture();$GLOBALS['metadata']['videoA']=video_fixture($duration);$p=run_block();ck($p->params['CONTENT']->pieces[0]->params['DURATION_NUMERIC']===$expected,'elapsed duration');if ($duration==='PT1H5S') {ck($p->params['CONTENT']->pieces[0]->params['DURATION_TEXT']==='1 hour, 5 seconds','sparse units');}});}
foreach(array('', 'invalid', null, array(), 'PT', 'P1DT', 'P1M')as$i=>$duration){tc('invalid duration '.$i,function()use($duration){reset_fixture();$GLOBALS['metadata']['videoA']=video_fixture($duration);$p=run_block();ck(count($p->params['CONTENT']->pieces)===0,'invalid duration omitted');ck($p->params['CHANNEL_ERROR']!=='','duration error reported');});}
tc('missing status/statistics',function(){reset_fixture();$m=video_fixture();unset($m['items'][0]['status'],$m['items'][0]['statistics']);$GLOBALS['metadata']['videoA']=$m;$p=run_block();$s=$p->params['CONTENT']->pieces[0]->params;ck($s['EMBEDPLAYER_ALLOWED']===false&&$s['VIEWS']===0,'metadata defaults');});
tc('malformed statistics',function(){reset_fixture();$m=video_fixture();$m['items'][0]['statistics']=array('viewCount'=>array(),'likeCount'=>'invalid','dislikeCount'=>array(),'favoriteCount'=>null);$GLOBALS['metadata']['videoA']=$m;$p=run_block();ck($p->params['CONTENT']->pieces[0]->params['RATING_NUM_RATES']==='0','invalid stats ignored before math');});
file_put_contents($vectors_path,json_encode($vectors,JSON_PRETTY_PRINT));
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'render_vectors'=>count($vectors),'limits'=>'Actual block/registry/config and exact Core float formatter; native PHP JSON/date/DateInterval/regex/string/arithmetic. Only namespace file_get_contents redirected to captured synthetic API v3 responses; no live HTTP/API key/quota. Config reads/deletion and Tempcode calls captured. No real CMS/bootstrap/cache/Comcode/install/FPM/browser/provider/credential/security/visual/full ISO duration acceptance; larger work #247.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
