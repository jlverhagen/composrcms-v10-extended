set -euo pipefail
umask 077
n=$1
d="$W/copies/$n"
[[ "$n" =~ ^ftplog-8[2345]-[a-z]$ && -d "$d/site" ]]
test "$(readlink /proc/self/ns/net)" != "$(readlink /proc/1/ns/net)"
ip link set lo up
test "$(ip -o link show | awk -F': ' '{print $2}')" = lo
p="$U/$n"
mkdir "$p"
cd "$p"
openssl rand -hex 24 >fixture.key
install -m400 -o composr fixture.key "$d/fixture.key"
printf 'fixture:%s:%s:%s:Private:%s/site:/bin/false\n' "$(openssl passwd -6 -stdin <fixture.key)" "$(id -u composr)" "$(id -g composr)" "$d" >users
cat >ftp.conf <<EOF
ServerName "W15"
ServerType standalone
DefaultServer on
DefaultAddress 127.0.0.1
SocketBindTight on
Port 2121
UseIPv6 off
UseReverseDNS off
User nobody
Group nobody
AuthOrder mod_auth_file.c
AuthUserFile $p/users
RequireValidShell off
DefaultRoot ~
AllowOverwrite on
WtmpLog off
PidFile $p/server.pid
ScoreboardFile $p/score
SystemLog $p/system.log
TransferLog $p/transfers
EOF
proftpd -t -c "$p/ftp.conf"
proftpd -n -c "$p/ftp.conf" >server.log 2>&1 &
pid=$!
trap 'kill "$pid" 2>/dev/null || true; wait "$pid" || true' EXIT
sleep 1
kill -0 "$pid"
bash "$U/process" "$n"
awk '$9 ~ /\/data_custom\/errorlog.php$/ && $12=="i" && $8==17 && $NF=="c"{k++} END{print "completed log transfers",k+0;exit k!=3}' transfers
