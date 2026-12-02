@extends('admin.layouts.app')

@section('title', __('images.title'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">{{ __('admin.products') }}</a></li>
    <li class="breadcrumb-item active">{{ __('images.nav') }}</li>
@endsection

@section('content')
<div class="row g-3 import-page">
    <div class="col-xl-8">
        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <a href="{{ route('admin.products.index', ['image' => 'missing', 'stock' => 'in']) }}" class="card info-card mb-0 h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                        <span class="dr-stat-icon text-danger bg-danger-subtle"><i class="bi bi-image"></i></span>
                        <div>
                            <div class="fs-3 fw-bold text-navy lh-1">{{ number_format($missingStocked) }} <small class="fs-6 text-muted">/ {{ number_format($stocked) }}</small></div>
                            <small class="text-muted">{{ __('images.missing_stocked') }}</small>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6">
                <a href="{{ route('admin.products.index', ['image' => 'missing']) }}" class="card info-card mb-0 h-100 text-decoration-none">
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                        <span class="dr-stat-icon text-secondary bg-secondary-subtle"><i class="bi bi-images"></i></span>
                        <div>
                            <div class="fs-3 fw-bold text-navy lh-1">{{ number_format($missing) }}</div>
                            <small class="text-muted">{{ __('images.missing_all') }}</small>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        @if (session('images_unmatched_count') || session('images_invalid'))
            <div class="card">
                <div class="card-body pt-3 small">
                    @if (session('images_unmatched_count'))
                        <p class="mb-1 fw-semibold text-danger"><i class="bi bi-question-circle"></i> {{ __('images.unmatched', ['count' => session('images_unmatched_count')]) }}</p>
                        <p class="text-muted mb-2">{{ __('images.unmatched_hint') }}</p>
                        <div class="imp-names" dir="ltr">@foreach (session('images_unmatched') as $n)<code>{{ $n }}</code> @endforeach</div>
                    @endif
                    @if (session('images_invalid'))
                        <p class="mb-1 mt-2 fw-semibold text-danger"><i class="bi bi-x-octagon"></i> {{ __('images.invalid') }}</p>
                        <div class="imp-names" dir="ltr">@foreach (session('images_invalid') as $n)<code>{{ $n }}</code> @endforeach</div>
                    @endif
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-body pt-4">
                <p class="text-muted mb-3">{{ __('images.intro') }}</p>
                <div class="imp-naming mb-4">
                    <div><code dir="ltr">6221025048233.jpg</code><span>{{ __('images.name_main') }}</span></div>
                    <div><code dir="ltr">6221025048233_2.jpg</code><span>{{ __('images.name_gallery') }}</span></div>
                    <div><code dir="ltr">EG-9560.png</code><span>{{ __('images.name_sku') }}</span></div>
                </div>

                <form method="POST" action="{{ route('admin.products.images.store') }}" enctype="multipart/form-data" id="images-form">
                    @csrf
                    <label class="imp-drop {{ $errors->any() ? 'is-invalid' : '' }}" for="files" id="drop">
                        <i class="bi bi-file-earmark-zip"></i>
                        <strong id="drop-text">{{ __('images.drop') }}</strong>
                        <small>{{ __('images.file_hint') }}</small>
                        <input type="file" id="files" name="files[]" multiple accept=".zip,image/jpeg,image/png,image/webp" required>
                    </label>
                    @if ($errors->any())<div class="text-danger small mt-2"><i class="bi bi-exclamation-circle"></i> {{ $errors->first() }}</div>@endif
                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" name="replace" value="1" id="replace">
                        <label class="form-check-label" for="replace">{{ __('images.replace') }}</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg mt-3" id="upload-btn" disabled>
                        <i class="bi bi-cloud-arrow-up"></i> {{ __('images.upload') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-lightbulb text-warning me-1"></i> {{ __('images.sources_title') }}</h5>
                <ul class="imp-rules">
                    @foreach (__('images.sources') as $tip)<li>{{ $tip }}</li>@endforeach
                </ul>
                <a href="{{ route('admin.products.image-requests') }}" class="btn btn-success w-100 mt-3"><i class="bi bi-envelope-paper"></i> {{ __('imgreq.nav') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('files');
    const drop = document.getElementById('drop');
    const text = document.getElementById('drop-text');
    const btn = document.getElementById('upload-btn');
    const T = {{ Js::from(['many' => __('images.selected')]) }};
    const sync = () => {
        const n = input.files.length;
        btn.disabled = !n;
        drop.classList.toggle('has-file', n > 0);
        if (n) text.textContent = n === 1 ? input.files[0].name : T.many.replace(':count', n);
    };
    input.addEventListener('change', sync);
    ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('drag'); }));
    ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('drag'); }));
    drop.addEventListener('drop', e => { if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; sync(); } });
    document.getElementById('images-form').addEventListener('submit', () => {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> ' + btn.textContent.trim();
    });
});
</script>
@endpush
