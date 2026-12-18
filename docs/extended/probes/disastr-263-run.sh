set -eu
v=$1
src=$W/copies/fresh-roles-$v-quick-w04-275-current
if test "$v" = 82; then src=$W/copies/fresh-roles-82-quick-w04-275fix; fi
d=$W/copies/disastr263-$v-check-${B##*.}
test ! -e "$src/db.pid" && test ! -S "$src/db.sock" || exit 2
if ! test -d "$d"; then
 mkdir -m700 "$d"
 cp -a "$src/db" "$src/site" "$d/"
 sed -e "s|$src|$d|g" -e 's/^pm.max_children=1$/pm.max_children=4/' "$src/$v.conf" >"$d/$v.conf"
 mv "$d/site/sources/hooks/systems/cron" "$d/disabled"
 mkdir "$d/site/sources/hooks/systems/cron"
 chown composr:composr "$d" "$d/$v.conf" "$d/site/sources/hooks/systems/cron"
fi
test ! -e "$d/db.pid" && test ! -e "$d/$v.pid" && test ! -S "$d/db.sock" || exit 3
test ! -d "$d/site/sources_custom/hooks/systems/cron"
grep -qF "listen=$d/$v.sock" "$d/$v.conf"
grep -qF "mysqli.default_socket]=$d/db.sock" "$d/$v.conf"
grep -qFx 'php_admin_value[sendmail_path]=/bin/false' "$d/$v.conf"
cd "$B"
q=(mariadb --no-defaults --socket="$d/db.sock")
finish(){
 if test -s "$d/$v.pid"; then
  p=$(cat "$d/$v.pid")
  if grep -aq "$d/$v.conf" "/proc/$p/cmdline";then kill -QUIT "$p";fi
 fi
 if [[ $("${q[@]}" -Nse 'select @@datadir') == "$d/db/" ]];then "${q[@]}" -e SHUTDOWN;fi
 wait
}
trap finish EXIT
unshare -n runuser -u composr -- mariadbd --no-defaults --datadir="$d/db" --socket="$d/db.sock" --pid-file="$d/db.pid" --skip-networking >"db$v.log" 2>&1 &
for i in {1..150};do test -S "$d/db.sock" && break; sleep .1;done
test "$("${q[@]}" -Nse 'select @@datadir')" = "$d/db/"
test "$("${q[@]}" -Nse 'select @@skip_networking')" = 1
unshare -n runuser -u composr -- /opt/remi/php$v/root/usr/sbin/php-fpm -F -y "$d/$v.conf" >"run$v.log" 2>&1 &
for i in {1..100};do test -S "$d/$v.sock" && break; sleep .1;done
test -S "$d/$v.sock"
python3.11 -u test.py "$d" "$v" "$C"
