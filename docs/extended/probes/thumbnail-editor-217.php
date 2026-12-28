<?php
/** Isolated endpoint checks called by thumbnail-editor-isolated.php. */
if (PHP_SAPI !== 'cli' || !isset($source, $mode, $scratch)) {
    exit(2);
}
function get_custom_file_base() {return getcwd();}
function get_custom_base_url() {return 'https://fixture.invalid';}
function url_to_filename($url) {return str_replace([':', '/'], [';', '!47'], $url);}
function is_guest() {return false;}
function access_denied($reason) {throw new FixtureStop('access denied');}
function has_actual_page_access(...$args) {return $GLOBALS['page'];}
function has_privilege($user,$privilege) {return $GLOBALS['upload'];}
function has_attachment_access(...$args) {return $GLOBALS['access'];}
function get_session_id() {return 'test-session';}
function csrf_filter_active() {return true;}
function generate_csrf_token() {return 'fixture';}
function check_csrf_token($token) {ck($token==='fixture','checked token');}
class ThumbnailFixture217 {
    public $user=2, $admin=false, $duplicate=false, $referenced=false;
    public $state=null;
    public function query_select_value_if_there($table,$field,$where) {return $this->state;}
    public function query_insert($table,$data,...$rest) {$this->state=$data['the_value'];}
    public function query_update($table,$data,$where,...$rest) {
        ck($where['the_value']===$this->state,'conditional journal update');
        $this->state=$data['the_value'];
    }
    public function is_super_admin($id) {return $this->admin;}
    public function query_select($table,$fields,$where,...$args) {
        if ($table==='post_tokens') {
            return $where===['token'=>'fixture','member_id'=>2,'session_id'=>'test-session'] ? [['token'=>'fixture']] : [];
        }
        if ($table==='filedump') {
            ck($where===['path'=>'/examples/','name'=>'source.png'],'exact File Dump identity');
            $row=['id'=>9,'name'=>'source.png','path'=>'/examples/','the_member'=>$this->user];
        } elseif ($table==='attachments') {
            if ($fields===['id']) {return $this->referenced ? [['id'=>8]] : [];}
            if (isset($where['a_thumb_url']) && $where['a_thumb_url']!==str_replace(' ','%20',$GLOBALS['dst'])) {return [];}
            if (isset($where['id']) && $where['id']!==4) {return [];}
            $row=['id'=>4,'a_member_id'=>$this->user,'a_url'=>str_replace(' ','%20',$GLOBALS['src']),'a_thumb_url'=>str_replace(' ','%20',$GLOBALS['dst'])];
        } else {
            throw new RuntimeException('unexpected table');
        }
        return $this->duplicate ? [$row,$row] : [$row];
    }
}
$body=file_get_contents($source);
$begin=strpos($body,'function thumbnail_editor_number');
$end=strpos($body,"require_code('attachments');");
ck($begin!==false && $end>$begin,'endpoint markers');
eval(substr($body,$begin,$end-$begin));
$endpoint=substr($body,$end);
function render217($get,$post=null) {
    $_GET=$get; $_POST=$post??[];
    $_SERVER['REQUEST_METHOD']=$post===null?'GET':'POST';
    $level=ob_get_level();
    ob_start();
    try {
        eval($GLOBALS['endpoint']);
        return ob_get_contents();
    } finally {
        while (ob_get_level()>$level) {ob_end_clean();}
    }
}
foreach (['uploads/attachments','uploads/attachments_thumbs','uploads/filedump/examples','uploads/auto_thumbs'] as $dir) {
    if (!is_dir($dir)) {mkdir($dir,0700,true);}
}
function setup217($format='png',$filedump=false,$width=96) {
    global $src,$dst,$query,$post,$writes,$SITE_DB,$FORUM_DRIVER,$allowed,$access,$page,$upload;
    $SITE_DB=$FORUM_DRIVER=new ThumbnailFixture217();
    $allowed=$access=$page=$upload=true;$writes=[];
    $src=$filedump?'uploads/filedump/examples/source.png':'uploads/attachments/source.'.$format;
    $dst=$filedump?'uploads/auto_thumbs/16__'.url_to_filename(get_custom_base_url().'/'.$src):'uploads/attachments_thumbs/target.'.$format;
    fixture_image($src,$width,64,$format);
    fixture_image($dst,7,7,$format);
    $query=['file'=>$src,'thumb'=>$dst,'thumb_width'=>'16','thumb_height'=>'8'];
    $post=['csrf_token'=>'fixture','action'=>'preview','x1'=>'56','y1'=>'4','w'=>'32','h'=>'16'];
}
function images217() {
    clearstatcache();
    return [hash_file('sha256',$GLOBALS['src']),hash_file('sha256',$GLOBALS['dst'])];
}
function save217() {
    global $query,$post;
    $before=images217();
    $html=render217($query,$post);
    ck(images217()===$before && !$GLOBALS['writes'],'preview unchanged');
    ck(preg_match('/name="revision" value="([a-f0-9]{64})"/',$html,$m)===1,'preview revision');
    return ['action'=>'save','revision'=>$m[1],'confirm'=>'1']+$post;
}
function reject217($get,$post=null) {
    $before=images217();
    $writes=$GLOBALS['writes'];
    try {render217($get,$post);throw new RuntimeException('unexpected acceptance');}
    catch(FixtureStop $e) {ck($before===images217() && $writes===$GLOBALS['writes'],'failed request unchanged');}
}
if ($mode==='helpers') {
    require $root.'/sources_custom/hooks/systems/addon_registry/thumbnail_editor.php';
    require $root.'/sources_custom/hooks/systems/cleanup/image_thumbs.php';
    tc('manifest',function(){
        $registry=new Hook_addon_registry_thumbnail_editor();
        ck(count($registry->get_file_list())===10 && $registry->get_dependencies()['requires']===['GD'],'manifest contract');
        ck((new Hook_image_thumbs())->info()===null,'legacy cleanup policy');
    });
    foreach (['png','jpg','filedump'] as $format) {
        tc('explicit save '.$format,function()use($format){
            global $src,$dst,$query,$writes;
            setup217($format==='jpg'?'jpg':'png',$format==='filedump');
            $before=images217();
            $save=save217();
            $html=render217($query,$save);
            $after=images217();
            ck($before[0]===$after[0] && $before[1]!==$after[1] && $writes===[realpath($dst)],'only destination changed');
            ck(str_contains($html,'Thumbnail saved') && array_slice(getimagesize($dst),0,3)===[16,8,$format==='jpg'?IMAGETYPE_JPEG:IMAGETYPE_PNG],'exact output');
            $im=imagecreatefromstring(file_get_contents($dst));
            ck((imagecolorat($im,8,4)&255)>200,'crop from original coordinates');
            reject217($query,$save);
        });
    }
    tc('native attachment and encoded spaces',function(){
        global $src,$dst,$query;
        setup217();
        rename($src,$s='uploads/attachments/New Photo.png');$src=$s;
        rename($dst,$d='uploads/attachments_thumbs/New Photo.png');$dst=$d;
        reject217(['attachment_id'=>'4']+$query);
        unset($query['file'],$query['thumb']);
        reject217(['attachment_id'=>'5']+$query);
        $query['attachment_id']='4';
        $before=images217();
        render217($query,save217());
        ck(images217()[0]===$before[0] && images217()[1]!==$before[1],'native pair only');
    });
    foreach (['partial','renamed','foreign'] as $phase) {
        tc('interruption '.$phase,function()use($phase){
            global $SITE_DB,$dst,$query;
            setup217();
            $save=save217();
            $stage=bin2hex(random_bytes(16));
            $path=dirname($dst).'/.thumb-'.$stage;
            $hash=images217()[1];
            $state=['before'=>$hash,'pending'=>hash('sha256','other'),'version'=>'','stage'=>$stage];
            if ($phase==='renamed') {
                $state['pending']=$hash;
                $state['before']=hash('sha256','old');
            } else {
                file_put_contents($path,'partial');
                $state['inode']=fileinode($path)+($phase==='foreign'?1:0);
            }
            $SITE_DB->state=json_encode($state);
            render217($query);
            if ($phase==='foreign') {
                reject217($query,$save);
                ck(file_get_contents($path)==='partial','foreign stage preserved');
                unlink($path);
            } else {
                render217($query,$save);
                ck(!file_exists($path) && json_decode($SITE_DB->state,true)===['version'=>images217()[1]],'one published version');
            }
        });
    }
    foreach (['{','[]','{"version":[]}','{"version":"","pending":"bad"}'] as $broken) {
        tc('preserve invalid record '.$broken,function()use($broken){
            global $SITE_DB,$query;
            setup217();
            $save=save217();
            $SITE_DB->state=$broken;
            reject217($query,$save);
            ck($SITE_DB->state===$broken,'preserve recovery evidence');
        });
    }
    tc('alpha',function(){
        global $src,$dst,$query,$post;
        setup217();
        fixture_image($src,96,64,'png',true);
        $post['x1']='0';
        render217($query,save217());
        $im=imagecreatefrompng($dst);
        ck((imagecolorat($im,0,0)>>24)===127,'transparent pixels');
    });
    foreach (['owner','folder','privilege','foreign target','duplicate','reference'] as $case) {
        tc('filedump '.$case,function()use($case){
            global $SITE_DB,$query,$page,$upload;
            setup217('png',true);
            $save=save217();
            switch($case){
                case 'owner':$SITE_DB->user=3;break;
                case 'folder':$page=false;break;
                case 'privilege':$upload=false;break;
                case 'foreign target':$query['thumb']='uploads/filedump/examples/second.png';break;
                case 'duplicate':$SITE_DB->duplicate=true;break;
                case 'reference':$SITE_DB->referenced=true;break;
            }
            reject217($query,$save);
        });
    }
    foreach (['source','thumbnail','owner','access','target','token','confirm','selection','duplicate','busy','alias','symlink','oversize','outside','aspect','animated'] as $case) {
        tc('preserve '.$case,function()use($case){
            global $SITE_DB,$query,$src,$dst,$access;
            setup217();
            $save=save217();
            switch($case){
                case 'source':fixture_image($src,100,64);break;
                case 'thumbnail':fixture_image($dst,8,9);break;
                case 'owner':$SITE_DB->user=3;break;
                case 'access':$access=false;break;
                case 'target':$SITE_DB->referenced=true;break;
                case 'token':$save['csrf_token']='wrong';break;
                case 'confirm':unset($save['confirm']);break;
                case 'selection':$save['x1']='0';break;
                case 'duplicate':$SITE_DB->duplicate=true;break;
                case 'busy':$lock=fopen($dst,'rb');flock($lock,LOCK_EX);break;
                case 'alias':$query['thumb']=$src;break;
                case 'symlink':rename($dst,$dst.'.old');symlink(realpath($dst.'.old'),$dst);break;
                case 'oversize':$query['thumb_width']='1025';break;
                case 'outside':$save['x1']='80';break;
                case 'aspect':$save['h']='32';break;
                case 'animated':$bytes=file_get_contents($src);file_put_contents($src,substr($bytes,0,33).pack('N',8).'acTL'.str_repeat(chr(0),12).substr($bytes,33));break;
            }
            reject217($query,$save);
            if (isset($lock)) {fclose($lock);}
            if ($case==='symlink') {unlink($dst);rename($dst.'.old',$dst);}
            ck(!glob(dirname($dst).'/.thumb-*'),'no leftover staging file');
        });
    }
} else {
    tc('endpoint '.$mode,function()use($mode){
        global $src,$dst,$query,$post,$allowed;
        setup217('png',false,$mode==='large_get'?1200:96);
        $request=null;
        switch($mode){
            case 'normal':case 'large_get':case 'default_size':case 'crop':case 'post_size':
                if($mode==='default_size'){unset($query['thumb_width'],$query['thumb_height']);}
                if($mode==='crop'||$mode==='post_size'){$request=$post;}
                $before=images217();$html=render217($query,$request);
                ck(substr_count($html,'data:image/png;base64,')===2 && !str_contains($html,'jquery'),'in-memory previews');
                ck(images217()===$before && !$GLOBALS['writes'],'read only');
                if ($mode==='large_get') {ck(getimagesize($src)[0]===1200,'original width');}
                return;
            case 'denied':$allowed=false;break;
            case 'missing_file_param':unset($query['file']);break;
            case 'missing_thumb_param':unset($query['thumb']);break;
            case 'array_file':$query['file']=[];break;
            case 'bad_path':$query['file']='elsewhere/a.png';break;
            case 'traversal':$query['thumb']='uploads/attachments_thumbs/../image.png';break;
            case 'missing_source':$query['file']='uploads/attachments/absent.png';break;
            case 'corrupt_source':file_put_contents($src,'invalid');break;
            case 'zero_thumb':$query['thumb_width']='0';break;
            case 'negative_thumb':$query['thumb_height']='-1';break;
            case 'zero_crop':$request=['w'=>'0']+$post;break;
            case 'missing_crop':$request=$post;unset($request['w']);break;
            case 'array_crop':$request=['w'=>[]]+$post;break;
            case 'partial_preview':$request=['upload_thumbnail'=>'Save'];break;
            default:throw new RuntimeException('unknown mode');
        }
        reject217($query,$request);
    });
}
echo json_encode(['php'=>PHP_VERSION,'gd'=>gd_info()['GD Version'],'mode'=>$mode,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'limits'=>'Native GD and temporary synthetic files. Bootstrap, permissions, database, CSRF, URL and sync services are fixtures. No installed or browser acceptance.'],JSON_PRETTY_PRINT)."\n";
exit($failures?1:0);
