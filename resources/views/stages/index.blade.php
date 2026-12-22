@extends('layouts.app')

@section('title', 'Construction Stages')

@section('content')
<x-page-header
    pretitle="Planning & Workflow"
    title="Construction Stages"
    subtitle="Track lifecycle phases and stages across sites — delays are flagged automatically."
    :count="count($siteStageCards)"
    :breadcrumbs="[['label' => 'Construction Stages']]"
>
    <x-slot:actions>
        <button type="button" class="btn btn-light border" id="toggleAllSites">
            <i class="bi bi-arrows-expand"></i> <span>Expand All</span>
        </button>
        @if(auth()->user()->canActOnAnyStage())
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#stageProgressModal">
                <i class="bi bi-pencil-square"></i> Update Stage Progress
            </button>
        @endif
    </x-slot:actions>
</x-page-header>

{{-- Summary Stats --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-stat-card label="Sites Tracked" :value="$stageStats['sites']" icon="bi-geo-alt" tone="primary" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Delayed Stages" :value="$stageStats['delayed']" icon="bi-exclamation-triangle" tone="danger" :meta="$stageStats['delayed'] > 0 ? 'Requires acknowledgement' : 'All on schedule'" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Active Stages" :value="$stageStats['active']" icon="bi-arrow-repeat" tone="info" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Completed Stages" :value="$stageStats['completed']" icon="bi-check2-circle" tone="success" />
    </div>
</div>

{{-- Filter Toolbar --}}
<div class="od-table-toolbar mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="flex-grow-1" style="min-width: 220px; max-width: 360px;">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="search" id="siteStageSearch" class="form-control border-start-0" placeholder="Search site or project..." aria-label="Search sites">
            </div>
        </div>
        <select id="siteStageFilter" class="form-select form-select-sm w-auto" aria-label="Filter sites">
            <option value="">All sites</option>
            <option value="delay">Has delays</option>
            <option value="active">Work in progress</option>
        </select>
        <div class="btn-group btn-group-sm" role="group" aria-label="View mode">
            <button type="button" class="btn btn-light border active" id="viewCardsBtn" title="Card view">
                <i class="bi bi-grid-3x3-gap"></i> <span class="d-none d-md-inline">Cards</span>
            </button>
            <button type="button" class="btn btn-light border" id="viewMatrixBtn" title="Matrix view">
                <i class="bi bi-table"></i> <span class="d-none d-md-inline">Matrix</span>
            </button>
        </div>
        <span class="text-muted small ms-auto" id="siteStageCount"></span>
    </div>
</div>

{{-- Site Stage Cards --}}
<div class="d-flex flex-column gap-3 mb-4" id="siteStageList">
    @forelse($siteStageCards as $siteCard)
        @php
            $hasAttention = $siteCard['delay_count'] > 0 || $siteCard['active_count'] > 0;
            $collapseId = 'siteStages-' . $siteCard['site_id'];
        @endphp
        <div class="od-card site-stage-card"
             data-search="{{ strtolower($siteCard['site_name'] . ' ' . $siteCard['site_code'] . ' ' . $siteCard['project_name']) }}"
             data-delay="{{ $siteCard['delay_count'] > 0 ? '1' : '0' }}"
             data-active="{{ $siteCard['active_count'] > 0 ? '1' : '0' }}">
            <div class="od-card-header">
                <div>
                    <h2 class="od-card-title d-flex align-items-center gap-2 flex-wrap">
                        {{ $siteCard['site_name'] }}
                        <span class="font-mono-code text-muted fw-normal">({{ $siteCard['site_code'] }})</span>
                        @if($siteCard['delay_count'] > 0)
                            <span class="badge bg-danger">{{ $siteCard['delay_count'] }} delayed</span>
                        @endif
                        @if($siteCard['active_count'] > 0)
                            <span class="badge bg-info text-dark">{{ $siteCard['active_count'] }} active</span>
                        @endif
                        @if(($siteCard['awaiting_count'] ?? 0) > 0)
                            <span class="badge bg-warning text-dark">{{ $siteCard['awaiting_count'] }} awaiting approval</span>
                        @endif
                    </h2>
                    <div class="text-muted small">Project: {{ $siteCard['project_name'] }}</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('sites.show', $siteCard['site_id']) }}" class="btn btn-sm btn-light border">Open Site</a>
                    <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}" aria-expanded="{{ $hasAttention ? 'true' : 'false' }}" aria-controls="{{ $collapseId }}">
                        <i class="bi bi-chevron-down"></i>
                    </button>
                </div>
            </div>
            <div class="collapse {{ $hasAttention ? 'show' : '' }}" id="{{ $collapseId }}">
                <div class="od-card-body">
                    <x-stage-stepper
                        :stages="$siteCard['stages']"
                        :site-id="$siteCard['site_id']"
                        :site-code="$siteCard['site_code']"
                        :site-name="$siteCard['site_name']"
                        quick-modal-id="stageQuickModal"
                        delay-modal-id="stageDelayAckModal"
                    />
                </div>
            </div>
        </div>
    @empty
        <x-card>
            <x-empty-state icon="bi-diagram-3" title="No stage records" description="Construction stages for active sites will appear here." />
        </x-card>
    @endforelse
    <div class="od-card d-none" id="siteStageEmpty">
        <div class="od-card-body">
            <x-empty-state icon="bi-search" title="No matching sites" description="Try a different search term or filter." />
        </div>
    </div>
