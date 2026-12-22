@props([
    'modalId' => 'stageQuickModal',
])

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold fs-6">Stage Update</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('stages.quick') }}" method="post" data-loading-form>
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="site_id">
                    <input type="hidden" name="stage">
                    <input type="hidden" name="action">
                    <div class="alert alert-light border small mb-3" id="{{ $modalId }}_context">&nbsp;</div>
                    <div class="mb-0">
                        <label class="form-label required" for="{{ $modalId }}_remarks">Remarks</label>
                        <textarea name="remarks" id="{{ $modalId }}_remarks" class="form-control" rows="3" maxlength="2000" required placeholder="Describe the work done or the review decision..."></textarea>
                        <div class="form-text">Status and progress are recorded automatically.</div>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving...">Save Update</button>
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

    // Populate on click (delegated) — fires before the modal opens, so it
    // does not depend on Bootstrap's relatedTarget timing.
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-quick-action]');
        if (!trigger) {
            return;
        }

        const targetSelector = trigger.getAttribute('data-bs-target');
        if (!targetSelector || !modalEl.matches(targetSelector)) {
            return;
        }

        modalEl.querySelector('input[name="site_id"]').value = trigger.dataset.quickSiteId || '';
        modalEl.querySelector('input[name="stage"]').value = trigger.dataset.quickStageKey || '';
        modalEl.querySelector('input[name="action"]').value = trigger.dataset.quickAction || '';
        modalEl.querySelector('textarea[name="remarks"]').value = '';

        const context = document.getElementById(@json($modalId.'_context'));
        const actionLabel = trigger.dataset.quickActionLabel || 'Update';
        const stageLabel = trigger.dataset.quickStageLabel || '';
        const siteLabel = trigger.dataset.quickSiteLabel || '';
        context.textContent = `${actionLabel} — ${stageLabel} (${siteLabel})`;
    });
});
</script>
