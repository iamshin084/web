@php $active_nav = 'content'; @endphp
@extends('layouts.faculty')

@section('title', 'Content Management')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/faculty-content.css') }}">
@endsection

@section('content')
            <div class="content-wrapper">

                {{-- ===== FLASH MESSAGES ===== --}}
                @if ($folder_success)
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>{{ $folder_success }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if ($folder_error)
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>{{ $folder_error }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if ($content_success)
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>{{ $content_success }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if ($content_error)
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>{{ $content_error }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if ($tb_success)
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>{{ $tb_success }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if ($grading_success)
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>{{ $grading_success }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                {{-- ===== PAGE HEADER ===== --}}
                <div class="page-header">
                    <div class="page-title">
                        <h2><i class="bi bi-journal-bookmark-fill me-2"></i>Content Management</h2>
                        <p>Upload and manage lessons, assignments, quizzes, tasks, and test bank with LOTS/HOTS classification</p>
                    </div>
                    <div class="academic-year-badge">
                        <i class="bi bi-calendar"></i>{{ $academic_year_name }}
                    </div>
                </div>

                {{-- ===== CLASS SELECTION ===== --}}
                <div class="mb-4">
                    <p class="fw-semibold mb-2" style="font-size:0.875rem;">Select Class</p>
                    <div class="class-cards">
                        @foreach ($faculty_classes as $class)
                            <a href="{{ route('faculty.content', ['class_id' => $class['schedule_id'], 'tab' => $active_tab]) }}"
                               class="class-card {{ $selected_class_id == $class['schedule_id'] ? 'active' : '' }}">
                                <div class="course-code">{{ $class['course_code'] }} — {{ $class['section'] }}</div>
                                <div class="text-muted small mt-1">{{ $class['course_name'] }}</div>
                                <div class="text-muted small mt-2">
                                    <i class="bi bi-clock"></i> {{ date('g:i A', strtotime($class['start_time'])) }} &nbsp;
                                    <i class="bi bi-door-open"></i> {{ $class['room'] }}
                                </div>
                            </a>
                        @endforeach
                        @if (empty($faculty_classes))
                            <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>No classes assigned yet.</div>
                        @endif
                    </div>
                </div>

                {{-- ===== CONTENT TABS ===== --}}
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius);overflow:hidden;">
                    <div class="card-header bg-white px-0 pt-0 pb-0" style="border-bottom:1px solid var(--border);">
                        <ul class="nav nav-tabs px-3" id="contentTabs">
                            <li class="nav-item">
                                <a class="nav-link {{ $active_tab == 'lessons' ? 'active' : '' }}"
                                   href="{{ route('faculty.content', ['class_id' => $selected_class_id, 'tab' => 'lessons']) }}">
                                    <i class="bi bi-journal-bookmark-fill me-1"></i>Lessons
                                    <span class="badge bg-primary ms-1">{{ count($lessons) }}</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $active_tab == 'assignments' ? 'active' : '' }}"
                                   href="{{ route('faculty.content', ['class_id' => $selected_class_id, 'tab' => 'assignments']) }}">
                                    <i class="bi bi-file-earmark-text me-1"></i>Assignments
                                    <span class="badge bg-primary ms-1">{{ count($assignments) }}</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $active_tab == 'tasks' ? 'active' : '' }}"
                                   href="{{ route('faculty.content', ['class_id' => $selected_class_id, 'tab' => 'tasks']) }}">
                                    <i class="bi bi-list-check me-1"></i>Tasks
                                    <span class="badge bg-primary ms-1">{{ count($tasks) }}</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $active_tab == 'quizzes' ? 'active' : '' }}"
                                   href="{{ route('faculty.content', ['class_id' => $selected_class_id, 'tab' => 'quizzes']) }}">
                                    <i class="bi bi-question-circle me-1"></i>Quizzes
                                    <span class="badge bg-primary ms-1">{{ count($quizzes) }}</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $active_tab == 'submissions' ? 'active' : '' }}"
                                   href="{{ route('faculty.content', ['class_id' => $selected_class_id, 'tab' => 'submissions']) }}">
                                    <i class="bi bi-inbox me-1"></i>Submissions
                                    <span class="badge bg-warning ms-1">{{ count($assignment_submissions) + count($quiz_attempts) + count($task_submissions) }}</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $active_tab == 'testbank' ? 'active' : '' }}"
                                   href="{{ route('faculty.content', ['class_id' => $selected_class_id, 'tab' => 'testbank']) }}">
                                    <i class="bi bi-question-diamond me-1"></i>Test Bank
                                    <span class="badge bg-info ms-1">{{ count($test_bank_items) }}</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body p-3" style="background:var(--muted);">
                        <div class="tab-content">

                            {{-- ===== LESSONS TAB ===== --}}
                            @if ($active_tab == 'lessons' && $selected_class)
                            <div class="tab-pane fade show active" id="lessons">
                                <div class="d-flex justify-content-between mb-3 flex-wrap gap-2">
                                    <div>
                                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addLessonModal">
                                            <i class="bi bi-plus-lg"></i> Add Lesson
                                        </button>
                                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#aiLessonModal">
                                            <i class="bi bi-magic"></i> Generate AI Lesson
                                        </button>
                                    </div>
                                </div>
                                @if (empty($lessons))
                                    <div class="text-center py-5 text-muted"><i class="bi bi-journal-x display-4"></i><p class="mt-2">No lessons uploaded yet.</p></div>
                                @else
                                    @foreach ($lessons as $lesson)
                                        @php
                                            $ap = $lesson['approval_status'] ?? 'approved';
                                            $apLabel = match ($ap) {
                                                'pending' => 'Awaiting admin',
                                                'rejected' => 'Rejected',
                                                'approved' => 'Published',
                                                default => 'Published',
                                            };
                                            $apClass = $ap === 'pending' ? 'warning' : ($ap === 'rejected' ? 'danger' : 'success');
                                        @endphp
                                        <div class="content-card">
                                            <div class="content-card-header">
                                                <div>
                                                    <h6 class="content-card-title">{{ $lesson['title'] }}</h6>
                                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                                        <small class="text-muted">Added: {{ date('M d, Y', strtotime($lesson['created_at'])) }}</small>
                                                        <span class="badge bg-{{ $apClass }}">{{ $apLabel }}</span>
                                                    </div>
                                                </div>
                                                <div class="d-flex gap-2">
                                                    <button class="btn btn-sm btn-outline-primary view-lesson"
                                                            data-title="{{ $lesson['title'] }}"
                                                            data-description="{{ $lesson['description'] }}"
                                                            data-content="{{ $lesson['content'] }}"
                                                            data-file="{{ $lesson['file_path'] }}">
                                                        <i class="bi bi-eye"></i> View
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger delete-item"
                                                            data-id="{{ $lesson['id'] }}" data-type="lesson"
                                                            data-title="{{ $lesson['title'] }}">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="content-card-body">
                                                <p class="text-muted small mb-0">{{ Str::limit($lesson['description'] ?? '', 150) }}</p>
                                                @if ($lesson['file_path'])
                                                    <a href="{{ $lesson['file_path'] }}" class="btn btn-sm btn-link ps-0 mt-1" target="_blank"><i class="bi bi-paperclip"></i> Attachment</a>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                            @elseif ($active_tab == 'lessons' && !$selected_class)
                            <div class="tab-pane fade show active"><div class="alert alert-info">Please select a class to view lessons.</div></div>
                            @endif

                            {{-- ===== ASSIGNMENTS TAB ===== --}}
                            @if ($active_tab == 'assignments' && $selected_class)
                            <div class="tab-pane fade show active" id="assignments">
                                <div class="d-flex justify-content-end mb-3 gap-2">
                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAssignmentModal">
                                        <i class="bi bi-plus-lg"></i> Add Assignment
                                    </button>
                                </div>
                                @if (empty($assignments))
                                    <div class="text-center py-5 text-muted"><i class="bi bi-file-earmark-x display-4"></i><p class="mt-2">No assignments created yet.</p></div>
                                @else
                                    @foreach ($assignments as $assignment)
                                        @php
                                            $subMode = $assignment['submission_mode'] ?? 'either';
                                            $allowedExt = trim((string) ($assignment['allowed_file_extensions'] ?? ''));
                                            $modeLabel = match ($subMode) {
                                                'file_only' => 'Submit: file only',
                                                'text_only' => 'Submit: text only',
                                                'both' => 'Submit: file + text',
                                                default => 'Submit: file or text',
                                            };
                                        @endphp
                                        <div class="content-card">
                                            <div class="content-card-header">
                                                <div>
                                                    <h6 class="content-card-title">{{ $assignment['title'] }}</h6>
                                                    <small class="text-muted">Due: {{ date('M d, Y h:i A', strtotime($assignment['due_date'])) }}</small>
                                                </div>
                                                <div class="d-flex gap-2">
                                                    <button class="btn btn-sm btn-outline-primary view-assignment"
                                                            data-title="{{ $assignment['title'] }}"
                                                            data-description="{{ $assignment['description'] }}"
                                                            data-instructions="{{ $assignment['instructions'] }}"
                                                            data-due="{{ $assignment['due_date'] }}"
                                                            data-score="{{ $assignment['max_score'] }}"
                                                            data-file="{{ $assignment['file_path'] }}"
                                                            data-submission-mode="{{ $subMode }}"
                                                            data-allowed-ext="{{ $allowedExt }}">
                                                        <i class="bi bi-eye"></i> View
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger delete-item"
                                                            data-id="{{ $assignment['id'] }}" data-type="assignment"
                                                            data-title="{{ $assignment['title'] }}">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="content-card-body">
                                                <p class="text-muted small mb-0">{{ Str::limit($assignment['description'] ?? '', 150) }}</p>
                                                <div class="mt-2 d-flex flex-wrap gap-1 align-items-center">
                                                    <span class="badge bg-info">Max {{ $assignment['max_score'] }} pts</span>
                                                    <span class="badge bg-secondary" title="Student submission rule">{{ $modeLabel }}</span>
                                                    @if ($subMode !== 'text_only' && $allowedExt !== '')
                                                        <span class="badge bg-light text-dark border" title="Allowed upload types">{{ strtoupper(str_replace(',', ', ', $allowedExt)) }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                            @elseif ($active_tab == 'assignments' && !$selected_class)
                            <div class="tab-pane fade show active"><div class="alert alert-info">Please select a class to view assignments.</div></div>
                            @endif

                            {{-- ===== TASKS TAB ===== --}}
                            @if ($active_tab == 'tasks' && $selected_class)
                            <div class="tab-pane fade show active" id="tasks">
                                <div class="d-flex justify-content-end mb-3">
                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addTaskModal">
                                        <i class="bi bi-plus-lg"></i> Add Task
                                    </button>
                                </div>
                                @if (empty($tasks))
                                    <div class="text-center py-5 text-muted"><i class="bi bi-list-check display-4"></i><p class="mt-2">No tasks created yet.</p></div>
                                @else
                                    @foreach ($tasks as $task)
                                        <div class="content-card">
                                            <div class="content-card-header">
                                                <div>
                                                    <h6 class="content-card-title">{{ $task['title'] }}</h6>
                                                    <small class="text-muted">Due: {{ date('M d, Y h:i A', strtotime($task['due_date'])) }}</small>
                                                </div>
                                                <div class="d-flex gap-2">
                                                    <button class="btn btn-sm btn-outline-primary view-task"
                                                            data-title="{{ $task['title'] }}"
                                                            data-description="{{ $task['description'] }}"
                                                            data-instructions="{{ $task['instructions'] }}"
                                                            data-due="{{ $task['due_date'] }}"
                                                            data-score="{{ $task['max_score'] }}"
                                                            data-file="{{ $task['file_path'] }}">
                                                        <i class="bi bi-eye"></i> View
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger delete-item"
                                                            data-id="{{ $task['id'] }}" data-type="task"
                                                            data-title="{{ $task['title'] }}">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="content-card-body">
                                                <p class="text-muted small mb-0">{{ Str::limit($task['description'] ?? '', 150) }}</p>
                                                <div class="mt-1"><span class="badge bg-info">Max Score: {{ $task['max_score'] }}</span></div>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                            @elseif ($active_tab == 'tasks' && !$selected_class)
                            <div class="tab-pane fade show active"><div class="alert alert-info">Please select a class to view tasks.</div></div>
                            @endif

                            {{-- ===== QUIZZES TAB ===== --}}
                            @if ($active_tab == 'quizzes' && $selected_class)
                            <div class="tab-pane fade show active" id="quizzes">
                                <div class="d-flex justify-content-end mb-3 gap-2 flex-wrap">
                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addQuizModal">
                                        <i class="bi bi-plus-lg"></i> Add Quiz
                                    </button>
                                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#autoGenerateQuizModal">
                                        <i class="bi bi-magic"></i> Auto-generate Quiz
                                    </button>
                                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#testBankPickerModal">
                                        <i class="bi bi-question-diamond"></i> From Test Bank
                                    </button>
                                </div>
                                @if (empty($quizzes))
                                    <div class="text-center py-5 text-muted"><i class="bi bi-question-octagon display-4"></i><p class="mt-2">No quizzes created yet.</p></div>
                                @else
                                    @foreach ($quizzes as $quiz)
                                        <div class="content-card">
                                            <div class="content-card-header">
                                                <div>
                                                    <h6 class="content-card-title">{{ $quiz['title'] }}</h6>
                                                    <small class="text-muted">Due: {{ date('M d, Y h:i A', strtotime($quiz['due_date'])) }}</small>
                                                    <div class="mt-1">
                                                        <span class="badge badge-lots">LOTS: {{ $quiz['lots_count'] }}</span>
                                                        <span class="badge badge-hots ms-1">HOTS: {{ $quiz['hots_count'] }}</span>
                                                    </div>
                                                </div>
                                                <div class="d-flex gap-2">
                                                    @php
                                                        $q_count = is_array($quiz['questions'])
                                                            ? count($quiz['questions'])
                                                            : count(json_decode($quiz['questions'] ?? '[]', true) ?: []);
                                                    @endphp
                                                    <button class="btn btn-sm btn-outline-primary view-quiz"
                                                            data-title="{{ $quiz['title'] }}"
                                                            data-description="{{ $quiz['description'] }}"
                                                            data-question-count="{{ $q_count }}"
                                                            data-lots="{{ $quiz['lots_count'] ?? 0 }}"
                                                            data-hots="{{ $quiz['hots_count'] ?? 0 }}"
                                                            data-due="{{ $quiz['due_date'] }}"
                                                            data-time="{{ $quiz['time_limit'] }}"
                                                            data-score="{{ $quiz['max_score'] }}">
                                                        <i class="bi bi-eye"></i> View
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger delete-item"
                                                            data-id="{{ $quiz['id'] }}" data-type="quiz"
                                                            data-title="{{ $quiz['title'] }}">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="content-card-body">
                                                <p class="text-muted small mb-0">{{ Str::limit($quiz['description'] ?? '', 150) }}</p>
                                                <div class="mt-1">
                                                    <span class="badge bg-info">Max Score: {{ $quiz['max_score'] }}</span>
                                                    @if ($quiz['time_limit'] > 0)
                                                        <span class="badge bg-warning text-dark ms-1">Time Limit: {{ $quiz['time_limit'] }} min</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                            @elseif ($active_tab == 'quizzes' && !$selected_class)
                            <div class="tab-pane fade show active"><div class="alert alert-info">Please select a class to view quizzes.</div></div>
                            @endif

                            {{-- ===== SUBMISSIONS TAB ===== --}}
                            @if ($active_tab == 'submissions' && $selected_class)
                            <div class="tab-pane fade show active" id="submissions">
                                <h5 class="mb-3">Student Submissions <small class="text-muted">with Proficiency Tracking</small></h5>

                                @if (!empty($assignment_submissions))
                                <div class="mb-4">
                                    <h6 class="fw-semibold mb-3"><i class="bi bi-file-earmark-text me-2"></i>Assignment Submissions ({{ count($assignment_submissions) }})</h6>
                                    @foreach ($assignment_submissions as $sub)
                                    <div class="submission-card">
                                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div>
                                                <strong>{{ $sub['student_name'] }}</strong>
                                                <small class="text-muted ms-2">{{ $sub['assignment_title'] }}</small>
                                            </div>
                                            <span class="badge bg-{{ $sub['grade'] !== null ? 'success' : 'warning' }}">
                                                {{ $sub['grade'] !== null ? 'Graded: ' . $sub['grade'] : 'Pending' }}
                                            </span>
                                        </div>
                                        <div class="card-body">
                                            @if ($sub['submission_text'])
                                                <p class="mb-2"><strong>Submission:</strong> {{ Str::limit($sub['submission_text'], 300) }}</p>
                                            @endif
                                            @if (!empty($sub['file_public_url'] ?? null) || !empty($sub['file_path'] ?? null))
                                                <a href="{{ $sub['file_public_url'] ?? learnova_submissions_public_file_url($sub['file_path'] ?? null) ?? '#' }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">
                                                    <i class="bi bi-download"></i> Download File
                                                </a>
                                            @endif
                                            <form method="POST" action="{{ route('faculty.content') }}" class="mt-3">
                                                @csrf
                                                <input type="hidden" name="action" value="grade_submission">
                                                <input type="hidden" name="submission_id" value="{{ $sub['id'] }}">
                                                <input type="hidden" name="submission_type" value="assignment">
                                                <div class="row g-2">
                                                    <div class="col-md-3">
                                                        <input type="number" step="0.01" class="form-control form-control-sm" name="grade" placeholder="Grade" value="{{ $sub['grade'] }}">
                                                    </div>
                                                    <div class="col-md-6">
                                                        <input type="text" class="form-control form-control-sm" name="feedback" placeholder="Feedback" value="{{ $sub['feedback'] ?? '' }}">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <button type="submit" class="btn btn-primary btn-sm w-100">Submit Grade</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                                @endif

                                @if (!empty($task_submissions))
                                <div class="mb-4">
                                    <h6 class="fw-semibold mb-3"><i class="bi bi-list-check me-2"></i>Task Submissions ({{ count($task_submissions) }})</h6>
                                    @foreach ($task_submissions as $sub)
                                    <div class="submission-card">
                                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div>
                                                <strong>{{ $sub['student_name'] }}</strong>
                                                <small class="text-muted ms-2">{{ $sub['task_title'] }}</small>
                                            </div>
                                            <span class="badge bg-{{ $sub['grade'] !== null ? 'success' : 'warning' }}">
                                                {{ $sub['grade'] !== null ? 'Graded: ' . $sub['grade'] : 'Pending' }}
                                            </span>
                                        </div>
                                        <div class="card-body">
                                            @if ($sub['submission_text'])
                                                <p class="mb-2"><strong>Submission:</strong> {{ Str::limit($sub['submission_text'], 300) }}</p>
                                            @endif
                                            @if (!empty($sub['file_public_url'] ?? null) || !empty($sub['file_path'] ?? null))
                                                <a href="{{ $sub['file_public_url'] ?? learnova_submissions_public_file_url($sub['file_path'] ?? null) ?? '#' }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">
                                                    <i class="bi bi-download"></i> Download File
                                                </a>
                                            @endif
                                            <form method="POST" action="{{ route('faculty.content') }}" class="mt-3">
                                                @csrf
                                                <input type="hidden" name="action" value="grade_submission">
                                                <input type="hidden" name="submission_id" value="{{ $sub['id'] }}">
                                                <input type="hidden" name="submission_type" value="task">
                                                <div class="row g-2">
                                                    <div class="col-md-3">
                                                        <input type="number" step="0.01" class="form-control form-control-sm" name="grade" placeholder="Grade" value="{{ $sub['grade'] }}">
                                                    </div>
                                                    <div class="col-md-6">
                                                        <input type="text" class="form-control form-control-sm" name="feedback" placeholder="Feedback" value="{{ $sub['feedback'] ?? '' }}">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <button type="submit" class="btn btn-primary btn-sm w-100">Submit Grade</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                                @endif

                                @if (!empty($quiz_attempts))
                                <div class="mb-4">
                                    <h6 class="fw-semibold mb-3"><i class="bi bi-question-circle me-2"></i>Quiz Attempts ({{ count($quiz_attempts) }})</h6>
                                    @foreach ($quiz_attempts as $sub)
                                    <div class="submission-card">
                                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div>
                                                <strong>{{ $sub['student_name'] }}</strong>
                                                <small class="text-muted ms-2">{{ $sub['quiz_title'] }}</small>
                                            </div>
                                            <span class="badge bg-{{ $sub['score'] !== null ? 'success' : 'warning' }}">
                                                {{ $sub['score'] !== null ? 'Score: ' . $sub['score'] : 'Pending' }}
                                            </span>
                                        </div>
                                        <div class="card-body">
                                            <form method="POST" action="{{ route('faculty.content') }}" class="mt-3">
                                                @csrf
                                                <input type="hidden" name="action" value="grade_submission">
                                                <input type="hidden" name="submission_id" value="{{ $sub['id'] }}">
                                                <input type="hidden" name="submission_type" value="quiz">
                                                <div class="row g-2">
                                                    <div class="col-md-3">
                                                        <input type="number" step="0.01" class="form-control form-control-sm" name="grade" placeholder="Score" value="{{ $sub['score'] }}">
                                                    </div>
                                                    <div class="col-md-6">
                                                        <input type="text" class="form-control form-control-sm" name="feedback" placeholder="Feedback" value="{{ $sub['feedback'] ?? '' }}">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <button type="submit" class="btn btn-primary btn-sm w-100">Submit Score</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                                @endif

                                @if (empty($assignment_submissions) && empty($task_submissions) && empty($quiz_attempts))
                                    <div class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox display-4"></i>
                                        <p class="mt-2">No submissions yet.</p>
                                    </div>
                                @endif
                            </div>
                            @elseif ($active_tab == 'submissions' && !$selected_class)
                            <div class="tab-pane fade show active"><div class="alert alert-info">Please select a class to view submissions.</div></div>
                            @endif

                            {{-- ===== TEST BANK TAB ===== --}}
                            @if ($active_tab == 'testbank')
                            <div class="tab-pane fade show active" id="testbank">
                                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                                    <div>
                                        <h5 class="mb-0">My Question Bank</h5>
                                        <p class="text-muted small mb-0">Manage LOTS and HOTS questions for proficiency-based learning</p>
                                    </div>
                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addTestBankModal">
                                        <i class="bi bi-plus-lg"></i> Add Question
                                    </button>
                                </div>

                                <div class="filter-bar">
                                    <div class="row g-2">
                                        <div class="col-md-3">
                                            <select class="form-select form-select-sm" id="filter_tb_program">
                                                <option value="">All Programs</option>
                                                @foreach ($programs_list as $prog)
                                                    <option value="{{ $prog['id'] }}">{{ $prog['program_name'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <select class="form-select form-select-sm" id="filter_tb_difficulty">
                                                <option value="">All Difficulties</option>
                                                <option value="easy">Easy</option>
                                                <option value="medium">Medium</option>
                                                <option value="hard">Hard</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <select class="form-select form-select-sm" id="filter_tb_cognitive">
                                                <option value="">All Cognitive Levels</option>
                                                <option value="LOTS">LOTS (Lower Order)</option>
                                                <option value="HOTS">HOTS (Higher Order)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" class="form-control form-control-sm" id="filter_tb_search" placeholder="Search questions...">
                                        </div>
                                    </div>
                                </div>

                                @if (empty($test_bank_items))
                                    <div class="text-center py-5 text-muted">
                                        <i class="bi bi-question-diamond display-4"></i>
                                        <p class="mt-2">No questions in test bank yet.</p>
                                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addTestBankModal">
                                            <i class="bi bi-plus-lg"></i> Add Your First Question
                                        </button>
                                    </div>
                                @else
                                    <div id="test_bank_list">
                                        @foreach ($test_bank_items as $item)
                                            @php $options_decoded = $item['options'] ? json_decode($item['options'], true) : null; @endphp
                                            <div class="test-bank-card"
                                                 data-program="{{ $item['program_id'] }}"
                                                 data-difficulty="{{ $item['difficulty'] }}"
                                                 data-cognitive="{{ $item['cognitive_level'] }}"
                                                 data-question="{{ strtolower($item['question_text']) }}">
                                                <div class="test-bank-card-header">
                                                    <div class="test-bank-question-text">
                                                        <i class="bi bi-question-circle me-2 text-primary"></i>{{ $item['question_text'] }}
                                                    </div>
                                                    <div class="test-bank-meta">
                                                        <span class="badge {{ $item['cognitive_level'] == 'LOTS' ? 'badge-lots' : 'badge-hots' }}">{{ $item['cognitive_level'] }}</span>
                                                        <span class="badge bg-secondary">{{ ucfirst($item['question_type']) }}</span>
                                                        <span class="badge bg-info">{{ ucfirst($item['difficulty']) }}</span>
                                                        <span class="badge bg-warning text-dark">{{ $item['points'] }} pts</span>
                                                    </div>
                                                </div>
                                                <div class="test-bank-body">
                                                    <div class="test-bank-answer">
                                                        <strong><i class="bi bi-check-circle-fill text-success me-1"></i>Correct Answer:</strong>
                                                        {{ $item['correct_answer'] }}
                                                    </div>
                                                    @if ($options_decoded && is_array($options_decoded))
                                                        <div class="mt-2 small text-muted">
                                                            <strong>Options:</strong>
                                                            <ul class="mb-0 mt-1">
                                                                @foreach ($options_decoded as $opt)
                                                                    <li>{{ $opt }}</li>
                                                                @endforeach
                                                            </ul>
                                                        </div>
                                                    @endif
                                                    @if ($item['skill_category'])
                                                        <div class="mt-2 small text-muted"><strong>Skill Category:</strong> {{ $item['skill_category'] }}</div>
                                                    @endif
                                                    @if ($item['explanation'])
                                                        <div class="mt-2 small text-muted"><strong>Explanation:</strong> {{ $item['explanation'] }}</div>
                                                    @endif
                                                    <div class="test-bank-actions">
                                                        <button class="btn btn-sm btn-outline-primary edit-test-bank"
                                                                data-id="{{ $item['id'] }}"
                                                                data-program="{{ $item['program_id'] }}"
                                                                data-subject="{{ $item['subject'] }}"
                                                                data-topic="{{ $item['topic'] }}"
                                                                data-difficulty="{{ $item['difficulty'] }}"
                                                                data-cognitive="{{ $item['cognitive_level'] }}"
                                                                data-skill="{{ $item['skill_category'] }}"
                                                                data-type="{{ $item['question_type'] }}"
                                                                data-question="{{ $item['question_text'] }}"
                                                                data-options="{{ $item['options'] }}"
                                                                data-answer="{{ $item['correct_answer'] }}"
                                                                data-explanation="{{ $item['explanation'] }}"
                                                                data-points="{{ $item['points'] }}">
                                                            <i class="bi bi-pencil"></i> Edit
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-danger delete-test-bank"
                                                                data-id="{{ $item['id'] }}"
                                                                data-question="{{ Str::limit($item['question_text'], 50) }}">
                                                            <i class="bi bi-trash"></i> Delete
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            @endif

                        </div>{{-- end .tab-content --}}
                    </div>
                </div>

            </div>{{-- end .content-wrapper --}}

@endsection

@section('modals')
    {{-- ===== MODALS ===== --}}

    {{-- Create Folder --}}
    <div class="modal fade" id="createFolderModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-folder-plus me-2"></i>Create New Folder</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('faculty.content') }}">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select Program</label>
                            <select class="form-select" name="program_id" required>
                                <option value="">Choose a program...</option>
                                @foreach ($programs_list as $prog)
                                    <option value="{{ $prog['id'] }}">{{ $prog['program_name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Folder Name</label>
                            <input type="text" class="form-control" name="folder_name" required maxlength="100">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_folder" class="btn btn-success">Create Folder</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Add Test Bank Modal --}}
    <div class="modal fade" id="addTestBankModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-question-diamond me-2"></i>Add Question to Test Bank</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('faculty.content') }}" id="testBankForm">
                    @csrf
                    <input type="hidden" name="add_to_test_bank" id="test_bank_action" value="1">
                    <input type="hidden" name="tb_id" id="test_bank_id" value="0">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Program *</label>
                                <select class="form-select" name="tb_program_id" id="tb_program_id" required>
                                    <option value="">Select Program</option>
                                    @foreach ($programs_list as $prog)
                                        <option value="{{ $prog['id'] }}">{{ $prog['program_name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Subject</label>
                                <input type="text" class="form-control" name="tb_subject" id="tb_subject">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Topic</label>
                                <input type="text" class="form-control" name="tb_topic" id="tb_topic">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Difficulty</label>
                                <select class="form-select" name="tb_difficulty" id="tb_difficulty">
                                    <option value="easy">Easy</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="hard">Hard</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Cognitive Level *</label>
                                <select class="form-select" name="tb_cognitive_level" id="tb_cognitive_level" required>
                                    <option value="LOTS">LOTS (Lower Order Thinking Skills)</option>
                                    <option value="HOTS">HOTS (Higher Order Thinking Skills)</option>
                                </select>
                                <div class="form-text small">
                                    <span class="text-info">LOTS:</span> Remembering, Understanding, Applying<br>
                                    <span class="text-warning">HOTS:</span> Analyzing, Evaluating, Creating
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Skill Category</label>
                                <input type="text" class="form-control" name="tb_skill_category" id="tb_skill_category" placeholder="e.g., Critical Thinking, Problem Solving, Recall">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Question Type</label>
                            <select class="form-select" name="tb_question_type" id="tb_question_type" onchange="toggleTestBankOptions(this)">
                                <option value="multiple_choice">Multiple Choice</option>
                                <option value="true_false">True/False</option>
                                <option value="essay">Essay</option>
                                <option value="short_answer">Short Answer</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Question Text *</label>
                            <textarea class="form-control" name="tb_question_text" id="tb_question_text" rows="3" required></textarea>
                        </div>
                        <div class="mb-3" id="tb_options_div">
                            <label class="form-label">Options (one per line)</label>
                            <textarea class="form-control" name="tb_options" id="tb_options" rows="4" placeholder="Option 1&#10;Option 2&#10;Option 3&#10;Option 4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Correct Answer *</label>
                            <input type="text" class="form-control" name="tb_correct_answer" id="tb_correct_answer" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Explanation (optional)</label>
                            <textarea class="form-control" name="tb_explanation" id="tb_explanation" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Points</label>
                            <input type="number" class="form-control" name="tb_points" id="tb_points" value="1">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="testBankSubmitBtn">Add to Test Bank</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Auto Generate Quiz Modal --}}
    <div class="modal fade" id="autoGenerateQuizModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-magic me-2"></i>Auto-generate Quiz from Test Bank</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('faculty.content') }}">
                    @csrf
                    <input type="hidden" name="auto_generate_quiz" value="1">
                    <input type="hidden" name="schedule_id" value="{{ $selected_class_id }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Quiz Title *</label>
                            <input type="text" class="form-control" name="auto_quiz_title" required value="Auto-generated Quiz {{ now()->format('Y-m-d H:i') }}">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Due Date & Time *</label>
                                <input type="datetime-local" class="form-control" name="auto_due_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Time Limit (minutes)</label>
                                <input type="number" class="form-control" name="auto_time_limit" value="30">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Filter by Program</label>
                                <select class="form-select" name="auto_program_id">
                                    <option value="0">All Programs</option>
                                    @foreach ($programs_list as $prog)
                                        <option value="{{ $prog['id'] }}">{{ $prog['program_name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Filter by Difficulty</label>
                                <select class="form-select" name="auto_difficulty">
                                    <option value="">All Difficulties</option>
                                    <option value="easy">Easy</option>
                                    <option value="medium">Medium</option>
                                    <option value="hard">Hard</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Filter by Cognitive Level</label>
                                <select class="form-select" name="auto_cognitive_level">
                                    <option value="">All Levels</option>
                                    <option value="LOTS">LOTS Only</option>
                                    <option value="HOTS">HOTS Only</option>
                                </select>
                                <div class="form-text">Select LOTS for basic skills, HOTS for advanced thinking</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Number of Questions</label>
                                <input type="number" class="form-control" name="num_questions" value="5" min="1" max="50">
                            </div>
                        </div>
                        @php
                            $lots_available = collect($test_bank_items)->where('cognitive_level', 'LOTS')->count();
                            $hots_available = collect($test_bank_items)->where('cognitive_level', 'HOTS')->count();
                        @endphp
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            Total questions available: <strong>{{ count($test_bank_items) }}</strong>
                            (<span class="text-info">LOTS: {{ $lots_available }}</span> |
                            <span class="text-warning">HOTS: {{ $hots_available }}</span>)
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Generate Quiz</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- AI Lesson Generator Modal --}}
    <div class="modal fade" id="aiLessonModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-magic me-2"></i>AI-Powered Lesson Generator</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('faculty.content') }}" id="aiLessonForm">
                    @csrf
                    <input type="hidden" name="publish_ai_lesson" value="1">
                    <input type="hidden" name="schedule_id" value="{{ (int)$selected_class_id }}">
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="bi bi-robot me-2"></i>
                            Click <strong>Generate with AI</strong> to call OpenRouter (DeepSeek) using your class, title, and focus below. Then edit if needed and submit for validation.
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Lesson Title *</label>
                            <input type="text" class="form-control" name="lesson_title" id="aiLessonTitleInput" required placeholder="e.g., Understanding Fractions - Remedial Lesson">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Cognitive Focus</label>
                                <select class="form-select" name="cognitive_focus" id="aiLessonCognitiveFocus">
                                    <option value="LOTS">Focus on LOTS (Basic Concepts)</option>
                                    <option value="HOTS">Focus on HOTS (Critical Thinking)</option>
                                    <option value="BOTH" selected>Balanced (Both LOTS and HOTS)</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Skill Gaps to Address</label>
                                <input type="text" class="form-control" name="skill_gaps" id="aiLessonSkillGaps" placeholder="e.g., Problem-solving, Fractions, Algebra">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                <label class="form-label mb-0">Lesson content (AI fills this — you can edit)</label>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="aiLessonPreviewBtn" title="Preview headings and bold formatting">
                                    <i class="bi bi-eye me-1"></i>Preview formatted
                                </button>
                            </div>
                            <textarea class="form-control" name="lesson_content" id="aiLessonContentField" rows="12" placeholder='Click "Generate with AI" to fill this field. Then edit if needed and submit.'></textarea>
                            <div class="form-text" id="aiLessonGenAlert"></div>
                        </div>
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-shield-check me-2"></i>
                            Drafts are sent to the <strong>Administrator</strong> (<strong>Admin → Lesson approvals</strong>) for approval before they become class lessons.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-outline-success" id="aiLessonGenerateBtn">
                            <span class="ai-lesson-gen-label"><i class="bi bi-stars me-1"></i>Generate with AI</span>
                            <span class="ai-lesson-gen-spinner spinner-border spinner-border-sm d-none" role="status"></span>
                        </button>
                        <button type="submit" class="btn btn-primary" id="aiLessonSubmitBtn" disabled>Submit for Review</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('partials.markdown-preview-modal')

    {{-- Test Bank Picker Modal --}}
    <div class="modal fade" id="testBankPickerModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-question-diamond me-2"></i>Select Questions from Test Bank</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('faculty.content') }}">
                    @csrf
                    <input type="hidden" name="action" value="add_quiz">
                    <input type="hidden" name="schedule_id" value="{{ $selected_class_id }}">
                    <input type="hidden" name="use_test_bank" value="1">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Quiz Title *</label>
                                <input type="text" class="form-control" name="title" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Max Score</label>
                                <input type="number" class="form-control" name="max_score" value="100">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Due Date & Time *</label>
                                <input type="datetime-local" class="form-control" name="due_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Time Limit (minutes, 0 = no limit)</label>
                                <input type="number" class="form-control" name="time_limit" value="0">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description / Instructions</label>
                            <textarea class="form-control" name="description" rows="2"></textarea>
                        </div>
                        <hr>
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <select class="form-select form-select-sm" id="picker_filter_cognitive">
                                    <option value="">All Cognitive Levels</option>
                                    <option value="LOTS">LOTS Only</option>
                                    <option value="HOTS">HOTS Only</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select class="form-select form-select-sm" id="picker_filter_difficulty">
                                    <option value="">All Difficulties</option>
                                    <option value="easy">Easy</option>
                                    <option value="medium">Medium</option>
                                    <option value="hard">Hard</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="button" class="btn btn-outline-primary btn-sm w-100" onclick="filterPickerQuestions()">Apply Filters</button>
                            </div>
                        </div>
                        <h6 class="mb-3">Select Questions</h6>
                        <div id="test_bank_questions_list" class="border rounded p-3" style="max-height:400px;overflow-y:auto;">
                            @foreach ($test_bank_items as $item)
                                <div class="form-check mb-2 test-bank-picker-item"
                                     data-cognitive="{{ $item['cognitive_level'] }}"
                                     data-difficulty="{{ $item['difficulty'] }}">
                                    <input class="form-check-input" type="checkbox" name="selected_questions[]" value="{{ $item['id'] }}" id="q_{{ $item['id'] }}">
                                    <label class="form-check-label" for="q_{{ $item['id'] }}">
                                        <strong>{{ $item['question_text'] }}</strong>
                                        <span class="badge {{ $item['cognitive_level'] == 'LOTS' ? 'badge-lots' : 'badge-hots' }} ms-1">{{ $item['cognitive_level'] }}</span>
                                        <span class="badge bg-secondary ms-1">{{ $item['question_type'] }}</span>
                                        <span class="badge bg-info ms-1">{{ ucfirst($item['difficulty']) }}</span>
                                        <span class="badge bg-warning text-dark ms-1">{{ $item['points'] }} pts</span>
                                    </label>
                                </div>
                            @endforeach
                            @if (empty($test_bank_items))
                                <p class="text-muted text-center py-3">No questions in test bank. Add some first!</p>
                            @endif
                        </div>
                        <input type="hidden" name="tb_selected_question_ids" id="tb_selected_question_ids">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="generateFromTbBtn">Create Quiz from Selected Questions</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Add Lesson Modal --}}
    <div class="modal fade" id="addLessonModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title"><i class="bi bi-journal-plus me-2"></i>Add New Lesson</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('faculty.content') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="action" value="add_lesson">
                    <input type="hidden" name="schedule_id" value="{{ $selected_class_id }}">
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label">Lesson Title *</label><input type="text" class="form-control" name="title" required></div>
                        <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
                        <div class="mb-3"><label class="form-label">Content</label><textarea class="form-control" name="content" rows="5"></textarea></div>
                        <div class="mb-3"><label class="form-label">Attachment</label><input type="file" class="form-control" name="lesson_file"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Publish Lesson</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Add Assignment Modal --}}
    <div class="modal fade" id="addAssignmentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title"><i class="bi bi-file-earmark-plus me-2"></i>Add New Assignment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('faculty.content') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="action" value="add_assignment">
                    <input type="hidden" name="schedule_id" value="{{ $selected_class_id }}">
                    <input type="hidden" name="tab" value="assignments">
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label">Assignment Title *</label><input type="text" class="form-control" name="title" required></div>
                        <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
                        <div class="mb-3"><label class="form-label">Instructions</label><textarea class="form-control" name="instructions" rows="4"></textarea></div>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Due Date & Time *</label><input type="datetime-local" class="form-control" name="due_date" required></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Max Score</label><input type="number" class="form-control" name="max_score" value="100"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">What students must submit</label>
                            <select name="submission_mode" class="form-select" id="assignmentSubmissionMode">
                                <option value="either">File or written text (at least one)</option>
                                <option value="file_only">File upload only</option>
                                <option value="text_only">Written answer (text) only</option>
                                <option value="both">File and text (both required)</option>
                            </select>
                            <div class="form-text">Defines whether learners upload a file, type an answer, or both—same rules apply in the student app API.</div>
                        </div>
                        <div class="mb-3 border rounded p-3 bg-light" id="assignmentAllowedExtWrap">
                            <label class="form-label mb-2">Allowed file types <span class="text-muted">(when a file is accepted)</span></label>
                            <div class="row row-cols-2 row-cols-md-3 g-2 small">
                                @foreach ([
                                    'pdf' => 'PDF',
                                    'doc' => 'Word .doc',
                                    'docx' => 'Word .docx',
                                    'ppt' => 'PowerPoint .ppt',
                                    'pptx' => 'PowerPoint .pptx',
                                    'xls' => 'Excel .xls',
                                    'xlsx' => 'Excel .xlsx',
                                    'png' => 'PNG',
                                    'jpg' => 'JPG',
                                    'jpeg' => 'JPEG',
                                    'zip' => 'ZIP',
                                    'rar' => 'RAR',
                                ] as $ext => $label)
                                    <div class="col">
                                        <label class="d-flex align-items-center gap-2 mb-0">
                                            <input type="checkbox" name="allowed_ext[]" value="{{ $ext }}" class="form-check-input assignment-ext-cb">
                                            <span>{{ $label }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-2">
                                <label class="form-label small mb-0">Custom extensions (comma-separated, e.g. txt, csv)</label>
                                <input type="text" name="allowed_extensions_custom" class="form-control form-control-sm mt-1" placeholder="txt, csv" autocomplete="off">
                            </div>
                            <div class="form-text mt-2 mb-0">If none are checked and the task accepts files, students may upload: PDF, Word, PowerPoint, Excel, PNG, JPG by default.</div>
                        </div>
                        <div class="mb-3"><label class="form-label">Attachment (optional handout for students)</label><input type="file" class="form-control" name="assignment_file"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Publish Assignment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Add Task Modal --}}
    <div class="modal fade" id="addTaskModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title"><i class="bi bi-list-check me-2"></i>Add New Task</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('faculty.content') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="action" value="add_task">
                    <input type="hidden" name="schedule_id" value="{{ $selected_class_id }}">
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label">Task Title *</label><input type="text" class="form-control" name="title" required></div>
                        <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
                        <div class="mb-3"><label class="form-label">Instructions</label><textarea class="form-control" name="instructions" rows="4"></textarea></div>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Due Date & Time *</label><input type="datetime-local" class="form-control" name="due_date" required></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Max Score</label><input type="number" class="form-control" name="max_score" value="100"></div>
                        </div>
                        <div class="mb-3"><label class="form-label">Attachment</label><input type="file" class="form-control" name="task_file"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Publish Task</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Add Quiz Modal --}}
    <div class="modal fade" id="addQuizModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title"><i class="bi bi-question-circle me-2"></i>Create New Quiz</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('faculty.content') }}">
                    @csrf
                    <input type="hidden" name="action" value="add_quiz">
                    <input type="hidden" name="schedule_id" value="{{ $selected_class_id }}">
                    <input type="hidden" name="use_test_bank" value="0">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8 mb-3"><label class="form-label">Quiz Title *</label><input type="text" class="form-control" name="title" required></div>
                            <div class="col-md-4 mb-3"><label class="form-label">Max Score</label><input type="number" class="form-control" name="max_score" value="100"></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Due Date & Time *</label><input type="datetime-local" class="form-control" name="due_date" required></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Time Limit (minutes, 0 = no limit)</label><input type="number" class="form-control" name="time_limit" value="0"></div>
                        </div>
                        <div class="mb-3"><label class="form-label">Description / Instructions</label><textarea class="form-control" name="description" rows="2"></textarea></div>
                        <hr>
                        <h6 class="mb-3 fw-semibold">Questions</h6>
                        <div id="questions-container">
                            <div class="question-item card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between mb-2"><strong>Question 1</strong><button type="button" class="btn btn-sm btn-outline-danger remove-question" style="display:none;">Remove</button></div>
                                    <input type="text" class="form-control mb-2" name="question_text[]" placeholder="Question text" required>
                                    <div class="row">
                                        <div class="col-md-4 mb-2">
                                            <select class="form-select" name="cognitive_level[]" onchange="toggleCognitiveHint(this)">
                                                <option value="LOTS">LOTS (Basic Recall/Understanding)</option>
                                                <option value="HOTS">HOTS (Analysis/Evaluation/Creation)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-2">
                                            <select class="form-select" name="question_type[]" onchange="toggleOptions(this)">
                                                <option value="multiple_choice">Multiple Choice</option>
                                                <option value="true_false">True/False</option>
                                                <option value="essay">Essay</option>
                                                <option value="short_answer">Short Answer</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-2"><input type="number" class="form-control" name="question_points[]" placeholder="Points" value="1"></div>
                                    </div>
                                    <div class="question-options mb-2" style="display:none;"><textarea class="form-control" name="question_options[]" rows="3" placeholder="Options (one per line)"></textarea></div>
                                    <input type="text" class="form-control" name="correct_answer[]" placeholder="Correct answer">
                                    <div class="form-text cognitive-hint text-info mt-1" style="font-size:0.75rem;"></div>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="add-question-btn"><i class="bi bi-plus-lg"></i> Add Question</button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Quiz</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- View Modals --}}
    <div class="modal fade" id="viewLessonModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="viewLessonTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="viewLessonContent"></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div></div></div></div>
    <div class="modal fade" id="viewAssignmentModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="viewAssignmentTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="viewAssignmentContent"></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div></div></div></div>
    <div class="modal fade" id="viewTaskModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="viewTaskTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="viewTaskContent"></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div></div></div></div>
    <div class="modal fade" id="viewQuizModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="viewQuizTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="viewQuizContent"></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div></div></div></div>

    {{-- Delete Confirm Modal --}}
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title"><i class="bi bi-trash me-2"></i>Confirm Delete</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <p>Are you sure you want to delete <strong id="deleteItemName"></strong>?</p>
                    <p class="text-muted small">This action cannot be undone.</p>
                    <form id="deleteForm" method="POST" action="{{ route('faculty.content') }}">
                        @csrf
                        <input type="hidden" name="action" value="delete_item">
                        <input type="hidden" name="schedule_id" value="{{ $selected_class_id }}">
                        <input type="hidden" name="item_type" id="deleteItemType">
                        <input type="hidden" name="item_id" id="deleteItemId">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Delete Test Bank Modal --}}
    <div class="modal fade" id="deleteTestBankConfirmModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash me-2"></i>Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the question: <strong id="deleteTbQuestionName"></strong>?</p>
                    <p class="text-muted small">This action cannot be undone.</p>
                    <form id="deleteTestBankForm" method="POST" action="{{ route('faculty.content') }}">
                        @csrf
                        <input type="hidden" name="delete_test_bank" value="1">
                        <input type="hidden" name="tb_id" id="delete_tb_id">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteTbBtn">Delete</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('scripts')
<script src="{{ asset('js/markdown-preview.js') }}"></script>
<script src="{{ asset('js/faculty-content.js') }}"></script>
@endsection
