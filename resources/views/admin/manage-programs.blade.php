@extends('layouts.admin')

@section('title', 'LEARNOVA++ | Manage Programs & Subjects')

@section('app_container_class', 'programs-page')

@push('styles')
<style>
    /* Modern Layout */
    .manage-programs-container {
        max-width: 1600px;
        margin: 0 auto;
    }
    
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
    
    /* Per-program row: [Card] [Grade 11] [Grade 12] */
    .program-row {
        display: grid;
        grid-template-columns: 240px 1fr 1fr;
        gap: 1.5rem;
        margin-bottom: 2rem;
        align-items: start;
    }
    
    .program-card-large {
        background: white;
        border-radius: 1rem;
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
        cursor: pointer;
        text-align: center;
    }
    
    .program-card-large:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }
    
    .program-card-large.active {
        border: 2px solid #2d6a4f;
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
    }
    
    .program-card-large.academic {
        border-top: 5px solid #2d6a4f;
    }
    
    .program-card-large.techpro {
        border-top: 5px solid #ffc107;
    }
    
    .program-logo {
        width: 80px;
        height: 80px;
        margin: 0 auto 1rem;
        background-size: contain;
        background-repeat: no-repeat;
        background-position: center;
    }
    
    .program-logo.academic {
        background-image: url('{{ asset("images/ACADlogo.png") }}');
    }
    
    .program-logo.techpro {
        background-image: url('{{ asset("images/TECHPROlogo.png") }}');
    }
    
    .program-title {
        font-size: 1.25rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
    }
    
    .program-title.academic {
        color: #2d6a4f;
    }
    
    .program-title.techpro {
        color: #856404;
    }
    
    .program-stats {
        display: flex;
        justify-content: center;
        gap: 1.5rem;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #e9ecef;
    }
    
    .program-stat {
        text-align: center;
    }
    
    .program-stat-number {
        font-size: 1.5rem;
        font-weight: 800;
        color: #2d6a4f;
    }
    
    .program-stat-label {
        font-size: 0.7rem;
        color: #6c757d;
    }
    
    .grade-container {
        background: white;
        border-radius: 1rem;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        border: 1px solid #e9ecef;
    }
    
    .grade-header {
        padding: 1rem 1.5rem;
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        border-bottom: 2px solid #e9ecef;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .grade-title {
        font-size: 1rem;
        font-weight: 700;
        color: #2d6a4f;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .grade-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 2rem;
        font-size: 0.7rem;
        font-weight: 600;
    }
    
    .grade-badge.academic {
        background: rgba(45, 106, 79, 0.1);
        color: #2d6a4f;
    }
    
    .grade-badge.techpro {
        background: rgba(255, 193, 7, 0.1);
        color: #856404;
    }
    
    .add-subject-btn {
        background: #2d6a4f;
        color: white;
        border: none;
        padding: 0.375rem 0.75rem;
        border-radius: 0.5rem;
        font-size: 0.75rem;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .add-subject-btn:hover {
        background: #1b4d3e;
    }
    
    .subjects-table-container {
        overflow-x: auto;
        padding: 0;
    }
    
    .subjects-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .subjects-table th {
        padding: 0.75rem 1rem;
        text-align: left;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #6c757d;
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
    }
    
    .subjects-table td {
        padding: 0.75rem 1rem;
        font-size: 0.8rem;
        border-bottom: 1px solid #e9ecef;
        vertical-align: middle;
    }
    
    .subjects-table tr:hover {
        background: #f8f9fa;
    }
    
    .subject-code {
        font-weight: 700;
        color: #2d6a4f;
        font-family: monospace;
    }
    
    .status-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 2rem;
        font-size: 0.65rem;
        font-weight: 600;
    }
    
    .status-badge.active {
        background: #d4edda;
        color: #155724;
    }
    
    .status-badge.inactive {
        background: #f8d7da;
        color: #721c24;
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }
    
    .action-btn {
        padding: 0.25rem 0.5rem;
        border-radius: 0.375rem;
        font-size: 0.7rem;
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
    
    .empty-subjects {
        text-align: center;
        padding: 3rem;
        color: #6c757d;
    }
    
    .semester-separator {
        background: #f8f9fa;
        padding: 0.5rem 1rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: #2d6a4f;
        border-bottom: 1px solid #e9ecef;
    }
    
    @media (max-width: 1100px) {
        /* Card spans full row; grade columns side-by-side below */
        .program-row {
            grid-template-columns: 1fr 1fr;
        }
        .program-row > .program-card-large {
            grid-column: 1 / -1;
        }
    }

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .program-row {
            grid-template-columns: 1fr;
        }

        .grade-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .subjects-table th,
        .subjects-table td {
            padding: 0.5rem;
            font-size: 0.7rem;
        }

        .action-buttons {
            flex-direction: column;
            gap: 0.25rem;
        }
    }
