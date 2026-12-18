@extends('layouts.app')

@section('title', $utilization ? 'Edit Utilization ' . $utilization['code'] : 'New Utilization')

@section('content')
@php
    $isEdit = $utilization !== null;
    $isSiteManager = auth()->user()->isSiteManager();
    $formAction = $isEdit ? route('utilizations.update', $utilization['id']) : route('utilizations.store');
    $breadcrumbs = [['label' => 'Utilizations', 'url' => route('utilizations.index')]];
    if ($isEdit) {
        $breadcrumbs[] = ['label' => $utilization['code'], 'url' => route('utilizations.show', $utilization['id'])];
    }
    $breadcrumbs[] = ['label' => $isEdit ? 'Edit' : 'New Utilization'];
@endphp

<x-page-header
    pretitle="Money & Requests"
    :title="$isEdit ? 'Edit Utilization ' . $utilization['code'] : 'New Resource Utilization'"
    :subtitle="$isEdit ? 'Update utilization details and line items.' : 'Record site-level consumption against an approved demand.'"
    :breadcrumbs="$breadcrumbs"
/>

<form action="{{ $formAction }}" method="post" data-loading-form>
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-card title="Utilization Information" class="mb-3">
                <div class="od-form-section">
                    <h3>Demand Linkage &amp; Summary</h3>
                    <span class="text-muted small">Required fields marked *</span>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="util_demand" class="form-label required">Linked Demand</label>
                        @php
                            $selDemandId = old('demand_id', $utilization?->demand_id);
                        @endphp
                        <select id="util_demand" name="demand_id" class="form-select" data-remote="demands" required>
                            <option value="">Select approved demand...</option>
                            @if($selDemandId)
                                <option value="{{ $selDemandId }}" selected>Loading...</option>
                            @endif
                        </select>
                        <div class="form-text">Site and project are derived automatically from the demand.</div>
                        <div id="utilBalanceHint" class="form-text fw-semibold text-primary d-none"></div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="util_date" class="form-label required">Utilization Date</label>
                        <input id="util_date" type="date" name="date" class="form-control" value="{{ old('date', $utilization?->getRawOriginal('date') ?? date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="util_amount" class="form-label required">Total Utilized (PKR)</label>
                        <input id="util_amount" type="number" step="any" min="0" name="total_amount" class="form-control tabular-nums" value="{{ old('total_amount', $utilization?->getRawOriginal('total_amount')) }}" required>
                        <div class="form-text">Overridden by the line-item total when items are added.</div>
                    </div>
                    @if(! $isSiteManager)
                        <div class="col-12 col-md-6">
                            <label for="util_status" class="form-label required">Status</label>
                            <select id="util_status" name="status" class="form-select" required>
                                @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'closed' => 'Closed'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $utilization?->getRawOriginal('status') ?? 'pending') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="col-12">
                        <label for="util_desc" class="form-label">Description</label>
                        <textarea id="util_desc" name="description" rows="3" class="form-control" maxlength="5000" placeholder="Utilization notes and justification...">{{ old('description', $utilization?->getRawOriginal('description')) }}</textarea>
                    </div>
                </div>
            </x-card>

            <x-card title="Utilization Line Items" subtitle="Optional itemized breakdown consumed against the demand.">
                <div data-item-rows>
                    <div class="d-flex flex-column gap-2 mb-2" data-item-list>
                        @foreach($items as $index => $item)
                            <div class="border rounded-3 p-3" style="background-color: var(--od-bg-subtle);" data-item-row data-item-index="{{ $index }}">
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-md-3">
                                        <label class="form-label required">Demand Head</label>
                                        <input type="text" name="items[{{ $index }}][head]" class="form-control form-control-sm" value="{{ $item->getRawOriginal('head') }}" maxlength="190" required>
                                    </div>
                                    <div class="col-12 col-md-2">
                                        <label class="form-label">Vendor</label>
                                        <input type="text" name="items[{{ $index }}][vendor]" class="form-control form-control-sm" value="{{ $item->getRawOriginal('vendor') }}" maxlength="190">
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label">Date</label>
                                        <input type="date" name="items[{{ $index }}][date]" class="form-control form-control-sm" value="{{ $item->getRawOriginal('date') }}">
                                    </div>
                                    <div class="col-6 col-md-1">
                                        <label class="form-label required">Rate</label>
                                        <input type="number" step="any" min="0" name="items[{{ $index }}][rate]" class="form-control form-control-sm tabular-nums" value="{{ $item->getRawOriginal('rate') }}" required>
                                    </div>
                                    <div class="col-6 col-md-1">
                                        <label class="form-label required">Qty</label>
                                        <input type="number" step="any" min="0" name="items[{{ $index }}][quantity]" class="form-control form-control-sm tabular-nums" value="{{ $item->getRawOriginal('quantity') }}" required>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label">Notes</label>
                                        <input type="text" name="items[{{ $index }}][description]" class="form-control form-control-sm" value="{{ $item->getRawOriginal('description') }}" maxlength="2000">
                                    </div>
                                    <div class="col-12 col-md-1 text-end">
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-remove-item-row title="Remove item">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <template data-item-row-template>
                        <div class="border rounded-3 p-3" style="background-color: var(--od-bg-subtle);" data-item-row>
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-3">
                                    <label class="form-label required">Demand Head</label>
                                    <input type="text" name="items[__INDEX__][head]" class="form-control form-control-sm" maxlength="190" required>
                                </div>
                                <div class="col-12 col-md-2">
                                    <label class="form-label">Vendor</label>
                                    <input type="text" name="items[__INDEX__][vendor]" class="form-control form-control-sm" maxlength="190">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label">Date</label>
                                    <input type="date" name="items[__INDEX__][date]" class="form-control form-control-sm">
                                </div>
                                <div class="col-6 col-md-1">
                                    <label class="form-label required">Rate</label>
                                    <input type="number" step="any" min="0" name="items[__INDEX__][rate]" class="form-control form-control-sm tabular-nums" required>
                                </div>
                                <div class="col-6 col-md-1">
                                    <label class="form-label required">Qty</label>
                                    <input type="number" step="any" min="0" name="items[__INDEX__][quantity]" class="form-control form-control-sm tabular-nums" required>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label">Notes</label>
                                    <input type="text" name="items[__INDEX__][description]" class="form-control form-control-sm" maxlength="2000">
                                </div>
                                <div class="col-12 col-md-1 text-end">
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-remove-item-row title="Remove item">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <button type="button" class="btn btn-sm btn-primary" data-add-item-row>
                        <i class="bi bi-plus-lg"></i> Add Line Item
                    </button>
                </div>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            <div id="demandPreviewCard" class="d-none mb-3">
                <x-card title="Selected Demand" subtitle="Live preview of the linked demand">
                    <div id="demandPreviewBody"></div>
                </x-card>
            </div>

            <x-card title="Submission">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving Utilization...">
                        <i class="bi bi-check-lg"></i> {{ $isEdit ? 'Save Changes' : 'Create Utilization' }}
                    </button>
                    <a href="{{ $isEdit ? route('utilizations.show', $utilization['id']) : route('utilizations.index') }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-card>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const select = document.getElementById('util_demand');
    const card = document.getElementById('demandPreviewCard');
    const body = document.getElementById('demandPreviewBody');
    const balanceHint = document.getElementById('utilBalanceHint');
    if (!select || !card || !body) {
        return;
    }

    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[ch]));
    const fmt = (value) => 'PKR ' + Number(value || 0).toLocaleString('en-US');

    const render = (demand) => {
        if (!demand) {
            card.classList.add('d-none');
            if (balanceHint) {
                balanceHint.classList.add('d-none');
            }
            return;
        }

        const balance = demand.approved_amount === null
            ? null
            : Math.max(0, demand.approved_amount - demand.utilized);

        if (balanceHint) {
            balanceHint.textContent = balance === null
                ? 'Remaining balance: not set on this demand'
                : 'Remaining balance: ' + fmt(balance);
            balanceHint.classList.remove('d-none');
        }

        const rows = (demand.items || []).map((item) => `
            <div class="d-flex justify-content-between small border-bottom py-1">
                <span>${esc(item.head)}${item.vendor ? ' <span class="text-muted">· ' + esc(item.vendor) + '</span>' : ''}</span>
                <span class="tabular-nums fw-semibold">${fmt(item.amount)}</span>
            </div>
        `).join('');

        body.innerHTML = `
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="font-mono-code fw-bold text-primary">${esc(demand.code)}</div>
                    <div class="fw-semibold small">${esc(demand.site_name)}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">${esc(demand.project_name)}</div>
                </div>
                <span class="badge ${demand.status === 'approved' ? 'bg-success' : 'bg-secondary'} text-uppercase">${esc(demand.status)}</span>
            </div>
            <dl class="row small gy-1 mb-2">
                <dt class="col-6 text-muted">Requested</dt>
                <dd class="col-6 text-end tabular-nums mb-0">${fmt(demand.amount)}</dd>
                <dt class="col-6 text-muted">Approved</dt>
                <dd class="col-6 text-end tabular-nums mb-0">${demand.approved_amount === null ? '—' : fmt(demand.approved_amount)}</dd>
                <dt class="col-6 text-muted">Already Utilized</dt>
                <dd class="col-6 text-end tabular-nums mb-0">${fmt(demand.utilized)}</dd>
                <dt class="col-6 text-muted">Remaining</dt>
                <dd class="col-6 text-end tabular-nums fw-bold mb-0 ${balance !== null && balance > 0 ? 'text-primary' : 'text-muted'}">${balance === null ? '—' : fmt(balance)}</dd>
                ${demand.payment_mode ? `<dt class="col-6 text-muted">Payment Mode</dt><dd class="col-6 text-end mb-0">${esc(demand.payment_mode)}</dd>` : ''}
            </dl>
            ${rows ? `<div class="border-top pt-2 mt-1" style="max-height: 180px; overflow-y: auto;">${rows}</div>` : ''}
        `;
        card.classList.remove('d-none');
    };

    const fetchDetails = async (demandId) => {
        if (!demandId) {
            render(null);
            return;
        }

        try {
            const response = await fetch(`{{ url('/demands') }}/${demandId}/details`, {
                headers: { 'Accept': 'application/json' },
            });
            if (!response.ok) {
                throw new Error('Failed to load demand details');
            }
            const data = await response.json();
            render(data);

            // Update the Select2 option text if it was a placeholder
            const option = select.querySelector(`option[value="${demandId}"]`);
            if (option && option.textContent === 'Loading...') {
                option.textContent = `${data.code} — ${data.site_name} (${data.project_name}) [${data.status}]`;
            }
        } catch (error) {
            console.error('Error fetching demand details:', error);
            render(null);
        }
    };

    if (window.jQuery) {
        window.jQuery(select).on('change', () => {
            fetchDetails(select.value);
        });
    } else {
        select.addEventListener('change', () => {
            fetchDetails(select.value);
        });
    }

    if (select.value) {
        fetchDetails(select.value);
    }
});
</script>
@endpush
