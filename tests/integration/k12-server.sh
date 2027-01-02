#!/usr/bin/env bash
set -euo pipefail
umask 077
work="$1"
root="$(pwd)"
listen="$work/php.sock"
target="unix:$listen"
if [[ "${K12_TEST_TCP:-0}" == 1 ]]; then
  listen="127.0.0.1:19085"
  target="$listen"
fi
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=localhost -addext subjectAltName=IP:127.0.0.1 -keyout "$work/key" -out "$work/cert" 2>/dev/null
cat > "$work/fpm.conf" <<EOF
[global]
error_log = $work/fpm.log
pid = $work/fpm.pid
[web]
listen = $listen
pm = static
pm.max_children = 3
clear_env = yes
catch_workers_output = yes
php_admin_flag[display_errors] = off
php_admin_flag[log_errors] = on
php_admin_value[error_log] = $work/php-error.log
EOF
export KUYUMCU_DB_PORT="${KUYUMCU_DB_PORT:-3306}"
for key in KUYUMCU_DB_PREFIX KUYUMCU_DB_HOST KUYUMCU_DB_PORT KUYUMCU_WAREHOUSE_READER_USER KUYUMCU_WAREHOUSE_READER_PASSWORD KUYUMCU_HTTP_USER KUYUMCU_HTTP_PASSWORD \
  KUYUMCU_HTTP_AUTH_USER KUYUMCU_HTTP_AUTH_PASSWORD KUYUMCU_BUYER_SUPPORT_USER KUYUMCU_BUYER_SUPPORT_PASSWORD \
  KUYUMCU_BUYER_SUPPORT_IDENTITY_USER KUYUMCU_BUYER_SUPPORT_IDENTITY_PASSWORD KUYUMCU_SUPPORT_ENCRYPTION_KEY_HEX \
  KUYUMCU_SUPPORT_KEY_REF_HEX KUYUMCU_SUPPORT_KEY_PROVIDER KUYUMCU_SUPPORT_ALLOW_LOCAL_TEST KUYUMCU_SUPPORT_RETENTION_DAYS KUYUMCU_SUPPORT_GOVERNANCE_USER KUYUMCU_SUPPORT_GOVERNANCE_PASSWORD \
  KUYUMCU_SUPPORT_GOVERNANCE_IDENTITY_USER KUYUMCU_SUPPORT_GOVERNANCE_IDENTITY_PASSWORD KUYUMCU_SUPPORT_TRANSCRIPT_READER_USER KUYUMCU_SUPPORT_TRANSCRIPT_READER_PASSWORD \
  KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_USER KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_PASSWORD KUYUMCU_PRODUCT_SERVICE_USER KUYUMCU_PRODUCT_SERVICE_PASSWORD KUYUMCU_PRODUCT_MEDIA_IDENTITY_USER KUYUMCU_PRODUCT_MEDIA_IDENTITY_PASSWORD KUYUMCU_PRODUCT_MEDIA_WRITER_USER KUYUMCU_PRODUCT_MEDIA_WRITER_PASSWORD KUYUMCU_PUBLIC_VARIANT_READER_USER KUYUMCU_PUBLIC_VARIANT_READER_PASSWORD KUYUMCU_PRIVATE_MEDIA_ROOT KUYUMCU_HTTP_DIAGNOSTICS KUYUMCU_SUPPORT_KMS_KEY_ID AWS_REGION AWS_ACCESS_KEY_ID AWS_SECRET_ACCESS_KEY AWS_SESSION_TOKEN KUYUMCU_SUPPORT_KMS_ENDPOINT KUYUMCU_MFA_KEY_HEX KUYUMCU_DUMMY_HASH KUYUMCU_ADMIN_RP; do
  printf 'env[%s] = $%s\n' "$key" "$key" >> "$work/fpm.conf"
done
sed "s#unix:/run/php/kuyumcu.sock#$target#; s#/etc/nginx/fastcgi_params#${K12_FASTCGI_PARAMS:-/etc/nginx/fastcgi_params}#" deploy/nginx-k12.conf > "$work/routes"
if [[ "${KUYUMCU_HTTP_DIAGNOSTICS:-0}" == 1 ]]; then
  params="${K12_FASTCGI_PARAMS:-/etc/nginx/fastcgi_params}"
  echo "K14 FastCGI parameter definitions:"
  grep -nE 'HTTP_X_DEVICE_TIMESTAMP|HTTP_X_BRANCH_ID|HTTP_X_ASSET_KIND|HTTP_IDEMPOTENCY_KEY' "$params" "$work/routes" || true
fi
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
        # Test-only visibility into values Nginx parsed before FastCGI.
        add_header X-K14-Test-Timestamp \$http_x_device_timestamp always;
        add_header X-K14-Test-Branch \$http_x_branch_id always;
        add_header X-K14-Test-Asset \$http_x_asset_kind always;
        include $work/routes;
    }
}
EOF
"${K12_FPM_BIN:-/usr/sbin/php-fpm8.5}" -y "$work/fpm.conf" -D
"${K12_NGINX_BIN:-/usr/sbin/nginx}" -p "$work/" -c "$work/nginx.conf" -e "$work/error.log"
