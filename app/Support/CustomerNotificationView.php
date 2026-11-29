<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Notifications\DatabaseNotification;

/**
 * بيحوّل الإشعار المحفوظ (بيانات بس) لنص بلغة العرض الحالية.
 */
class CustomerNotificationView
{
    private const ORDER_STYLE = [
        'placed' => ['bi-bag-check', 'primary'],
        'confirmed' => ['bi-check2-square', 'primary'],
        'processing' => ['bi-box-seam', 'info'],
        'shipped' => ['bi-truck', 'info'],
        'delivered' => ['bi-check-circle-fill', 'success'],
        'cancelled' => ['bi-x-circle-fill', 'danger'],
        'returned' => ['bi-arrow-counterclockwise', 'secondary'],
    ];

    private const RX_STYLE = [
        'approved' => ['bi-file-earmark-check', 'success'],
        'rejected' => ['bi-file-earmark-x', 'danger'],
        'converted' => ['bi-cart-check', 'primary'],
    ];

    /** @return object{id: string, icon: string, color: string, title: string, body: string, url: string, time: string, read: bool} */
    public static function present(DatabaseNotification $n): object
    {
        $d = $n->data;
        $event = $d['event'] ?? '';

        if (($d['kind'] ?? null) === 'refill') {
            $names = app()->getLocale() === 'en' ? ($d['names_en'] ?? '') : ($d['names_ar'] ?? '');

            return self::make($n, 'bi-calendar2-heart', 'warning',
                __('refill.notify_title'), __('refill.notify_body', ['names' => $names]),
                route('store.account.refills.reorder', ['ids' => implode(',', $d['ids'] ?? [])]));
        }

        if (($d['kind'] ?? null) === 'stock') {
            $name = app()->getLocale() === 'en' ? ($d['name_en'] ?? '') : ($d['name_ar'] ?? '');

            return self::make($n, 'bi-box-seam', 'success',
                __('store.notify_back_title'), __('store.notify_back_body', ['name' => $name]),
                route('store.product', $d['slug'] ?? ''));
        }

        if (($d['kind'] ?? null) === 'consultation') {
            $params = ['code' => $d['code'] ?? ''];

            return self::make($n, 'bi-chat-heart-fill', 'success',
                __('notify.consult_answered_title', $params),
                __('notify.consult_answered_body', $params),
                route('store.account.consultations.show', ['consultation' => $d['id'] ?? 0]));
        }

        if (($d['kind'] ?? null) === 'prescription') {
            [$icon, $color] = self::RX_STYLE[$event] ?? ['bi-file-earmark-medical', 'info'];
            $params = ['code' => $d['code'] ?? '', 'number' => $d['number'] ?? '', 'reason' => $d['reason'] ?? ''];
            $body = __('notify.rx_'.$event.'_body', $params);
            if ($event === 'rejected' && ! empty($d['reason'])) {
                $body .= ' '.__('notify.reason', ['reason' => $d['reason']]);
            }
            $url = ! empty($d['number'])
                ? route('store.account.order', ['order' => $d['number']])
                : route('store.account.prescriptions');

            return self::make($n, $icon, $color, __('notify.rx_'.$event.'_title', $params), $body, $url);
        }

        [$icon, $color] = self::ORDER_STYLE[$event] ?? ['bi-bag', 'primary'];
        $params = ['number' => $d['number'] ?? '', 'branch' => ''];

        return self::make($n, $icon, $color,
            __('notify.order_'.$event.'_title', $params),
            __('notify.order_'.$event.'_body', $params),
            route('store.account.order', ['order' => $d['number'] ?? '0']));
    }

    private static function make(DatabaseNotification $n, string $icon, string $color, string $title, string $body, string $url): object
    {
        return (object) [
            'id' => $n->id,
            'icon' => $icon,
            'color' => $color,
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'time' => $n->created_at->diffForHumans(),
            'read' => $n->read_at !== null,
        ];
    }
}
