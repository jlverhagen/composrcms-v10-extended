set -euC
cd "$(dirname "$0")"
p=$(cat phase)
case "$p" in compose|banned|queue|fail|retry|idle|disabled) ;; *) exit 75;; esac
echo "$p" >>attempts
cat >"$p.eml"
test "$p" != fail
