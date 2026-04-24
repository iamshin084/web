@php $active_nav = 'test-bank'; $show_create_folder = true; @endphp
@extends('layouts.faculty')

@section('title', 'Test Bank')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/test-bank.css') }}">
@endsection

@section('content')
<div class="content-wrapper">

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

    {{-- Page Header --}}
    <div class="page-header">
        <div class="page-title">
            <h2><i class="bi bi-database me-2"></i>Test Bank</h2>
            <p>Manage your question repository for quizzes and assessments</p>
        </div>
    </div>

    {{-- Class Selector Row --}}
    <div class="class-selector-row">
        <div style="flex:1;max-width:360px;">
            <select class="form-select" id="classSelect">
                <option value="">Select a class…</option>
                @foreach ($faculty_classes as $class)
                    <option value="{{ $class['schedule_id'] }}"
                        {{ (int)$selected_class_id === (int)$class['schedule_id'] ? 'selected' : '' }}>
                        {{ $class['course_code'] }} – {{ $class['course_name'] }}
                    </option>
                @endforeach
            </select>
        </div>
        @if ($selected_class_id)
            <a href="{{ route('faculty.quiz-generator', ['class_id' => $selected_class_id]) }}" class="btn btn-primary">
                <i class="bi bi-magic"></i> Generate with AI
            </a>
        @endif
    </div>

    @if ($selected_class_id)
        {{-- Stats --}}
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number">{{ $stats['total'] }}</div>
                <div class="stat-label">Total Questions</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $stats['multiple_choice'] }}</div>
                <div class="stat-label">Multiple Choice</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $stats['true_false'] }}</div>
                <div class="stat-label">True / False</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $stats['short_answer'] }}</div>
                <div class="stat-label">Short Answer</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color:var(--success);">{{ $stats['easy'] }}</div>
                <div class="stat-label">Easy</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color:var(--warning);">{{ $stats['medium'] }}</div>
                <div class="stat-label">Medium</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color:var(--danger);">{{ $stats['hard'] }}</div>
                <div class="stat-label">Hard</div>
            </div>
        </div>

        {{-- Questions Card --}}
        <div class="card">
            <div class="card-header">
                <span><i class="bi bi-question-square me-2"></i>Questions in Test Bank</span>
                <span class="badge bg-primary">{{ $stats['total'] }} questions</span>
            </div>
            <div class="card-body">
                @if (empty($questions))
                    <div class="text-center py-5">
                        <i class="bi bi-database-x display-4 text-muted"></i>
                        <p class="mt-3 text-muted">No questions in the test bank yet.</p>
                        <a href="{{ route('faculty.quiz-generator', ['class_id' => $selected_class_id]) }}" class="btn btn-primary">
                            <i class="bi bi-magic me-1"></i> Generate Questions with AI
                        </a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 table-test-bank">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Question</th>
                                    <th>Type</th>
                                    <th>Difficulty</th>
                                    <th>Topic</th>
                                    <th>Points</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($questions as $idx => $q)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td>
                                            {{ \Illuminate\Support\Str::limit($q['question_text'] ?? '', 100) }}
                                        </td>
                                        <td class="tb-col-type">
                                            <span class="badge-type tb-badge-nowrap">
                                                {{ ucwords(str_replace('_', ' ', $q['question_type'] ?? '')) }}
                                            </span>
                                        </td>
                                        <td class="tb-col-difficulty">
                                            @php
                                                $diff = $q['difficulty'] ?? ($q['difficulty_level'] ?? 'medium');
                                                if (! in_array($diff, ['easy', 'medium', 'hard'], true)) {
                                                    $diff = 'medium';
                                                }
                                            @endphp
                                            <span class="tb-badge-nowrap badge-{{ $diff }}">
                                                {{ ucfirst($diff) }}
                                            </span>
                                        </td>
                                        <td>{{ $q['topic'] ?: '—' }}</td>
                                        <td>{{ $q['points'] ?? 1 }}</td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary view-question"
                                                    data-question="{{ json_encode($q) }}">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <form method="POST" action="{{ route('faculty.test-bank') }}"
                                                  style="display:inline;"
                                                  onsubmit="return confirm('Delete this question?');">
                                                @csrf
                                                <input type="hidden" name="question_id" value="{{ $q['id'] }}">
                                                <button type="submit" name="delete_question" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @else
        <div class="text-center py-5">
            <i class="bi bi-database display-1 text-muted"></i>
            <h4 class="mt-3">Select a Class</h4>
            <p class="text-muted">Choose a class above to view and manage its test bank questions.</p>
        </div>
    @endif

</div>
@endsection

@section('modals')
{{-- View Question Modal --}}
<div class="modal fade" id="viewQuestionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-question-circle me-2"></i>Question Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="questionDetails"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    window.TEST_BANK_URL = '{{ route('faculty.test-bank') }}';
</script>
<script src="{{ asset('js/test-bank.js') }}"></script>
@endsection
