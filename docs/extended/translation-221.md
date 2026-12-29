# Translation addon review (#221)

This is the assistive translation addon. The offline Transifex tools
and #365 have separate lifecycles.

## First pass

- Tempcode keeps the original argument as supplied. Continue to escape the
  original for its display context. Only use the symbol in HTML text positions.
  The direct plain PHP result is still text and needs caller-side escaping.
- HTML modes decode one layer of entities and render the translation as text.
  Tags returned by the provider or found in a historical row appear literally.
  Only CMS wrappers and attribution supply markup. Auto-detected source
  uses the und source marker. Explicit source retains the mtfrom label.
- Invalid contexts, malformed language identifiers and invalid UTF-8 fall
  back to the original. Local limits are 16 KiB input and 64 KiB translation
  in bytes. These are application checks, not transport or billing limits.
- With the existing configured key, a cache hit uses the local result without
  consulting provider metadata. The original table and its rows are preserved.

## Administrator and reader consent

In Admin Zone, open Setup > Configuration > Site options >
Internationalisation. **Allow readers to request translations with Google Translate**
defaults to off. The existing Google key serves other Core features and
does not enable the addon. An absent option, unavailable cURL, missing
key or inactive CMS form protection prevents new requests. Disabling the
option leaves cached translations intact. Clear affected page and block
caches after updating templates or configuration.

Use PROVIDE_WITH_TRANSLATION only in uncached, display-only areas that
permit a details element and a form, outside other forms. For inline
translations the review itself still needs room for a block. The route
must accept a same-page POST without performing unrelated actions. Do not
embed this control in private messages, restricted content or shared
cached output. The offer is bound to the current reader and session.

A cache miss offers a ten-minute review. The form displays the outgoing
text and target and explains the shared site cache. HTML modes strip tags
and decode entities once. This is not a reliable visible-text extractor.
Review the exact preview for hidden text or sensitive data. The addon
reconstructs the content from the current symbol on POST. It checks the
reader, page, source, target, context, text and native form token before
any metadata fetch or translation. Explicit requests can translate ASCII
text into English. Direct PHP translate_text calls are now cache-only.

A consumed approval cannot be used again after a failed call. Reload and
review again to retry. The claim uses twelve rotating, locked local files
under safe_mode_temp containing expiry minutes and signatures only.
Each bucket holds at most 1,024 claims. A busy or unavailable bucket stops
the request. This assumes a stable shared filesystem with flock and fsync.
Do not clear it while approvals are outstanding. This is a duplicate guard,
not a billing quota. Separate approved requests can still incur charges.
Metadata and translation each use a fixed HTTPS destination, a header for
the key, no redirects or automatic retries, a three-second connect timeout,
an eight-second overall timeout and a 256 KiB response cap.

## Cache and provider limits in 10.01

Apply the addon database upgrade before enabling requests. The native
installer adds translation_recent and translation_budget without changing
storage engines. It can resume after table creation. A missing new table
disables new requests. A missing budget row, malformed counters or repeated
write contention stops provider calls. Never reset the budget to retry a
failed request.

- Historical translation_cache rows retain their originals and translations.
  They have no trustworthy creation dates. Only a unique, byte-exact match
  for source, language pair and context can be displayed. No automated
  deletion or backfill of these records occurs.
- New results have a unique keyed digest of the exact input, languages,
  format and cache version. The translation itself is stored in clear text
  and can contain parts of the original. Use this only for approved content.
  Entries stop serving after 24 hours. Lookup removes expired matches and
  the expiry hook removes up to 250 expired entries per cron invocation.
  Physical deletion can lag when scheduling is paused or the addon is removed.
- **Recent reader translations** clears the new result cache only. It
  preserves historical rows, replay claims and request counters. Existing
  site or page caches need their normal separate maintenance. Clear recent
  results before removal if required. Core calls uninstall during soft
  reinstall, so this hook leaves all three tables intact. A full removal
  and reinstall through a distributed archive still needs verification.
- The provider language list uses the Core file cache for 24 hours. A
  failed request cached as null has a one-minute lifetime. A new reader
  action is still required. No automatic retry runs in the background.

The following conservative local defaults apply to this addon only. Every
outbound attempt reserves one call, including a metadata lookup or a failure.
A translation also reserves the UTF-8 byte length of the approved text.
A conditional update on one revisioned row serializes successful reservations.
The next minute with traffic replaces the previous minute's keyed reader
identifiers. Guest sessions are separate. Site-wide counters cover everyone.

| Fixed UTC window | Limit |
| --- | ---: |
| Reader or guest session per minute | 5 calls |
| Site per minute | 30 calls |
| Site per day | 500 calls |
| Site per day | 262,144 source bytes |

Windows reset at clock boundaries. These limits cannot guarantee a bill
amount, govern other clients or manage the separate Core language editor.
Keep external provider quotas in place. Cache hits use no allowance.

## Installed acceptance

Private checkout 73ff9039 used a fresh copy of a stopped, synthetic MyISAM
fixture. Native soft installation, simulated 10.00 schema upgrade and
repeat installation succeeded on PHP 8.2. The CMS registered nine files.
PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed 69 isolated cases
(474 assertions), plus actual CMS startup, Tempcode form and approval,
cache reuse, expiry, cleanup and soft reinstall checks. Eight concurrent
PHP 8.5 processes competed for one remaining daily reservation. One
succeeded and seven stopped. No endpoint was contacted.

The installed CLI probe requires a dedicated closed translation221 database
under /var/tmp/lifecycle221.XXXXXX/db with a private db.sock and a matching
core subdirectory. Use a network namespace with only loopback and run as
the disposable owner. Disable mail, curl_init, curl_exec, curl_getinfo and
curl_setopt_array, set sendmail_path to /bin/false, disable allow_url_fopen
and point mysqli.default_socket at the fixture. The probe replaces only
these disabled cURL functions with local synthetic responses. It modifies
the fixture schema, settings and counters. Never run on a real installation.

