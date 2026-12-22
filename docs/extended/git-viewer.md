# Extended Git viewer (#155)

Optional Admin Zone > Tools page for super administrators. The historical git_status addon stays excluded. This is separate from release or catalogue management. No checkout is required for an archive installation. The page never runs Git, requests credentials or contacts remotes.

## Private setup

Install the four files listed in the extended_git_viewer registry together on a private instance. The collector and tests are developer tools outside the addon. Keep them outside the document root. On Linux with Python 3.11 and Git, run the collector manually under a low-privilege owner of trusted, complete, ordinary checkouts. Use a private directory outside all web roots and repositories. Supply only the roots you want to inspect. Core and Hub are operator-assigned labels, not verified remote identities.

```sh
python3.11 tools/extended/git_viewer_snapshot.py --core /srv/core --hub /srv/hub \
  --redact 'customer-*' --output /srv/private/git-view.json
```

Set `$SITE_INFO['extended_git_snapshot'] = '/srv/private/git-view.json';` in the site configuration. Use the canonical absolute path. Output is atomically replaced with mode 0600. When PHP runs as another user, publish a separate read-only copy through a trusted administrator-controlled process after each capture. Do not grant PHP access to the repositories. No scheduler is installed. Remove the setting and private report separately when retiring the viewer.

Restrict collection to trusted repositories and configurations. Local Git can interpret checkout configuration. The collector disables hooks, pagers, optional locks and transport protocols and declines custom clean/process filters. Submodules and ignored files are excluded. A clean summary covers only that scope. Comparisons use local upstream refs. The upstream commit date does not establish when it was fetched. Reports aged 24 hours are flagged. A repository error is recorded in the report and produces a nonzero exit. A failed write can leave the previous report in place.

Paths appear by default. Repeat --redact for additional case-insensitive shell patterns matched against paths and components, including both sides of renames. Built-ins are listed in HIDDEN in the script. Non-UTF-8 paths are withheld. Diff text is off by default. Only opt in with --diff for reviewed tracked paths such as --diff 'docs/example.md'. Shell patterns can match across slashes. Redaction cannot remove sensitive content embedded in an allowed file. Untracked and conflicted files have status only. Renames can be displayed as delete/add patches. Limits are 150 listed changes per repository, 12 previewed entries, 16 KiB per patch, 8 seconds per Git invocation and 2 MiB per status stream or final report.

## Private checks

Run `python3.11 tools/extended/test_git_viewer.py -v` and `php -n docs/extended/probes/extended-git-viewer.php /absolute/path/to/extracted-addon`. The PHP probe stubs the CMS boundary. It does not exercise a browser, a real CMS session or installation. Optionally pass a second absolute argument pointing to a synthetic Core snapshot containing a working-tree diff.
