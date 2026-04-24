/**
 * test-bank.js
 * Handles class selection, view question modal, and sidebar toggle.
 * Requires window.TEST_BANK_URL set in Blade @section('scripts').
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
    window.addEventListener('resize', function () {
        if (window.innerWidth > 768 && appContainer) {
            appContainer.classList.remove('sidebar-active');
        }
    });

    // ── Class selection ──
    var classSelect = document.getElementById('classSelect');
    if (classSelect) {
        classSelect.addEventListener('change', function () {
            var baseUrl = window.TEST_BANK_URL || window.location.pathname;
            if (this.value) {
                window.location.href = baseUrl + '?class_id=' + encodeURIComponent(this.value);
            }
        });
    }

    // ── View question modal ──
    document.querySelectorAll('.view-question').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var rawData = this.getAttribute('data-question');
            var question;
            try {
                question = JSON.parse(rawData);
            } catch (e) {
                return;
            }

            var options = '';
            if (question.options) {
                var opts;
                try {
                    opts = typeof question.options === 'string' ? JSON.parse(question.options) : question.options;
                } catch (e) {
                    opts = [];
                }
                if (Array.isArray(opts) && opts.length) {
                    options = '<div class="mb-3"><strong>Options:</strong><ul class="mt-1">'
                        + opts.map(function (o) { return '<li>' + escapeHtml(o) + '</li>'; }).join('')
                        + '</ul></div>';
                }
            }

            var created = question.created_at
                ? new Date(question.created_at).toLocaleString()
                : '—';

            var rawDiff = question.difficulty || question.difficulty_level || 'medium';
            var diffNorm = ['easy', 'medium', 'hard'].indexOf(String(rawDiff).toLowerCase()) >= 0
                ? String(rawDiff).toLowerCase()
                : 'medium';
            var diffLabel = diffNorm.charAt(0).toUpperCase() + diffNorm.slice(1);

            var html = '<div class="mb-3"><strong>Question:</strong>'
                + '<p class="mt-1">' + escapeHtml(question.question_text || '') + '</p></div>'
                + '<div class="mb-3"><strong>Type:</strong> '
                + '<span class="badge-type tb-badge-nowrap">' + escapeHtml(titleCaseSnake(question.question_type || '')) + '</span></div>'
                + options
                + '<div class="mb-3"><strong>Correct Answer:</strong>'
                + '<p class="mt-1 text-success fw-semibold">' + escapeHtml(question.correct_answer || '') + '</p></div>'
                + '<div class="mb-3"><strong>Difficulty:</strong> '
                + '<span class="tb-badge-nowrap badge-' + diffNorm + '">' + escapeHtml(diffLabel) + '</span></div>'
                + '<div class="mb-3"><strong>Topic:</strong> ' + escapeHtml(question.topic || 'General') + '</div>'
                + '<div class="mb-3"><strong>Points:</strong> ' + (question.points || 1) + '</div>'
                + '<div class="mb-2"><strong>Created:</strong> ' + escapeHtml(created) + '</div>';

            var details = document.getElementById('questionDetails');
            if (details) details.innerHTML = html;

            var modalEl = document.getElementById('viewQuestionModal');
            if (modalEl) new bootstrap.Modal(modalEl).show();
        });
    });
});

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    var div = document.createElement('div');
    div.textContent = String(text);
    return div.innerHTML;
}

/** e.g. multiple_choice → Multiple Choice */
function titleCaseSnake(s) {
    if (!s) return '';
    return String(s).split('_').map(function (w) {
        return w.charAt(0).toUpperCase() + w.slice(1).toLowerCase();
    }).join(' ');
}
