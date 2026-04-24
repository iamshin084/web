/**
 * proficiency-analyzer.js  (Learnova++ v2 — Philippine DepEd 4-Tier Upgrade)
 *
 * Changes from v1:
 *  • AI Reviewer modal now receives `data-tier` and `data-gap` from the button
 *    and surfaces them in the info panel.
 *  • Auto-detect weakness focus now uses DepEd tier thresholds (55 / 75 / 85)
 *    instead of the old 60 / 75 boundary.
 *  • Badge colours in Step 3 use the 4-tier palette.
 *  • Tier label is passed to the reviewer payload so the AI backend can tailor
 *    content difficulty to the student's actual Philippine proficiency level.
 *
 * Requires (set in Blade @section('scripts')):
 *   window.GENERATE_REVIEWER_URL
 *   window.APPROVE_REVIEWER_URL
 */

document.addEventListener('DOMContentLoaded', function () {

    // ── State ──────────────────────────────────────────────────────────────────
    var currentStudentId = 0;
    var currentScheduleId = 0;
    var currentLots = 0;
    var currentHots = 0;
    var currentSubject = '';
    var currentTier = '';   // DepEd tier string
    var currentGap = 0;   // points below MPL
    var currentContentId = 0;

    // ── Modal init ─────────────────────────────────────────────────────────────
    var modal;
    var modalEl = document.getElementById('aiReviewerModal');
    if (!modalEl) return;
    modal = new bootstrap.Modal(modalEl);

    // ── Open modal on "AI Reviewer" button click ───────────────────────────────
    document.querySelectorAll('.generate-reviewer-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            currentStudentId = this.dataset.studentId;
            currentScheduleId = this.dataset.schedule;
            currentLots = parseFloat(this.dataset.lots) || 0;
            currentHots = parseFloat(this.dataset.hots) || 0;
            currentSubject = this.dataset.subject || '';
            currentTier = this.dataset.tier || '';
            currentGap = parseFloat(this.dataset.gap) || 0;

            // Populate modal info panel
            document.getElementById('modalStudentName').textContent = this.dataset.studentName;
            document.getElementById('modalLots').textContent = currentLots;
            document.getElementById('modalHots').textContent = currentHots;
            document.getElementById('modalSubject').textContent = currentSubject;
            document.getElementById('modalTier').textContent = currentTier || '—';
            document.getElementById('modalGap').textContent = currentGap > 0 ? currentGap.toFixed(1) : '0 (at MPL)';

            // Reset inputs
            document.getElementById('reviewerTopic').value = '';
            document.getElementById('reviewerFocus').value = detectFocus(currentLots, currentHots, currentTier);

            showStep(1);
            modal.show();
        });
    });

    // ── Generate / Approve button ──────────────────────────────────────────────
    var genBtn = document.getElementById('btnGenerateReviewer');
    if (genBtn) {
        genBtn.addEventListener('click', function () {
            var step = getCurrentStep();
            if (step === 1) generateReviewer();
            else if (step === 3) approveReviewer();
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Auto-detect weakness focus using DepEd 4-tier thresholds.
     *
     * Priority logic:
     *   1. If student is in Beginning tier overall → BOTH (needs everything)
     *   2. If LOTS is critically lower than HOTS → LOTS
     *   3. If HOTS is critically lower than LOTS → HOTS
     *   4. If both are Developing (< 75) → BOTH
     *   5. Default → LOTS (foundational first)
     */
    function detectFocus(lots, hots, tier) {
        if (tier === 'Beginning') return 'BOTH';
        var diff = lots - hots;
        if (diff < -15) return 'HOTS';   // HOTS much lower
        if (diff > 15) return 'LOTS';   // LOTS much lower
        if (lots < 75 && hots < 75) return 'BOTH';
        if (lots < 75) return 'LOTS';
        if (hots < 75) return 'HOTS';
        return 'LOTS';
    }

    function getCurrentStep() {
        for (var i = 4; i >= 1; i--) {
            var el = document.getElementById('reviewerStep' + i);
            if (el && el.style.display !== 'none') return i;
        }
        return 1;
    }

    function showStep(n) {
        [1, 2, 3, 4].forEach(function (i) {
            var el = document.getElementById('reviewerStep' + i);
            if (el) el.style.display = (i === n) ? '' : 'none';
        });

        var footer = document.getElementById('reviewerModalFooter');
        var btn = document.getElementById('btnGenerateReviewer');

        if (n === 1) {
            if (footer) footer.style.display = '';
            if (btn) {
                btn.innerHTML = '<i class="bi bi-robot me-1"></i> Generate Reviewer';
                btn.className = 'btn btn-success';
                btn.disabled = false;
            }
        } else if (n === 2) {
            if (btn) btn.disabled = true;
        } else if (n === 3) {
            if (footer) footer.style.display = '';
            if (btn) {
                btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Approve &amp; Send to Student';
                btn.className = 'btn btn-primary';
                btn.disabled = false;
            }
        } else {
            if (footer) footer.style.display = 'none';
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  GENERATE
    // ─────────────────────────────────────────────────────────────────────────
    function generateReviewer() {
        showStep(2);

        var focus = document.getElementById('reviewerFocus').value;
        var topic = document.getElementById('reviewerTopic').value.trim();

        var fd = new FormData();
        fd.append('student_id', currentStudentId);
        fd.append('schedule_id', currentScheduleId);
        fd.append('lots_score', currentLots);
        fd.append('hots_score', currentHots);
        fd.append('subject', currentSubject);
        fd.append('topic', topic);
        fd.append('ph_tier', currentTier);    // ← NEW: pass tier to AI backend
        fd.append('learning_gap', currentGap);     // ← NEW: pass gap to AI backend
        if (focus !== 'auto') fd.append('weakness_override', focus);

        var csrfMeta = document.querySelector('meta[name="csrf-token"]');

        fetch(window.GENERATE_REVIEWER_URL, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfMeta ? csrfMeta.content : '' },
            body: fd,
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) {
                    alert('Error: ' + (data.message || 'Unknown error'));
                    showStep(1);
                    return;
                }
                currentContentId = data.content_id;

                // ── Focus badge — 4-tier aware colours ────────────────────────
                var focusBadge = document.getElementById('resultFocusBadge');
                if (focusBadge) {
                    focusBadge.textContent = data.focus + ' Focus';
                    focusBadge.className = 'badge ' + tierFocusBadgeClass(data.focus);
                }

                var titleEl = document.getElementById('resultTitle');
                if (titleEl) titleEl.textContent = data.title;

                var previewEl = document.getElementById('reviewerPreview');
                if (previewEl) previewEl.textContent = data.reviewer;

                var editEl = document.getElementById('reviewerEditBox');
                if (editEl) editEl.value = data.reviewer;

                showStep(3);
            })
            .catch(function (err) {
                alert('Network error: ' + err.message);
                showStep(1);
            });
    }

    /**
     * Map focus label to a Bootstrap badge class.
     * LOTS → blue-info  |  HOTS → orange-warning  |  BOTH → secondary/purple
     */
    function tierFocusBadgeClass(focus) {
        switch (focus) {
            case 'LOTS': return 'bg-info text-white';
            case 'HOTS': return 'bg-warning text-dark';
            case 'BOTH': return 'bg-secondary text-white';
            default: return 'bg-secondary text-white';
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  APPROVE
    // ─────────────────────────────────────────────────────────────────────────
    function approveReviewer() {
        var editEl = document.getElementById('reviewerEditBox');
        var previewEl = document.getElementById('reviewerPreview');
        var edited = editEl ? editEl.value.trim() : '';
        var original = previewEl ? previewEl.textContent.trim() : '';

        var fd = new FormData();
        fd.append('content_id', currentContentId);
        fd.append('action', edited !== original ? 'modify' : 'approve');
        fd.append('modified_content', edited);
        fd.append('feedback', '');

        var csrfMeta = document.querySelector('meta[name="csrf-token"]');

        fetch(window.APPROVE_REVIEWER_URL, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfMeta ? csrfMeta.content : '' },
            body: fd,
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) showStep(4);
                else alert('Approve failed: ' + (data.message || 'Unknown error'));
            })
            .catch(function (err) {
                alert('Network error: ' + err.message);
            });
    }
});