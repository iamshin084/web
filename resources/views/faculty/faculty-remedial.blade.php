@php $active_nav = 'remedial'; $show_create_folder = true; @endphp
@extends('layouts.faculty')

@section('title', 'Remedial Portal')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/faculty-remedial.css') }}">
@endsection

@section('content')
<div class="content-wrapper">

    <!-- Page Header -->
    <div class="mb-4">
        <h2 class="fw-bold mb-1">
            <i class="bi bi-journal-bookmark me-2" style="color:#3F7D58"></i>Remedial Portal
        </h2>
        <p class="text-muted mb-0">Monitor student remedial progress — click a student name to preview their portal.</p>
    </div>

    <!-- Summary Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#e8f5ee;color:#3F7D58;">
                    <i class="bi bi-people"></i>
                </div>
                <div>
                    <div class="stat-val">{{ $total_students }}</div>
                    <div class="stat-lbl">Total Students</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#fff3cd;color:#856404;">
                    <i class="bi bi-robot"></i>
                </div>
                <div>
                    <div class="stat-val">{{ $total_reviewers }}</div>
                    <div class="stat-lbl">Reviewers Sent</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#f8d7da;color:#721c24;">
                    <i class="bi bi-pencil-square"></i>
                </div>
                <div>
                    <div class="stat-val">{{ $total_pending }}</div>
                    <div class="stat-lbl">Quizzes Pending</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#d4edda;color:#155724;">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div>
                    <div class="stat-val">{{ $total_done }}</div>
                    <div class="stat-lbl">Quizzes Completed</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Per-class student rows -->
    @if (empty($by_class))
        <div class="class-block">
            <div class="empty-state">
                <i class="bi bi-journal-x fs-2 d-block mb-2"></i>
                No students enrolled in your classes yet, or no remedial data available.
                <br>
                <a href="{{ route('faculty.proficiency-analyzer') }}" class="btn btn-sm mt-3"
                    style="background:#3F7D58;color:#fff;">
                    <i class="bi bi-graph-up-arrow me-1"></i> Go to Proficiency Analyzer
                </a>
            </div>
        </div>
    @else
        @foreach ($by_class as $class_label => $students)
            <div class="class-block">
                <div class="class-block-header">
                    <h5>
                        <i class="bi bi-book me-2"></i>
                        {{ $class_label }} &mdash; {{ $students[0]['course_name'] ?? '' }}
                    </h5>
                    <span class="badge bg-secondary">{{ count($students) }} student{{ count($students) !== 1 ? 's' : '' }}</span>
                </div>

                @foreach ($students as $st)
                    @php
                        $initials       = strtoupper(mb_substr($st['name'], 0, 1));
                        $lots           = (int)($st['lots_score'] ?? 0);
                        $hots           = (int)($st['hots_score'] ?? 0);
                        $reviewer_count = (int)$st['reviewer_count'];
                        $pending        = (int)$st['pending_quizzes'];
                        $done           = (int)$st['completed_attempts'];
                    @endphp
                    <div class="student-row">
                        <!-- Avatar -->
                        <div class="avatar">{{ $initials }}</div>

                        <!-- Name / Email -->
                        <div class="flex-grow-1" style="min-width:0;">
                            <div class="fw-semibold text-truncate" style="font-size:.9rem;">{{ $st['name'] }}</div>
                            <div class="text-muted text-truncate" style="font-size:.75rem;">{{ $st['email'] }}</div>
                        </div>

                        <!-- LOTS / HOTS mini bars -->
                        <div class="d-none d-md-flex flex-column gap-1" style="min-width:120px;">
                            <div class="d-flex align-items-center gap-1">
                                <span style="font-size:.65rem;color:#17a2b8;width:32px;">LOTS</span>
                                <div class="bar-wrap">
                                    <div class="bar-lots" style="width:{{ min($lots, 100) }}%"></div>
                                </div>
                                <span style="font-size:.65rem;color:#555;width:28px;">{{ $lots }}%</span>
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <span style="font-size:.65rem;color:#fd7e14;width:32px;">HOTS</span>
                                <div class="bar-wrap">
                                    <div class="bar-hots" style="width:{{ min($hots, 100) }}%"></div>
                                </div>
                                <span style="font-size:.65rem;color:#555;width:28px;">{{ $hots }}%</span>
                            </div>
                        </div>

                        <!-- Status badges -->
                        <div class="d-none d-sm-flex gap-1 flex-wrap">
                            @if ($reviewer_count > 0)
                                <span class="badge badge-ok small">
                                    <i class="bi bi-robot me-1"></i>{{ $reviewer_count }} reviewer{{ $reviewer_count !== 1 ? 's' : '' }}
                                </span>
                            @else
                                <span class="badge badge-warn small">No reviewer</span>
                            @endif
                            @if ($pending > 0)
                                <span class="badge badge-warn small">{{ $pending }} quiz pending</span>
                            @endif
                            @if ($done > 0)
                                <span class="badge badge-ok small">{{ $done }} completed</span>
                            @endif
                        </div>

                        <!-- Preview button -->
                        <a href="{{ route('faculty.student-remedial', ['student_id' => $st['id']]) }}"
                            class="btn btn-sm btn-outline-secondary flex-shrink-0"
                            style="white-space:nowrap;">
                            <i class="bi bi-eye me-1"></i> Preview
                        </a>
                    </div>
                @endforeach
            </div>
        @endforeach
    @endif

</div>
@endsection

@section('scripts')
<script src="{{ asset('js/faculty-remedial.js') }}"></script>
@endsection
