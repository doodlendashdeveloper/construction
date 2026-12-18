@extends('layouts.app')

@section('title', 'Demand Ledger')

@section('content')
<x-page-header
    pretitle="Money & Requests"
    title="Demand Ledger"
    subtitle="Audit demand authorization against utilization records to track consumption and remaining balances."
    :count="count($demands)"
    :breadcrumbs="[
        ['label' => 'Demands', 'url' => route('demands.index')],
        ['label' => 'Ledger']
    ]"
>
    <x-slot:actions>
        @if(! auth()->user()->isSiteManager())
            <a href="{{ route('export.csv', 'demands') }}" class="btn btn-light border">
                <i class="bi bi-download"></i> CSV
            </a>
        @endif
        <a href="{{ route('demands.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left"></i> Back to Demands
        </a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-stat-card label="Total Demands" :value="count($demands)" icon="bi-receipt" tone="primary" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Total Requested" :value="'PKR ' . number_format($demands->sum('amount'), 0)" icon="bi-cash-stack" tone="info" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Total Approved" :value="'PKR ' . number_format($demands->sum(fn($d) => $d->approved_amount ?? 0), 0)" icon="bi-check2-square" tone="success" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Total Utilized" :value="'PKR ' . number_format($demands->sum(fn($d) => $d->utilized_sum ?? 0), 0)" icon="bi-graph-up" tone="amber" />
    </div>
</div>

<x-card :noPadding="true">
    <x-table-toolbar tableSelector="#demandsLedgerTable" searchPlaceholder="Search demand code, site, project, creator..." :summary="count($demands) . ' demands'">
        <x-slot:filters>
            <select class="form-select form-select-sm w-auto" data-filter-select="status" aria-label="Filter by status">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="closed">Closed</option>
                <option value="rejected">Rejected</option>
            </select>
        </x-slot:filters>
    </x-table-toolbar>

    <div class="od-table-wrap">
        <table id="demandsLedgerTable" class="table od-table" data-sortable-table>
            <thead>
                <tr>
                    <th>Demand Code</th>
                    <th>Site &amp; Project</th>
                    <th>Date</th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="3">Requested <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="4">Approved <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="5">Utilized <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th>Remaining Balance</th>
                    <th>Utilization Count</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($demands as $demand)
                    @php
                        $utilized = $demand->utilized_sum ?? 0;
                        $approved = $demand->approved_amount ?? 0;
                        $balance = $approved > 0 ? max(0, $approved - $utilized) : null;
                        $utilizationsCount = $demand->utilizations_count ?? 0;
                    @endphp
                    <tr data-filter-row
                        data-status="{{ strtolower($demand->status) }}"
                        data-search="{{ $demand->code }} {{ $demand->site_name }} {{ $demand->project_name }} {{ $demand->created_by }}">
                        <td>
                            <a href="{{ route('demands.show', $demand->id) }}" class="font-mono-code fw-semibold text-decoration-none">{{ $demand->code }}</a>
                            <div class="text-muted small">{{ $demand->items_count }} line items</div>
                        </td>
                        <td>
                            <div class="fw-medium">{{ $demand->site_name }}</div>
                            <div class="text-muted small">{{ $demand->project_name }}</div>
                        </td>
                        <td class="text-nowrap">{{ $demand->getRawOriginal('date') }}</td>
                        <td data-sort-value="{{ $demand->amount }}" class="tabular-nums fw-semibold">{{ 'PKR ' . number_format($demand->amount, 0) }}</td>
                        <td data-sort-value="{{ $approved }}" class="tabular-nums">{{ $approved > 0 ? 'PKR ' . number_format($approved, 0) : '—' }}</td>
                        <td data-sort-value="{{ $utilized }}" class="tabular-nums">{{ $utilized > 0 ? 'PKR ' . number_format($utilized, 0) : '—' }}</td>
                        <td class="tabular-nums fw-semibold {{ $balance !== null && $balance > 0 ? 'text-primary' : 'text-muted' }}">{{ $balance !== null ? 'PKR ' . number_format($balance, 0) : '—' }}</td>
                        <td class="text-center">
                            @if($utilizationsCount > 0)
                                <span class="badge bg-info text-dark">{{ $utilizationsCount }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td><x-status-badge :status="$demand->status" /></td>
                        <td class="text-end od-actions-cell">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('demands.show', $demand->id) }}" class="btn btn-light border">Details</a>
                                @if($utilizationsCount > 0)
                                    <button type="button" class="btn btn-light border" data-bs-toggle="collapse" data-bs-target="#utilizations-{{ $demand->id }}" title="View Utilizations">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @if($utilizationsCount > 0)
                        <tr class="collapse" id="utilizations-{{ $demand->id }}">
                            <td colspan="10" class="p-0">
                                <div class="p-3" style="background-color: var(--od-bg-subtle);">
                                    <h6 class="mb-3 fw-semibold">Utilization Records for {{ $demand->code }}</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-borderless mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Utilization Code</th>
                                                    <th>Date</th>
                                                    <th>Submitted By</th>
                                                    <th class="text-end">Total Utilized</th>
                                                    <th>Status</th>
                                                    <th class="text-end">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($demand->utilizations->where('status', 'approved') as $utilization)
                                                    <tr>
                                                        <td class="font-mono-code">{{ $utilization->code }}</td>
                                                        <td class="text-nowrap">{{ $utilization->getRawOriginal('date') }}</td>
                                                        <td>{{ $utilization->submitted_by }}</td>
                                                        <td class="text-end tabular-nums fw-semibold">{{ 'PKR ' . number_format($utilization->total_amount, 0) }}</td>
                                                        <td><x-status-badge :status="$utilization->status" /></td>
                                                        <td class="text-end">
                                                            <a href="{{ route('utilizations.show', $utilization->id) }}" class="btn btn-sm btn-light border">View</a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="10">
                            <x-empty-state icon="bi-receipt-cutoff" title="No demands available" description="Demands will appear here once they are created." />
                        </td>
                    </tr>
                @endforelse
                <tr data-filter-empty class="d-none">
                    <td colspan="10">
                        <x-empty-state icon="bi-search" title="No matching demands" description="Adjust your search query or status filter." />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-card>
@endsection
