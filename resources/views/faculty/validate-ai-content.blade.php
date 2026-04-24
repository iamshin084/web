@php $active_nav = 'validate-ai'; $show_create_folder = true; @endphp
@extends('layouts.faculty')

@section('title', 'Validate AI Content')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/validate-ai-content.css') }}">
@endsection

@section('content')
<div class="content-wrapper">

    <!-- Page Header -->
    <div class="mb-4">
        <h2 class="fw-bold mb-1">
            <i class="bi bi-shield-check me-2" style="color:#3F7D58"></i>AI Content Validation
        </h2>
        <p class="text-muted mb-0">This page lists AI-generated items that are still <strong>pending admin review</strong>. Approvals happen in the admin area — faculty cannot approve or reject from here.</p>
    </div>

    <!-- Flash messages -->
    @if (!empty($success_msg))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ $success_msg }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (!empty($error_msg))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $error_msg }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Pending Approval -->
    <div class="content-card">
        <h4>
            <i class="bi bi-clock-history text-warning"></i>
            Pending Approval
            <span class="badge bg-warning text-dark">{{ count($pending_content) }}</span>
        </h4>

        @if (empty($pending_content))
            <div class="empty-state">
                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                No pending AI-generated content to review.
            </div>
        @else
            @foreach ($pending_content as $content)
                @php
                    $gc           = json_decode($content['generated_content'] ?? '', true);
                    $reviewer_text = isset($gc['reviewer']) ? $gc['reviewer'] : ($content['generated_content'] ?? '');
                    $title         = !empty($content['reviewer_title'])
                        ? $content['reviewer_title']
                        : ($content['content_type'] . ' — ' . ($content['course_code'] ?? '') . ' ' . ($content['section'] ?? ''));
                    $focus         = !empty($content['weakness_focus']) ? $content['weakness_focus'] : ($content['content_type'] ?? '');
                    $focus_color   = $focus === 'LOTS' ? 'primary' : ($focus === 'HOTS' ? 'warning' : 'secondary');
                    $focus_text    = $focus === 'HOTS' ? 'text-dark' : '';
                @endphp
                <div class="content-item">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="fw-semibold">{{ $title }}</div>
                            <div class="d-flex gap-2 flex-wrap mt-1">
                                <span class="badge bg-{{ $focus_color }} {{ $focus_text }}">{{ $focus }}</span>
                                @if (!empty($content['course_code']))
                                    <span class="badge bg-light text-dark border">{{ $content['course_code'] }} {{ $content['section'] }}</span>
                                @endif
                                @if (!empty($content['lots_score']) || !empty($content['hots_score']))
                                    <span class="text-muted small">
                                        LOTS {{ number_format((float)$content['lots_score'], 1) }}%
                                        | HOTS {{ number_format((float)$content['hots_score'], 1) }}%
                                    </span>
                                @endif
                                <span class="text-muted small">
                                    <i class="bi bi-clock me-1"></i>
                                    {{ \Carbon\Carbon::parse($content['created_at'])->format('M d, Y H:i') }}
                                </span>
                            </div>
                        </div>
                        <span class="badge badge-pending ms-2 flex-shrink-0">Pending</span>
                    </div>

                    <textarea class="d-none learnova-md-store" id="pending_md_{{ $content['id'] }}" readonly>{{ $reviewer_text }}</textarea>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary learnova-md-view-btn"
                            data-md-source="pending_md_{{ $content['id'] }}"
                            data-md-title="{{ e($title) }}">
                            <i class="bi bi-eye me-1"></i>View formatted
                        </button>
                    </div>

                    <!-- Preview -->
                    <div class="text-preview mb-3">{{ \Illuminate\Support\Str::limit($reviewer_text, 600) }}</div>

                    <div class="alert alert-light border mb-0 small">
                        <i class="bi bi-shield-lock me-1"></i>
                        To approve or reject, an administrator must use <strong>Admin → Lesson approvals</strong>.
                    </div>
                </div>
            @endforeach
        @endif
    </div>

    <!-- Published Content -->
    <div class="content-card">
        <h4>
            <i class="bi bi-check2-circle text-success"></i>
            Published Content
            <span class="badge bg-success">{{ count($approved_content) }}</span>
        </h4>

        @if (empty($approved_content))
            <div class="empty-state">
                <i class="bi bi-collection fs-3 d-block mb-2"></i>
                No approved content yet.
            </div>
        @else
            @foreach ($approved_content as $content)
                @php
                    $gc2           = json_decode($content['generated_content'] ?? '', true);
                    $original_text = isset($gc2['reviewer']) ? $gc2['reviewer'] : ($content['generated_content'] ?? '');
                    $title2        = !empty($content['reviewer_title'])
                        ? $content['reviewer_title']
                        : ($content['content_type'] . ' — ' . ($content['course_code'] ?? '') . ' ' . ($content['section'] ?? ''));
                    $status_color  = $content['status'] === 'approved' ? 'success' : 'info';
                    $display_body = !empty($content['faculty_modified_content'])
                        ? $content['faculty_modified_content']
                        : $original_text;
                @endphp
                <div class="content-item">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold small">{{ $title2 }}</div>
                            <div class="d-flex gap-2 mt-1 flex-wrap">
                                <span class="badge bg-{{ $status_color }}">{{ ucfirst($content['status']) }}</span>
                                @if (!empty($content['reviewed_at']))
                                    <span class="text-muted small">
                                        Reviewed: {{ \Carbon\Carbon::parse($content['reviewed_at'])->format('M d, Y') }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <button class="btn btn-sm btn-outline-secondary ms-2 flex-shrink-0"
                            data-bs-toggle="collapse"
                            data-bs-target="#pub_{{ $content['id'] }}">
                            <i class="bi bi-eye me-1"></i> View
                        </button>
                    </div>
                    <div class="collapse mt-2" id="pub_{{ $content['id'] }}">
                        @if (!empty($content['faculty_modified_content']))
                            <div class="text-preview modified mb-2">
                                <div class="small text-success fw-semibold mb-1">Edited version (sent to student):</div>
                                {{ \Illuminate\Support\Str::limit($content['faculty_modified_content'], 500) }}
                            </div>
                        @else
                            <div class="text-preview mb-2">{{ \Illuminate\Support\Str::limit($original_text, 500) }}</div>
                        @endif
                        @if (!empty($content['faculty_feedback']))
                            <div class="small text-muted">
                                <i class="bi bi-chat-left-text me-1"></i>{{ $content['faculty_feedback'] }}
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        @endif
    </div>

</div>

@include('partials.markdown-preview-modal')
@endsection

@section('scripts')
<script src="{{ asset('js/markdown-preview.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.learnova-md-view-btn').forEach(function (btn) {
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
@endsection
