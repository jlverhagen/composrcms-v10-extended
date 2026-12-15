# W15 installed points and profile comments

December 14, 2026 Central. All 120 FastCGI requests returned 200 on twelve private copies of the stopped W16 Core alpha.31 upgrades. Each row ran independently on PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. The drivers checked the pinned Hub alpha.109 manifest at 120fdeff, TAR digests and installed file contents. No new PHP diagnostics, stack traces or stderr. CMS logs contained only the 17-byte header. All databases shut down cleanly.

| Copy suffix | Requests per PHP | Files per PHP | Scope |
| --- | ---: | ---: | --- |
| c | 12 | 19 | Group Points, Idolisr, Mentorr and new learner |
| d | 13 | 19 | Same workflows with a one-off bonus comparison and an eight-day-old learner |
| profile | 5 | 4 | Member Comments form, save and two reads |

## Points

Creating a synthetic member through cns_make_member triggered mentor assignment, a friendship and a private welcome topic. A seven-point system award credited both learner and mentor. A three-point anonymous gift persisted and increased sender usage by three. Two reads confirmed the Idolisr ranking and recent gifts excluded system credit. The group block showed the configured 13 and 17.

A dedicated group held the learner and 100 additional synthetic members created in mass import mode. A private namespaced copy of the verified Group Points cron hook simulated only the day of month. The off-day call made no awards. The first-day call crossed the 100-member boundary and awarded five points to each of 101 members plus the linked mentor. A second first-day call made no duplicate awards. The clock, ledger and watermark used the real runtime. No scheduler or NuSearch run.

Two functional questions remain open. In #159 changing the eligible admin group's one-off value from 13 to zero and back left the uncached total equal to stock and the symbol at zero without credit purchases. In #178 moving only the learner's join time back eight days before the award still produced mentor credit. No change to either rule.

## Member Comments

A fresh profile rendered the lazy tab and form. The private fixture supplied comment fields in process to the installed handler. It created one subscription and one thread containing two posts. Two later reads displayed the saved marker with stable IDs and counts. Browser submission, CSRF handling, delivery and the forum lifecycle in #174 remain outside this check.

## Reproduction and limits

Use only isolated W16 fixture copies with private MariaDB sockets, networking disabled and mail disabled. Keep outputs private. Use the matching PHP fixture as site/check.php and invoke the corresponding Python driver in its own output directory with copy directory, two-digit PHP version, Core checkout and work directory containing signed TARs under signed/. Keep Python assertions enabled.

- For c use [points fixture](probes/points-109-installed.php) and [driver](probes/points-109-installed.py).
- For d apply [the policy test patch](probes/points-109-policy.patch) with `patch --fuzz=0 -p0` in a separate copy of those two files first.
- For profile use [comments fixture](probes/profile-comments-109.php) and [driver](probes/profile-comments-109.py).
- Run [the verifier](probes/verify-points-109.py) with the private workspace root after shutdown. Earlier subset runs and a pilot with an incorrect default group size assumption are excluded from totals.

No shared changes, upgrades or external service calls. Keep #36 open.
