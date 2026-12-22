@props([
    'stages' => [],
    'siteId' => null,
    'siteCode' => '',
    'siteName' => '',
    'quickModalId' => null,
    'delayModalId' => 'acknowledgeDelayModal',
])

@php
    // Group the flat stage list into configured lifecycle phases; stages that
    // no longer belong to the config (orphans) are appended under "Other".
    $stageLookup = collect($stages);
    $phaseGroups = [];
    $assignedKeys = [];

    foreach (\App\Models\SiteStage::configuredPhases() as $phase) {
        $memberKeys = array_column($phase['stages'], 'key');
        $member = $stageLookup->whereIn('key', $memberKeys)->values();

        if ($member->isNotEmpty()) {
            $phaseGroups[] = [
                'label' => $phase['label'],
                'stages' => $member->all(),
                'avg' => (int) round($member->avg('progress') ?? 0),
            ];
            $assignedKeys = array_merge($assignedKeys, $memberKeys);
        }
    }

    $orphans = $stageLookup->whereNotIn('key', $assignedKeys)->values();
    if ($orphans->isNotEmpty()) {
        $phaseGroups[] = [
            'label' => 'Other',
            'stages' => $orphans->all(),
            'avg' => (int) round($orphans->avg('progress') ?? 0),
        ];
    }
@endphp

@foreach($phaseGroups as $group)
    <div class="od-phase-group">
        <div class="od-phase-head">
            <span class="od-phase-label">{{ $group['label'] }}</span>
            <span class="od-phase-meta">
                {{ count($group['stages']) }} {{ Str::plural('stage', count($group['stages'])) }}
                &middot; {{ $group['avg'] }}%
            </span>
        </div>
        <div class="od-phase-bar" aria-hidden="true">
            <span style="width: {{ $group['avg'] }}%"></span>
        </div>
        <div class="od-stepper">
        @foreach($group['stages'] as $stage)
            @php
                $stateClass = match($stage['status'] ?? 'not_started') {
                    'completed', 'approved' => 'is-completed',
                    'in_progress', 'under_review' => 'is-active',
                    default => '',
                };
                $isOverdue = $stage['is_overdue'] ?? false;
                $delayDays = $stage['delay_days'] ?? 0;
            @endphp
            <div class="od-step {{ $stateClass }} {{ $isOverdue ? 'border border-danger' : '' }}">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="od-step-index">{{ $loop->iteration }}</span>
                    <div class="d-flex align-items-center gap-1">
                        @if($isOverdue)
                            <span class="badge bg-danger" style="font-size: 0.65rem;">+{{ $delayDays }}d</span>
                        @endif
                        <x-status-badge :status="$stage['status'] ?? 'not_started'" />
                    </div>
                </div>
                <div class="fw-semibold small">{{ $stage['label'] }}</div>
                <div class="text-muted mt-1" style="font-size: 0.75rem;">
                    Progress: <strong class="tabular-nums">{{ $stage['progress'] ?? 0 }}%</strong>
                    @if(!empty($stage['date_label']))
                        &middot; {{ $stage['date_label'] }}
                    @endif
                </div>
                @if($stage['planned_duration_days'] ?? null)
                    <div class="text-muted mt-1" style="font-size: 0.7rem;">
                        <i class="bi bi-clock"></i> {{ $stage['planned_duration_days'] }} days planned
                        @if($stage['started_at'])
                            &middot; Started {{ $stage['started_at'] }}
                        @endif
                    </div>
                @endif
                @php
                    $qs = $stage['status'] ?? 'not_started';
                    $canUpdate = (bool) ($stage['can_update'] ?? true);
                    $canApprove = (bool) ($stage['can_approve'] ?? false);
                    $isSequenceLocked = ($stage['sequence_locked'] ?? false)
                        && in_array($qs, ['not_started', 'on_hold'], true);

                    // Contextual one-click actions — remarks are the only input;
                    // the server derives status and progress automatically.
                    $quickActions = [];
                    if (! $isSequenceLocked) {
                        if (in_array($qs, ['not_started', 'on_hold'], true) && $canUpdate) {
                            $quickActions[] = ['action' => 'start', 'label' => 'Start', 'icon' => 'bi-play-fill', 'btn' => 'btn-primary', 'hint' => 'Start work — auto 10%'];
                        } elseif ($qs === 'in_progress' && $canUpdate) {
                            $quickActions[] = ['action' => 'progress', 'label' => 'Progress', 'icon' => 'bi-graph-up-arrow', 'btn' => 'btn-outline-primary', 'hint' => 'Log progress — auto +20%'];
                            $quickActions[] = ['action' => 'submit', 'label' => 'Submit', 'icon' => 'bi-send', 'btn' => 'btn-primary', 'hint' => 'Submit for approval — auto 100%'];
                        } elseif ($qs === 'under_review' && $canApprove) {
                            $quickActions[] = ['action' => 'approve', 'label' => 'Approve', 'icon' => 'bi-check-lg', 'btn' => 'btn-success', 'hint' => 'Approve & complete — auto 100%'];
                            $quickActions[] = ['action' => 'return', 'label' => 'Return', 'icon' => 'bi-arrow-counterclockwise', 'btn' => 'btn-outline-danger', 'hint' => 'Return for rework'];
                        } elseif ($qs === 'approved' && $canApprove) {
                            $quickActions[] = ['action' => 'approve', 'label' => 'Complete', 'icon' => 'bi-check2-all', 'btn' => 'btn-success', 'hint' => 'Mark completed — auto 100%'];
                        }
                    }
                @endphp
                <div class="d-flex gap-1 mt-2 flex-wrap">
                    @foreach($quickActions as $qa)
                        <button type="button" class="btn btn-sm {{ $qa['btn'] }} flex-grow-1"
                            @if($quickModalId) data-bs-toggle="modal" data-bs-target="#{{ $quickModalId }}" @endif
                            title="{{ $qa['hint'] }}"
                            data-quick-site-id="{{ $siteId }}" data-quick-site-label="{{ $siteCode }} — {{ $siteName }}"
                            data-quick-stage-key="{{ $stage['key'] ?? '' }}" data-quick-stage-label="{{ $stage['label'] }}"
                            data-quick-action="{{ $qa['action'] }}" data-quick-action-label="{{ $qa['label'] }}">
                            <i class="bi {{ $qa['icon'] }}"></i> {{ $qa['label'] }}
                        </button>
                    @endforeach
                    @if($siteId && $isSequenceLocked)
                        <span class="btn btn-sm btn-outline-secondary flex-grow-1 disabled" title="Complete the previous stage first">
                            <i class="bi bi-lock"></i> Locked
                        </span>
                    @endif
                    @if($isOverdue && !empty($stage['stage_id']))
                        <button type="button" class="btn btn-sm btn-outline-danger flex-grow-1"
                            data-bs-toggle="modal" data-bs-target="#{{ $delayModalId }}"
                            data-stage-id="{{ $stage['stage_id'] }}"
                            data-stage-label="{{ $stage['label'] }}"
                            data-site-name="{{ $siteName }}"
                            data-delay-days="{{ $delayDays }}">
                            <i class="bi bi-exclamation-triangle"></i> Delay
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
        </div>
    </div>
@endforeach
