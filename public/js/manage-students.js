(function () {
  let currentSectionId = null;
  let currentPage = 1;
  let currentSearchQuery = '';

  const sectionsData = window.sectionsData || {};
  const ajaxBaseUrl = window.ajaxBaseUrl || '/admin/manage-students';

  function init() {
    renderSections('11');
    renderSections('12');
    initSearch();
    initMobileNav();
  }

  function renderSections(gradeLevel) {
    const container = document.getElementById(gradeLevel === '11' ? 'grade11Sections' : 'grade12Sections');
    if (!container) return;

    let html = '';

    // Academic sections
    const academicSections = (sectionsData['Academic'] && sectionsData['Academic'][gradeLevel]) ? sectionsData['Academic'][gradeLevel] : [];
    academicSections.forEach(section => {
      html += createSectionCard(section, gradeLevel);
    });

    // TechPro sections
    const techproSections = (sectionsData['TechPro'] && sectionsData['TechPro'][gradeLevel]) ? sectionsData['TechPro'][gradeLevel] : [];
    techproSections.forEach(section => {
      html += createSectionCard(section, gradeLevel);
    });

    if (!html) {
      html = '<div class="empty-state-modern"><i class="bi bi-inbox"></i><p>No sections found</p></div>';
    }

    container.innerHTML = html;
  }

  function createSectionCard(section, gradeLevel) {
    return `
            <div class="section-card" onclick="window.showSectionStudents && window.showSectionStudents(${section.id})">
                <div class="section-name">${escapeHtml(section.section_name)}</div>
                <div class="section-stats">
                    <span><i class="bi bi-people"></i> <span class="student-count">${section.current_students || 0}</span> / ${section.max_students || 45}</span>
                    <span><i class="bi bi-building"></i> ${escapeHtml(section.room_number || 'No room')}</span>
                </div>
                <div class="section-adviser">
                    <i class="bi bi-person-badge"></i> Adviser: ${escapeHtml(section.adviser_name || 'Not assigned')}
                </div>
            </div>
        `;
  }

  window.showSectionStudents = function (sectionId) {
    currentSectionId = sectionId;
    currentPage = 1;
    currentSearchQuery = '';

    // Find section info
    let sectionInfo = '';
    for (const track in sectionsData) {
      for (const grade in sectionsData[track]) {
        const section = sectionsData[track][grade].find(s => s.id == sectionId);
        if (section) {
          document.getElementById('studentsViewTitle').innerHTML = `${escapeHtml(section.section_name)} <small class="text-muted">(${track} Track, Grade ${grade})</small>`;
          sectionInfo = `${track} Track, Grade ${grade} | Adviser: ${section.adviser_name || 'TBA'}`;
          break;
        }
      }
    }
    document.getElementById('studentsViewInfo').innerHTML = sectionInfo;
    document.getElementById('studentsView').style.display = 'block';
    document.getElementById('studentsView').scrollIntoView({ behavior: 'smooth' });

    loadStudents();
    document.getElementById('studentSearchInput').value = '';
  };

  window.hideStudentsView = function () {
    document.getElementById('studentsView').style.display = 'none';
    currentSectionId = null;
  };

  function loadStudents() {
    if (!currentSectionId) return;

    showLoading();

    let url = `${ajaxBaseUrl}?ajax=get_section_students&section_id=${currentSectionId}&page=${currentPage}`;
    if (currentSearchQuery) {
      url = `${ajaxBaseUrl}?ajax=search_students&section_id=${currentSectionId}&query=${encodeURIComponent(currentSearchQuery)}&page=${currentPage}`;
    }

    fetch(url, {
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          renderStudentsTable(data.students || []);
          renderPagination(data.total_pages || 1, data.page || 1);
        } else {
          document.getElementById('studentsTableBody').innerHTML = '<tr><td colspan="6" class="text-center text-danger">Failed to load students</td></tr>';
        }
      })
      .catch(error => {
        console.error('Error:', error);
        document.getElementById('studentsTableBody').innerHTML = '<tr><td colspan="6" class="text-center text-danger">Error loading students</td></tr>';
      });
  }

  function renderStudentsTable(students) {
    const tbody = document.getElementById('studentsTableBody');

    if (!students.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No students found</td></tr>';
      return;
    }

    let html = '';
    students.forEach(student => {
      const statusClass = `status-${(student.enrollment_status || 'Enrolled').toLowerCase()}`;
      html += `
                <tr>
                    <td class="student-id-cell">${escapeHtml(student.student_id)}</td>
                    <td class="student-name-cell">${escapeHtml(student.first_name)} ${escapeHtml(student.last_name)}</td>
                    <td>${escapeHtml(student.email || 'No email')}</td>
                    <td><span class="status-badge status-enrolled" style="background:rgba(45,106,79,0.1);color:#2d6a4f;">${escapeHtml(student.track_type)}</span></td>
                    <td><span class="status-badge ${statusClass}">${escapeHtml(student.enrollment_status || 'Enrolled')}</span></td>
                    <td>
                        <div class="action-buttons">
                            <button class="action-btn edit" onclick="window.editStudent && window.editStudent(${student.id})" title="Edit Profile">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="action-btn logs" onclick="window.viewActivityLogs && window.viewActivityLogs(${student.id})" title="Activity Logs">
                                <i class="bi bi-clock-history"></i>
                            </button>
                            <button class="action-btn delete" onclick="window.deleteStudent && window.deleteStudent(${student.id})" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
    });

    tbody.innerHTML = html;
  }

  function renderPagination(totalPages, currentPageNum) {
    const container = document.getElementById('studentsPagination');
    if (totalPages <= 1) {
      container.innerHTML = '';
      return;
    }

    let html = '';

    if (currentPageNum > 1) {
      html += `<button class="page-btn-modern" onclick="window.goToPage(${currentPageNum - 1})"><i class="bi bi-chevron-left"></i></button>`;
    }

    const startPage = Math.max(1, currentPageNum - 2);
    const endPage = Math.min(totalPages, currentPageNum + 2);

    if (startPage > 1) {
      html += `<button class="page-btn-modern" onclick="window.goToPage(1)">1</button>`;
      if (startPage > 2) html += `<span class="page-btn-modern disabled">...</span>`;
    }

    for (let i = startPage; i <= endPage; i++) {
      html += `<button class="page-btn-modern ${i === currentPageNum ? 'active' : ''}" onclick="window.goToPage(${i})">${i}</button>`;
    }

    if (endPage < totalPages) {
      if (endPage < totalPages - 1) html += `<span class="page-btn-modern disabled">...</span>`;
      html += `<button class="page-btn-modern" onclick="window.goToPage(${totalPages})">${totalPages}</button>`;
    }

    if (currentPageNum < totalPages) {
      html += `<button class="page-btn-modern" onclick="window.goToPage(${currentPageNum + 1})"><i class="bi bi-chevron-right"></i></button>`;
    }

    container.innerHTML = html;
  }

  window.goToPage = function (page) {
    currentPage = page;
    loadStudents();
  };

  function initSearch() {
    const searchInput = document.getElementById('studentSearchInput');
    if (!searchInput) return;

    let timeout;
    searchInput.addEventListener('input', function () {
      clearTimeout(timeout);
      timeout = setTimeout(() => {
        currentSearchQuery = this.value;
        currentPage = 1;
        loadStudents();
      }, 300);
    });
  }

  window.editStudent = function (id) {
    fetch(`${ajaxBaseUrl}?ajax=get_student&id=${id}`)
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          const student = data.student;
          document.getElementById('edit_student_id').value = student.id;
          document.getElementById('edit_first_name').value = student.first_name || '';
          document.getElementById('edit_last_name').value = student.last_name || '';
          document.getElementById('edit_email').value = student.email || '';
          document.getElementById('edit_phone').value = student.phone || '';
          document.getElementById('edit_parent_name').value = student.parent_name || '';
          document.getElementById('edit_parent_phone').value = student.parent_phone || '';
          document.getElementById('edit_track_type').value = student.track_type || 'Academic';
          document.getElementById('edit_grade_level').value = student.grade_level || '11';
          document.getElementById('edit_status').value = student.enrollment_status || 'Enrolled';

          // Filter section dropdown
          const sectionSelect = document.getElementById('editStudentSectionSelect');
          if (sectionSelect) {
            const track = student.track_type || 'Academic';
            const grade = student.grade_level || '11';
            Array.from(sectionSelect.options).forEach(opt => {
              if (!opt.value) return;
              const optTrack = opt.getAttribute('data-track');
              const optGrade = opt.getAttribute('data-grade');
              opt.hidden = !(optTrack === track && optGrade === grade);
            });
            sectionSelect.value = student.section_id || '';
          }

          // Load activity logs
          loadActivityLogs(id);

          new bootstrap.Modal(document.getElementById('editStudentModal')).show();
        }
      });
  };

  window.viewActivityLogs = function (id) {
    window.editStudent(id);
  };

  function loadActivityLogs(studentId) {
    const container = document.getElementById('activityLogsContainer');
    if (!container) return;

    container.innerHTML = '<div class="text-center py-3"><div class="loading-spinner"></div><p class="mt-2 small">Loading...</p></div>';

    fetch(`${ajaxBaseUrl}?ajax=get_activity_logs&id=${studentId}`)
      .then(response => response.json())
      .then(data => {
        if (data.success && data.logs && data.logs.length) {
          let html = '';
          data.logs.forEach(log => {
            html += `
                            <div class="activity-log-item">
                                <div class="activity-log-time"><i class="bi bi-clock"></i> ${new Date(log.created_at).toLocaleString()}</div>
                                <div class="activity-log-action">${escapeHtml(log.action)}</div>
                                <div class="activity-log-detail">${escapeHtml(log.details || '')}</div>
                            </div>
                        `;
          });
          container.innerHTML = html;
        } else {
          container.innerHTML = '<div class="text-muted text-center py-3">No activity logs found</div>';
        }
      })
      .catch(() => {
        container.innerHTML = '<div class="text-muted text-center py-3">Unable to load activity logs</div>';
      });
  }

  window.deleteStudent = function (id) {
    document.getElementById('delete_student_id').value = id;
    new bootstrap.Modal(document.getElementById('deleteStudentModal')).show();
  };

  window.downloadTemplate = function () {
    const csv = "Student ID,First Name,Last Name,Email,Phone,Track,Grade,Parent Name,Parent Phone\n" +
      "IMNHS2024001,John,Doe,john.doe@email.com,09123456789,Academic,11,Jane Doe,09123456790\n" +
      "IMNHS2024002,Jane,Smith,jane.smith@email.com,09234567890,TechPro,11,John Smith,09234567891";
    const blob = new Blob([csv], { type: 'text/csv' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'student_import_template.csv';
    link.click();
    URL.revokeObjectURL(link.href);
  };

  function initMobileNav() {
    const menuToggle = document.getElementById('menuToggle');
    const appContainer = document.getElementById('appContainer');
    if (menuToggle && appContainer) {
      menuToggle.addEventListener('click', () => appContainer.classList.toggle('sidebar-active'));
    }
  }

  function showLoading() {
    document.getElementById('studentsTableBody').innerHTML = '<tr><td colspan="6" class="text-center"><div class="loading-spinner"></div><p class="mt-2">Loading...</p></td></tr>';
  }

  function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  // Initialize
  document.addEventListener('DOMContentLoaded', init);

  // Expose data globally
  window.sectionsData = sectionsData;
  window.ajaxBaseUrl = ajaxBaseUrl;
})();