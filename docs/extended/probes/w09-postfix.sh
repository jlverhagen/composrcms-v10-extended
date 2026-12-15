#!/bin/bash
# Run only via unshare -mn --propagation private under a private root-owned workspace.
set -euo pipefail
umask 077
test "$(readlink /proc/self/ns/mnt)" != "$(readlink /proc/1/ns/mnt)"
test "$(readlink /proc/self/ns/net)" != "$(readlink /proc/1/ns/net)"
test "$(findmnt -n -o PROPAGATION -T /var/spool/postfix)" = private
test "$(findmnt -n -o PROPAGATION -T /etc/postfix)" = private
test "$(readlink -f /sbin/sendmail)" = /usr/sbin/sendmail.postfix
ip link set lo up
base=$PWD
mkdir spool conf
chmod 755 spool conf
install -d -m 0730 -o postfix -g postdrop spool/maildrop
install -d -m 0710 -o postfix -g postdrop spool/public
printf '%s\n' 'inet_protocols = ipv4' 'myhostname = fresh.invalid' 'mydomain = fresh.invalid' 'queue_directory = /var/spool/postfix' 'default_transport = error' 'relay_transport = error' 'local_transport = error' >conf/main.cf
touch conf/master.cf
chmod 644 conf/*.cf
mount --bind "$base/spool" /var/spool/postfix
mount --bind "$base/conf" /etc/postfix
test "$base/spool" -ef /var/spool/postfix
test "$base/conf" -ef /etc/postfix
test "$(postconf -h queue_directory)" = /var/spool/postfix
test ! -e /var/spool/postfix/public/pickup
cd /
for phase in compose retry; do
    runuser -u composr -- /usr/sbin/sendmail.postfix -i -f sender@fresh.invalid recipient@fresh.invalid <"$base/$phase.eml"
done
cd "$base"
files=(spool/maildrop/*)
test "${#files[@]}" = 2
for file in "${files[@]}";do
    postcat -e "$file" >"$(basename "$file").envelope"
    postcat -bh "$file" >"$(basename "$file").message"
done
echo "Postfix accepted two isolated maildrop files"
