#!/usr/bin/env bash
# نسخة احتياطية كاملة: قاعدة البيانات + المرفقات + ملف الإعدادات
# الاستخدام: ./scripts/backup.sh
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BACKUP_DIR="${BACKUP_DIR:-$APP_DIR/../legal-backups}"
KEEP_DAYS="${KEEP_DAYS:-14}"
STAMP="$(date +%Y%m%d-%H%M%S)"
TARGET="$BACKUP_DIR/$STAMP"

mkdir -p "$TARGET"

DB="$APP_DIR/database/database.sqlite"
if [ -f "$DB" ]; then
  cp "$DB" "$TARGET/database.sqlite"
  echo "قاعدة البيانات: database.sqlite"
else
  echo "! لم أجد database/database.sqlite — لو بتستخدم MySQL استخدم mysqldump بدل النسخ."
fi

tar -czf "$TARGET/storage-app.tgz" -C "$APP_DIR" storage/app
echo "المرفقات: storage-app.tgz"

if [ -f "$APP_DIR/.env" ]; then
  cp "$APP_DIR/.env" "$TARGET/env.txt"
  echo "الإعدادات: env.txt (فيه APP_KEY — خليه في مكان آمن)"
fi

find "$BACKUP_DIR" -maxdepth 1 -type d -name '20*' -mtime +"$KEEP_DAYS" -exec rm -rf {} + 2>/dev/null || true

echo
echo "تم إنشاء النسخة الاحتياطية في: $TARGET"
echo "للاسترجاع: أوقف التطبيق، انسخ database.sqlite إلى database/ وفك storage-app.tgz جوه مجلد التطبيق."
