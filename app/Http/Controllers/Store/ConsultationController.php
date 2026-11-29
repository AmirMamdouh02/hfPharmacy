<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** "اسأل الصيدلي": العميل يبعت سؤال، والصيدلي يرد من لوحة التحكم */
class ConsultationController extends Controller
{
    /** الصفحة العامة (فيها الفورم للمسجّل، ودعوة للدخول للزائر) */
    public function create(Request $request): View
    {
        return view('store.consultations.create', [
            'user' => $request->user()?->isStaff() ? null : $request->user(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'topic' => ['required', Rule::in(array_keys(Consultation::TOPICS))],
            'for_whom' => ['required', Rule::in(['self', 'child', 'other'])],
            'age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'message' => ['required', 'string', 'min:15', 'max:3000'],
            'attachment' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'contact_method' => ['required', Rule::in(['site', 'call', 'whatsapp'])],
            'phone' => ['required', 'regex:'.AuthController::PHONE_REGEX],
        ], [
            'phone.regex' => __('account.err_phone'),
        ], [
            'topic' => __('consultations.topic'),
            'for_whom' => __('consultations.for_whom'),
            'age' => __('consultations.age'),
            'message' => __('consultations.message'),
            'attachment' => __('consultations.attachment'),
            'contact_method' => __('consultations.contact_method'),
            'phone' => __('consultations.phone'),
        ]);

        if ($request->hasFile('attachment')) {
            // اسم عشوائي على الـ disk الخاص (زي الروشتات)
            $file = $request->file('attachment');
            $data['attachment'] = $file->storeAs('consultations/'.now()->format('Y/m'), Str::uuid().'.'.$file->extension(), Consultation::DISK);
        }

        $consultation = $request->user()->consultations()->create($data + ['status' => 'new']);

        return redirect()->route('store.account.consultations.show', $consultation)->with('success', __('consultations.sent'));
    }

    public function index(Request $request): View
    {
        return view('store.account.consultations', [
            'consultations' => $request->user()->consultations()->latest()->paginate(10),
        ]);
    }

    public function show(Request $request, Consultation $consultation): View
    {
        abort_unless($consultation->user_id === $request->user()->id, 404);

        return view('store.account.consultation', ['c' => $consultation->load('pharmacist')]);
    }

    public function attachment(Request $request, Consultation $consultation): StreamedResponse
    {
        abort_unless($consultation->user_id === $request->user()->id, 404);

        return self::streamAttachment($consultation);
    }

    public static function streamAttachment(Consultation $consultation): StreamedResponse
    {
        $disk = Storage::disk(Consultation::DISK);
        abort_unless($consultation->attachment && $disk->exists($consultation->attachment), 404);

        return $disk->response($consultation->attachment, null, ['Cache-Control' => 'private, no-store']);
    }
}
