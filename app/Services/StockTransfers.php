<?php

namespace App\Services;

use App\Models\Stock;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** تحريك المخزون فعليًا في خطوات التحويل (كل خطوة جوه transaction) */
class StockTransfers
{
    public static function canSend(User $u, StockTransfer $t): bool
    {
        return $t->status === 'requested' && ($u->isAdmin() || $u->branch_id === $t->from_branch_id);
    }

    public static function canReceive(User $u, StockTransfer $t): bool
    {
        return $t->status === 'in_transit' && ($u->isAdmin() || $u->branch_id === $t->to_branch_id);
    }

    public static function canCancel(User $u, StockTransfer $t): bool
    {
        return $t->status === 'requested' && ($u->isAdmin() || $u->branch_id === $t->to_branch_id);
    }

    /** الفرع المرسل بيبعت: الكمية بتتخصم منه */
    public function send(StockTransfer $t, User $by, ?string $note = null): void
    {
        DB::transaction(function () use ($t, $by, $note) {
            $t = StockTransfer::whereKey($t->id)->lockForUpdate()->firstOrFail();
            abort_unless(self::canSend($by, $t), 403);

            $row = Stock::where('branch_id', $t->from_branch_id)->where('product_id', $t->product_id)->lockForUpdate()->first();
            if (! $row || $row->quantity < $t->quantity) {
                throw ValidationException::withMessages(['quantity' => __('transfers.err_not_enough', ['qty' => (int) ($row->quantity ?? 0)])]);
            }
            $row->decrement('quantity', $t->quantity);

            $t->update(['status' => 'in_transit', 'sent_by' => $by->id, 'sent_at' => now(), 'reply_note' => $note]);
        });
    }

    /** الفرع المستلم بيأكد: الكمية بتتضاف له (والصلاحية الأقرب هي اللي بتتسجل) */
    public function receive(StockTransfer $t, User $by): void
    {
        DB::transaction(function () use ($t, $by) {
            $t = StockTransfer::whereKey($t->id)->lockForUpdate()->firstOrFail();
            abort_unless(self::canReceive($by, $t), 403);

            $source = Stock::where('branch_id', $t->from_branch_id)->where('product_id', $t->product_id)->first();
            $row = Stock::where('branch_id', $t->to_branch_id)->where('product_id', $t->product_id)->lockForUpdate()->first();

            if ($row) {
                $expiry = collect([$row->expiry_date, $source?->expiry_date])->filter()->min();
                $row->update(['quantity' => $row->quantity + $t->quantity, 'expiry_date' => $expiry]);
            } else {
                Stock::create([
                    'branch_id' => $t->to_branch_id, 'product_id' => $t->product_id,
                    'quantity' => $t->quantity, 'expiry_date' => $source?->expiry_date,
                ]);
            }

            $t->update(['status' => 'received', 'received_by' => $by->id, 'received_at' => now()]);
        });
    }
}
