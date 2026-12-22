# External Database Login - private reference provider

Core [#151](https://github.com/jlverhagen/composrcms-v10-extended/issues/151) covers direct sign-in with the supplied PHP/MariaDB contract. OpenID Connect is separate in [#309](https://github.com/jlverhagen/composrcms-v10-extended/issues/309). This is a reference integration for a private installation. Adopting it on another provider requires an identity, recovery and migration review.

## Upgrade decision

The nine-file addon replaces the legacy direct password comparison and ASP.NET session example. It does not read the old field mapping settings. Existing redirected join, login and recovery pages retain their optional URL settings. Review these separately before rollout. Keep an independent local administrator and test access before changing any provider settings. Review local recovery and password change flows for your deployment. Do not update a configured legacy installation until its operator has approved a migration. No existing account is linked automatically. Previous evidence for the original eight-file release is [archived here](php-w15-external-configured-109.md).

## Provisioning

1. Use a disposable Conversr installation with PHP 8.2–8.5, PDO MySQL and Argon2id support. Use a dedicated MariaDB schema reached through a local Unix socket. Apply [identity.sql](reference/identity.sql) once with an operator account. One schema serves one CMS instance.
2. Restrict the runtime database principal to SELECT on `identities` and SELECT and INSERT on `member_links`. Keep provider administration and fixture creation separate. [provider.php](reference/provider.php) is a CLI-only fixture writer for a disposable schema named `identity151`. Its create method accepts synthetic profile data and a locally generated test password, hashes the password and returns a new subject. Use edit and changePassword to exercise lifecycle changes. Never reuse a subject.
3. Install the addon including the new `cns_auth/extdb.php` hook. Set `$SITE_INFO['external_db_reference']` in private site configuration only. It is an array with the keys below. Do not commit credentials, database dumps or generated account data.

| Key | Meaning |
| --- | --- |
| socket | Absolute local MariaDB Unix socket path |
| database | Dedicated schema name |
| user, password | Restricted runtime connection settings |
| issuer | Stable provider name, 1–64 ASCII letters, digits, underscores, dots or hyphens |

A typical provider-side fixture can be created with the CLI writer inside a private test application. Use a PDO setup connection to the isolated identity151 schema. The site itself uses the restricted connection described above.

```php
require 'docs/extended/reference/provider.php';
$provider = new ReferenceIdentityProvider($fixtureDb);
$password = bin2hex(random_bytes(24));
$subject = $provider->create('ExampleMember', 'example@example.invalid', $password, '2000-02-29');
// Supply $password only to the in-process test client. Discard it after the test.
```

With no reference configuration there is no import or external sign-in. Existing native members continue to use their own authentication method. Provider usernames use 3–40 ASCII letters, digits, dots, underscores or hyphens, beginning with a letter, and must pass Conversr name validation. Use unique verified email addresses. The site’s username/email sign-in preference determines the lookup field.

## Identity lifecycle

- The provider validates a single active, verified record with PHP password verification. The provider retains its Argon2id verifier. Neither the supplied password nor its verifier is copied to the CMS. The CMS creates a separate random placeholder with the `extdb` scheme.
- The first accepted import creates a member with normal group defaults, local validation policy and optional date of birth. The issuer and subject bind to that member ID and join time. Both first and returning interactive sign-ins pass through native Conversr checks. A missing or changed binding fails closed. Name or email conflicts require operator review.
- On a subsequent verified sign-in the provider owns username and verified email. Date of birth is imported only at creation. Group membership, local password material and recovery code are outside synchronization. Email changes may affect recovery, so require provider-side proof of the new email before setting verified.
- Cookie-based external authentication and passive profile synchronization are disabled. Use normal interactive sign-in. Existing CMS sessions follow the local lifecycle. Disabling the provider or an identity stops new provider logins. For immediate revocation, end existing sessions through local administration as well.
- A lost connection between CMS account creation and link insertion can leave an unlinked account. No cross-database transaction is assumed. Stop imports, reconcile the two records from verified backups and review the account before retrying. Never infer a link from a reused name or address.
- For rollback, disable the opt-in and restore the matched CMS database, addon files and provider bindings from the same pre-change checkpoint. Keep the new authentication hook available while any member still uses `extdb`. Configuration restoration alone is suitable for a temporary outage, not a schema downgrade.

## Acceptance

Run `php docs/extended/probes/external-db-login-isolated.php ROOT` for the offline contract, replacing ROOT with the absolute source or extracted package directory. Keep the fixture provider separate from the distributed package.

For installed checks use a loopback-only disposable copy with its own socket, CMS database, test schema and generated accounts. Verify first and returning native sign-in, email lookup, a leap-day birth date, verified rename, password rotation, disablement, pending verification, missing configuration, unavailable schema and restoration. Confirm distinct members stay distinct through profile conflicts. Test unique names and email, issuer changes and unchanged link counts. Through ordinary HTTP forms verify the signed-in member on a separate page, submit logout, and verify guest state. Repeat the cycle with the same synthetic identity. Discard the isolated databases and raw responses after retaining sanitized results.
