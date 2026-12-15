# Newsletter #266 - original form browser acceptance, December 14 Central

The signed-in administrator submitted the original import form in Chrome with JavaScript blocked for this site. The closed alpha.30 site used PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13 in turn. Each version passed 32 distinct observer checks, 128 in total. The browser reported a successful import on all four submissions. This completes the bounded PHP and installed archive retest after the [private form replay](php-newsletter-nojs-2026-12-14.md).

## Configuration matters

Chrome blocking restored the native file input. Proceed was still a script-only button because detect_javascript defaults to off and the compiled template had already resolved JS_ON. Enabling detection only in the audit request made has_js() false with keep_has_js=0. Bypassing template caching for that request let the original FORM_STANDARD_END template render type=submit. The site setting and shared template cache were not changed. This establishes fallback with detection enabled and fresh rendering. Default settings alone did not provide that fallback.

## Checks and preservation

- Used the original admin-newsletter import route, original controls, ordinary session and native form token. The installed controller, task and three form templates matched Core c0613752. No replacement form or programmatic POST.
- A temporary startup hook scoped to the audit query ran the [observer](probes/newsletter-original-observer.php) with request-local mail suppression and immediate task execution. It checked the actual runtime, closed site, administrator, destination, 33 incoming paths, backup hashes and absence of the reserved test address before import. Only use with private, verified expected manifests and a fresh backup.
- The four retained version-specific CSVs were selected through Chrome. Each upload matched its pinned hash, was a native PHP upload without Plupload and created exactly the expected subscriber and level 4 subscription on list 1. The observer removed only the new reserved test rows after each case. The CSV fixtures and private evidence remain.
- Before and after database backups agreed on incoming uploads, subscribers, subscriptions, configuration, autosaves, logged mail and the task queue. All 33 incoming files matched byte for byte. The 761-path comparison retained only the 13 known line-ending differences. Newer fixtures passed.
- No new PHP warning, deprecation, fatal or stack trace was detected. The Apache window included four pairs of FastCGI socket connection errors during runtime switching. One earlier primary-script-unknown entry was present in the baseline. FPM logged service notices. Neither the successful imports nor the final PHP 8.2 check failed. The temporary observer was disabled and its startup hook moved outside the served tree.
- No mail or scheduling tests. Consent and subscription policy stay in #182. This does not establish every delegated-role workflow. No release or Hub change.