</style>
@endpush

@section('content')
<div class="manage-programs-container">
    <div class="page-header mb-4">
        <h2 class="h4 mb-1">Manage Programs & Subjects</h2>
        <p class="text-muted mb-0">Add and manage subjects for Academic and TechPro tracks</p>
    </div>

    @if($success_message)
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i>{{ $success_message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($error_message)
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $error_message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Total Subjects</span>
                <div class="stat-icon"><i class="bi bi-journal-bookmark-fill"></i></div>
            </div>
            <div class="stat-value">{{ $program_stats['total_subjects'] ?? 0 }}</div>
            <div class="stat-label">All subjects</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Grade 11 Subjects</span>
                <div class="stat-icon"><i class="bi bi-book"></i></div>
            </div>
            <div class="stat-value">{{ $program_stats['grade11_count'] ?? 0 }}</div>
            <div class="stat-label">For Grade 11</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Grade 12 Subjects</span>
                <div class="stat-icon"><i class="bi bi-mortarboard"></i></div>
            </div>
            <div class="stat-value">{{ $program_stats['grade12_count'] ?? 0 }}</div>
            <div class="stat-label">For Grade 12</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Active Subjects</span>
                <div class="stat-icon"><i class="bi bi-check-circle"></i></div>
            </div>
            <div class="stat-value">{{ $program_stats['active_count'] ?? 0 }}</div>
            <div class="stat-label">Active subjects</div>
        </div>
    </div>

    {{-- ============================================================
         Per-program rows: [Card 240px] | [Grade 11] | [Grade 12]
         One row for Academic Track, one row for TechPro Track.
    ============================================================ --}}
    @foreach($programs as $program)
        @php
            $track      = (string) ($program['track_type'] ?? 'Academic');
            $trackClass = $track === 'Academic' ? 'academic' : 'techpro';
            $trackData  = $subjects_by_track[$track] ?? ['program_id' => $program['id'], '11' => [], '12' => []];
            $programId  = (int) ($trackData['program_id'] ?? $program['id']);
            $g11Subjects = $trackData['11'] ?? [];
            $g12Subjects = $trackData['12'] ?? [];
            $stats = $program_stats_by_track[$track] ?? ['total' => 0, 'grade11' => 0, 'grade12' => 0];
        @endphp

        <div class="program-row">

            {{-- Program Card --}}
            <div class="program-card-large {{ $trackClass }}">
                <div class="program-logo {{ $trackClass }}"></div>
                <div class="program-title {{ $trackClass }}">{{ $program['program_name'] }}</div>
                <div class="program-stats">
                    <div class="program-stat">
                        <div class="program-stat-number">{{ $stats['total'] ?? 0 }}</div>
                        <div class="program-stat-label">Subjects</div>
                    </div>
                    <div class="program-stat">
                        <div class="program-stat-number">{{ $stats['grade11'] ?? 0 }}</div>
                        <div class="program-stat-label">Grade 11</div>
                    </div>
                    <div class="program-stat">
                        <div class="program-stat-number">{{ $stats['grade12'] ?? 0 }}</div>
                        <div class="program-stat-label">Grade 12</div>
                    </div>
                </div>
            </div>

            {{-- Grade 11 Container --}}
            <div class="grade-container">
                <div class="grade-header">
                    <div class="grade-title">
                        <i class="bi bi-star-fill"></i> Grade 11
                        <span class="grade-badge {{ $trackClass }}">{{ $track }} Track</span>
                    </div>
                    <button class="add-subject-btn" onclick="openAddSubjectModal('11', {{ $programId }})">
                        <i class="bi bi-plus-circle"></i> Add Subject
                    </button>
                </div>
                <div class="subjects-table-container">
                    @if(count($g11Subjects) > 0)
                        <table class="subjects-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Subject Name</th>
                                    <th>Units</th>
                                    <th>Semester</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $prevSem11 = ''; @endphp
                                @foreach($g11Subjects as $subject)
                                    @if($subject['semester'] !== $prevSem11)
                                        <tr class="semester-separator">
                                            <td colspan="6"><i class="bi bi-calendar-week me-2"></i>{{ ucfirst($subject['semester']) }} Semester</td>
                                        </tr>
                                        @php $prevSem11 = $subject['semester']; @endphp
                                    @endif
                                    <tr>
                                        <td><span class="subject-code">{{ $subject['subject_code'] }}</span></td>
                                        <td>{{ $subject['subject_name'] }}</td>
                                        <td>{{ $subject['units'] }}</td>
                                        <td>{{ ucfirst($subject['semester']) }}</td>
                                        <td><span class="status-badge {{ $subject['status'] }}">{{ ucfirst($subject['status']) }}</span></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button type="button" class="action-btn edit"
                                                        data-id="{{ $subject['id'] }}"
                                                        data-code="{{ $subject['subject_code'] }}"
                                                        data-name="{{ $subject['subject_name'] }}"
                                                        data-description="{{ $subject['description'] ?? '' }}"
                                                        data-grade="{{ $subject['grade_level'] }}"
                                                        data-semester="{{ $subject['semester'] }}"
                                                        data-units="{{ $subject['units'] }}"
                                                        data-status="{{ $subject['status'] }}"
                                                        onclick="openEditSubjectModal(this)">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </button>
                                                <button type="button" class="action-btn delete"
                                                        data-id="{{ $subject['id'] }}"
                                                        data-name="{{ $subject['subject_name'] }}"
                                                        onclick="openDeleteSubjectModal(this)">
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="empty-subjects">
                            <i class="bi bi-journal-x fs-1 d-block mb-2"></i>
                            <p>No subjects for Grade 11 yet.</p>
                            <button class="add-subject-btn" onclick="openAddSubjectModal('11', {{ $programId }})">Add First Subject</button>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Grade 12 Container --}}
            <div class="grade-container">
                <div class="grade-header">
                    <div class="grade-title">
                        <i class="bi bi-star-fill"></i> Grade 12
                        <span class="grade-badge {{ $trackClass }}">{{ $track }} Track</span>
                    </div>
                    <button class="add-subject-btn" onclick="openAddSubjectModal('12', {{ $programId }})">
                        <i class="bi bi-plus-circle"></i> Add Subject
                    </button>
                </div>
                <div class="subjects-table-container">
                    @if(count($g12Subjects) > 0)
                        <table class="subjects-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Subject Name</th>
                                    <th>Units</th>
                                    <th>Semester</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $prevSem12 = ''; @endphp
                                @foreach($g12Subjects as $subject)
                                    @if($subject['semester'] !== $prevSem12)
                                        <tr class="semester-separator">
                                            <td colspan="6"><i class="bi bi-calendar-week me-2"></i>{{ ucfirst($subject['semester']) }} Semester</td>
                                        </tr>
                                        @php $prevSem12 = $subject['semester']; @endphp
                                    @endif
                                    <tr>
                                        <td><span class="subject-code">{{ $subject['subject_code'] }}</span></td>
                                        <td>{{ $subject['subject_name'] }}</td>
                                        <td>{{ $subject['units'] }}</td>
                                        <td>{{ ucfirst($subject['semester']) }}</td>
                                        <td><span class="status-badge {{ $subject['status'] }}">{{ ucfirst($subject['status']) }}</span></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button type="button" class="action-btn edit"
                                                        data-id="{{ $subject['id'] }}"
                                                        data-code="{{ $subject['subject_code'] }}"
                                                        data-name="{{ $subject['subject_name'] }}"
                                                        data-description="{{ $subject['description'] ?? '' }}"
                                                        data-grade="{{ $subject['grade_level'] }}"
                                                        data-semester="{{ $subject['semester'] }}"
                                                        data-units="{{ $subject['units'] }}"
                                                        data-status="{{ $subject['status'] }}"
                                                        onclick="openEditSubjectModal(this)">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </button>
                                                <button type="button" class="action-btn delete"
                                                        data-id="{{ $subject['id'] }}"
                                                        data-name="{{ $subject['subject_name'] }}"
                                                        onclick="openDeleteSubjectModal(this)">
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="empty-subjects">
                            <i class="bi bi-journal-x fs-1 d-block mb-2"></i>
                            <p>No subjects for Grade 12 yet.</p>
                            <button class="add-subject-btn" onclick="openAddSubjectModal('12', {{ $programId }})">Add First Subject</button>
                        </div>
                    @endif
                </div>
            </div>

        </div>{{-- end .program-row --}}
    @endforeach

