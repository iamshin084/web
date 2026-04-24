let currentScheduleId = window.CURRENT_SCHEDULE_ID || 0;
let pendingRemoval = null;
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

function parseMaybeJson(response) {
    try {
        return (typeof response === 'string') ? JSON.parse(response) : response;
    } catch (e) {
        return { success: false, message: 'Invalid server response.' };
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // Mobile sidebar toggle
    const menuToggle     = document.getElementById('menuToggle');
    const appContainer   = document.getElementById('appContainer');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    if (menuToggle) menuToggle.addEventListener('click', () => appContainer.classList.toggle('sidebar-active'));
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', () => appContainer.classList.remove('sidebar-active'));
    window.addEventListener('resize', () => { if (window.innerWidth > 768) appContainer.classList.remove('sidebar-active'); });

    // Mobile dropdown fix
    const userDropdown = document.querySelector('.user-info.dropdown');
    if (userDropdown) {
        userDropdown.addEventListener('show.bs.dropdown', function () {
            if (window.innerWidth <= 768) {
                const menu = this.querySelector('.dropdown-menu');
                const rect = this.getBoundingClientRect();
                if (rect.bottom + menu.offsetHeight > window.innerHeight) {
                    menu.style.top = 'auto'; menu.style.bottom = '100%';
                    menu.style.marginTop = '0'; menu.style.marginBottom = '0.5rem';
                }
            }
        });
        userDropdown.addEventListener('hide.bs.dropdown', function () {
            const menu = this.querySelector('.dropdown-menu');
            menu.style.top = ''; menu.style.bottom = '';
            menu.style.marginTop = ''; menu.style.marginBottom = '';
        });
    }

    // Profile click handler
    document.querySelectorAll('.user-info .dropdown-item').forEach(item => {
        item.addEventListener('click', function (e) {
            if (this.textContent.includes('Profile')) {
                e.preventDefault();
                const dd = document.querySelector('.user-info.dropdown');
                if (dd) {
                    const b = bootstrap.Dropdown.getInstance(dd);
                    if (b) b.hide();
                }
                const href = this.getAttribute('href');
                if (href) window.location.href = href;
            }
        });
    });

    // Auto-dismiss flash alerts after 4 s
    document.querySelectorAll('.alert-dismissible').forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 4000);
    });
});

