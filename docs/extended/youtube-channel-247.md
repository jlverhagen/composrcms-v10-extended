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
