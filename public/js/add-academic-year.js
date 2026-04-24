/**
 * Add Academic Year — no Blade directives.
 * URLs injected by blade view via window.ADD_ACADEMIC_YEAR_URL.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {

        // ── Sidebar toggle ────────────────────────────────────────────
        var menuToggle     = document.getElementById('menuToggle');
        var sidebarOverlay = document.getElementById('sidebarOverlay');
        var appContainer   = document.getElementById('appContainer');

        function toggleSidebar() {
            if (appContainer) appContainer.classList.toggle('sidebar-active');
        }
        if (menuToggle)     menuToggle.addEventListener('click', toggleSidebar);
        if (sidebarOverlay) sidebarOverlay.addEventListener('click', toggleSidebar);

        // ── Archive modal ─────────────────────────────────────────────
        var archiveModalEl = document.getElementById('archiveModal');
        if (archiveModalEl) {
            archiveModalEl.addEventListener('show.bs.modal', function (event) {
                var btn        = event.relatedTarget;
                var ayId       = btn.getAttribute('data-ay-id')       || '';
                var ayName     = btn.getAttribute('data-ay-name')     || '';
                var gradeLevel = btn.getAttribute('data-grade-level') || '';
                var baseUrl    = window.ADD_ACADEMIC_YEAR_URL         || window.location.href.split('?')[0];

                var nameEl  = document.getElementById('archiveAyName');
                var gradeEl = document.getElementById('archiveGradeLevel');
                var linkEl  = document.getElementById('confirmArchive');

                if (nameEl)  nameEl.textContent  = ayName;
                if (gradeEl) gradeEl.textContent = gradeLevel;
                if (linkEl)  linkEl.href         = baseUrl + '?action=archive&id=' + encodeURIComponent(ayId);
            });
        }

        // ── Auto-fill dates when academic year changes ────────────────
        var academicYearSelect = document.getElementById('academic_year');
        var startDateInput     = document.getElementById('start_date');
        var endDateInput       = document.getElementById('end_date');

        if (academicYearSelect) {
            academicYearSelect.addEventListener('change', function () {
                var val = this.value;
                if (!val) return;
                var parts = val.split('-');
                if (parts.length !== 2) return;
                var startYear = parts[0].trim();
                var endYear   = parts[1].trim();
                if (startDateInput && !startDateInput.value) {
                    startDateInput.value = startYear + '-08-01';
                }
                if (endDateInput && !endDateInput.value) {
                    endDateInput.value = endYear + '-07-31';
                }
            });
        }

        // ── Auto-dismiss alerts after 5 s ─────────────────────────────
        setTimeout(function () {
            document.querySelectorAll('.alert-auto-dismiss').forEach(function (el) {
                var bsAlert = bootstrap.Alert.getOrCreateInstance(el);
                if (bsAlert) bsAlert.close();
            });
        }, 5000);

    });
}());
