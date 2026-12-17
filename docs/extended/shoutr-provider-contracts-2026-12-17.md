# Shoutr #204 - forum provider compatibility

December 17, 2026. Run [the CLI probe](probes/shoutr-providers.php) from a Core checkout with each target PHP binary. It loads the actual Core forum drivers, chat access checks, history selection and private-tag handling. It supplies in-memory member rows, group and lookup query results, a non-admin viewer, a category permission switch and minimal rendering helpers. It has no external database, authentication, network or write dependency.

## Results

| PHP | Baseline drivers with diagnostics | Patched drivers passing | Assertions |
| --- | ---: | ---: | ---: |
| 8.2.36 | 6 | 16 | 519 |
| 8.3.37 | 6 | 16 | 519 |
| 8.4.28 | 6 | 16 | 519 |
| 8.5.13 | 6 | 16 | 519 |

The baseline was [746757ff](https://github.com/jlverhagen/composrcms-v10-extended/commit/746757ff6639f00ae111d7ab5cf6ce948998591a). The strict error handler captures suppressed diagnostics too. These are fixture results, not reports of visible production errors.

- AEF and phpBB 2 read the first group from an empty result. The existing fallback groups remain -1 and 1 respectively. The tests cover unrelated allow lists and explicit denial of those fallback groups.
- MyBB passed a null secondary list to explode. It now treats that as an empty list while retaining the primary group.
- IPB 1, 2 and 3 passed a missing author's null name to the shared entity decoder. The decoder now normalizes null to the same empty string explicitly. The forum base class maps an empty username back to a missing author. Normal entity decoding also passed.

Fifteen member-backed drivers exercised matching recipient names, public and private messages, system feedback, missing authors, group and member lists and category denial. The no-forum adapter only checked its guest, local administrator and fallback names. The separate bounded-history replay passed on all four versions.

## Legacy SMF and #280

With different login and display names, the SMF driver displays realName and resolves a recipient by memberName. The fixture's recipient saw public rows 1 and 3 but not row 2 addressed to the display name. The login name resolved to the intended member. Track this with [stable recipient identity #280](https://github.com/jlverhagen/composrcms-v10-extended/issues/280). No matching rules or stored messages were changed. Avoid inferring ownership from an ambiguous display name.

These fixtures do not establish live third-party schema compatibility, collation, authentication or cookie handling. See the [native CNS browser replay](shoutr-browser-session-2026-12-17.md) for browser coverage. The PHP fixes belong to Core. An addon-only update cannot deliver them.
