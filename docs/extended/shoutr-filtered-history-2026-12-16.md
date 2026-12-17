# Shoutr #204 - bounded history after filtering

The [earlier replay](shoutr-author-history-2026-12-16.md) showed an empty max-2 block despite four visible messages. Recipient identity across renames is tracked separately in [#280](https://github.com/jlverhagen/composrcms-v10-extended/issues/280).

## Behavior

Both the native shoutbox and Shoutr on updated Core request three times the display count on the first read. If Core filters out too many rows, they can read three more pages of 50. Each page starts strictly before the oldest raw timestamp and ID from the preceding page, even if every row was hidden. The same CMS filters run for each page. Older pages are prepended in chronological order. Live polling does not opt into this cursor.

The display count is clamped to 0–500. A zero count skips the new history query. The ceiling limits the initial read to 1,500 rows and total work to 1,650 rows per block. A sufficiently long stretch of hidden messages can still leave a short block. The display-specific filters for system feedback can also reduce the result. On older Core, Shoutr uses a single window of at least 50 rows for positive counts because that provider cannot page without repeating rows. No storage or chat settings changed.

## Verification

Run `php docs/extended/probes/shoutr-history.php` to exercise the Core filter with a simulated row source, including equal timestamps, a partial final page, the cutoff and zero count. The separate isolated Shoutr probe covers the fallback and large max inputs.

On PHP 8.2–8.5, the Hub audit passed 182 cases and 3,028 assertions per runtime. The four candidate archives matched. Eight private alpha.33 restores started from the earlier alpha.114 upgrade fixtures. Four received the updated addon block alone and four received both updated Core renderers and the block.

- Seven hidden rows. All eight returned the two newest visible messages exactly once in order. No private marker for the other recipient appeared.
- 107 hidden rows. Both updated renderers returned the same two messages on every runtime.
- 157 hidden rows. Both stopped at the 156-row budget for max 2. The wider max-20 view still returned the visible tail.
- The eight sites returned to closed state. No remaining worker sockets, PID files or nonempty PHP diagnostic logs were found.

These are audit-branch changes for a future consolidated release. The signed alpha.114 package and the shared CMS are unchanged.
