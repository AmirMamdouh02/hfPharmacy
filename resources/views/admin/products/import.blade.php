@extends('admin.layouts.app')

@section('title', __('import.title'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">{{ __('admin.products') }}</a></li>
    <li class="breadcrumb-item active">{{ __('import.nav') }}</li>
@endsection

@section('content')
<div class="row g-3 import-page">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body pt-4">
                <p class="text-muted mb-4">{{ __('import.intro') }}</p>

                <div class="imp-steps">
                    @foreach ([['1', 'bi-download'], ['2', 'bi-pencil-square'], ['3', 'bi-cloud-arrow-up']] as [$n, $icon])
                        <div class="imp-step">
                            <span class="imp-num">{{ $n }}</span>
                            <i class="bi {{ $icon }}"></i>
                            <strong>{{ __('import.step'.$n) }}</strong>
                            <small>{{ __('import.step'.$n.'_text') }}</small>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex flex-wrap gap-2 mb-4">
                    <a href="{{ route('admin.products.import.template') }}" class="btn btn-success"><i class="bi bi-file-earmark-excel"></i> {{ __('import.download_template') }}</a>
                    <a href="{{ route('admin.products.export') }}" class="btn btn-outline-success"><i class="bi bi-box-arrow-down"></i> {{ __('import.download_products') }}</a>
                </div>
                <p class="small text-muted mt-n2 mb-4"><i class="bi bi-lightbulb"></i> {{ __('import.download_products_hint') }}</p>

                <form method="POST" action="{{ route('admin.products.import.analyze') }}" enctype="multipart/form-data" id="import-form">
                    @csrf
                    <label class="imp-drop {{ $errors->has('file') ? 'is-invalid' : '' }}" for="file" id="drop">
                        <i class="bi bi-file-earmark-spreadsheet"></i>
                        <strong id="drop-text">{{ __('import.drop') }}</strong>
                        <small>{{ __('import.file_hint') }}</small>
                        <input type="file" id="file" name="file" accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" required>
                    </label>
                    @error('file')<div class="text-danger small mt-2"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>@enderror
                    <button type="submit" class="btn btn-primary btn-lg mt-3" id="analyze-btn" disabled>
                        <i class="bi bi-search"></i> {{ __('import.analyze') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-info-circle text-primary me-1"></i> {{ __('import.rules_title') }}</h5>
                <ul class="imp-rules">
                    @foreach (__('import.rules') as $rule)<li>{{ $rule }}</li>@endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('file');
    const drop = document.getElementById('drop');
    const text = document.getElementById('drop-text');
    const btn = document.getElementById('analyze-btn');
    const sync = () => {
        const f = input.files[0];
        btn.disabled = !f;
        drop.classList.toggle('has-file', !!f);
        if (f) text.textContent = f.name;
    };
    input.addEventListener('change', sync);
    ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('drag'); }));
    ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('drag'); }));
    drop.addEventListener('drop', e => { if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; sync(); } });
    document.getElementById('import-form').addEventListener('submit', () => {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> ' + btn.textContent.trim();
    });
});
</script>
@endpush
