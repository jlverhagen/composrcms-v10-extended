# Group Avatars acceptance (#206)

December 18, 2026 Central. Core 9e2dfef551569ee3d617507f1753b2b50215825a continues the [visibility tests](group-avatars-visibility-206.md) and [deferred card and page-cache tests](group-avatars-deferred-206.md). Deploy the Core member_tooltip access check with or before the addon.

## Directory behavior

Use the decimal group ID for multilingual pages and links that must survive a rename. A translated name must match exactly one group in the active language. Ambiguous names receive the same response as missing groups. Decimal fractions and scientific notation are names. Digit-only names require the corresponding ID. Date and username ties now use member ID. The existing 200-entry maximum stays in place. There is no new paging API.

The directory requires view_profiles and access to the members page. Hidden groups additionally require group membership or see_hidden_groups. A visible club remains visible. The query includes primary and approved secondary memberships, excluding implicit-only matches. The default member box omits the avatar in this snippet.

Local images and HTTP and HTTPS avatars remain supported. The browser may block mixed content. External images can disclose a visitor's IP address to their hosts even with lazy loading and no referrer. Rows with control characters, backslashes, network paths, non-web schemes, user information in remote URLs or missing hosts are skipped. Skipped rows can reduce the displayed count. Names are escaped and remain ordinary profile links. Touch interaction suppresses synthetic hover requests. Detached links and superseded requests cannot display a late reply.

## Results

The [CLI probe](probes/show-group-avatars-isolated.php) passed 288 cases and 3,075 assertions per PHP version, including duplicate translated names, hidden groups, malformed avatar values, permission checks, sorting and limits. Four local Hub builder outputs had identical SHA-256 `d771107741cb7b23a09ed7e6586b4699fcfb65533d75fdc80032d5f3557f9607`.

The [private fixture](probes/avatars-206-installed.php) and [FastCGI driver](probes/avatars-206-installed.py) installed each local TAR, compared its files, and exercised 205 synthetic members. The measurement covers one guest block render per copy with a requested limit of 500. All returned 200 entries. It excludes separately requested tooltips and does not estimate sustained traffic.

| PHP-FPM | Requests passed | Directory time |
|---|---:|---:|
| 8.2.36 | 16 | 13.11 ms |
| 8.3.37 | 16 | 14.43 ms |
| 8.4.28 | 16 | 14.33 ms |
| 8.5.13 | 16 | 13.81 ms |

Across separate allow, deny and allow requests, the full index.php Comcode page showed two member links, zero and two again. Both member IDs returned their matching cards through data/snippet.php when allowed and empty bodies when denied. Hidden groups, name and ID agreement and HTTP/HTTPS markup passed. The private guest needed separate members-page access as well as the profile privilege. The initial missing helper and guest setup pilots are excluded. CMS logs were header-only, FPM logs empty and the private database processes shut down cleanly.

Chrome used the PHP 8.5 page via a loopback-only bridge. The bridge rewrote the fixture origin, served local assets, delayed live snippet replies by 350 ms and supplied only the two fixture IDs to the dispatcher. After resolving dynamically compiled scripts and styles, five successful live snippet requests covered hover, keyboard focus, Escape, blur, departure and switching targets. The second member's card contained the correct name and group. The [Node event test](probes/avatars-206-client.cjs) covered touch suppression, late replies, removal and dismissal. No physical touchscreen, actual remote image host, authenticated browser session or additional language pack was used. Duplicate names were tested through a database adapter.

## Reproduction and release follow-up

Run the CLI probe with the Core root argument and the client probe with Node. Use only fresh network-isolated copies with private MariaDB and FPM sockets, disabled scheduler and mail, and the fixture guards. The fixture opens its disposable site and adjusts synthetic guest permissions. Never copy it to a shared site. Build out82 through out85 with the Hub TAR builder. Run the Python driver with the copy directory, two-digit PHP version and Core directory. The optional loopback argument serves the successful copy on 127.0.0.1 port 18884 for at most ten minutes. A stop206last file in the working directory stops it earlier.

Keep #206 open for signed catalogue acceptance. The current alpha.117 catalogue predates this candidate. At the next consolidated release, verify signatures and the published digest, compare both installed files, then repeat the page/dispatcher and browser checks with the released Core and addon. No release or shared-site change in this pass.
