# Manual password_censor review

On a private copy sign in as a super-administrator and open `data_custom/password_censor.php`. This endpoint returns a plain-text report without message text, SQL or a write action. Only the original post timestamp determines age. The default review threshold is 30 days. To change the report threshold, set `$SITE_INFO['password_censor_review_days'] = 60;` in the existing PHP section of the private site's `_config.php`. Use an integer between 1 and 36500. Invalid values fall back to 30.

Each request walks up to 100 posts in ascending ID order plus one lookahead. Follow the displayed `?after=` cursor until the end. Counts are per batch. This is a live view and concurrent changes can affect totals. It limits posts per request, not SQL execution time or translation size.

The report looks for literal opening and closing self_destruct tags in order, ignoring case. It counts a post once if any stored language has a pair. It does not parse Comcode, distinguish quoted examples or inspect revisions, attachments, notifications, backups or untagged text. A zero count cannot establish that sensitive information has been removed.

Ticket counts require an installed tickets addon, an unambiguous configured root forum, a ticket mapping for that forum and a matching current topic location. Other posts in that forum and tickets in custom subforums are outside this first report. Private topics require a null current forum and both participant fields. The report does not use cached forum IDs or sole-recipient fields to infer ticket ownership.

This report is independent of the legacy scheduled writer. Keep that writer paused. The report cannot predict its edits or certify deletion. Do not reset the existing pause value. No change to notification, encryption or decryption behavior is included.

Run `php docs/extended/probes/password-censor-review.php "$PWD"` in a checkout for the synthetic query and output contracts. Repeat the installed checks on a socket-only private database with known tagged and untagged posts, guest denial, an administrator browser session and before/after source snapshots.
