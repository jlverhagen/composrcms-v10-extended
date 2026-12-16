# Install Profile Generator #166, browser acceptance

December 15, 2026 Central. One authorized download from the closed shared test installation. This transport check is separate from the 2,240 counted replay requests.

The installed minimodule matched the original stock file. An off-web-root backup was compared byte for byte. Only adminzone/pages/minimodules_custom/installprofile_generator.php was replaced, preserving ownership and mode. The replacement matched the [reviewed generator](php-w15-profile-safe-109.md) from Core 6eb49396 and passed PHP 8.2 through 8.5 syntax checks.

| File | SHA-256 |
| --- | --- |
| Original | da61ea5df91132c6e69f2c8690972b62aaeabd4f2d081c2ccfb7741fbee5070b |
| Installed | 82331acfa57800e6a5ab1e5dfa4055cc9607edde7e888c70f51f65d3003cfabd |

The authenticated review omitted the forum preference and listed no news block. Chrome completed the download of mycustomprofile.tar. The corresponding Admin Zone POST returned HTTP 200 with 3,584 bytes. The closed-site notice was visible before the test and after a fresh page load. No shared import or Wizard application took place.

The browser exposed the saved path only. The downloaded file itself was not inspected or hashed. The four isolated limited responses for the same empty selection each measured 3,584 bytes. Their two extracted members matched across PHP versions and contained neither an option setter nor a news selection. Equal size alone cannot establish identical contents. [Wizard completion](php-w15-profile-wizard-109.md) used synthetic populated archives on separate installations.

Browser delivery completes #166. Hub alpha.109 still contains the old generator. Preserve the local override until a reviewed Hub update includes the fix.