</div>

{{-- Compact Matrix View — all sites x all stages at a glance --}}
@php
    $matrixStages = collect(\App\Models\SiteStage::configuredStages())
        ->sortBy('order')
        ->map(fn (array $meta, string $key): array => ['key' => $key, 'label' => $meta['label']])
        ->values();
@endphp

<div class="od-card d-none" id="stageMatrixView">
    <div class="od-card-body p-0">
        <div class="od-table-wrap">
            <table class="table od-table mb-0">
                <thead>
                    <tr>
                        <th style="min-width: 200px;">Site</th>
                        @foreach($matrixStages as $mStage)
                            <th class="text-center" style="min-width: 90px;" title="{{ $mStage['label'] }}">{{ $mStage['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($siteStageCards as $siteCard)
                        @php
                            $stageByKey = collect($siteCard['stages'])->keyBy('key');
                        @endphp
                        <tr data-matrix-row
                            data-search="{{ strtolower($siteCard['site_name'] . ' ' . $siteCard['site_code'] . ' ' . $siteCard['project_name']) }}"
                            data-delay="{{ $siteCard['delay_count'] > 0 ? '1' : '0' }}"
                            data-active="{{ $siteCard['active_count'] > 0 ? '1' : '0' }}">
                            <td>
                                <div class="fw-semibold">{{ $siteCard['site_name'] }}</div>
                                <div class="text-muted small">
                                    <span class="font-mono-code">{{ $siteCard['site_code'] }}</span> &middot; {{ $siteCard['project_name'] }}
                                </div>
                            </td>
                            @foreach($matrixStages as $mStage)
                                @php $st = $stageByKey->get($mStage['key']); @endphp
                                <td class="text-center align-middle" style="min-width: 90px;">
                                    @if($st)
                                        <x-status-badge :status="$st['status']" />
                                        <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                            {{ $st['progress'] }}%
                                            @if($st['is_overdue'])
                                                <span class="text-danger fw-semibold">+{{ $st['delay_days'] }}d</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Stage Transition History --}}
<x-card title="Stage Transition History" subtitle="Immutable audit log of stage status and completion updates" :noPadding="true">
    <div class="od-table-wrap">
        <table class="table od-table" data-paginate>
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Site</th>
                    <th>Stage</th>
                    <th>Transition</th>
                    <th>Progress</th>
                    <th>Authorized By</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stageHistory as $history)
                    <tr>
                        <td class="text-nowrap small text-muted">{{ $history['created_at'] }}</td>
                        <td class="fw-medium">{{ $history['site_name'] }}</td>
                        <td><span class="od-badge od-badge-neutral">{{ $history['stage_label'] }}</span></td>
                        <td>
                            <x-status-badge :status="$history['from_status']" />
                            <i class="bi bi-arrow-right mx-1 text-muted"></i>
                            <x-status-badge :status="$history['to_status']" />
                        </td>
                        <td class="tabular-nums">{{ $history['from_progress'] }}% &rarr; <strong>{{ $history['to_progress'] }}%</strong></td>
                        <td>{{ $history['actor'] }}</td>
                        <td class="text-secondary small">{{ $history['remarks'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="bi-clock-history" title="No stage changes recorded" description="Stage transition records will appear here once updates occur." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

<x-progress-update-modal :sites="$progressSites" modal-id="stageProgressModal" />
<x-stage-quick-modal modal-id="stageQuickModal" />
<x-delay-acknowledge-modal modal-id="stageDelayAckModal" />
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('siteStageSearch');
    const filterSelect = document.getElementById('siteStageFilter');
    const countEl = document.getElementById('siteStageCount');
    const toggleAllBtn = document.getElementById('toggleAllSites');
    const cards = Array.from(document.querySelectorAll('.site-stage-card'));
    const emptyEl = document.getElementById('siteStageEmpty');
    const siteStageList = document.getElementById('siteStageList');
    const matrixView = document.getElementById('stageMatrixView');
    const matrixRows = Array.from(document.querySelectorAll('#stageMatrixView tbody tr[data-matrix-row]'));
    const viewCardsBtn = document.getElementById('viewCardsBtn');
    const viewMatrixBtn = document.getElementById('viewMatrixBtn');
    let viewMode = 'cards';

    const matchesFilters = (el) => {
        const term = (searchInput?.value || '').trim().toLowerCase();
        const filter = filterSelect?.value || '';
        const matchesTerm = !term || (el.getAttribute('data-search') || '').includes(term);
        const matchesFilter = !filter || el.getAttribute('data-' + filter) === '1';
        return matchesTerm && matchesFilter;
    };

    const applyFilters = () => {
        let visible = 0;

        cards.forEach((card) => {
            const show = matchesFilters(card);
            card.classList.toggle('d-none', !show);
            if (show) {
                visible += 1;
            }
        });

        matrixRows.forEach((row) => {
            row.classList.toggle('d-none', !matchesFilters(row));
        });

        if (emptyEl) {
            emptyEl.classList.toggle('d-none', visible > 0);
        }
        if (countEl) {
            countEl.textContent = visible + ' of ' + cards.length + ' sites';
        }
    };

    const setView = (mode) => {
        viewMode = mode;
        const isCards = mode === 'cards';
        siteStageList?.classList.toggle('d-none', !isCards);
        matrixView?.classList.toggle('d-none', isCards);
        toggleAllBtn?.classList.toggle('d-none', !isCards);
        viewCardsBtn?.classList.toggle('active', isCards);
        viewMatrixBtn?.classList.toggle('active', !isCards);
    };

    viewCardsBtn?.addEventListener('click', () => setView('cards'));
    viewMatrixBtn?.addEventListener('click', () => setView('matrix'));

    searchInput?.addEventListener('input', applyFilters);
    filterSelect?.addEventListener('change', applyFilters);
    applyFilters();

    let allExpanded = false;
    toggleAllBtn?.addEventListener('click', function() {
        allExpanded = !allExpanded;
        document.querySelectorAll('#siteStageList .collapse').forEach((el) => {
            if (window.bootstrap?.Collapse) {
                const instance = bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
                instance[allExpanded ? 'show' : 'hide']();
            } else {
                el.classList.toggle('show', allExpanded);
            }
        });
        this.querySelector('span').textContent = allExpanded ? 'Collapse All' : 'Expand All';
        this.querySelector('i').className = allExpanded ? 'bi bi-arrows-collapse' : 'bi bi-arrows-expand';
    });
});
</script>
@endpush
