#!/usr/bin/env bash
# Setup server Presensiku di Ubuntu 22.04/24.04 (Azure VM).
# Pemakaian (di server):  sudo bash setup-server.sh <domain>
#   contoh:               sudo bash setup-server.sh presensiku.southeastasia.cloudapp.azure.com
# Paket aplikasi harus sudah di-upload ke ~/presensiku.tar.gz (dibuat oleh deploy/buat-paket.sh).
set -euo pipefail

DOMAIN="${1:?Isi domain, contoh: sudo bash setup-server.sh presensiku.southeastasia.cloudapp.azure.com}"
USER_APP="${SUDO_USER:-azureuser}"
PAKET="/home/${USER_APP}/presensiku.tar.gz"
DIR="/var/www/presensiku"
PHP="8.4"

[ "$(id -u)" -eq 0 ] || { echo "Jalankan dengan sudo."; exit 1; }
[ -f "$PAKET" ] || { echo "Paket $PAKET belum ada. Upload dulu."; exit 1; }

langkah() { echo; echo "==> $*"; }

langkah "Zona waktu Asia/Jakarta"
timedatectl set-timezone Asia/Jakarta

langkah "Swap 2 GB (kalau belum ada)"
if ! swapon --show | grep -q .; then
  fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  grep -q '/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

langkah "Paket sistem"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y software-properties-common curl unzip git ufw fail2ban nginx mysql-server certbot python3-certbot-nginx
if ! apt-cache policy "php${PHP}-fpm" | grep -q Candidate: || apt-cache policy "php${PHP}-fpm" | grep -q 'Candidate: (none)'; then
  add-apt-repository -y ppa:ondrej/php
  apt-get update -y
fi
apt-get install -y "php${PHP}-fpm" "php${PHP}-cli" "php${PHP}-mysql" "php${PHP}-mbstring" "php${PHP}-xml" \
  "php${PHP}-curl" "php${PHP}-zip" "php${PHP}-gd" "php${PHP}-bcmath" "php${PHP}-intl"
if ! command -v composer >/dev/null; then
  curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

langkah "MySQL hemat memori"
cat > /etc/mysql/mysql.conf.d/presensiku.cnf <<'EOF'
[mysqld]
bind-address = 127.0.0.1
innodb_buffer_pool_size = 128M
max_connections = 50
performance_schema = OFF
EOF
systemctl restart mysql

langkah "Database dan user khusus aplikasi"
DB_PASS_FILE=/root/presensiku-db.txt
if [ ! -f "$DB_PASS_FILE" ]; then
  openssl rand -base64 24 | tr -d '/+=' | cut -c1-24 > "$DB_PASS_FILE"
  chmod 600 "$DB_PASS_FILE"
fi
DB_PASS="$(cat "$DB_PASS_FILE")"
mysql <<EOF
CREATE DATABASE IF NOT EXISTS presensiku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'presensiku'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER 'presensiku'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON presensiku.* TO 'presensiku'@'localhost';
FLUSH PRIVILEGES;
EOF

langkah "Kode aplikasi"
mkdir -p "$DIR"
tar -xzf "$PAKET" -C "$DIR"
chown -R "${USER_APP}:www-data" "$DIR"
cd "$DIR"
sudo -u "$USER_APP" composer install --no-dev --optimize-autoloader --no-interaction

if [ ! -f .env ]; then
  cp .env.example .env
  ubah() { if grep -q "^$1=" .env; then sed -i "s|^$1=.*|$1=$2|" .env; else echo "$1=$2" >> .env; fi; }
  ubah APP_ENV production
  ubah APP_DEBUG false
  ubah APP_URL "https://${DOMAIN}"
  ubah LOG_LEVEL warning
  ubah DB_HOST 127.0.0.1
  ubah DB_DATABASE presensiku
  ubah DB_USERNAME presensiku
  ubah DB_PASSWORD "${DB_PASS}"
  ubah SESSION_ENCRYPT true
  ubah SESSION_SECURE_COOKIE true
  chown "${USER_APP}:www-data" .env
  chmod 640 .env
  sudo -u "$USER_APP" php artisan key:generate --force
fi

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize

langkah "Nginx + pembatasan request"
cat > /etc/nginx/conf.d/presensiku-batas.conf <<'EOF'
# Batas request per IP. Login hanya dihitung untuk POST.
map $request_method $pk_kunci_login { POST $binary_remote_addr; default ""; }
limit_req_zone $binary_remote_addr zone=pk_umum:10m rate=15r/s;
limit_req_zone $pk_kunci_login zone=pk_login:10m rate=10r/m;
limit_conn_zone $binary_remote_addr zone=pk_koneksi:10m;
limit_req_status 429;
limit_conn_status 429;
EOF

cat > /etc/nginx/sites-available/presensiku <<EOF
server {
    listen 80;
    listen [::]:80;
    server_name ${DOMAIN};
    root ${DIR}/public;
    index index.php;

    server_tokens off;
    client_max_body_size 4m;
    client_body_timeout 15s;
    client_header_timeout 15s;
    keepalive_timeout 30s;
    limit_conn pk_koneksi 30;

    location = /login {
        limit_req zone=pk_login burst=5 nodelay;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$document_root/index.php;
        fastcgi_param SCRIPT_NAME /index.php;
        fastcgi_pass unix:/run/php/php${PHP}-fpm.sock;
    }

    location / {
        limit_req zone=pk_umum burst=40 nodelay;
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        limit_req zone=pk_umum burst=40 nodelay;
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php${PHP}-fpm.sock;
    }

    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    location ~ /\.(?!well-known) { deny all; }
}
EOF
ln -sf /etc/nginx/sites-available/presensiku /etc/nginx/sites-enabled/presensiku
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

langkah "UFW (SSH, HTTP, HTTPS)"
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable

langkah "Fail2ban"
cat > /etc/fail2ban/filter.d/presensiku-login.conf <<'EOF'
[Definition]
failregex = LOGIN_GAGAL ip=<HOST>
ignoreregex =
EOF
touch "${DIR}/storage/logs/keamanan.log"
chown www-data:www-data "${DIR}/storage/logs/keamanan.log"
cat > /etc/fail2ban/jail.d/presensiku.local <<EOF
[DEFAULT]
bantime  = 1h
findtime = 10m
ignoreip = 127.0.0.1/8 ::1

[sshd]
enabled  = true
maxretry = 5

# Salah password login aplikasi berkali-kali
[presensiku-login]
enabled  = true
port     = http,https
filter   = presensiku-login
logpath  = ${DIR}/storage/logs/keamanan.log
backend  = polling
maxretry = 10

# IP yang terus-menerus kena batas request Nginx (bot / DoS ringan)
[nginx-limit-req]
enabled  = true
port     = http,https
logpath  = /var/log/nginx/error.log
backend  = polling
maxretry = 20
findtime = 1m
bantime  = 30m
EOF
systemctl enable --now fail2ban
systemctl restart fail2ban

langkah "HTTPS (Let's Encrypt)"
certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos --register-unsafely-without-email --redirect || \
  echo "!! Sertifikat gagal. Cek port 80/443 di Azure NSG dan DNS label, lalu ulangi: sudo certbot --nginx -d $DOMAIN --redirect"

echo
echo "Selesai. Buka https://${DOMAIN}"
echo "Buat akun admin:  cd ${DIR} && sudo -u www-data php artisan presensiku:buat-admin"
echo "Status fail2ban:  sudo fail2ban-client status"
