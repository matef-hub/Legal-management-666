#!/usr/bin/env bash
# تجهيز التطبيق على جهاز مكتبي (Ubuntu / Debian) للعمل على الشبكة المحلية بدون إنترنت.
# التشغيل: sudo bash scripts/setup-office-pc.sh
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PORT="${PORT:-8000}"

echo "== 1) تثبيت المتطلبات =="
apt-get update
apt-get install -y php-cli php-sqlite3 php-mbstring php-xml php-gd php-curl unzip git sqlite3

if ! command -v composer >/dev/null 2>&1; then
  curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
  php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
  rm -f /tmp/composer-setup.php
fi

cd "$APP_DIR"

echo "== 2) تثبيت حزم PHP =="
composer install --no-dev --optimize-autoloader

echo "== 3) ملف الإعدادات =="
[ -f .env ] || cp .env.example .env
php artisan key:generate --force

echo "== 4) قاعدة البيانات =="
touch database/database.sqlite
php artisan migrate --force

echo "== 5) الصلاحيات والتحسين =="
chown -R www-data:www-data storage bootstrap/cache database 2>/dev/null || true
chmod -R 775 storage bootstrap/cache
php artisan config:cache
php artisan route:cache
php artisan view:cache

IP="$(hostname -I | awk '{print $1}')"
cat <<MSG

تم التجهيز.

الخطوات الباقية:
1) أنشئ مستخدم مدير:
   php artisan office:user admin@office.local --name="المدير" --role=admin
2) شغّل التطبيق:
   php artisan serve --host=0.0.0.0 --port=$PORT
3) من أي جهاز على نفس الشبكة:
   http://$IP:$PORT
4) نسخة احتياطية يومية (crontab):
   0 20 * * * /bin/bash $APP_DIR/scripts/backup.sh

MSG
