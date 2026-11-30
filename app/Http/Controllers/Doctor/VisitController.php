<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doctor\VisitRequest;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * لوحة الدكتور: الرئيسية والكشوفات.
 * الدكتور بيشوف ويعدّل كشوفاته هو بس.
 */
class VisitController extends Controller
{
    public function home(Request $request): View
    {
        $visits = $request->user()->visits();

        return view('doctor.home', [
            'stats' => [
                'today' => (clone $visits)->whereDate('visit_date', today())->count(),
                'month' => (clone $visits)->whereBetween('visit_date', [now()->startOfMonth()->toDateString(), now()->toDateString()])->count(),
                'patients' => (clone $visits)->distinct()->count('patient_phone'),
                'total' => (clone $visits)->count(),
            ],
            'recent' => (clone $visits)->withCount('items')->latest('visit_date')->latest('id')->limit(8)->get(),
            'followUps' => (clone $visits)->whereBetween('follow_up_date', [today()->toDateString(), today()->addDays(7)->toDateString()])
                ->orderBy('follow_up_date')->limit(6)->get(),
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return view('doctor.visits.index', [
            'visits' => $request->user()->visits()->withCount('items')
                ->search($filters['q'] ?? null)->between($filters['from'] ?? null, $filters['to'] ?? null)
                ->latest('visit_date')->latest('id')->paginate(20)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        $visit = new Visit(['visit_date' => today()]);

        // "كشف جديد لنفس المريض"
        if ($from = $request->integer('patient')) {
            $prev = $request->user()->visits()->find($from);
            if ($prev) {
                $visit->fill($prev->only(['patient_name', 'patient_phone', 'patient_age', 'patient_gender']));
            }
        }

        return view('doctor.visits.form', ['visit' => $visit, 'rows' => []]);
    }

    public function store(VisitRequest $request): RedirectResponse
    {
        $visit = DB::transaction(function () use ($request) {
            $visit = $request->user()->visits()->create($this->attributes($request));
            $this->syncItems($visit, $request->validated('items'));

            return $visit;
        });

        return redirect()->route('doctor.visits.show', [$visit, 'print' => $request->boolean('print') ? 1 : null])
            ->with('success', __('visits.created', ['number' => $visit->number]));
    }

    public function show(Request $request, Visit $visit): View
    {
        $this->authorizeVisit($request, $visit);

        return view('doctor.visits.show', [
            'visit' => $visit->load(['items', 'doctor', 'branch']),
            'history' => $request->user()->visits()->where('patient_phone', $visit->patient_phone)->whereKeyNot($visit->id)
                ->latest('visit_date')->limit(5)->get(),
        ]);
    }

    public function edit(Request $request, Visit $visit): View
    {
        $this->authorizeVisit($request, $visit);
        $visit->load('items.product');

        return view('doctor.visits.form', [
            'visit' => $visit,
            'rows' => $visit->items->map(fn ($i) => [
                'product_id' => $i->product_id, 'name' => $i->product_name,
                'dosage' => $i->dosage, 'frequency' => $i->frequency, 'duration' => $i->duration, 'instructions' => $i->instructions,
            ])->all(),
        ]);
    }

    public function update(VisitRequest $request, Visit $visit): RedirectResponse
    {
        $this->authorizeVisit($request, $visit);

        DB::transaction(function () use ($request, $visit) {
            $visit->update($this->attributes($request));
            $this->syncItems($visit, $request->validated('items'));
        });

        return redirect()->route('doctor.visits.show', [$visit, 'print' => $request->boolean('print') ? 1 : null])
            ->with('success', __('visits.updated'));
    }

    /** بحث الأدوية (من منتجات الصيدلية) + مخزون فرع الدكتور */
    public function products(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('q'));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }
        $escaped = str_replace(['%', '_'], ['\%', '\_'], $term);
        $like = '%'.$escaped.'%';
        $branchId = (int) ($request->user()->branch_id ?? 0);

        $products = Product::active()
            ->where(fn (Builder $w) => $w->where('name_ar', 'like', $like)->orWhere('name_en', 'like', $like)
                ->orWhere('active_ingredient', 'like', $like)->orWhere('sku', 'like', $like)->orWhere('barcode', 'like', $like))
            ->with(['stock' => fn ($q) => $q->where('branch_id', $branchId)])
            ->orderByRaw('(name_ar LIKE ? OR name_en LIKE ?) DESC', [$escaped.'%', $escaped.'%'])
            ->orderBy('name_ar')
            ->limit(15)
            ->get();

        return response()->json($products->map(fn (Product $p) => $p->toPickerArray() + ['has_branch' => $branchId > 0]));
    }

    /** المريض اتكشف عليه قبل كده؟ (من كشوفات نفس الدكتور) */
    public function patient(Request $request): JsonResponse
    {
        $phone = self::normalizePhone((string) $request->input('phone'));
        if (strlen($phone) < 8) {
            return response()->json(null);
        }

        $query = $request->user()->visits()->where('patient_phone', $phone);
        $visits = (clone $query)->latest('visit_date')->latest('id')->limit(3)->get();
        if ($visits->isEmpty()) {
            return response()->json(null);
        }
        $last = $visits->first();

        return response()->json([
            'name' => $last->patient_name,
            'age' => $last->patient_age,
            'gender' => $last->patient_gender,
            'count' => (clone $query)->count(),
            'visits' => $visits->map(fn (Visit $v) => [
                'date' => $v->visit_date->format('Y-m-d'),
                'diagnosis' => Str::limit($v->diagnosis, 60),
                'url' => route('doctor.visits.show', $v),
            ]),
        ]);
    }

    public static function normalizePhone(string $phone): string
    {
        return (string) preg_replace('/^(\+|00)20/', '0', preg_replace('/[^\d+]/', '', $phone));
    }

    private function authorizeVisit(Request $request, Visit $visit): void
    {
        abort_unless($visit->doctor_id === $request->user()->id, 403);
    }

    private function attributes(VisitRequest $request): array
    {
        $data = collect($request->validated())->except('items')->all();
        $data['branch_id'] = $request->user()->branch_id;
        $data['user_id'] = $this->customerId($data['patient_phone']);

        return $data;
    }

    /** نربط الكشف بحساب العميل لو الموبايل متسجل في المتجر */
    private function customerId(string $phone): ?int
    {
        $last10 = substr(preg_replace('/\D+/', '', $phone), -10);
        if (strlen($last10) < 10) {
            return null;
        }

        return User::where('role', 'customer')->whereIn('phone', ['0'.$last10, '+20'.$last10, '20'.$last10, $last10])->value('id');
    }

    private function syncItems(Visit $visit, array $items): void
    {
        $products = Product::whereIn('id', collect($items)->pluck('product_id'))->get()->keyBy('id');

        $visit->items()->delete();
        foreach (array_values($items) as $i => $row) {
            $product = $products[$row['product_id']] ?? null;
            $visit->items()->create([
                'product_id' => $row['product_id'],
                'product_name' => $product ? trim($product->name.' '.($product->strength ?? '')) : '-',
                'dosage' => $row['dosage'] ?? null,
                'frequency' => $row['frequency'] ?? null,
                'duration' => $row['duration'] ?? null,
                'instructions' => $row['instructions'] ?? null,
                'sort' => $i,
            ]);
        }
    }
}
