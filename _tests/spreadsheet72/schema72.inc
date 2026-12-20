    public function install($upgrade_from = null, $upgrade_from_hack = null, $upgrade_from_version = null)
    {
        require_once get_file_base() . '/sources_custom/sheet72_pack_recovery.php';
        \Extended\Packaged72\Recovery::migrate((int)$upgrade_from, SCHEMA_REVISION);
    }

    public function uninstall()
    {
        // Retain grants, job history and unresolved recovery markers.
    }
