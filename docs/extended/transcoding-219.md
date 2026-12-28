# Core #219 - replacement job identity checkpoint

Base Core 65320e71908434269700b7378943bf16f4688108. The December 3 [exclusion decision](php-w15-transcoder-exclusion-2026-12-03.json) remains in effect. No change to existing code, installation data, exports, worker configuration or Hub publication policy. Keep #219 open.

## Current contracts

- The primary key of video_transcoding in install.sql is t_id. The local record ID can be null. Lookup by source URL alone cannot distinguish media records sharing that URL.
- sources/galleries2.php supplies videos.id, url, video_width and video_height. sources/attachments2.php and sources/comcode_renderer.php supply attachments.id, a_url and a_original_filename.
- The video and video_multi field hooks can supply no local record. Do not infer a media owner for these.
- sources_custom/hooks/systems/cron/gallery_syndication.php uses sync_defer_ rows in the same table. Existing deferred syndication, external provider and cmstrans_ records must never be adopted by a replacement worker.
- sources/transcoding.php has existing provider and local processing paths. This exercise neither invokes nor changes them. Never infer authorization from a matching queue row.

## Private experiment

Run `php -n docs/extended/probes/transcoding-219-binding.php` from the Core root. This fixture uses synthetic arrays only. PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed 52 cases. An independent plan must agree with exactly one proposed job and one corresponding media ID. It checks the current source and fixed field mapping, refuses missing and conflicting identities, and distinguishes two records sharing a source. Nothing is dispatched. Output selection and delivery are intentionally outside this check.

The experimental job prefix and narrow local filename examples are fixture choices. They do not reserve a production namespace or determine supported codecs. No authenticated worker, file validation, database integration, media processing or quality acceptance is claimed.

## Next decision

Prefer an opt-in local worker under a separate service identity if deployments can provide one. This avoids a new public receiver. A remote design would need a separately approved transport and trust boundary. For either design require a fresh job, authorized creator, immutable source snapshot, bounded processing, exclusive claim, recoverable state on MyISAM, revalidation before committing a separate output, and acknowledged delivery before any retention action. Preserve originals and failed inputs. Repeated completion must not replace a different record or replay a committed change.
