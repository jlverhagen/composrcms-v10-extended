# Client interoperability and lost confirmation responses

This private #72 check uses only the three fixed [member fixtures](member-import.md) and Auto mark read. No client library is a runtime CMS dependency. Keep the pilot out of the catalogue and distribution.

## Reproduce

Use a fresh working directory outside the CMS. Set LAB to the absolute spreadsheet72 source directory. Use openpyxl, XlsxWriter and a headless copy of LibreOffice Calc with the soffice command. The generator uses an isolated Calc profile. The verified versions were openpyxl 3.1.5, XlsxWriter 3.3.5 and LibreOfficeDev 26.8.0.0.alpha0. The development build is not evidence of Excel or stable LibreOffice acceptance.

```sh
python3 "$LAB/client_fixtures.py"
php "$LAB/clients.php"
python3 "$LAB/client_fixtures.py" pilot-85.xlsx
```

Use the output filename for the chosen PHP interpreter in the last command. In another clean working directory per PHP version, copy in inline.xlsx, shared.xlsx, calc.xlsx and back.xlsx. Run clients.php again and run custom_properties.php. The latter requires Calc output with an empty custom-properties part. The tests create new files and refuse to overwrite existing outputs.

- inline.xlsx uses openpyxl inline text. shared.xlsx uses XlsxWriter shared strings. Both have numeric IDs and preference values.
- calc.xlsx is shared.xlsx opened and saved by Calc. Calc adds an empty docProps/custom.xml part. The original reader rejected it. The pilot now requires the expected content type, one package relationship and an empty Properties root in the custom-properties namespace. Nonempty content, missing parts, wrong type and wrong relationship remain unsupported. No custom values are imported.
- back.xlsx starts with the PHP writer's text cells. Both openpyxl modes must preserve the exact strings. Calc then opens and resaves the workbook, and the PHP reader must recover all four rows in order.

## Admin Zone

Using the [private adapter](admin-import.md) with the four workbooks in its working directory, run client_cases.verify on each PHP pool. It resets only disposable fixtures. Confirm every preview before applying one row at a time. The adapter deliberately discards the returned HTML at each step. Open history independently and verify the expected plan, confirmed count, flags and event counts before and after replay. The first two stale submissions must stop and the final replay must remain complete.

Discarding a returned page tests recovery after a missing result at the application level. A browser disconnect requires a separate check. On a private loopback origin with normal Core sign-in, drop the first successful apply response after FPM completes. Open history with GET instead of reloading the POST. Review the acknowledged row and complete only the remaining changes. Expect exactly three intents and three acknowledgements, flags 101 and no pending work. Avoid saving session material in evidence. This does not establish transactional recovery from a database crash.
