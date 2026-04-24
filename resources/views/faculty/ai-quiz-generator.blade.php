@php
    $active_nav = 'quiz-generator';
@endphp
@extends('layouts.faculty')

@section('title', 'AI Quiz Generator')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/ai-quiz-generator.css') }}">
@endsection

@section('header_center')
    <form action="{{ route('faculty.search') }}" method="get" class="search-form">
        <div class="search-input-group">
            <i class="bi bi-search search-icon"></i>
            <input type="text" name="q" placeholder="Search files..." class="search-input">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
    </form>
@endsection

@section('content')
<div class="container-fluid py-4">
    <h2 class="mb-2"><i class="bi bi-magic me-2"></i>AI Quiz Generator</h2>
    <p class="text-muted mb-4">Generate quizzes and reviewers from your lesson content using AI</p>

    <div class="row">
        {{-- Settings Panel --}}
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-gear me-2"></i> Generation Settings
                </div>
                <div class="card-body">
                    <form id="quizGeneratorForm">
                        <div class="mb-3">
                            <label class="form-label">Select Class</label>
                            <select class="form-select" id="classSelect" name="class_id">
                                <option value="">Select a class...</option>
                                @foreach ($faculty_classes as $class)
                                    <option value="{{ $class['schedule_id'] }}"
                                        {{ $selected_class_id == $class['schedule_id'] ? 'selected' : '' }}>
                                        {{ $class['course_code'] . ' - ' . $class['course_name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Source Type</label>
                            <select class="form-select" id="sourceType" name="source_type">
                                <option value="lesson">From Lesson</option>
                                <option value="custom">Custom Text</option>
                            </select>
                        </div>

                        <div class="mb-3" id="lessonSelectDiv">
                            <label class="form-label">Select Lesson</label>
                            <select class="form-select" id="lessonSelect" name="source_id">
                                <option value="">Choose a lesson...</option>
                                @foreach ($lessons as $lesson)
                                    <option value="{{ $lesson['id'] }}">{{ $lesson['title'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3" id="customTextDiv" style="display:none;">
                            <label class="form-label">Custom Text</label>
                            <textarea class="form-control" name="custom_text" rows="4"
                                placeholder="Paste your content here..."></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Number of Questions</label>
                            <input type="number" class="form-control" name="num_questions" value="5" min="1" max="20">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Question Types</label>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="question_types[]"
                                    value="multiple_choice" checked>
                                <label class="form-check-label">Multiple Choice</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="question_types[]"
                                    value="true_false" checked>
                                <label class="form-check-label">True/False</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="question_types[]"
                                    value="short_answer">
                                <label class="form-check-label">Short Answer</label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Difficulty Level</label>
                            <select class="form-select" name="difficulty">
                                <option value="easy">Easy</option>
                                <option value="medium" selected>Medium</option>
                                <option value="hard">Hard</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-100" id="generateBtn">
                            <i class="bi bi-stars"></i> Generate Quiz
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Generated Questions --}}
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-question-square me-2"></i> Generated Questions</span>
                    <div id="actionButtons" style="display:none;">
                        <button class="btn btn-success btn-sm me-2" id="saveToTestBankBtn">
                            <i class="bi bi-save"></i> Save to Test Bank
                        </button>
                        <button class="btn btn-info btn-sm" id="generateReviewerBtn">
                            <i class="bi bi-file-text"></i> Generate Reviewer
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="loadingSpinner" class="loading-spinner">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Generating...</span>
                        </div>
                        <p class="mt-2">AI is generating questions based on your content...</p>
                    </div>
                    <div id="questionsContainer">
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-robot display-4"></i>
                            <p class="mt-3">Select a lesson or enter custom text to generate quiz questions using AI.</p>
                            <small>The AI will analyze your content and create relevant questions.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    window.QUIZ_PAGE_URL   = '{{ route('faculty.quiz-generator') }}';
    window.GENERATE_QUIZ_URL   = '{{ route('faculty.generate-quiz') }}';
    window.SAVE_TEST_BANK_URL  = '{{ route('faculty.save-to-test-bank') }}';
    window.TEST_BANK_URL       = '{{ url('test-bank.php') }}';
</script>
<script src="{{ asset('js/ai-quiz-generator.js') }}"></script>
@endsection
