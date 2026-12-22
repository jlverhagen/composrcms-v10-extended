<?php
/** Run via data-mappr-isolated.php ROOT --marker-sql with PDO SQLite. */
if (PHP_SAPI !== 'cli' || !isset($block)) {
    exit(2);
}

class DM_Marker_DB extends DM_DB
{
    public $db;

    public function __construct()
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec("CREATE TABLE fixture_catalogue_entries (
            id INTEGER PRIMARY KEY, c_name TEXT, ce_validated INTEGER, fixture_privacy INTEGER,
            fixture_select INTEGER, fixture_filter INTEGER, ce_add_date INTEGER DEFAULT 1,
            cc_id INTEGER DEFAULT 8, lat TEXT DEFAULT '44.2', long TEXT DEFAULT '-88.4'
        )");
        $this->db->exec("INSERT INTO fixture_catalogue_entries
            (id, c_name, ce_validated, fixture_privacy, fixture_select, fixture_filter) VALUES
            (11, 'fixture', 1, 1, 1, 1),
            (12, 'fixture', 1, 1, 0, 0),
            (13, 'fixture', 0, 1, 1, 1),
            (14, 'other',   1, 1, 1, 1),
            (15, 'fixture', 1, 0, 1, 1),
            (99, 'fixture', 1, 1, 0, 0)");
    }

    public function query($sql, $max)
    {
        return $this->db->query($sql . ' LIMIT ' . intval($max))->fetchAll(PDO::FETCH_ASSOC);
    }
}

$marker_db = new DM_Marker_DB();
$GLOBALS['SITE_DB'] = $marker_db;
$GLOBALS['CAT_FIELDS_CACHE'] = array();
$base = array('catalogue' => 'fixture', 'select' => '7', 'filter' => 'fixture');
$check_markers = function ($options, $expected, $label) use ($block, $base, &$cases) {
    $pins = $block->run($options + $base)->params['DATA'];
    // The extra hook also supplies a standalone pin. Only catalogue pins have FIELD_0.
    $ids = array();
    foreach ($pins as $pin) {
        if (isset($pin['FIELD_0'])) {
            $ids[] = (int) $pin['ID'];
        }
    }
    sort($ids);
    dm_check($ids === $expected, $label);
    ++$cases;
};

foreach (array(true, false, true) as $with_privacy) {
    $GLOBALS['dm_privacy'] = $with_privacy;
    $normal = $with_privacy ? array(11) : array(11, 15);
    $check_markers(array(), $normal, 'normal selection');
    $check_markers(array('star_entry' => '12'), $with_privacy ? array(11, 12) : array(11, 12, 15), 'eligible star');
    foreach (array(13, 14) as $id) {
        $check_markers(array('star_entry' => strval($id)), $normal, 'retain normal rows only');
        $check_markers(array('select' => '/', 'star_entry' => strval($id)), array(), 'ineligible star');
    }
    $check_markers(array('select' => '/', 'star_entry' => '15'), $with_privacy ? array() : array(15), 'viewer filter');
    $hook = array('select' => '/', 'extra_sources' => 'fixture');
    $check_markers($hook, array(99), 'eligible hook ID');
    $marker_db->db->exec('UPDATE fixture_catalogue_entries SET ce_validated=0 WHERE id=99');
    $check_markers($hook, array(), 'draft hook ID');
    $marker_db->db->exec("UPDATE fixture_catalogue_entries SET ce_validated=1, c_name='other' WHERE id=99");
    $check_markers($hook, array(), 'other catalogue hook ID');
    $marker_db->db->exec("UPDATE fixture_catalogue_entries SET c_name='fixture', fixture_privacy=0 WHERE id=99");
    $check_markers($hook, $with_privacy ? array() : array(99), 'hook viewer filter');
    $marker_db->db->exec('UPDATE fixture_catalogue_entries SET fixture_privacy=1 WHERE id=99');
}
dm_check($marker_db->field_reads === 1, 'field metadata reused while marker results change');
