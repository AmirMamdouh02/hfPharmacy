<?php

namespace App\Support;

/**
 * صلاحيات موظفين الفروع (مدير الفرع والصيدلي).
 * الأدمن عنده كل حاجة، والمندوب ليه صفحته لوحده.
 * كل الصلاحيات دي على فرع الموظف بس.
 */
class Permissions
{
    /** المفتاح => الأيقونة */
    public const ALL = [
        'orders' => 'bi-cart3',          // يشوف طلبات الفرع ويغيّر حالتها ويسلّمها لمندوب
        'refunds' => 'bi-arrow-counterclockwise', // يرجّع فلوس الطلبات المدفوعة أونلاين
        'prescriptions' => 'bi-file-earmark-medical',
        'consultations' => 'bi-chat-heart',
        'transfers' => 'bi-arrow-left-right',
        'products' => 'bi-box-seam',     // يشوف المنتجات ومخزون الفرع
        'reports' => 'bi-bar-chart-line', // تقارير الفرع
        'staff' => 'bi-person-badge',    // يضيف ويعدّل صيادلة ومناديب فرعه
    ];

    /** صلاحيات ما تتديش غير لمدير الفرع */
    public const MANAGER_ONLY = ['staff'];

    public const DEFAULTS = [
        'pharmacist' => ['orders', 'prescriptions', 'consultations', 'transfers', 'products'],
        'manager' => ['orders', 'refunds', 'prescriptions', 'consultations', 'transfers', 'products', 'reports', 'staff'],
    ];

    /** الصلاحيات اللي ممكن تتدّي للدور ده */
    public static function forRole(string $role): array
    {
        return match ($role) {
            'manager' => array_keys(self::ALL),
            'pharmacist' => array_values(array_diff(array_keys(self::ALL), self::MANAGER_ONLY)),
            default => [],
        };
    }

    public static function defaults(string $role): array
    {
        return self::DEFAULTS[$role] ?? [];
    }
}
