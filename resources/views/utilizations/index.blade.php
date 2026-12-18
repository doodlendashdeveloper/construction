@extends('layouts.app')

@section('title', 'Utilizations')

@section('content')
<x-page-header
    pretitle="Money & Requests"
    title="Resource & Fund Utilizations"
    subtitle="Track site-level consumption against approved demands with item-level breakdowns and approval history."
    :count="count($utilizations)"
    :breadcrumbs="[['label' => 'Utilizations']]"
>
    <x-slot:actions>
        @if(! auth()->user()->isSiteManager())
            <a href="{{ route('utilizations.ledger') }}" class="btn btn-light border">
                <i class="bi bi-journal-text"></i> Utilization Ledger
            </a>
            <a href="{{ route('export.csv', 'utilizations') }}" class="btn btn-light border">
                <i class="bi bi-download"></i> CSV
            </a>
        @endif
        @if(auth()->user()->canSubmitOperational())
            <a href="{{ route('utilizations.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New Utilization
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

<x-card :noPadding="true">
    <x-table-toolbar tableSelector="#utilizationsTable" searchPlaceholder="Search utilization code, demand, site, user..." :summary="count($utilizations) . ' records'">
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
        <table id="utilizationsTable" class="table od-table" data-sortable-table>
            <thead>
                <tr>
                    <th>Utilization</th>
                    <th>Linked Demand</th>
                    <th>Site &amp; Project</th>
                    <th>Date</th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="4">Total Utilized <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th>Submitted By</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($utilizations as $util)
                    <tr data-filter-row
                        data-status="{{ strtolower($util['status']) }}"
                        data-search="{{ $util['code'] }} {{ $util['demand_code'] }} {{ $util['site_name'] }} {{ $util['project_name'] }} {{ $util['submitted_by'] }}">
                        <td>
                            <a href="{{ route('utilizations.show', $util['id']) }}" class="font-mono-code fw-semibold text-decoration-none">{{ $util['code'] }}</a>
                            <div class="text-muted small">{{ $util['items_count'] }} items</div>
                        </td>
                        <td class="font-mono-code">{{ $util['demand_code'] }}</td>
                        <td>
                            <div class="fw-medium">{{ $util['site_name'] }}</div>
                            <div class="text-muted small">{{ $util['project_name'] }}</div>
                        </td>
                        <td class="text-nowrap">{{ $util['date'] }}</td>
                        <td data-sort-value="{{ $util['total_amount'] }}" class="tabular-nums fw-semibold">{{ $util['total_amount_formatted'] }}</td>
                        <td>{{ $util['submitted_by'] }}</td>
                        <td><x-status-badge :status="$util['status']" /></td>
                        <td class="text-end od-actions-cell">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('utilizations.show', $util['id']) }}" class="btn btn-light border">Inspect</a>
                                @if(auth()->user()->canSubmitOperational() && ! auth()->user()->isSiteManager())
                                    <a href="{{ route('utilizations.edit', $util['id']) }}" class="btn btn-light border" title="Edit Utilization">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('utilizations.destroy', $util['id']) }}" method="post" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-light border text-danger" title="Delete Utilization"
                                            data-confirm="Delete utilization {{ $util['code'] }}? This cannot be undone."
                                            data-confirm-title="Delete Utilization" data-confirm-label="Delete" data-confirm-tone="danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-empty-state icon="bi-clipboard2-data" title="No utilization records" description="Approved demand utilizations will appear here." />
                        </td>
                    </tr>
                @endforelse
                <tr data-filter-empty class="d-none">
                    <td colspan="8">
                        <x-empty-state icon="bi-search" title="No matching utilizations" description="Adjust your search or status filter." />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-card>
@endsection
