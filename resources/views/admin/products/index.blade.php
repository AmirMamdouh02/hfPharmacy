@extends('admin.layouts.app')

@section('title', __('products.title'))

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('admin.catalog') }}</li>
    <li class="breadcrumb-item active">{{ __('products.title') }}</li>
@endsection

@php
    $isAdmin = auth()->user()->isAdmin();
    $expiryDays = (int) \App\Models\Setting::get('expiry_alert_days', 60);
    $money = fn ($v) => number_format((float) $v, 2).' '.__('admin.currency');
    $active = fn (string $key, string $value) => (string) ($filters[$key] ?? '') === $value;
@endphp

@section('actions')
    @if ($isAdmin)
        <a href="{{ route('admin.products.official-prices') }}" class="btn btn-outline-primary">
            <i class="bi bi-journal-medical"></i> {{ __('egdrugs.prices_nav') }}
        </a>
        <a href="{{ route('admin.products.images') }}" class="btn btn-outline-primary">
            <i class="bi bi-images"></i> {{ __('images.nav') }}
        </a>
        <a href="{{ route('admin.products.import') }}" class="btn btn-outline-primary">
            <i class="bi bi-file-earmark-spreadsheet"></i> {{ __('import.nav') }}
        </a>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> {{ __('products.add') }}
        </a>
    @endif
@endsection

