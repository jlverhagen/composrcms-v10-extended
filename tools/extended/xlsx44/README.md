# Private alpha.43 to alpha.44 XLSX rehearsal

This patch is for the running stock alpha.43 upgrader only. It leaves installed addon permissions, catalogue trust and the alpha.43 addon install policy intact. Never include it in the alpha.44 runtime. The complete upgrade replaces the temporary file.

Stop writers and export processing. Verify a matched site, database and private worker backup, the approved full package checksum and the exact source files below. Stop on drift, incomplete jobs in recovery, customized files or package differences. Use a stopped disposable copy first. Apply alpha43.patch from the site root with patch --fuzz=0 -p1 after a dry run. Verify the resulting hash before use.

- Original sources/upgrade.php SHA-256 876b45f435d067141b88d10d57657ead40d7bf87a22b519b427534bc49ccbcd8
- Original sources/addon_install_policy.php SHA-256 4e40ce56267f5c0a426ae8fc0467142ef61c0ba2beb80e357d6fc785690f9d83
- Temporary sources/upgrade.php SHA-256 d55ab66830abcf167d903ca10dd326321e251bc31304e931acb0ea5c1b7acaa3
- Required alpha.44 policy SHA-256 ed7286e694bbfa3e3cfbfb0c3e7ec334edff34cb6288f9247e2f4cfc6aff393d
- Required 10.02 TAR SHA-256 1ed42f1acbf567d261d730378098acf8dd2540cd36c60f38b54e8e78fee5c221

Before extraction, restore the verified original file to cancel. After extraction begins restore the complete paired backups for rollback. Never downgrade in place. Verify the normal upgrader file is restored after completion. Confirm signed 10.02 from extended-hub and check grant, queue, workbook and administration before resuming. Preserve signed source approvals and high-water records. Retain the original 10.01 package for alpha.43 recovery. No automatic deployment.
