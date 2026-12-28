# Core #219 - opt-in local video processing

Base Core 65320e71908434269700b7378943bf16f4688108. The December 3 [exclusion decision](php-w15-transcoder-exclusion-2026-12-03.json) remains in effect. The native integration below changes runtime code only on the development branch. No deployment, scheduler, schema or Hub publication change. Keep #219 open.

## Baseline contracts

- The primary key of video_transcoding in install.sql is t_id. The local record ID can be null. Lookup by source URL alone cannot distinguish media records sharing that URL.
- sources/galleries2.php supplies videos.id, url, video_width and video_height. sources/attachments2.php and sources/comcode_renderer.php supply attachments.id, a_url and a_original_filename.
- The video and video_multi field hooks can supply no local record. Do not infer a media owner for these.
- sources_custom/hooks/systems/cron/gallery_syndication.php uses sync_defer_ rows in the same table. Existing deferred syndication, external provider and cmstrans_ records must never be adopted by a replacement worker.
- sources/transcoding.php has existing provider and local processing paths. This exercise neither invokes nor changes them. Never infer authorization from a matching queue row.

## Private experiment

Run `php -n docs/extended/probes/transcoding-219-binding.php` from the Core root. This fixture uses synthetic arrays only. PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed 52 cases. An independent plan must agree with exactly one proposed job and one corresponding media ID. It checks the current source and fixed field mapping, refuses missing and conflicting identities, and distinguishes two records sharing a source. Nothing is dispatched. Output selection and delivery are intentionally outside this check.

The experimental job prefix and narrow local filename examples are fixture choices. They do not reserve a production namespace or determine supported codecs. No authenticated worker, file validation, database integration, media processing or quality acceptance is claimed.

## Initial recommendation

Prefer an opt-in local worker under a separate service identity if deployments can provide one. This avoids a new public receiver. A remote design would need a separately approved transport and trust boundary. For either design require a fresh job, authorized creator, immutable source snapshot, bounded processing, exclusive claim, recoverable state on MyISAM, revalidation before committing a separate output, and acknowledged delivery before any retention action. Preserve originals and failed inputs. Repeated completion must not replace a different record or replay a committed change.

## Local worker checkpoint

The approved direction is an opt-in local worker. The [CLI prototype](tools/local-video-worker.php) consumes an explicitly provisioned job on a single host. It has no public receiver, automated polling, cron registration or inline CMS execution. It has no database write operations. The excluded addon remains excluded. See the opt-in routing below. Keep the worker and its private store outside the served site. This is a development candidate for disposable use.

### Operator contract

Use a dedicated non-root service account. Restrict it to read access to the selected original directories and SELECT on the three tables below via a local Unix socket. The operator who commands this identity is trusted to approve jobs. Do not expose this CLI to web requests. The site and encoder must be maintained independently of the worker and read-only to it. Use a local filesystem supporting exclusive flock, hard links, atomic rename and directory fsync. Keep the entire job store on one volume. Apply an external quota and reserve space for multiple attempts.

Required runtime for this prototype is Linux with the Rocky 9 library layout, Bubblewrap, prlimit, PHP CLI 8.2–8.5 with mysqli/mysqlnd, process functions and effective UID detection via POSIX or Linux procfs. Use an independently verified FFmpeg binary supporting the fd protocol, mov and matroska demuxers, framehash, libx264 and AAC. No dependencies are downloaded by the worker. The tested FFmpeg build is identified below. An unsupported sandbox or codec must stop the job.

Set COMPOSR_219_HOME to an absolute canonical directory owned by the service account with mode 0700, separate from the site. Example worker.json, owned by that account with mode 0600, disabled by default:

```json
{
  "enabled": false,
  "site": "/srv/disposable-cms",
  "encoder": "/opt/media/bin/ffmpeg",
  "prefix": "cms_",
  "database": "disposable_cms",
  "socket": "/run/mysqld/mysqld.sock",
  "user": "media_reader",
  "password": "replace-in-private-config-only"
}
```

Only an explicit boolean true enables processing. The native producer creates a video_transcoding record with t_id equal to extended219_ followed by 32 lowercase hex digits derived from the media revision and source hash. Set t_output_filename to the key plus .mp4, t_error to the empty string, t_local_id_field to id, and t_local_id and t_url to the exact current media identity. For videos set t_url_field to url, t_width_field to video_width, t_height_field to video_height and t_orig_filename_field to the empty string. For attachments use a_url, a_original_filename and empty dimension fields. No legacy row migration. Keep the producer's expected SHA-256 independent of the queue record. A database row by itself does not start a job.

