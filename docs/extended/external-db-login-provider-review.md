# External Database Login - production review

[Core #151](https://github.com/jlverhagen/composrcms-v10-extended/issues/151) remains open. Retain `external_db_login` as a customization sample. Leave it unconfigured until a specific provider has been reviewed. This proposal changes no login behavior or catalogue selection.

## What the existing evidence covers

The [configured PHP and browser checks](php-w15-external-configured-109.md) used a disposable MariaDB provider. Direct sign-in worked on PHP 8.2–8.5. Chrome on PHP 8.2 retained the local login after the provider settings were removed, then completed normal logout. Removing provider configuration alone should therefore not be treated as ending existing local logins. The [earlier bridge checks](php-w15-provider-2026-12-14.md) used a simulated response.

The direct hook already declines absent usernames and ambiguous matches. Its sample password comparison assumes a plaintext-compatible field. The local synchronization example uses changeable profile attributes, and the example ASP.NET bridge does not define a deployment-specific trust agreement. No real provider or affected deployment was established by these checks.

## Proposed provider requirements

| Decision | Required behavior before production use |
| --- | --- |
| Account identity | Bind a provider identifier and its stable, non-reassigned subject to one local member. Treat usernames and email addresses as editable attributes. Require an explicit, verified link for existing accounts. Defer ambiguous matches to an administrator without changing either account. |
| Password verification | Prefer provider-managed sign-in. If direct verification is required, document the supported hash format and use its maintained verifier. Reject plaintext-compatible storage. Keep external passwords and their hashes out of local profile synchronization and logs. |
| Remote sign-in | Keep the sample bridge disabled. For a supported identity provider, use an established integration library with a configured issuer and audience. Require valid, current provider assertions. Unavailable or unverified providers must not create a local login or change a profile. |
| Profile updates | Specify which fields the provider owns and how changes are confirmed. Preserve local permissions, group membership and recovery settings. Make first sign-in, renames and repeat synchronization predictable. |
| Account lifecycle | Document disabled-account handling, logout, revocation, provider outages and recovery. Define when an existing local login ends and how operators retain independent local administration. |

For OpenID Connect, use the issuer and subject together as described in [OpenID Connect Core §5.7](https://openid.net/specs/openid-connect-core-1_0.html#ClaimStability). See also the [OWASP Password Storage Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html).

## Evidence needed to close the production review

1. Identify the target provider and supported sign-in modes. Document the provider's guarantees and agree on the account-linking and revocation rules.
2. With synthetic accounts in a private environment, verify first and repeat sign-in, name and email changes, duplicate names, inactive accounts, normal logout, provider downtime and recovery. Check that unrelated local members and permissions stay unchanged.
3. Record PHP 8.2–8.5 compatibility, ordinary browser acceptance, migration and rollback results. Retain only sanitized outcomes. List any untested provider behavior explicitly.

Until a provider is selected, keep the compatibility result in [#152](https://github.com/jlverhagen/composrcms-v10-extended/issues/152) separate from production approval.
