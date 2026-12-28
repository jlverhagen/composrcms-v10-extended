#!/usr/bin/env bash
# Run only in the prepared private network namespace, as the checkout owner.
set -euo pipefail
cd "$(dirname "$0")"
base=$(realpath ../../../..)
socket=$(dirname "$base")/db.sock
category=$1
seed=$2
run_php() {
    "$php" -d mysqli.default_socket="$socket" -d sendmail_path=/bin/false \
        -d disable_functions=mail -d allow_url_fopen=0 installed.php --ack-disposable "$@"
}
reject() {
    if run_php "$@" > /dev/null 2>&1; then
        echo "Unexpected acceptance" >&2
        exit 1
    fi
}
preview() {
    run_php "$category" "$1" "$2" | python3.11 -I -c 'import json,sys;print(json.load(sys.stdin)["page"]["run"])'
}
check() {
    run_php "$category" "$1" "$2" "$3" | python3.11 -I -c '
import json,sys
r=json.load(sys.stdin)
if (r["created"], r["verified"], r["run"]) != (int(sys.argv[1]), int(sys.argv[2]), sys.argv[3]):
    raise SystemExit(str(r))
' "$4" "$5" "$3"
}
for php in php82 php83 php84 php85; do
    "$php" -l installed.php
    key="$seed-$php"
    reject "$category" "$key" -1
    reject "$category" "$key" 1001
    reject "$category" "$key" 1 stale
    reject 0 "$key" 1
    zero=$(preview "$key" 0)
    test "$(run_php "$category" "$key" 0 "$zero")" = 'Zero target'
    for target in 1 2; do
        run=$(preview "$key" "$target")
        reject "$category" "$key-changed" "$target" "$run"
        check "$key" "$target" "$run" "$target" "$target"
        check "$key" "$target" "$run" 0 "$target"
    done
    echo "$php PASS"
done
run=$(preview "$seed" 51)
for n in {4..48..4}; do
    check "$seed" 51 "$run" 4 "$n"
done
check "$seed" 51 "$run" 3 51
check "$seed" 51 "$run" 0 51
echo "Batch resume PASS"
