# W15 installed quiz and crossword checks - December 14, 2026 Central

Challengr and Crosswordr passed 32 FastCGI requests on four isolated Core alpha.31 restores using PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each driver checked both signed alpha.109 archive digests against the pinned manifest and compared all 16 installed files with archive bytes after the run.

Each restore handled two installs, one seed request, two quiz views, two submissions and a final verification. The private fixture created an unvalidated single-question test and used the synthetic admin session to exercise the native quiz module. The correct and incorrect answers produced the expected result messages, stored scores of 1 and 0 and matching results on rescoring. Two three-point charges and the passing reward left the starting balance unchanged.

Each of the five requests following setup rendered the Crosswordr miniblock twice. The grid and clues appeared, the cache contained one word and repeated output matched the first grid byte for byte within and across requests.

All responses returned 200. FastCGI stderr was empty, CMS logs retained their initial bytes and all four databases stopped cleanly. No new PHP diagnostics or stack traces appeared. These module and miniblock checks did not exercise browser controls, JavaScript or public routing. The shared site was untouched.

## Reproduction

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix quiz, the [PHP fixture](probes/quiz-109-installed.php) and [driver](probes/quiz-109-installed.py). Use fresh isolated copies only. Run python3.11 probes/verify-points-109.py "$W" quiz on retained results.
