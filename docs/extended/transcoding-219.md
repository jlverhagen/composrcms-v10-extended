# Core #219 - replacement job identity checkpoint

Base Core 65320e71908434269700b7378943bf16f4688108. The December 3 [exclusion decision](php-w15-transcoder-exclusion-2026-12-03.json) remains in effect. No change to existing CMS runtime code, installation data, exports, worker configuration or Hub publication policy. Keep #219 open.

## Current contracts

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

The approved direction is an opt-in local worker. The [CLI prototype](tools/local-video-worker.php) consumes an explicitly provisioned job on a single host. It has no public receiver, automated polling, cron registration or inline CMS execution. It has no database write operations. The previous provider paths and excluded addon are unchanged. Keep the worker and its private store outside the served site. This is a development candidate for disposable use.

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

Only an explicit boolean true enables processing. A future trusted producer must create a fresh video_transcoding record with t_id equal to extended219_ followed by 32 random lowercase hex digits. Set t_output_filename to the key plus .mp4, t_error to the empty string, t_local_id_field to id, and t_local_id and t_url to the exact current media identity. For videos set t_url_field to url, t_width_field to video_width, t_height_field to video_height and t_orig_filename_field to the empty string. For attachments use a_url, a_original_filename and empty dimension fields. No legacy row migration. Keep the producer's expected SHA-256 independent of the queue record. A database row by itself does not start a job.

Commands below show the interface, using the script path from a private checkout. KEY, ID and hashes are supplied by the trusted operator. Use attachments instead of videos for an attachment.

```sh
php "$WORKER" prepare "$KEY" videos "$ID" "$SOURCE_SHA256"
php "$WORKER" run "$KEY"
php "$WORKER" status "$KEY"
php "$WORKER" ack "$KEY" "$RECEIVED_SHA256"
```

Prepare checks the fixed mapping and current source and publishes a synced private snapshot. Run accepts one job at a time under a non-blocking store lock. Status reports the journal only. Ready means the local result exists under KEY/result.mp4. After independently reading and verifying the output, the operator can acknowledge its digest. Acknowledgment records a local receipt only. No CMS media URL, queue row, existing thumbnail or original is replaced or deleted.

### Processing and recovery

- Plain local MOV, MP4 and WebM basenames under uploads/galleries or uploads/attachments. The input cap is 128 MiB, the result cap 256 MiB, frame reports 8 MiB each. Up to 18,000 frames, even dimensions up to 1920 per side and 2,073,600 pixels, stream lengths up to 301 seconds. Only the first video and optional first audio track are selected. Extra streams, metadata and chapters are outside the profile.
- Every inspection and encode runs separately in Bubblewrap with isolated namespaces, no external network, dropped capabilities, a read-only root, system libraries and the encoder. Only inherited media descriptors are used by FFmpeg with protocol whitelist fd. No site, job-store or database socket mount. Per subprocess limits include 90 CPU seconds, 120 seconds wall time, 1.5 GiB address space and 64 open descriptors.
- Full decoded frame reports must agree on dimensions, video frame count and selected stream presence, with per-stream duration differences at most 125 ms. The source, snapshot and job are checked again before readiness. Retain all failed inputs. Review format failures rather than adjusting the original.
- Rerun the same key after interruption. A stopped encoding uses a fresh attempt directory. Three attempts maximum, including interrupted attempts. A verified stage is checked before creating a no-replace hard link. Interruption after linking reconciles that same inode without re-encoding. Treat both links as immutable. A ready or acknowledged run verifies the output again. Retry with the same receipt is idempotent. A mismatched row, source, stage or result requires review. Never delete a conflicting path to force progress.
- No automatic cleanup. Back up the store before manual reconciliation, including interrupted preparing directories, journal fragments, reports and stages. There is no distributed transaction with other writers. A future CMS delivery step must recheck the binding and source before a conditional update. Acknowledgment alone grants no retention or deletion authority.

### Private acceptance

Tested commit 95f0cb80bc1f466e4fb98cb7e9f5722c5a4d1a8d using the [integration matrix](probes/transcoding-219-matrix.py). Rocky Linux 9, Bubblewrap 0.6.3, FFmpeg n9.0.2-17-g2a571b6068 from a private imageio-ffmpeg 0.8.2 environment, independent PyAV 18.1.1 decoding. A disposable network-disabled MariaDB instance used the three stock MyISAM table definitions from install.sql. A fixture-only owner inserted synthetic rows. The CLI used a separate SELECT-only account. No shared installation, real queue, user files, network media or system package changes.

Each PHP runtime (8.2.37, 8.3.38, 8.4.29, 8.5.14) passed 52 pure binding cases and a separate matrix of 70 CLI invocations. The PHP 8.5 installation lacked ext-posix and exercised the Linux UID fallback. The fixture used two-second 320 by 240 test patterns at 15 fps. MOV and MP4 included synthetic mono audio and the WebM attachment was silent. Independent decode checked H.264, AAC when present, dimensions, frame count, audio sample count and first/last frame luma differences. The private test copy exited during encoding, before linking and after linking. The matrix also checked busy workers, missing opt-in, repeated prepare/run/ack, altered files and records, conflicting output, corrupt input, bounded retry and original preservation.

Reproduce only in a dedicated worker219.* disposable directory containing a core checkout, an allow-private-matrix marker, php82 through php85 CLI links, a private spool and site, synthetic sample.mov, sample.mp4 and silent.webm, and the isolated private219 database and socket checked by the probe. Run the matrix once per version using the disposable Python environment with PyAV. The fixture writes synthetic data and deliberately damages its own private copies. Never point it at an installed site. These tests do not establish power-loss recovery, installed CMS submission, automatic delivery, concurrent external edits or production-scale codec quality.
