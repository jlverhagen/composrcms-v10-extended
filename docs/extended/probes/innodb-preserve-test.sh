#!/usr/bin/env bash
# Use only on a dedicated private MariaDB test server. Leaves two small
# synthetic schemas and a private journal for inspection.
set -euo pipefail
umask 077
socket=${1:?pass a private MariaDB socket}
tool=$(dirname "$0")/innodb-offline.php
sql() { mariadb --no-defaults --socket="$socket" -uroot -NB "$@"; }
[[ "$(sql -e 'SELECT @@skip_networking')" == 1 ]]
state=$(mktemp -d /tmp/guard63.XXXXXXXX)
base=guard63_${state##*.}
target=${base}_rehearsal
echo "Synthetic schemas $base and $target, state $state"
for db in "$base" "$target"; do
    sql -e "CREATE DATABASE \`$db\`"
    sql "$db" <<'SQL'
CREATE TABLE c_db_meta (m_table varchar(32) PRIMARY KEY) ENGINE=MyISAM;
INSERT INTO c_db_meta VALUES ('config'),('values');
CREATE TABLE c_db_meta_indices (id int PRIMARY KEY) ENGINE=MyISAM;
CREATE TABLE c_config (c_name varchar(32) PRIMARY KEY, c_set int, c_value varchar(32)) ENGINE=MyISAM;
INSERT INTO c_config VALUES ('site_closed',1,'1');
CREATE TABLE c_values (the_name varchar(32) PRIMARY KEY, the_value varchar(32), date_and_time int) ENGINE=MyISAM;
CREATE TABLE c_external (id int PRIMARY KEY) ENGINE=MyISAM;
INSERT INTO c_external VALUES (1);
SQL
done
run() { CMS63_USER=root CMS63_PASSWORD='' php "$tool" "$1" "$socket" "$base" c_ "$state" "${@:2}"; }
reject() {
    local expected=$1 result
    shift
    if result=$(run "$@" 2>&1) || [[ "$result" != *"$expected"* ]]; then
        echo "Expected refusal: $expected, got $result" >&2
        exit 1
    fi
    echo "$result"
}
list=$state/preserve.tsv
reject Unregistered plan 0
printf 'c_external\taddon\nc_config\taddon\n' >"$list"
reject Unregistered plan 0
printf 'c_external\taddon\nc_external\taddon\n' >"$list"
reject Duplicate plan 0
printf 'c_external\taddon\n' >"$list"
token=$(run plan 0 | tail -1)
printf 'c_external\tchanged\n' >"$list"
reject 'Plan or source changed' apply 1 "$token"
printf 'c_external\taddon\n' >"$list"
sql "$target" -e 'ALTER TABLE c_external ENGINE=InnoDB'
reject 'Engine mismatch' apply 1 "$token"
sql "$target" -e 'ALTER TABLE c_external ENGINE=MyISAM; INSERT INTO c_external VALUES (2)'
reject 'Definition or data mismatch' apply 1 "$token"
[[ ! -e "$state/progress.jsonl" ]]
sql "$target" -e 'DELETE FROM c_external WHERE id=2'
run apply 1 "$token"
[[ $(sql "$target" -e 'SELECT COUNT(*) FROM c_values') == 0 ]]
run apply 3 "$token"
run apply 4 "$token"
[[ $(sql "$target" -e "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='MyISAM'") == c_external ]]
[[ $(sql "$target" -e "SELECT the_value FROM c_values WHERE the_name='innodb'") == 1 ]]
echo 'Preservation checks passed'
