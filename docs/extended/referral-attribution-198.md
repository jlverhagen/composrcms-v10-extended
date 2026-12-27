# Referral attribution and cookie lifecycle (#198)

Draft referrals 10.04 introduces a site-owned origin row keyed by recipient ID. Install the database update with the matching addon code. Payment reviews still default to review only. No automatic adjustments.

## Signup and later actions

- Keep the Core invitation gate. Consume an invitation only after a new member is created. Re-registering an existing member cannot replace an origin or run a second signup award.
- A single unused invitation takes priority over a suggestion. Used or competing invitations cannot be replaced by typing another name. Ambiguity prevents attribution. Core may still consume an available invitation for admission.
- Without an invitation, the visible signup field may name a unique member by username or email. A link can suggest a name or decimal member ID for display. A hidden field, URL alone or old cookie does not establish attribution. A name is self-reported, not proof of a real-world relationship.
- Reject self IDs, guest IDs, missing accounts, equal email addresses and ambiguous recipient ownership. Recheck both parties on later awards. A pending, unconfirmed or permanently banned account cannot trigger a reward. Validation alone does not replay a skipped signup award. Multiple independently registered accounts owned by one person cannot be detected reliably by these checks.
- Keep existing balances. For new signups, store the original IDs, join times and a lookup key for the invitation. The key is derived from the inviter ID and normalized email. Treat it as personal data. The site report resolves the stored recipient on the forum connection, so changing or reusing an email cannot move that link.
- For pre-update accounts, require consistent qualification evidence naming a single referrer and dates compatible with both accounts. An address-only invitation cannot start a new award. New installs do not manufacture historical credits from taken invitations. No automatic historical reconstruction or deletion.
- Site and forum writes can span databases. Interrupted signup may need manual review. Do not infer a missing origin from the current address or replay historical awards.

## Cookies

The old startup hook stored the URL parameter using Core's persistent cookie defaults. An administrator setting and a working cookie jar do not record an individual opt-in. This draft stops writing and reading referral values, including when an existing configuration says referrer_cookies=1. When the old referrer cookie is present, the startup hook removes it from the request and sends an expiry at the configured Core domain and path while headers are available. Other scopes are not cleared. Links may still appear in navigation, access logs and browser history. No cross-visit attribution or consent interface is introduced.

Before restoring persistent tracking, define an explicit optional choice, duration, withdrawal and clearing behavior. Review the signup confirmation and historical attribution policy before integration.

## Verification

Run the CLI probe in docs/extended/probes/referrals-report-198.php with PDO SQLite. Private installed checks use separate MariaDB/MyISAM fixtures, synthetic signups, direct CMS handlers, rendered fields and guest HTTP headers. They do not exercise live mail, a payment gateway or a complete interactive signup.
