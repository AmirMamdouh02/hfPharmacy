<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Prescription;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * العميل بيرفع روشتة لوحدها (من غير سلة)، والصيدلي بيراجعها ويحولها لطلب.
 * الصور على الـ disk الخاص؛ العميل يشوف صوره هو بس.
 */
class PrescriptionController extends Controller
{
    public const RULES = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

    public function index(Request $request): View
    {
        return view('store.account.prescriptions', [
            'prescriptions' => $request->user()->prescriptions()->with(['branch', 'order'])->latest()->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('store.prescriptions.upload', [
            'branches' => Branch::where('is_active', true)->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'image' => self::RULES,
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'customer_notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'image' => __('account.rx_image'),
            'branch_id' => __('admin.branch'),
            'customer_notes' => __('prescriptions.customer_notes'),
        ]);

        self::saveUpload($request->user()->id, $request->file('image'), $data['branch_id'] ?? null, $data['customer_notes'] ?? null);

        return redirect()->route('store.account.prescriptions')->with('success', __('account.rx_uploaded'));
    }

    /** صورة روشتة العميل نفسه */
    public function image(Request $request, Prescription $prescription): StreamedResponse
    {
        abort_unless($prescription->user_id === $request->user()->id, 404);

        $disk = Storage::disk(Prescription::DISK);
        abort_unless($prescription->image && $disk->exists($prescription->image), 404);

        return $disk->response($prescription->image, null, ['Cache-Control' => 'private, no-store']);
    }

    /** بيستخدمه الـ checkout كمان */
    public static function saveUpload(int $userId, UploadedFile $file, ?int $branchId, ?string $notes): Prescription
    {
        // اسم عشوائي، ومش بنحتفظ باسم الملف الأصلي (ممكن يكون فيه بيانات شخصية)
        $path = $file->storeAs('prescriptions/'.now()->format('Y/m'), Str::uuid().'.'.$file->extension(), Prescription::DISK);

        return Prescription::create([
            'user_id' => $userId,
            'branch_id' => $branchId,
            'image' => $path,
            'customer_notes' => $notes,
            'status' => 'pending',
        ]);
    }
}
