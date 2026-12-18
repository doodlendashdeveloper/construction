@extends('layouts.app')

@section('title', 'Approval Queue')

@section('content')
<x-page-header
    pretitle="Approvals"
    title="Approval Queue"
    subtitle="Pending operational reviews across site requests, demands, and utilizations. Operational approval is not financial approval — payments are handled by the finance team."
    :breadcrumbs="[['label' => 'Approval Queue']]"
>
    <x-slot:actions>
        <a href="{{ route('approvals.history') }}" class="btn btn-light border">
            <i class="bi bi-clock-history"></i> Approval History
        </a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-4">
        <x-stat-card label="Pending Requests" :value="count($requests)" icon="bi-inbox" tone="amber" />
    </div>
    <div class="col-6 col-lg-4">
        <x-stat-card label="Pending Demands" :value="count($demands)" icon="bi-bag-check" tone="primary" />
    </div>
    <div class="col-6 col-lg-4">
        <x-stat-card label="Pending Utilizations" :value="count($utilizations)" icon="bi-box-seam" tone="teal" />
    </div>
</div>

<x-card title="Site Requests" subtitle="Equipment, technical RFI, safety and manpower requests awaiting Project Manager decision" class="mb-3" :noPadding="true">
    <div class="od-table-wrap">
        <table class="table od-table" data-paginate>
            <thead>
                <tr>
                    <th>Request</th>
                    <th>Site</th>
                    <th>Category</th>
                    <th>Priority</th>
                    <th>Submitted</th>
                    <th class="text-end">Review</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $item)
                    <tr>
                        <td>
                            <a href="{{ route('requests.show', $item->id) }}" class="fw-semibold text-decoration-none">{{ $item->code }}</a>
                            <div class="text-muted small text-truncate" style="max-width: 280px;">{{ $item->title }}</div>
                        </td>
                        <td>{{ $item->site?->name ?? '—' }}</td>
                        <td>{{ $item->category }}</td>
                        <td><x-status-badge :status="$item->priority" /></td>
                        <td class="text-nowrap small text-muted">{{ $item->submitted_at ?? '—' }}</td>
                        <td class="text-end">
                            @if(auth()->user()->canApproveOperationally())
                                <a href="{{ route('requests.show', $item->id) }}" class="btn btn-sm btn-primary">Review</a>
                            @else
                                <a href="{{ route('requests.show', $item->id) }}" class="btn btn-sm btn-light border">View</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state icon="bi-check2-all" title="No pending requests" description="All site requests have been reviewed." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <x-card title="Demands" subtitle="Material and resource demands awaiting operational approval" :noPadding="true">
            <div class="od-table-wrap">
                <table class="table od-table" data-paginate>
                    <thead>
                        <tr>
                            <th>Demand</th>
                            <th>Site</th>
                            <th>Date</th>
                            <th class="text-end">Review</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($demands as $demand)
                            <tr>
                                <td>
                                    <a href="{{ route('demands.show', $demand->id) }}" class="fw-semibold text-decoration-none">{{ $demand->code }}</a>
                                    <div class="text-muted small text-truncate" style="max-width: 240px;">{{ $demand->description ?: '—' }}</div>
                                </td>
                                <td>{{ $demand->site?->name ?? '—' }}</td>
                                <td class="text-nowrap small">{{ $demand->date }}</td>
                                <td class="text-end">
                                    @if(auth()->user()->canApproveOperationally())
                                        <a href="{{ route('demands.edit', $demand->id) }}" class="btn btn-sm btn-primary">Review</a>
                                    @else
                                        <a href="{{ route('demands.show', $demand->id) }}" class="btn btn-sm btn-light border">View</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state icon="bi-check2-all" title="No pending demands" description="All demands have been reviewed." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-card title="Utilizations" subtitle="Resource usage records awaiting operational review" :noPadding="true">
            <div class="od-table-wrap">
                <table class="table od-table" data-paginate>
                    <thead>
                        <tr>
                            <th>Utilization</th>
                            <th>Site</th>
                            <th>Date</th>
                            <th class="text-end">Review</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($utilizations as $utilization)
                            <tr>
                                <td>
                                    <a href="{{ route('utilizations.show', $utilization->id) }}" class="fw-semibold text-decoration-none">{{ $utilization->code }}</a>
                                    <div class="text-muted small text-truncate" style="max-width: 240px;">{{ $utilization->description ?: '—' }}</div>
                                </td>
                                <td>{{ $utilization->site?->name ?? '—' }}</td>
                                <td class="text-nowrap small">{{ $utilization->date }}</td>
                                <td class="text-end">
                                    @if(auth()->user()->canApproveOperationally())
                                        <a href="{{ route('utilizations.edit', $utilization->id) }}" class="btn btn-sm btn-primary">Review</a>
                                    @else
                                        <a href="{{ route('utilizations.show', $utilization->id) }}" class="btn btn-sm btn-light border">View</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state icon="bi-check2-all" title="No pending utilizations" description="All utilizations have been reviewed." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</div>
@endsection
