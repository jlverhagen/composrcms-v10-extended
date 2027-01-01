# YouTube Channel 10.01 development notes (#247)

The existing youtube_channel block keeps its name and parameters. Composr cron is required. Rendering the block only registers or reads the source. A new source can show a pending message until the next cron run. A site-wide API key remains in the existing option. Explicit api_key parameters retain precedence. Prefer the site setting because an inline key remains in the original page source. The worker's temporary copy of an inline key uses Sodium secretbox and a site-specific key. No visitor action supplies credentials to the player.

## Operation

- Install the corresponding Core installer checks before upgrading the addon. Reconcile any reported local file conflicts manually, retaining backups. A customized template suffix continues to resolve. Review custom templates for external requests and update them to use the stock click controls. The legacy player and thumbnail URL slots are intentionally empty. Custom HTML is not rewritten.
- Enable the YouTube Data API v3 for a restricted server key and provide cURL in cron. Inline keys also need Sodium. Existing names, username=, id= and playlist_id remain supported. @handle and handle= select a handle. A name takes precedence over playlist_id.
- The existing interval is in minutes, bounded to 5 through 1440. Each scheduled invocation considers up to three due feeds with a two-minute lease. Refreshes use up to two playlist pages and two batched video requests, plus channel resolution when applicable. Only public videos are shown. Positions count usable videos within these pages. Stale results stop displaying after 24 hours. HTTP 403 and 429 delay that feed for an hour. Cron retires sources unseen for seven days. Registration stops at 100 feeds per site.
- Stock layouts only create an embedded player or fetch a thumbnail on a deliberate click. The external watch link remains available without JavaScript. Player permission is always respected, including when a legacy embed_allowed setting requested otherwise. Provider descriptions are literal text. No star rating or private dislike count is inferred.
- The youtube_feeds table is derived data. Removing the block drops it. The addon registry no longer deletes the legacy channel_update_time option.

## Private checks

PHP 8.2–8.5 probes use captured synthetic metadata, native template compilation and historical regression controls. The PHP 8.4 disposable MyISAM installation upgraded the integrated 10.x block (version 12) to version 13 and retained a synthetic site key and 37-minute interval. A separate inline key drove a simulated playlist request and batched video request. A warm invocation made zero requests. A simulated 429 retained the previous data. The installer refused replacement and removal of each locally edited payload. A different intermediate development block also triggered the intended refusal.

No live API credentials, actual provider traffic, browser playback, real quotas, licensing determination or distribution approval are implied. Keep the existing attribution and registry licensing statements pending provenance review.

## Installed acceptance, January 1, 2027

On an isolated PHP 8.4 installation, restored synthetic data to an empty database with 222 InnoDB tables and selected InnoDB for table creation there. Verified upgrade, removal, reinstall, and the 10 to 10.01 upgrade with an existing test key and a 37-minute interval. The re-created feed table used InnoDB. No existing site was converted.

Interrupted the worker during its first synthetic provider request. The lease lasted 120 seconds. An immediate retry made no requests and served the previous snapshot. After natural expiry, one worker refreshed the playlist and video batch and the next made no requests. In a separate overlap test we advanced the paused worker's lease to simulate expiry. A replacement completed before the first worker resumed with a different title. The newer result survived.

On a closed, signed-in browser fixture, one cold registration remained pending until the cron hook ran. Composr's JavaScript compilation consumed a numeric regular-expression quantifier and its automatic block escaping doubled title entities. Separate ID length validation and stock template escaping corrected these issues. Checked literal title text, click and keyboard activation, focus transfer, reload reset and the non-embeddable watch-link fallback. A page-specific browser policy blocked external media during the final DOM checks. The browser site's original files and routing were restored. The live run below covers the separate provider and playback checks.

## Live provider and playback acceptance, January 1, 2027

On the closed disposable installation, the signed-in review page registered username=holleywoodstudio with the site setting. The private CLI invoked only the installed YouTube cron hook, using its normal HTTPS transport. No general scheduler or publication job was run.

- One channels request returned HolleywoodStudio. One playlistItems request returned 22 items and one batched videos request returned 22 records. The resulting snapshot contained 22 distinct public video IDs. Two more invocations before the one-hour deadline made no requests and kept the saved timestamp unchanged.
- Five entries rendered with no embedded player or thumbnail element before activation. The private test block allowed players on the first two entries to reach the longer solar eclipse recording. Its privacy-enhanced iframe loaded on demand. The player displayed a duration of 2:34:43, matching the block. Playback resumed at 0:08, advanced past 0:11 and paused at 0:19. Enter loaded the separate 120 by 90 thumbnail. Reload restored the controls with no loaded media elements.
- A second eclipse entry displayed 00:00:00 because its provider duration was P0D. Playback of that entry was not tested. This channel fit on one playlist page. Pagination, quota failures and interruption recovery remain fixture-based checks.
