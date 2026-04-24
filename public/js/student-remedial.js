/**
 * student-remedial.js
 * Handles reviewer accordion, remedial quiz modal, sidebar toggle.
 * Requires window.REMEDIAL_QUIZ_URL and window.REMEDIAL_SUBMIT_URL set in Blade @section('scripts').
 * window.STUDENT_DB_ID is the student's DB primary key.
 */

var quizModal         = null;
var currentRemedialId = 0;
var quizQuestions     = [];
var studentAnswers    = {};
var timerInterval     = null;
var timeRemaining     = 0;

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

    // ── Quiz modal ──
    var quizModalEl = document.getElementById('remedialQuizModal');
    if (quizModalEl) {
        quizModal = new bootstrap.Modal(quizModalEl);
    }

    // ── Submit quiz button ──
    var submitBtn = document.getElementById('submitQuizBtn');
    if (submitBtn) {
        submitBtn.addEventListener('click', function () {
            var unanswered = 0;
            quizQuestions.forEach(function (q, i) {
                var t = q.question_type || 'multiple_choice';
                if (t !== 'essay' && t !== 'short_answer' && !studentAnswers.hasOwnProperty(i)) {
                    unanswered++;
                }
            });
            if (unanswered > 0 && !confirm(unanswered + ' question(s) unanswered. Submit anyway?')) {
                return;
            }
            submitQuiz();
        });
    }
});

/** Laravel web CSRF (layout provides meta[name="csrf-token"]). */
function remedialCsrfToken() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') || '' : '';
}

function toggleReviewer(idx) {
    var body    = document.getElementById('reviewer-body-' + idx);
    var chevron = document.getElementById('chevron-' + idx);
    if (!body) return;
    if (body.classList.contains('show')) {
        body.classList.remove('show');
        if (chevron) chevron.style.transform = '';
    } else {
        body.classList.add('show');
        if (chevron) chevron.style.transform = 'rotate(180deg)';
    }
}

function markRead(contentId, btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-check2-all me-1"></i> Read';
    btn.classList.remove('btn-outline-secondary');
    btn.classList.add('btn-outline-success');
}

function openRemedialQuiz(remedialId) {
    currentRemedialId = remedialId;
    studentAnswers    = {};
    quizQuestions     = [];

    var bodyEl  = document.getElementById('quizModalBody');
    var footerEl = document.getElementById('quizModalFooter');
    var timerEl  = document.getElementById('quizTimer');

    if (bodyEl)  bodyEl.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-success"></div><p class="mt-2 text-muted">Loading quiz...</p></div>';
    if (footerEl) footerEl.style.display = 'none';
    if (timerEl)  timerEl.textContent = '';

    if (quizModal) quizModal.show();

    var quizUrl = (window.REMEDIAL_QUIZ_URL || '/ajax/get-remedial-quiz') + '?remedial_id=' + remedialId;
    fetch(quizUrl)
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data.success) {
                if (bodyEl) bodyEl.innerHTML = '<div class="alert alert-danger">' + escHtml(data.message || 'Error') + '</div>';
                return;
            }
            quizQuestions = data.questions;
            var titleEl = document.getElementById('quizModalTitle');
            if (titleEl) titleEl.innerHTML = '<i class="bi bi-pencil-square me-2"></i>' + escHtml(data.title || 'Remedial Quiz');
            renderQuiz(data.questions, data.time_limit || 0);
            if (footerEl) footerEl.style.display = '';
        })
        .catch(function (err) {
            if (bodyEl) bodyEl.innerHTML = '<div class="alert alert-danger">Error loading quiz: ' + escHtml(err.message) + '</div>';
        });
}

function renderQuiz(questions, timeLimit) {
    var html = '';
    questions.forEach(function (q, i) {
        var cog = q.cognitive_level || '';
        var cogBadge = cog === 'LOTS'
            ? '<span class="badge-lots me-1">LOTS</span>'
            : cog === 'HOTS' ? '<span class="badge-hots me-1">HOTS</span>' : '';
        html += '<div class="quiz-question">';
        html += '<div class="small text-muted mb-1">' + cogBadge + 'Question ' + (i + 1) + ' of ' + questions.length + '</div>';
        html += '<div class="fw-semibold mb-2">' + escHtml(q.question_text || q.text || '') + '</div>';

        if (q.question_type === 'multiple_choice' && q.options) {
            var opts = typeof q.options === 'string' ? JSON.parse(q.options) : q.options;
            if (Array.isArray(opts)) {
                opts.forEach(function (opt, j) {
                    var label = String.fromCharCode(65 + j);
                    html += '<div class="quiz-option" id="opt-' + i + '-' + j + '" onclick="selectOption(' + i + ',' + j + ',\'' + escAttr(opt) + '\')">';
                    html += '<span class="fw-bold me-2">' + label + '.</span>' + escHtml(opt) + '</div>';
                });
            }
        } else if (q.question_type === 'true_false') {
            ['True', 'False'].forEach(function (val, j) {
                html += '<div class="quiz-option" id="opt-' + i + '-' + j + '" onclick="selectOption(' + i + ',' + j + ',\'' + val + '\')">'
                    + '<span class="fw-bold me-2">' + val + '</span></div>';
            });
        } else {
            html += '<textarea class="form-control mt-1" rows="3" placeholder="Type your answer..." oninput="setTextAnswer(' + i + ', this.value)"></textarea>';
        }
        html += '</div>';
    });

    var bodyEl = document.getElementById('quizModalBody');
    if (bodyEl) bodyEl.innerHTML = html;

    if (timeLimit > 0) {
        timeRemaining = timeLimit * 60;
        startTimer();
    }
}

