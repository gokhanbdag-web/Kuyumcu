#!/usr/bin/env bash
set -euo pipefail
umask 077
work="$1"
root="$(pwd)"
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=localhost -addext subjectAltName=IP:127.0.0.1 -keyout "$work/key" -out "$work/cert" 2>/dev/null
cat > "$work/fpm.conf" <<EOF
[global]
error_log = $work/fpm.log
pid = $work/fpm.pid
[web]
listen = $work/php.sock
pm = static
pm.max_children = 3
clear_env = yes
php_admin_flag[display_errors] = off
EOF
for key in KUYUMCU_DB_PREFIX KUYUMCU_DB_HOST KUYUMCU_WAREHOUSE_READER_USER KUYUMCU_WAREHOUSE_READER_PASSWORD KUYUMCU_HTTP_USER KUYUMCU_HTTP_PASSWORD; do
  printf 'env[%s] = $%s\n' "$key" "$key" >> "$work/fpm.conf"
done
sed "s#/run/php/kuyumcu.sock#$work/php.sock#" deploy/nginx-k12.conf > "$work/routes"
cat > "$work/nginx.conf" <<EOF
error_log $work/error.log;
pid $work/nginx.pid;
events {}
http {
    access_log off;
    client_body_temp_path $work/body;
    proxy_temp_path $work/proxy;
    fastcgi_temp_path $work/fastcgi;
    uwsgi_temp_path $work/uwsgi;
    scgi_temp_path $work/scgi;
    server {
        listen 127.0.0.1:18443 ssl;
        listen 127.0.0.1:18080;
        ssl_certificate $work/cert;
        ssl_certificate_key $work/key;
        root $root;
        include $work/routes;
    }
}
EOF
/usr/sbin/php-fpm8.5 -y "$work/fpm.conf" -D
/usr/sbin/nginx -p "$work/" -c "$work/nginx.conf" -e "$work/error.log"
