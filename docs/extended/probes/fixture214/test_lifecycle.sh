#!/usr/bin/env bash
# Private disposable instance only. The journal is never edited by this test.
set -euo pipefail
cd "$(dirname "$0")"
socket="$(realpath ../../../../..)/db.sock"
probe=installed.php
category=$1
seed=$2
invoke() {
    "$php" -d mysqli.default_socket="$socket" -d sendmail_path=/bin/false \
        -d disable_functions=mail -d allow_url_fopen=0 "$probe" --ack-disposable "$category" "$key" 2 "$@"
}
property() {
    python3.11 -I -c 'import json, sys
obj = json.load(sys.stdin)
for key in sys.argv[1:]:
    obj = obj[key]
print(obj)' "$@"
}
refuse() {
    if invoke "$@" >/dev/null 2>&1; then
        echo "Unexpected acceptance" >&2
        exit 1
    fi
}
for php in php82 php83 php84 php85; do
    "$php" -l lifecycle.php
    key="$seed-$php"
    run=$(invoke | property page run)
    refuse --cleanup 0
    test "$(invoke "$run" | property created)" = 2
    test "$(invoke "$run" | property created)" = 0
    refuse --cleanup 2
    refuse --recover 0
    first=$(invoke --cleanup 0 | property confirm)
    second=$(invoke --cleanup 1 | property confirm)
    refuse --cleanup 0 "$run"
    refuse --cleanup 0 "$second"
    refuse --cleanup 1 "$first"
    test "$(invoke --cleanup 1 "$second" | property applied)" = True
    refuse --cleanup 1 "$second"
    refuse --cleanup 0 "$first"
    refuse "$run"
    new=$(invoke --cleanup 0 | property confirm)
    test "$(invoke --cleanup 0 "$new" | property applied)" = True
    refuse --cleanup 0
    echo "$php lifecycle PASS"
done

# Inject exits only into temporary sibling copies so the production probe
# has no fault switches. Preserve the real private journal between processes.
scratch=$(mktemp -d ../fixture214-test.XXXXXX)
cleanup_test_code() {
    rm -f -- "$scratch/installed.php" "$scratch/lifecycle.php" "$scratch/plan.py"
    rmdir -- "$scratch"
}
trap cleanup_test_code EXIT
cp plan.py "$scratch/"
sed "/fixture_append(.*'complete' =>/i\\            exit(41);" installed.php > "$scratch/installed.php"
sed '/DELETE FROM cms_.*WHERE/a\                exit(42);' lifecycle.php > "$scratch/lifecycle.php"
key="$seed-window"
php=php82
run=$(invoke | property page run)
status=0
probe="$scratch/installed.php"
invoke "$run" || status=$?
test "$status" = 3
probe=installed.php
php=php83
refuse "$run"
test "$(invoke --recover 0 | property action)" = complete
token=$(invoke --recover 0 | property confirm)
test "$(invoke --recover 0 "$token" | property applied)" = True
refuse --recover 0 "$token"
php=php84
test "$(invoke "$run" | property created)" = 1
token=$(invoke --cleanup 0 | property confirm)
probe="$scratch/installed.php"
status=0
invoke --cleanup 0 "$token" || status=$?
test "$status" = 42
probe=installed.php
php=php85
test "$(invoke --recover 0 | property action)" = resume-removal
token=$(invoke --recover 0 | property confirm)
test "$(invoke --recover 0 "$token" | property applied)" = True
token=$(invoke --cleanup 1 | property confirm)
test "$(invoke --cleanup 1 "$token" | property applied)" = True
echo "Interrupted create and cleanup PASS"
