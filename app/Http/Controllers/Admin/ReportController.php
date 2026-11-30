<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\ReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$report, $filters] = $this->report($request);
        $kpis = $report->kpis();

        return view('admin.reports.index', [
            'filters' => $filters,
            'report' => $report,
            'kpis' => $kpis,
            'changes' => $report->changes($kpis),
            'timeline' => $report->timeline(),
            'byBranch' => $report->byBranch(),
            'byCategory' => $report->byCategory(),
            'topProducts' => $report->topProducts(),
            'breakdowns' => $report->breakdowns(),
            'byHour' => $report->byHour(),
            'topCoupons' => $report->topCoupons(),
            'branches' => $request->user()->isAdmin() ? Branch::orderBy('id')->get() : Branch::whereKey($request->user()->branch_id)->get(),
        ]);
    }

    /** تصدير طلبات الفترة CSV (يفتح في Excel بالعربي) */
    public function export(Request $request): StreamedResponse
    {
        [$report] = $this->report($request);
        $filename = 'hf-orders-'.$report->from->format('Ymd').'-'.$report->to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM علشان Excel يقرا العربي صح

            fputcsv($out, [
                __('orders.number'), __('orders.date'), __('admin.branch'), __('admin.customer'), __('prescriptions.phone'),
                __('admin.status'), __('orders.delivery'), __('orders.payment'), __('orders.payment_status_paid'),
                __('orders.subtotal'), __('orders.discount'), __('orders.delivery_fee'), __('admin.total'), __('coupons.fields.code'),
            ]);

            $report->orders()->with(['branch', 'coupon'])->orderBy('created_at')->chunk(500, function ($orders) use ($out) {
                foreach ($orders as $o) {
                    fputcsv($out, [
                        $o->number,
                        $o->created_at->format('Y-m-d H:i'),
                        $o->branch->name,
                        $o->customer_name,
                        $o->customer_phone,
                        __('admin.status_'.$o->status),
                        __('orders.delivery_'.$o->delivery_type),
                        __('orders.method_'.$o->payment_method),
                        __('orders.payment_status_'.$o->payment_status),
                        $o->subtotal,
                        $o->discount,
                        $o->delivery_fee,
                        $o->total,
                        $o->coupon?->code,
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: ReportService, 1: array} */
    private function report(Request $request): array
    {
        $data = $request->validate([
            'preset' => ['nullable', 'in:'.implode(',', ReportService::PRESETS)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        // مدير الفرع بيشوف فرعه بس
        if (! $request->user()->isAdmin()) {
            $data['branch_id'] = (int) ($request->user()->branch_id ?? 0) ?: -1;
        }

        $preset = $data['preset'] ?? '30d';
        $report = ReportService::forPreset($preset, $data['from'] ?? null, $data['to'] ?? null, $data['branch_id'] ?? null);

        return [$report, [
            'preset' => $preset,
            'from' => $report->from->toDateString(),
            'to' => $report->to->toDateString(),
            'branch_id' => $data['branch_id'] ?? null,
        ]];
    }
}
