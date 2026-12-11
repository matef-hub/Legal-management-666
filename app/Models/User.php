<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'permissions',
        'records_scope',
    ];

    /** الوحدات اللي الصلاحيات بتتظبط عليها */
    public const MODULES = [
        'company_documents' => 'مستندات الشركة',
        'rental_contracts' => 'عقود الإيجار',
    ];

    /** الأفعال الممكنة في كل وحدة */
    public const ACTIONS = [
        'view' => 'عرض',
        'create' => 'إضافة',
        'update' => 'تعديل',
        'delete' => 'حذف',
    ];

    /** نطاق السجلات: مفيش / اللي هو عمله / الكل */
    public const SCOPES = [
        'none' => 'لا شيء',
        'own' => 'السجلات اللي هو أنشأها فقط',
        'all' => 'كل السجلات',
    ];

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function allowed(string $module, string $action): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return (bool) data_get($this->permissions, $module . '.' . $action, false);
    }

    public function recordsScope(): string
    {
        if ($this->isAdmin()) {
            return 'all';
        }

        return $this->records_scope ?: 'none';
    }

    public function canSeeRecord(string $module, $record): bool
    {
        if (! $this->allowed($module, 'view')) {
            return false;
        }

        return match ($this->recordsScope()) {
            'all' => true,
            'own' => (int) ($record->created_by ?? 0) === (int) $this->id,
            default => false,
        };
    }

    /**
     * الصلاحيات بشكلها الكامل مع القيم الافتراضية (كل حاجة مقفولة).
     */
    public function permissionMatrix(): array
    {
        $matrix = [];

        foreach (array_keys(self::MODULES) as $module) {
            foreach (array_keys(self::ACTIONS) as $action) {
                $matrix[$module][$action] = (bool) data_get($this->permissions, $module . '.' . $action, false);
            }
        }

        return $matrix;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'permissions' => 'array',
        ];
    }
}
