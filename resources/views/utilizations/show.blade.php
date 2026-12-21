@extends('layouts.app')

@section('title', $utilization['code'] . ' — Utilization Details')

@section('content')
<x-page-header
    :title="'Utilization ' . $utilization['code']"
    :subtitle="'Against Demand ' . $utilization['demand_code'] . ' · ' . $utilization['site_name'] . ' · Date: ' . $utilization['date']"
    :breadcrumbs="[
        ['label' => 'Utilizations', 'url' => route('utilizations.index')],
        ['label' => $utilization['code']]
    ]"
>
    <x-slot:actions>
        <x-status-badge :status="$utilization['status']" />
        @if(auth()->user()->canApproveOperationally())
            <a href="{{ route('utilizations.edit', $utilization['id']) }}" class="btn btn-light border">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <form action="{{ route('utilizations.destroy', $utilization['id']) }}" method="post" class="d-inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-light border text-danger"
                    data-confirm="Delete utilization {{ $utilization['code'] }}? This cannot be undone."
                    data-confirm-title="Delete Utilization" data-confirm-label="Delete" data-confirm-tone="danger">
                    <i class="bi bi-trash"></i> Delete
                </button>
            </form>
        @endif
        <a href="{{ route('utilizations.index') }}" class="btn btn-light border">Back to Utilizations</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <x-card title="Utilized Resource Line Items" :noPadding="true">
            <div class="od-table-wrap">
                <table class="table od-table">
                    <thead>
                        <tr>
                            <th>Demand Head</th>
                            <th>Vendor</th>
                            <th>Date</th>
                            <th class="text-end">Rate</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item['head'] }}</div>
                                    <div class="text-muted small">{{ $item['description'] }}</div>
                                </td>
                                <td class="text-secondary">{{ $item['vendor'] ?? '—' }}</td>
                                <td class="text-nowrap small">{{ $item['date'] }}</td>
                                <td class="text-end tabular-nums">{{ $item['rate'] }}</td>
                                <td class="text-end tabular-nums">{{ $item['quantity'] }}</td>
                                <td class="text-end tabular-nums fw-semibold">{{ $item['amount'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>

    <div class="col-12 col-lg-4">
        <x-card title="Utilization Summary">
            <dl class="row small gy-2 mb-0">
                <dt class="col-5 text-muted">Total Utilized</dt>
                <dd class="col-7 fw-bold tabular-nums mb-0">{{ $utilization['total_amount_formatted'] }}</dd>

                <dt class="col-5 text-muted">Linked Demand</dt>
                <dd class="col-7 font-mono-code mb-0">{{ $utilization['demand_code'] }}</dd>

                <dt class="col-5 text-muted">Submitted By</dt>
                <dd class="col-7 mb-0">{{ $utilization['submitted_by'] }}</dd>

                <dt class="col-5 text-muted">Reviewed By</dt>
                <dd class="col-7 mb-0">{{ $utilization['approved_by'] ?? 'Pending Review' }}</dd>

                <dt class="col-5 text-muted">Notes</dt>
                <dd class="col-7 text-secondary mb-0">{{ $utilization['description'] }}</dd>

                @if(!empty($utilization->review_remarks))
                    <dt class="col-5 text-muted">Review Remarks</dt>
                    <dd class="col-7 text-secondary mb-0">{{ $utilization->review_remarks }}</dd>
                @endif
            </dl>

            @php
                $canReviewUtilization = $utilization->status === 'pending'
                    && auth()->user()->canApproveOperationally()
                    && auth()->user()->canAccessSite((int) $utilization->site_id);
            @endphp

            @if($canReviewUtilization && auth()->id() !== $utilization->user_id)
                <form action="{{ route('utilizations.review', $utilization->id) }}" method="post" data-loading-form class="mt-3 pt-3 border-top">
                    @csrf
                    <input type="hidden" name="decision" value="">
                    <div class="mb-3">
                        <label for="utilization_review_remarks" class="form-label required small">Review Remarks</label>
                        <textarea id="utilization_review_remarks" name="review_remarks" rows="3" class="form-control" maxlength="2000" placeholder="Enter mandatory review remarks..." required>{{ old('review_remarks') }}</textarea>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success btn-sm"
                            onclick="this.form.querySelector('input[name=decision]').value='approved'"
                            data-confirm="Approve this utilization?" data-confirm-title="Approve Utilization" data-confirm-label="Approve" data-confirm-tone="success">
                            <i class="bi bi-check-lg"></i> Approve Utilization
                        </button>
                        <button type="submit" class="btn btn-outline-danger btn-sm"
                            onclick="this.form.querySelector('input[name=decision]').value='rejected'"
                            data-confirm="Reject this utilization? Ensure remarks explain the reason." data-confirm-title="Reject Utilization" data-confirm-label="Reject" data-confirm-tone="danger">
                            <i class="bi bi-x-lg"></i> Reject Utilization
                        </button>
                    </div>
                </form>
            @elseif($utilization->status === 'pending')
                <div class="alert alert-light border small mt-3 mb-0">Awaiting review.</div>
            @endif
        </x-card>
    </div>
</div>
@endsection
