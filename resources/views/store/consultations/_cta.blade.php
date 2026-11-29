{{-- دعوة لاستشارة صيدلي (بتستخدم في المدونة وفي صفحة من إحنا). $title و $text اختياريين --}}
<div class="consult-cta">
    <span class="cc-icon"><i class="bi bi-chat-heart"></i></span>
    <div class="flex-grow-1">
        <h3 class="h5 fw-bold mb-1">{{ $title ?? __('consultations.title') }}</h3>
        <p class="mb-0">{{ $text ?? __('consultations.subtitle') }}</p>
    </div>
    <a href="{{ route('store.consultations') }}#ask" class="btn btn-light btn-lg fw-bold text-nowrap"><i class="bi bi-send"></i> {{ __('consultations.ask_now') }}</a>
</div>
