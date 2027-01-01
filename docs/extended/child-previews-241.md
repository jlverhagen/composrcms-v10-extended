# WordPress-style child-page previews (#241)

## Behaviour

Core resolves each accessible Comcode child in its own zone and looks up the title for the active theme. The block skips shared block output caching. A nested children list is suppressed during child rendering, while two independent lists can render in the same request.

The addon template uses EXCERPT and THUMBNAIL from Core. It does not reload the child. Deploy matching Core support before expecting previews. Older Core can still display the title and link. Review any local template override separately, particularly if it calls LOAD_PAGE or sets a request-wide guard. Do not overwrite administrator edits.

Excerpts contain at most 400 Unicode code points including any ellipsis. The extractor skips headings, figures, staff controls and comment containers by structure. Ordinary prose containing “Comments” stays visible. Missing DOM support, invalid UTF-8 or rendered HTML over 1 MiB leaves a title and link. The limit applies after rendering, not to child execution time.

The first eligible image uses an existing local PNG, JPEG, GIF or WebP under uploads/website_specific or a theme images or images_custom folder. The template displays the original at 100 pixels wide with empty decorative alt text. It does not generate a smaller file. Attachments, remote sources and dynamic image URLs are omitted.

## Private checks on 2026-12-31

Core 5193b94f and Hub 68160ac6, with synthetic content only.

- PHP 8.2, 8.3, 8.4 and 8.5 each passed 24 child access checks and 103 native Tempcode assertions. Run docs/extended/probes/child-access-241.php and docs/extended/probes/wordpress-children-tempcode.php with the Core checkout path for the latter.
- A closed disposable CMS loaded the root child as a guest while excluding the same name in a denied zone, a draft and an Admin Zone page. Repeated lists restored request context. A nested list did not repeat. Eight long-text outputs each contained exactly 400 characters, one local image and one link.
- Hub tests/run_wordpress_children_audit.py produced identical three-file archives across all four runtimes. The PHP 8.2 unsigned candidate matched the standalone archive and checked 102 addons and 4,721 payloads. The audit requires a disposable checkout with reviewed ancestry and historical commit 8d1e9487. It normalises timestamps.

## Package and browser acceptance on 2026-12-31

Core 5fa5adbb, using the same three addon payloads as the unsigned candidate above. Install the matching Core changes before updating the addon. Older installers do not provide this template protection.

- The native installer stops before overwriting or removing the default custom template unless an existing file has one owner (this addon) and matches the historical or current stock bytes. Back up local edits outside the site, compare them with the package and reconcile them explicitly. The installer does not merge templates. This check covers native addon operations, not manual file copies or full CMS upgrades.
- A stale positive registry cache initially left extracted files unregistered. The installer now consults the addons table for this addon. A forced stale hit passed on all four runtimes. The historical two-file archive registered both entries. An edited template blocked upgrade and removal with both entries intact. Restoring the synthetic stock fixture allowed the new archive to register all three files, including the helper. Uninstall removed all three and reinstall reproduced the package bytes.
- PHP 8.2–8.5 each passed seven ownership and template checks in docs/extended/probes/child-template-241.php. On PHP 8.5 an edited current template also survived refused replacement and removal, and both lists rendered the local marker.
- On each runtime, two guest lists rendered the same child before denial, rendered no child content after a synthetic guest page denial and displayed it again after removal of that denial. These were separate installed requests without cache clearing between permission changes. A same-name child in a denied zone, a draft and an Admin Zone child remained excluded.
- A separate closed desktop browser fixture used the same rendering files with an authenticated administrator. Two lists each displayed one 399-character excerpt including the ellipsis and a loaded decorative image, plus a shorter text-only child. The word Comments remained in ordinary prose. Tab focus was visible in list order. Enter and pointer navigation opened the correct site-zone children. Back and reload retained both lists.

Package operations used private CLI calls to the native installer. Browser checks covered the front end, not the Admin Zone installation wizard or a separate low-privilege member login. No package was signed or published.
