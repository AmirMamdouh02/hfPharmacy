<?php

namespace App\Console\Commands;

use App\Models\RefillReminder;
use App\Notifications\RefillReminderNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * كل يوم: العملاء اللي دواهم الشهري ميعاده قرّب (خلال يومين) بيتبعتلهم تذكير واحد فيه كل الأدوية.
 * لو العميل ما طلبش والميعاد فات بأسبوع، الميعاد بيتنقل للدورة الجاية علشان التذكير يرجع يشتغل.
 */
#[Signature('refills:remind')]
#[Description('Send monthly medicine refill reminders')]
class SendRefillReminders extends Command
{
    public const DAYS_BEFORE = 2;

    public function handle(): int
    {
        // 1) دورات فاتت من غير طلب → الدورة الجاية
        RefillReminder::where('is_active', true)->where('next_date', '<', today()->subDays(7))->each(function (RefillReminder $r) {
            $next = $r->next_date->copy();
            while ($next->lt(today())) {
                $next->addDays($r->interval_days);
            }
            $r->update(['next_date' => $next, 'last_notified_for' => null]);
        });

        // 2) اللي ميعاده قرّب وما اتبعتلوش لنفس الدورة
        $due = RefillReminder::with(['user', 'product'])
            ->where('is_active', true)
            ->whereDate('next_date', '<=', today()->addDays(self::DAYS_BEFORE))
            ->get()
            ->filter(fn ($r) => ! $r->last_notified_for || ! $r->last_notified_for->equalTo($r->next_date))
            ->filter(fn ($r) => $r->user?->is_active && $r->product && ! $r->product->trashed() && $r->product->is_active);

        $users = 0;
        foreach ($due->groupBy('user_id') as $items) {
            $items->first()->user->notify(new RefillReminderNotification($items->values()));
            $items->each(fn ($r) => $r->update(['last_notified_for' => $r->next_date]));
            $users++;
        }

        $this->info("Sent refill reminders to {$users} customer(s).");

        return self::SUCCESS;
    }
}
