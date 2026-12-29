<?php
namespace W15Translation;
/** Actual translation sources/Core cache body, native owned cache files; no real provider or DB. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1];$scratch=$argv[2];$checks=0;$cases=0;$failures=array();
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new \ErrorException($s,0,$n,$f,$l);}return false;});
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new \RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];try{$f();}catch(\Throwable$e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
function source($path){$s=file_get_contents($path);eval('namespace '.__NAMESPACE__.';'.substr($s,strpos($s,'<?php')+5));}
function extract_cache($path){$ts=token_get_all(file_get_contents($path));for($i=0;$i<count($ts);$i++){if(!is_array($ts[$i])||$ts[$i][0]!==T_FUNCTION){continue;}$j=$i+1;while(is_array($ts[$j])&&$ts[$j][0]===T_WHITESPACE){$j++;}if(!is_array($ts[$j])||$ts[$j][1]!=='cache_and_carry'){continue;}$code='';$d=0;$open=false;for($j=$i;$j<count($ts);$j++){$t=$ts[$j];$code.=is_array($t)?($t[0]===T_STRING&&$t[1]==='cache_and_carry'?'core_cache_and_carry':$t[1]):$t;if($t==='{'){$d++;$open=true;}if($t==='}'&&--$d===0&&$open){eval('namespace '.__NAMESPACE__.';'.$code);return;}}}throw new \RuntimeException('missing cache body');}
class DBFixture
{
    public $cached = null, $calls = [], $tables = [], $budget = ['b_revision'=>0, 'b_data'=>'{}'], $conflicts = 0;
    public function table_exists($name, $real = false) { return !$real || isset($this->tables[$name]); }
    public function query_select_value_if_there(...$a) { return $this->budget['b_revision']; }
    public function query_select($name,$fields,$map,...$rest) {
        if ($name === 'translation_budget') return [$this->budget];
        if ($name === 'translation_recent') return [];
        $this->calls[] = ['select',$map];
        return $this->cached === null ? [] : [$map + ['t_text_result'=>$this->cached]];
    }
    public function query_update($name,$data,$where,...$rest) {
        if ($this->conflicts-- > 0 || $where['b_revision'] !== $this->budget['b_revision']) return 0;
        $this->budget = $data;
        return 1;
    }
    public function query_insert(...$a) { $this->calls[] = ['insert',$a]; }
    public function create_table(...$a) { $this->tables[$a[0]] = true; $this->calls[] = ['create',$a]; }
    public function create_index(...$a) { $this->calls[] = ['index',$a]; }
}
function is_guest() { return get_member() === 0; }
function cms_version_number(){return 10.0;}function require_code($s){}function get_custom_file_base(){return $GLOBALS['scratch'];}function mixed(){return null;}
function call_user_func_array($f,$a){return \call_user_func_array(__NAMESPACE__.'\\'.$f,$a);}
function cms_file_get_contents_safe($p){ck(strpos($p,$GLOBALS['scratch'].'/')===0,'owned cache read');return file_get_contents($p);}
function cms_file_put_contents_safe($p,$s,$flags){ck(strpos($p,$GLOBALS['scratch'].'/')===0,'owned cache write');file_put_contents($p,$s);}

function get_option($name, $optional = false) {
    return $name === 'translation_reader_requests' ? $GLOBALS['enabled'] : $GLOBALS['key'];
}
function user_lang() { return $GLOBALS['locale']; }
function get_member() { return $GLOBALS['reader']; }
function get_session_id() { return $GLOBALS['session']; }
function get_zone_name() { return 'site'; }
function get_page_name() { return $GLOBALS['page']; }
function get_site_salt() { return 'synthetic-site'; }
function csrf_filter_active() { return $GLOBALS['filter']; }
function generate_csrf_token() { return $GLOBALS['token']; }
function check_csrf_token($token) {
    ++$GLOBALS['verified'];
    if ($token !== $GLOBALS['token'] || !$GLOBALS['valid']) throw new \RuntimeException('invalid form');
}
function do_lang($s, $arg = '') { return $s . $arg; }
function escape_html($s) { return htmlspecialchars($s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function find_theme_image($s) { return 'https://fixture.invalid/google_translate.svg'; }
function time() { return $GLOBALS['clock']; }
function function_exists($name) { return $name === 'curl_init' ? $GLOBALS['available'] : \function_exists($name); }
function cache_and_carry($func, $args, $timeout = null) {
    if ($GLOBALS['override_enabled']) return $GLOBALS['override'];
    return core_cache_and_carry($func, $args, $timeout);
}
foreach (['CURLOPT_HTTPHEADER','CURLOPT_SSL_VERIFYHOST','CURLOPT_SSL_VERIFYPEER','CURLOPT_FOLLOWLOCATION',
          'CURLOPT_CONNECTTIMEOUT','CURLOPT_TIMEOUT','CURLOPT_WRITEFUNCTION','CURLOPT_POSTFIELDS','CURLINFO_HTTP_CODE'] as $option) {
    define(__NAMESPACE__.'\\'.$option, $option);
}
function curl_init($url) { return (object)['url'=>$url]; }
function curl_setopt_array($handle, $options) { $handle->options = $options; return true; }
function curl_getinfo($handle, $key) { return $GLOBALS['status']; }
function curl_exec($handle) {
    $o = $handle->options;
    $url = $handle->url;
    $body = $o[CURLOPT_POSTFIELDS] ?? null;
    $GLOBALS['http'][] = [$url, $body];
    ck($url === 'https://translation.googleapis.com/language/translate/v2'.($body === null ? '/languages' : ''), 'fixed endpoint');
    ck(!$o[CURLOPT_FOLLOWLOCATION] && $o[CURLOPT_SSL_VERIFYHOST] === 2 && $o[CURLOPT_SSL_VERIFYPEER], 'transport');
    ck(in_array('X-Goog-Api-Key: synthetic-key', $o[CURLOPT_HTTPHEADER], true), 'key header');
    $value = $body === null ? $GLOBALS['langs_reply'] : $GLOBALS['reply'];
    if (!is_string($value)) return false;
    foreach (str_split($value, 16384) as $chunk) {
        if ($o[CURLOPT_WRITEFUNCTION]($handle, $chunk) !== strlen($chunk)) return false;
    }
    return true;
}
function reset_fixture() {
    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $GLOBALS['SITE_DB'] = new DBFixture();
    $GLOBALS['enabled'] = '1';
    $GLOBALS['key'] = 'synthetic-key';
    $GLOBALS['token'] = bin2hex(random_bytes(12));
    $GLOBALS['reader'] = 12;
    $GLOBALS['session'] = 'fixture-session';
    $GLOBALS['page'] = 'example';
    $GLOBALS['locale'] = 'FR';
    $GLOBALS['filter'] = $GLOBALS['valid'] = $GLOBALS['available'] = true;
    $GLOBALS['verified'] = 0;
    $GLOBALS['clock'] = \time();
    $GLOBALS['status'] = 200;
    $GLOBALS['http'] = [];
    $GLOBALS['reply'] = '{"data":{"translations":[{"translatedText":"Bonjour"}]}}';
    $GLOBALS['langs_reply'] = '{"data":{"languages":[{"language":"fr"},{"language":"en"},{"language":"pt-BR"}]}}';
    $GLOBALS['override_enabled'] = true;
    $GLOBALS['override'] = serialize(json_decode($GLOBALS['langs_reply'],true));
}
function render($text='Hello', $mode=1, $from='EN') {
    return (new Hook_symbol_PROVIDE_WITH_TRANSLATION())->run([$text,(string)$mode,$from]);
}
function choose($text='Hello', $mode=1, $from='EN') {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $html = render($text, $mode, $from);
    ck(str_contains($html, '<details') && str_contains($html, 'method="post"') && !str_contains($html, 'synthetic-key'), 'private review');
    ck(preg_match('/name="translation_request" value="([^"]+)"/', $html, $m) === 1, 'explicit submit');
    ck(!$GLOBALS['http'], 'review stays offline');
    $_POST = ['csrf_token'=>$GLOBALS['token'],'translation_request'=>$m[1]];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    return $html;
}
foreach(array('FILE_WRITE_FAILURE_SOFT'=>1,'FILE_WRITE_FIX_PERMISSIONS'=>2)as$k=>$v){define($k,$v);}
source($root.'/sources_custom/translation.php');source($root.'/sources_custom/hooks/systems/addon_registry/translation.php');source($root.'/sources_custom/hooks/systems/symbols/PROVIDE_WITH_TRANSLATION.php');source($root.'/sources_custom/hooks/systems/startup/translation.php');extract_cache($root.'/sources/files2.php');
if(!is_dir($scratch.'/safe_mode_temp')){mkdir($scratch.'/safe_mode_temp',0700,true);}reset_fixture();
tc('startup fallback symbol',function(){ck((new Hook_symbol_PROVIDE_WITH_TRANSLATION())->run(array('Original'))==='Original','symbol survives missing startup constant');});(new Hook_startup_translation())->run();
tc('registry schema SVG',function()use($root){$r=new Hook_addon_registry_translation();ck(count($r->get_file_list())===9,'nine payloads');foreach($r->get_file_list()as$p){ck(is_file($root.'/'.$p),'payload exists');}$r->install();ck(count($GLOBALS['SITE_DB']->calls)===5,'captured schema/index');$r->install(1);ck(count($GLOBALS['SITE_DB']->calls)===5,'upgrade preserves table');$r->uninstall();ck(count($GLOBALS['SITE_DB']->calls)===5,'no destructive soft uninstall');ck(strpos(file_get_contents($root.'/themes/default/images_custom/google_translate.svg'),'<svg')!==false,'SVG static contract');});

source($root.'/sources_custom/hooks/systems/config/translation_reader_requests.php');
tc('admin option', function () use ($root) {
    $hook = new Hook_config_translation_reader_requests();
    $details = $hook->get_details();
    ck($hook->get_default() === '0' && $details['type'] === 'tick' && $details['addon'] === 'translation', 'off by default');
    $ini = file_get_contents($root.'/lang_custom/EN/translation_reader.ini');
    foreach (['human_name','explanation'] as $field) {
        ck(str_contains($ini, "\n".explode(':',$details[$field])[1].'='), 'option language string');
    }
});
foreach (['enabled'=>'0','available'=>false,'key'=>'','filter'=>false] as $field=>$value) {
    tc('disabled '.$field,function () use ($field,$value) {
        reset_fixture();
        choose();
        $GLOBALS[$field] = $value;
        ck(render() === 'Hello','revocation');
        $_SERVER['REQUEST_METHOD'] = 'GET';
        ck(render() === 'Hello' && !$GLOBALS['http'], 'no prompt or transmission');
    });
}
foreach (['reader'=>14,'locale'=>'EN','session'=>'new','page'=>'other','clock'=>\time()+1000,'enabled'=>null] as $field=>$value) {
    tc('binding '.$field,function () use ($field,$value) {
        reset_fixture();
        choose();
        $GLOBALS[$field] = $value;
        ck(render() === 'Hello' && !$GLOBALS['http'], 'changed selection');
    });
}
tc('reader action required',function () {
    reset_fixture();
    ck(translate_text('Hello',1,'EN') === null, 'ordinary call');
    choose();
    $form = $_POST;
    $_POST = [];
    ck(render() === 'Hello', 'unrelated post');
    $_POST = $form;
    ck(render('Other') === 'Other' && render('Hello',2) === 'Hello' && render('Hello',1,'PT_BR') === 'Hello', 'other item');
    $_POST['csrf_token'] = 'different';
    ck(render() === 'Hello' && !$GLOBALS['http'], 'token changed');
    $_POST = $form;
    $GLOBALS['valid'] = false;
    try { render(); ck(false,'invalid token accepted'); } catch (\RuntimeException $e) { ck($e->getMessage() === 'invalid form','invalid token'); }
    ck(!$GLOBALS['http'], 'failed before transmission');
});
tc('resubmission after a failed provider request',function () {
    reset_fixture();
    choose();
    $form = $_POST;
    $GLOBALS['status'] = 503;
    render();
    $_POST = $form;
    $GLOBALS['status'] = 200;
    ck(str_contains(render(),'TRANSLATION_UNAVAILABLE') && count($GLOBALS['http']) === 1, 'no repeated delivery');
    ck(count($GLOBALS['SITE_DB']->calls) === 3, 'no insert on replay');
});
tc('cold and warm native cache',function () {
    reset_fixture();
    $GLOBALS['override_enabled'] = false;
    ck(_get_google_lang_code('FR') === null && !$GLOBALS['http'],'local lookup');
    choose();
    ck(str_contains(render(),'Bonjour') && count($GLOBALS['http']) === 2, 'one language list and one translation');
    ck(_get_google_lang_code('PT_BR') === 'pt-br' && _get_google_lang_code('XX') === null && count($GLOBALS['http']) === 2,'warm metadata');
});
foreach ([null,false,42,'garbage','a:0:{}',serialize(['data'=>['languages'=>null]]),serialize(['data'=>['languages'=>[null,3,[],['language'=>[]]]]])] as $i=>$value) {
    tc('metadata '.$i,function () use ($value) {
        reset_fixture();
        $GLOBALS['override'] = $value;
        choose();
        ck(str_contains(render(),'TRANSLATION_UNAVAILABLE') && !$GLOBALS['http'],'invalid metadata');
    });
}
foreach ([0,1,2] as $mode) {
    foreach (['EN',null] as $from) {
        tc('successful context '.$mode.' '.$from,function () use ($mode,$from) {
            reset_fixture();
            choose('Hello',$mode,$from);
            $html = render('Hello',$mode,$from);
            ck(str_contains($html,'Bonjour') && !str_contains($html,'UNAVAILABLE'),'translated');
            ck(str_contains($html, 'lang="fr-x-mtfrom-'.($from === null ? 'und' : 'en').'"'), 'language');
            ck(substr_count($html, 'alt="Powered by Google Translate"') === 1, 'one adjacent badge');
            ck(str_contains($html, 'https://docs.cloud.google.com/translate/attribution#disclaimer'), 'disclaimer link');
            $request = json_decode($GLOBALS['http'][0][1],true);
            ck($request['format'] === 'text' && $request['target'] === 'fr' && $request['q'] === 'Hello','request');
            ck(isset($request['source']) === ($from !== null),'source');
            ck(count($GLOBALS['SITE_DB']->calls) === 3 && $GLOBALS['verified'] === 1,'check and insert');
            render('Hello',$mode,$from);
            ck(count($GLOBALS['http']) === 1,'one action');
        });
    }
}
tc('only reviewed prose',function () {
    reset_fixture();
    $text = '<b title="local">A &amp; B</b>';
    $html = choose($text);
    ck(str_contains($html,'>A &amp; B</pre>'),'exact preview');
    $_POST['q'] = 'unrelated';
    render($text);
    ck(json_decode($GLOBALS['http'][0][1],true)['q'] === 'A & B','no attributes or posted content');
});
foreach ([null,false,42,'bad-json','null','{}',str_repeat('x',262145),['bad'],200,429,503] as $i=>$value) {
    tc('provider failure '.$i,function () use ($value) {
        reset_fixture();
        if (is_int($value) && $value >= 200) {
            $GLOBALS['status'] = $value === 200 ? 302 : $value;
        } else {
            $GLOBALS['reply'] = $value;
        }
        choose();
        ck(str_contains(render(),'TRANSLATION_UNAVAILABLE') && count($GLOBALS['SITE_DB']->calls) === 2,'no insert');
    });
}

foreach ([null,42,false,' Hello ','Bonjour'] as $i=>$cached) {
    tc('local cached value '.$i,function () use ($cached) {
        reset_fixture();
        $GLOBALS['enabled'] = '0';
        $GLOBALS['SITE_DB']->cached = $cached;
        ck(translate_text('Hello',0,'EN','FR') === ($cached === 'Bonjour' ? 'Bonjour' : null), 'local result');
        ck(!$GLOBALS['http'], 'offline');
    });
}
foreach ([' ', "a\0b", str_repeat('x',65537), [], false, 42] as $i=>$value) {
    tc('invalid translated value '.$i,function () use ($value) {
        reset_fixture();
        $GLOBALS['reply'] = json_encode(['data'=>['translations'=>[['translatedText'=>$value]]]]);
        choose();
        ck(str_contains(render(),'TRANSLATION_UNAVAILABLE') && count($GLOBALS['SITE_DB']->calls) === 2,'no invalid insert');
    });
}
foreach ([99, -1, 'bad', '1.5', '1e0'] as $mode) {
    tc('refuse invalid context '.$mode, function () use ($mode) {
        reset_fixture();
        ck(translate_text('Hello', $mode, 'EN', 'FR') === null, 'invalid direct context');
        ck((new Hook_symbol_PROVIDE_WITH_TRANSLATION())->run(['Hello', $mode, 'EN']) === 'Hello', 'original only');
        ck(!$GLOBALS['http'] && !$GLOBALS['SITE_DB']->calls, 'no side effects');
    });
}
foreach ([0, 1, 2] as $mode) {
    foreach ([false, true] as $hit) {
        tc('text output '.$mode.' '.(int)$hit, function () use ($mode, $hit) {
            reset_fixture();
            $value = 'Café <b>Bonjour</b> &amp; thé';
            if ($hit) {
                $GLOBALS['SITE_DB']->cached = $value;
            } else {
                $GLOBALS['reply'] = json_encode(['data'=>['translations'=>[['translatedText'=>$value]]]]);
            }
            if (!$hit) choose('Original', $mode);
            $render = (new Hook_symbol_PROVIDE_WITH_TRANSLATION())->run(['Original', (string)$mode, 'EN']);
            ck(str_starts_with($render, 'Original') && str_contains($render, 'Café &lt;b&gt;Bonjour&lt;/b&gt;'), 'literal translation');
            ck(str_contains($render, $mode === 0 ? '&amp;amp; thé' : '&amp; thé'), 'context entities');
            ck(str_contains($render, 'href="https://translate.google.com/"') && str_contains($render, 'alt="Powered by Google Translate"'), 'named attribution');
            ck(count($GLOBALS['http']) === (int)!$hit, 'request count');
        });
    }
}
tc('cached result without provider metadata', function () {
    reset_fixture();
    $GLOBALS['override_enabled'] = false;
    $GLOBALS['SITE_DB']->cached = 'Bonjour';
    $GLOBALS['scratch'] .= '/empty';
    try {
        $inline = translate_text('Hello', 2, 'EN', 'FR');
        ck(str_starts_with($inline, '<span lang="fr-x-mtfrom-en">Bonjour</span> <a ') && str_contains($inline, 'alt="Powered by Google Translate"'), 'independent hit');
        ck(!$GLOBALS['http'] && count($GLOBALS['SITE_DB']->calls) === 1, 'no metadata or insert');
    } finally {
        $GLOBALS['scratch'] = dirname($GLOBALS['scratch']);
    }
});
tc('resource and language validation', function () {
    reset_fixture();
    foreach ([str_repeat('x', 16385), "a\0b", "\xff", "  "] as $value) {
        ck(translate_text($value, 0, 'EN', 'FR') === null, 'invalid text');
    }
    ck(translate_text('Hello', 1, 'bad id', 'FR') === null && !$GLOBALS['http'] && !$GLOBALS['SITE_DB']->calls, 'before lookup');

});
tc('metadata failure recovers after one minute', function () {
    reset_fixture();
    $GLOBALS['scratch'] .= '/negative';
    try {
        mkdir($GLOBALS['scratch'].'/safe_mode_temp',0700,true);
        $GLOBALS['override_enabled'] = false;
        $GLOBALS['langs_reply'] = '{}';
        choose();
        ck(str_contains(render(),'TRANSLATION_UNAVAILABLE') && count($GLOBALS['http']) === 1,'invalid metadata');
        $GLOBALS['http'] = [];
        choose();
        render();
        ck(!$GLOBALS['http'],'short negative cache');
        $GLOBALS['clock'] += 61;
        $GLOBALS['langs_reply'] = '{"data":{"languages":[{"language":"fr"},{"language":"en"}]}}';
        choose();
        ck(str_contains(render(),'Bonjour') && count($GLOBALS['http']) === 2,'retry only after new consent');
    } finally {
        $GLOBALS['scratch'] = dirname($GLOBALS['scratch']);
    }
});
tc('request limits and rollover',function () {
    reset_fixture();
    $GLOBALS['clock'] = 1800000000;
    for ($actor=1; $actor<=6; ++$actor) {
        $GLOBALS['reader'] = $actor;
        for ($i=0; $i<5; ++$i) ck(translation_reserve(1),'reader allowance');
        ck(!translation_reserve(1),'reader cap');
    }
    $GLOBALS['reader'] = 7;
    ck(!translation_reserve(0),'site minute cap');
    $GLOBALS['clock'] += 60;
    ck(translation_reserve(0),'metadata counts');
    $db = $GLOBALS['SITE_DB'];
    $data = json_decode($db->budget['b_data'],true);
    ck($data['calls'] === 31 && $data['bytes'] === 30,'usage');
    $data['bytes'] = 262144;
    $db->budget['b_data'] = json_encode($data);
    ck(!translation_reserve(1),'day text cap');
    $data['calls'] = 500;
    $db->budget['b_data'] = json_encode($data);
    ck(!translation_reserve(0),'day call cap');
    $GLOBALS['clock'] += 86400;
    ck(translation_reserve(1),'day rollover');
    $db->conflicts = 3;
    ck(!translation_reserve(1),'contention');
    $db->budget['b_data'] = 'invalid';
    ck(!translation_reserve(1),'invalid state');
});
tc('limited approval sends nothing',function () {
    reset_fixture();
    choose();
    for ($i=0; $i<5; ++$i) translation_reserve(0);
    ck(str_contains(render(),'TRANSLATION_UNAVAILABLE') && !$GLOBALS['http'],'before call');
});
tc('concurrent claim and expiry rotation',function () {
    reset_fixture();
    choose();
    $file = $GLOBALS['scratch'].'/safe_mode_temp/translation-221-'.(intdiv(time()+600,60)%12).'.bin';
    $handle = fopen($file,'c+b');
    flock($handle,LOCK_EX);
    try {
        ck(str_contains(render(),'TRANSLATION_UNAVAILABLE') && !$GLOBALS['http'], 'busy claim');
    } finally {
        fclose($handle);
    }
    $GLOBALS['clock'] += 720;
    choose();
    ck(str_contains(render(),'Bonjour') && count($GLOBALS['http']) === 1, 'new approval after rotation');
    ck(!str_contains(file_get_contents($file),'Hello'),'no original retained in replay file');
});
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'limits'=>'Actual addon source/startup/symbol/registry plus token-extracted Core cache body with named callback dispatch. Native PHP JSON/serialize/strings and owned disposable cache files only. HTTP/API key/DB/schema/UI/language services captured. Synthetic consent and output #221. No live provider, credentials, user content, SQL, CMS bootstrap, actual Tempcode or browser.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
