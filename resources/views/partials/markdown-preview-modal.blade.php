{{-- Shared modal: call LearnovaMarkdown.openPreview(text, title) after loading markdown-preview.js --}}
<div class="modal fade" id="markdownPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title learnova-md-preview-title">Formatted preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body learnova-md-preview-body border-top pt-3" style="min-height:12rem;"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<style>
.learnova-md-preview-body .learnova-md-h { margin-top: 0.75rem; margin-bottom: 0.5rem; font-weight: 600; line-height: 1.3; }
.learnova-md-preview-body .learnova-md-h:first-child { margin-top: 0; }
.learnova-md-preview-body h1.learnova-md-h { font-size: 1.35rem; }
.learnova-md-preview-body h2.learnova-md-h { font-size: 1.2rem; }
.learnova-md-preview-body h3.learnova-md-h { font-size: 1.1rem; }
.learnova-md-preview-body .learnova-md-p { margin-bottom: 0.65rem; line-height: 1.55; }
.learnova-md-preview-body .learnova-md-ul { padding-left: 1.25rem; margin-bottom: 0.75rem; }
.learnova-md-preview-body .learnova-md-hr { border: 0; border-top: 1px solid var(--bs-border-color, #dee2e6); margin: 1rem 0; opacity: 1; }
</style>
