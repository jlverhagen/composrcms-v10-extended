# Transifex replacement, first checkpoint (#220)

This operator tool compares one manually staged translation with an offline Core
copy. Keep the six legacy files excluded from publication. Do not run the old
integration. No CMS bootstrap, credentials, provider requests or writes are
needed. The mapping is an operator assertion. A matching hash does not establish
provider ownership or permission to import.

Use a trusted, quiescent POSIX checkout and a separate private staging directory
(mode 0700), both outside the web root. Use canonical absolute paths. Run as the
unprivileged owner with no other writers. The tool checks paths and permissions
during inspection and does not lock files. Stage only a UTF-8 [strings] INI
(mode 0600) at STAGE/ORG/PROJECT/RESOURCE/LOCALE.ini. For example, with
/private/stage/example/demo/messages/es_ES.ini and a stock galleries.ini run

```
php -n docs/extended/tools/transifex-preview.php preview /private/core /private/stage example demo messages es_ES ES galleries
```

Use ASCII slugs, a non-EN uppercase CMS language and a lowercase file stem.
The English stock file is required. Custom English keys take precedence.
Target custom strings take precedence over stock translations. Metadata is
read separately in local files and refused in staged input. The restricted
format accepts # comment lines, LF or CRLF and one key=value per line.
Literal escapes and additional equals signs are retained. Inputs are limited
to 1 MiB per file and 10,000 entries per section. Invalid inputs exit 1 with
no partial JSON.

Review the JSON key groups privately. Lowercase global settings are reserved.
Blank, missing, preserved, unchanged and conflicting values remain untouched.
Parameter checks compare numbered references including plural markers with
multiplicity, allowing reordering. Candidate means a proposed new string only.
There is no markup validation or approval implied. The preview ID covers the
mapping, file digests including absent files, and groups. No apply mode exists.

Run the probe with Python 3 and an absolute PHP binary path. Supply the optional
checkout path to compare a synthetic entry against every stock English INI.

```
python3 docs/extended/probes/transifex-220-preview.py /usr/bin/php /private/core
```

Remaining work includes Comcode and language round trips, validation of rich
strings, separately authorized provider fixtures, bounded transport and retries,
explicit approval tied to fresh inputs, deterministic output and atomic
installation with recovery. No provider or installed-site acceptance is claimed.
