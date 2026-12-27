# XLSX transition from alpha.44 to alpha.45

Only for a verified stock alpha.44 upgrader with managed XLSX 10.02 installed. Back up files and database together and stop export work before applying alpha44.patch from the site root with git apply --check followed by git apply. Check the full upgrade archive separately. The temporary exception pins the incoming policy SHA-256 to 724be3698a964d5ff67c92ff1364dab32e9c8a1c4f8bd54bba76d562ecce5072 and retains all ordinary file, ownership and API checks.

The full alpha.45 upgrade must replace the temporary upgrader. Verify that replacement before resuming work. Use the signed extended-hub catalogue to update to export-only 10.03 on alpha.45 and verify existing grants and worker storage. Never include the temporary exception in the distributed runtime. On failure restore the matched backup before restarting workers.