</div>{{-- end .manage-programs-container --}}

<!-- Add Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add New Subject</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('admin.manage-programs', array_filter(['program_id' => (int) ($selected_program_id ?? 0) ?: null])) }}">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_subject">
                    <input type="hidden" name="program_id" value="{{ (int) $selected_program_id }}">
                    <input type="hidden" name="grade_level" id="modal_grade_level" value="">
                    
                    <div class="mb-3">
                        <label class="form-label">Subject Code *</label>
                        <input type="text" class="form-control" name="subject_code" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject Name *</label>
                        <input type="text" class="form-control" name="subject_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Semester *</label>
                            <select class="form-select" name="semester" required>
                                <option value="1st">1st Semester</option>
                                <option value="2nd">2nd Semester</option>
                                <option value="3rd">3rd Semester + Summer</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Units</label>
                            <select class="form-select" name="units">
                                <option value="1">1 Unit</option>
                                <option value="2">2 Units</option>
                                <option value="3" selected>3 Units</option>
                                <option value="4">4 Units</option>
                                <option value="5">5 Units</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check me-1"></i>Add Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Subject Modal -->
<div class="modal fade" id="editSubjectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Subject</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('admin.manage-programs', array_filter(['program_id' => (int) ($selected_program_id ?? 0) ?: null])) }}">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_subject">
                    <input type="hidden" name="subject_id" id="edit_subject_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Subject Code *</label>
                        <input type="text" class="form-control" name="subject_code" id="edit_subject_code" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject Name *</label>
                        <input type="text" class="form-control" name="subject_name" id="edit_subject_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="edit_description" rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Grade Level</label>
                            <select class="form-select" name="grade_level" id="edit_grade_level" required>
                                <option value="11">Grade 11 Only</option>
                                <option value="12">Grade 12 Only</option>
                                <option value="both">Both Grades (11 & 12)</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Semester</label>
                            <select class="form-select" name="semester" id="edit_semester" required>
                                <option value="1st">1st Semester</option>
                                <option value="2nd">2nd Semester</option>
                                <option value="3rd">3rd Semester</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Units</label>
                            <select class="form-select" name="units" id="edit_units">
                                <option value="1">1 Unit</option>
                                <option value="2">2 Units</option>
                                <option value="3">3 Units</option>
                                <option value="4">4 Units</option>
                                <option value="5">5 Units</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" id="edit_status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check me-1"></i>Update Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Subject Modal -->
