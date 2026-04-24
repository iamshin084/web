/**
 * submissions.js
 * Handles filter controls, AI check modal, view/grade submission modals, sidebar toggle.
 * Requires window.SUBMISSIONS_URL and window.SUBMISSIONS_AI_URL set in Blade @section('scripts').
 */

document.addEventListener('DOMContentLoaded', function () {
    // ── Sidebar toggle ──
    var menuToggle     = document.getElementById('menuToggle');
    var appContainer   = document.getElementById('appContainer');
    var sidebarOverlay = document.getElementById('sidebarOverlay');

    if (menuToggle && appContainer) {
        menuToggle.addEventListener('click', function () {
            appContainer.classList.toggle('sidebar-active');
        });
    }
    if (sidebarOverlay && appContainer) {
        sidebarOverlay.addEventListener('click', function () {
            appContainer.classList.remove('sidebar-active');
        });
    }

    // ── Filters ──
    var applyBtn  = document.getElementById('applyFiltersBtn');
    var resetBtn  = document.getElementById('resetFiltersBtn');
    var baseUrl   = window.SUBMISSIONS_URL || window.location.pathname;

    if (applyBtn) {
        applyBtn.addEventListener('click', function () {
            var classFilter  = document.getElementById('classFilter').value;
            var typeFilter   = document.getElementById('typeFilter').value;
            var searchInput  = document.getElementById('searchInput').value;
            var params = [];
            if (classFilter)  params.push('class=' + encodeURIComponent(classFilter));
            if (typeFilter)   params.push('type='  + encodeURIComponent(typeFilter));
            if (searchInput)  params.push('search=' + encodeURIComponent(searchInput));
            window.location.href = baseUrl + (params.length ? '?' + params.join('&') : '');
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            window.location.href = baseUrl;
        });
    }

    var searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter' && applyBtn) applyBtn.click();
        });
    }

    // ── AI Check ──
    var aiModalEl = document.getElementById('aiAnalysisModal');
    var aiModal   = aiModalEl ? new bootstrap.Modal(aiModalEl) : null;

    document.querySelectorAll('.run-ai-check').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var submissionId = this.dataset.id;
            var type         = this.dataset.type;
            var modalBody    = document.getElementById('analysisContent');
            if (!modalBody || !aiModal) return;

            modalBody.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><p class="mt-2">Analyzing submission...</p></div>';
            aiModal.show();

            var aiUrl = window.SUBMISSIONS_AI_URL || (baseUrl + '?ajax=check_submission');
            fetch(aiUrl + '&submission_id=' + encodeURIComponent(submissionId) + '&type=' + encodeURIComponent(type))
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    var score      = data.overall_score || 0;
                    var scoreColor = score >= 80 ? '#28a745' : (score >= 60 ? '#ffc107' : '#dc3545');
                    var indicators = '';
                    if (data.ai_detection && data.ai_detection.indicators) {
                        Object.entries(data.ai_detection.indicators).forEach(function (entry) {
                            indicators += '<li>' + entry[0].replace(/_/g, ' ') + ': ' + entry[1] + '%</li>';
                        });
                    }
                    var suggestions = '';
                    if (data.grammar && Array.isArray(data.grammar.suggestions)) {
                        data.grammar.suggestions.forEach(function (s) { suggestions += '<li>' + escapeHtml(s) + '</li>'; });
                    }

                    modalBody.innerHTML = '<div class="text-center mb-4">'
                        + '<div class="analysis-score" style="color:' + scoreColor + '">' + score + '%</div>'
                        + '<h6>Overall AI Assessment Score</h6></div>'
                        + '<div class="analysis-section"><h6><i class="bi bi-robot me-2"></i>AI Detection</h6>'
                        + '<div class="mb-1">AI-Generated Probability: ' + (data.ai_detection ? data.ai_detection.score : 0) + '%</div>'
                        + '<div class="progress mb-2"><div class="progress-bar" style="width:' + (data.ai_detection ? data.ai_detection.score : 0) + '%"></div></div>'
                        + '<ul class="small text-muted mb-0">' + indicators + '</ul></div>'
                        + '<div class="analysis-section"><h6><i class="bi bi-spellcheck me-2"></i>Grammar</h6>'
                        + '<div class="mb-1">Score: ' + (data.grammar ? data.grammar.score : 0) + '%</div>'
                        + '<div class="progress mb-2"><div class="progress-bar bg-success" style="width:' + (data.grammar ? data.grammar.score : 0) + '%"></div></div>'
                        + '<ul class="small text-muted mb-0">' + suggestions + '</ul></div>'
                        + '<div class="analysis-section"><h6><i class="bi bi-file-check me-2"></i>Plagiarism</h6>'
                        + '<div class="mb-1">Originality: ' + (data.plagiarism ? data.plagiarism.score : 0) + '%</div>'
                        + '<div class="progress mb-2"><div class="progress-bar bg-info" style="width:' + (data.plagiarism ? data.plagiarism.score : 0) + '%"></div></div>'
                        + '<small class="text-muted">Similarity: ' + (data.plagiarism ? data.plagiarism.similarity : 0) + '%</small></div>'
                        + '<div class="analysis-section"><h6><i class="bi bi-bar-chart me-2"></i>Statistics</h6>'
                        + '<div>Words: ' + (data.word_count || 0) + '</div>'
                        + '<div>Characters: ' + (data.char_count || 0) + '</div>'
                        + '<div>Analyzed: ' + escapeHtml(data.analysis_date || '') + '</div></div>';
                })
                .catch(function () {
                    modalBody.innerHTML = '<div class="alert alert-danger">Error analyzing submission. Please try again.</div>';
                });
        });
    });

    // ── View Submission Modal ──
    document.querySelectorAll('.view-submission').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var title    = this.dataset.title;
            var student  = this.dataset.student;
            var content  = this.dataset.content;
            var fileUrl  = (this.dataset.fileUrl || '').trim();
            var titleEl   = document.getElementById('viewSubmissionTitle');
            var contentEl = document.getElementById('viewSubmissionContent');
            if (titleEl) titleEl.textContent = student + ' – ' + title;

            var html = '';
            if (fileUrl) {
                var lower = fileUrl.split('?')[0].toLowerCase();
                var isImg = /\.(png|jpe?g|gif|webp|svg)$/i.test(lower);
                var isPdf = /\.pdf$/i.test(lower);
                html += '<div class="mb-3"><strong>Uploaded file</strong>';
                html += '<div class="mt-2"><a href="' + escapeAttr(fileUrl) + '" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">'
                    + '<i class="bi bi-download me-1"></i>Open / download</a></div>';
                if (isImg) {
                    html += '<div class="mt-2 text-center"><img src="' + escapeAttr(fileUrl) + '" alt="Submission" class="img-fluid border rounded" style="max-height:60vh;"></div>';
                } else if (isPdf) {
                    html += '<div class="mt-2 ratio ratio-4x3"><iframe class="border rounded" title="PDF" src="' + escapeAttr(fileUrl) + '"></iframe></div>';
                }
                html += '</div>';
            }
            html += '<div><strong>Text submission</strong>'
                + '<div class="border rounded p-3 mt-2 bg-light" style="white-space:pre-wrap;">'
                + escapeHtml(content || (fileUrl ? '(No text — see file above.)' : '(No content provided)'))
                + '</div></div>';
            if (contentEl) contentEl.innerHTML = html;
            var modalEl = document.getElementById('viewSubmissionModal');
            if (modalEl) new bootstrap.Modal(modalEl).show();
        });
    });

    // ── Grade Submission Modal ──
    var gradeModalEl = document.getElementById('gradeSubmissionModal');
    document.querySelectorAll('.grade-submission').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var el = function (id) { return document.getElementById(id); };
            if (el('gradeStudentName'))     el('gradeStudentName').textContent  = this.dataset.student;
            if (el('gradeAssignmentTitle')) el('gradeAssignmentTitle').textContent = this.dataset.title;
            if (el('gradeSubmissionId'))    el('gradeSubmissionId').value = this.dataset.id;
            if (el('gradeType'))            el('gradeType').value = this.dataset.type;
            if (el('maxScore'))             el('maxScore').textContent = this.dataset.maxScore || '100';
            if (el('gradeScore'))           el('gradeScore').value = this.dataset.currentScore || '';
            var feedbackField = el('feedbackField');
            if (feedbackField) feedbackField.style.display = this.dataset.type === 'quiz' ? 'none' : 'block';
            if (gradeModalEl) new bootstrap.Modal(gradeModalEl).show();
        });
    });
});

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function escapeAttr(text) {
    if (text === null || text === undefined) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/'/g, '&#39;');
}
