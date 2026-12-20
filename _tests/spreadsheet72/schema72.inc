    public function install($upgrade_from = null, $upgrade_from_hack = null, $upgrade_from_version = null)
    {
        $db = $GLOBALS['SITE_DB'];
        if (PHP_SAPI !== 'fpm-fcgi' || !getenv('SHEET72') || get_option('site_closed') !== '1'
            || !$db->query_value_if_there('SELECT @@skip_networking') || addon_installed('excel_support')) {
            throw new RuntimeException('Expected isolated spreadsheet fixture');
        }
        require_code('database_action');
        if (empty($upgrade_from)) {
            if ($db->table_exists('sheet72_pack_grants', true) || $db->table_exists('sheet72_pack_jobs', true)) {
                throw new RuntimeException('Refusing to adopt existing spreadsheet tables');
            }
            $db->create_table('sheet72_pack_grants', ['owner_id' => '*MEMBER', 'enabled' => 'BINARY']);
        }
        if (SCHEMA_REVISION >= 2 && $upgrade_from < 2) {
            if (!$db->table_exists('sheet72_pack_grants', true) || $db->table_exists('sheet72_pack_jobs', true)) {
                throw new RuntimeException('Unexpected spreadsheet schema');
            }
            $db->create_table('sheet72_pack_jobs', [
                'id' => '*AUTO', 'owner_id' => 'MEMBER', 'job_state' => 'ID_TEXT',
                'job_payload' => 'LONG_TEXT', 'expires_at' => 'TIME',
            ]);
            $db->create_index('sheet72_pack_jobs', 'owner_jobs', ['owner_id', 'id']);
            $db->create_index('sheet72_pack_jobs', 'expiry', ['job_state', 'expires_at']);
        }
    }

    // Removing addon files must never silently erase grants or job history.
    public function uninstall()
    {
    }
