<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Services\StockTransfers;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** تحويل المخزون بين الفروع (الصيدلي: فرعه طرف في التحويل، الأدمن: كله) */
class StockTransferController extends Controller
{
    public function __construct(private readonly StockTransfers $transfers) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->input('status');
        $base = fn () => StockTransfer::visibleTo($user);

        return view('admin.transfers.index', [
            'transfers' => $base()->with(['product', 'fromBranch', 'toBranch', 'requester'])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->orderByRaw("FIELD(status, 'requested', 'in_transit', 'received', 'rejected', 'cancelled')")
                ->latest()->paginate(20)->withQueryString(),
            'counts' => $base()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
            'status' => $status,
            'branches' => Branch::where('is_active', true)->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        // الصيدلي بيطلب لفرعه هو
        if (! $user->isAdmin()) {
            $request->merge(['to_branch_id' => $user->branch_id]);
        }

        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'from_branch_id' => ['required', 'integer', 'different:to_branch_id', Rule::exists('branches', 'id')->where('is_active', true)],
            'to_branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], [
            'product_id' => __('transfers.product'),
            'from_branch_id' => __('transfers.from'),
            'to_branch_id' => __('transfers.to'),
            'quantity' => __('orders.qty'),
        ]);

        StockTransfer::create($data + ['status' => 'requested', 'requested_by' => $user->id]);

        return redirect()->route('admin.transfers.index')->with('success', __('transfers.requested'));
    }

    public function send(Request $request, StockTransfer $transfer): RedirectResponse
    {
        abort_unless(StockTransfers::canSend($request->user(), $transfer), 403);
        $this->transfers->send($transfer, $request->user(), $request->input('reply_note'));

        return back()->with('success', __('transfers.sent'));
    }

    public function reject(Request $request, StockTransfer $transfer): RedirectResponse
    {
        abort_unless(StockTransfers::canSend($request->user(), $transfer), 403);
        $data = $request->validate(['reply_note' => ['required', 'string', 'max:500']], [], ['reply_note' => __('transfers.reason')]);
        $transfer->update(['status' => 'rejected', 'reply_note' => $data['reply_note'], 'sent_by' => $request->user()->id]);

        return back()->with('success', __('transfers.rejected'));
    }

    public function receive(Request $request, StockTransfer $transfer): RedirectResponse
    {
        abort_unless(StockTransfers::canReceive($request->user(), $transfer), 403);
        $this->transfers->receive($transfer, $request->user());

        return back()->with('success', __('transfers.received'));
    }

    public function cancel(Request $request, StockTransfer $transfer): RedirectResponse
    {
        abort_unless(StockTransfers::canCancel($request->user(), $transfer), 403);
        $transfer->update(['status' => 'cancelled']);

        return back()->with('success', __('transfers.cancelled'));
    }

    /** مخزون منتج في كل الفروع (لفورم الطلب) */
    public function stock(Request $request): JsonResponse
    {
        $product = Product::findOrFail((int) $request->input('product_id'));
        $rows = Stock::where('product_id', $product->id)->get()->keyBy('branch_id');

        return response()->json(Branch::where('is_active', true)->orderBy('id')->get()->map(fn ($b) => [
            'id' => $b->id, 'name' => $b->name, 'qty' => (int) ($rows[$b->id]->quantity ?? 0),
        ]));
    }
}
