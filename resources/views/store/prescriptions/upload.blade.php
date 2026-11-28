@extends('store.layouts.app')

@section('title', __('account.upload_rx'))

@section('content')
<div class="container py-5">
    <div class="auth-card wide">
        <div class="text-center mb-4">
            <span class="auth-icon"><i class="bi bi-file-earmark-medical"></i></span>
            <h1 class="h4 fw-bold text-navy mt-2 mb-1">{{ __('account.upload_rx') }}</h1>
            <p class="text-muted small">{{ __('account.upload_rx_text') }}</p>
        </div>

        <form method="POST" action="{{ route('store.prescriptions.store') }}" enctype="multipart/form-data" novalidate>
            @csrf
            <label class="rx-drop @error('image') is-invalid @enderror" for="image">
                <img id="rx-preview" class="d-none" alt="">
                <span id="rx-placeholder">
                    <i class="bi bi-camera fs-1 d-block"></i>
                    <strong>{{ __('account.rx_pick') }}</strong>
                    <small class="d-block text-muted">JPG / PNG / WEBP — {{ __('account.rx_max') }}</small>
                </span>
                <input type="file" name="image" id="image" accept="image/jpeg,image/png,image/webp" capture="environment" class="d-none" required>
            </label>
            @error('image')<div class="text-danger small mt-1">{{ $message }}</div>@enderror

            <div class="mt-3">
                <label class="form-label fw-semibold" for="branch_id">{{ __('account.rx_branch') }} <span class="text-muted fw-normal small">({{ __('account.optional') }})</span></label>
                <select name="branch_id" id="branch_id" class="form-select">
                    <option value="">{{ __('account.rx_any_branch') }}</option>
                    @foreach ($branches as $b)
                        <option value="{{ $b->id }}" @selected(old('branch_id') == $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mt-3">
                <label class="form-label fw-semibold" for="customer_notes">{{ __('prescriptions.customer_notes') }} <span class="text-muted fw-normal small">({{ __('account.optional') }})</span></label>
                <textarea name="customer_notes" id="customer_notes" rows="2" class="form-control" placeholder="{{ __('account.rx_notes_placeholder') }}">{{ old('customer_notes') }}</textarea>
            </div>

            <div class="small text-muted mt-3"><i class="bi bi-shield-lock"></i> {{ __('checkout.rx_privacy') }}</div>
            <button class="btn btn-primary btn-lg w-100 mt-3"><i class="bi bi-send"></i> {{ __('account.rx_send') }}</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('image').addEventListener('change', (e) => {
    const f = e.target.files[0];
    if (!f) return;
    const img = document.getElementById('rx-preview');
    img.src = URL.createObjectURL(f);
    img.classList.remove('d-none');
    document.getElementById('rx-placeholder').classList.add('d-none');
});
</script>
@endpush
