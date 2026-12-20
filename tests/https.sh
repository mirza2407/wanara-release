#!/usr/bin/env bash
# Uji lokal saja. Tidak menerima alamat server eksternal atau state yang sudah ada.
set -euo pipefail
umask 077
[[ "$1" =~ ^[0-9]{4,5}$ && "$2" =~ ^uji-[0-9a-f]{16}$ ]]
port=$1
room=$2
app=$(pwd -P)
work="$HOME/$room"
export WANARA_PROFILE=staging WANARA_ORIGIN="https://127.0.0.1:$port" WANARA_STATE="$work/state" WANARA_RUANG="$room"
export PHP_INI_SCAN_DIR="$app/staging:"
if [[ "$3" == check ]]; then
    php tests/cek.php
    exit
fi
[[ "$3" == start && "$EUID" != 0 ]]
mkdir "$work"
php demo/siapkan.php
read -r gate
read -r email
read -r pw
printf '%s\n' "$email" 'Admin Uji' "$pw" "$pw" | php artisan wanara:admin >/dev/null
unset email pw
printf 'evaluasi:' > "$work/site"
printf '%s\n' "$gate" | openssl passwd -apr1 -stdin >> "$work/site"
unset gate
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=localhost -addext subjectAltName=IP:127.0.0.1 -keyout "$work/key" -out "$work/crt" 2>/dev/null
{
    printf '[global]\nerror_log = %s/fpm.log\n' "$work"
    sed -e '/^user =/d; /^group =/d; /^listen.owner/d; /^listen.group/d' \
        -e "s|/run/php/wanara.sock|$work/fpm.sock|;s|/srv/wanara/private/state|$WANARA_STATE|;s|https://beta.example.test|$WANARA_ORIGIN|" staging/pool.conf
} > "$work/pool"
{
    printf 'pid %s/nginx.pid;\nerror_log stderr crit;\nevents {}\nhttp {\naccess_log off;\n' "$work"
    printf 'types {text/css css; application/javascript js; image/svg+xml svg; font/woff2 woff2; image/png png; application/json json;}\n'
    for part in client_body proxy fastcgi scgi uwsgi; do printf '%s_temp_path %s/%s;\n' "$part" "$work" "$part"; done
    sed -e "s/listen 443/listen 127.0.0.1:$port/;s/beta.example.test/127.0.0.1/" \
        -e "s|/srv/wanara/current|$app|;s|/run/php/wanara.sock|$work/fpm.sock|" \
        -e "s|/etc/wanara/tls/fullchain.pem|$work/crt|;s|/etc/wanara/tls/privkey.pem|$work/key|;s|/etc/wanara/evaluator.htpasswd|$work/site|" staging/nginx.conf
    printf '}\n'
} > "$work/nginx"
fpm=$(command -v php-fpm || command -v php-fpm8.5 || command -v php-fpm8.4)
"$fpm" -t -y "$work/pool"
nginx -t -e stderr -p "$work" -c "$work/nginx"
"$fpm" -F -y "$work/pool" &
worker=$!
trap 'kill -QUIT "$worker" 2>/dev/null || true; if [[ -n "$web" ]]; then kill -QUIT "$web" 2>/dev/null || true; fi; wait || true' EXIT
web=''
for i in {1..100}; do [[ -S "$work/fpm.sock" ]] && break; sleep .1; done
nginx -e stderr -p "$work" -c "$work/nginx" -g 'daemon off;' &
web=$!
read -r stop || true
