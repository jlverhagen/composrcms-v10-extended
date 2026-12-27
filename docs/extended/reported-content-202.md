# Reported content - Core #202

## Request handling checkpoint

Private CLI verification of e7fdfbbc on December 27, 2026. Run `php docs/extended/probes/reported-content-request.php` from a private checkout. The test loads the real module and substitutes in-memory services. No bootstrap, session, database, public listener or mail transport is involved.

PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed syntax checks for the three changed PHP files and 195 cases. The 192 submission combinations cover GET and POST, guest status, forum anonymity setting, omitted or explicit anonymity, missing or empty or usable metadata links, and simulated CAPTCHA acceptance or rejection. Three form cases check the link contract. The disposable worker ran unprivileged and removed its scratch directory.

Only POST reaches the submission handler's forum work. Anonymous posting requires a signed-in reporter and current forum permission for anonymity. The generated message and success redirect use the Core view link. Old template URLs can retain their url parameter. Content without a usable view link is rejected. The free-text report remains editable. Core's global request processing owns CSRF checks. These tests do not establish installed CSRF coverage or content visibility.

## Outstanding review

- Check view authorization and report eligibility on both display and submission, including private, unvalidated and special content. Verify the configured private forum can accept reports without granting reporters access to staff discussions. Test native CSRF and CAPTCHA behavior privately.
- Separate durable reporter identity from visible anonymity. Decide guest and counting policy before replacing the session key. Preserve older rows without assigning guessed identities. Define reset and re-report behavior.
- Bind new discussions to verified content type and ID. Keep legacy topics separate when the only evidence is a matching title.
- Review the configured threshold, rate limits, competing submissions and partial writes across site and forum connections. MyISAM cannot rely on transaction rollback. Use metadata connection and key contracts, including composite IDs. Verify validation hooks, cache invalidation, staff audit and notification side effects.
- Reconcile historical #203 fixture expectations with the new contract before installed acceptance. Do not run submissions on shared data.
