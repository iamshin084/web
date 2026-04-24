@extends('layouts.admin')

@section('title', 'Lesson & AI approvals | LEARNOVA++')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
        <div>
            <h1 class="h4 mb-1"><i class="bi bi-journal-check me-2"></i>Lesson &amp; AI content approvals</h1>
            <p class="text-muted small mb-0">Faculty-submitted lessons and AI-generated drafts appear here. Approve to publish to the class; reject to send back.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Admin Home</a>
    </div>

    @if (!empty($success_msg))
        <div class="alert alert-success alert-dismissible fade show">{{ $success_msg }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (!empty($error_msg))
        <div class="alert alert-danger">{{ $error_msg }}</div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-file-earmark-text me-1"></i> Manual lessons (pending)
            <span class="badge bg-warning text-dark ms-2">{{ count($pendingLessons ?? []) }}</span>
        </div>
        <div class="card-body">
            @if (empty($pendingLessons))
                <p class="text-muted mb-0">No lesson submissions waiting for approval.</p>
            @else
                @foreach ($pendingLessons as $row)
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <div>
                                <div class="fw-semibold">{{ $row['title'] ?? 'Lesson' }}</div>
                                <div class="small text-muted">
                                    {{ $row['faculty_name'] ?? '' }} —
                                    {{ $row['course_code'] ?? '' }} {{ $row['section_label'] ?? '' }}
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <form method="post" action="{{ route('admin.manage-lesson-approvals') }}" class="d-inline" onsubmit="return confirm('Publish this lesson for students?');">
                                    @csrf
                                    <input type="hidden" name="queue" value="approve_lesson">
                                    <input type="hidden" name="lesson_id" value="{{ (int)($row['id'] ?? 0) }}">
                                    <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                </form>
                                <form method="post" action="{{ route('admin.manage-lesson-approvals') }}" class="d-inline" onsubmit="return confirm('Reject this lesson submission?');">
                                    @csrf
                                    <input type="hidden" name="queue" value="reject_lesson">
                                    <input type="hidden" name="lesson_id" value="{{ (int)($row['id'] ?? 0) }}">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                                </form>
                            </div>
                        </div>
                        @if (!empty($row['description']))
                            <p class="small mb-1 mt-2 text-muted">{{ \Illuminate\Support\Str::limit($row['description'], 200) }}</p>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-magic me-1"></i> AI-generated content (pending)
            <span class="badge bg-warning text-dark ms-2">{{ count($pendingAi ?? []) }}</span>
        </div>
        <div class="card-body">
            @if (empty($pendingAi))
                <p class="text-muted mb-0">No pending AI items.</p>
            @else
                @foreach ($pendingAi as $ag)
                    @php
                        $gc = json_decode($ag['generated_content'] ?? '', true);
                        $preview = is_array($gc) ? ($gc['reviewer'] ?? $gc['content'] ?? '') : ($ag['generated_content'] ?? '');
                        $title = $ag['reviewer_title'] ?? ($gc['title'] ?? 'AI content');
                        $isLesson = is_array($gc) && (($gc['kind'] ?? '') === 'lesson_draft');
                    @endphp
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between flex-wrap gap-2 align-items-start">
                            <div>
                                <div class="fw-semibold">{{ $title }}</div>
                                <div class="small text-muted">
                                    {{ $ag['faculty_name'] ?? '' }} —
                                    {{ $ag['course_code'] ?? '' }} {{ $ag['section_label'] ?? '' }}
                                    @if ($isLesson)
                                        <span class="badge bg-info">AI lesson draft</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex-shrink-0">
                                <textarea class="d-none learnova-md-store" id="admin_ai_md_{{ (int)($ag['id'] ?? 0) }}" readonly>{{ $preview }}</textarea>
                                <button type="button" class="btn btn-sm btn-outline-primary learnova-md-view-btn-admin"
                                    data-md-source="admin_ai_md_{{ (int)($ag['id'] ?? 0) }}"
                                    data-md-title="{{ e($title) }}">
                                    <i class="bi bi-eye me-1"></i>View formatted
                                </button>
                            </div>
                        </div>
                        <div class="small text-secondary mt-2 mb-2" style="white-space:pre-wrap;max-height:9rem;overflow:auto;">{{ \Illuminate\Support\Str::limit(strip_tags($preview), 800) }}</div>
                        <form method="post" action="{{ route('admin.manage-lesson-approvals') }}" class="row g-2 align-items-end">
                            @csrf
                            <input type="hidden" name="queue" value="approve_ai">
                            <input type="hidden" name="content_id" value="{{ (int)($ag['id'] ?? 0) }}">
                            <div class="col-12 col-md-8">
                                <label class="form-label small mb-0">Optional: edited body ({{ $isLesson ? 'lesson' : 'content' }})</label>
                                <textarea name="modified_content" class="form-control form-control-sm" rows="3" placeholder="Leave empty to use generated text as-is"></textarea>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small mb-0">Note (optional)</label>
                                <input type="text" name="admin_feedback" class="form-control form-control-sm" placeholder="Feedback to faculty">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-success btn-sm">Approve &amp; publish</button>
                            </div>
                        </form>
                        <form method="post" action="{{ route('admin.manage-lesson-approvals') }}" class="mt-2" onsubmit="return confirm('Reject this AI output?');">
                            @csrf
                            <input type="hidden" name="queue" value="reject_ai">
                            <input type="hidden" name="content_id" value="{{ (int)($ag['id'] ?? 0) }}">
                            <input type="text" name="admin_feedback" class="form-control form-control-sm d-inline-block w-auto mb-1" placeholder="Reason (optional)">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                        </form>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>

@include('partials.markdown-preview-modal')
@endsection

@push('scripts')
<script src="{{ asset('js/markdown-preview.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.learnova-md-view-btn-admin').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = this.getAttribute('data-md-source');
            var el = id ? document.getElementById(id) : null;
            var raw = el && 'value' in el ? el.value : '';
            var title = this.getAttribute('data-md-title') || 'Formatted preview';
            if (window.LearnovaMarkdown) {
                window.LearnovaMarkdown.openPreview(raw, title);
            }
        });
    });
});
</script>
@endpush
