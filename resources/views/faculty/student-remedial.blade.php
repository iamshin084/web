@php
    $active_nav = 'remedial';
    $show_create_folder = true;

    /**
     * Inline DepEd 4-tier helper for the student-facing view.
     * (Mirrors learnova_ph_proficiency_tier() in proficiency_runtime.php)
     */
    function remedial_ph_tier(float $score): array {
        if ($score >= 85) {
            return ['label' => 'Proficient',             'css' => 'tier-proficient',  'hex' => '#28a745'];
        } elseif ($score >= 75) {
            return ['label' => 'Approaching Proficiency','css' => 'tier-approaching', 'hex' => '#17a2b8'];
        } elseif ($score >= 55) {
            return ['label' => 'Developing',             'css' => 'tier-developing',  'hex' => '#ffc107'];
        } else {
            return ['label' => 'Beginning',              'css' => 'tier-beginning',   'hex' => '#dc3545'];
        }
    }
@endphp
@extends('layouts.faculty')

@section('title', 'Student Remedial Portal')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/student-remedial.css') }}">
<style>
    /* ── DepEd Tier Badges (student-facing) ─────────────────────────────────── */
    .tier-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 10px;
        font-size: .68rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .tier-beginning   { background: #dc3545; color: #fff; }
    .tier-developing  { background: #ffc107; color: #212529; }
    .tier-approaching { background: #17a2b8; color: #fff; }
    .tier-proficient  { background: #28a745; color: #fff; }

    /* ── MPL Gap Note ───────────────────────────────────────────────────────── */
    .mpl-note {
        font-size: .7rem;
        color: #6c757d;
        margin-top: 3px;
    }
    .mpl-note .mpl-highlight {
        font-weight: 700;
        color: #3F7D58;
    }
</style>
@endsection

@section('content')
<div class="content-wrapper">

    {{-- ── Faculty Preview Banner ───────────────────────────────────────────── --}}
    <div class="preview-banner">
        <i class="bi bi-eye-fill fs-5"></i>
        <span>Faculty Preview — Viewing remedial portal for: <strong>{{ $student_name }}</strong></span>
        <a href="javascript:history.back()" class="btn btn-sm btn-secondary ms-auto">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>

    {{-- ── Page Header ──────────────────────────────────────────────────────── --}}
    <div class="page-header">
        <h2><i class="bi bi-journal-bookmark me-2" style="color:var(--primary)"></i>My Remedial Portal</h2>
        <p>AI-powered reviewers and remedial quizzes personalised to your learning needs</p>
    </div>

    {{-- ── Proficiency Overview ─────────────────────────────────────────────── --}}
    @if (!empty($proficiency_data))
        <div class="card-reviewer mb-4">
            <div class="p-3 border-bottom">
                <div class="section-title mb-0">
                    <i class="bi bi-bar-chart-line text-success"></i>
                    Proficiency Overview
                    <span class="ms-2" style="font-size:.68rem; color:#6c757d; font-weight:400;">
                        DepEd 4-Tier Scale · Minimum Proficiency Level = 75%
                    </span>
                </div>
            </div>
            <div class="p-3">
                @foreach ($proficiency_data as $subj => $levels)
                    @php
                        $lots_score = isset($levels['LOTS']) ? (float) $levels['LOTS']['proficiency_score'] : 0;
                        $hots_score = isset($levels['HOTS']) ? (float) $levels['HOTS']['proficiency_score'] : 0;
                        $lots_tier  = remedial_ph_tier($lots_score);
                        $hots_tier  = remedial_ph_tier($hots_score);
                        $lots_gap   = max(0, 75 - $lots_score);
                        $hots_gap   = max(0, 75 - $hots_score);
                    @endphp
                    <div class="mb-4">
                        <div class="fw-semibold small mb-2">{{ $subj }}</div>
                        <div class="row g-2">

                            {{-- LOTS --}}
                            <div class="col-6">
                                <div class="d-flex justify-content-between align-items-center small mb-1">
                                    <span class="text-muted">LOTS (Recall &amp; Understanding)</span>
                                    <strong style="color:var(--lots-color)">{{ number_format($lots_score, 1) }}%</strong>
                                </div>
                                <div class="proficiency-bar-wrap">
                                    <div class="proficiency-fill-lots" style="width:{{ min($lots_score, 100) }}%"></div>
                                </div>
                                <div class="d-flex align-items-center gap-1 mt-1">
                                    <span class="tier-badge {{ $lots_tier['css'] }}">{{ $lots_tier['label'] }}</span>
                                    @if ($lots_gap > 0)
                                        <span class="mpl-note">
                                            <span class="mpl-highlight">{{ round($lots_gap, 1) }}%</span> below MPL
                                        </span>
                                    @else
                                        <span class="mpl-note" style="color:#28a745;">
                                            <i class="bi bi-check-circle me-1"></i>At or above MPL
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- HOTS --}}
                            <div class="col-6">
                                <div class="d-flex justify-content-between align-items-center small mb-1">
                                    <span class="text-muted">HOTS (Application &amp; Analysis)</span>
                                    <strong style="color:var(--hots-color)">{{ number_format($hots_score, 1) }}%</strong>
                                </div>
                                <div class="proficiency-bar-wrap">
                                    <div class="proficiency-fill-hots" style="width:{{ min($hots_score, 100) }}%"></div>
                                </div>
                                <div class="d-flex align-items-center gap-1 mt-1">
                                    <span class="tier-badge {{ $hots_tier['css'] }}">{{ $hots_tier['label'] }}</span>
                                    @if ($hots_gap > 0)
                                        <span class="mpl-note">
                                            <span class="mpl-highlight">{{ round($hots_gap, 1) }}%</span> below MPL
                                        </span>
                                    @else
                                        <span class="mpl-note" style="color:#28a745;">
                                            <i class="bi bi-check-circle me-1"></i>At or above MPL
                                        </span>
                                    @endif
                                </div>
                            </div>

                        </div>
                    </div>
                @endforeach

                {{-- DepEd Scale Key --}}
                <div class="border-top pt-2 mt-1">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <span style="font-size:.68rem; color:#6c757d;">Scale:</span>
                        <span class="tier-badge tier-beginning"   style="font-size:.65rem;">Beginning 0–54%</span>
                        <span class="tier-badge tier-developing"  style="font-size:.65rem;">Developing 55–74%</span>
                        <span class="tier-badge tier-approaching" style="font-size:.65rem;">Approaching 75–84%</span>
                        <span class="tier-badge tier-proficient"  style="font-size:.65rem;">Proficient 85–100%</span>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ── AI Reviewers ─────────────────────────────────────────────────────── --}}
    <div class="section-title mt-2"><i class="bi bi-robot text-success"></i> AI Reviewers</div>

    @if (empty($reviewers))
        <div class="card-reviewer">
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <h6>No reviewers yet</h6>
                <p class="small">
                    Your teacher will generate personalised AI reviewers based on your
                    proficiency tier once quiz results are available.
                </p>
            </div>
        </div>
    @else
        @foreach ($reviewers as $idx => $rev)
            @php
                $focus       = $rev['weakness_focus'] ?? 'BOTH';
                $icon_class  = $focus === 'LOTS' ? 'icon-lots'  : ($focus === 'HOTS' ? 'icon-hots'  : 'icon-both');
                $badge_class = $focus === 'LOTS' ? 'badge-lots' : ($focus === 'HOTS' ? 'badge-hots' : 'badge-both');
                $icon        = $focus === 'LOTS' ? 'bi-book'    : ($focus === 'HOTS' ? 'bi-stars'   : 'bi-robot');
                $content_raw = $rev['generated_content'] ? json_decode($rev['generated_content'], true) : [];
                $final_content = !empty($rev['faculty_modified_content'])
                    ? $rev['faculty_modified_content']
                    : (isset($content_raw['reviewer']) ? $content_raw['reviewer'] : '');
                $title = !empty($rev['reviewer_title'])
                    ? $rev['reviewer_title']
                    : (($rev['course_code'] ?? '') . ' – ' . ($rev['course_name'] ?? 'Reviewer'));

                // Find linked remedial
                $linked_remedial = null;
                foreach ($remedials as $rem) {
                    if (($rem['schedule_id'] ?? null) == ($rev['schedule_id'] ?? null)) {
                        $linked_remedial = $rem;
                        break;
                    }
                }
            @endphp
            <div class="card-reviewer">
                <div class="reviewer-header" onclick="toggleReviewer({{ $idx }})">
                    <div class="reviewer-icon {{ $icon_class }}">
                        <i class="bi {{ $icon }}"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold">{{ $title }}</div>
                        <div class="d-flex gap-2 flex-wrap mt-1">
                            <span class="{{ $badge_class }} small">{{ $focus }} Focus</span>
                            @if (!empty($rev['course_code']))
                                <span class="text-muted small">{{ $rev['course_code'] }} {{ $rev['section'] ?? '' }}</span>
                            @endif
                            @if ($rev['lots_score'] || $rev['hots_score'])
                                <span class="text-muted small">
                                    LOTS {{ number_format((float)$rev['lots_score'], 1) }}%&nbsp;|&nbsp;
                                    HOTS {{ number_format((float)$rev['hots_score'], 1) }}%
                                </span>
                            @endif
                            <span class="text-muted small ms-auto">
                                <i class="bi bi-clock me-1"></i>
                                {{ !empty($rev['reviewed_at']) ? \Carbon\Carbon::parse($rev['reviewed_at'])->format('M d, Y') : '' }}
                            </span>
                        </div>
                    </div>
                    <i class="bi bi-chevron-down text-muted" id="chevron-{{ $idx }}"></i>
                </div>
                <div class="reviewer-body" id="reviewer-body-{{ $idx }}">
                    @if (!empty($final_content))
                        <div class="reviewer-content">{{ $final_content }}</div>
                    @else
                        <p class="text-muted small">Content not available.</p>
                    @endif
                    <div class="mt-3 d-flex gap-2 flex-wrap">
                        <button class="btn btn-sm btn-outline-secondary" onclick="markRead({{ $rev['id'] }}, this)">
                            <i class="bi bi-check2 me-1"></i> Mark as Read
                        </button>
                        @if ($linked_remedial)
                            <button class="btn btn-sm btn-success"
                                    onclick="openRemedialQuiz({{ $linked_remedial['id'] }})">
                                <i class="bi bi-pencil-square me-1"></i> Take Remedial Quiz
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    {{-- ── Pending Remedial Quizzes ─────────────────────────────────────────── --}}
    @if (!empty($remedials))
        <div class="section-title mt-4"><i class="bi bi-pencil-square text-warning"></i> Pending Remedial Quizzes</div>
        @foreach ($remedials as $rem)
            @php
                $focus       = $rem['cognitive_focus'] ?? 'BOTH';
                $badge_class = $focus === 'LOTS' ? 'badge-lots' : ($focus === 'HOTS' ? 'badge-hots' : 'badge-both');
            @endphp
            <div class="card-reviewer">
                <div class="reviewer-header d-flex align-items-center gap-3" style="cursor:default;">
                    <div class="reviewer-icon icon-{{ strtolower($focus) }}">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold">{{ $rem['title'] ?? '' }}</div>
                        <div class="d-flex gap-2 flex-wrap mt-1">
                            <span class="{{ $badge_class }} small">{{ $focus }}</span>
                            @if (!empty($rem['course_code']))
                                <span class="text-muted small">{{ $rem['course_code'] }}</span>
                            @endif
                            @if (!empty($rem['due_date']))
                                <span class="text-muted small">
                                    <i class="bi bi-calendar3 me-1"></i>Due: {{ \Carbon\Carbon::parse($rem['due_date'])->format('M d, Y') }}
                                </span>
                            @endif
                        </div>
                    </div>
                    <button class="btn btn-success btn-sm" onclick="openRemedialQuiz({{ $rem['id'] }})">
                        <i class="bi bi-play-fill me-1"></i> Start Quiz
                    </button>
                </div>
            </div>
        @endforeach
    @endif

    {{-- ── Improvement History ───────────────────────────────────────────────── --}}
    @if (!empty($completed_attempts))
        <div class="section-title mt-4"><i class="bi bi-graph-up-arrow text-info"></i> Improvement History</div>
        @foreach ($completed_attempts as $att)
            @php
                $delta       = (float) ($att['proficiency_improvement'] ?? 0);
                $delta_class = $delta >= 20 ? 'delta-up' : ($delta >= 0 ? 'delta-flat' : 'delta-down');
                $delta_icon  = $delta >= 20 ? 'bi-arrow-up-circle-fill' : ($delta >= 0 ? 'bi-dash-circle-fill' : 'bi-arrow-down-circle-fill');
            @endphp
            <div class="delta-card {{ $delta_class }} mb-2 d-flex align-items-center gap-3">
                <i class="bi {{ $delta_icon }} fs-4"></i>
                <div class="flex-grow-1">
                    <div class="fw-semibold small">{{ $att['quiz_title'] ?? '' }}</div>
                    <div class="small opacity-75">
                        {{ !empty($att['completed_at']) ? \Carbon\Carbon::parse($att['completed_at'])->format('M d, Y') : '' }}
                    </div>
                </div>
                <div class="text-end">
                    <div class="fw-bold">{{ number_format((float)$att['score'], 1) }}%</div>
                    <div class="small">{{ $delta >= 0 ? '+' : '' }}{{ number_format($delta, 1) }}% improvement</div>
                </div>
                @if ($delta >= 20)
                    <span class="badge bg-success ms-2">Module Unlocked!</span>
                @endif
            </div>
        @endforeach
    @endif

</div>
@endsection

@section('modals')
{{-- ── Remedial Quiz Modal ───────────────────────────────────────────────────── --}}
<div class="modal fade" id="remedialQuizModal" tabindex="-1"
     data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quizModalTitle">
                    <i class="bi bi-pencil-square me-2"></i>Remedial Quiz
                </h5>
                <div id="quizTimer" class="ms-auto me-3 fw-bold"></div>
            </div>
            <div class="modal-body" id="quizModalBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-success"></div>
                    <p class="mt-2 text-muted">Loading quiz…</p>
                </div>
            </div>
            <div class="modal-footer" id="quizModalFooter" style="display:none;">
                <button type="button" class="btn btn-success" id="submitQuizBtn">
                    <i class="bi bi-check2-circle me-1"></i> Submit Quiz
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    window.STUDENT_DB_ID       = {{ (int)$student_db_id }};
    window.REMEDIAL_QUIZ_URL   = @json(route('faculty.get-remedial-quiz'));
    window.REMEDIAL_SUBMIT_URL = @json(route('faculty.submit-remedial'));
</script>
<script src="{{ asset('js/student-remedial.js') }}"></script>
@endsection