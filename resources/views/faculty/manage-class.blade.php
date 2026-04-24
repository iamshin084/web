@php $active_nav = 'manage-class'; $show_create_folder = true; @endphp
@extends('layouts.faculty')

@section('title', 'Manage Class')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/manage-class.css') }}">
@endsection

@section('content')
                <div class="content-wrapper">

                    <!-- Flash messages -->
                    @if (!empty($folder_success))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle me-2"></i>{{ $folder_success }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    @if (!empty($folder_error))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle me-2"></i>{{ $folder_error }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <!-- Page Header -->
                    <div class="page-header">
                        <div class="page-title">
                            <h2><i class="bi bi-people me-2"></i>Manage Class</h2>
                            <p>Add and manage students in your classes</p>
                        </div>
                        <div class="academic-year-badge">
                            <i class="bi bi-calendar"></i>{{ $academic_year_name }}
                        </div>
                    </div>

                    <!-- Class Selection Cards -->
                    <div class="class-cards">
                        @if (!empty($faculty_classes))
                            @foreach ($faculty_classes as $class)
                                <a href="?class_id={{ (int)($class['schedule_id'] ?? 0) }}&semester={{ urlencode($semester) }}"
                                   class="class-card {{ (int)$selected_class_id === (int)($class['schedule_id'] ?? 0) ? 'active' : '' }}">
                                    <div class="course-code">{{ $class['course_code'] ?? '' }}</div>
                                    {{-- <div class="course-name">{{ $class['course_name'] ?? '' }}</div> --}}
                                    <div class="class-details">
                                        <span><i class="bi bi-grid"></i> {{ $class['section'] ?? 'N/A' }}</span>
                                        <span><i class="bi bi-door-open"></i> {{ $class['room'] ?? '' }}</span>
                                        <span><i class="bi bi-clock"></i>
                                            {{ \Carbon\Carbon::parse($class['start_time'])->format('g:i A') }}
                                        </span>
                                    </div>
                                    <div class="student-count">
                                        <i class="bi bi-people"></i> Students Enrolled:
                                        {{ (int)($class['student_count'] ?? 0) }}
                                    </div>
                                </a>
                            @endforeach
                        @else
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                You don't have any classes assigned yet. Please contact your administrator.
                            </div>
                        @endif
                    </div>

                    @if (!empty($selected_class))
                        <!-- Summary Statistics -->
                        <div class="summary-stats">
                            <div class="stat-card">
                                <div class="stat-value">{{ (int)$total_enrolled }}</div>
                                <div class="stat-label">Enrolled Students</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-value">{{ (int)$available_spots }}</div>
                                <div class="stat-label">Available Slots</div>
                                <div class="stat-sub">Max: {{ (int)($class_capacity ?? 45) }} students</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-value">{{ (int)($selected_class['units'] ?? 3) }}</div>
                                <div class="stat-label">Units</div>
                            </div>
                        </div>

                        <!-- Add Student Section — Grade / Track / Section aligned with class subject -->
                        @php
                            $ffReady = !empty($fetch_filters_ready);
                            $ffGrade = (string) ($fetch_filter_grade ?? '');
                            $ffTrack = (string) ($fetch_filter_track ?? '');
                        @endphp
                        <div class="search-section">
                            <h5 class="mb-3"><i class="bi bi-person-plus me-2"></i>Add Students to Class</h5>
                            @if ($ffReady)
                                <p class="text-muted small mb-2 mb-md-3">Grade, track, and section list follow the <strong>subject</strong> for this class.</p>
                            @else
                                <div class="alert alert-warning py-2 small mb-3 mb-md-3">
                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                    Grade and track could not be read from this class (missing subject or section on the assignment). Ask your administrator to link the subject on your faculty assignment.
                                </div>
                            @endif
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-sm-6 col-md-2">
                                    <label class="form-label fw-semibold mb-1" for="gradeFilter">Grade Level</label>
                                    @if ($ffReady)
                                        <select id="gradeFilter" class="form-select">
                                            <option value="{{ $ffGrade }}" selected>Grade {{ $ffGrade }}</option>
                                        </select>
                                    @else
                                        <select id="gradeFilter" class="form-select" disabled>
                                            <option value="">—</option>
                                        </select>
                                    @endif
                                </div>
                                <div class="col-12 col-sm-6 col-md-2">
                                    <label class="form-label fw-semibold mb-1" for="trackFilter">Track</label>
                                    @if ($ffReady)
                                        <select id="trackFilter" class="form-select">
                                            <option value="{{ $ffTrack }}" selected>{{ $ffTrack }}</option>
                                        </select>
                                    @else
                                        <select id="trackFilter" class="form-select" disabled>
                                            <option value="">—</option>
                                        </select>
                                    @endif
                                </div>
                                <div class="col-12 col-sm-6 col-md-4">
                                    <label class="form-label fw-semibold mb-1" for="sectionFilter">Section</label>
                                    <select id="sectionFilter" class="form-select" @if(!$ffReady) disabled @endif>
                                        <option value="">All sections</option>
                                        @foreach ($sections_for_fetch ?? [] as $sec)
                                            <option value="{{ (int) ($sec['id'] ?? 0) }}">
                                                {{ $sec['section_name'] ?? 'Section' }}
                                                — G{{ $sec['grade_level'] ?? '?' }}
                                                ({{ $sec['track_type'] ?? '' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-md-2">
                                    <button type="button" class="btn btn-primary w-100" id="fetchStudentsBtn" @if(!$ffReady) disabled @endif>
                                        <i class="bi bi-people"></i> Fetch Students
                                    </button>
                                </div>
                                <div class="col-12 col-sm-6 col-md-2">
                                    <button type="button" class="btn btn-success w-100 d-none" id="addSelectedBtn" @if(!$ffReady) disabled @endif>
                                        <i class="bi bi-person-check"></i> Add Selected
                                    </button>
                                </div>
                            </div>

                            <!-- Fetch results -->
                            <div id="fetchResults" class="mt-3" style="display:none;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span id="fetchResultCount" class="text-muted small"></span>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="selectAllStudents">
                                        <label class="form-check-label small fw-semibold" for="selectAllStudents">Select All</label>
                                    </div>
                                </div>
                                <div class="table-responsive" style="max-height:320px;overflow-y:auto;">
                                    <table class="table table-sm table-hover mb-0">
                                        <thead class="table-light sticky-top">
                                            <tr>
                                                <th style="width:40px;"></th>
                                                <th>Student ID</th>
                                                <th>Name</th>
                                                <th>Grade</th>
                                                <th>Track</th>
                                                <th>Section</th>
                                            </tr>
                                        </thead>
                                        <tbody id="fetchStudentsList"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Enrolled Students Table -->
                        <div class="students-table">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Name</th>
                                            <th>Section</th>
                                            <th>Grade Level</th>
                                            <th>Track</th>
                                            <th>Enrollment Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="enrolledStudentsList">
                                        @if (empty($enrolled_students))
                                            <tr>
                                                <td colspan="7" class="text-center py-4">
                                                    <i class="bi bi-people fs-1 text-muted"></i>
                                                    <p class="mt-2 mb-0">No students enrolled in this class yet.</p>
                                                    <small class="text-muted">Use <strong>Fetch Students</strong> (grade/track match this class subject; section is optional).</small>
                                                </td>
                                            </tr>
                                        @else
                                            @foreach ($enrolled_students as $student)
                                                <tr data-enrollment-id="{{ (int)($student['enrollment_id'] ?? 0) }}">
                                                    <td>{{ $student['student_number'] ?? '' }}</td>
                                                    <td>
                                                        {{ $student['last_name'] ?? '' }}, {{ $student['first_name'] ?? '' }}
                                                        @if (!empty($student['middle_name']))
                                                            {{ substr((string)$student['middle_name'], 0, 1) }}.
                                                        @endif
                                                    </td>
                                                    <td>{{ $student['section_name'] ?? 'N/A' }}</td>
                                                    <td>{{ $student['grade_level'] ?? 'N/A' }}</td>
                                                    <td>{{ $student['track_type'] ?? 'N/A' }}</td>
                                                    <td>{{ \Carbon\Carbon::parse($student['enrollment_date'])->format('M d, Y') }}</td>
                                                    <td>
                                                        <button class="btn btn-sm btn-danger remove-student"
                                                                data-enrollment-id="{{ (int)($student['enrollment_id'] ?? 0) }}"
                                                                data-student-name="{{ ($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '') }}">
                                                            <i class="bi bi-person-x"></i> Remove
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @elseif (!empty($faculty_classes))
                        <div class="alert alert-info text-center py-5">
                            <i class="bi bi-hand-index fs-1"></i>
                            <h4 class="mt-3">Select a Class</h4>
                            <p class="mb-0">Click on a class card above to manage its student list.</p>
                        </div>
                    @endif
                </div>
@endsection

@section('modals')
        <!-- ═══════════════════════════════════════════════════════════
             MODALS
        ════════════════════════════════════════════════════════════ -->

        <!-- Create Folder Modal -->
        <div class="modal fade" id="createFolderModal" tabindex="-1" aria-labelledby="createFolderModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="createFolderModalLabel">
                            <i class="bi bi-folder-plus me-2"></i>Create New Folder
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="{{ route('faculty.manage-class') . ($selected_class_id ? '?class_id=' . (int)$selected_class_id : '') }}">
                        @csrf
                        <input type="hidden" name="action" value="create_folder">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="folder_program_id" class="form-label fw-semibold">Select Program</label>
                                <select class="form-select" id="folder_program_id" name="program_id" required>
                                    <option value="">Choose a program...</option>
                                    @foreach ($programs_list as $prog)
                                        <option value="{{ (int)($prog['id'] ?? 0) }}">
                                            {{ $prog['program_name'] ?? '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text">Select the program where you want to create the folder</div>
                            </div>
                            <div class="mb-3">
                                <label for="folder_name" class="form-label">Folder Name</label>
                                <input type="text" class="form-control" id="folder_name" name="folder_name" required maxlength="100" placeholder="Enter folder name...">
                                <div class="form-text">Maximum 100 characters. Use descriptive names like "Assignments", "Lectures", etc.</div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-folder-plus me-1"></i>Create Folder
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Logout Modal is in layouts/faculty.blade.php --}}

        <!-- Remove Student Confirmation Modal -->
        <div class="modal fade" id="removeModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-person-x me-2"></i>Confirm Removal</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to remove <strong id="removeStudentName"></strong> from this class?</p>
                        <p class="text-muted small">This action can be undone by re-adding the student.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" id="confirmRemoveBtn">
                            <i class="bi bi-person-x me-1"></i>Remove Student
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Success Toast -->
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
            <div id="successToast" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body" id="toastMessage"></div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        </div>

        <!-- Error Toast -->
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
            <div id="errorToast" class="toast align-items-center text-bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body" id="errorToastMessage"></div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        </div>
@endsection

@section('scripts')
<script>
    window.CURRENT_SCHEDULE_ID = {{ (int) $selected_class_id }};
    window.MANAGE_CLASS_URL    = '{{ route('faculty.manage-class') }}';
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="{{ asset('js/manage-class.js') }}"></script>
@endsection


