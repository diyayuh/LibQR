<div class="modal fade" id="student-action-dialog" tabindex="-1" aria-labelledby="student-action-title" aria-hidden="true"
     data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="student-action-title"></h2>
                <?php if (empty($studentActionUseFooterDismiss)): ?>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                        <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#x"></use></svg>
                    </button>
                <?php endif; ?>
            </div>
            <div class="modal-body" id="student-action-body"></div>
            <?php if (!empty($studentActionUseFooterDismiss)): ?>
                <div class="modal-footer" data-student-dialog-fallback>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Done</button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
