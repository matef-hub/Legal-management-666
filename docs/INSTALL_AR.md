# تشغيل نظام الإدارة القانونية على جهاز في المكتب

النظام بيشتغل على جهاز واحد في المكتب (سيرفر صغير أو جهاز عادي)، وكل الأجهزة التانية على نفس الشبكة بتفتحه من المتصفح. مفيش دومين، مفيش إنترنت، ومفيش تكلفة شهرية.

## الصلاحيات

| الصلاحية | يشوف البيانات | يضيف/يعدّل | يحذف |
|---|---|---|---|
| `admin` | ✔ | ✔ | ✔ |
| `editor` | ✔ | ✔ | ✘ |
| `viewer` | ✔ | ✘ | ✘ |

إنشاء مستخدم أو تغيير صلاحيته:

```bash
php artisan office:user ahmed@office.local --name="أحمد" --role=editor
```

الأمر بيطبع كلمة مرور مرة واحدة بس. لتحديدها بنفسك: `--password="..."`.

## التثبيت على Ubuntu

```bash
sudo bash scripts/setup-office-pc.sh
php artisan office:user admin@office.local --name="المدير" --role=admin
php artisan serve --host=0.0.0.0 --port=8000
```

بعد كده من أي جهاز على الشبكة: `http://<IP-الجهاز>:8000`

للتشغيل الدائم استخدم systemd:

```ini
# /etc/systemd/system/legal.service
[Unit]
Description=Legal management
After=network.target

[Service]
WorkingDirectory=/var/www/legal
ExecStart=/usr/bin/php artisan serve --host=0.0.0.0 --port=8000
Restart=always
User=www-data

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl enable --now legal
```

## التثبيت على Windows (Laragon أو XAMPP)

```powershell
cd C:\laragon\www\legal
composer install --no-dev
copy .env.example .env
php artisan key:generate
type nul > database\database.sqlite
php artisan migrate --force
php artisan office:user admin@office.local --name="المدير" --role=admin
php artisan serve --host=0.0.0.0 --port=8000
```

افتح البورت في الفايروول مرة واحدة:

```powershell
netsh advfirewall firewall add rule name="Legal 8000" dir=in action=allow protocol=TCP localport=8000
```

## النسخ الاحتياطي

النسخة بتشمل قاعدة البيانات (`database.sqlite`) + المرفقات (`storage/app`) + ملف الإعدادات:

```bash
./scripts/backup.sh
```

بيحفظ في `../legal-backups/<التاريخ-الوقت>/` ويحذف النسخ الأقدم من 14 يوم.

جدولة يومية:

- Ubuntu: `crontab -e` ثم `0 20 * * * /bin/bash /var/www/legal/scripts/backup.sh`
- Windows: Task Scheduler → مهمة يومية 8 مساءً تشغّل `bash scripts/backup.sh` (لو عندك Git Bash)، أو انسخ `database` و `storage\app` يدويًا.

**مهم:** انسخ مجلد النسخ الاحتياطية على فلاشة أو جهاز تاني كل أسبوع. النسخة على نفس الجهاز مش بتحمي من عطل الهارد.

## الاسترجاع

1. أوقف التطبيق.
2. انسخ `database.sqlite` من النسخة إلى `database/`.
3. فك `storage-app.tgz` جوه مجلد المشروع (بيرجّع `storage/app`).
4. شغّل التطبيق تاني.

## المرفقات

بتتخزن في `storage/app/private/docs` ومش متاحة من المتصفح مباشرة. التحميل بيمر على `/attachments/{type}/{id}` واللي بيتأكد إن المستخدم مسجّل دخول الأول.

## ملاحظات أمان

- غيّر كلمة مرور أي مستخدم افتراضي أول يوم.
- ملف `.env` فيه `APP_KEY` — خليه في النسخة الاحتياطية وفي مكان آمن، ومتشاركوش.
- النظام للشبكة الداخلية بس. متحاولش تفتح البورت على الإنترنت.

## إدارة المستخدمين من الواجهة

بعد تسجيل الدخول بحساب `admin`، افتح `/users` من المتصفح. الصفحة بتوريك كل المستخدمين، وبتقدر تغيّر صلاحية أي حد من قائمة منسدلة، وتضيف مستخدم جديد بكلمة مرور مباشرة. الحساب الأدمن مش قادر يشيل صلاحية المدير عن نفسه (حماية من فقدان آخر أدمن).

## سكربت ويندوز

```powershell
powershell -ExecutionPolicy Bypass -File scripts\setup-office-pc.ps1
```

بيعمل نفس خطوات سكربت أوبنتو: تثبيت الحزم، ملف الإعدادات، قاعدة البيانات، الكاش، وفتح البورت في الفايروول، وبيطبع عنوان الشبكة.
