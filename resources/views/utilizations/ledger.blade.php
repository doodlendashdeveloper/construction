@extends('layouts.app')

@section('title', 'Utilization Ledger')

@section('content')
<x-page-header
    pretitle="Money & Requests"
    title="Utilization Ledger"
    subtitle="Audit resource and fund consumption against approved demands with item-level breakdowns."
    :count="count($utilizations)"
    :breadcrumbs="[
        ['label' => 'Utilizations', 'url' => route('utilizations.index')],
        ['label' => 'Ledger']
    ]"
>
    <x-slot:actions>
        @if(! auth()->user()->isSiteManager())
            <a href="{{ route('export.csv', 'utilizations') }}" class="btn btn-light border">
                <i class="bi bi-download"></i> CSV
            </a>
        @endif
        <a href="{{ route('utilizations.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left"></i> Back to Utilizations
        </a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-stat-card label="Total Utilizations" :value="count($utilizations)" icon="bi-clipboard2-data" tone="primary" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Total Utilized" :value="'PKR ' . number_format($utilizations->sum('total_amount'), 0)" icon="bi-cash-stack" tone="info" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Approved" :value="$utilizations->where('status', 'approved')->count()" icon="bi-check2-square" tone="success" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Pending" :value="$utilizations->where('status', 'pending')->count()" icon="bi-clock" tone="amber" />
    </div>
</div>

<x-card :noPadding="true">
    <x-table-toolbar tableSelector="#utilizationsLedgerTable" searchPlaceholder="Search utilization code, demand, site, user..." :summary="count($utilizations) . ' records'">
        <x-slot:filters>
            <select class="form-select form-select-sm w-auto" data-filter-select="status" aria-label="Filter by status">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
        </x-slot:filters>
    </x-table-toolbar>

    <div class="od-table-wrap">
        <table id="utilizationsLedgerTable" class="table od-table" data-sortable-table>
            <thead>
                <tr>
                    <th>Utilization</th>
                    <th>Linked Demand</th>
                    <th>Site &amp; Project</th>
                    <th>Date</th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="4">Total Utilized <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th>Demand Approved</th>
                    <th>Demand Utilized</th>
                    <th>Demand Remaining</th>
                    <th>Submitted By</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($utilizations as $util)
                    @php
                        $demandApproved = $util->demand?->approved_amount ?? 0;
                        $demandUtilized = $util->demand?->utilized_amount ?? 0;
                        $demandBalance = $demandApproved > 0 ? max(0, $demandApproved - $demandUtilized) : null;
                    @endphp
                    <tr data-filter-row
                        data-status="{{ strtolower($util->status) }}"
                        data-search="{{ $util->code }} {{ $util->demand_code }} {{ $util->site_name }} {{ $util->project_name }} {{ $util->submitted_by }}">
                        <td>
                            <a href="{{ route('utilizations.show', $util->id) }}" class="font-mono-code fw-semibold text-decoration-none">{{ $util->code }}</a>
                            <div class="text-muted small">{{ $util->items_count }} items</div>
                        </td>
                        <td class="font-mono-code">{{ $util->demand_code }}</td>
                        <td>
                            <div class="fw-medium">{{ $util->site_name }}</div>
                            <div class="text-muted small">{{ $util->project_name }}</div>
                        </td>
                        <td class="text-nowrap">{{ $util->getRawOriginal('date') }}</td>
                        <td data-sort-value="{{ $util->total_amount }}" class="tabular-nums fw-semibold">{{ 'PKR ' . number_format($util->total_amount, 0) }}</td>
                        <td class="tabular-nums">{{ $demandApproved > 0 ? 'PKR ' . number_format($demandApproved, 0) : '—' }}</td>
                        <td class="tabular-nums">{{ $demandUtilized > 0 ? 'PKR ' . number_format($demandUtilized, 0) : '—' }}</td>
                        <td class="tabular-nums fw-semibold {{ $demandBalance !== null && $demandBalance > 0 ? 'text-primary' : 'text-muted' }}">{{ $demandBalance !== null ? 'PKR ' . number_format($demandBalance, 0) : '—' }}</td>
                        <td>{{ $util->submitted_by }}</td>
                        <td><x-status-badge :status="$util->status" /></td>
                        <td class="text-end od-actions-cell">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('utilizations.show', $util->id) }}" class="btn btn-light border">Details</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11">
                            <x-empty-state icon="bi-clipboard2-data" title="No utilization records" description="Approved demand utilizations will appear here." />
                        </td>
                    </tr>
                @endforelse
                <tr data-filter-empty class="d-none">
                    <td colspan="11">
                        <x-empty-state icon="bi-search" title="No matching utilizations" description="Adjust your search or status filter." />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-card>
@endsection
