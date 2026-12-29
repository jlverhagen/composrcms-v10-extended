# Core #220 — Transifex provider plan

The synthetic CLI is implemented. [Live integration is tracked separately in Core #365](https://github.com/jlverhagen/composrcms-v10-extended/issues/365). No live calls, tokens, account access, uploads, project
changes, scheduled work or publication are authorized by this plan. The six
legacy payloads stay excluded. Continue to use the offline tools independently.

## Synthetic CLI acceptance

Use Linux PHP CLI with /proc mounted. Keep the operator-owned map and
transcript private (0600), outside the checkout and web root. Create a new
empty 0700 WORK directory per batch. Use canonical absolute paths.
A map selects one project and language explicitly, for example

```json
["demo","site","es","ES",[["one","ini","sample"],["two","txt","welcome"]]]
```

The fields are organization, project, provider locale, CMS language and an
ordered list of resource slug, format and CMS stem. The CLI constructs
qualified IDs and checks English inputs. The operator must review ownership.
The tool has no way to establish actual ownership from synthetic data.

```sh
php -n docs/extended/tools/transifex-v3.php plan CORE WORK MAP
php -n docs/extended/tools/transifex-v3.php simulate CORE WORK MAP TRANSCRIPT SELECTION_SHA256
python3 docs/extended/probes/transifex-220-v3.py /absolute/path/to/php /absolute/path/to/core
```

The plan is read-only. Review its selection digest before simulation. See
the probe for the exact JSON request and response pairs. Requests compare
method, URL, presence of authorization and JSON body. Status zero simulates
a transport failure. The response string `interrupt` exits 75. Retries use
virtual time and numeric Retry-After seconds. Only delivery.invalid is
accepted. No network implementation, credential input or actual TLS testing
is included. The fixture limit is 32 MiB. Cursor spelling, API media types,
202 job responses, 303 completion, language availability and exported file
semantics still need verification before live use.

Keep WORK private. Resume a known job with the same map, digest and remaining
transcript. Preserve jobs.json and pending on error. A submission left at
intent requires independent reconciliation. Never reset an uncertain job by
deleting its journal. The lock and duplicate prevention cover one WORK
directory. A new directory starts an independent simulation. File publication
uses a synced temporary file and a final directory rename. Repeating a finished
batch checks recorded file hashes and reruns preview without requests.

Use only WORK/ready with the offline CLI. Ready means available for review.
Bytes are unchanged, so raw and staged hashes match. Review conflicts,
parameters, plurals and protected markup separately. A fresh preview ID is
required per import. The selection digest cannot authorize it. No CMS
bootstrap, cache operation, database write or package creation occurs during
simulation.

Private network-isolated testing at 94d4cdcb passed the synthetic v3,
import/rollback and 98-file preview probes on PHP 8.2.37, 8.3.38, 8.4.29
and 8.5.14. This includes interrupted submission, polling, delivery and
publication, changed bytes, pagination and batch ceilings, private locking,
and separate confirmed INI and Comcode round trips on a synthetic tree.
Installed storage-mode checks belong to the offline import workflow.

## Provider design and remaining live requirements

The design calls for a PHP 8.2–8.5 operator CLI for Transifex API v3 with an injectable
HTTP client, clock and local job store. Start with recorded or synthetic
JSON:API responses. A local plan validates configuration and lists intended
operations without a token, network traffic or writes. A separately invoked
fetch may request a translation export. It must never write to Core, invoke
the addon installer or change provider content. Defer source uploads and
translation edits to a separate decision.

The private, operator-owned configuration explicitly maps an Extended-owned
organization, project, resource ID and provider language ID to one CMS
language, format and stem. Never infer project ownership from a slug. Resolve
each relationship against the authorized project and reject ambiguous,
duplicate, case-colliding or unmapped destinations. Validate against the
offline preview rules before making requests. Do not accept a URL or local
file path from a resource name. Require explicit language selection. No
implicit English, all-project, all-language or legacy defaults.

Use a dedicated identity with minimum required access. Read the bearer token
from an inherited private descriptor or owner-only regular file outside
the checkout, stage and web root. No token in options, query strings, shell
history, environment dumps, output, request traces, journal or fixtures.
Limit the authorization header to the fixed HTTPS API origin. Verify TLS.
Never forward cookies or authentication to the file delivery service.

## Proposed request and recovery contract

1. Validate reviewed configuration and the explicitly selected resources.
   For list endpoints consume JSON:API data and links.next until null.
   Require same-origin HTTPS links on the expected collection with unchanged
   scope. Reject cycles, duplicate IDs, invalid relationships, unexpected
   content types and malformed JSON. Cap at 20 pages, 2 MiB per response
   and 128 selected files. Stop on overflow without a partial selection.
2. Request one translation download job per selected resource and language
   using POST /resource_translations_async_downloads. Validate the job type
   and identifier, then persist the ID before polling. Use a private lock
   and atomically written, versioned JSON containing the selection digest,
   job ID, state, timestamps, attempt count and eventual content hash.
   No PHP serialization. Record intent before POST. If submission is
   ambiguous, stop for reconciliation instead of silently submitting again.
3. Poll the documented job URL with GET. Pending and processing are
   nonterminal. Stop on failure, cancellation, unknown status or invalid
   structure. Allow at most 20 polls over five minutes, with capped backoff
   and jitter. For reads retry transient transport errors, 429 and 5xx up
   to three times within the same deadline. Respect Retry-After or stop
   when it exceeds the budget. Fail on 401, 403 or missing objects.
4. Handle the completion 303 explicitly. Require an approved HTTPS delivery
   origin and a fresh credential-free client. Do not persist the signed URL
   or follow further redirects. Stop if a host has not yet been authorized.
   Bound decoded data to 1 MiB per file and 8 MiB per batch. Reject HTML
   error pages, archives and unexpected transport encodings. A missing or
   expired delivery URL requires a new status check within budget.
5. Write only to a new private staging batch. Validate text, normalize only
   documented provider format differences and retain raw and normalized
   digests. Never strip unknown markup or generate executable strings.
   Publish a ready marker only after every selected file validates. Resume
   known jobs with the same mapping and hashes. Discard no user changes.
   Keep failed evidence private and avoid logging response bodies.
6. Run offline preview or preview-page, review text and conflicts, then use
   the existing explicit confirmation, rollback and optional package steps.
   The transport cannot approve an import. A changed mapping, English source,
   destination or staged file needs a fresh review.

## Acceptance gates

- Mock pagination, throttling, authorization failure, malformed data,
  unexpected redirects, interrupted POST/poll/download, missing objects,
  concurrent requests and repeated completion. Verify redaction using
  synthetic canaries and assert zero provider access in local plan mode.
- Compare INI and Comcode fixtures with UTF-8, escaped newlines, equals
  signs, placeholders, plural forms and protected directives. Require
  manual review if format equivalence cannot be established. Test the
  existing import and restore flow in both CMS storage modes.
- Before any live test obtain separate authorization for a named disposable
  project, operator identity, resource/language pair, allowed file hosts,
  review policy and request budget. Confirm the provider's actual exported
  format, status behavior and attribution requirements. Keep shared-site
  changes, uploads, merges and distribution outside this test.

## Official API references

- [Authentication](https://developers.transifex.com/reference/api-authentication)
- [Pagination](https://developers.transifex.com/reference/api-pagination)
- [Create a translation file download action](https://developers.transifex.com/reference/post_resource-translations-async-downloads)
- [Check download status](https://developers.transifex.com/reference/get_resource-translations-async-downloads-resource-translations-async-download-id)

The numeric limits and approval gates above are proposed local policy.
