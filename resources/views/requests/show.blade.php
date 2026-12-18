@extends('layouts.app')

@section('title', $requestItem['code'] . ' — ' . $requestItem['title'])

@section('content')
<x-page-header
    :title="$requestItem['title']"
    :subtitle="$requestItem['code'] . ' · ' . $requestItem['site_name'] . ' · Category: ' . $requestItem['category']"
    :breadcrumbs="[
        ['label' => 'Site Requests', 'url' => route('requests.index')],
        ['label' => $requestItem['code']]
    ]"
>
    <x-slot:actions>
        <x-status-badge :status="$requestItem['status']" />
        @if($requestItem['status'] === 'pending' && auth()->user()->canSubmitOperational() && ! auth()->user()->isSiteManager())
            <a href="{{ route('requests.edit', $requestItem['id']) }}" class="btn btn-light border">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <form action="{{ route('requests.destroy', $requestItem['id']) }}" method="post" class="d-inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-light border text-danger"
                    data-confirm="Delete request {{ $requestItem['code'] }}? Its attachments will also be removed."
                    data-confirm-title="Delete Request" data-confirm-label="Delete" data-confirm-tone="danger">
                    <i class="bi bi-trash"></i> Delete
                </button>
            </form>
        @endif
        <a href="{{ route('requests.index') }}" class="btn btn-light border">Back to Requests</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <x-card title="Request Details" class="mb-3">
            <p class="text-secondary mb-3" style="white-space: pre-line;">{{ $requestItem['description'] }}</p>
            <div class="border-top pt-3">
                <div class="fw-semibold small mb-2">Supporting Attachments ({{ count($requestItem['attachments']) }})</div>
                <div class="d-flex flex-wrap gap-2">
                    @forelse($requestItem['attachments'] as $file)
                        <span class="od-badge od-badge-neutral py-2 px-3">
                            <i class="bi bi-file-earmark-text me-1 text-primary"></i>{{ $file }}
                        </span>
                    @empty
                        <span class="text-muted small">No attachments uploaded.</span>
                    @endforelse
                </div>
            </div>
        </x-card>

        <x-card title="Request Audit History" :noPadding="true">
            <div class="list-group list-group-flush small">
                @foreach($requestHistory as $entry)
                    <div class="list-group-item px-3 py-3">
                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold text-dark">{{ $entry['action'] }}</span>
                            <span class="text-muted">{{ $entry['timestamp'] }}</span>
                        </div>
                        <div class="text-secondary mt-1">{{ $entry['remarks'] }}</div>
                        <div class="text-muted mt-1" style="font-size: 0.72rem;">Actor: {{ $entry['actor'] }}</div>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>

    <div class="col-12 col-lg-4">
        <x-card title="Review Decision Panel" class="mb-3">
            <dl class="row small gy-2 mb-3">
                <dt class="col-5 text-muted">Requested By</dt>
                <dd class="col-7 fw-semibold mb-0">{{ $requestItem['requested_by'] }}</dd>

                <dt class="col-5 text-muted">Submitted At</dt>
                <dd class="col-7 font-mono-code mb-0">{{ $requestItem['submitted_at'] }}</dd>

                <dt class="col-5 text-muted">Reviewer</dt>
                <dd class="col-7 mb-0">{{ $requestItem['reviewer_name'] ?? 'Pending Review' }}</dd>

                @if(!empty($requestItem['review_remarks']))
                    <dt class="col-5 text-muted">Review Remarks</dt>
                    <dd class="col-7 text-dark mb-0">{{ $requestItem['review_remarks'] }}</dd>
                @endif
            </dl>

            @if($requestItem['status'] === 'pending' && auth()->user()->canApproveOperationally() && auth()->id() !== $requestItem['requested_by_user_id'])
                <form action="{{ route('requests.review', $requestItem['id']) }}" method="post" data-loading-form>
                    @csrf
                    <input type="hidden" name="decision" value="">
                    <div class="mb-3">
                        <label for="hod_remarks" class="form-label required">Approval / Rejection Remarks</label>
                        <textarea id="hod_remarks" name="hod_remarks" rows="3" class="form-control" maxlength="2000" placeholder="Enter mandatory review remarks..." required></textarea>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success"
                            onclick="this.form.querySelector('input[name=decision]').value='approved'"
                            data-confirm="Approve this site request?" data-confirm-title="Approve Site Request" data-confirm-label="Approve" data-confirm-tone="success">
                            <i class="bi bi-check-lg"></i> Approve Request
                        </button>
                        <button type="submit" class="btn btn-outline-danger"
                            onclick="this.form.querySelector('input[name=decision]').value='rejected'"
                            data-confirm="Reject this site request? Ensure remarks explain the reason." data-confirm-title="Reject Site Request" data-confirm-label="Reject" data-confirm-tone="danger">
                            <i class="bi bi-x-lg"></i> Reject Request
                        </button>
                    </div>
                </form>
            @elseif($requestItem['status'] === 'pending' && auth()->user()->canApproveOperationally())
                <div class="alert alert-light border small mb-0">
                    You submitted this request — a different approver must review it.
                </div>
            @elseif($requestItem['status'] === 'pending')
                <div class="alert alert-light border small mb-0">
                    Awaiting review.
                </div>
            @else
                <div class="alert alert-light border small mb-0">
                    This request has been <strong>{{ ucfirst($requestItem['status']) }}</strong> and can no longer be modified.
                </div>
            @endif
        </x-card>
    </div>
</div>
@endsection