Run install, legacy and upgrade once on a fresh fixture. For each runtime
run reset-budget, test, cleanup and reinstall in separate processes, checking
for PASS output. For concurrency run prime once and start eight reserve
processes together away from UTC midnight. No CMS scheduler is needed.
For a separate package run, stage just the registry-listed payloads in old
(release 528158f7, five files) and new (candidate 6a1e8fa1, nine files)
beside core. Run build-old and build-new, then start with those payloads
absent from the disposable web root and no translation registration or
tables. Run load-old, seed-old, load-new and verify-new on PHP 8.2. For each
runtime run reset-budget, test, cleanup, remove, load-new and verify-new.
Use a fresh process for every action. Removal refuses changed payloads.

Private MyISAM results on 2026-12-28: native TAR installation and 10.00 to
10.01 upgrade passed with the historical row retained and opt-in off.
The four PHP 8.2 through 8.5 cycles passed, including exact installed file
comparisons, synthetic translation, expiry, cleanup and reinstallation.
A separate PHP 8.5 removal after enabling requests restored the off default
on reinstall and preserved budget revision 1. These checks used local TARs
and CMS installation functions. Signed distribution and live service checks remain open.

## Closure review, 28 December 2026

Google Translate powers the assistive translations through the
[Cloud Translation API](https://cloud.google.com/translate). Read Google's
[attribution requirements](https://docs.cloud.google.com/translate/attribution)
and [machine translation markup](https://docs.cloud.google.com/translate/markup)
before displaying any result, including an existing cache hit.

- Publish the current required [disclaimer](https://docs.cloud.google.com/translate/attribution#disclaimer)
  within the site. Results link to the source notice. The addon does not
  edit site terms, privacy pages or administrator content. Make the provider
  and Cloud Translation link clear in site help and feature descriptions.
- The existing SVG matched svg/greyscale-regular.svg byte for byte in the
  official attribution ZIP. Keep the unmodified linked badge visible beside
  each result. Check custom theme overrides, narrow layouts, competing
  search branding and site content restrictions before use. Verify local
  translations of the review, action and disclaimer labels after upgrade.
- Tempcode plain input still preserves literal entities. Its output now
  includes HTML attribution, as do inline and block results, fresh or cached.
  A caller of the plain PHP API still gets text only and must supply the
  appropriate markup, badge, notices and escaping when displaying it.
  Never put symbol output inside a link, attribute or another form.
  These are fragment helpers. Whole-page translation, language negotiation
  and alternate source-page links are outside this scope.
- Upgrade 10.00 to 10.01 using the normal addon upgrade after backing up
  files, configuration, registration and tables together. Review custom
  templates and language overrides before deployment. Disable requests
  and remove the symbol from display to suspend both requests and cached
  output. **Do not roll back by installing 10.00.** Its fresh install
  recreated translation_cache after removal and lost the synthetic row.
  Direct package downgrade also left nine registrations for five old files.
  Restore a consistent backup offline and reconcile current usage limits
  before permitting requests again. Neither downgrade is supported.

The forward TAR upgrade at 8f975aed preserved a row seeded on 10.00. Final
payload 7b4e801d passed 69 isolated cases (492 assertions) on each PHP
8.2 through 8.5 runtime. A rebuilt native TAR passed exact installation,
review and synthetic POST, cache hit, expiry, cleanup, removal and reinstall
on private MyISAM. All three installed symbol modes rendered one badge,
the disclaimer and en-x-mtfrom-und for a synthetic unknown-source hit on
each runtime. The authenticated browser run below preceded these final
markup changes. Final markup checks used the installed Tempcode compiler.

Scope excludes paid requests, live API key and language support, translation
quality, theme-specific compliance, guest and ordinary-member browser
journeys, signed distribution and non-MyISAM installed testing. No shared
configuration, scheduler or storage-engine changes are required for review.

## Private browser acceptance (2026-12-28)

Chrome through a loopback forward, PHP 8.5 and the closed MyISAM fixture
above, with a synthetic administrator acting as the reader. An uncached
minimodule loaded tempcode_compiler and rendered Salut from FR into en in
inline and block modes. No live provider, ordinary member or guest translation
was tested. The guest saw the closed-site notice.

- The disabled option showed only the original. Saving the Admin Zone
  option exposed the review, including text, target and 24-hour reuse.
  Opening it left the budget revision at 1 with no recent rows.
- Native confirmation displayed Salut (Hi221) with en-x-mtfrom-fr.
  Revision advanced to 2 with one row. A fresh GET reused that result.
- Turning requests off before submitting a pending block review left
  revision 2 and one row. Re-enabling and confirming a fresh review produced
  revision 3 and two rows. The block rendered the language marker and a
  locally loaded 176 by 16 image labelled Powered by Google Translate.
- Switching off retained cached display. Two calls to the native cleanup
  hook via CLI cleared both recent rows, leaving revision 3 and the one
  historical row. A fresh GET showed only Salut. Requests ended off.

The translation-only cURL double initially conflicted with unrelated
sidebar and dashboard downloads during rendering after sign-in. For this
fixture only, make http_download_file load files2 and files then return
null to model offline downloads. Keep the translation transport synthetic.
The dashboard rendered with an expected self-connectivity warning. The
temporary helper change was restored after shutdown. No addon changes
were needed for the test harness.

Run the isolated probe with the PHP tokenizer enabled, an absolute checkout
and a fresh private scratch directory. Use synthetic data without networking.

```sh
php docs/extended/probes/translation-isolated.php "$CORE" "$SCRATCH"
```
