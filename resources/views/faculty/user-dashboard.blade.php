@php $active_nav = 'home'; $show_create_folder = true; @endphp
@extends('layouts.faculty')

@section('title', 'Faculty Dashboard')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/user-dashboard.css') }}">
<style>
.fdash-shell {
    --fd-primary: #198754;
    --fd-primary-dark: #0f6b42;
    --fd-accent: #ffc107;
    --fd-bg: #f6f8fa;
    --fd-card: #ffffff;
    --fd-border: #e5e9ef;
    --fd-muted: #6b7280;
    --fd-text: #1f2937;
    --fd-success: #16a34a;
    --fd-warn: #d97706;
    --fd-danger: #dc2626;
}
.fdash-shell .fd-hero {
    display: flex; flex-wrap: wrap; gap: 1rem;
    align-items: flex-end; justify-content: space-between;
    padding: 1.25rem 1.5rem;
    background: linear-gradient(135deg, var(--fd-primary) 0%, var(--fd-primary-dark) 100%);
    color: #fff;
    border-radius: 14px; margin-bottom: 1.25rem;
    box-shadow: 0 2px 6px rgba(15,107,66,.12);
}
.fdash-shell .fd-hero h1 { margin: 0 0 .15rem; font-size: 1.4rem; font-weight: 700; }
.fdash-shell .fd-hero .fd-hero-sub { margin: 0; opacity: .9; font-size: .95rem; }
.fdash-shell .fd-hero .fd-today-line { margin-top: .25rem; opacity: .85; font-size: .85rem; }
.fdash-shell .fd-ay-wrap { background: rgba(255,255,255,.15); border-radius: 8px; padding: .35rem .75rem; }
.fdash-shell .fd-ay-wrap span { color: #fff; font-size: .85rem; font-weight: 500; }
.fdash-shell .fd-ay-wrap i { margin-right: .5rem; }

.fdash-shell .fd-section { margin-bottom: 1.25rem; }
.fdash-shell .fd-section-title {
    display: flex; align-items: center; gap: .5rem;
    margin: 0 0 .65rem; font-size: 1.05rem; font-weight: 600; color: var(--fd-text);
}
.fdash-shell .fd-section-title .badge-count {
    background: var(--fd-primary); color: #fff; border-radius: 999px;
    padding: .1rem .55rem; font-size: .75rem; font-weight: 600;
}
.fdash-shell .fd-today-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: .75rem;
}
.fdash-shell .fd-today-card {
    background: var(--fd-card); border: 1px solid var(--fd-border); border-left: 4px solid var(--fd-primary);
    border-radius: 10px; padding: .85rem 1rem;
    display: flex; flex-direction: column; gap: .35rem;
}
.fdash-shell .fd-today-card.is-now { border-left-color: var(--fd-accent); background: #fffbea; }
.fdash-shell .fd-today-card .fd-time { font-weight: 600; color: var(--fd-primary-dark); font-size: .95rem; }
.fdash-shell .fd-today-card.is-now .fd-time { color: #a86700; }
.fdash-shell .fd-today-card .fd-subj { font-weight: 600; color: var(--fd-text); }
.fdash-shell .fd-today-card .fd-meta { color: var(--fd-muted); font-size: .82rem; }
.fdash-shell .fd-today-card .fd-live-chip {
    display: inline-block; background: var(--fd-accent); color: #563e00; font-size: .7rem;
    font-weight: 700; letter-spacing: .04em; padding: .1rem .4rem; border-radius: 4px;
    text-transform: uppercase;
}
.fdash-shell .fd-today-card .fd-open-btn { margin-top: .25rem; font-size: .82rem; }
.fdash-shell .fd-empty {
    background: var(--fd-card); border: 1px dashed var(--fd-border);
    border-radius: 10px; padding: 1rem; text-align: center; color: var(--fd-muted);
}
.fdash-shell .fd-stats-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: .75rem;
}
.fdash-shell .fd-stat-card {
    background: var(--fd-card); border: 1px solid var(--fd-border); border-radius: 10px;
    padding: .85rem 1rem; display: flex; align-items: center; gap: .75rem;
}
.fdash-shell .fd-stat-icon {
    flex: none; width: 40px; height: 40px; border-radius: 10px; display: flex;
    align-items: center; justify-content: center; font-size: 1.1rem;
    background: rgba(25,135,84,.1); color: var(--fd-primary);
}
.fdash-shell .fd-stat-icon.warn { background: rgba(217,119,6,.1); color: var(--fd-warn); }
.fdash-shell .fd-stat-icon.accent { background: rgba(255,193,7,.18); color: #9a7500; }
.fdash-shell .fd-stat-icon.danger { background: rgba(220,38,38,.1); color: var(--fd-danger); }
.fdash-shell .fd-stat-card .fd-stat-label { font-size: .75rem; color: var(--fd-muted); text-transform: uppercase; letter-spacing: .04em; }
.fdash-shell .fd-stat-card .fd-stat-value { font-size: 1.4rem; font-weight: 700; color: var(--fd-text); }
.fdash-shell .fd-card {
    background: var(--fd-card); border: 1px solid var(--fd-border); border-radius: 10px;
    padding: 1rem 1.1rem;
}
.fdash-shell .fd-chip {
    display: inline-block; padding: .12rem .5rem; border-radius: 999px; font-size: .72rem;
    font-weight: 600; background: #eef7f1; color: var(--fd-primary-dark);
}
.fdash-shell .fd-lesson-row {
    display: flex; justify-content: space-between; align-items: center; gap: .5rem;
    padding: .55rem 0; border-bottom: 1px solid var(--fd-border); font-size: .88rem;
}
.fdash-shell .fd-lesson-row:last-child { border-bottom: none; }
.fdash-shell .fd-lesson-title { font-weight: 600; color: var(--fd-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.fdash-shell .fd-lesson-meta { color: var(--fd-muted); font-size: .78rem; }
.fdash-shell .fd-status {
    padding: .15rem .55rem; border-radius: 999px; font-size: .72rem; font-weight: 600;
    text-transform: capitalize;
}
.fdash-shell .fd-status.approved { background: #e8f5ee; color: var(--fd-success); }
.fdash-shell .fd-status.pending { background: #fef3c7; color: #92400e; }
.fdash-shell .fd-status.rejected { background: #fde2e2; color: var(--fd-danger); }
.fdash-shell .fd-status.published { background: #eef2ff; color: #4338ca; }
.fdash-shell .fd-qa-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: .75rem;
}
.fdash-shell .fd-qa-tile {
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    gap: .35rem; text-align: center;
    padding: .85rem .5rem; border-radius: 10px; border: 1px solid var(--fd-border);
    background: var(--fd-card); color: var(--fd-text); text-decoration: none;
    transition: transform .15s, box-shadow .15s, border-color .15s;
}
.fdash-shell .fd-qa-tile:hover {
    transform: translateY(-2px); border-color: var(--fd-primary);
    box-shadow: 0 2px 8px rgba(25,135,84,.12); color: var(--fd-primary-dark);
}
.fdash-shell .fd-qa-tile i { font-size: 1.25rem; color: var(--fd-primary); }
.fdash-shell .fd-qa-tile .fd-qa-label { font-size: .78rem; font-weight: 600; }
.fdash-shell details.fd-files-accordion {
    background: var(--fd-card); border: 1px solid var(--fd-border); border-radius: 10px;
    padding: .85rem 1rem;
}
.fdash-shell details.fd-files-accordion summary {
    cursor: pointer; list-style: none; font-weight: 600; color: var(--fd-text);
    display: flex; justify-content: space-between; align-items: center;
}
.fdash-shell details.fd-files-accordion summary::-webkit-details-marker { display: none; }
.fdash-shell details.fd-files-accordion .fd-files-body { margin-top: .85rem; }
.fdash-shell .fd-program-folder-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: .75rem;
    margin-bottom: 1rem;
}
.fdash-shell .fd-program-folder {
    display: block; padding: .85rem; border: 1px solid var(--fd-border); border-radius: 10px;
    background: #f8fafb; text-decoration: none; color: var(--fd-text);
    transition: border-color .15s, transform .15s;
}
.fdash-shell .fd-program-folder:hover { border-color: var(--fd-primary); transform: translateY(-1px); color: var(--fd-primary-dark); }
.fdash-shell .fd-program-folder .fd-folder-name { font-weight: 600; margin: .25rem 0 .15rem; }
.fdash-shell .fd-program-folder .fd-folder-meta { color: var(--fd-muted); font-size: .78rem; }
.fdash-shell .fd-recent-file {
    display: flex; justify-content: space-between; align-items: center;
    padding: .5rem .6rem; border: 1px solid var(--fd-border); border-radius: 8px; margin-bottom: .4rem;
    background: #fff;
}
.fdash-shell .fd-recent-file .fd-rf-name { font-weight: 600; font-size: .88rem; color: var(--fd-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.fdash-shell .fd-recent-file .fd-rf-meta { color: var(--fd-muted); font-size: .75rem; }
.fdash-shell .fd-leaderboard {
    background: var(--fd-card);
    border-radius: 10px;
    border: 1px solid var(--fd-border);
    padding: 1rem;
}
.fdash-shell .fd-leaderboard-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.6rem 0;
    border-bottom: 1px solid var(--fd-border);
}
.fdash-shell .fd-leaderboard-item:last-child { border-bottom: none; }
.fdash-shell .fd-rank {
    font-weight: 700;
    font-size: 1rem;
    width: 2rem;
    color: var(--fd-primary);
}
.fdash-shell .fd-leaderboard-info { flex: 1; }
.fdash-shell .fd-leaderboard-name { font-weight: 600; color: var(--fd-text); font-size: .9rem; }
.fdash-shell .fd-leaderboard-details { font-size: 0.7rem; color: var(--fd-muted); }
.fdash-shell .fd-score-badge {
    background: #fef3c7;
    color: #92400e;
    padding: 0.15rem 0.5rem;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 600;
}
.fdash-shell .fd-rank-icon.gold { color: #fbbf24; }
.fdash-shell .fd-rank-icon.silver { color: #9ca3af; }
.fdash-shell .fd-rank-icon.bronze { color: #d97706; }
.fdash-shell .fd-activity-timeline { margin-top: 0.5rem; max-height: 350px; overflow-y: auto; }
.fdash-shell .fd-activity-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.6rem 0;
    border-bottom: 1px solid var(--fd-border);
}
.fdash-shell .fd-activity-item:last-child { border-bottom: none; }
.fdash-shell .fd-activity-icon {
    width: 2rem;
    height: 2rem;
    background: #eef7f1;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--fd-primary);
    font-size: 0.85rem;
}
.fdash-shell .fd-activity-content { flex: 1; min-width: 0; }
.fdash-shell .fd-activity-action { font-weight: 600; color: var(--fd-text); font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.fdash-shell .fd-activity-time { font-size: 0.7rem; color: var(--fd-muted); white-space: nowrap; }
@media (max-width: 768px) {
    .fdash-shell .fd-hero { flex-direction: column; align-items: flex-start; padding: 1rem; }
    .fdash-shell .fd-ay-wrap { width: 100%; }
    .two-column-grid { grid-template-columns: 1fr; gap: 1rem; }
    .fdash-shell .fd-activity-action { white-space: normal; }
}
</style>
@endsection

@section('content')
<div class="content-wrapper fdash-shell">
    <header class="fd-hero">
        <div>
            <h1>Welcome, {{ $user_name ?? 'Faculty' }}</h1>
            <p class="fd-hero-sub">{{ $user_department ?: 'Faculty' }}@if(!empty($school_name)) · {{ $school_name }} @endif</p>
            <p class="fd-today-line"><i class="bi bi-calendar-day"></i> {{ $today_name ?? date('l') }}, {{ $today_date ?? date('F j, Y') }}</p>
        </div>
        <div class="fd-ay-wrap">
            <i class="bi bi-calendar3"></i>
            <span>
                @if(isset($current_academic_year) && $current_academic_year)
                    Academic Year: <strong>{{ $current_academic_year['academic_year'] }}</strong>
                @else
                    No academic year set
                @endif
            </span>
        </div>
    </header>

    @if(session('success_message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ session('success_message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error_message'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error_message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Today's Classes --}}
    <section class="fd-section">
        <h2 class="fd-section-title">
            <i class="bi bi-calendar-event"></i> Today's Classes
            @if(isset($today_classes) && count($today_classes) > 0)
                <span class="badge-count">{{ count($today_classes) }}</span>
            @endif
        </h2>
        @if(isset($today_classes) && count($today_classes) > 0)
            <div class="fd-today-grid">
                @foreach($today_classes as $tc)
                    @php
                        $start = $tc['start_time'] ?? '';
                        $end = $tc['end_time'] ?? '';
                        $startFmt = $start ? date('g:i A', strtotime($start)) : '';
                        $endFmt = $end ? date('g:i A', strtotime($end)) : '';
                    @endphp
                    <div class="fd-today-card {{ !empty($tc['is_now']) ? 'is-now' : '' }}"
                         data-start="{{ $start }}" data-end="{{ $end }}">
                        <div class="fd-time">
                            <i class="bi bi-clock"></i> {{ $startFmt }}@if($endFmt) – {{ $endFmt }}@endif
                            @if(!empty($tc['is_now']))
                                <span class="fd-live-chip">Now</span>
                            @endif
                        </div>
                        <div class="fd-subj">{{ $tc['subject'] ?? 'Class' }}</div>
                        <div class="fd-meta">
                            <i class="bi bi-people"></i> {{ $tc['section'] ?? 'N/A' }}
                            @if(!empty($tc['grade_level']))
                                · Grade {{ $tc['grade_level'] }}
                            @endif
                        </div>
                        <div class="fd-meta">
                            <i class="bi bi-door-open"></i> {{ $tc['room'] ?: 'Room TBA' }}
                            · <i class="bi bi-person-lines-fill"></i> {{ (int) ($tc['student_count'] ?? 0) }} students
                        </div>
                        <a href="{{ route('faculty.manage-class') }}?schedule_id={{ (int) $tc['schedule_id'] }}" class="btn btn-sm btn-outline-success fd-open-btn">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Open class
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            <div class="fd-empty">
                <i class="bi bi-cup-hot" style="font-size: 1.2rem;"></i>
                No classes scheduled for {{ $today_name ?? 'today' }}.
            </div>
        @endif
    </section>

    {{-- Stats Cards --}}
    <section class="fd-section">
        <div class="fd-stats-grid">
            <div class="fd-stat-card">
                <div class="fd-stat-icon"><i class="bi bi-collection"></i></div>
                <div>
                    <div class="fd-stat-label">My Classes</div>
                    <div class="fd-stat-value">{{ isset($dashboard_stats['classes']) ? (int) $dashboard_stats['classes'] : 0 }}</div>
                </div>
            </div>
            <div class="fd-stat-card">
                <div class="fd-stat-icon"><i class="bi bi-people-fill"></i></div>
                <div>
                    <div class="fd-stat-label">Students Taught</div>
                    <div class="fd-stat-value">{{ isset($dashboard_stats['students']) ? (int) $dashboard_stats['students'] : 0 }}</div>
                </div>
            </div>
            <div class="fd-stat-card">
                <div class="fd-stat-icon warn"><i class="bi bi-hourglass-split"></i></div>
                <div>
                    <div class="fd-stat-label">Lessons Pending</div>
                    <div class="fd-stat-value">{{ isset($dashboard_stats['lessons_pending']) ? (int) $dashboard_stats['lessons_pending'] : 0 }}</div>
                </div>
            </div>
            <div class="fd-stat-card">
                <div class="fd-stat-icon accent"><i class="bi bi-robot"></i></div>
                <div>
                    <div class="fd-stat-label">AI Queue</div>
                    <div class="fd-stat-value">{{ isset($dashboard_stats['ai_pending']) ? (int) $dashboard_stats['ai_pending'] : 0 }}</div>
                </div>
            </div>
            <div class="fd-stat-card">
                <div class="fd-stat-icon danger"><i class="bi bi-inbox-fill"></i></div>
                <div>
                    <div class="fd-stat-label">To Grade</div>
                    <div class="fd-stat-value">{{ isset($dashboard_stats['submissions_pending']) ? (int) $dashboard_stats['submissions_pending'] : 0 }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- Quick Actions --}}
    <section class="fd-section">
        <h2 class="fd-section-title"><i class="bi bi-lightning-charge"></i> Quick Actions</h2>
        <div class="fd-qa-grid">
            @php $ayId = isset($current_academic_year) && $current_academic_year ? $current_academic_year['id'] : ''; @endphp
            <a href="{{ route('faculty.upload') }}{{ $ayId ? '?ay_id=' . $ayId : '' }}" class="fd-qa-tile">
                <i class="bi bi-upload"></i><span class="fd-qa-label">Upload Lesson</span>
            </a>
            <a href="{{ route('faculty.manage-class') }}" class="fd-qa-tile">
                <i class="bi bi-people"></i><span class="fd-qa-label">Manage Class</span>
            </a>
            <a href="{{ route('faculty.my-schedule') }}" class="fd-qa-tile">
                <i class="bi bi-calendar-week"></i><span class="fd-qa-label">My Schedule</span>
            </a>
            <a href="{{ route('faculty.submissions') }}" class="fd-qa-tile">
                <i class="bi bi-inbox"></i><span class="fd-qa-label">Submissions</span>
            </a>
            <a href="{{ route('faculty.ai-tutor') }}" class="fd-qa-tile">
                <i class="bi bi-robot"></i><span class="fd-qa-label">AI Tutor</span>
            </a>
            <a href="{{ route('faculty.content') }}" class="fd-qa-tile">
                <i class="bi bi-journal-bookmark-fill"></i><span class="fd-qa-label">Content</span>
            </a>
            <a href="{{ route('faculty.my-files', $ayId ? ['ay_id' => $ayId] : []) }}" class="fd-qa-tile">
                <i class="bi bi-file-text"></i><span class="fd-qa-label">My Files</span>
            </a>
        </div>
    </section>

    {{-- Two Column Grid: Recent Lessons & Leaderboard / Recent Activity --}}
    <section class="fd-section" style="display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 1rem;">
        {{-- Recent Lessons Column --}}
        <div class="fd-card">
            <h2 class="fd-section-title" style="margin-top: 0;">
                <i class="bi bi-journal-check"></i> Recent Lessons
            </h2>
            @if(isset($recent_lesson_activity) && count($recent_lesson_activity) > 0)
                @foreach($recent_lesson_activity as $la)
                    <div class="fd-lesson-row">
                        <div style="flex: 1; min-width: 0;">
                            <div class="fd-lesson-title" style="max-width: 200px;">{{ $la['title'] ?? 'Untitled lesson' }}</div>
                            <div class="fd-lesson-meta">
                                {{ $la['course_code'] ?? '—' }}
                                @if(!empty($la['created_at']))
                                    · {{ \Carbon\Carbon::parse($la['created_at'])->diffForHumans() }}
                                @endif
                            </div>
                        </div>
                        <span class="fd-status {{ strtolower($la['approval_status'] ?? 'published') }}">
                            {{ ucfirst($la['approval_status'] ?? 'Published') }}
                        </span>
                    </div>
                @endforeach
            @else
                <div class="fd-empty" style="padding: .75rem;">
                    No lessons yet. Upload your first lesson to get started.
                </div>
            @endif
        </div>

        {{-- Right Column --}}
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            {{-- Leaderboard --}}
            <div class="fd-leaderboard">
                <h3 class="fd-section-title" style="margin-top: 0; margin-bottom: 0.5rem;">
                    <i class="bi bi-trophy-fill"></i> Top 5 Students
                </h3>
                @if(isset($top_students) && count($top_students) > 0)
                    @foreach($top_students as $index => $student)
                        <div class="fd-leaderboard-item">
                            <div class="fd-rank">
                                @if($index == 0)
                                    <i class="bi bi-crown-fill fd-rank-icon gold"></i>
                                @elseif($index == 1)
                                    <i class="bi bi-award-fill fd-rank-icon silver"></i>
                                @elseif($index == 2)
                                    <i class="bi bi-award-fill fd-rank-icon bronze"></i>
                                @else
                                    #{{ $index + 1 }}
                                @endif
                            </div>
                            <div class="fd-leaderboard-info">
                                <div class="fd-leaderboard-name">{{ $student['name'] ?? 'Student' }}</div>
                                <div class="fd-leaderboard-details">{{ $student['section'] ?? '' }} {{ $student['grade_level'] ?? '' }}</div>
                            </div>
                            <div class="fd-score-badge">
                                {{ number_format($student['average_score'] ?? 0, 1) }} pts
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="fd-empty" style="padding: 0.75rem; margin: 0;">
                        No student rankings available yet.
                    </div>
                @endif
            </div>

            {{-- Recent Activity --}}
            <div class="fd-card">
                <h3 class="fd-section-title" style="margin-top: 0; margin-bottom: 0.5rem;">
                    <i class="bi bi-clock-history"></i> Recent Activity
                </h3>
                @if(isset($recent_activities) && count($recent_activities) > 0)
                    <div class="fd-activity-timeline">
                        @foreach($recent_activities as $activity)
                            <div class="fd-activity-item">
                                <div class="fd-activity-icon">
                                    <i class="bi {{ $activity['icon'] ?? 'bi-bell' }}"></i>
                                </div>
                                <div class="fd-activity-content">
                                    <div class="fd-activity-action">{{ $activity['action'] ?? 'Activity' }}</div>
                                </div>
                                <div class="fd-activity-time">
                                    {{ isset($activity['created_at']) ? \Carbon\Carbon::parse($activity['created_at'])->diffForHumans() : '' }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="fd-empty" style="padding: .75rem;">
                        No recent activities.
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Files Accordion --}}
    <section class="fd-section">
        <details class="fd-files-accordion">
            <summary>
                <span><i class="bi bi-folder-fill me-2"></i>Program Folders &amp; Recent Files</span>
                <i class="bi bi-chevron-down"></i>
            </summary>
            <div class="fd-files-body">
                @if(isset($faculty_programs) && count($faculty_programs) > 0)
                    <div class="fd-program-folder-grid">
                        @foreach($faculty_programs as $program)
                            <a class="fd-program-folder" href="{{ url('files/browse.php') }}?program_id={{ $program['id'] }}">
                                <i class="bi bi-folder-fill" style="color: var(--fd-primary);"></i>
                                <div class="fd-folder-name">{{ $program['program_name'] }}</div>
                                <div class="fd-folder-meta">
                                    {{ (int) ($program['total_files'] ?? 0) }} files
                                </div>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="fd-empty" style="margin-bottom: 1rem;">No programs available yet.</div>
                @endif

                <h3 style="font-size: .95rem; margin-bottom: .5rem;">My Recent Files</h3>
                @if(isset($recent_files) && count($recent_files) > 0)
                    @foreach($recent_files as $file)
                        <div class="fd-recent-file">
                            <div style="min-width: 0; display: flex; align-items: center; gap: .5rem; flex: 1;">
                                <i class="bi bi-file-text" style="color: var(--fd-primary);"></i>
                                <div style="min-width: 0;">
                                    <div class="fd-rf-name" style="max-width: 180px;">{{ $file['file_name'] ?? 'Untitled' }}</div>
                                    <div class="fd-rf-meta">
                                        @if(!empty($file['program_name'])) {{ $file['program_name'] }} · @endif
                                        {{ isset($file['uploaded_at']) ? \Carbon\Carbon::parse($file['uploaded_at'])->diffForHumans() : '' }}
                                    </div>
                                </div>
                            </div>
                            <span class="badge bg-secondary">{{ strtoupper(pathinfo((string) ($file['file_name'] ?? ''), PATHINFO_EXTENSION)) }}</span>
                        </div>
                    @endforeach
                @else
                    <div class="fd-empty" style="padding: .75rem;">You haven't uploaded any files yet.</div>
                @endif
            </div>
        </details>
    </section>
</div>
@endsection

@section('modals')
    @if(isset($require_password_change) && $require_password_change)
    <div class="modal fade" id="firstChangeModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Change Your Password</h5>
          </div>
          <div class="modal-body">
            <p class="text-muted">For security, please change your password now.</p>
            <div class="mb-3">
              <label class="form-label">New Password</label>
              <input type="password" id="fp_new" class="form-control">
            </div>
            <div class="mb-3">
              <label class="form-label">Confirm Password</label>
              <input type="password" id="fp_confirm" class="form-control">
            </div>
            <div id="fp_error" class="text-danger small"></div>
          </div>
          <div class="modal-footer">
            <button id="fp_submit" class="btn btn-primary">Change Password</button>
          </div>
        </div>
      </div>
    </div>
    @endif

    <div class="modal fade" id="createFolderModal" tabindex="-1" aria-labelledby="createFolderModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createFolderModalLabel">
                        <i class="bi bi-folder-plus me-2"></i>Create New Folder
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('faculty.user-dashboard') }}">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="program_id" class="form-label">Select Program</label>
                            <select class="form-select" id="program_id" name="program_id" required>
                                <option value="">Choose a program...</option>
                                @if(isset($programs) && count($programs) > 0)
                                    @foreach($programs as $program)
                                        <option value="{{ $program['id'] }}">{{ $program['program_name'] }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="folder_name" class="form-label">Folder Name</label>
                            <input type="text" class="form-control" id="folder_name" name="folder_name" required maxlength="100" placeholder="Enter folder name...">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_folder" value="1" class="btn btn-success">
                            <i class="bi bi-folder-plus me-1"></i>Create Folder
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        @if(isset($require_password_change) && $require_password_change)
        var firstModal = new bootstrap.Modal(document.getElementById('firstChangeModal'));
        firstModal.show();
        document.getElementById('fp_submit').addEventListener('click', function() {
            var newPass = document.getElementById('fp_new').value;
            var confirmPass = document.getElementById('fp_confirm').value;
            var err = document.getElementById('fp_error');
            err.textContent = '';
            if (newPass.length < 8) { err.textContent = 'Password must be at least 8 characters.'; return; }
            if (newPass !== confirmPass) { err.textContent = 'Passwords do not match.'; return; }
            fetch('{{ route("faculty.first-change-password") }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Content-Type': 'application/json' },
                body: JSON.stringify({ new_password: newPass })
            })
            .then(resp => resp.json())
            .then(data => {
                if (data.success) { location.reload(); }
                else { err.textContent = data.message || 'Failed to change password.'; }
            }).catch(() => { err.textContent = 'Request failed.'; });
        });
        @endif
        
        // Auto-refresh "Now" chip every 60 seconds
        var cards = document.querySelectorAll('.fd-today-card');
        if (cards.length) {
            function updateNowChips() {
                var now = new Date();
                var current = now.toTimeString().slice(0, 8);
                cards.forEach(function(card) {
                    var start = card.getAttribute('data-start');
                    var end = card.getAttribute('data-end');
                    if (start && end) {
                        var isNow = (start <= current && current < end);
                        card.classList.toggle('is-now', isNow);
                        var chip = card.querySelector('.fd-live-chip');
                        if (isNow && !chip) {
                            var span = document.createElement('span');
                            span.className = 'fd-live-chip';
                            span.textContent = 'Now';
                            var timeDiv = card.querySelector('.fd-time');
                            if (timeDiv) timeDiv.appendChild(span);
                        } else if (!isNow && chip) {
                            chip.remove();
                        }
                    }
                });
            }
            updateNowChips();
            setInterval(updateNowChips, 60000);
        }
    });
</script>
<script src="{{ asset('js/user-dashboard.js') }}"></script>
@endsection