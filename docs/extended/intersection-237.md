# Usergroup Intersection baseline for #237

December 30, 2026. Integrated Core 34e63b24. This is a developer example.
The stock target is group 11. The member must have all three conventional
memberships 5, 7 and 8 through a primary group or approved secondary rows.
Implicit grants from other hooks are not prerequisites. Recheck local edits
and the meaning of these IDs before installing. Never replace a customized
hook with the stock ID list without reviewing it.

## Private diagnostic

Run probes/intersection-native-237.php only through the guarded #235 CLI
bootstrap outside the private web root. Use a dedicated intersection237.flag,
the synthetic Field235 target with its test privilege and a nonmatching
member 6. The bootstrap checks the private database paths, disables mail,
network functions and notifications, and defines PRIVATE_FIELD_MATCH_235.
Use a fresh process for each case. Group changes call native functions and
can write synthetic audit entries. The membership, join history and changed
definition or probation rows use connection-local temporary tables.

The output columns are direct other-member lookup (also verified against
the roster), self lookup, effective Core membership, forum driver membership,
test privilege and presence of the probation group. DONE reports completion
of observations only. It does not mean the decisions were correct.

| Observation | Other and roster | Self | Core | Driver | Privilege | Probation group |
| --- | --- | --- | --- | --- | --- | --- |
| Valid prerequisites | Yes | Yes | Yes | Yes | Yes | No |
| Same request after leaving group 8 | No | Yes | Yes | Yes | Yes | No |
| Pending group 8 | No | No | No | No | No | No |
| Same request after approval | Yes | No | No | No | No | No |
| Active probation | Yes | No | No | No | No | Yes |
| Expired probation | Yes | Yes | Yes | Yes | Yes | No |
| Missing group 8 with stale assignment | Yes | Yes | Yes | Yes | Yes | No |

All five scenarios produced identical results on PHP 8.2 through 8.5 using
the retained closed MariaDB fixture. The original SQLite suite ran 1,764
cases and 3,880 assertions over 20 invocations. These include observations
of invalid SQL for empty prerequisites and an unconditional self match.
They are baseline evidence only. The prior #235 overlap check and #370
cross-source count issue remain separate.

Core applies probation before calling implicit hooks when a probation group
is configured. The SQL path independently tests stored memberships. The
native approval and removal calls do not clear all warm member decisions.
The existing Field Match invalidation helper is conditional on that hook's
request state. Intersection must work independently of Field Match.
