<div class="card">
    <div class="card-body pt-3">
        <div class="table-responsive">
            <table class="table align-middle products-table mb-0">
                <thead>
                    <tr>
                        <th>{{ __('visits.number') }}</th>
                        <th>{{ __('visits.patient') }}</th>
                        @if ($showDoctor)<th>{{ __('visits.doctor') }}</th>@endif
                        <th>{{ __('visits.diagnosis') }}</th>
                        <th>{{ __('visits.treatment') }}</th>
                        <th>{{ __('visits.date') }}</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($visits as $v)
                        <tr>
                            <td><a href="{{ route($showRoute, $v) }}" class="fw-bold text-primary"><bdi dir="ltr">{{ $v->number }}</bdi></a></td>
                            <td>
                                <div class="fw-semibold text-navy">{{ $v->patient_name }}</div>
                                <small class="text-muted"><bdi dir="ltr">{{ $v->patient_phone }}</bdi></small>
                            </td>
                            @if ($showDoctor)
                                <td class="small"><a href="{{ route('admin.doctors.show', $v->doctor_id) }}">{{ __('visits.rx_doctor', ['name' => $v->doctor->name]) }}</a></td>
                            @endif
                            <td class="small" style="max-width: 280px"><span class="d-inline-block text-truncate" style="max-width: 100%">{{ $v->diagnosis }}</span></td>
                            <td class="small text-muted text-nowrap">{{ trans_choice('visits.medicines_count', $v->items_count, ['count' => $v->items_count]) }}</td>
                            <td class="small text-nowrap"><bdi dir="ltr">{{ $v->visit_date->format('d/m/Y') }}</bdi></td>
                            <td class="text-end"><a href="{{ route($showRoute, $v) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $showDoctor ? 7 : 6 }}" class="text-center py-5 text-muted">
                            {{ array_filter($filters) ? __('visits.no_results') : __('visits.empty') }}
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($visits->hasPages())
            <div class="mt-3">{{ $visits->links() }}</div>
        @endif
    </div>
</div>
