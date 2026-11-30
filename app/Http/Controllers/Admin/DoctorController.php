<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * الأطباء عند الأدمن: كل دكتور ببياناته وإحصائياته وكشوفاته.
 * (إضافة وتعديل حساب الدكتور من صفحة الموظفين)
 */
class DoctorController extends Controller
{
    public function index(Request $request): View
    {
        $monthStart = now()->startOfMonth()->toDateString();

        $doctors = User::where('role', 'doctor')
            ->with('branch')
            ->withCount([
                'visits',
                'visits as month_visits_count' => fn ($q) => $q->where('visit_date', '>=', $monthStart),
                'visits as today_visits_count' => fn ($q) => $q->whereDate('visit_date', today()),
            ])
            ->withMax('visits', 'visit_date')
            ->when($request->input('q'), fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$t}%")->orWhere('specialty', 'like', "%{$t}%")->orWhere('phone', 'like', "%{$t}%")))
            ->orderByDesc('is_active')->orderBy('name')
            ->get();

        $patients = Visit::selectRaw('doctor_id, COUNT(DISTINCT patient_phone) AS n')->groupBy('doctor_id')->pluck('n', 'doctor_id');

        return view('admin.doctors.index', [
            'doctors' => $doctors,
            'patients' => $patients,
            'totals' => [
                'doctors' => User::where('role', 'doctor')->where('is_active', true)->count(),
                'today' => Visit::whereDate('visit_date', today())->count(),
                'month' => Visit::where('visit_date', '>=', $monthStart)->count(),
                'patients' => Visit::distinct()->count('patient_phone'),
            ],
        ]);
    }

    public function show(Request $request, User $doctor): View
    {
        abort_unless($doctor->isDoctor(), 404);
        $filters = $this->filters($request);

        $base = $doctor->visits();

        return view('admin.doctors.show', [
            'doctor' => $doctor->load('branch'),
            'filters' => $filters,
            'stats' => [
                'total' => (clone $base)->count(),
                'month' => (clone $base)->where('visit_date', '>=', now()->startOfMonth()->toDateString())->count(),
                'today' => (clone $base)->whereDate('visit_date', today())->count(),
                'patients' => (clone $base)->distinct()->count('patient_phone'),
                'first' => (clone $base)->min('visit_date'),
                'last' => (clone $base)->max('visit_date'),
            ],
            // أكتر الأدوية اللي بيكتبها
            'topMedicines' => VisitItem::query()
                ->join('visits', 'visits.id', '=', 'visit_items.visit_id')
                ->where('visits.doctor_id', $doctor->id)
                ->selectRaw('visit_items.product_id, MAX(visit_items.product_name) AS name, COUNT(*) AS times')
                ->groupBy('visit_items.product_id')
                ->orderByDesc('times')
                ->limit(8)
                ->get(),
            // كشوفات آخر 6 شهور
            'monthly' => collect(range(5, 0))->map(function ($i) use ($doctor) {
                $m = now()->startOfMonth()->subMonthsNoOverflow($i);

                return [
                    'label' => $m->translatedFormat('M'),
                    'count' => $doctor->visits()->whereBetween('visit_date', [$m->toDateString(), $m->copy()->endOfMonth()->toDateString()])->count(),
                ];
            }),
            'visits' => (clone $base)->withCount('items')
                ->search($filters['q'] ?? null)->between($filters['from'] ?? null, $filters['to'] ?? null)
                ->latest('visit_date')->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    /** كل الكشوفات (كل الأطباء) */
    public function visits(Request $request): View
    {
        $filters = $this->filters($request) + $request->validate(['doctor_id' => ['nullable', 'integer']]);

        return view('admin.doctors.visits', [
            'filters' => $filters,
            'doctors' => User::where('role', 'doctor')->orderBy('name')->get(['id', 'name']),
            'visits' => Visit::with('doctor')->withCount('items')
                ->when($filters['doctor_id'] ?? null, fn ($q, $id) => $q->where('doctor_id', $id))
                ->search($filters['q'] ?? null)->between($filters['from'] ?? null, $filters['to'] ?? null)
                ->latest('visit_date')->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function visit(Visit $visit): View
    {
        return view('admin.doctors.visit', [
            'visit' => $visit->load(['items.product', 'doctor', 'branch', 'customer']),
            'history' => Visit::with('doctor')->where('patient_phone', $visit->patient_phone)->whereKeyNot($visit->id)
                ->latest('visit_date')->limit(6)->get(),
        ]);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
    }
}
