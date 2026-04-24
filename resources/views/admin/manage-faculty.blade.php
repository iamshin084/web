@extends('layouts.admin')

@section('title', 'LEARNOVA++ | Manage Faculty Accounts')

@push('styles')
<style>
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

    .faculty-card {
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

    .table-container {
        overflow-x: auto;
    }

    .faculty-table {
        width: 100%;
        border-collapse: collapse;
    }

    .faculty-table th {
        padding: 0.75rem 1rem;
        text-align: left;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #6c757d;
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
    }

    .faculty-table td {
        padding: 0.75rem 1rem;
        font-size: 0.875rem;
        border-bottom: 1px solid #e9ecef;
        vertical-align: middle;
    }

    .faculty-table tr:hover {
        background: #f8f9fa;
    }

    .status-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 2rem;
        font-size: 0.7rem;
        font-weight: 600;
    }

    .status-Active {
        background: #d4edda;
        color: #155724;
    }

    .status-Inactive {
        background: #f8d7da;
        color: #721c24;
    }

    .action-buttons {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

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

    .action-btn.assign {
        color: #ffc107;
        background: rgba(255, 193, 7, 0.1);
    }

    .action-btn.assign:hover {
        background: #ffc107;
        color: white;
    }

    .modal-lg {
        max-width: 800px;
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

    .pagination a, .pagination span {
        display: inline-block;
        padding: 0.375rem 0.75rem;
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        font-size: 0.75rem;
        color: #2d6a4f;
        text-decoration: none;
    }

    .pagination a:hover {
        background: #2d6a4f;
        color: white;
    }

    .pagination .active span {
        background: #2d6a4f;
        color: white;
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
        
        .faculty-table th,
        .faculty-table td {
            padding: 0.5rem;
            font-size: 0.75rem;
        }
        
        .action-buttons {
            flex-direction: column;
            gap: 0.25rem;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Total Teachers</span>
                <div class="stat-icon"><i class="bi bi-people"></i></div>
            </div>
            <div class="stat-value">{{ $total_faculty ?? 0 }}</div>
            <div class="stat-label">Total faculty members</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Grade 11 Teachers</span>
                <div class="stat-icon"><i class="bi bi-book"></i></div>
            </div>
            <div class="stat-value">{{ $grade11_faculty ?? 0 }}</div>
            <div class="stat-label">Assigned to Grade 11</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Grade 12 Teachers</span>
                <div class="stat-icon"><i class="bi bi-mortarboard"></i></div>
            </div>
            <div class="stat-value">{{ $grade12_faculty ?? 0 }}</div>
            <div class="stat-label">Assigned to Grade 12</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Active</span>
                <div class="stat-icon"><i class="bi bi-check-circle"></i></div>
            </div>
            <div class="stat-value">{{ $active_faculty ?? 0 }}</div>
            <div class="stat-label">Active accounts</div>
        </div>
    </div>

    <div class="faculty-card">
        <div class="card-header">
            <h3><i class="bi bi-person-badge me-2"></i>Faculty List</h3>
            <div class="search-box">
                <input type="text" id="searchInput" class="form-control" placeholder="Search by name or email...">
            </div>
        </div>

        <div class="table-container">
            <table class="faculty-table">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Program</th>
                        <th>Grade Level</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="facultyTableBody">
                    @if(isset($faculty_list) && count($faculty_list) > 0)
                        @foreach($faculty_list as $faculty)
                        <tr data-faculty-id="{{ $faculty['user_id'] }}" data-name="{{ strtolower($faculty['name']) }}" data-email="{{ strtolower($faculty['email']) }}">
                            <td><strong>{{ $faculty['user_id'] }}</strong></td>
                            <td>{{ $faculty['name'] }}</td>
                            <td>{{ $faculty['email'] }}</td>
                            <td>{{ $faculty['mobile_phone'] ?? 'N/A' }}</td>
                            <td>{{ $faculty['program_name'] ?? 'Not Assigned' }}</td>
                            <td>{{ $faculty['grade_level'] ?? 'N/A' }}</td>
                            <td><span class="status-badge status-{{ $faculty['status'] ?? 'Active' }}">{{ $faculty['status'] ?? 'Active' }}</span></td>
                            <td>
                                <div class="action-buttons">
                                    <button type="button" class="action-btn edit" onclick="editFaculty({{ $faculty['user_id'] }})">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <button type="button" class="action-btn logs" onclick="viewActivityLogs({{ $faculty['user_id'] }})">
                                        <i class="bi bi-clock-history"></i> Logs
                                    </button>
                                    <button type="button" class="action-btn assign" onclick="openAssignModal({{ $faculty['user_id'] }}, '{{ addslashes($faculty['name']) }}')">
                                        <i class="bi bi-link-45deg"></i> Assign
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="8" class="empty-state">No faculty members found</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        
        @if(isset($faculty_list) && method_exists($faculty_list, 'links'))
        <div class="pagination-container">
            {{ $faculty_list->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Edit Faculty Modal -->
<div class="modal fade" id="editFacultyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Faculty Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editFacultyForm">
                @csrf
                <input type="hidden" name="action" value="update_faculty">
                <input type="hidden" name="user_id" id="edit_faculty_id">
                <div class="modal-body">
                    <div class="form-section-title">Personal Information</div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="edit_faculty_name" readonly disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_faculty_email" readonly disabled>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Mobile Phone</label>
                            <input type="tel" class="form-control" name="mobile_phone" id="edit_faculty_phone" maxlength="11" placeholder="09XXXXXXXXX">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="edit_faculty_status">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-section-title">Recent Activity</div>
                    <div id="activityLogsContainer" style="max-height: 250px; overflow-y: auto;">
                        <div class="text-muted text-center py-3">Loading activity logs...</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Assign Faculty Modal -->
<div class="modal fade" id="assignFacultyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #ffc107;">
                <h5 class="modal-title"><i class="bi bi-link-45deg me-2"></i>Assign Faculty to Class</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="assignFacultyForm">
                @csrf
                <input type="hidden" name="action" value="assign_faculty">
                <input type="hidden" name="faculty_id" id="assign_faculty_id">
                <div class="modal-body">
                    <div class="alert alert-info mb-3">
                        <strong>Assigning to:</strong> <span id="assign_faculty_name"></span>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Program/Track <span class="text-danger">*</span></label>
                            <select name="program_id" id="assign_program_id" class="form-select" required>
                                <option value="">Select Program</option>
                                @foreach($programs ?? [] as $prog)
                                    <option value="{{ $prog['id'] }}">{{ $prog['program_name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Grade Level <span class="text-danger">*</span></label>
                            <select name="grade_level" id="assign_grade_level" class="form-select" required>
                                <option value="">Select Grade</option>
                                <option value="11">Grade 11</option>
                                <option value="12">Grade 12</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Section <span class="text-danger">*</span></label>
                            <select name="section_id" id="assign_section_id" class="form-select" required>
                                <option value="">Select Section</option>
                                @foreach($sections ?? [] as $sec)
                                    <option value="{{ $sec['id'] }}" data-track="{{ $sec['track_type'] }}" data-grade="{{ $sec['grade_level'] }}">
                                        {{ $sec['section_name'] }} ({{ $sec['track_type'] }} - G{{ $sec['grade_level'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Subject <span class="text-danger">*</span></label>
                            <select name="subject_id" id="assign_subject_id" class="form-select" required>
                                <option value="">Select Subject</option>
                                @foreach($subjects ?? [] as $subj)
                                    <option value="{{ $subj['id'] }}" data-program="{{ $subj['program_id'] }}" data-grade="{{ $subj['grade_level'] }}">
                                        {{ $subj['subject_code'] }} - {{ $subj['subject_name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Room</label>
                            <select name="room_id" id="assign_room_id" class="form-select">
                                <option value="">Select Room (Optional)</option>
                                @foreach($rooms ?? [] as $room)
                                    <option value="{{ $room['id'] }}">{{ $room['room_number'] ?? $room['room_code'] }} - {{ $room['building'] ?? '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Time / Schedule</label>
                            <input type="text" name="schedule_time" id="assign_schedule_time" class="form-control" placeholder="e.g., Monday 8:00 AM - 9:00 AM">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Grading Period</label>
                            <select name="grading_period" id="assign_grading_period" class="form-select" required>
                                <option value="1st Semester">1st Semester</option>
                                <option value="2nd Semester">2nd Semester</option>
                                <option value="3rd Semester + Summer Class">3rd Semester + Summer Class</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Academic Year</label>
                            <select name="academic_year_id" id="assign_academic_year_id" class="form-select" required>
                                <option value="">Select Academic Year</option>
                                @foreach($academic_years ?? [] as $ay)
                                    <option value="{{ $ay['id'] }}">{{ $ay['academic_year'] }} - {{ $ay['semester'] ?? 'N/A' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Activity Logs Modal -->
<div class="modal fade" id="activityLogsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: #17a2b8; color: white;">
                <h5 class="modal-title"><i class="bi bi-clock-history me-2"></i>Activity Logs — <span id="logs_faculty_name"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="logsModalContainer" style="max-height: 450px; overflow-y: auto;">
                    <div class="text-center py-3 text-muted">Loading...</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
const ajaxBaseUrl = "{{ route('admin.manage-faculty', [], false) }}";
let currentFacultyId = null;

// ============================================================
// EDIT FACULTY FUNCTION
// ============================================================
function editFaculty(id) {
    fetch(`${ajaxBaseUrl}?ajax=get_faculty&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const faculty = data.faculty;
                document.getElementById('edit_faculty_id').value = faculty.user_id;
                document.getElementById('edit_faculty_name').value = faculty.name || '';
                document.getElementById('edit_faculty_email').value = faculty.email || '';
                document.getElementById('edit_faculty_phone').value = faculty.mobile_phone || '';
                document.getElementById('edit_faculty_status').value = faculty.status || 'Active';
                loadActivityLogs(id);
                new bootstrap.Modal(document.getElementById('editFacultyModal')).show();
            } else {
                alert('Error loading faculty data');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading faculty data');
        });
}

// ============================================================
// VIEW ACTIVITY LOGS FUNCTION — opens dedicated Logs modal
// ============================================================
function viewActivityLogs(id) {
    fetch(`${ajaxBaseUrl}?ajax=get_faculty&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('logs_faculty_name').textContent = data.faculty.name || '';
                loadLogsIntoModal(id, 'logsModalContainer');
                new bootstrap.Modal(document.getElementById('activityLogsModal')).show();
            } else {
                alert('Error loading faculty data');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading faculty data');
        });
}

// ============================================================
// LOAD ACTIVITY LOGS — reusable, accepts a container element id
// ============================================================
function loadLogsIntoModal(facultyId, containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    container.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div><p class="mt-2 small">Loading...</p></div>';

    fetch(`${ajaxBaseUrl}?ajax=get_activity_logs&id=${facultyId}`)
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

// Keep loadActivityLogs pointing at the edit modal's container (used by editFaculty)
function loadActivityLogs(facultyId) {
    loadLogsIntoModal(facultyId, 'activityLogsContainer');
}

// ============================================================
// OPEN ASSIGN MODAL
// ============================================================
function openAssignModal(facultyId, facultyName) {
    currentFacultyId = facultyId;
    document.getElementById('assign_faculty_id').value = facultyId;
    document.getElementById('assign_faculty_name').textContent = facultyName;
    
    // Reset form
    document.getElementById('assign_program_id').value = '';
    document.getElementById('assign_grade_level').value = '';
    document.getElementById('assign_section_id').value = '';
    document.getElementById('assign_subject_id').value = '';
    document.getElementById('assign_room_id').value = '';
    document.getElementById('assign_schedule_time').value = '';
    document.getElementById('assign_academic_year_id').value = '';
    
    new bootstrap.Modal(document.getElementById('assignFacultyModal')).show();
}

// ============================================================
// SUBMIT ASSIGNMENT
// ============================================================
document.getElementById('assignFacultyForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('assignment_type', 'class');
    
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';
    
    fetch(`${ajaxBaseUrl}`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Assignment saved successfully!');
            bootstrap.Modal.getInstance(document.getElementById('assignFacultyModal')).hide();
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Failed to save assignment'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error saving assignment');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = 'Save Assignment';
    });
});

// ============================================================
// SUBMIT EDIT FACULTY FORM
// ============================================================
document.getElementById('editFacultyForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';
    
    fetch(`${ajaxBaseUrl}`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Faculty updated successfully!');
            bootstrap.Modal.getInstance(document.getElementById('editFacultyModal')).hide();
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Failed to update faculty'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error updating faculty');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = 'Save Changes';
    });
});

// ============================================================
// FILTER SECTIONS AND SUBJECTS
// ============================================================
document.getElementById('assign_program_id')?.addEventListener('change', filterSectionsAndSubjects);
document.getElementById('assign_grade_level')?.addEventListener('change', filterSectionsAndSubjects);

function filterSectionsAndSubjects() {
    const programId = document.getElementById('assign_program_id')?.value;
    const gradeLevel = document.getElementById('assign_grade_level')?.value;
    
    // Filter sections
    const sectionSelect = document.getElementById('assign_section_id');
    if (sectionSelect) {
        const options = sectionSelect.querySelectorAll('option');
        options.forEach(opt => {
            if (!opt.value) return;
            const track = opt.getAttribute('data-track');
            const grade = opt.getAttribute('data-grade');
            if ((!programId || track) && (!gradeLevel || grade === gradeLevel)) {
                opt.style.display = '';
            } else {
                opt.style.display = 'none';
            }
        });
    }
    
    // Filter subjects
    const subjectSelect = document.getElementById('assign_subject_id');
    if (subjectSelect) {
        const options = subjectSelect.querySelectorAll('option');
        options.forEach(opt => {
            if (!opt.value) return;
            const optProgram = opt.getAttribute('data-program');
            const optGrade = opt.getAttribute('data-grade');
            if ((!programId || optProgram === programId) && (!gradeLevel || optGrade === gradeLevel || optGrade === 'both')) {
                opt.style.display = '';
            } else {
                opt.style.display = 'none';
            }
        });
    }
}

// ============================================================
// SEARCH FUNCTIONALITY
// ============================================================
document.getElementById('searchInput')?.addEventListener('keyup', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#facultyTableBody tr');
    rows.forEach(row => {
        const name = row.getAttribute('data-name') || '';
        const email = row.getAttribute('data-email') || '';
        row.style.display = (name.includes(searchTerm) || email.includes(searchTerm)) ? '' : 'none';
    });
});

// ============================================================
// ESCAPE HTML
// ============================================================
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>
@endsection