Commands below show the interface, using the script path from a private checkout. KEY, ID and hashes are supplied by the trusted operator. Use attachments instead of videos for an attachment.

```sh
php "$WORKER" prepare "$KEY" videos "$ID" "$SOURCE_SHA256"
php "$WORKER" run "$KEY"
php "$WORKER" status "$KEY"
php "$WORKER" ack "$KEY" "$RECEIVED_SHA256"
```

Prepare checks the fixed mapping and current source and publishes a synced private snapshot. Run accepts one job at a time under a non-blocking store lock. Status reports the journal only. Ready means the local result exists under KEY/result.mp4. After independently reading and verifying the output, the operator can acknowledge its digest. Acknowledgment records a local receipt only. The worker itself never writes to CMS storage. For native delivery always export first and acknowledge only after the CMS receipt.

### Processing and recovery

- Plain local MOV, MP4 and WebM basenames under uploads/galleries or uploads/attachments. The input cap is 128 MiB, the result cap 256 MiB, frame reports 8 MiB each. Up to 18,000 frames, even dimensions up to 1920 per side and 2,073,600 pixels, stream lengths up to 301 seconds. Only the first video and optional first audio track are selected. Extra streams, metadata and chapters are outside the profile.
- Every inspection and encode runs separately in Bubblewrap with isolated namespaces, no external network, dropped capabilities, a read-only root, system libraries and the encoder. Only inherited media descriptors are used by FFmpeg with protocol whitelist fd. No site, job-store or database socket mount. Per subprocess limits include 90 CPU seconds, 120 seconds wall time, 1.5 GiB address space and 64 open descriptors.
- Full decoded frame reports must agree on dimensions, video frame count and selected stream presence, with per-stream duration differences at most 125 ms. The source, snapshot and job are checked again before readiness. Retain all failed inputs. Review format failures rather than adjusting the original.
- Rerun the same key after interruption. A stopped encoding uses a fresh attempt directory. Three attempts maximum, including interrupted attempts. A verified stage is checked before creating a no-replace hard link. Interruption after linking reconciles that same inode without re-encoding. Treat both links as immutable. A ready or acknowledged run verifies the output again. Retry with the same receipt is idempotent. A mismatched row, source, stage or result requires review. Never delete a conflicting path to force progress.
- No automatic cleanup. Back up the store before manual reconciliation, including interrupted preparing directories, journal fragments, reports and stages. There is no distributed transaction with other writers. The CMS delivery step below rechecks the binding and source before a conditional update. Acknowledgment alone grants no retention or deletion authority.

### Private acceptance

Tested commit 95f0cb80bc1f466e4fb98cb7e9f5722c5a4d1a8d using the [integration matrix](probes/transcoding-219-matrix.py). Rocky Linux 9, Bubblewrap 0.6.3, FFmpeg n9.0.2-17-g2a571b6068 from a private imageio-ffmpeg 0.8.2 environment, independent PyAV 18.1.1 decoding. A disposable network-disabled MariaDB instance used the three stock MyISAM table definitions from install.sql. A fixture-only owner inserted synthetic rows. The CLI used a separate SELECT-only account. No shared installation, real queue, user files, network media or system package changes.

Each PHP runtime (8.2.37, 8.3.38, 8.4.29, 8.5.14) passed 52 pure binding cases and a separate matrix of 70 CLI invocations. The PHP 8.5 installation lacked ext-posix and exercised the Linux UID fallback. The fixture used two-second 320 by 240 test patterns at 15 fps. MOV and MP4 included synthetic mono audio and the WebM attachment was silent. Independent decode checked H.264, AAC when present, dimensions, frame count, audio sample count and first/last frame luma differences. The private test copy exited during encoding, before linking and after linking. The matrix also checked busy workers, missing opt-in, repeated prepare/run/ack, altered files and records, conflicting output, corrupt input, bounded retry and original preservation.

