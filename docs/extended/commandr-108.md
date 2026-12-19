# Commandr saved-state cookies (#108)

The PHP console saves variables, code includes and language includes as three session cookies. On alpha.39 the preflight measured the old PHP cookie array, then allowed each new value independently. The response could leave an oversized Cookie field on the next request, including requests outside Commandr.

## Behavior

- Budget the entire projected Cookie field at 4,096 bytes, including the field name, separators, unrelated incoming pairs, other cookies already queued and all three URL-encoded base64 values. Count queued non-Commandr replacements conservatively because their paths may differ. The cap applies to Commandr's decision to save. Cookies sent later or on other paths are outside its control.
- Preserve the existing wire format. Either queue all three values or expire the existing state group. Do not truncate code or language names. The command still runs, but oversized state is not retained. Authentication, current directory cookies and web server limits are unchanged.
- Restore permitted scalar variable names directly. The previous name check skipped ordinary variables. Exclude internal state buffers from both restoration and saving so repeated commands do not recursively capture previous snapshots.
- If a browser already receives HTTP 400 before the CMS starts, remove only commandr_state, commandr_state_code and commandr_state_lang for the affected site in that browser. PHP cannot repair a request rejected upstream.

## Private regression

Run [the CGI probe](probes/commandr-108.py) only from an owner-only /tmp/commandr108.* copy of a stopped, unserved [#65 plain installation](search-65.md) containing site and db. Use the disposable owner and an isolated network namespace. Start a fresh private MariaDB process for the copied datadir with networking disabled and private.sock in that directory. Keep the probe and its PHP runner outside the document root. Run with assertions enabled and argument stock against the alpha.39 file, then fixed against the candidate. Stop the database afterward.

December 19, 2026. PHP CGI 8.2, 8.3, 8.4 and 8.5 issued actual Set-Cookie headers through the installed CMS. The same synthetic large command projected 10,658 bytes on stock and 2,233 bytes after expiration on the candidate, including queued framework cookies. This measures a synthetic header, not a captured user session. Ordinary scalar restoration, five successive byte-stable reads, exact 4,096-byte fit, one-byte overflow, encoding expansion, independently oversized variables/code/languages, unrelated cookies, queued cookies and recovery passed. The private server stopped.

For the consolidated release with #289, repeat against the packaged source and confirm normal Commandr AJAX use and subsequent dashboard navigation in a disposable browser session. No server limit adjustment, database migration or Hub payload change is needed.
