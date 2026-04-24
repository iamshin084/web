@php $active_nav = 'submissions'; $show_create_folder = true; @endphp
@extends('layouts.faculty')

@section('title', 'Student Submissions')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/submissions.css') }}">
@endsection

@section('content')
<div class="content-wrapper">

    {{-- Page Header --}}
    <div class="page-header">
        <div class="page-title">
            <h2><i class="bi bi-file-check me-2"></i>Student Submissions</h2>
            <p>AI-powered analysis: Detect AI-generated content, auto-score, plagiarism check, and intelligent grading suggestions</p>
        </div>
    </div>

    {{-- Table error --}}
    @if (!empty($table_error))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ $table_error }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Flash messages --}}
    @if (!empty($success_message))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>{{ $success_message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (!empty($error_message))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ $error_message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Filter Bar --}}
    <div class="filter-bar">
        <div class="filter-group">
            <label>Search</label>
            <div class="filter-search-wrapper">
                <i class="bi bi-search"></i>
                <input type="text" id="searchInput" class="form-control"
                       placeholder="Student name, ID, or assignment…"
                       value="{{ $search }}">
            </div>
        </div>
        <div class="filter-group">
            <label>Class</label>
            <select id="classFilter" class="form-select">
                <option value="0">All Classes</option>
                @foreach ($faculty_classes as $class)
                    <option value="{{ $class['schedule_id'] }}"
                        {{ (int)$filter_class === (int)$class['schedule_id'] ? 'selected' : '' }}>
                        {{ $class['course_code'] }} – {{ $class['section'] }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="filter-group">
            <label>Type</label>
            <select id="typeFilter" class="form-select">
                <option value="">All Types</option>
                <option value="assignment" {{ $filter_type === 'assignment' ? 'selected' : '' }}>Assignments</option>
                <option value="quiz"       {{ $filter_type === 'quiz'       ? 'selected' : '' }}>Quizzes</option>
            </select>
        </div>
        <div class="filter-actions">
            <button id="applyFiltersBtn" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
            <button id="resetFiltersBtn" class="btn btn-outline-secondary"><i class="bi bi-arrow-repeat"></i> Reset</button>
        </div>
    </div>

    {{-- Submissions Table --}}
    <div class="submissions-table">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Assignment / Quiz</th>
                        <th>Type</th>
                        <th>Class</th>
                        <th>Submitted</th>
                        <th>AI Check</th>
                        <th>Score</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @if (empty($submissions) && $tables_exist)
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No submissions found.
                            </td>
                        </tr>
                    @elseif (!$tables_exist)
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-exclamation-triangle display-4 d-block mb-2"></i>
                                Submissions tables not found.
                            </td>
                        </tr>
                    @else
                        @foreach ($submissions as $sub)
                            @php
                                $has_score   = isset($sub['score']) && $sub['score'] !== null && $sub['score'] !== '';
                                $score_class = '';
                                if ($has_score) {
                                    if ($sub['score'] >= 80) $score_class = 'score-high';
                                    elseif ($sub['score'] >= 60) $score_class = 'score-medium';
                                    else $score_class = 'score-low';
                                }
                            @endphp
                            <tr>
                                <td>
                                    <div class="student-info">
                                        <div class="student-avatar">
                                            {{ strtoupper(substr($sub['first_name'] ?? '?', 0, 1) . substr($sub['last_name'] ?? '', 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="fw-bold">{{ ($sub['first_name'] ?? '') . ' ' . ($sub['last_name'] ?? '') }}</div>
                                            <small class="text-muted">{{ $sub['student_number'] ?? '' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $sub['item_title'] ?? '' }}</div>
                                    @if (!empty($sub['due_date']))
                                        <small class="text-muted">Due: {{ \Carbon\Carbon::parse($sub['due_date'])->format('M d, Y') }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ ($sub['type'] ?? '') === 'assignment' ? 'bg-primary' : 'bg-info' }}">
                                        {{ ucfirst($sub['type'] ?? '') }}
                                    </span>
                                </td>
                                <td>{{ ($sub['course_code'] ?? '') . ' – ' . ($sub['section'] ?? '') }}</td>
                                <td>
                                    @if (!empty($sub['submitted_at']))
                                        {{ \Carbon\Carbon::parse($sub['submitted_at'])->format('M d, Y') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    <button class="ai-badge run-ai-check"
                                            data-id="{{ $sub['submission_id'] }}"
                                            data-type="{{ $sub['type'] }}">
                                        <i class="bi bi-magic"></i> Run AI Check
                                    </button>
                                </td>
                                <td>
                                    @if ($has_score)
                                        <span class="score-badge {{ $score_class }}">{{ $sub['score'] }}%</span>
                                    @else
                                        <span class="text-muted small">Not graded</span>
                                    @endif
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary view-submission"
                                            data-id="{{ $sub['submission_id'] }}"
                                            data-type="{{ $sub['type'] }}"
                                            data-title="{{ $sub['item_title'] ?? '' }}"
                                            data-student="{{ ($sub['first_name'] ?? '') . ' ' . ($sub['last_name'] ?? '') }}"
                                            data-content="{{ \Illuminate\Support\Str::limit($sub['submission_text'] ?? '', 500) }}"
                                            data-file-url="{{ e($sub['file_public_url'] ?? '') }}">
                                        <i class="bi bi-eye"></i> View
                                    </button>
                                    <button class="btn btn-sm btn-outline-success grade-submission"
                                            data-id="{{ $sub['submission_id'] }}"
                                            data-type="{{ $sub['type'] }}"
                                            data-title="{{ $sub['item_title'] ?? '' }}"
                                            data-student="{{ ($sub['first_name'] ?? '') . ' ' . ($sub['last_name'] ?? '') }}"
                                            data-current-score="{{ $sub['score'] ?? '' }}"
                                            data-max-score="{{ $sub['max_score'] ?? 100 }}">
                                        <i class="bi bi-pencil"></i> Grade
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@section('modals')
{{-- AI Analysis Modal --}}
<div class="modal fade" id="aiAnalysisModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-magic me-2"></i>AI Analysis Results</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="analysisContent" style="max-height:70vh;overflow-y:auto;">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2">Analyzing submission…</p>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- View Submission Modal --}}
<div class="modal fade" id="viewSubmissionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewSubmissionTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewSubmissionContent"></div>
        </div>
    </div>
</div>

{{-- Grade Submission Modal --}}
<div class="modal fade" id="gradeSubmissionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Grade Submission</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('faculty.submissions') }}">
                @csrf
                <div class="modal-body">
                    <p><strong>Student:</strong> <span id="gradeStudentName"></span></p>
                    <p><strong>Assignment:</strong> <span id="gradeAssignmentTitle"></span></p>
                    <input type="hidden" name="grade_submission" value="1">
                    <input type="hidden" name="submission_id" id="gradeSubmissionId">
                    <input type="hidden" name="type" id="gradeType">
                    <div class="mb-3">
                        <label class="form-label">Score (out of <span id="maxScore"></span>)</label>
                        <input type="number" class="form-control" name="score" id="gradeScore"
                               min="0" step="1" required>
                    </div>
                    <div class="mb-3" id="feedbackField">
                        <label class="form-label">Feedback</label>
                        <textarea class="form-control" name="feedback" rows="3"
                                  placeholder="Provide feedback to the student…"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Grade</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    window.SUBMISSIONS_URL    = '{{ route('faculty.submissions') }}';
    window.SUBMISSIONS_AI_URL = '{{ route('faculty.submissions') }}?ajax=check_submission';
</script>
<script src="{{ asset('js/submissions.js') }}"></script>
@endsection