Reproduce only in a dedicated worker219.* disposable directory containing a core checkout, an allow-private-matrix marker, php82 through php85 CLI links, a private spool and site, synthetic sample.mov, sample.mp4 and silent.webm, and the isolated private219 database and socket checked by the probe. Run the matrix once per version using the disposable Python environment with PyAV. The fixture writes synthetic data and deliberately damages its own private copies. Never point it at an installed site. These tests do not establish power-loss recovery, installed CMS submission, automatic delivery, concurrent external edits or production-scale codec quality.


## Native submission and delivery

This is an opt-in single-host development path for a disposable CMS with Galleries installed. Leave local_video_jobs unset by default. To exercise it set `$SITE_INFO['local_video_jobs'] = '1';` and set `$SITE_INFO['local_video_stage']` to a canonical private directory outside the site, mode 0700, owned by the CMS operator, on the same filesystem as both upload directories. Use one stage per site. Keep the CLI scripts outside web access. Use separate CMS and read-only worker accounts with a trusted local supervisor. The pipe and operator-supplied SHA-256 are trusted inputs. There is no remote endpoint or independent authentication of a sender.

With this switch, eligible gallery saves and native attachment transcoding requests submit local jobs. There is no legacy fallback for unsupported requests in this mode. The normal CMS save remains responsible for permissions. Submission hashes the file synchronously and logs skipped records. Simple local MOV, MP4 and WebM names directly in the corresponding upload folder qualify, up to 128 MiB. For Comcode attachments stored as .bin the original filename must have one of those extensions. Generated names are excluded. Legacy callbacks ignore the new key prefix. No existing job is converted.

The [CMS CLI](tools/local-video-cms.php) boots the site at COMPOSR_219_SITE. Use the following sequence under the appropriate service identities. CMS and WORKER stand for the respective PHP CLI invocations. Pass the actual values returned at each step.

1. Run `CMS submit KIND ID` for videos or attachments. This also looks up the identical queued revision or repairs a missing queue insert. Record key and source digest.
2. Run `WORKER prepare KEY KIND ID SOURCE_SHA256`, then `WORKER run KEY`. Obtain OUTPUT_SHA256 from the ready result.
3. Pipe `WORKER export KEY OUTPUT_SHA256` directly into `CMS deliver KEY OUTPUT_SHA256`. Check both exit codes and require the matching delivered receipt. The stream contains a manifest line followed by binary MP4, capped at 256 MiB on receipt.
4. Only then run `WORKER ack KEY OUTPUT_SHA256`. After export the worker checks the installed URL and file digest before acknowledging. The earlier standalone acknowledgment path does not imply CMS delivery.

The CMS stores a revision and delivery journal under local_video_KEY in values_elective. For a truncated receiving operation repeat step 3 with the same digest. For prepared output, a lost receipt or an interrupted database switch, run `CMS resume KEY OUTPUT_SHA256` first. This needs no stream. It verifies the staged or delivered file and reconciles the original and intended record states. A hard link publishes without overwriting an occupied path. The conditional write changes just the gallery URL and dimensions or attachment URL, byte count and display filename. On MySQL-family drivers it checks saved string bytes, queue fields and the journal in the same update. A zero-row conflict permits withdrawal only of a verified extra link unused by the target record. Preserve the stage on conflicts. Stop for review on changed records, foreign files or ambiguous state. Never restore an editor's prior values just to force a retry.

Keep originals, journals, queue rows and worker copies. Back up all of them together. Disabling the switch stops CMS processing and does not undo delivered URLs. No automated retention, polling or thumbnail regeneration is included. See cache handling below. File publication and MyISAM updates are separate operations. A crash can leave an unrecorded stage or a linked file pending reconciliation. External filesystem changes, deleted records, lost journals and power failure require operator review.

### Private installed acceptance

[Delivery probe](probes/transcoding-219-delivery.py) uses the worker fixture above with a full disposable install.sql MyISAM schema, closed CMS bootstrap, synthetic gallery saves and attachment records with references. It instruments only the disposable PHP copy at interruption and write boundaries. The worker database role has SELECT only. CMS and worker ran as the same unprivileged OS user in an isolated network namespace for this test. See the subsequent separate-identity and browser checks below.

At 5dd27d3f, PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed six native deliveries including a truncated stream retry, interruptions after staging, after linking and after the database update, and recovery after two simulated late conflicts. A case-only filename change and a queue hold both prevented the SQL switch. The probe restored its own synthetic changes before retry. Earlier editor changes and occupied destinations were preserved. It checked original hashes, metadata, attachment references, repeated receipts and premature acknowledgment refusal.

