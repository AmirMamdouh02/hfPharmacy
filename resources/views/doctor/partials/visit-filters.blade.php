<div class="card">
    <div class="card-body pt-3">
        <form method="GET" action="{{ $action }}" class="row g-2 align-items-end">
            <div class="{{ $doctors ? 'col-md-4' : 'col-md-6' }}">
                <label class="form-label small text-muted mb-1">{{ __('admin.search') }}</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('visits.search_placeholder') }}">
                </div>
            </div>
            @if ($doctors)
                <div class="col-md-2 col-12">
                    <label class="form-label small text-muted mb-1">{{ __('visits.doctor') }}</label>
                    <select name="doctor_id" class="form-select">
                        <option value="">{{ __('visits.all_doctors') }}</option>
                        @foreach ($doctors as $d)
                            <option value="{{ $d->id }}" @selected(($filters['doctor_id'] ?? '') == $d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-2 col-6">
                <label class="form-label small text-muted mb-1">{{ __('visits.from') }}</label>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control" dir="ltr">
            </div>
            <div class="col-md-2 col-6">
                <label class="form-label small text-muted mb-1">{{ __('visits.to') }}</label>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control" dir="ltr">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> {{ __('visits.filter') }}</button>
                @if (array_filter($filters))
                    <a href="{{ $action }}" class="btn btn-outline-secondary" title="{{ __('products.cancel') }}"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>
    </div>
</div>
