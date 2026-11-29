#!/usr/bin/env bash
#
# Stigmacult server provisioning for a fresh Ubuntu 24.04 VPS (Hetzner CX22 / CPX21).
# Run as root. Safe to run again: every step checks what is already there.
#
#   bash provision.sh staging.stigmacult.com [admin@email-for-letsencrypt]
#
# What it sets up: deploy user, firewall, fail2ban, automatic security updates,
# 2 GB swap, nginx, PHP 8.3 FPM (own pool running as "deploy"), Composer,
# Node 22 LTS, MySQL with a database and user, Supervisor queue worker,
# Laravel scheduler cron, and a Let's Encrypt certificate when DNS is ready.
#
set -euo pipefail

DOMAIN="${1:-}"
CERT_EMAIL="${2:-}"
APP_DIR="/var/www/stigmacult"
DEPLOY_USER="deploy"
DB_NAME="stigmacult"
DB_USER="stigmacult"
DB_FILE="/root/stigmacult-db.txt"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if [[ -z "$DOMAIN" ]]; then
    echo "Usage: bash provision.sh <domain> [letsencrypt-email]" >&2
    exit 1
fi
if [[ $EUID -ne 0 ]]; then
    echo "Run as root." >&2
    exit 1
fi

export DEBIAN_FRONTEND=noninteractive
# cloud-init runs without HOME, and Composer refuses to start without it.
export HOME="${HOME:-/root}"
log() { printf '\n\033[1;36m==> %s\033[0m\n' "$*"; }

log "Base packages"
apt-get update -y
apt-get upgrade -y
apt-get install -y software-properties-common curl git unzip zip ca-certificates gnupg \
    ufw fail2ban unattended-upgrades supervisor nginx certbot python3-certbot-nginx \
    mysql-server acl

log "Automatic security updates"
dpkg-reconfigure -f noninteractive unattended-upgrades
cat > /etc/apt/apt.conf.d/20auto-upgrades <<'EOF'
APT::Periodic::Update-Package-Lists "1";
APT::Periodic::Unattended-Upgrade "1";
EOF

log "Swap (2 GB)"
if ! swapon --show | grep -q '/swapfile'; then
    if [[ ! -f /swapfile ]]; then
        fallocate -l 2G /swapfile
        chmod 600 /swapfile
        mkswap /swapfile
    fi
    swapon /swapfile
    grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
    sysctl -w vm.swappiness=10 >/dev/null
    grep -q '^vm.swappiness' /etc/sysctl.conf || echo 'vm.swappiness=10' >> /etc/sysctl.conf
fi

log "Firewall (22, 80, 443)"
ufw allow OpenSSH >/dev/null
ufw allow 'Nginx Full' >/dev/null
ufw --force enable

log "fail2ban (sshd)"
cat > /etc/fail2ban/jail.d/sshd.local <<'EOF'
[sshd]
enabled = true
maxretry = 5
bantime = 1h
EOF
systemctl enable --now fail2ban
systemctl restart fail2ban

log "Deploy user"
if ! id "$DEPLOY_USER" >/dev/null 2>&1; then
    adduser --disabled-password --gecos "" "$DEPLOY_USER"
fi
install -d -m 700 -o "$DEPLOY_USER" -g "$DEPLOY_USER" "/home/$DEPLOY_USER/.ssh"
touch "/home/$DEPLOY_USER/.ssh/authorized_keys"
chown "$DEPLOY_USER:$DEPLOY_USER" "/home/$DEPLOY_USER/.ssh/authorized_keys"
chmod 600 "/home/$DEPLOY_USER/.ssh/authorized_keys"
# The deploy user may only reload PHP and restart the queue worker, nothing else as root.
cat > /etc/sudoers.d/stigmacult-deploy <<EOF
$DEPLOY_USER ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.3-fpm, /usr/bin/supervisorctl restart stigmacult-queue\:*
EOF
chmod 440 /etc/sudoers.d/stigmacult-deploy
visudo -cf /etc/sudoers.d/stigmacult-deploy >/dev/null

log "PHP 8.3"
apt-get install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-sqlite3 php8.3-gd php8.3-intl \
    php8.3-zip php8.3-mbstring php8.3-xml php8.3-curl php8.3-bcmath php8.3-opcache
# Own FPM pool running as the deploy user, so releases and storage need no group juggling.
cat > /etc/php/8.3/fpm/pool.d/stigmacult.conf <<EOF
[stigmacult]
user = $DEPLOY_USER
group = $DEPLOY_USER
listen = /run/php/stigmacult.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660
pm = dynamic
pm.max_children = 12
pm.start_servers = 3
pm.min_spare_servers = 2
pm.max_spare_servers = 5
pm.max_requests = 500
php_admin_value[upload_max_filesize] = 16M
php_admin_value[post_max_size] = 80M
php_admin_value[memory_limit] = 256M
php_admin_value[max_execution_time] = 60
php_admin_value[expose_php] = Off
EOF
cat > /etc/php/8.3/fpm/conf.d/90-stigmacult.ini <<'EOF'
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
realpath_cache_size=4096K
realpath_cache_ttl=600
EOF
systemctl enable php8.3-fpm
systemctl restart php8.3-fpm

log "Composer"
if ! command -v composer >/dev/null 2>&1; then
    EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    ACTUAL="$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"
    if [[ "$EXPECTED" != "$ACTUAL" ]]; then
        echo "Composer installer checksum mismatch" >&2
        exit 1
    fi
    php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer --quiet
    rm -f /tmp/composer-setup.php
fi