@section('content')
<div class="products-page">

    {{-- Quick counters --}}
    <div class="row g-3 mb-3">
        @foreach ([
            ['all', 'bi-box-seam', 'primary', route('admin.products.index')],
            ['active', 'bi-check-circle', 'success', route('admin.products.index', ['status' => 'active'])],
            ['rx', 'bi-file-earmark-medical', 'info', route('admin.products.index', ['rx' => '1'])],
            ['low', 'bi-exclamation-triangle', 'danger', route('admin.products.index', ['stock' => 'low'])],
        ] as [$key, $icon, $color, $url])
            <div class="col-6 col-xl-3">
                <a href="{{ $url }}" class="stat-pill card h-100 mb-0">
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                        <span class="stat-icon text-{{ $color }} bg-{{ $color }}-subtle"><i class="bi {{ $icon }}"></i></span>
                        <div>
                            <div class="stat-value">{{ number_format($counts[$key]) }}</div>
                            <div class="stat-label">{{ __('products.count_'.$key) }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="card">
        <div class="card-body pt-3">
            <form method="GET" action="{{ route('admin.products.index') }}" class="row g-2 align-items-end">
                <div class="col-lg-4 col-md-6">
                    <label class="form-label small text-muted mb-1">{{ __('admin.search') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('products.search_placeholder') }}">
                    </div>
                </div>
                <div class="col-lg-2 col-md-6">
                    <label class="form-label small text-muted mb-1">{{ __('products.fields.category_id') }}</label>
                    <select name="category_id" class="form-select">
                        <option value="">{{ __('products.all') }}</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected($active('category_id', (string) $cat->id))>{{ $cat->name }}</option>
                            @foreach ($cat->children as $child)
                                <option value="{{ $child->id }}" @selected($active('category_id', (string) $child->id))>&nbsp;&nbsp;— {{ $child->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label small text-muted mb-1">{{ __('products.fields.brand_id') }}</label>
                    <select name="brand_id" class="form-select">
                        <option value="">{{ __('products.all') }}</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected($active('brand_id', (string) $brand->id))>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-1 col-md-4 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('products.status') }}</label>
                    <select name="status" class="form-select">
                        <option value="">{{ __('products.all') }}</option>
                        <option value="active" @selected($active('status', 'active'))>{{ __('products.active') }}</option>
                        <option value="inactive" @selected($active('status', 'inactive'))>{{ __('products.inactive') }}</option>
                    </select>
                </div>
                <div class="col-lg-1 col-md-4 col-6">
                    <label class="form-label small text-muted mb-1">{{ __('products.stock') }}</label>
                    <select name="stock" class="form-select">
                        <option value="">{{ __('products.all') }}</option>
                        <option value="in" @selected($active('stock', 'in'))>{{ __('images.stock_in') }}</option>
                        <option value="low" @selected($active('stock', 'low'))>{{ __('products.stock_low') }}</option>
                        <option value="out" @selected($active('stock', 'out'))>{{ __('products.stock_out') }}</option>
                        <option value="expiring" @selected($active('stock', 'expiring'))>{{ __('products.stock_expiring') }}</option>
                        <option value="expired" @selected($active('stock', 'expired'))>{{ __('products.stock_expired') }}</option>
                    </select>
                </div>
                <input type="hidden" name="rx" value="{{ $filters['rx'] ?? '' }}">
                <input type="hidden" name="image" value="{{ $filters['image'] ?? '' }}">
                <div class="col-lg-2 col-md-12 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> {{ __('products.filter') }}</button>
                    @if (array_filter($filters, fn ($v) => $v !== null && $v !== ''))
                        <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary" title="{{ __('products.clear') }}"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="card">
        <div class="card-body pt-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small">{{ __('products.showing', ['from' => $products->firstItem() ?? 0, 'to' => $products->lastItem() ?? 0, 'total' => $products->total()]) }}</span>
            </div>

            @if (($filters['image'] ?? '') === 'missing')
                <div class="mb-2"><a href="{{ route('admin.products.index', \Illuminate\Support\Arr::except($filters, 'image')) }}" class="badge bg-warning-subtle text-warning-emphasis text-decoration-none p-2"><i class="bi bi-image"></i> {{ __('images.filter_missing') }} <i class="bi bi-x"></i></a></div>
            @endif
            <div class="table-responsive">
                <table class="table table-hover align-middle products-table mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('products.product') }}</th>
                            <th>{{ __('products.fields.category_id') }}</th>
                            <th>{{ __('products.fields.price') }}</th>
                            <th>{{ __('products.stock') }}</th>
                            <th>{{ __('products.status') }}</th>
                            @if ($isAdmin)<th class="text-end">{{ __('products.actions') }}</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            @php $icon = $product->category->icon ?? $product->category->parent?->icon ?? 'bi-capsule'; @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        @if ($product->image_url)
                                            <img src="{{ $product->image_url }}" alt="" class="product-thumb-img">
                                        @else
                                            <span class="product-thumb"><i class="bi {{ $icon }}"></i></span>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-navy">
                                                {{ $product->name }}
                                                @if ($product->requires_prescription)
                                                    <span class="badge bg-info-subtle text-info ms-1" title="{{ __('products.fields.requires_prescription') }}">Rx</span>
                                                @endif
                                                @if ($product->is_featured)
                                                    <i class="bi bi-star-fill text-warning small" title="{{ __('products.fields.is_featured') }}"></i>
                                                @endif
                                            </div>
                                            <div class="small text-muted">
                                                <bdi>{{ $product->sku }}</bdi>
                                                @if ($product->brand) · {{ $product->brand->name }} @endif
                                                @if ($product->strength) · <bdi>{{ $product->strength }}</bdi> @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="small">
                                    @if ($product->category->parent)
                                        <span class="text-muted">{{ $product->category->parent->name }} /</span>
                                    @endif
                                    {{ $product->category->name }}
                                </td>
                                <td class="text-nowrap">
                                    @if ($product->isOnSale())
                                        <div class="fw-semibold text-success">{{ $money($product->sale_price) }}</div>
                                        <del class="small text-muted">{{ $money($product->price) }}</del>
                                    @else
                                        <div class="fw-semibold">{{ $money($product->price) }}</div>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <span class="fw-semibold">{{ number_format((int) $product->total_stock) }}</span>
                                    @if ((int) $product->total_stock === 0)
                                        <span class="badge bg-danger ms-1">{{ __('products.stock_out') }}</span>
                                    @elseif ($product->low_branches > 0)
                                        <span class="badge bg-warning-subtle text-warning-emphasis ms-1">{{ $isAdmin ? __('products.low_in_branches', ['count' => $product->low_branches]) : __('products.stock_low') }}</span>
                                    @endif
                                    @if ($product->nearest_expiry)
                                        @php $exp = \Illuminate\Support\Carbon::parse($product->nearest_expiry); @endphp
                                        @if ($exp->isPast())
                                            <div><span class="badge bg-danger">{{ __('products.expired_on', ['date' => $exp->translatedFormat('M Y')]) }}</span></div>
                                        @elseif ($exp->lte(today()->addDays($expiryDays)))
                                            <div><span class="badge bg-warning text-dark">{{ __('products.expires_on', ['date' => $exp->translatedFormat('d M Y')]) }}</span></div>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    @if ($isAdmin)
                                        <form method="POST" action="{{ route('admin.products.toggle', $product) }}">
                                            @csrf @method('PATCH')
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" role="switch" @checked($product->is_active)
                                                       onchange="this.form.submit()" title="{{ __('products.toggle') }}">
                                            </div>
                                        </form>
                                    @else
                                        <span class="badge bg-{{ $product->is_active ? 'success' : 'secondary' }}">{{ __($product->is_active ? 'products.active' : 'products.inactive') }}</span>
                                    @endif
                                </td>
                                @if ($isAdmin)
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-primary" title="{{ __('products.edit') }}"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="d-inline"
                                              onsubmit="return confirm(@js(__('products.confirm_delete', ['name' => $product->name])))">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" title="{{ __('products.delete') }}"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                    {{ __('products.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $products->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
