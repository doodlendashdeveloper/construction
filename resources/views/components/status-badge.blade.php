@props(['status'])

@php
    $normalized = strtolower(str_replace([' ', '_'], '-', (string) $status));
    $map = [
        'active' => ['class' => 'od-badge-success', 'label' => 'Active'],
        'completed' => ['class' => 'od-badge-success', 'label' => 'Completed'],
        'approved' => ['class' => 'od-badge-success', 'label' => 'Approved'],
        'on-track' => ['class' => 'od-badge-success', 'label' => 'On Track'],
        'in-progress' => ['class' => 'od-badge-primary', 'label' => 'In Progress'],
        'under-review' => ['class' => 'od-badge-warning', 'label' => 'Awaiting Approval'],
        'pending' => ['class' => 'od-badge-warning', 'label' => 'Pending'],
        'on-hold' => ['class' => 'od-badge-warning', 'label' => 'On Hold'],
        'at-risk' => ['class' => 'od-badge-warning', 'label' => 'At Risk'],
        'planned' => ['class' => 'od-badge-info', 'label' => 'Planned'],
        'delayed' => ['class' => 'od-badge-danger', 'label' => 'Delayed'],
        'cancelled' => ['class' => 'od-badge-danger', 'label' => 'Cancelled'],
        'rejected' => ['class' => 'od-badge-danger', 'label' => 'Rejected'],
        'suspended' => ['class' => 'od-badge-danger', 'label' => 'Suspended'],
        'closed' => ['class' => 'od-badge-neutral', 'label' => 'Closed'],
        'not-started' => ['class' => 'od-badge-neutral', 'label' => 'Not Started'],
        'draft' => ['class' => 'od-badge-neutral', 'label' => 'Draft'],
        'submitted' => ['class' => 'od-badge-info', 'label' => 'Submitted'],
        'verified' => ['class' => 'od-badge-success', 'label' => 'Verified'],
        'returned' => ['class' => 'od-badge-warning', 'label' => 'Returned'],
    ];
    $badge = $map[$normalized] ?? ['class' => 'od-badge-neutral', 'label' => ucwords(str_replace(['-', '_'], ' ', (string) $status))];
@endphp

<span {{ $attributes->merge(['class' => 'od-badge ' . $badge['class']]) }}>
    {{ $badge['label'] }}
</span>
