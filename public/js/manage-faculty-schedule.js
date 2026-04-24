/**
 * Manage Faculty Schedule — no Blade directives.
 * URL injected by the blade view via window.MANAGE_FACULTY_SCHEDULE_URL.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {

        // ── Sidebar toggle ────────────────────────────────────────────
        var menuToggle    = document.getElementById('menuToggle');
        var sidebarOverlay = document.getElementById('sidebarOverlay');
        var appContainer  = document.getElementById('appContainer');

        function toggleSidebar() {
            if (appContainer) appContainer.classList.toggle('sidebar-active');
        }

        if (menuToggle)     menuToggle.addEventListener('click', toggleSidebar);
        if (sidebarOverlay) sidebarOverlay.addEventListener('click', toggleSidebar);

        // ── Edit schedule modal ───────────────────────────────────────
        var editScheduleModalEl = document.getElementById('editScheduleModal');
        var editModal = editScheduleModalEl ? new bootstrap.Modal(editScheduleModalEl) : null;

        document.querySelectorAll('.edit-schedule').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var scheduleId = this.getAttribute('data-schedule-id') || '';
                var day        = this.getAttribute('data-day')         || 'Monday';
                var startTime  = this.getAttribute('data-start')       || '';
                var endTime    = this.getAttribute('data-end')         || '';
                var room       = this.getAttribute('data-room')        || '';

                var idInput    = document.getElementById('edit_schedule_id');
                var daySelect  = document.getElementById('edit_day');
                var startInput = document.getElementById('edit_start_time');
                var endInput   = document.getElementById('edit_end_time');
                var roomSelect = document.getElementById('edit_room');

                if (idInput)    idInput.value    = scheduleId;
                if (daySelect)  daySelect.value  = day;
                if (startInput) startInput.value = startTime.substring(0, 5);
                if (endInput)   endInput.value   = endTime.substring(0, 5);
                if (roomSelect) {
                    roomSelect.querySelectorAll('option[data-legacy-room="1"]').forEach(function (o) {
                        o.remove();
                    });
                    roomSelect.value = room;
                    var found = false;
                    for (var i = 0; i < roomSelect.options.length; i++) {
                        if (roomSelect.options[i].value === room) {
                            found = true;
                            break;
                        }
                    }
                    if (!found && room) {
                        var opt = document.createElement('option');
                        opt.value = room;
                        opt.textContent = room + ' (current)';
                        opt.selected = true;
                        opt.setAttribute('data-legacy-room', '1');
                        roomSelect.appendChild(opt);
                    }
                }

                if (editModal) editModal.show();
            });
        });

        // ── Edit schedule form submit (AJAX) ──────────────────────────
        var editScheduleForm = document.getElementById('editScheduleForm');
        if (editScheduleForm) {
            editScheduleForm.addEventListener('submit', function (e) {
                e.preventDefault();

                var formData   = new FormData(this);
                var submitBtn  = this.querySelector('button[type="submit"]');
                var origText   = submitBtn ? submitBtn.innerHTML : '';

                if (submitBtn) {
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving…';
                    submitBtn.disabled  = true;
                }

                var url = window.MANAGE_FACULTY_SCHEDULE_URL || window.location.href;

                fetch(url, { method: 'POST', body: formData })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Error: ' + (data.message || 'Unknown error'));
                            if (submitBtn) { submitBtn.innerHTML = origText; submitBtn.disabled = false; }
                        }
                    })
                    .catch(function () {
                        alert('A network error occurred. Please try again.');
                        if (submitBtn) { submitBtn.innerHTML = origText; submitBtn.disabled = false; }
                    });
            });
        }

        // ── Delete confirmation ───────────────────────────────────────
        document.querySelectorAll('.btn-delete-schedule').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                if (!confirm('Delete this schedule slot?')) {
                    e.preventDefault();
                }
            });
        });

        // ── Auto-dismiss alerts ───────────────────────────────────────
        setTimeout(function () {
            document.querySelectorAll('.alert-auto-dismiss').forEach(function (el) {
                var bsAlert = bootstrap.Alert.getOrCreateInstance(el);
                if (bsAlert) bsAlert.close();
            });
        }, 5000);

    });
}());
