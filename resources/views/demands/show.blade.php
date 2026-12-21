@extends('layouts.app')

@section('title', $demand['code'] . ' — Demand Details')

@section('content')
<x-page-header
    :title="'Demand ' . $demand['code']"
    :subtitle="$demand['site_name'] . ' · ' . $demand['project_name'] . ' · Date: ' . $demand['date']"
    :breadcrumbs="[
        ['label' => 'Demands', 'url' => route('demands.index')],
        ['label' => $demand['code']]
    ]"
>
    <x-slot:actions>
        <x-status-badge :status="$demand['status']" />
        @if(auth()->user()->canApproveOperationally())
            <a href="{{ route('demands.edit', $demand['id']) }}" class="btn btn-light border">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <form action="{{ route('demands.destroy', $demand['id']) }}" method="post" class="d-inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-light border text-danger"
                    data-confirm="Delete demand {{ $demand['code'] }}? This cannot be undone."
                    data-confirm-title="Delete Demand" data-confirm-label="Delete" data-confirm-tone="danger">
                    <i class="bi bi-trash"></i> Delete
                </button>
            </form>
        @endif
        <a href="{{ route('demands.index') }}" class="btn btn-light border">Back to Demands</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-stat-card label="Requested Amount" :value="$demand['amount_formatted']" icon="bi-receipt" tone="primary" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Approved Amount" :value="$demand['approved_amount_formatted']" icon="bi-check2-square" tone="success" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Site Wallet Carry-Over" :value="$demand['wallet_formatted']" icon="bi-wallet2" tone="info" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Remaining Balance" :value="$demand['balance_formatted']" icon="bi-cash-stack" tone="amber" />
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <x-card title="Demand Line Items" :noPadding="true" class="mb-3">
            <div class="od-table-wrap">
                <table class="table od-table">
                    <thead>
                        <tr>
                            <th>Demand Head</th>
                            <th>Vendor</th>
                            <th class="text-end">Rate</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td class="fw-semibold">{{ $item['head'] }}</td>
                                <td class="text-secondary">{{ $item['vendor'] ?? '—' }}</td>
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
        <x-card title="Authorization & History">
            <dl class="row small gy-2 mb-0">
                <dt class="col-5 text-muted">Created By</dt>
                <dd class="col-7 fw-semibold mb-0">{{ $demand['created_by'] }}</dd>

                <dt class="col-5 text-muted">Payment Mode</dt>
                <dd class="col-7 mb-0">{{ $demand['payment_mode'] }}</dd>

                <dt class="col-5 text-muted">Reviewed By</dt>
                <dd class="col-7 mb-0">{{ $demand['approved_by'] ?? 'Pending' }}</dd>

                <dt class="col-5 text-muted">Description</dt>
                <dd class="col-7 text-secondary mb-0">{{ $demand['description'] }}</dd>

                @if(!empty($demand->review_remarks))
                    <dt class="col-5 text-muted">Review Remarks</dt>
                    <dd class="col-7 text-secondary mb-0">{{ $demand->review_remarks }}</dd>
                @endif
            </dl>

            @php
                $canReviewDemand = $demand->status === 'pending'
                    && auth()->user()->canApproveOperationally()
                    && auth()->user()->canAccessSite((int) $demand->site_id);
            @endphp

            @if($canReviewDemand && auth()->id() !== $demand->created_by_user_id)
                <form action="{{ route('demands.review', $demand->id) }}" method="post" data-loading-form class="mt-3 pt-3 border-top">
                    @csrf
                    <input type="hidden" name="decision" value="">
                    <div class="mb-2">
                        <label for="demand_approved_amount" class="form-label small">Approved Amount (PKR)</label>
                        <input id="demand_approved_amount" type="number" step="any" min="0" name="approved_amount" class="form-control form-control-sm tabular-nums" value="{{ old('approved_amount', $demand->amount) }}">
                        <div class="form-text">Defaults to the full requested amount — lower it for partial approval.</div>
                    </div>
                    <div class="mb-3">
                        <label for="demand_review_remarks" class="form-label required small">Review Remarks</label>
                        <textarea id="demand_review_remarks" name="review_remarks" rows="3" class="form-control" maxlength="2000" placeholder="Enter mandatory review remarks..." required>{{ old('review_remarks') }}</textarea>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success btn-sm"
                            onclick="this.form.querySelector('input[name=decision]').value='approved'"
                            data-confirm="Approve this demand?" data-confirm-title="Approve Demand" data-confirm-label="Approve" data-confirm-tone="success">
                            <i class="bi bi-check-lg"></i> Approve Demand
                        </button>
                        <button type="submit" class="btn btn-outline-danger btn-sm"
                            onclick="this.form.querySelector('input[name=decision]').value='rejected'"
                            data-confirm="Reject this demand? Ensure remarks explain the reason." data-confirm-title="Reject Demand" data-confirm-label="Reject" data-confirm-tone="danger">
                            <i class="bi bi-x-lg"></i> Reject Demand
                        </button>
                    </div>
                </form>
            @elseif($demand->status === 'pending')
                <div class="alert alert-light border small mt-3 mb-0">Awaiting review.</div>
            @endif
        </x-card>
    </div>
</div>
@endsection