function selectOption(qIdx, optIdx, value) {
    studentAnswers[qIdx] = value;
    var questions = document.querySelectorAll('#quizModalBody .quiz-question');
    var question  = questions[qIdx];
    if (question) {
        question.querySelectorAll('.quiz-option').forEach(function (el) { el.classList.remove('selected'); });
        var sel = document.getElementById('opt-' + qIdx + '-' + optIdx);
        if (sel) sel.classList.add('selected');
    }
}

function setTextAnswer(qIdx, value) {
    studentAnswers[qIdx] = value;
}

function startTimer() {
    clearInterval(timerInterval);
    timerInterval = setInterval(function () {
        timeRemaining--;
        var m = Math.floor(timeRemaining / 60);
        var s = timeRemaining % 60;
        var timerEl = document.getElementById('quizTimer');
        if (timerEl) timerEl.textContent = m + ':' + (s < 10 ? '0' : '') + s;
        if (timeRemaining <= 0) {
            clearInterval(timerInterval);
            submitQuiz();
        }
    }, 1000);
}

function submitQuiz() {
    var submitBtn = document.getElementById('submitQuizBtn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Submitting…';
    }

    var fd = new FormData();
    fd.append('remedial_id', currentRemedialId);
    fd.append('student_id',  window.STUDENT_DB_ID || 0);
    fd.append('answers',     JSON.stringify(studentAnswers));
    var tok = remedialCsrfToken();
    if (tok) {
        fd.append('_token', tok);
    }

    var headers = {};
    if (tok) {
        headers['X-CSRF-TOKEN'] = tok;
    }

    var submitUrl = window.REMEDIAL_SUBMIT_URL || '/ajax/submit-remedial';
    fetch(submitUrl, { method: 'POST', body: fd, headers: headers, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                showQuizResult(data);
            } else {
                alert('Submit error: ' + (data.message || 'Unknown error'));
                if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Submit Quiz'; }
            }
        })
        .catch(function (err) {
            alert('Network error: ' + err.message);
            if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Submit Quiz'; }
        });
}

function showQuizResult(data) {
    clearInterval(timerInterval);
    var footerEl = document.getElementById('quizModalFooter');
    if (footerEl) footerEl.style.display = 'none';

    var delta    = data.improvement || 0;
    var unlocked = delta >= 20;
    var cls  = unlocked ? 'alert-success' : (delta >= 0 ? 'alert-warning' : 'alert-danger');
    var icon = unlocked ? 'bi-trophy-fill' : (delta >= 0 ? 'bi-bar-chart-line' : 'bi-arrow-down-circle');
    var color = unlocked ? '#28a745' : (delta >= 0 ? '#ffc107' : '#dc3545');

    var html = '<div class="text-center py-3">'
        + '<i class="bi ' + icon + '" style="font-size:3rem;color:' + color + '"></i>'
        + '<h4 class="mt-3">' + (unlocked ? 'Great job! Module Unlocked! 🎉' : 'Quiz Submitted') + '</h4>'
        + '<div class="alert ' + cls + ' mt-3 text-start">'
        + '<strong>Your Score: ' + (data.score || 0).toFixed(1) + '%</strong><br>'
        + 'Improvement: ' + (delta >= 0 ? '+' : '') + delta.toFixed(1) + '%<br>'
        + (unlocked ? '<span class="fw-bold">You improved by 20%+! Next module unlocked.</span>'
            : 'Keep practicing! You need a 20% improvement to unlock the next module.')
        + '</div>';

    if (data.details && data.details.length) {
        html += '<div class="text-start mt-2"><strong>Review:</strong></div>';
        data.details.forEach(function (d, i) {
            html += '<div class="quiz-question mb-2">'
                + (d.correct ? '✅' : '❌')
                + ' <strong>Q' + (i + 1) + ':</strong> ' + escHtml(d.question || '') + '<br>';
            if (!d.correct) {
                html += '<small class="text-muted">Your answer: ' + escHtml(d.student_answer || '—') + '</small><br>';
                html += '<small class="text-success">Correct: ' + escHtml(d.correct_answer || '—') + '</small>';
            }
            html += '</div>';
        });
    }
    html += '<button class="btn btn-primary mt-3" onclick="location.reload()">Back to Portal</button></div>';

    var bodyEl = document.getElementById('quizModalBody');
    if (bodyEl) bodyEl.innerHTML = html;
}

function escHtml(str) {
    return String(str || '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function escAttr(str) {
    return String(str || '').replace(/'/g, "\\'").replace(/"/g, '\\"');
}
