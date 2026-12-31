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

## Remaining acceptance

Check package install, upgrade with edited templates, uninstall and reinstall, permission changes with warm caches, and authenticated browser layout and keyboard navigation before closure. No publication or shared installation change is part of this test.