Each version also passed the standalone 52 binding cases and 70 worker CLI calls across three media profiles on the installed schema.

## CMS controls and cache handling

With the opt-in enabled, a super-administrator can open **Manage galleries → Local video jobs** in the CMS zone. The list shows up to 20 native CMS records per page. Use the media ID and full key to identify a job. The status describes the CMS journal. Worker progress, failures and acknowledgement remain available only to the operator. Never expose worker credentials, files or execution privileges to the web process.

- Hold applies only to an unchanged queued revision. It writes a unique local hold marker to the queue. The next worker binding check or delivery check refuses the job. Work already running can continue until a check. A hold is not a process termination or a rollback.
- Release clears only the selected local hold. A previous release cannot clear a later hold. No automatic retry starts. Run the operator sequence above to resume. Existing provider errors, foreign rows and missing journals are not adopted. Changes use CMS POST forms and are logged as LOCAL_VIDEO_CONTROL.
- Before recording a delivered receipt, gallery delivery invalidates main_gallery_embed, side_galleries and main_personal_galleries_list through the native cache API. Both media types use the CMS guest page purge, which is site-wide because guest pages lack a media dependency index. The native purge preserves failover pages and is best effort. A resume before the receipt repeats invalidation. Receipt replay skips it. No direct edits to stored Comcode, proxy caches, browser caches or custom theme output are attempted.

### Private control and playback checks

Run [management probe](probes/transcoding-219-management.php) from the same private batch as the delivery probe with its PHP settings and a fresh queued synthetic video ID as the argument. It uses the synthetic CMS member fixtures, exercises the POST handler with a generated token, and checks the real worker while held. It requires an actionable job in the first listing page. Only the CLI fixture invokes the worker.

On the isolated MyISAM installation PHP 8.2–8.5 passed delivery with seeded gallery blocks, unrelated controls, guest pages, interrupted switches and replay after regeneration. Chrome played a delivered synthetic 320 × 240 MP4 from the loopback server through eight seconds without a media error. The closed CMS denied guest access to the gallery and queue. Direct MP4 playback is independent of authenticated embedded playback. The queue does not change the web server's access policy for upload folders.

### Authenticated acceptance on the private site

On 55e058c7, the PHP 8.2–8.5 CLI probes passed the native control POST with a CMS-issued token, ordinary member and disabled-mode refusal, repeated hold refusal, rejection of a stale release, the read-only worker refusing a held job, and rendering a paged queue. The fixture uses MyISAM, a socket-only database and a closed installation.

On PHP 8.5, Chrome through the SSH forward showed the management link under Manage galleries, listed the synthetic job, and accepted Hold and Release. The worker refused preparation while held. Next and Previous navigated the queue. A normal authenticated gallery edit changed the title and corrected the duration to eight seconds. Delivery for the stale revision stopped at Source conflict without publishing a destination. The newer key delivered and was acknowledged. The listing distinguished the stale and delivered revisions. Reopening the gallery showed the new URL and 320 × 240 dimensions. The native player reported a played range ending at eight seconds and the original MOV still compared byte-for-byte equal to the fixture.

The source checkout also loaded the optional Columns script on gallery pages and reported a columnize JavaScript error before and after delivery. The message was dismissed for playback. A fresh load of the original gallery tab without the disposable startup hook omitted columns.js and the error. Restoring the stock hook reproduced the warning on the same tab. The MP4 was ready in both cases. This test does not establish Columns compatibility. No Columns changes are included.

The authenticated Add video form saved an explicit absolute same-site video URL and cover URL without creating a worker job. Only relative managed upload paths qualify. Absolute URLs are not fetched or converted even when the host matches the CMS.

The operator also selected and submitted the actual synthetic files in Chrome after the first empty selection triggered required-field validation. The native upload succeeded following reauthentication. Video 35 stored clip219.mp4 and cover219.png and created exactly one job. The authenticated player initially used clip219.mp4. After one encoding attempt, delivery, acknowledgment and receipt replay, both original files still matched their pre-delivery SHA-256 values and the thumbnail URL was unchanged. Reloading the same gallery page selected the job MP4. The embedded player reported 320 × 240, a played range ending at 8.0 of 8.0 seconds and no media error. Browser coverage is limited to the synthetic gallery flow on Chrome with PHP 8.5. Attachment delivery was tested through the CMS integration probe. The test site was signed out, stopped and removed after retaining compact evidence.

