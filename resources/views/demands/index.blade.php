@extends('layouts.app')

@section('title', 'Demands')

@section('content')
<x-page-header
    pretitle="Money & Requests"
    title="Construction Demands"
    subtitle="Site-linked fund & material demands with approval workflow and wallet balances."
    :count="count($demands)"
    :breadcrumbs="[['label' => 'Demands']]"
>
    <x-slot:actions>
        @if(! auth()->user()->isSiteManager())
            <a href="{{ route('demands.ledger') }}" class="btn btn-light border">
                <i class="bi bi-journal-text"></i> Demand Ledger
            </a>
            <a href="{{ route('export.csv', 'demands') }}" class="btn btn-light border">
                <i class="bi bi-download"></i> CSV
            </a>
        @endif
        @if(auth()->user()->canSubmitOperational())
            <a href="{{ route('demands.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New Demand
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

<x-card :noPadding="true">
    <x-table-toolbar tableSelector="#demandsTable" searchPlaceholder="Search demand code, site, project, creator..." :summary="count($demands) . ' demands'">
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
        <table id="demandsTable" class="table od-table" data-sortable-table>
            <thead>
                <tr>
                    <th>Demand Code</th>
                    <th>Site &amp; Project</th>
                    <th>Date</th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="3">Requested <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="4">Approved <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th>Remaining Balance</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($demands as $demand)
                    <tr data-filter-row
                        data-status="{{ strtolower($demand['status']) }}"
                        data-search="{{ $demand['code'] }} {{ $demand['site_name'] }} {{ $demand['project_name'] }} {{ $demand['created_by'] }}">
                        <td>
                            <a href="{{ route('demands.show', $demand['id']) }}" class="font-mono-code fw-semibold text-decoration-none">{{ $demand['code'] }}</a>
                            <div class="text-muted small">{{ $demand['items_count'] }} line items</div>
                        </td>
                        <td>
                            <div class="fw-medium">{{ $demand['site_name'] }}</div>
                            <div class="text-muted small">{{ $demand['project_name'] }}</div>
                        </td>
                        <td class="text-nowrap">{{ $demand['date'] }}</td>
                        <td data-sort-value="{{ $demand['amount'] }}" class="tabular-nums fw-semibold">{{ $demand['amount_formatted'] }}</td>
                        <td data-sort-value="{{ $demand['approved_amount'] }}" class="tabular-nums">{{ $demand['approved_amount_formatted'] }}</td>
                        <td class="tabular-nums fw-semibold {{ $demand['balance'] > 0 ? 'text-primary' : 'text-muted' }}">{{ $demand['balance_formatted'] }}</td>
                        <td><x-status-badge :status="$demand['status']" /></td>
                        <td class="text-end od-actions-cell">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('demands.show', $demand['id']) }}" class="btn btn-light border">Details</a>
                                @if(auth()->user()->canSubmitOperational() && ! auth()->user()->isSiteManager())
                                    <a href="{{ route('demands.edit', $demand['id']) }}" class="btn btn-light border" title="Edit Demand">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('demands.destroy', $demand['id']) }}" method="post" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-light border text-danger" title="Delete Demand"
                                            data-confirm="Delete demand {{ $demand['code'] }}? This cannot be undone."
                                            data-confirm-title="Delete Demand" data-confirm-label="Delete" data-confirm-tone="danger">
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
                            <x-empty-state icon="bi-receipt-cutoff" title="No demands available" description="Demands will appear here once they are created." />
                        </td>
                    </tr>
                @endforelse
                <tr data-filter-empty class="d-none">
                    <td colspan="8">
                        <x-empty-state icon="bi-search" title="No matching demands" description="Adjust your search query or status filter." />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-card>
@endsection
