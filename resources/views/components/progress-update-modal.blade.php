@props([
    'sites' => [],
    'fixedSiteId' => null,
    'modalId' => 'progressUpdateModal',
    'stageOptions' => null,
])

@php
    $siteRows = collect($sites)->map(fn (array $site): array => [
        'id' => $site['id'],
        'code' => $site['code'],
        'name' => $site['name'],
        'stages' => collect($site['stages'] ?? [])->mapWithKeys(fn (array $stage, string $key): array => [
            $key => ['status' => $stage['status'] ?? 'not_started', 'progress' => (int) ($stage['progress'] ?? 0), 'label' => $stage['label'] ?? $key],
        ])->all(),
    ])->values();

    $viewer = auth()->user();

    // Group updatable stages under their lifecycle phases (optgroups).
    $phaseGroups = [];
    $stageMeta = [];

    foreach (\App\Models\SiteStage::configuredPhases() as $phase) {
        $options = [];
        foreach ($phase['stages'] as $stageOption) {
            $canUpdate = (bool) $viewer?->canUpdateStage($stageOption['key']);
            $canApprove = (bool) $viewer?->canApproveStage($stageOption['key']);

            if (! $canUpdate && ! $canApprove) {
                continue;
            }

            $options[] = $stageOption;
            $stageMeta[$stageOption['key']] = [
                'requires' => $stageOption['requires'] ?? [],
                'phase' => $phase['label'],
                'can_update' => $canUpdate,
                'can_approve' => $canApprove,
            ];
        }

        if ($options !== []) {
            $phaseGroups[] = ['label' => $phase['label'], 'stages' => $options];
        }
    }
