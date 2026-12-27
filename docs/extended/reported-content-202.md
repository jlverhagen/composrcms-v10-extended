# Reported content - Core #202

## Request handling checkpoint

Private CLI verification of e7fdfbbc on December 27, 2026. Run `php docs/extended/probes/reported-content-request.php` from a private checkout. The test loads the real module and substitutes in-memory services. No bootstrap, session, database, public listener or mail transport is involved.

PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed syntax checks for the three changed PHP files and 195 cases. The 192 submission combinations cover GET and POST, guest status, forum anonymity setting, omitted or explicit anonymity, missing or empty or usable metadata links, and simulated CAPTCHA acceptance or rejection. Three form cases check the link contract. The disposable worker ran unprivileged and removed its scratch directory.

Only POST reaches the submission handler's forum work. Anonymous posting requires a signed-in reporter and current forum permission for anonymity. The generated message and success redirect use the Core view link. Old template URLs can retain their url parameter. Content without a usable view link is rejected. The free-text report remains editable. Core's global request processing owns CSRF checks. These tests do not establish installed CSRF coverage or content visibility.

## Authorization and private destination checkpoint

Both form and submission require the report page, Conversr reporting dependency and current may_report_post privilege. Guests remain subject to that privilege and configured CAPTCHA. A guest cannot choose member anonymity. Reporting grants no read, reply or moderation rights.

For this development branch the supported integrations are validated news and download entries with canonical positive integer IDs. The module checks their installed addon, page and zone, metadata, site connection, actual row, category access and Core view link. The duplicate check follows visibility checks. There is no preview exception for authors or staff. Private messages, composite IDs, other types and incompatible custom metadata are refused until their own view policies are reviewed. Administrators should review custom template links before deployment.

The configured destination must be a unique, non-root, non-redirect Conversr forum. Name and numeric configuration are checked against the actual forum table and driver result. Guest access, active individual grants and group grants outside super-admin and super-moderator groups block reporting, including custom staff groups without either flag. No forum permissions are changed. A forum with no explicit grants remains available to super-admins through Core. Review the audience independently before use.

The module runs the post check and repeats the destination, anonymity and target checks before creating a new topic. It deliberately uses the mediated Conversr write path because ordinary reporters should not need access to staff discussions. No existing topic is looked up by title or appended to. Each accepted submission starts a separate topic pending durable identity work. These are request-time checks, not a lock against a concurrent permission or content change.

### Private results

The same CLI probe now loads Core's reporting privilege and forum anonymity helpers and both real content metadata hooks. PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed lint and 431 cases (1,724 executions). The matrix retains the original 195 cases and adds 232 form and submission combinations for guests and members plus four late refusals. These include a forum becoming public, post validation failure, content withdrawal and anonymity revocation. Access decisions, row reads, URL construction, CAPTCHA, posting and database effects use controlled fixtures. A first fixture run accidentally enabled Points. Restricting it to the intended dependencies corrected the harness. The final unprivileged worker removed its private files.

## Outstanding review

- Verify native session, CSRF, CAPTCHA, staff notification recipients, forum permissions and cache behavior on a private installed CMS. Review additional content integrations individually.
- Separate durable reporter identity from visible anonymity. Decide guest and counting policy before replacing the session key. Preserve older rows without assigning guessed identities. Define reset and re-report behavior.
- Bind new discussions to verified content type and ID. Keep legacy topics separate when the only evidence is a matching title.
- Review the configured threshold, rate limits, competing submissions and partial writes across site and forum connections. MyISAM cannot rely on transaction rollback. Use metadata connection and key contracts, including composite IDs. Verify validation hooks, cache invalidation, staff audit and notification side effects.
- Reconcile historical #203 fixture expectations with the new contract before installed acceptance. Do not run submissions on shared data.
