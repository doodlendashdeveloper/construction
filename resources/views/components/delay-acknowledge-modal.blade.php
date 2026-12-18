@props([
    'modalId' => 'acknowledgeDelayModal',
])

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom bg-warning bg-opacity-10">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>
                    Acknowledge Stage Delay
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="{{ $modalId }}Form" method="post">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <div class="fw-semibold" data-delay-site></div>
                        <div class="text-muted small" data-delay-stage></div>
                        <div class="text-danger small mt-1" data-delay-days></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Reason for Delay</label>
                        <div class="d-flex flex-wrap gap-1 mb-2" data-delay-chips>
                            @foreach(['Weather', 'Material delay', 'Client approval', 'Labor shortage', 'Equipment issue', 'Design changes'] as $reason)
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-delay-chip>{{ $reason }}</button>
                            @endforeach
                        </div>
                        <textarea name="delay_reason" class="form-control" rows="3" placeholder="Tap a reason above or explain the delay..." required maxlength="2000"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving...">Acknowledge Delay</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById(@json($modalId));
    if (!modalEl) {
        return;
    }

    const form = modalEl.querySelector('form');
    const siteEl = modalEl.querySelector('[data-delay-site]');
    const stageEl = modalEl.querySelector('[data-delay-stage]');
    const daysEl = modalEl.querySelector('[data-delay-days]');
    const reasonInput = modalEl.querySelector('textarea[name="delay_reason"]');

    modalEl.querySelectorAll('[data-delay-chip]').forEach((chip) => {
        chip.addEventListener('click', function() {
            const reason = this.textContent.trim();
            const current = reasonInput.value.trim();
            reasonInput.value = current === '' ? reason : current + (current.endsWith('.') ? ' ' : '. ') + reason;
            reasonInput.focus();
        });
    });

    modalEl.addEventListener('show.bs.modal', function(event) {
        const trigger = event.relatedTarget;
        if (!trigger) {
            return;
        }

        siteEl.textContent = trigger.dataset.siteName || '';
        stageEl.textContent = trigger.dataset.stageLabel || '';
        daysEl.textContent = 'This stage is ' + (trigger.dataset.delayDays || '0') + ' days overdue.';
        form.action = '/stages/' + trigger.dataset.stageId + '/acknowledge-delay';
    });
});
</script>
