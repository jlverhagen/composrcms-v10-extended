# Historical source notices for transliteration (#223)

These are separate notices for the integration, adapted class and tables.
They describe the files in this checkout. They do not select a new licence
or establish a unique import commit.

| Component | Historical evidence |
| --- | --- |
| CMS registry, startup and wrapper | Their CPAL 1.0 headers and existing ocProducts and Tapatalk credits remain in place. |
| Behat Transliterator | [v1.2.0 package licence](https://github.com/Behat/Transliterator/blob/826ce7e9c2a6664c0d1f381cbb38b1fb80a7ee2c/LICENSE) and composer.json identify Artistic 1.0. |
| Adapted class | The [same release's class](https://github.com/Behat/Transliterator/blob/826ce7e9c2a6664c0d1f381cbb38b1fb80a7ee2c/src/Behat/Transliterator/Transliterator.php) carries the LGPL notice also present in our class. Keep both notices. Its header names Doctrine 1.2.3, Konsta Vesterinen, Jonathan H. Wage and the UTF-8 work credited to Henri Sivonen. |
| Doctrine | [1.2.3 Inflector](https://github.com/doctrine/doctrine1/blob/728e66920992f8c3f06bb4e1a6bca70907325d5c/lib/Doctrine/Inflector.php) has an LGPL header and the release includes [LGPL 2.1](https://github.com/doctrine/doctrine1/blob/728e66920992f8c3f06bb4e1a6bca70907325d5c/LICENSE). The local class does not specify an LGPL version. Doctrine's seemsUtf8 and unaccent are absent locally. Do not attribute all retained methods directly to Doctrine. |
| Mapping tables | [Behat update 8732e22](https://github.com/Behat/Transliterator/commit/8732e225c7a450f9ed657bd158e6487463800867) records the move to [Text::Unidecode 1.27](https://cpan.metacpan.org/authors/id/S/SB/SBURKE/Text-Unidecode-1.27.tar.gz). Copyright 2001, 2014, 2015 Sean M. Burke. The distribution LICENSE explicitly covers the data tables under the same terms as Perl itself. The module also identifies the Perl Artistic licence and disclaims warranty. |

## Identification

On 2026-12-28 we compared Git blob IDs by filename under
`sources_custom/Transliterator/data` and upstream
`src/Behat/Transliterator/data`. All 175 names and bytes match both
v1.2.0 and v1.3.0 and the cited update. Only 158 matched v1.1.0 (180
files) and 139 matched v1.4.0 and v1.5.0 (175 each). The earlier 0.04
reference in the method comment documents the port's ancestry. It is
insufficient to date the banks. The 1.27 archive SHA-256 was
`11876a90f0ce858d31203e80d62900383bb642ed8a470c67539b607f2a772d02`.

The class is a local adaptation, with different entry points, byte
indexing and end-of-input validation. The table matches do not imply
identical code. The original credits and 179 PHP paths remain. No upstream PHP or Perl
was executed in the historical source comparison.

## Distribution review for 10.01

The reviewed unsigned source TAR includes all 175 mapping files, the
modified PHP class and the CMS integration. Its 183 registered payloads
include the following files in sources_custom/Transliterator.

- NOTICE.txt identifies the modifications, dates, authors, data origin
  and upstream sources. The adapted class also records the UTF-8 change.
- ARTISTIC.txt carries the Behat package licence.
- LGPL-2.1.txt carries the historical Doctrine distribution text. This
  preserves that reference without assigning a new version to the local
  class or asserting a single licence across unrelated routines.
- CPAL-1.0.txt contains the CMS licence and attribution exhibits. The
  addon does not replace the CMS-wide text/EN/licence.txt or change
  existing interface attribution.

The Hub audit compared every archived file to the reviewed checkout.
The CMS installer independently verified the registered bytes through
upgrade, removal and reinstall. For the tested Core snapshot the TAR
SHA-256 was eba0ba53099e8cb868cc0b96e4cc3e695e66c48d751d0991772b110da00f0aba.
Rebuilding with another source timestamp can change this digest.

Keep the complete source and notices together in mirrors and exports.
Preserve the original copyright, warranty and attribution information.
A package-level Artistic label alone would omit the class notice and
the integration terms. The evidence resolves what is bundled and where
the texts came from. It cannot establish the exact grant for every
historical contribution or provide legal clearance for relicensing.
