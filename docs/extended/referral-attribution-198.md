# Referral attribution and cookie lifecycle (#198)

Draft referrals 10.04 introduces a site-owned origin row keyed by recipient ID. Install the database update with the matching addon code. Payment reviews still default to review only. No automatic adjustments.

## Signup and later actions

- Keep the Core invitation gate. Consume an invitation only after a new member is created. Re-registering an existing member cannot replace an origin or run a second signup award.
- A single unused invitation takes priority over a suggestion. Used or competing invitations cannot be replaced by typing another name. Ambiguity prevents attribution. Core may still consume an available invitation for admission.
- Without an invitation, the visible signup field may name a unique member by username or email. A link can suggest a name or decimal member ID for display. A hidden field, URL alone or old cookie does not establish attribution. A name is self-reported, not proof of a real-world relationship.
- Reject self IDs, guest IDs, missing accounts, equal email addresses and ambiguous recipient ownership. Recheck both parties on later awards. A pending, unconfirmed or permanently banned account cannot trigger a reward. Only signups recorded as pending in 10.05 can qualify later. Multiple independently registered accounts owned by one person cannot be detected reliably by these checks.
- Keep existing balances. For new signups, store the original IDs, join times and a lookup key for the invitation. The key is derived from the inviter ID and normalized email. Treat it as personal data. The site report resolves the stored recipient on the forum connection, so changing or reusing an email cannot move that link.
- For pre-update accounts, require consistent qualification evidence naming a single referrer and dates compatible with both accounts. An address-only invitation cannot start a new award. New installs do not manufacture historical credits from taken invitations. No automatic historical reconstruction or deletion.
- Site and forum writes can span databases. Interrupted signup may need manual review. Do not infer a missing origin from the current address or replay historical awards.

## Delayed signup qualification in 10.05

Apply the referrals database update together with the matching Core changes. For a new eligible signup, referral_pending_joins records the member, original sender, invitation key, outstanding requirements and fingerprints of the eligible signup schemes. Both email confirmation and staff approval must succeed when both are required. An outstanding email confirmation survives staff approval at the same address. When a full approval changes the join time, the origin follows only the matching transition.

Each successful action clears its own requirement after checking the account and attribution. Recheck both parties before awarding. Newly added or changed schemes cannot qualify retroactively. Existing event claims protect against duplicate awards. No historical backfill or change to refund defaults.

## Cookies

The old startup hook stored the URL parameter using Core's persistent cookie defaults. An administrator setting and a working cookie jar do not record an individual opt-in. This draft stops writing and reading referral values, including when an existing configuration says referrer_cookies=1. When the old referrer cookie is present, the startup hook removes it from the request and sends an expiry at the configured Core domain and path while headers are available. Other scopes are not cleared. Links may still appear in navigation, access logs and browser history. No cross-visit attribution or consent interface is introduced.

Before restoring persistent tracking, define an explicit optional choice, duration, withdrawal and clearing behavior. Review the signup confirmation and historical attribution policy before integration.

## Verification

Run the CLI probe in docs/extended/probes/referrals-report-198.php with PDO SQLite. The private alpha.44 MariaDB/MyISAM run at 6faaae6a9101e32bee0d8cb8664664f2a61c6d74 passed 253 checks per PHP version from 8.2 through 8.5. Installed cases covered immediate signup, either requirement alone, both orders, changed address, permanent ban, repeated signals and three competing workers.

For interactive acceptance on PHP 8.5, require both approvals and register two synthetic accounts through the visible referral field. Confirm the first by email before quick staff approval. Approve the second through the full edit before confirming by email. Check for zero credits after the first step, then one credit, one completed event and no pending row after the second. Reopen both confirmation links and verify unchanged totals. Both sequences passed in Chrome. Staff actions used authenticated handler requests. Confirmation links came from private fixtures. External mail delivery and live payments were outside this run.
