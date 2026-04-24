@extends('layouts.admin')

@section('title', 'LEARNOVA++ | Manage Academic Years - IMNHS')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/manage-academic-years.css') }}">
@endpush

@section('content')
                    <!-- Alerts -->
                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($success_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Current Active Academic Year Card -->
                    <?php if (isset($active_ay) && $active_ay): ?>
                    <div class="active-year-card">
                        <div class="active-year-title">Current Active Academic Year</div>
                        <div class="active-year-display">
                            <?php echo htmlspecialchars($active_ay['academic_year']); ?>
                            <?php if ($semester_column_exists && isset($active_ay['semester'])): ?>
                                - <?php echo htmlspecialchars($active_ay['semester']); ?>
                            <?php endif; ?>
                        </div>
                        <div class="active-year-dates">
                            <?php echo $active_ay['start_date'] ? date('M j, Y', strtotime($active_ay['start_date'])) : 'TBD'; ?> - 
                            <?php echo $active_ay['end_date'] ? date('M j, Y', strtotime($active_ay['end_date'])) : 'TBD'; ?>
                        </div>
                        <div class="active-year-grade">
                            <?php
                            $grade_display = $active_ay['grade_level_display'] ?? 'All Grades';
                            $grade_class = 'grade-all';
                            if (strpos($grade_display, '11') !== false) {
                                $grade_class = 'grade-11';
                            } elseif (strpos($grade_display, '12') !== false) {
                                $grade_class = 'grade-12';
                            }
                            ?>
                            <span class="grade-badge <?php echo $grade_class; ?>">
                                <?php echo htmlspecialchars($grade_display); ?>
                            </span>
                        </div>
                        <div class="enrollment-badge mt-2">
                            <i class="bi bi-door-closed me-2"></i>
                            Enrollment <?php echo strtolower($active_ay['enrollment_status'] ?? 'Closed'); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Create New Academic Year -->
                    <div class="create-year-card">
                        <div class="create-year-header">
                            <i class="bi bi-plus-circle create-year-header-icon" aria-hidden="true"></i>
                            <span class="create-year-header-text">Add Academic Year / Semester</span>
                        </div>
                        <div class="create-year-body">
                            <form method="POST" action="{{ route('admin.manage-academic-years') }}">
                                @csrf
                                <input type="hidden" name="action" value="create">
                                
                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <label class="form-label">Academic Year</label>
                                        <select class="form-select" name="academic_year" required>
                                            <option value="">Select Academic Year</option>
                                            <?php
                                            $current_year = 2025;
                                            $end_year = 2030;
                                            for ($year = $current_year; $year <= $end_year; $year++) {
                                                $next_year = $year + 1;
                                                $ay_option = $year . '-' . $next_year;
                                                echo "<option value='$ay_option'>$ay_option</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <?php if ($semester_column_exists): ?>
                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <label class="form-label">Semester</label>
                                        <select class="form-select" name="semester" required>
                                            <option value="">Select Semester</option>
                                            <option value="1st Semester">1st Semester</option>
                                            <option value="2nd Semester">2nd Semester</option>
                                            <option value="3rd Semester + Summer">3rd Semester + Summer</option>
                                       </select>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Start Date</label>
                                        <input
                                            type="date"
                                            class="form-control"
                                            id="start_date"
                                            name="start_date"
                                            min="{{ date('Y-m-d') }}"
                                            required
                                        >
                                        <small class="text-muted">Start date can only be today onward.</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">End Date</label>
                                        <input
                                            type="date"
                                            class="form-control"
                                            id="end_date"
                                            name="end_date"
                                            required
                                        >
                                        <small class="text-muted">End date must be at least 80 days after the start date.</small>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <label class="form-label">Grade Level</label>
                                        <select class="form-select" name="grade_selection" required>
                                            <option value="">Select Grade Level</option>
                                            <option value="all">All Grades (Combined - Grade 11 & 12)</option>
                                            <option value="11">Grade 11 Only</option>
                                            <option value="12">Grade 12 Only</option>
                                        </select>
                                        <small class="text-muted">
                                            <i class="bi bi-info-circle"></i> 
                                            "All Grades" creates ONE combined academic year that applies to both Grade 11 and Grade 12.
                                            "Grade 11 Only" or "Grade 12 Only" creates separate academic years for specific grade levels.
                                        </small>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <div class="enrollment-checkbox">
                                            <input type="checkbox" id="enrollment_open" name="enrollment_open">
                                            <label for="enrollment_open">Open for enrollment</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="enrollment-checkbox mb-3">
                                    <input type="checkbox" id="auto_archive" name="auto_archive" checked>
                                    <label for="auto_archive">Auto-archive previous academic year for this grade level</label>
                                </div>

                                <button type="submit" class="btn-create">
                                    <i class="bi bi-plus"></i>Add Academic Year / Semester
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Academic Years Table -->
                    <div class="table-container">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ACADEMIC YEAR</th>
                                        <th>GRADE LEVEL</th>
                                        <?php if ($semester_column_exists): ?>
                                        <th>SEMESTER</th>
                                        <?php endif; ?>
                                        <th>START DATE</th>
                                        <th>END DATE</th>
                                        <th>STATUS</th>
                                        <?php if ($enrollment_column_exists): ?>
                                        <th>ENROLLMENT</th>
                                        <?php endif; ?>
                                        <th>ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($academic_years) > 0): ?>
                                        <?php foreach ($academic_years as $ay): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($ay['academic_year']); ?></strong></td>
                                                <td>
                                                    <?php
                                                    $grade_display = $ay['grade_level_display'] ?? 'All Grades';
                                                    $grade_class = 'grade-all';
                                                    if (strpos($grade_display, '11') !== false) {
                                                        $grade_class = 'grade-11';
                                                    } elseif (strpos($grade_display, '12') !== false) {
                                                        $grade_class = 'grade-12';
                                                    }
                                                    ?>
                                                    <span class="grade-badge <?php echo $grade_class; ?>">
                                                        <?php echo htmlspecialchars($grade_display); ?>
                                                    </span>
                                                </td>
                                                <?php if ($semester_column_exists): ?>
                                                <td><?php echo htmlspecialchars($ay['semester'] ?? '1st Semester'); ?></td>
                                                <?php endif; ?>
                                                <td><?php echo $ay['start_date'] ? date('m/d/Y', strtotime($ay['start_date'])) : '-'; ?></td>
                                                <td><?php echo $ay['end_date'] ? date('m/d/Y', strtotime($ay['end_date'])) : '-'; ?></td>
                                                <td>
                                                    <span class="status-badge <?php echo strtolower($ay['status']); ?>">
                                                        <?php echo $ay['status']; ?>
                                                    </span>
                                                </td>
                                                <?php if ($enrollment_column_exists): ?>
                                                <td>
                                                    <span class="enrollment-status">
                                                        <?php echo $ay['enrollment_status'] ?? 'Closed'; ?>
                                                    </span>
                                                </td>
                                                <?php endif; ?>
                                                <td>
                                                    <div class="action-icons">
                                                        <i class="bi bi-pencil-square action-icon" 
                                                           onclick='editAcademicYear(<?php echo json_encode($ay); ?>)'
                                                           title="Edit (Dates, Status, Enrollment)"></i>
                                                        <?php if ($ay['status'] === 'Active'): ?>
                                                        <i class="bi bi-archive action-icon" 
                                                           onclick='showArchiveModal(<?php echo json_encode((int) $ay['id']); ?>, <?php echo json_encode($ay['academic_year']); ?>, <?php echo json_encode($ay['grade_level_display'] ?? 'All Grades'); ?>, <?php echo json_encode($ay['semester'] ?? '1st Semester'); ?>)'
                                                           title="Archive"></i>
                                                        <?php endif; ?>
                                                        <?php if ($ay['status'] === 'Archived'): ?>
                                                        <i class="bi bi-arrow-counterclockwise action-icon" 
                                                           onclick='showRetrieveModal(<?php echo json_encode((int) $ay['id']); ?>, <?php echo json_encode($ay['academic_year']); ?>, <?php echo json_encode($ay['grade_level_display'] ?? 'All Grades'); ?>, <?php echo json_encode($ay['semester'] ?? '1st Semester'); ?>)'
                                                           title="Retrieve"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="<?php echo 5 + ($semester_column_exists ? 1 : 0) + ($enrollment_column_exists ? 1 : 0); ?>" class="text-center py-4">
                                                <div class="empty-state">
                                                    <i class="bi bi-calendar-x" style="font-size: 2rem;"></i>
                                                    <h5>No Academic Years Found</h5>
                                                    <p class="text-muted">Create your first academic year to get started.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

    <!-- Edit Academic Year Modal (Limited to Dates, Status, Enrollment) -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil me-2"></i>Edit Academic Year
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('admin.manage-academic-years') }}">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="ay_id" id="edit_ay_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Academic Year</label>
                            <input type="text" class="form-control" id="edit_academic_year_display" disabled>
                            <small class="text-muted">Academic year cannot be changed</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Grade Level</label>
                            <input type="text" class="form-control" id="edit_grade_level_display" disabled>
                            <small class="text-muted">Grade level cannot be changed</small>
                        </div>

                        <?php if ($semester_column_exists): ?>
                        <div class="mb-3">
                            <label class="form-label">Semester</label>
                            <input type="text" class="form-control" id="edit_semester_display" disabled>
                            <small class="text-muted">Semester cannot be changed</small>
                        </div>
                        <?php endif; ?>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Start Date</label>
                                <input
                                    type="date"
                                    class="form-control"
                                    id="edit_start_date"
                                    name="start_date"
                                    min="{{ date('Y-m-d') }}"
                                    required
                                >
                                <small class="text-muted">Start date can only be today onward.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">End Date</label>
                                <input
                                    type="date"
                                    class="form-control"
                                    id="edit_end_date"
                                    name="end_date"
                                    required
                                >
                                <small class="text-muted">End date must be at least 80 days after the start date.</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" id="edit_status" name="status" required>
                                <option value="Active">Active</option>
                                <option value="Archived">Archived</option>
                            </select>
                            <small class="text-muted">Changing status to Active will make this academic year active</small>
                        </div>

                        <?php if ($enrollment_column_exists): ?>
                        <div class="enrollment-checkbox">
                            <input type="checkbox" id="edit_enrollment_open" name="enrollment_open">
                            <label for="edit_enrollment_open">Open for enrollment</label>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check me-1"></i>Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Archive Academic Year Modal -->
    <div class="modal fade" id="archiveModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-archive me-2"></i>Confirm Archive
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="archiveBody">Are you sure you want to archive this academic year?</p>
                    <p class="text-muted small">You can restore it later using the retrieve action.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" action="{{ route('admin.manage-academic-years') }}" id="archiveForm" class="d-inline">
                        @csrf
                        <input type="hidden" name="action" value="archive">
                        <input type="hidden" name="ay_id" id="archive_ay_id">
                        <button type="submit" class="btn btn-primary">Yes, Archive</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Retrieve Academic Year Modal -->
    <div class="modal fade" id="retrieveModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-arrow-counterclockwise me-2"></i>Confirm Retrieve
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="retrieveBody">Are you sure you want to retrieve this archived academic year?</p>
                    <p class="text-muted small">This will set the status back to Active.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" action="{{ route('admin.manage-academic-years') }}" id="retrieveForm" class="d-inline">
                        @csrf
                        <input type="hidden" name="action" value="retrieve">
                        <input type="hidden" name="ay_id" id="retrieve_ay_id">
                        <button type="submit" class="btn btn-primary">Yes, Retrieve</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="manage-academic-years-page-data">@json([
        'semesterColumnExists' => (bool) $semester_column_exists,
        'enrollmentColumnExists' => (bool) $enrollment_column_exists,
    ])</script>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const today = new Date();
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    const editStartDateInput = document.getElementById('edit_start_date');
    const editEndDateInput = document.getElementById('edit_end_date');

    function formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    const todayFormatted = formatDate(today);

    function addDays(dateString, days) {
        const date = new Date(dateString + 'T00:00:00');
        date.setDate(date.getDate() + days);

        return formatDate(date);
    }

    function applyDateRules(startInput, endInput) {
        if (!startInput || !endInput) {
            return;
        }

        startInput.min = todayFormatted;

        if (startInput.value) {
            const minimumEndDate = addDays(startInput.value, 80);
            endInput.min = minimumEndDate;

            if (endInput.value && endInput.value < minimumEndDate) {
                endInput.value = '';
            }
        } else {
            endInput.min = '';
        }
    }

    if (startDateInput && endDateInput) {
        applyDateRules(startDateInput, endDateInput);
        startDateInput.addEventListener('change', function () {
            applyDateRules(startDateInput, endDateInput);
        });
    }

    if (editStartDateInput && editEndDateInput) {
        applyDateRules(editStartDateInput, editEndDateInput);
        editStartDateInput.addEventListener('change', function () {
            applyDateRules(editStartDateInput, editEndDateInput);
        });
    }

    window.applyAcademicYearEditDateRules = function () {
        if (editStartDateInput && editEndDateInput) {
            applyDateRules(editStartDateInput, editEndDateInput);
        }
    };
});
</script>
<script src="{{ asset('js/manage-academic-years.js') }}"></script>
@endpush
