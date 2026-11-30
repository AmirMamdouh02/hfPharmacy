<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'branch_id', 'permissions', 'specialty', 'is_active', 'locale', 'points'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** الإيميلات والرسائل بتتبعت بلغة العميل */
    public function preferredLocale(): string
    {
        return in_array($this->locale, ['ar', 'en'], true) ? $this->locale : 'ar';
    }

    /** رقم الـ SMS */
    public function routeNotificationForSms(): ?string
    {
        return $this->phone;
    }

    /** إيميل استرجاع كلمة المرور بشكل المتجر */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** نفس القيم الافتراضية اللي في قاعدة البيانات (علشان تبقى موجودة قبل إعادة التحميل) */
    protected $attributes = [
        'role' => 'customer',
        'is_active' => true,
        'locale' => 'ar',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'permissions' => 'array',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** أدمن أو مدير فرع أو صيدلي = يقدر يدخل لوحة التحكم */
    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'manager', 'pharmacist'], true);
    }

    public function isDoctor(): bool
    {
        return $this->role === 'doctor';
    }

    /** كشوفات الدكتور */
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'doctor_id');
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    /**
     * صلاحيات الموظف الفعلية: الأدمن كل حاجة، وغيره اللي اتحددله
     * (أو الافتراضي لدوره لو ما اتحددش)، ومقصوصة على اللي دوره يسمح بيه.
     */
    public function permissionList(): array
    {
        if ($this->isAdmin()) {
            return array_keys(\App\Support\Permissions::ALL);
        }

        $chosen = $this->permissions ?? \App\Support\Permissions::defaults((string) $this->role);

        return array_values(array_intersect(\App\Support\Permissions::forRole((string) $this->role), $chosen));
    }

    public function hasPermission(string $key): bool
    {
        return in_array($key, $this->permissionList(), true);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function isCourier(): bool
    {
        return $this->role === 'courier';
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class)->latest('id');
    }

    public function refillReminders(): HasMany
    {
        return $this->hasMany(RefillReminder::class);
    }

    /** طلبات المندوب */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Order::class, 'courier_id');
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /** الروشتات اللي الموظف راجعها */
    public function reviewedPrescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'reviewed_by');
    }

    /** تغييرات حالات الطلبات اللي الموظف عملها */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'changed_by');
    }

    public function wishlist(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }
}
