@extends('admin.layouts.app')

@section('title', __('imgreq.title'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">{{ __('admin.products') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.products.images') }}">{{ __('images.nav') }}</a></li>
    <li class="breadcrumb-item active">{{ __('imgreq.nav') }}</li>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body pt-3">
                <p class="text-muted small mb-3">{{ __('imgreq.intro') }}</p>

                <form method="GET" class="d-flex flex-wrap gap-2 align-items-center mb-3">
                    <div class="input-group input-group-sm" style="max-width:320px">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('imgreq.search') }}" dir="auto">
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="stocked" value="1" id="stocked" @checked($onlyStocked) onchange="this.form.submit()">
                        <label class="form-check-label small" for="stocked">{{ __('imgreq.only_stocked') }}</label>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table align-middle products-table mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('imgreq.company') }}</th>
                                <th class="text-nowrap">{{ __('imgreq.missing') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($companies as $c)
                                <tr>
                                    <td class="fw-semibold text-navy text-capitalize" dir="ltr" style="text-align:start">{{ $c->company }}</td>
                                    <td class="text-nowrap">{{ number_format($c->missing) }} <small class="text-muted">/ {{ number_format($c->total) }}</small></td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-light" data-copy-msg data-company="{{ $c->company }}" data-count="{{ $c->missing }}">
                                            <i class="bi bi-clipboard"></i> <span class="d-none d-md-inline">{{ __('imgreq.copy') }}</span>
                                        </button>
                                        <a href="{{ route('admin.products.image-requests.export', array_filter(['company' => $c->company, 'stocked' => $onlyStocked ? 1 : null])) }}" class="btn btn-sm btn-success">
                                            <i class="bi bi-file-earmark-excel"></i> Excel
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">{{ __('imgreq.empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $companies->links() }}</div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-chat-text text-primary me-1"></i> {{ __('imgreq.message_title') }}</h5>
                <textarea class="form-control small" id="msg-template" rows="11" dir="auto">{{ __('imgreq.message', ['store' => $store]) }}</textarea>
                <div class="form-text">{{ __('imgreq.message_hint') }}</div>
                <ol class="imp-rules mt-3">
                    @foreach (__('imgreq.steps') as $step)<li>{{ $step }}</li>@endforeach
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-copy-msg]');
    if (!b) return;
    const text = document.getElementById('msg-template').value
        .replaceAll(':company', b.dataset.company).replaceAll(':count', b.dataset.count);
    try {
        await navigator.clipboard.writeText(text);
        const html = b.innerHTML;
        b.innerHTML = '<i class="bi bi-check2"></i> ' + {{ Js::from(__('imgreq.copied')) }};
        b.classList.replace('btn-light', 'btn-outline-success');
        setTimeout(() => { b.innerHTML = html; b.classList.replace('btn-outline-success', 'btn-light'); }, 1800);
    } catch (err) { /* clipboard blocked */ }
});
</script>
@endpush
