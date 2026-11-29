<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Store\ConsultationController as StoreConsultationController;
use App\Models\Consultation;
use App\Notifications\CustomerConsultationNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** صندوق استشارات العملاء (لكل الصيادلة والأدمن) */
class ConsultationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status');
        $q = trim((string) $request->input('q'));

        $consultations = Consultation::with(['user', 'pharmacist'])
            ->when($status, fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('message', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))))
            // الجديد الأول، والأقدم فيهم الأول (علشان محدش يستنى كتير)
            ->orderByRaw("FIELD(status, 'new', 'in_progress', 'answered', 'closed')")
            ->orderBy('created_at')
            ->paginate(20)->withQueryString();

        $counts = Consultation::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.consultations.index', compact('consultations', 'status', 'q', 'counts'));
    }

    public function show(Consultation $consultation): View
    {
        return view('admin.consultations.show', [
            'c' => $consultation->load(['user', 'pharmacist']),
            'previous' => Consultation::where('user_id', $consultation->user_id)->whereKeyNot($consultation->id)->latest()->limit(5)->get(),
        ]);
    }

    public function take(Request $request, Consultation $consultation): RedirectResponse
    {
        if ($consultation->status === 'new') {
            $consultation->update(['status' => 'in_progress', 'replied_by' => $request->user()->id]);
        }

        return back()->with('success', __('consultations.taken'));
    }

    public function reply(Request $request, Consultation $consultation): RedirectResponse
    {
        $data = $request->validate(['reply' => ['required', 'string', 'min:5', 'max:5000']], [], ['reply' => __('consultations.reply')]);
        $first = $consultation->reply === null;

        $consultation->update([
            'reply' => $data['reply'],
            'replied_by' => $request->user()->id,
            'replied_at' => now(),
            'status' => 'answered',
        ]);

        // العميل بيتبلغ أول مرة بس (تعديل الرد ما يبعتش رسالة تانية)
        if ($first) {
            $consultation->user->notify(new CustomerConsultationNotification($consultation));
        }

        return back()->with('success', __('consultations.reply_sent'));
    }

    public function close(Consultation $consultation): RedirectResponse
    {
        $consultation->update(['status' => $consultation->status === 'closed' ? ($consultation->reply ? 'answered' : 'in_progress') : 'closed']);

        return back()->with('success', __('consultations.closed'));
    }

    public function attachment(Consultation $consultation): StreamedResponse
    {
        return StoreConsultationController::streamAttachment($consultation);
    }
}
