@extends('layouts.app')

@section('title', $demand ? 'Edit Demand ' . $demand['code'] : 'New Demand')

@section('content')
@php
    $isEdit = $demand !== null;
    $isSiteManager = auth()->user()->isSiteManager();
    $formAction = $isEdit ? route('demands.update', $demand['id']) : route('demands.store');
    $breadcrumbs = [['label' => 'Demands', 'url' => route('demands.index')]];
    if ($isEdit) {
        $breadcrumbs[] = ['label' => $demand['code'], 'url' => route('demands.show', $demand['id'])];
    }
    $breadcrumbs[] = ['label' => $isEdit ? 'Edit' : 'New Demand'];
@endphp

<x-page-header
    pretitle="Money & Requests"
    :title="$isEdit ? 'Edit Demand ' . $demand['code'] : 'New Construction Demand'"
    :subtitle="$isEdit ? 'Update demand details and line items.' : 'Create a site-linked fund & material demand for approval.'"
    :breadcrumbs="$breadcrumbs"
/>

<form action="{{ $formAction }}" method="post" data-loading-form>
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-card title="Demand Information" class="mb-3">
                <div class="od-form-section">
                    <h3>Site &amp; Financial Details</h3>
                    <span class="text-muted small">Required fields marked *</span>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="demand_site" class="form-label required">Construction Site</label>
                        @php
                            $selSiteId = old('site_id', $demand?->site_id);
                            $selSite = $selSiteId ? collect($sites)->firstWhere('id', (int) $selSiteId) : null;
                        @endphp
                        <select id="demand_site" name="site_id" class="form-select" data-remote="sites" required>
                            <option value="">Select site...</option>
                            @if($selSite)
                                <option value="{{ $selSite['id'] }}" selected>{{ $selSite['code'] }} — {{ $selSite['name'] }} ({{ $selSite['project_name'] ?? '' }})</option>
                            @endif
                        </select>
                        <div class="form-text">The project is derived automatically from the selected site.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="demand_date" class="form-label required">Demand Date</label>
                        <input id="demand_date" type="date" name="date" class="form-control" value="{{ old('date', $demand?->getRawOriginal('date') ?? date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="demand_amount" class="form-label required">Requested Amount (PKR)</label>
                        <input id="demand_amount" type="number" step="any" min="0" name="amount" class="form-control tabular-nums" value="{{ old('amount', $demand?->getRawOriginal('amount')) }}" required>
                        <div class="form-text">Overridden by the line-item total when items are added.</div>
                    </div>
                    @if(! $isSiteManager)
                        <div class="col-12 col-md-4">
                            <label for="demand_approved" class="form-label">Approved Amount (PKR)</label>
                            <input id="demand_approved" type="number" step="any" min="0" name="approved_amount" class="form-control tabular-nums" value="{{ old('approved_amount', $demand?->getRawOriginal('approved_amount')) }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="demand_wallet" class="form-label">Wallet Carry-Over (PKR)</label>
                            <input id="demand_wallet" type="number" step="any" min="0" name="wallet_amount" class="form-control tabular-nums" value="{{ old('wallet_amount', $demand?->getRawOriginal('wallet_amount') ?? 0) }}">
                            <div class="form-text">Unused approved balance carried over from a previous demand — usually 0 for new demands.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="demand_payment" class="form-label">Payment Mode</label>
                            <input id="demand_payment" type="text" name="payment_mode" class="form-control" maxlength="100" value="{{ old('payment_mode', $demand?->getRawOriginal('payment_mode')) }}" placeholder="e.g., Bank Transfer">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="demand_status" class="form-label required">Status</label>
                            <select id="demand_status" name="status" class="form-select" required>
                                @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'closed' => 'Closed'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $demand?->getRawOriginal('status') ?? 'pending') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="col-12">
                        <label for="demand_desc" class="form-label">Description</label>
                        <textarea id="demand_desc" name="description" rows="3" class="form-control" maxlength="5000" placeholder="Demand justification and scope...">{{ old('description', $demand?->getRawOriginal('description')) }}</textarea>
                    </div>
                </div>
            </x-card>

            <x-card title="Demand Line Items" subtitle="Optional itemized breakdown — head, vendor, rate and quantity.">
                <datalist id="demandHeads">
                    @foreach(\App\Models\Setting::list('demands.categories') as $head)
                        <option value="{{ $head }}"></option>
                    @endforeach
                </datalist>
                <div data-item-rows>
                    <div class="d-flex flex-column gap-2 mb-2" data-item-list>
                        @foreach($items as $index => $item)
                            <div class="border rounded-3 p-3" style="background-color: var(--od-bg-subtle);" data-item-row data-item-index="{{ $index }}">
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-md-4">
                                        <label class="form-label required">Demand Head</label>
                                        <input type="text" name="items[{{ $index }}][head]" class="form-control form-control-sm" list="demandHeads" value="{{ $item->getRawOriginal('head') }}" maxlength="190" required>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label class="form-label">Vendor</label>
                                        <input type="text" name="items[{{ $index }}][vendor]" class="form-control form-control-sm" value="{{ $item->getRawOriginal('vendor') }}" maxlength="190">
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label required">Rate</label>
                                        <input type="number" step="any" min="0" name="items[{{ $index }}][rate]" class="form-control form-control-sm tabular-nums" value="{{ $item->getRawOriginal('rate') }}" required>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label required">Qty</label>
                                        <input type="number" step="any" min="0" name="items[{{ $index }}][quantity]" class="form-control form-control-sm tabular-nums" value="{{ $item->getRawOriginal('quantity') }}" required>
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
                                <div class="col-12 col-md-4">
                                    <label class="form-label required">Demand Head</label>
                                    <input type="text" name="items[__INDEX__][head]" class="form-control form-control-sm" list="demandHeads" maxlength="190" required>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Vendor</label>
                                    <input type="text" name="items[__INDEX__][vendor]" class="form-control form-control-sm" maxlength="190">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label required">Rate</label>
                                    <input type="number" step="any" min="0" name="items[__INDEX__][rate]" class="form-control form-control-sm tabular-nums" required>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label required">Qty</label>
                                    <input type="number" step="any" min="0" name="items[__INDEX__][quantity]" class="form-control form-control-sm tabular-nums" required>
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
            <x-card title="Submission">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving Demand...">
                        <i class="bi bi-check-lg"></i> {{ $isEdit ? 'Save Changes' : 'Create Demand' }}
                    </button>
                    <a href="{{ $isEdit ? route('demands.show', $demand['id']) : route('demands.index') }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-card>
        </div>
    </div>
</form>
@endsection
