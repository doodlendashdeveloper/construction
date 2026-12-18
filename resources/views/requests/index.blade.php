@extends('layouts.app')

@section('title', 'Site Requests')

@section('content')
<x-page-header
    pretitle="Planning & Workflow"
    title="Site Requests"
    subtitle="Field submissions for material, equipment, technical clarification, and safety approvals routed to Project Managers."
    :count="count($requests)"
    :breadcrumbs="[['label' => 'Site Requests']]"
>
    <x-slot:actions>
        @if(! auth()->user()->isSiteManager())
            <a href="{{ route('export.csv', 'requests') }}" class="btn btn-light border">
                <i class="bi bi-download"></i> CSV
            </a>
        @endif
        @if(auth()->user()->canSubmitOperational())
            <a href="{{ route('requests.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New Site Request
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

<x-card :noPadding="true">
    <x-table-toolbar tableSelector="#requestsTable" searchPlaceholder="Search request code, title, site, requester..." :summary="count($requests) . ' requests'">
        <x-slot:filters>
            <select class="form-select form-select-sm w-auto" data-filter-select="status" aria-label="Filter by status">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
            <select class="form-select form-select-sm w-auto" data-filter-select="category" aria-label="Filter by category">
                <option value="">All Categories</option>
                <option value="Equipment">Equipment</option>
                <option value="Technical RFI">Technical RFI</option>
                <option value="Safety">Safety</option>
                <option value="Manpower">Manpower</option>
            </select>
        </x-slot:filters>
    </x-table-toolbar>

    <div class="od-table-wrap">
        <table id="requestsTable" class="table od-table" data-sortable-table>
            <thead>
                <tr>
                    <th>Request</th>
                    <th>Category</th>
                    <th>Site</th>
                    <th>Requested By</th>
                    <th>PM Reviewer</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                    <tr data-filter-row
                        data-status="{{ strtolower($req['status']) }}"
                        data-category="{{ $req['category'] }}"
                        data-search="{{ $req['code'] }} {{ $req['title'] }} {{ $req['site_name'] }} {{ $req['requested_by'] }} {{ $req['category'] }}">
                        <td>
                            <a href="{{ route('requests.show', $req['id']) }}" class="fw-semibold text-decoration-none text-dark">{{ $req['title'] }}</a>
                            <div class="text-muted small">
                                <span class="font-mono-code text-primary">{{ $req['code'] }}</span> &middot; Submitted {{ $req['submitted_at'] }}
                            </div>
                        </td>
                        <td><span class="od-badge od-badge-neutral">{{ $req['category'] }}</span></td>
                        <td>{{ $req['site_name'] }}</td>
                        <td>{{ $req['requested_by'] }}</td>
                        <td>{{ $req['reviewer_name'] ?? 'Awaiting Assignment' }}</td>
                        <td><x-status-badge :status="$req['status']" /></td>
                        <td class="text-end od-actions-cell">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('requests.show', $req['id']) }}" class="btn btn-light border">Review</a>
                                @if($req['status'] === 'pending' && auth()->user()->canSubmitOperational() && ! auth()->user()->isSiteManager())
                                    <a href="{{ route('requests.edit', $req['id']) }}" class="btn btn-light border" title="Edit Request">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('requests.destroy', $req['id']) }}" method="post" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-light border text-danger" title="Delete Request"
                                            data-confirm="Delete request {{ $req['code'] }}? Its attachments will also be removed."
                                            data-confirm-title="Delete Request" data-confirm-label="Delete" data-confirm-tone="danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="bi-inbox" title="No site requests submitted" description="Submit a request to route it for PM approval." />
                        </td>
                    </tr>
                @endforelse
                <tr data-filter-empty class="d-none">
                    <td colspan="7">
                        <x-empty-state icon="bi-search" title="No matching requests" description="Adjust your filters to see matching site requests." />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-card>
@endsection