log "Node 22 LTS"
if ! command -v node >/dev/null 2>&1 || [[ "$(node -v | cut -d. -f1)" != "v22" ]]; then
    install -d -m 755 /etc/apt/keyrings
    curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key \
        | gpg --dearmor --yes -o /etc/apt/keyrings/nodesource.gpg
    echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_22.x nodistro main" \
        > /etc/apt/sources.list.d/nodesource.list
    apt-get update -y
    apt-get install -y nodejs
fi

log "MySQL database"
systemctl enable --now mysql
if [[ -f "$DB_FILE" ]]; then
    DB_PASS="$(grep '^DB_PASSWORD=' "$DB_FILE" | cut -d= -f2-)"
    NEW_DB_PASS=0
else
    DB_PASS="$(openssl rand -base64 30 | tr -dc 'A-Za-z0-9' | head -c 32)"
    NEW_DB_PASS=1
    umask 077
    cat > "$DB_FILE" <<EOF
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=$DB_NAME
DB_USERNAME=$DB_USER
DB_PASSWORD=$DB_PASS
EOF
    umask 022
fi
mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
GRANT PROCESS ON *.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL

log "App directories"
install -d -o "$DEPLOY_USER" -g "$DEPLOY_USER" "$APP_DIR" "$APP_DIR/releases" "$APP_DIR/shared"
for dir in app/public app/private app/backups framework/cache/data framework/sessions framework/views logs; do
    install -d -o "$DEPLOY_USER" -g "$DEPLOY_USER" "$APP_DIR/shared/storage/$dir"
done
if [[ ! -f "$APP_DIR/shared/.env" ]]; then
    # Starting .env. APP_KEY and the remaining values are filled in by the first deploy / by hand.
    cat > "$APP_DIR/shared/.env" <<EOF
APP_NAME=Stigmacult
APP_ENV=staging
APP_KEY=
APP_DEBUG=false
APP_URL=https://$DOMAIN
APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=pt_BR

LOG_CHANNEL=daily
LOG_LEVEL=warning

$(cat "$DB_FILE")

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=public

MAIL_MAILER=log
MAIL_LOG_CHANNEL=mail
MAIL_FROM_ADDRESS="nao-responder@stigmacult.com"
MAIL_FROM_NAME="\${APP_NAME}"

STRIPE_KEY=
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=

ADMIN_EMAIL=
ADMIN_PASSWORD=
EOF
    chown "$DEPLOY_USER:$DEPLOY_USER" "$APP_DIR/shared/.env"
    chmod 600 "$APP_DIR/shared/.env"
fi
install -m 755 -o "$DEPLOY_USER" -g "$DEPLOY_USER" "$SCRIPT_DIR/deploy.sh" "$APP_DIR/deploy.sh"

log "Nginx"
sed "s/DOMAIN/$DOMAIN/g" "$SCRIPT_DIR/nginx.conf" > /etc/nginx/sites-available/stigmacult
ln -sfn /etc/nginx/sites-available/stigmacult /etc/nginx/sites-enabled/stigmacult
rm -f /etc/nginx/sites-enabled/default
# Until the first deploy, serve a placeholder so nginx -t passes and certbot can verify.
if [[ ! -e "$APP_DIR/current" ]]; then
    install -d -o "$DEPLOY_USER" -g "$DEPLOY_USER" "$APP_DIR/releases/placeholder/public"
    echo '<!doctype html><title>Stigmacult</title><p>Em breve.</p>' > "$APP_DIR/releases/placeholder/public/index.html"
    chown -R "$DEPLOY_USER:$DEPLOY_USER" "$APP_DIR/releases/placeholder"
    ln -sfn "$APP_DIR/releases/placeholder" "$APP_DIR/current"
fi
nginx -t
systemctl enable nginx
systemctl reload nginx

log "Queue worker (Supervisor)"
install -m 644 "$SCRIPT_DIR/supervisor-queue.conf" /etc/supervisor/conf.d/stigmacult-queue.conf
systemctl enable --now supervisor
supervisorctl reread
supervisorctl update

log "Scheduler cron"
CRON_LINE="* * * * * cd $APP_DIR/current && php artisan schedule:run >> /dev/null 2>&1"
( crontab -u "$DEPLOY_USER" -l 2>/dev/null | grep -v 'artisan schedule:run' || true; echo "$CRON_LINE" ) \
    | crontab -u "$DEPLOY_USER" -

log "HTTPS certificate"
SERVER_IP="$(curl -fsS4 https://api.ipify.org || true)"
DNS_IP="$(getent ahostsv4 "$DOMAIN" | awk 'NR==1 {print $1}' || true)"
if [[ -n "$SERVER_IP" && "$SERVER_IP" == "$DNS_IP" ]]; then
    if [[ -n "$CERT_EMAIL" ]]; then
        CERT_CONTACT=(-m "$CERT_EMAIL")
    else
        CERT_CONTACT=(--register-unsafely-without-email)
    fi
    certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos "${CERT_CONTACT[@]}" --redirect
else
    echo "Skipped: DNS for $DOMAIN points to '${DNS_IP:-nothing}', this server is '${SERVER_IP:-unknown}'."
    echo "When the A record is live, run:"
    echo "  certbot --nginx -d $DOMAIN --agree-tos -m you@example.com --redirect"
fi

log "Done"
echo "App dir:        $APP_DIR"
echo "Shared .env:    $APP_DIR/shared/.env (edit MAIL_*, STRIPE_*, ADMIN_* here)"
echo "DB credentials: $DB_FILE (root only)"
if [[ "$NEW_DB_PASS" == "1" ]]; then
    echo "A new database password was generated and written to $DB_FILE and the shared .env."
fi
echo "Next: add the CI public key to /home/$DEPLOY_USER/.ssh/authorized_keys and run the first deploy."
