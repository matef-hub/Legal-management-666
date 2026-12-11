<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OfficeUserCommand extends Command
{
    protected $signature = 'office:user
                            {email : البريد الإلكتروني للمستخدم}
                            {--name= : الاسم المعروض}
                            {--admin : اجعله مديرًا (كل الصلاحيات + إدارة المستخدمين)}
                            {--password= : كلمة مرور محددة (اختياري)}';

    protected $description = 'إنشاء أو تعديل مستخدم. الصلاحيات التفصيلية بتتحدد من صفحة /users';

    public function handle(): int
    {
        $email = $this->argument('email');
        $password = $this->option('password') ?: Str::password(12);

        $user = User::firstOrNew(['email' => $email]);
        $isNew = ! $user->exists;

        $user->name = $this->option('name') ?: ($user->name ?: Str::before($email, '@'));
        $user->email_verified_at = $user->email_verified_at ?: now();

        if ($this->option('admin')) {
            $user->is_admin = true;
        } elseif ($isNew) {
            // مستخدم جديد بلا صلاحيات لحد ما المدير يحددها من /users
            $user->is_admin = false;
            $user->records_scope = 'none';
        }

        if ($isNew || $this->option('password')) {
            $user->password = Hash::make($password);
        }

        $user->save();

        $this->info(($isNew ? 'تم إنشاء المستخدم: ' : 'تم تحديث المستخدم: ') . $email);

        if ($user->isAdmin()) {
            $this->info('الصلاحية: مدير');
        } else {
            $this->warn('المستخدم مش مدير. حدّد صلاحياته من صفحة /users بعد تسجيل الدخول بحساب مدير.');
        }

        if ($isNew || $this->option('password')) {
            $this->warn('كلمة المرور: ' . $password);
            $this->warn('احفظها الآن، لن تظهر مرة أخرى.');
        }

        return self::SUCCESS;
    }
}
