# File upgrade closure and preview (#9)

This Core candidate includes [Health Check #161](health-check-161.md). Its only runtime delta from 28098d5d is in sources/upgrade.php. No schema, addon payload or scheduler changes are required.

## What changed

The authenticated File upgrade form already carried the package URL through login and offered closure on an open site. The old post-write check read the option cache. On a disposable PHP 8.2 site a BEFORE UPDATE trigger held site_closed at 0, yet the immediate extractor replaced data/upgrader2.php and created both staging files.

The form, checked submission and post-write guard now consult the stored flag. If closure fails, extraction stops. Leaving the checkbox unchecked still permits an open upgrade. Preview skips the addon registration rename and closes the archive reader without unlinking any existing .new.tar. Normal temporary package and registry processing still occurs.

## Private acceptance

Run [the CGI regression probe](probes/upgrade-9.py) only on a new, unserved /tmp/upgrade9.* clone of the disposable #193 fixture. Use a private mode-0700 directory with site and db copies, a socket-only MariaDB at private.sock, and the candidate sources/upgrade.php installed. Run python3.11 probe9.py verify as the fixture owner inside a network namespace with no external connectivity. It replaces the fixture password and URL, changes closure settings, installs a temporary trigger and writes synthetic package files. Use baseline only on a separate throwaway pre-fix copy. It intentionally leaves extraction evidence.

PHP CGI 8.2, 8.3, 8.4 and 8.5 each passed the following cases with a local synthetic CMS archive.

- Blocked closure displayed the failure message, with no immediate replacement, staging files or extraction iframe.
- Checked preview left the site open and preserved the old addon registration, archive and pending archive while reporting the planned rename and packing.
- Unchecked extraction left the site open.
- Checked extraction closed the site before the iframe and kept it closed through the second stage.
- Closed preview and closed extraction kept the site closed.

Both form states preserved the prefilled URL through authentication, including its query parameters. Only the open form displayed the warning and checkbox. These checks cover direct filesystem CGI extraction. FTP, browser interaction and full signed release acceptance remain outside this fixture.

## Release gate

Test the signed consolidated package on a private restore. The first upgrade starts with the previously installed upgrader, so also exercise the new form and repeat extraction from the candidate itself. Verify integrity and logs before any separately approved shared installation. Keep the shared site closed and NuSearch paused.