@endphp

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold fs-6">Update Construction Stage</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('stages.update') }}" method="post" data-loading-form>
                @csrf
                <div class="modal-body">
                    @if($fixedSiteId !== null)
                        <input type="hidden" name="site_id" value="{{ $fixedSiteId }}">
                        @php $fixedSite = $siteRows->firstWhere('id', $fixedSiteId); @endphp
                        <div class="alert alert-light border small mb-3">
                            Updating progress for <strong>{{ $fixedSite['code'] ?? '' }} — {{ $fixedSite['name'] ?? '' }}</strong>
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label required" for="{{ $modalId }}_site">Construction Site</label>
                            @php
                                $selProgressSiteId = old('site_id');
                                $selProgressSite = $selProgressSiteId ? collect($siteRows)->firstWhere('id', (int) $selProgressSiteId) : null;
                            @endphp
                            <select id="{{ $modalId }}_site" name="site_id" class="form-select" data-remote="sites" required>
                                <option value="">Select site...</option>
                                @if($selProgressSite)
                                    <option value="{{ $selProgressSite['id'] }}" selected>{{ $selProgressSite['code'] }} — {{ $selProgressSite['name'] }}</option>
                                @endif
                            </select>
                        </div>
                    @endif
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label required" for="{{ $modalId }}_stage">Stage</label>
                            <select id="{{ $modalId }}_stage" name="stage" class="form-select" required>
                                @foreach($phaseGroups as $group)
                                    <optgroup label="{{ $group['label'] }}">
                                        @foreach($group['stages'] as $stageOption)
                                            <option value="{{ $stageOption['key'] }}">{{ $stageOption['label'] }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required" for="{{ $modalId }}_status">Status</label>
                            <select id="{{ $modalId }}_status" name="status" class="form-select" required>
                                <option value="not_started">Not Started</option>
                                <option value="in_progress" selected>In Progress</option>
                                <option value="under_review">Awaiting Approval</option>
                                <option value="approved">Approved</option>
                                <option value="completed">Completed</option>
                                <option value="on_hold">On Hold</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="{{ $modalId }}_progress">Completion Percentage (%)</label>
                        <input id="{{ $modalId }}_progress" type="number" name="progress" class="form-control" min="0" max="100" value="0" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" id="{{ $modalId }}_remarksLabel" for="{{ $modalId }}_remarks">Authorization Remarks</label>
                        <textarea id="{{ $modalId }}_remarks" name="remarks" class="form-control" rows="3" maxlength="2000" placeholder="Enter milestone verification or review remarks..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving...">Save Stage Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById(@json($modalId));
    if (!modalEl) {
        return;
    }

    const sites = @json($siteRows);
    const stageMeta = @json($stageMeta);
    const siteSelect = modalEl.querySelector('select[name="site_id"]');
    const stageSelect = modalEl.querySelector('select[name="stage"]');
    const statusSelect = modalEl.querySelector('select[name="status"]');
    const progressInput = modalEl.querySelector('input[name="progress"]');
    const remarksInput = modalEl.querySelector('textarea[name="remarks"]');
    const remarksLabel = document.getElementById(@json($modalId.'_remarksLabel'));
    const fixedSiteId = @json($fixedSiteId);
    const UPDATE_STATUSES = ['not_started', 'in_progress', 'under_review', 'on_hold'];
    const APPROVE_STATUSES = ['approved', 'completed'];
    const STATUS_LABELS = {
        not_started: 'Not Started',
        in_progress: 'In Progress',
        under_review: 'Awaiting Approval',
        approved: 'Approved',
        completed: 'Completed',
        on_hold: 'On Hold',
    };
    const FORWARD = ['under_review', 'approved', 'completed'];

    const syncStatusOptions = () => {
        const meta = stageMeta[stageSelect.value] || {};
        const allowed = [
            ...(meta.can_update ? UPDATE_STATUSES : []),
            ...(meta.can_approve ? APPROVE_STATUSES : []),
        ];
        const previous = statusSelect.value;
        statusSelect.innerHTML = '';
        allowed.forEach((value) => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = STATUS_LABELS[value] || value;
            statusSelect.appendChild(option);
        });
        statusSelect.value = allowed.includes(previous) ? previous : (allowed[0] || '');
        statusSelect.disabled = allowed.length === 0;
    };

    const currentSiteId = () => {
        if (fixedSiteId !== null) {
            return fixedSiteId;
        }
        return parseInt(siteSelect?.value || '0', 10);
    };

    const syncStageLocks = () => {
        const site = sites.find((entry) => entry.id === currentSiteId());
        [...stageSelect.options].forEach((option) => {
            const stage = site?.stages?.[option.value];
            const locked = !!stage?.sequence_locked
                && ['not_started', 'on_hold'].includes(stage.status);
            const base = option.dataset.baseLabel || option.textContent.replace(/\s*\(locked\)\s*$/, '');
            option.dataset.baseLabel = base;
            option.disabled = locked;
            option.textContent = locked ? `${base} (locked)` : base;
        });

        if (stageSelect.selectedOptions[0]?.disabled) {
            const firstEnabled = [...stageSelect.options].find((option) => !option.disabled);
            if (firstEnabled) {
                stageSelect.value = firstEnabled.value;
            }
        }
    };

    const fillStageDefaults = () => {
        syncStageLocks();
        syncStatusOptions();
        const site = sites.find((entry) => entry.id === currentSiteId());
        const stage = site?.stages?.[stageSelect.value];
        if (stage) {
            if ([...statusSelect.options].some((option) => option.value === stage.status)) {
                statusSelect.value = stage.status;
            }
            progressInput.value = stage.progress;
        }
        updateRequirements();
    };

    const updateRequirements = () => {
        const meta = stageMeta[stageSelect.value] || { requires: [] };
        const forward = FORWARD.includes(statusSelect.value);
        const needsRemarks = forward && meta.requires.includes('remarks');

        remarksInput.required = needsRemarks;
        remarksLabel.innerHTML = needsRemarks
            ? 'Authorization Remarks <span class="text-danger">*</span>'
            : 'Authorization Remarks';
    };

    modalEl.addEventListener('show.bs.modal', (event) => {
        const related = event.relatedTarget;
        const triggerSiteId = related?.getAttribute('data-site-id');
        const triggerSiteLabel = related?.getAttribute('data-site-label');
        const triggerStageKey = related?.getAttribute('data-stage-key');

        if (siteSelect && triggerSiteId) {
            const hasOption = [...siteSelect.options].some((option) => option.value === String(triggerSiteId));
            if (!hasOption) {
                siteSelect.add(new Option(triggerSiteLabel || `Site #${triggerSiteId}`, String(triggerSiteId), true, true));
            }
            siteSelect.value = String(triggerSiteId);
            if (window.jQuery) {
                jQuery(siteSelect).trigger('change');
            }
        }
        if (stageSelect && triggerStageKey && [...stageSelect.options].some((option) => option.value === triggerStageKey)) {
            stageSelect.value = triggerStageKey;
        }
        fillStageDefaults();
    });

    stageSelect?.addEventListener('change', fillStageDefaults);
    statusSelect?.addEventListener('change', updateRequirements);
    if (siteSelect) {
        if (window.jQuery) {
            jQuery(siteSelect).on('change', fillStageDefaults);
        } else {
            siteSelect.addEventListener('change', fillStageDefaults);
        }
    }
});
</script>
