@props([
    'stages' => [],
    'siteId' => null,
    'siteCode' => '',
    'siteName' => '',
    'updateModalId' => null,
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
                <div class="d-flex gap-1 mt-2">
                    @if($updateModalId && $siteId && ($stage['sequence_locked'] ?? false))
                        <span class="btn btn-sm btn-outline-secondary flex-grow-1 disabled" title="Complete the previous stage first">
                            <i class="bi bi-lock"></i> Locked
                        </span>
                    @elseif($updateModalId && $siteId && (($stage['can_update'] ?? true) || ($stage['can_approve'] ?? false)))
                        <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1"
                            data-bs-toggle="modal" data-bs-target="#{{ $updateModalId }}"
                            data-site-id="{{ $siteId }}" data-site-label="{{ $siteCode }} — {{ $siteName }}" data-stage-key="{{ $stage['key'] ?? '' }}">
                            <i class="bi bi-pencil-square"></i> Update
                        </button>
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
