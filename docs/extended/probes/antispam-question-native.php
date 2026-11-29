<?php
if (PHP_SAPI === 'cli') {
    $FILE_BASE = '/home/composr/public_html';
    chdir($FILE_BASE);
    $_SERVER['SCRIPT_FILENAME'] = $FILE_BASE . '/index.php';
    $RELATIVE_PATH = '';
    $FORCE_INVISIBLE_GUEST = false;
    $EXTERNAL_CALL = false;
    $KNOWN_UTF8 = true;
    require $FILE_BASE . '/sources/global.php';
}
require_code('cns_members');
require_code('cns_groups');
error_reporting(E_ALL);
$w15_previous_handler = set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
try {
    (function () {
        $source = '/home/composr/public_html/sources_custom/hooks/systems/cns_implicit_usergroups/antispam_question.php';
        $code = file_get_contents($source);
        if (hash('sha256', $code) !== 'e4f39780bb0eb25a0f3e181c8f78473eba0367022d02ed9a918803c8c9449511') { throw new RuntimeException('source mismatch'); }
        eval('namespace W15Antispam; function cns_get_custom_field_mappings($id) { return $GLOBALS["w15_aq_maps"][$id] ?? array(); }' . substr($code, 5));
        $db = $GLOBALS['FORUM_DB'];
        $savedField = $GLOBALS['ANTISPAM_QUESTION_FIELD_ID'] ?? null;
        $prefix = 'w15_aq_1129_';
        $checks = 0;
        $check = function ($ok, $name) use (&$checks) { if (!$ok) { throw new RuntimeException($name); } $checks++; };
        $created = array();
        try {
            foreach (array('f_members' => '(id INTEGER PRIMARY KEY, m_username VARCHAR(80))', 'f_member_custom_fields' => '(mf_member_id INTEGER PRIMARY KEY, field_12 VARCHAR(255) NULL)') as $name => $columns) {
                $db->query('CREATE TEMPORARY TABLE ' . $prefix . $name . ' ' . $columns);
                $created[] = $prefix . $name;
            }
            foreach (array(101=>'correct',102=>'wrong',103=>'empty',104=>'null',105=>'missing',106=>'unicode') as $id=>$label) {
                $db->query("INSERT INTO " . $prefix . "f_members (id,m_username) VALUES (" . strval($id) . ", '" . $label . "')");
            }
            foreach (array(101=>'Content Management System',102=>'wrong',103=>'',104=>null,106=>'Éclair') as $id=>$val) {
                $db->query('INSERT INTO ' . $prefix . 'f_member_custom_fields (mf_member_id,field_12) VALUES (' . strval($id) . ', ' . (($val===null) ? 'NULL' : "'" . db_escape_string($val) . "'") . ')');
                $GLOBALS['w15_aq_maps'][$id] = array('field_12'=>$val);
            }
            $GLOBALS['w15_aq_maps'][$GLOBALS['FORUM_DRIVER']->get_guest_id()] = array('field_12'=>'');
            $GLOBALS['FORUM_DB'] = new class($db, $prefix) {
                private $db;
                private $prefix; public $connection_read;
                public function __construct($db,$prefix) { $this->db=$db; $this->prefix=$prefix; $this->connection_read = &$db->connection_read; }
                public function get_table_prefix() { return $this->prefix; }
                public function query($q,$max=null,$start=0) { return $this->db->query($q,$max,$start); }
                public function query_value_if_there($q) { return $this->db->query_value_if_there($q); }
            };
            $GLOBALS['ANTISPAM_QUESTION_FIELD_ID'] = 12;
            $hook = new W15Antispam\Hook_implicit_usergroups_antispam_question();
            $check($hook->get_bound_group_ids() === array(db_get_first_id()+9),'binding');
            $rows=$hook->get_member_list(9); $ids=array_keys($rows); sort($ids);
            $check($ids === array(102,106),'real SQL list excludes correct empty null missing');
            $check(intval($hook->get_member_list_count(9))===2,'real SQL count');
            $check(count($hook->get_member_list(9,1,0))===1,'real SQL limit');
            $check(count($hook->get_member_list(9,1,1))===1,'real SQL offset');
            $check($hook->get_member_list(9,1,2)===array(),'real SQL past end');
            foreach (array(101=>false,102=>true,103=>false,104=>false,105=>false,106=>true) as $id=>$expected) {
                $exclusive=null;
                $check($hook->is_member_within($id,9,$exclusive)===$expected && $exclusive===true,'membership '.$id);
            }
            unset($GLOBALS['w15_aq_maps'][$GLOBALS['FORUM_DRIVER']->get_guest_id()]);
            $check($hook->get_member_list(9)===array() && intval($hook->get_member_list_count(9))===0,'real SQL no mapping fallback');
            $GLOBALS['ANTISPAM_QUESTION_FIELD_ID']=false;
            $hook=new W15Antispam\Hook_implicit_usergroups_antispam_question();
            $exclusive=null;
            $check($hook->get_member_list(9)===array() && $hook->get_member_list_count(9)===0 && !$hook->is_member_within(102,9,$exclusive) && $exclusive===null,'no field guarded');
            echo json_encode(array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'status'=>'pass','native_database_sql'=>true,'adapters'=>'namespace CPF mappings and request-local database prefix wrapper; actual CMS database/list helpers; cached field id supplied','source_sha256'=>hash('sha256',$code))),"\n";
        } finally {
            $GLOBALS['FORUM_DB']=$db;
            $GLOBALS['ANTISPAM_QUESTION_FIELD_ID']=$savedField;
            unset($GLOBALS['w15_aq_maps']);
            foreach (array_reverse($created) as $table) { $db->query('DROP TEMPORARY TABLE ' . $table); }
        }
    })();
} finally { restore_error_handler(); }