<div class="modal fade" id="deleteSubjectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-trash me-2"></i>Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('admin.manage-programs', array_filter(['program_id' => (int) ($selected_program_id ?? 0) ?: null])) }}">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete_subject">
                    <input type="hidden" name="subject_id" id="delete_subject_id">
                    <p>Are you sure you want to delete <strong id="delete_subject_name"></strong>?</p>
                    <p class="text-muted small mb-0">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i>Delete Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAddSubjectModal(gradeLevel, programId) {
    document.getElementById('modal_grade_level').value = gradeLevel;
    if (programId) {
        document.querySelector('#addSubjectModal input[name="program_id"]').value = programId;
    }
    new bootstrap.Modal(document.getElementById('addSubjectModal')).show();
}

function openEditSubjectModal(btn) {
    document.getElementById('edit_subject_id').value = btn.dataset.id;
    document.getElementById('edit_subject_code').value = btn.dataset.code;
    document.getElementById('edit_subject_name').value = btn.dataset.name;
    document.getElementById('edit_description').value = btn.dataset.description || '';
    document.getElementById('edit_grade_level').value = btn.dataset.grade;
    document.getElementById('edit_semester').value = btn.dataset.semester;
    document.getElementById('edit_units').value = btn.dataset.units;
    document.getElementById('edit_status').value = btn.dataset.status;
    new bootstrap.Modal(document.getElementById('editSubjectModal')).show();
}

function openDeleteSubjectModal(btn) {
    document.getElementById('delete_subject_id').value = btn.dataset.id;
    document.getElementById('delete_subject_name').textContent = btn.dataset.name;
    new bootstrap.Modal(document.getElementById('deleteSubjectModal')).show();
}
</script>
@endsection