// Toast helper
function showToast(message, isSuccess = true) {
    const toast = isSuccess ? document.getElementById('successToast') : document.getElementById('errorToast');
    const msgEl = isSuccess ? document.getElementById('toastMessage') : document.getElementById('errorToastMessage');
    msgEl.textContent = message;
    new bootstrap.Toast(toast, { delay: 3000 }).show();
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ── Fetch students by Grade & Track ─────────────────────────────────────────
const fetchStudentsBtn  = document.getElementById('fetchStudentsBtn');
const addSelectedBtn    = document.getElementById('addSelectedBtn');
const fetchResultsDiv   = document.getElementById('fetchResults');
const fetchStudentsList = document.getElementById('fetchStudentsList');
const fetchResultCount  = document.getElementById('fetchResultCount');
const selectAllChk      = document.getElementById('selectAllStudents');

function getSelectedStudentIds() {
    return Array.from(document.querySelectorAll('.student-fetch-chk:checked')).map(c => c.value);
}

if (fetchStudentsBtn) {
    fetchStudentsBtn.addEventListener('click', function () {
        const grade = document.getElementById('gradeFilter')?.value || '';
        const track = document.getElementById('trackFilter')?.value || '';
        const sectionId = document.getElementById('sectionFilter')?.value || '';

        if (!grade || !track) {
            showToast('Please select both Grade Level and Track.', false);
            return;
        }

        fetchStudentsBtn.disabled = true;
        fetchStudentsBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Loading…';

        $.ajax({
            url: window.MANAGE_CLASS_URL,
            method: 'POST',
            data: {
                _token: csrfToken,
                action: 'fetch_by_grade_track',
                grade_level: grade,
                track_type: track,
                section_id: sectionId,
                schedule_id: currentScheduleId
            },
            success: function (response) {
                const data = parseMaybeJson(response);
                fetchStudentsBtn.disabled = false;
                fetchStudentsBtn.innerHTML = '<i class="bi bi-people"></i> Fetch Students';

                if (!data.success) {
                    showToast(data.message || 'Error fetching students.', false);
                    return;
                }

                if (data.students.length === 0) {
                    fetchStudentsList.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-muted">No students found for this grade, track, and section filter.</td></tr>';
                    fetchResultCount.textContent = 'No students found.';
                    fetchResultsDiv.style.display = 'block';
                    addSelectedBtn.classList.add('d-none');
                    return;
                }

                fetchResultCount.textContent = data.count + ' student' + (data.count !== 1 ? 's' : '') + ' available to add.';
                let rows = '';
                data.students.forEach(s => {
                    const name = escapeHtml(s.last_name + ', ' + s.first_name + (s.middle_name ? ' ' + s.middle_name.charAt(0) + '.' : ''));
                    rows += `<tr>
                        <td><input type="checkbox" class="form-check-input student-fetch-chk" value="${s.id}"></td>
                        <td>${escapeHtml(s.student_number || '')}</td>
                        <td>${name}</td>
                        <td>Grade ${escapeHtml(s.grade_level)}</td>
                        <td>${escapeHtml(s.track_type)}</td>
                        <td>${escapeHtml(s.section_name || 'N/A')}</td>
                    </tr>`;
                });
                fetchStudentsList.innerHTML = rows;
                fetchResultsDiv.style.display = 'block';
                addSelectedBtn.classList.remove('d-none');
                if (selectAllChk) selectAllChk.checked = false;
            },
            error: function () {
                fetchStudentsBtn.disabled = false;
                fetchStudentsBtn.innerHTML = '<i class="bi bi-people"></i> Fetch Students';
                showToast('Error fetching students. Please try again.', false);
            }
        });
    });
}

if (selectAllChk) {
    selectAllChk.addEventListener('change', function () {
        document.querySelectorAll('.student-fetch-chk').forEach(c => { c.checked = this.checked; });
    });
}

if (addSelectedBtn) {
    addSelectedBtn.addEventListener('click', function () {
        const ids = getSelectedStudentIds();
        if (ids.length === 0) {
            showToast('Please select at least one student.', false);
            return;
        }

        addSelectedBtn.disabled = true;
        addSelectedBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Adding…';

        $.ajax({
            url: window.MANAGE_CLASS_URL,
            method: 'POST',
            data: { _token: csrfToken, action: 'add_bulk', student_ids: ids, schedule_id: currentScheduleId },
            success: function (response) {
                const data = parseMaybeJson(response);
                addSelectedBtn.disabled = false;
                addSelectedBtn.innerHTML = '<i class="bi bi-person-check"></i> Add Selected';
                if (data.success) {
                    showToast(data.message, true);
                    setTimeout(() => location.reload(), 1200);
                } else {
                    showToast(data.message || 'Error adding students.', false);
                }
            },
            error: function () {
                addSelectedBtn.disabled = false;
                addSelectedBtn.innerHTML = '<i class="bi bi-person-check"></i> Add Selected';
                showToast('Error adding students. Please try again.', false);
            }
        });
    });
}

// Remove student via AJAX
const removeModal = new bootstrap.Modal(document.getElementById('removeModal'));

document.addEventListener('click', function (e) {
    if (e.target.closest('.remove-student')) {
        const btn = e.target.closest('.remove-student');
        document.getElementById('removeStudentName').textContent = btn.getAttribute('data-student-name');
        pendingRemoval = btn.getAttribute('data-enrollment-id');
        removeModal.show();
    }
});

document.getElementById('confirmRemoveBtn').addEventListener('click', function () {
    if (pendingRemoval) {
        $.ajax({
            url: window.MANAGE_CLASS_URL,
            method: 'POST',
            data: { _token: csrfToken, action: 'remove_student', enrollment_id: pendingRemoval, schedule_id: currentScheduleId },
            success: function (response) {
                const data = parseMaybeJson(response);
                if (data.success) {
                    showToast(data.message, true);
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.message, false);
                }
                removeModal.hide();
                pendingRemoval = null;
            },
            error: function () {
                showToast('Error removing student', false);
                removeModal.hide();
                pendingRemoval = null;
            }
        });
    }
});