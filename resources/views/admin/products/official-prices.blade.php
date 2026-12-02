@extends('admin.layouts.app')

@section('title', __('egdrugs.prices_title'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">{{ __('admin.products') }}</a></li>
    <li class="breadcrumb-item active">{{ __('egdrugs.prices_title') }}</li>
@endsection

@php
    $tabs = [
        'all' => ['bi-list-ul', 'primary'],
        'above' => ['bi-arrow-up-circle', 'danger'],
        'below' => ['bi-arrow-down-circle', 'success'],
        'equal' => ['bi-check-circle', 'secondary'],
        'unlinked' => ['bi-link-45deg', 'warning'],
    ];
@endphp

@section('content')
<div class="card">
    <div class="card-body pt-3">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
            <div class="small text-muted" style="max-width:640px">
                <p class="mb-1">{{ __('egdrugs.prices_intro') }}</p>
                <span><i class="bi bi-clock-history"></i>
                    {{ $lastSync ? __('egdrugs.last_sync', ['time' => \Illuminate\Support\Carbon::parse($lastSync)->diffForHumans()]) : __('egdrugs.never_synced') }}</span>
            </div>
            <form method="POST" action="{{ route('admin.products.official-prices.sync') }}" data-busy>
                @csrf
                <button class="btn btn-outline-primary"><i class="bi bi-arrow-repeat"></i> {{ __('egdrugs.sync_now') }}</button>
            </form>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach ($tabs as $key => [$icon, $tone])
                <a href="{{ route('admin.products.official-prices', $key === 'all' ? [] : ['show' => $key]) }}"
                   class="btn btn-sm {{ $filter === $key ? 'btn-'.$tone : 'btn-light' }}">
                    <i class="bi {{ $icon }}"></i> {{ __('egdrugs.tab_'.$key) }} <span class="badge {{ $filter === $key ? 'bg-white text-'.$tone : 'bg-secondary-subtle text-secondary-emphasis' }}">{{ number_format($counts[$key]) }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" class="mb-3" style="max-width:420px">
            @if ($filter !== 'all')<input type="hidden" name="show" value="{{ $filter }}">@endif
            <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('egdrugs.prices_search') }}">
            </div>
        </form>

        @if ($filter === 'unlinked')
            <p class="small text-muted"><i class="bi bi-lightbulb"></i> {{ __('egdrugs.unlinked_hint') }}</p>
            <div class="table-responsive">
                <table class="table align-middle products-table mb-0">
                    <thead><tr><th>{{ __('products.fields.name_ar') }}</th><th>{{ __('products.fields.active_ingredient') }}</th><th>{{ __('products.fields.price') }}</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($rows as $p)
                            <tr>
                                <td><div class="fw-semibold text-navy">{{ $p->name }}</div><small class="text-muted"><bdi dir="ltr">{{ $p->sku }}</bdi> · {{ $p->category?->name }}</small></td>
                                <td class="small"><bdi dir="ltr">{{ $p->active_ingredient ?: '—' }}</bdi></td>
                                <td class="text-nowrap">{{ number_format($p->price, 2) }} {{ __('admin.currency') }}</td>
                                <td class="text-end"><a href="{{ route('admin.products.edit', $p) }}#eg-card" class="btn btn-sm btn-outline-primary"><i class="bi bi-link-45deg"></i> {{ __('egdrugs.link_now') }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">{{ __('egdrugs.all_linked') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
        @else
            <div class="table-responsive">
                <table class="table align-middle products-table mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('products.fields.name_ar') }}</th>
                            <th>{{ __('egdrugs.eg_name') }}</th>
                            <th class="text-nowrap">{{ __('egdrugs.our_price') }}</th>
                            <th class="text-nowrap">{{ __('egdrugs.official_price') }}</th>
                            <th class="text-nowrap">{{ __('egdrugs.diff') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $p)
                            @php $official = $p->officialPrice(); @endphp
                            <tr>
                                <td><div class="fw-semibold text-navy">{{ $p->name }}</div><small class="text-muted"><bdi dir="ltr">{{ $p->sku }}</bdi></small></td>
                                <td class="small">
                                    <div>{{ $p->eg_data['arabic'] ?? '—' }}</div>
                                    <small class="text-muted" dir="ltr">{{ $p->eg_data['company'] ?? '' }}</small>
                                </td>
                                <td class="text-nowrap">
                                    {{ number_format($p->final_price, 2) }}
                                    @if ($p->isOnSale())<small class="text-muted d-block"><s>{{ number_format($p->price, 2) }}</s></small>@endif
                                </td>
                                <td class="text-nowrap">
                                    {{ $official ? number_format($official, 2) : '—' }}
                                    @if (! empty($p->eg_data['old_price']) && $official && $p->eg_data['old_price'] != $official)
                                        <small class="text-muted d-block" title="{{ __('egdrugs.old_price') }}"><s>{{ number_format($p->eg_data['old_price'], 2) }}</s></small>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    @php $d = round((float) $p->diff, 2); @endphp
                                    @if ($p->diff === null)
                                        <span class="text-muted">—</span>
                                    @elseif ($d > 0)
                                        <span class="badge bg-danger-subtle text-danger-emphasis">+{{ number_format($d, 2) }}</span>
                                    @elseif ($d < 0)
                                        <span class="badge bg-success-subtle text-success-emphasis">{{ number_format($d, 2) }}</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ __('egdrugs.same') }}</span>
                                    @endif
                                </td>
                                <td class="text-end"><a href="{{ route('admin.products.edit', $p) }}" class="btn btn-sm btn-light" title="{{ __('products.edit') }}"><i class="bi bi-pencil"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">
                                {{ $counts['all'] || $q !== '' ? __('egdrugs.empty_filter') : __('egdrugs.none_linked') }}
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
        <div class="mt-3">{{ $rows->links() }}</div>

        <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i>
            {{ __('egdrugs.attribution') }} <a href="{{ \App\Services\DrugInfo\EgDrugs::SOURCE_URL }}" target="_blank" rel="noopener">{{ \App\Services\DrugInfo\EgDrugs::ATTRIBUTION }}</a> (CC BY 4.0)
        </p>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('form[data-busy]').forEach(f => f.addEventListener('submit', () => {
    const b = f.querySelector('button'); b.disabled = true;
    b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> ' + b.textContent.trim();
}));
</script>
@endpush