## Closure review - opt-in local scope

The replacement is operator-driven. The old server, callback and registry stay excluded. There is no remote ingestion or public job receiver. The CMS-side sources belong to Galleries. Supply the matching CLI files separately from the reviewed checkout, outside the document root. Do not copy the worker, credentials or job directory into a served installation. No service, account, scheduled task or external dependency is automatically created. Leave both switches off unless intentionally provisioning this feature.

### Attachment lifecycle

Native Comcode non-image uploads use .bin storage. For a local .bin with supported original filename the standard upload path now requests a job on the site database. The worker takes its container hint from the snapshot for these inputs and still uses the fixed decoder policy. The encoded MP4 is installed as KEY.bin for these attachments. The display filename ends in .mp4. Both attachment tags continue through the CMS handler. An existing ordinary .mp4 attachment remains ordinary storage. Web server restrictions on attachment folders must remain in place.

Submission may precede reference creation. Delivery requires at least one saved reference on the site database, including in the conditional media update. Blank, null-type, zero and negative draft references do not qualify. Check the underlying content separately when reconciling historical references. A row alone does not establish that its parent still exists. One reference removal leaves shared media usable. Normal CMS deletion of the final reference removes the current attachment and current file when cleanup runs. Delivery and resume do not resurrect missing records. Retained originals from completed switches, private snapshots, non-current derivatives, queue rows and journals are not automatically erased by this operation. Account deletion and retention requests must include these copies in the operator's review.

### Evidence and limits

Runtime ffab186a, Hub main af405210, PHP 8.2 through 8.5 on the disposable MyISAM installation. Tests used synthetic files only.

- A distinct unprivileged worker UID had its own private store, no access to site configuration or CMS staging, read-only media mounts and SELECT only on video_transcoding, videos and attachments. The CMS UID could not read worker configuration. Encoding, export, receipt and acknowledgment worked with these boundaries. No persistent service identity was installed.
- Four real multipart uploads through do_comcode_attachments on isolated PHP loopback servers produced four native jobs. Each retained the original, saved reference and handler-only .bin path through delivery. The attachment and attachment_safe renderers both returned attachment.php URLs on all four runtimes. These were fixture submissions and renderer checks, not a browser test of every parent content permission or streaming client.
- The [lifecycle fixture](probes/transcoding-219-lifecycle.php) accepts a protected synthetic seed ID and share, detach or last. Use share before encoding, detach after export, and last either before delivery or after verified receipt. Eight separated cases passed, including truncated transfer retry, removal before delivery, shared reference survival, and no recreation after deletion. The delivery probe also dropped the last saved reference just before SQL, verified refusal and withdrawal of the extra link, then restored its own synthetic reference to test recovery.
- Twelve Hub package tests passed. All four runtimes passed Hub verification. Run `python3.11 docs/extended/probes/transcoding-219-packages.py PACKAGE_DIRECTORY` alongside Hub verification. It rejected an earlier build missing the new sources and matched the corrected quick, manual, tar and upgrader payloads to Core. The packaged fresh SQL imported with both new files owned by Galleries and no retired transcoder inventory. No Hub edits were needed. This was offline packaging and schema acceptance. No shared upgrade or publication took place.

### Operator recovery and rollback

Stop dispatch first. Preserve a consistent database, original and current media directories, CMS stage, worker store and configuration together. Keep the exact source revision available. A hold only affects subsequent binding checks. Prevent concurrent maintenance during reconciliation. For an interrupted stream repeat export and delivery with the recorded digest. For a prepared or already switched job use resume, verify the installed file and matching receipt, then acknowledge. Do not acknowledge an unexported standalone result intended for CMS delivery. If a job was acknowledged out of order, or a key, source, file, saved reference, ownership or digest differs, preserve all copies and stop for operator review.

For rollback disable new submissions and worker processing. Disabling does not reverse a switch. Restore a consistent verified backup on a private copy first. Compare later edits and references before touching live data. Never rewrite by source URL alone or remove a retained original just because a receipt exists. File and database writes do not form a single power-loss transaction. A crash between linking and committing can leave an unreferenced derivative, especially if another operation removes the parent in the meantime. Review these manually. Cache refresh is limited to the native caches described above.
