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
                            {--role=viewer : admin أو editor أو viewer}
                            {--password= : كلمة مرور محددة (اختياري)}';

    protected $description = 'إنشاء أو تعديل مستخدم مع تحديد صلاحيته (admin / editor / viewer)';

    public function handle(): int
    {
        $role = $this->option('role');

        if (! in_array($role, ['admin', 'editor', 'viewer'], true)) {
            $this->error('الصلاحية يجب أن تكون admin أو editor أو viewer.');
            return self::FAILURE;
        }

        $email = $this->argument('email');
        $password = $this->option('password') ?: Str::password(12);

        $user = User::firstOrNew(['email' => $email]);
        $isNew = ! $user->exists;

        $user->name = $this->option('name') ?: ($user->name ?: Str::before($email, '@'));
        $user->role = $role;
        $user->email_verified_at = $user->email_verified_at ?: now();

        if ($isNew || $this->option('password')) {
            $user->password = Hash::make($password);
        }

        $user->save();

        $this->info(($isNew ? 'تم إنشاء المستخدم: ' : 'تم تحديث المستخدم: ') . $email . ' — الصلاحية: ' . $role);

        if ($isNew || $this->option('password')) {
            $this->warn('كلمة المرور: ' . $password);
            $this->warn('احفظها الآن، لن تظهر مرة أخرى.');
        }

        return self::SUCCESS;
    }
}
