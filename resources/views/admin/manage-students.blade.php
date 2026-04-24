@extends('layouts.admin')

@section('title', 'LEARNOVA++ | Manage Students')

@push('styles')
<style>
    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: white;
        border-radius: 1rem;
        padding: 1.25rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(45, 106, 79, 0.1);
    }

    .stat-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.75rem;
    }

    .stat-title {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6c757d;
    }

    .stat-icon {
        width: 2rem;
        height: 2rem;
        border-radius: 0.75rem;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(45, 106, 79, 0.1);
        color: #2d6a4f;
    }

    .stat-value {
        font-size: 1.75rem;
        font-weight: 800;
        color: #2d6a4f;
        margin-bottom: 0.25rem;
    }

    .stat-label {
        font-size: 0.7rem;
        color: #6c757d;
    }

    /* Students Table */
    .students-card {
        background: white;
        border-radius: 1rem;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        border: 1px solid #e9ecef;
    }

    .card-header {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #e9ecef;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
        background: #f8f9fa;
    }

    .card-header h3 {
        margin: 0;
        font-size: 1rem;
        font-weight: 700;
        color: #2d6a4f;
    }

    .search-box {
        display: flex;
        gap: 0.5rem;
    }

    .search-box input {
        padding: 0.5rem 0.75rem;
        border: 1px solid #dee2e6;
        border-radius: 0.5rem;
        font-size: 0.875rem;
        width: 250px;
    }

    .search-box input:focus {
        outline: none;
        border-color: #2d6a4f;
    }

    .table-container {
        overflow-x: auto;
    }

    .students-table {
        width: 100%;
        border-collapse: collapse;
    }

    .students-table th {
        padding: 0.75rem 1rem;
        text-align: left;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #6c757d;
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
    }

    .students-table td {
        padding: 0.75rem 1rem;
        font-size: 0.875rem;
        border-bottom: 1px solid #e9ecef;
        vertical-align: middle;
    }

    .students-table tr:hover {
        background: #f8f9fa;
    }

    /* Status Badges */
    .status-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 2rem;
        font-size: 0.7rem;
        font-weight: 600;
    }

    .status-Enrolled {
        background: #d4edda;
        color: #155724;
    }

    .status-Dropped {
        background: #f8d7da;
        color: #721c24;
    }

    .status-Transferred {
        background: #fff3cd;
        color: #856404;
    }

    .status-Graduated {
        background: #cfe2ff;
        color: #084298;
    }

    /* Action Buttons */
    .action-btn {
        padding: 0.375rem 0.75rem;
        border-radius: 0.5rem;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        border: none;
        background: none;
    }

    .action-btn.edit {
        color: #2d6a4f;
        background: rgba(45, 106, 79, 0.1);
    }

    .action-btn.edit:hover {
        background: #2d6a4f;
        color: white;
    }

    .action-btn.logs {
        color: #17a2b8;
        background: rgba(23, 162, 184, 0.1);
    }

    .action-btn.logs:hover {
        background: #17a2b8;
        color: white;
    }

    /* Pagination */
    .pagination-container {
        padding: 1rem;
        display: flex;
        justify-content: flex-end;
        border-top: 1px solid #e9ecef;
    }

    .pagination {
        display: flex;
        gap: 0.25rem;
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .pagination li {
        display: inline-block;
    }

    .pagination a, .pagination span {
        display: inline-block;
        padding: 0.375rem 0.75rem;
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        font-size: 0.75rem;
        color: #2d6a4f;
        text-decoration: none;
        transition: all 0.2s;
    }

    .pagination a:hover {
        background: #2d6a4f;
        color: white;
        border-color: #2d6a4f;
    }

    .pagination .active span {
        background: #2d6a4f;
        color: white;
        border-color: #2d6a4f;
    }

    /* Modal Styles */
    .modal-lg {
        max-width: 700px;
    }

    .form-section-title {
        font-size: 0.875rem;
        font-weight: 700;
        color: #2d6a4f;
        margin: 1rem 0 0.75rem 0;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid #e9ecef;
    }

    .activity-log-item {
        padding: 0.75rem;
        border-left: 3px solid #2d6a4f;
        background: #f8f9fa;
        margin-bottom: 0.5rem;
        border-radius: 0.5rem;
    }

    .activity-log-time {
        font-size: 0.7rem;
        color: #6c757d;
        margin-bottom: 0.25rem;
    }

    .activity-log-action {
        font-weight: 600;
        color: #2d6a4f;
        font-size: 0.8rem;
    }

    .activity-log-detail {
        font-size: 0.75rem;
        color: #495057;
    }

    .empty-state {
        text-align: center;
        padding: 3rem;
        color: #6c757d;
    }

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .card-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .search-box input {
            width: 100%;
        }
        
        .students-table th,
        .students-table td {
            padding: 0.5rem;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Total Students</span>
                <div class="stat-icon"><i class="bi bi-people"></i></div>
            </div>
            <div class="stat-value">{{ $total_students ?? 0 }}</div>
            <div class="stat-label">Enrolled students</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Grade 11</span>
                <div class="stat-icon"><i class="bi bi-book"></i></div>
            </div>
            <div class="stat-value">{{ $grade11_count ?? 0 }}</div>
            <div class="stat-label">Students</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Grade 12</span>
                <div class="stat-icon"><i class="bi bi-mortarboard"></i></div>
            </div>
            <div class="stat-value">{{ $grade12_count ?? 0 }}</div>
            <div class="stat-label">Students</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Active Sections</span>
                <div class="stat-icon"><i class="bi bi-grid"></i></div>
            </div>
            <div class="stat-value">{{ $total_sections ?? 0 }}</div>
            <div class="stat-label">Sections</div>
        </div>
    </div>

    <!-- Students Table -->
    <div class="students-card">
        <div class="card-header">
            <h3><i class="bi bi-person-vcard me-2"></i>Student List</h3>
            <div class="search-box">
                <input type="text" id="searchInput" class="form-control" placeholder="Search by name or ID...">
            </div>
        </div>
        <div class="table-container">
            <table class="students-table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Program</th>
                        <th>Grade</th>
                        <th>Section</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="studentsTableBody">
                    @if(isset($students) && count($students) > 0)
                        @foreach($students as $student)
                        <tr data-student-id="{{ $student['id'] }}">
                            <td><strong>{{ $student['student_id'] }}</strong></td>
                            <td>{{ $student['first_name'] }} {{ $student['last_name'] }}</td>
                            <td>{{ $student['email'] }}</td>
                            <td><span class="status-badge" style="background:rgba(45,106,79,0.1);color:#2d6a4f;">{{ $student['track_type'] }}</span></td>
                            <td>Grade {{ $student['grade_level'] }}</td>
                            <td>{{ $student['section_name'] ?? 'Not Assigned' }}</td>
                            <td><span class="status-badge status-{{ $student['enrollment_status'] }}">{{ $student['enrollment_status'] }}</span></td>
                            <td>
                                <button class="action-btn edit" onclick="editStudent({{ $student['id'] }})">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                                <button class="action-btn logs" onclick="viewActivityLogs({{ $student['id'] }})">
                                    <i class="bi bi-clock-history"></i> Logs
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="8" class="empty-state">No students found</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if(isset($students) && method_exists($students, 'links'))
        <div class="pagination-container">
            {{ $students->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Edit Student Modal (used for both Edit and Logs) -->
<div class="modal fade" id="editStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editStudentModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Student Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('admin.manage-students') }}" id="editStudentForm">
                @csrf
                <input type="hidden" name="action" value="update_student">
                <input type="hidden" name="student_id" id="edit_student_id">
                <div class="modal-body">
                    <!-- Personal Information -->
                    <div class="form-section-title">Personal Information</div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="first_name" id="edit_first_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="last_name" id="edit_last_name" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" id="edit_email" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone" id="edit_phone" maxlength="11" placeholder="09XXXXXXXXX">
                        </div>
                    </div>

                    <!-- Parent Information -->
                    <div class="form-section-title">Parent/Guardian Information</div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Parent/Guardian Name</label>
                            <input type="text" class="form-control" name="parent_name" id="edit_parent_name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Parent/Guardian Phone</label>
                            <input type="tel" class="form-control" name="parent_phone" id="edit_parent_phone" maxlength="11" placeholder="09XXXXXXXXX">
                        </div>
                    </div>

                    <!-- Academic Information -->
                    <div class="form-section-title">Academic Information</div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Program</label>
                            <select class="form-select" name="track_type" id="edit_track_type">
                                <option value="Academic">Academic Track</option>
                                <option value="TechPro">TechPro Track</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Grade Level</label>
                            <select class="form-select" name="grade_level" id="edit_grade_level">
                                <option value="11">Grade 11</option>
                                <option value="12">Grade 12</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Section</label>
                            <select name="section_id" id="edit_section_id" class="form-select">
                                <option value="">Select Section</option>
                                @foreach($section_options ?? [] as $opt)
                                    <option value="{{ $opt['id'] }}" data-track="{{ $opt['track_norm'] }}" data-grade="{{ $opt['grade_norm'] }}">
                                        {{ $opt['section_name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Enrollment Status -->
                    <div class="form-section-title">Enrollment Status</div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <select class="form-select" name="enrollment_status" id="edit_status">
                                <option value="Enrolled">Enrolled</option>
                                <option value="Dropped">Dropped</option>
                                <option value="Transferred">Transferred</option>
                                <option value="Graduated">Graduated</option>
                            </select>
                        </div>
                    </div>

                    <!-- Activity Logs -->
                    <div class="form-section-title">Recent Activity</div>
                    <div id="activityLogsContainer" class="mb-3" style="max-height: 250px; overflow-y: auto;">
                        <div class="text-muted text-center py-3">Loading activity logs...</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check me-1"></i>Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const ajaxBaseUrl = "{{ route('admin.manage-students', [], false) }}";

function editStudent(id) {
    fetch(`${ajaxBaseUrl}?ajax=get_student&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const student = data.student;
                
                // Reset modal title and show all sections
                document.getElementById('editStudentModalLabel').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Edit Student Profile';
                
                // Show all form sections
                document.querySelectorAll('#editStudentForm .form-section-title').forEach(el => {
                    el.style.display = 'block';
                });
                document.querySelectorAll('#editStudentForm .row').forEach(el => {
                    if (el.closest('.modal-body')) {
                        el.style.display = '';
                    }
                });
                document.getElementById('activityLogsContainer').style.display = 'block';
                
                // Fill form with student data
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
                
                // Filter and set section
                filterSectionOptions();
                document.getElementById('edit_section_id').value = student.section_id || '';
                
                // Reset modal footer
                const modalFooter = document.querySelector('#editStudentModal .modal-footer');
                modalFooter.innerHTML = `
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check me-1"></i>Save Changes</button>
                `;
                
                // Load activity logs
                loadActivityLogs(id);
                
                new bootstrap.Modal(document.getElementById('editStudentModal')).show();
            }
        });
}

function viewActivityLogs(id) {
    fetch(`${ajaxBaseUrl}?ajax=get_student&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const student = data.student;
                
                // Set modal title for logs view
                document.getElementById('editStudentModalLabel').innerHTML = `<i class="bi bi-clock-history me-2"></i>Activity Logs - ${escapeHtml(student.first_name)} ${escapeHtml(student.last_name)}`;
                
                // Hide edit form sections, keep only logs
                document.querySelectorAll('#editStudentForm .form-section-title').forEach(el => {
                    if (el.textContent !== 'Recent Activity') {
                        el.style.display = 'none';
                    } else {
                        el.style.display = 'block';
                    }
                });
                document.querySelectorAll('#editStudentForm .row').forEach(el => {
                    if (el.closest('.modal-body') && !el.querySelector('.form-section-title')) {
                        el.style.display = 'none';
                    }
                });
                document.getElementById('activityLogsContainer').style.display = 'block';
                
                // Change modal footer to just close button
                const modalFooter = document.querySelector('#editStudentModal .modal-footer');
                modalFooter.innerHTML = `
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                `;
                
                // Load activity logs
                loadActivityLogs(id);
                
                new bootstrap.Modal(document.getElementById('editStudentModal')).show();
            }
        });
}

function filterSectionOptions() {
    const track = document.getElementById('edit_track_type').value;
    const grade = document.getElementById('edit_grade_level').value;
    const sectionSelect = document.getElementById('edit_section_id');
    
    Array.from(sectionSelect.options).forEach(opt => {
        if (!opt.value) return;
        const optTrack = opt.getAttribute('data-track');
        const optGrade = opt.getAttribute('data-grade');
        
        if (optTrack === track && optGrade === grade) {
            opt.style.display = '';
        } else {
            opt.style.display = 'none';
        }
    });
}

document.getElementById('edit_track_type')?.addEventListener('change', filterSectionOptions);
document.getElementById('edit_grade_level')?.addEventListener('change', filterSectionOptions);

function loadActivityLogs(studentId) {
    const container = document.getElementById('activityLogsContainer');
    container.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div><p class="mt-2 small">Loading...</p></div>';
    
    fetch(`${ajaxBaseUrl}?ajax=get_activity_logs&id=${studentId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.logs && data.logs.length > 0) {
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

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Search functionality
document.getElementById('searchInput')?.addEventListener('keyup', function(e) {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#studentsTableBody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});
</script>
@endsection