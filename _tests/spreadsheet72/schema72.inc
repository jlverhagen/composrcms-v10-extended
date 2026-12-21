    public const EXPLICIT_INSTALL_ONLY = true;

    public function install($upgrade_from = null, $upgrade_from_hack = null, $upgrade_from_version = null)
    {
        require_once get_file_base() . '/sources_custom/sheet72_pack_recovery.php';
        \Extended\Packaged72\Recovery::migrate((int)$upgrade_from, SCHEMA_REVISION);
    }

    public function uninstall()
    {
        // Retain grants, job history and unresolved recovery markers.
    }

    public function run()
    {
        // Keep the lock through permission checks, review, listing and download.
        $base = get_file_base();
        $lock = @fopen($base, 'rb');
        $message = 'Spreadsheet maintenance in progress. Try again later.';
        if (!$lock) {
            return make_string_tempcode($message);
        }
        try {
            if (!flock($lock, LOCK_SH | LOCK_NB)) {
                return make_string_tempcode($message);
            }
            clearstatcache();
            foreach (['sheet72-maintenance.tmp', 'upgrader.cms.tmp', 'upgrader.tmp'] as $name) {
                $path = $base . '/data_custom/' . $name;
                if (is_link($path) || file_exists($path)) {
                    return make_string_tempcode($message);
                }
            }
            require_once $base . '/sources_custom/sheet72_pack_recovery.php';
            if (!\Extended\Packaged72\Recovery::available(SCHEMA_REVISION)) {
                return make_string_tempcode($message);
            }
            return $this->runAvailable();
        } finally {
            fclose($lock);
        }
    }
