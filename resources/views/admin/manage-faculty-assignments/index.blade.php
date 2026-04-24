@extends('layouts.admin')

@section('title', 'Faculty Assignments | LEARNOVA++')

@push('styles')
<style>
    .assignments-container {
        max-width: 1400px;
        margin: 0 auto;
    }
    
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

    .filter-bar {
        background: #f8f9fa;
        padding: 1rem;
        border-radius: 0.75rem;
        margin-bottom: 1rem;
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: flex-end;
    }

    .filter-group {
        min-width: 150px;
    }

    .filter-group label {
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: uppercase;
        color: #6c757d;
        margin-bottom: 0.25rem;
        display: block;
    }

    .filter-group select {
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #dee2e6;
        border-radius: 0.5rem;
        font-size: 0.875rem;
    }

    .assignments-card {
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

    .clear-btn {
        background: #dc3545;
        color: white;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        font-size: 0.875rem;
        cursor: pointer;
        transition: all 0.2s;
    }

    .clear-btn:hover {
        background: #c82333;
    }

    .table-container {
        overflow-x: auto;
    }

    .assignments-table {
        width: 100%;
        border-collapse: collapse;
    }

    .assignments-table th {
        padding: 0.75rem 1rem;
        text-align: left;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #6c757d;
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
    }

    .assignments-table td {
        padding: 0.75rem 1rem;
        font-size: 0.875rem;
        border-bottom: 1px solid #e9ecef;
        vertical-align: middle;
    }

    .assignments-table tr:hover {
        background: #f8f9fa;
    }

    .type-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 2rem;
        font-size: 0.7rem;
        font-weight: 600;
    }

    .type-badge-class {
        background: rgba(45, 106, 79, 0.1);
        color: #2d6a4f;
    }

    .type-badge-program {
        background: rgba(23, 162, 184, 0.1);
        color: #0c5460;
    }

    .type-badge-dean {
        background: rgba(255, 193, 7, 0.1);
        color: #856404;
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

    .action-btn.delete {
        color: #dc3545;
        background: rgba(220, 53, 69, 0.1);
    }

    .action-btn.delete:hover {
        background: #dc3545;
        color: white;
    }

    .faculty-name {
        font-weight: 600;
        color: #2d6a4f;
    }

    .faculty-email {
        font-size: 0.7rem;
        color: #6c757d;
    }

    .empty-state {
        text-align: center;
        padding: 3rem;
        color: #6c757d;
    }

    .alert {
        padding: 0.75rem 1rem;
        border-radius: 0.5rem;
        margin-bottom: 1rem;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert-danger {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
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

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .filter-bar {
            flex-direction: column;
        }
        
        .filter-group {
            width: 100%;
        }
        
        .card-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .assignments-table th,
        .assignments-table td {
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
<div class="assignments-container">
    <div class="page-header mb-4">
        <h2 class="h4 mb-1">Faculty Assignments</h2>
        <p class="text-muted mb-0">Manage faculty assignments as program coordinator, dean, or class teacher</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Total Assignments</span>
                <div class="stat-icon"><i class="bi bi-link-45deg"></i></div>
            </div>
            <div class="stat-value">{{ count($rows) }}</div>
            <div class="stat-label">Active assignments</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Class Teachers</span>
                <div class="stat-icon"><i class="bi bi-person-badge"></i></div>
            </div>
            <div class="stat-value">
                {{ count(array_filter($rows, function($r) { return $r->assignment_type === 'class'; })) }}
            </div>
            <div class="stat-label">Class assignments</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Program Coordinators</span>
                <div class="stat-icon"><i class="bi bi-diagram-3"></i></div>
            </div>
            <div class="stat-value">
                {{ count(array_filter($rows, function($r) { return $r->assignment_type === 'program'; })) }}
            </div>
            <div class="stat-label">Program oversight</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Deans/Heads</span>
                <div class="stat-icon"><i class="bi bi-building"></i></div>
            </div>
            <div class="stat-value">
                {{ count(array_filter($rows, function($r) { return $r->assignment_type === 'dean'; })) }}
            </div>
            <div class="stat-label">Department heads</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
        <div class="filter-group">
            <label>Filter by Type</label>
            <select id="filterType" class="form-select" onchange="window.location.href='{{ route('admin.faculty-assignments') }}?type='+this.value">
                <option value="all" {{ $filter_type === 'all' ? 'selected' : '' }}>All Types</option>
                <option value="class" {{ $filter_type === 'class' ? 'selected' : '' }}>Class / Subject</option>
                <option value="program" {{ $filter_type === 'program' ? 'selected' : '' }}>Program Coordinator</option>
                <option value="dean" {{ $filter_type === 'dean' ? 'selected' : '' }}>Dean / Department Head</option>
            </select>
        </div>
        <div class="filter-group">
            <label>&nbsp;</label>
            <div class="text-muted small">{{ count($rows) }} assignment(s) found</div>
        </div>
    </div>

    <!-- Assignments Table -->
    <div class="assignments-card">
        <div class="card-header">
            <h3><i class="bi bi-link-45deg me-2"></i>Faculty Assignments List</h3>
            <button class="clear-btn" onclick="clearAllAssignments()">
                <i class="bi bi-trash"></i> Clear All Assignments
            </button>
        </div>
        <div class="table-container">
            @if(count($rows) > 0)
                <table class="assignments-table">
                    <thead>
                        <tr>
                            <th>Faculty</th>
                            <th>Type</th>
                            <th>Program</th>
                            <th>Section</th>
                            <th>Subject</th>
                            <th>Grade</th>
                            <th>Grading Period</th>
                            <th>Assigned Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $r)
                            @php
                                $badgeClass = 'type-badge-' . $r->assignment_type;
                            @endphp
                            <tr>
                                <td>
                                    <div class="faculty-name">{{ $r->faculty_name ?? 'Unknown' }}</div>
                                    <div class="faculty-email">{{ $r->faculty_email ?? '' }}</div>
                                </td>
                                <td><span class="type-badge {{ $badgeClass }}">{{ ucfirst($r->assignment_type) }}</span></td>
                                <td>{{ $r->program_name ?? '—' }}</td>
                                <td>{{ $r->section ?? '—' }}</td>
                                <td>{{ $r->subject ?? '—' }}</td>
                                <td>{{ $r->year_level ?? '—' }}</td>
                                <td>{{ $r->grading_period ?? '—' }}</td>
                                <td><small>{{ !empty($r->assigned_date) ? date('M d, Y', strtotime($r->assigned_date)) : '—' }}</small></td>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="action-btn edit" onclick="editAssignment({{ $r->assignment_id }})">
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>
                                        <form method="post" onsubmit="return confirm('Remove this assignment?');" style="display: inline;">
                                            @csrf
                                            <input type="hidden" name="form_action" value="delete_assignment">
                                            <input type="hidden" name="assignment_id" value="{{ $r->assignment_id }}">
                                            <input type="hidden" name="type" value="{{ $filter_type }}">
                                            <button type="submit" class="action-btn delete">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="empty-state">
                    <i class="bi bi-inbox fs-1"></i>
                    <p class="mt-2">No assignments found.</p>
                    <p class="small text-muted">Go to Manage Faculty Accounts and click "Assign" to create faculty assignments.</p>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Edit Assignment Modal -->
<div class="modal fade" id="editAssignmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Assignment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="edit_assignment_id">
                
                <div class="form-section-title">Assignment Details</div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Program/Track</label>
                        <select id="edit_program_id" class="form-select" required>
                            <option value="">Select Program</option>
                            @foreach($programs ?? [] as $prog)
                                <option value="{{ $prog['id'] }}">{{ $prog['program_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Grade Level</label>
                        <select id="edit_grade_level" class="form-select" required>
                            <option value="11">Grade 11</option>
                            <option value="12">Grade 12</option>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Section</label>
                        <select id="edit_section_id" class="form-select" required>
                            <option value="">Select Section</option>
                            @foreach($sections ?? [] as $sec)
                                <option value="{{ $sec['id'] }}" data-grade="{{ $sec['grade_level'] }}">
                                    {{ $sec['section_name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Subject</label>
                        <select id="edit_subject_id" class="form-select" required>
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
                        <label class="form-label">Grading Period</label>
                        <select id="edit_grading_period" class="form-select">
                            <option value="1st Semester">1st Semester</option>
                            <option value="2nd Semester">2nd Semester</option>
                            <option value="3rd Semester + Summer Class">3rd Semester + Summer Class</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Academic Year</label>
                        <select id="edit_academic_year_id" class="form-select" required>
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
                <button type="button" class="btn btn-primary" onclick="updateAssignment()">Update Assignment</button>
            </div>
        </div>
    </div>
</div>

<script>
const ajaxBaseUrl = "{{ route('admin.manage-faculty', [], false) }}";

// ============================================================
// CLEAR ALL ASSIGNMENTS
// ============================================================
function clearAllAssignments() {
    if (confirm('WARNING: This will delete ALL faculty assignments. This action cannot be undone. Are you sure you want to proceed? This should only be done when the academic year has ended.')) {
        fetch('{{ route('admin.manage-faculty') }}?ajax=clear_all_assignments', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('All assignments have been cleared successfully.');
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed to clear assignments'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error clearing assignments');
        });
    }
}

// ============================================================
// EDIT ASSIGNMENT
// ============================================================
function editAssignment(id) {
    console.log('Fetching assignment ID:', id);
    
    fetch(`${ajaxBaseUrl}?ajax=get_assignment&id=${id}`)
        .then(response => response.json())
        .then(data => {
            console.log('Response:', data);
            if (data.success) {
                const assignment = data.assignment;
                document.getElementById('edit_assignment_id').value = assignment.assignment_id;
                document.getElementById('edit_program_id').value = assignment.program_id || '';
                document.getElementById('edit_grade_level').value = assignment.year_level || '11';
                document.getElementById('edit_section_id').value = assignment.section_id || '';
                document.getElementById('edit_subject_id').value = assignment.subject_id || '';
                document.getElementById('edit_grading_period').value = assignment.grading_period || '1st Semester';
                document.getElementById('edit_academic_year_id').value = assignment.academic_year_id || '';
                
                new bootstrap.Modal(document.getElementById('editAssignmentModal')).show();
            } else {
                alert('Error loading assignment: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading assignment data. Check console for details.');
        });
}

// ============================================================
// UPDATE ASSIGNMENT
// ============================================================
function updateAssignment() {
    const assignmentId = document.getElementById('edit_assignment_id').value;
    const programId = document.getElementById('edit_program_id').value;
    const gradeLevel = document.getElementById('edit_grade_level').value;
    const sectionId = document.getElementById('edit_section_id').value;
    const subjectId = document.getElementById('edit_subject_id').value;
    const gradingPeriod = document.getElementById('edit_grading_period').value;
    const academicYearId = document.getElementById('edit_academic_year_id').value;
    
    if (!programId || !sectionId || !subjectId || !academicYearId) {
        alert('Please fill in all required fields');
        return;
    }
    
    const updateBtn = document.querySelector('#editAssignmentModal .btn-primary');
    updateBtn.disabled = true;
    updateBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Updating...';
    
    fetch(`${ajaxBaseUrl}?ajax=update_assignment&id=${assignmentId}&program_id=${programId}&grade_level=${gradeLevel}&section_id=${sectionId}&subject_id=${subjectId}&grading_period=${encodeURIComponent(gradingPeriod)}&academic_year_id=${academicYearId}`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Assignment updated successfully!');
            bootstrap.Modal.getInstance(document.getElementById('editAssignmentModal')).hide();
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Failed to update assignment'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error updating assignment');
    })
    .finally(() => {
        updateBtn.disabled = false;
        updateBtn.innerHTML = 'Update Assignment';
    });
}

// ============================================================
// FILTER FUNCTIONS FOR EDIT MODAL
// ============================================================
function filterEditSectionsAndSubjects() {
    const programId = document.getElementById('edit_program_id')?.value;
    const gradeLevel = document.getElementById('edit_grade_level')?.value;
    
    const sectionSelect = document.getElementById('edit_section_id');
    if (sectionSelect) {
        const options = sectionSelect.querySelectorAll('option');
        options.forEach(opt => {
            if (!opt.value) return;
            const grade = opt.getAttribute('data-grade');
            if (!gradeLevel || grade === gradeLevel) {
                opt.style.display = '';
            } else {
                opt.style.display = 'none';
            }
        });
    }
    
    const subjectSelect = document.getElementById('edit_subject_id');
    if (subjectSelect) {
        const options = subjectSelect.querySelectorAll('option');
        options.forEach(opt => {
            if (!opt.value) return;
            const optProgram = opt.getAttribute('data-program');
            const optGrade = opt.getAttribute('data-grade');
            if ((!programId || optProgram == programId) && (!gradeLevel || optGrade == gradeLevel || optGrade == 'both')) {
                opt.style.display = '';
            } else {
                opt.style.display = 'none';
            }
        });
    }
}

document.getElementById('edit_program_id')?.addEventListener('change', filterEditSectionsAndSubjects);
document.getElementById('edit_grade_level')?.addEventListener('change', filterEditSectionsAndSubjects);
</script>
@endsection