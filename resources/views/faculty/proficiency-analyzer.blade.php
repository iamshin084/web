@php $active_nav = 'proficiency'; $show_create_folder = true; @endphp
@extends('layouts.faculty')

@section('title', 'Proficiency Analyzer')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/proficiency-analyzer.css') }}">
<style>
    /* ── Philippine 4-Tier Proficiency Styles ─────────────────────────── */
    .tier-badge { display:inline-block; padding:3px 9px; border-radius:12px;
                  font-size:.72rem; font-weight:700; white-space:nowrap; letter-spacing:.02em; }
    .tier-beginning   { background:#dc3545; color:#fff; }
    .tier-developing  { background:#ffc107; color:#212529; }
    .tier-approaching { background:#17a2b8; color:#fff; }
    .tier-proficient  { background:#28a745; color:#fff; }

    /* ── Philippine Context Banner ────────────────────────────────────── */
    .ph-context-banner { background:linear-gradient(135deg,#1a3c2e 0%,#2d6a4f 100%);
                         border-radius:14px; color:#fff; padding:1.2rem 1.5rem; margin-bottom:1.5rem; }
    .ph-context-banner .ph-stat-pill { background:rgba(255,255,255,.15); border-radius:10px;
                                        padding:.55rem 1rem; text-align:center; flex:1; min-width:110px; }
    .ph-context-banner .ph-stat-pill .ph-val { display:block; font-size:1.45rem; font-weight:800;
                                                color:#a8e6c3; line-height:1.1; }
    .ph-context-banner .ph-stat-pill .ph-lbl { display:block; font-size:.68rem;
                                                opacity:.82; line-height:1.3; margin-top:2px; }

    /* ── Tier Distribution Bar ────────────────────────────────────────── */
    .tier-dist-bar { height:26px; border-radius:8px; overflow:hidden; display:flex; background:#f0f0f0; }
    .tier-dist-bar .seg { display:flex; align-items:center; justify-content:center; font-size:.68rem;
                          font-weight:700; overflow:hidden; white-space:nowrap; transition:width .5s ease; min-width:0; }
    .seg-beginning   { background:#dc3545; color:#fff; }
    .seg-developing  { background:#ffc107; color:#212529; }
    .seg-approaching { background:#17a2b8; color:#fff; }
    .seg-proficient  { background:#28a745; color:#fff; }

    /* ── Tier Legend Dots ─────────────────────────────────────────────── */
    .tier-dot { width:11px; height:11px; border-radius:50%; display:inline-block; flex-shrink:0; }
    .dot-beginning   { background:#dc3545; }
    .dot-developing  { background:#ffc107; }
    .dot-approaching { background:#17a2b8; }
    .dot-proficient  { background:#28a745; }

    /* ── Learning Gap Chip ────────────────────────────────────────────── */
    .gap-chip { font-size:.68rem; font-weight:700; padding:2px 7px; border-radius:10px; white-space:nowrap; }
    .gap-chip-none    { background:#d4edda; color:#155724; }
    .gap-chip-low     { background:#d1ecf1; color:#0c5460; }
    .gap-chip-medium  { background:#fff3cd; color:#856404; }
    .gap-chip-critical{ background:#f8d7da; color:#721c24; }

    /* ── Recommendation Cards ─────────────────────────────────────────── */
    .rec-item { border-radius:10px; padding:.9rem 1.1rem; margin-bottom:.75rem; border-left:4px solid transparent; }
    .rec-critical { border-left-color:#dc3545; background:#fff5f5; }
    .rec-high     { border-left-color:#fd7e14; background:#fff8f0; }
    .rec-medium   { border-left-color:#ffc107; background:#fffdf0; }
    .rec-info     { border-left-color:#28a745; background:#f0fff4; }
    .rec-default  { border-left-color:#17a2b8; background:#f0fafe; }

    /* ── National Label ───────────────────────────────────────────────── */
    .national-label { font-size:.68rem; background:rgba(63,125,88,.1); color:#2d6a4f;
                      border:1px solid rgba(63,125,88,.2); border-radius:6px; padding:2px 7px; font-weight:600; }

    /* ── Class Tier Card ──────────────────────────────────────────────── */
    .class-tier-card { border-radius:12px; text-align:center; padding:1rem .75rem; }

    /* ═══════════════════════════════════════════════════════════════════
       GROUP REMEDIATION STYLES
    ═══════════════════════════════════════════════════════════════════ */
    .group-card { border-radius:12px; border:2px solid #e9ecef; padding:1rem 1.25rem;
                  transition:border-color .2s, box-shadow .2s; background:#fff; }
    .group-card:hover { box-shadow:0 4px 16px rgba(63,125,88,.12); }
    .group-card.group-beginning   { border-left:5px solid #dc3545; }
    .group-card.group-developing  { border-left:5px solid #ffc107; }
    .group-card.group-approaching { border-left:5px solid #17a2b8; }

    .group-student-chip { display:inline-flex; align-items:center; gap:4px; background:#f1f3f5;
                          border-radius:20px; padding:3px 10px; font-size:.78rem; margin:2px; }
    .group-student-avatar { width:22px; height:22px; border-radius:50%; background:#3F7D58; color:#fff;
                             font-size:.65rem; font-weight:700; display:inline-flex;
                             align-items:center; justify-content:center; flex-shrink:0; }
    .group-score-pill { display:inline-block; padding:2px 8px; border-radius:8px; font-size:.72rem; font-weight:700; }
    .pill-lots { background:#e3f6fb; color:#0c5460; }
    .pill-hots { background:#fff3cd; color:#856404; }

    /* ── Content Input Tabs ───────────────────────────────────────────── */
    .content-tab-btn { border:2px solid #dee2e6; border-radius:8px; background:#fff; padding:.5rem 1rem;
                       font-size:.85rem; cursor:pointer; transition:all .15s; flex:1; text-align:center; }
    .content-tab-btn.active { border-color:#3F7D58; background:#f0fff4; color:#2d6a4f; font-weight:600; }
    .content-tab-pane { display:none; }
    .content-tab-pane.active { display:block; }

    /* ── Reviewer preview ─────────────────────────────────────────────── */
    #grpReviewerPreview { background:#f8f9fa; border:1px solid #dee2e6; border-radius:8px; padding:1rem;
                          max-height:320px; overflow-y:auto; font-size:.87rem; line-height:1.65; white-space:pre-wrap; }
</style>
@endsection

@section('content')
<div class="content-wrapper">

    {{-- ── Page Header ────────────────────────────────────────────────────── --}}
    <div class="page-header">
        <div>
            <h2><i class="bi bi-graph-up-arrow me-2" style="color:var(--primary,#3F7D58)"></i>Proficiency Analyzer</h2>
            <p>
                Track student performance using the Philippine DepEd 4-tier framework
                <span class="national-label ms-2"><i class="bi bi-mortarboard-fill me-1"></i>DepEd Order No. 8 s. 2015</span>
            </p>
        </div>
    </div>

    {{-- ── Class Selector ─────────────────────────────────────────────────── --}}
    <div class="class-selector">
        <form method="GET" action="{{ route('faculty.proficiency-analyzer') }}" class="row g-3 align-items-end">
            <div class="col-md-8">
                <label class="form-label fw-semibold">Select Class</label>
                <select name="schedule_id" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Select a Class --</option>
                    @foreach ($classes_list as $class)
                        <option value="{{ $class['id'] }}" @selected((int)$schedule_id === (int)$class['id'])>
                            {{ $class['course_code'] }} - {{ $class['course_name'] }} ({{ $class['section'] }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <a href="{{ route('faculty.proficiency-analyzer') }}" class="btn btn-secondary w-100">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </a>
            </div>
        </form>
    </div>

    {{-- ── Flash Messages ──────────────────────────────────────────────────── --}}
    @if (!empty($success_msg))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>{{ $success_msg }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (!empty($error_msg))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ $error_msg }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (!$schedule_id || !$class_info)
    {{-- ── No class selected ──────────────────────────────────────────────── --}}
    <div class="ph-context-banner mb-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-flag-fill" style="font-size:1.1rem;color:#a8e6c3"></i>
            <strong style="font-size:.95rem;">Philippine Senior High School Proficiency Crisis</strong>
            <span class="ms-auto" style="font-size:.68rem;opacity:.7;">{{ $national_benchmarks['source'] ?? '' }}</span>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <div class="ph-stat-pill"><span class="ph-val">0.47%</span><span class="ph-lbl">Grade 12 reaching proficiency (national)</span></div>
            <div class="ph-stat-pill"><span class="ph-val">30.52%</span><span class="ph-lbl">Grade 3 proficiency — start of decline</span></div>
            <div class="ph-stat-pill"><span class="ph-val">5.5 yrs</span><span class="ph-lbl">Average learning gap by age 15</span></div>
            <div class="ph-stat-pill"><span class="ph-val">0.13%</span><span class="ph-lbl">GIDA / Last Mile School Grade 12</span></div>
        </div>
        <p class="mb-0 mt-3" style="font-size:.78rem;opacity:.85;">
            <i class="bi bi-info-circle me-1"></i>Select a class to begin.
            Learnova++ uses the DepEd 4-tier scale: <strong>Beginning → Developing → Approaching Proficiency → Proficient</strong>.
        </p>
    </div>
    <div class="empty-state">
        <i class="bi bi-bar-chart-line display-3 d-block mb-3"></i>
        <h4>No Class Selected</h4>
        <p>Please select a class from the dropdown above to view proficiency analytics.</p>
    </div>

    @else
    {{-- ════════════════════════════════════════════════════════════════════
         CLASS SELECTED — FULL ANALYTICS VIEW
    ════════════════════════════════════════════════════════════════════ --}}

    @php
        $class_proficient_pct = $student_count > 0
            ? round($tier_distribution['Proficient'] / $student_count * 100, 1) : 0;
        $vs_national = $class_proficient_pct - ($national_benchmarks['grade_12_proficient_pct'] ?? 0.47);
    @endphp

    {{-- ── PH Context Banner ──────────────────────────────────────────────── --}}
    <div class="ph-context-banner">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-flag-fill" style="font-size:1rem;color:#a8e6c3"></i>
                <strong style="font-size:.9rem;">Philippine SHS National Benchmark</strong>
            </div>
            <span style="font-size:.68rem;opacity:.7;">{{ $national_benchmarks['source'] ?? '' }}</span>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <div class="ph-stat-pill"><span class="ph-val">{{ $class_proficient_pct }}%</span><span class="ph-lbl">Your class proficiency rate</span></div>
            <div class="ph-stat-pill"><span class="ph-val">0.47%</span><span class="ph-lbl">National Grade 12 average</span></div>
            <div class="ph-stat-pill">
                <span class="ph-val" style="color:{{ $vs_national >= 0 ? '#a8e6c3' : '#ffb3b3' }}">
                    {{ $vs_national >= 0 ? '+' : '' }}{{ round($vs_national,1) }}%
                </span>
                <span class="ph-lbl">vs. national average</span>
            </div>
            <div class="ph-stat-pill">
                <span class="ph-val" style="color:{{ $critical_students > 0 ? '#ffb3b3' : '#a8e6c3' }}">{{ $critical_students }}</span>
                <span class="ph-lbl">Beginning-tier students (critical)</span>
            </div>
        </div>
    </div>

    {{-- ── Stats Cards ─────────────────────────────────────────────────────── --}}
    <div class="row mb-4 g-3">
        <div class="col-md-3">
            <div class="stats-card text-center h-100">
                <i class="bi bi-people-fill card-icon" style="color:#3F7D58"></i>
                <h3>{{ $student_count }}</h3>
                <p class="text-muted mb-1">Total Students</p>
                <small class="text-muted">{{ $class_info['course_code'] }} — {{ $class_info['section'] }}</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card text-center h-100">
                <i class="bi bi-brain card-icon" style="color:#17a2b8"></i>
                <h3 style="color:#17a2b8">{{ number_format($class_lots_avg,1) }}%</h3>
                <p class="text-muted mb-1">Class LOTS Proficiency</p>
                <div class="proficiency-bar mt-1">
                    <div class="proficiency-fill fill-lots" style="width:{{ min($class_lots_avg,100) }}%"></div>
                </div>
                <small class="text-muted">Remembering · Understanding · Applying</small>
                @php $lots_tier_cls = learnova_ph_proficiency_tier($class_lots_avg); @endphp
                <div class="mt-2"><span class="tier-badge tier-{{ $lots_tier_cls['css_key'] }}">{{ $lots_tier_cls['short'] }}</span></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card text-center h-100">
                <i class="bi bi-stars card-icon" style="color:#fd7e14"></i>
                <h3 style="color:#fd7e14">{{ number_format($class_hots_avg,1) }}%</h3>
                <p class="text-muted mb-1">Class HOTS Proficiency</p>
                <div class="proficiency-bar mt-1">
                    <div class="proficiency-fill fill-hots" style="width:{{ min($class_hots_avg,100) }}%"></div>
                </div>
                <small class="text-muted">Analyzing · Evaluating · Creating</small>
                @php $hots_tier_cls = learnova_ph_proficiency_tier($class_hots_avg); @endphp
                <div class="mt-2"><span class="tier-badge tier-{{ $hots_tier_cls['css_key'] }}">{{ $hots_tier_cls['short'] }}</span></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card class-tier-card h-100" style="border:2px solid {{ $class_ph_tier['hex'] ?? '#ccc' }};">
                @if ($class_ph_tier)
                    <i class="bi {{ $class_ph_tier['icon'] }} card-icon" style="color:{{ $class_ph_tier['hex'] }}"></i>
                    <h3 style="color:{{ $class_ph_tier['hex'] }};font-size:1.1rem;font-weight:800;">{{ $class_ph_tier['tier'] }}</h3>
                @else
                    <i class="bi bi-dash-circle card-icon text-muted"></i><h3 class="text-muted">—</h3>
                @endif
                <p class="text-muted mb-1">Overall Class Tier</p>
                <small class="text-muted">{{ number_format($class_overall_avg,1) }}% class average</small>
                <div class="mt-2"><span class="national-label"><i class="bi bi-bar-chart-line me-1"></i>National MPL: 75%</span></div>
            </div>
        </div>
    </div>

    {{-- ── Tier Distribution ───────────────────────────────────────────────── --}}
    @if ($student_count > 0)
    <div class="stats-card mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h5 class="mb-0"><i class="bi bi-bar-chart-steps me-2" style="color:#3F7D58"></i>Class Proficiency Distribution</h5>
                <p class="text-muted small mb-0">DepEd 4-tier breakdown across all {{ $student_count }} enrolled students</p>
            </div>
        </div>
        @php
            $beg_pct = $student_count > 0 ? ($tier_distribution['Beginning']              / $student_count * 100) : 0;
            $dev_pct = $student_count > 0 ? ($tier_distribution['Developing']              / $student_count * 100) : 0;
            $app_pct = $student_count > 0 ? ($tier_distribution['Approaching Proficiency'] / $student_count * 100) : 0;
            $pro_pct = $student_count > 0 ? ($tier_distribution['Proficient']              / $student_count * 100) : 0;
        @endphp
        <div class="tier-dist-bar mb-3">
            @if($beg_pct>0)<div class="seg seg-beginning"  style="width:{{ $beg_pct }}%">{{ $beg_pct>=8?round($beg_pct).'%':'' }}</div>@endif
            @if($dev_pct>0)<div class="seg seg-developing"  style="width:{{ $dev_pct }}%">{{ $dev_pct>=8?round($dev_pct).'%':'' }}</div>@endif
            @if($app_pct>0)<div class="seg seg-approaching" style="width:{{ $app_pct }}%">{{ $app_pct>=8?round($app_pct).'%':'' }}</div>@endif
            @if($pro_pct>0)<div class="seg seg-proficient"  style="width:{{ $pro_pct }}%">{{ $pro_pct>=8?round($pro_pct).'%':'' }}</div>@endif
            @if($beg_pct+$dev_pct+$app_pct+$pro_pct==0)
                <div class="seg" style="width:100%;background:#e9ecef;color:#6c757d;font-size:.72rem;">No quiz data yet</div>
            @endif
        </div>
        <div class="row g-2">
            <div class="col-6 col-md-3"><div class="d-flex align-items-center gap-2"><span class="tier-dot dot-beginning"></span><div><div class="fw-semibold small">Beginning</div><div class="text-muted" style="font-size:.72rem;">{{ $tier_distribution['Beginning'] }} students · 0–54%</div></div></div></div>
            <div class="col-6 col-md-3"><div class="d-flex align-items-center gap-2"><span class="tier-dot dot-developing"></span><div><div class="fw-semibold small">Developing</div><div class="text-muted" style="font-size:.72rem;">{{ $tier_distribution['Developing'] }} students · 55–74%</div></div></div></div>
            <div class="col-6 col-md-3"><div class="d-flex align-items-center gap-2"><span class="tier-dot dot-approaching"></span><div><div class="fw-semibold small">Approaching</div><div class="text-muted" style="font-size:.72rem;">{{ $tier_distribution['Approaching Proficiency'] }} students · 75–84%</div></div></div></div>
            <div class="col-6 col-md-3"><div class="d-flex align-items-center gap-2"><span class="tier-dot dot-proficient"></span><div><div class="fw-semibold small">Proficient</div><div class="text-muted" style="font-size:.72rem;">{{ $tier_distribution['Proficient'] }} students · 85–100%</div></div></div></div>
        </div>
    </div>
    @endif

    {{-- ── AI Recommendations ──────────────────────────────────────────────── --}}
    @if (!empty($recommendations))
    <div class="stats-card mb-4">
        <h5 class="mb-3"><i class="bi bi-robot me-2"></i>AI-Powered Recommendations <span class="national-label ms-2">Philippine SHS Context</span></h5>
        @foreach ($recommendations as $rec)
            @php
                $rec_css = match($rec['priority']??'default'){
                    'critical'=>'rec-critical','high'=>'rec-high','medium'=>'rec-medium','info'=>'rec-info',default=>'rec-default'};
                $rec_col = match($rec['priority']??'default'){
                    'critical'=>'#dc3545','high'=>'#fd7e14','medium'=>'#ffc107','info'=>'#28a745',default=>'#17a2b8'};
            @endphp
            <div class="rec-item {{ $rec_css }}">
                <div class="d-flex align-items-start gap-2 mb-1">
                    <i class="bi {{ $rec['icon']??'bi-info-circle-fill' }} mt-1 flex-shrink-0" style="color:{{ $rec_col }};font-size:1rem;"></i>
                    <strong style="font-size:.9rem;">{{ $rec['message'] }}</strong>
                </div>
                <p class="mb-2 small ms-4 opacity-90" style="color:#333;">{{ $rec['action'] }}</p>
                @if ($rec['type']==='individual' && !empty($rec['students']))
                    <div class="ms-4">
                        <button class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#recStudents{{ $loop->index }}">
                            View {{ count($rec['students']) }} student(s)
                        </button>
                        <div class="collapse mt-2" id="recStudents{{ $loop->index }}">
                            @foreach ($rec['students'] as $s)
                                @php $s_css=match($s['tier']??''){
                                    'Beginning'=>'beginning','Developing'=>'developing',
                                    'Approaching Proficiency'=>'approaching','Proficient'=>'proficient',default=>'developing'}; @endphp
                                <div class="small mb-2 d-flex align-items-start gap-2">
                                    <span class="tier-badge tier-{{ $s_css }} flex-shrink-0">{{ $s['tier'] }}</span>
                                    <div>
                                        <strong>{{ $s['name'] }}</strong> — LOTS: {{ number_format((float)$s['lots'],1) }}%, HOTS: {{ number_format((float)$s['hots'],1) }}%
                                        @if (!empty($s['learning_gap']) && $s['learning_gap']>0)
                                            <span class="gap-chip gap-chip-{{ $s_css==='beginning'?'critical':'medium' }} ms-1">{{ $s['learning_gap'] }}% below MPL</span>
                                        @endif
                                        <br><span class="text-muted">{{ $s['recommendation'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
    @endif

    {{-- ── Skill Gaps ──────────────────────────────────────────────────────── --}}
    @if (!empty($skill_gaps))
    <div class="stats-card mb-4">
        <h5 class="mb-1"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Identified Skill Gaps</h5>
        <p class="text-muted small mb-3">Topics where students are struggling most.</p>
        @foreach (array_slice($skill_gaps,0,5) as $gap)
            <div class="gap-item">
                <strong>{{ \Illuminate\Support\Str::limit($gap['text'],100) }}</strong>
                <div class="small mt-1 d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-secondary">{{ $gap['type'] }}</span>
                    <span class="badge {{ $gap['cognitive_level']==='LOTS'?'bg-info':'bg-warning text-dark' }}">{{ $gap['cognitive_level'] }}</span>
                    <span class="text-muted">{{ $gap['wrong_count'] }} student(s) answered incorrectly</span>
                    @if($gap['cognitive_level']==='HOTS')
                        <span class="national-label"><i class="bi bi-exclamation-circle me-1"></i>HOTS gap — high national impact</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════
         GROUP REMEDIATION PANEL (NEW)
    ════════════════════════════════════════════════════════════════════ --}}
    @if (!empty($student_groups))
    <div class="stats-card mb-4" id="groupRemediationPanel">
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-3">
            <div>
                <h5 class="mb-0">
                    <i class="bi bi-people-fill me-2" style="color:#3F7D58"></i>Group Remediation
                    <span class="badge bg-success ms-2" style="font-size:.7rem;vertical-align:middle;">NEW</span>
                </h5>
                <p class="text-muted small mb-0 mt-1">
                    Students are auto-clustered by shared weakness profile. Generate
                    <strong>one AI reviewer per group</strong> — grounded in your lesson content,
                    distributed instantly to every student in that group.
                </p>
            </div>
            <span class="national-label align-self-start">
                <i class="bi bi-cpu me-1"></i>{{ count($student_groups) }} weakness group(s) detected
            </span>
        </div>

        <div class="alert alert-light border d-flex gap-3 align-items-start mb-4 py-2 px-3" style="font-size:.82rem;">
            <i class="bi bi-info-circle-fill text-primary mt-1 flex-shrink-0"></i>
            <div>
                <strong>How it works:</strong>
                Students with the same DepEd tier + cognitive weakness (LOTS/HOTS/BOTH) are placed in one group.
                Click <em>"Generate Group Reviewer"</em>, supply your lesson material
                (paste, upload, or pick from My Files), and the AI writes one targeted reviewer
                for the entire group — sent directly to each student's mobile app.
            </div>
        </div>

        <div class="row g-3">
            @foreach ($student_groups as $gkey => $grp)
            <div class="col-md-6">
                <div class="group-card group-{{ $grp['tier_css'] }}">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="tier-badge tier-{{ $grp['tier_css'] }}">{{ $grp['tier'] }}</span>
                            <span class="badge {{ $grp['focus']==='LOTS'?'bg-info':($grp['focus']==='HOTS'?'bg-warning text-dark':'bg-secondary') }}">
                                {{ $grp['focus'] }}
                            </span>
                        </div>
                        <span class="text-muted small">{{ count($grp['students']) }} student(s)</span>
                    </div>
                    <p class="text-muted mb-2" style="font-size:.78rem;">
                        <i class="bi bi-bullseye me-1"></i>{{ $grp['focus_label'] }}
                    </p>
                    <div class="d-flex gap-2 mb-3">
                        <span class="group-score-pill pill-lots"><i class="bi bi-brain me-1"></i>LOTS avg {{ $grp['avg_lots'] }}%</span>
                        <span class="group-score-pill pill-hots"><i class="bi bi-stars me-1"></i>HOTS avg {{ $grp['avg_hots'] }}%</span>
                    </div>
                    <div class="mb-3 d-flex flex-wrap">
                        @foreach ($grp['students'] as $gs)
                            <span class="group-student-chip">
                                <span class="group-student-avatar">{{ strtoupper(substr($gs['name'],0,1)) }}</span>
                                {{ \Illuminate\Support\Str::limit($gs['name'],22) }}
                                <span class="text-muted" style="font-size:.7rem;">({{ number_format($gs['overall'],0) }}%)</span>
                            </span>
                        @endforeach
                    </div>
                    <button type="button"
                        class="btn btn-success btn-sm w-100 open-group-reviewer-btn"
                        data-group-key="{{ $gkey }}"
                        data-group-tier="{{ $grp['tier'] }}"
                        data-group-tier-css="{{ $grp['tier_css'] }}"
                        data-group-focus="{{ $grp['focus'] }}"
                        data-group-label="{{ $grp['group_label'] }}"
                        data-avg-lots="{{ $grp['avg_lots'] }}"
                        data-avg-hots="{{ $grp['avg_hots'] }}"
                        data-subject="{{ $class_info['course_name'] }}"
                        data-schedule="{{ $schedule_id }}"
                        data-student-ids="{{ json_encode(array_column($grp['students'],'id')) }}"
                        data-student-names="{{ json_encode(array_column($grp['students'],'name')) }}"
                        data-student-count="{{ count($grp['students']) }}">
                        <i class="bi bi-robot me-1"></i>
                        Generate Group Reviewer
                        <span class="badge bg-light text-dark ms-1">{{ count($grp['students']) }} students</span>
                    </button>
                </div>
            </div>
            @endforeach
        </div>

        @if (($tier_distribution['Proficient'] ?? 0) > 0)
            <p class="text-muted small mt-3 mb-0">
                <i class="bi bi-check-circle-fill text-success me-1"></i>
                {{ $tier_distribution['Proficient'] }} student(s) are Proficient — no remediation group generated for them.
            </p>
        @endif
    </div>

    @elseif ($student_count > 0)
    <div class="stats-card mb-4">
        <h5 class="mb-1"><i class="bi bi-people-fill me-2" style="color:#3F7D58"></i>Group Remediation</h5>
        <div class="empty-state py-3">
            <i class="bi bi-trophy-fill text-success display-5 d-block mb-2"></i>
            <p class="mb-0">All students are Proficient — no remediation groups needed!</p>
        </div>
    </div>
    @endif

    {{-- ── Student Proficiency Table ────────────────────────────────────────── --}}
    <div class="stats-card">
        <div class="d-flex align-items-center justify-content-between mb-1">
            <div>
                <h5 class="mb-1"><i class="bi bi-table me-2"></i>Student Proficiency Analysis</h5>
                <p class="text-muted small mb-0">Individual per-student view. Use action buttons for targeted individual reviewers.</p>
            </div>
            @if (!empty($student_groups))
            <a href="#groupRemediationPanel" class="btn btn-outline-success btn-sm">
                <i class="bi bi-people-fill me-1"></i>Group Remediation ↑
            </a>
            @endif
        </div>
        <div class="table-responsive mt-3">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student</th><th>LOTS Proficiency</th><th>HOTS Proficiency</th>
                        <th>Overall</th><th>DepEd Tier</th><th>Learning Gap</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($student_proficiency as $sid => $data)
                    @php
                        $tier=$data['ph_tier']; $lots_tier=$data['lots_tier']; $hots_tier=$data['hots_tier'];
                        $gap=$data['learning_gap']; $gap_years=$data['gap_years'];
                        $gap_css=match(true){$gap<=0=>'gap-chip-none',$gap<=10=>'gap-chip-low',$gap<=20=>'gap-chip-medium',default=>'gap-chip-critical'};
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-initials">{{ strtoupper(substr($data['name'],0,1)) }}</div>
                                <div>
                                    <div class="fw-semibold" style="font-size:.9rem;">{{ $data['name'] }}</div>
                                    <div class="text-muted" style="font-size:.75rem;">{{ $data['email'] }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2" style="min-width:120px;">
                                <span class="fw-semibold" style="width:40px;font-size:.85rem;">{{ number_format($data['lots']['proficiency_score'],1) }}%</span>
                                <div class="proficiency-bar flex-grow-1">
                                    <div class="proficiency-fill fill-lots" style="width:{{ min($data['lots']['proficiency_score'],100) }}%"></div>
                                </div>
                            </div>
                            <div class="mt-1 d-flex align-items-center gap-1">
                                <span class="tier-badge tier-{{ $lots_tier['css_key'] }}" style="font-size:.65rem;">{{ $lots_tier['short'] }}</span>
                                <small class="text-muted">{{ $data['lots']['total_attempts'] }} attempts</small>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2" style="min-width:120px;">
                                <span class="fw-semibold" style="width:40px;font-size:.85rem;">{{ number_format($data['hots']['proficiency_score'],1) }}%</span>
                                <div class="proficiency-bar flex-grow-1">
                                    <div class="proficiency-fill fill-hots" style="width:{{ min($data['hots']['proficiency_score'],100) }}%"></div>
                                </div>
                            </div>
                            <div class="mt-1 d-flex align-items-center gap-1">
                                <span class="tier-badge tier-{{ $hots_tier['css_key'] }}" style="font-size:.65rem;">{{ $hots_tier['short'] }}</span>
                                <small class="text-muted">{{ $data['hots']['total_attempts'] }} attempts</small>
                            </div>
                        </td>
                        <td><strong>{{ number_format($data['overall'],1) }}%</strong></td>
                        <td>
                            <span class="tier-badge tier-{{ $tier['css_key'] }}"><i class="bi {{ $tier['icon'] }} me-1"></i>{{ $tier['tier'] }}</span>
                            <div class="text-muted mt-1" style="font-size:.68rem;">{{ $tier['description'] }}</div>
                        </td>
                        <td>
                            @if($gap<=0)
                                <span class="gap-chip gap-chip-none"><i class="bi bi-check-circle me-1"></i>At / above MPL</span>
                            @else
                                <span class="gap-chip {{ $gap_css }}">{{ $gap }}% below MPL</span>
                                <div class="text-muted mt-1" style="font-size:.68rem;">≈ {{ $gap_years }} yr gap</div>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <button type="button" class="btn btn-sm btn-success generate-reviewer-btn"
                                    data-student-id="{{ $sid }}" data-student-name="{{ $data['name'] }}"
                                    data-lots="{{ number_format($data['lots']['proficiency_score'],1) }}"
                                    data-hots="{{ number_format($data['hots']['proficiency_score'],1) }}"
                                    data-tier="{{ $tier['tier'] }}" data-gap="{{ $gap }}"
                                    data-subject="{{ $class_info['course_name'] }}" data-schedule="{{ $schedule_id }}">
                                    <i class="bi bi-robot"></i> AI Reviewer
                                </button>
                                <form method="POST" action="{{ route('faculty.proficiency-analyzer',['schedule_id'=>$schedule_id]) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="generate_remedial" value="1">
                                    <input type="hidden" name="student_id" value="{{ $sid }}">
                                    <input type="hidden" name="cognitive_focus" value="LOTS">
                                    <button type="submit" class="btn btn-sm btn-outline-info"><i class="bi bi-book"></i> LOTS</button>
                                </form>
                                <form method="POST" action="{{ route('faculty.proficiency-analyzer',['schedule_id'=>$schedule_id]) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="generate_remedial" value="1">
                                    <input type="hidden" name="student_id" value="{{ $sid }}">
                                    <input type="hidden" name="cognitive_focus" value="HOTS">
                                    <button type="submit" class="btn btn-sm btn-outline-warning"><i class="bi bi-stars"></i> HOTS</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7">
                        <div class="empty-state">
                            <i class="bi bi-inbox display-5 d-block mb-2"></i>
                            <p class="mb-0">No data yet. Students must complete quizzes on the mobile app first.</p>
                        </div>
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @endif {{-- end schedule_id / class_info --}}
</div>
@endsection

@section('modals')
{{-- ══════════════════════════════════════════════════════════════════════
     MODAL 1 — Individual AI Reviewer (unchanged)
══════════════════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="aiReviewerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background:#3F7D58;color:#fff;">
                <h5 class="modal-title"><i class="bi bi-robot me-2"></i>AI Remedial Reviewer Generator</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="reviewerStep1">
                    <div class="alert alert-info mb-3">
                        <strong id="modalStudentName"></strong><br>
                        <span class="small">LOTS: <strong id="modalLots"></strong>% &nbsp;|&nbsp; HOTS: <strong id="modalHots"></strong>% &nbsp;|&nbsp; Subject: <strong id="modalSubject"></strong></span><br>
                        <span class="small">DepEd Tier: <strong id="modalTier"></strong> &nbsp;|&nbsp; Learning Gap: <strong id="modalGap"></strong>% below MPL</span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Topic / Lesson <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" id="reviewerTopic" class="form-control" placeholder="e.g. Photosynthesis, Algebraic Expressions…">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Weakness Focus</label>
                        <select id="reviewerFocus" class="form-select">
                            <option value="auto">Auto-detect based on tier &amp; scores</option>
                            <option value="LOTS">LOTS (Recall &amp; Understanding)</option>
                            <option value="HOTS">HOTS (Application &amp; Analysis)</option>
                            <option value="BOTH">Both LOTS &amp; HOTS</option>
                        </select>
                    </div>
                </div>
                <div id="reviewerStep2" style="display:none;" class="text-center py-5">
                    <div class="spinner-border text-success mb-3" style="width:3rem;height:3rem;"></div>
                    <h5>Generating AI Reviewer…</h5>
                    <p class="text-muted small">DeepSeek AI is creating a targeted reviewer. This may take 15–30 seconds.</p>
                </div>
                <div id="reviewerStep3" style="display:none;">
                    <div class="alert alert-success d-flex gap-2 align-items-center mb-3">
                        <i class="bi bi-check-circle-fill flex-shrink-0"></i>
                        <div>Reviewer generated! Review below, then <strong>Approve</strong> to send to the student.</div>
                    </div>
                    <div class="mb-2 d-flex gap-2 align-items-center">
                        <span class="badge" id="resultFocusBadge"></span>
                        <strong class="text-muted small" id="resultTitle"></strong>
                    </div>
                    <div id="reviewerPreview" class="border rounded p-3 bg-light mb-3" style="max-height:300px;overflow-y:auto;font-size:.88rem;white-space:pre-wrap;line-height:1.6;"></div>
                    <label class="form-label fw-semibold small">Edit before approving (optional):</label>
                    <textarea id="reviewerEditBox" class="form-control" rows="8" style="font-size:.85rem;"></textarea>
                </div>
                <div id="reviewerStep4" style="display:none;" class="text-center py-5">
                    <i class="bi bi-check-circle-fill text-success" style="font-size:3.5rem;"></i>
                    <h5 class="mt-3">Reviewer Approved!</h5>
                    <p class="text-muted">Saved and visible to the student on the mobile app.</p>
                    <a href="{{ route('faculty.validate-ai-content') }}" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-shield-check me-1"></i>View All Pending Reviews
                    </a>
                </div>
            </div>
            <div class="modal-footer" id="reviewerModalFooter">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="btnGenerateReviewer">
                    <i class="bi bi-robot me-1"></i> Generate Reviewer
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════════
     MODAL 2 — Group Remedial Reviewer Generator (NEW)
══════════════════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="groupReviewerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header" style="background:linear-gradient(135deg,#1a3c2e,#2d6a4f);color:#fff;">
                <div>
                    <h5 class="modal-title mb-0"><i class="bi bi-people-fill me-2"></i>Group Remedial Reviewer Generator</h5>
                    <div class="small mt-1" style="opacity:.85;">Generate one AI reviewer for an entire student weakness group</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-0">

                {{-- Step 1: Configure --}}
                <div id="grpStep1" class="p-4">

                    {{-- Group summary --}}
                    <div class="alert mb-4" style="background:#f0fff4;border:1px solid #b2dfdb;border-radius:10px;">
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <div>
                                <div class="small text-muted mb-1">Group Profile</div>
                                <span id="grpTierBadge" class="tier-badge tier-developing">—</span>
                                <span id="grpFocusBadge" class="badge bg-secondary ms-1">—</span>
                            </div>
                            <div>
                                <div class="small text-muted mb-1">Students</div>
                                <strong id="grpStudentCount">—</strong><span class="text-muted small"> student(s)</span>
                            </div>
                            <div>
                                <div class="small text-muted mb-1">Subject</div>
                                <strong id="grpSubjectLabel">—</strong>
                            </div>
                            <div>
                                <div class="small text-muted mb-1">Avg. LOTS / HOTS</div>
                                <span class="group-score-pill pill-lots" id="grpAvgLots">—%</span>
                                <span class="group-score-pill pill-hots ms-1" id="grpAvgHots">—%</span>
                            </div>
                        </div>
                        <div class="mt-2 d-flex flex-wrap" id="grpStudentChips"></div>
                    </div>

                    {{-- Optional topic --}}
                    <div class="mb-4">
                        <label class="form-label fw-semibold"><i class="bi bi-bookmark me-1"></i>Specific Topic <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" id="grpTopic" class="form-control" placeholder="e.g. The Cell Cycle, Quadratic Equations, World War II…">
                        <small class="text-muted">Leave blank for a general reviewer based on subject + tier.</small>
                    </div>

                    {{-- Lesson content input --}}
                    <div class="mb-4">
                        <label class="form-label fw-semibold">
                            <i class="bi bi-book-half me-1"></i>Lesson Content
                            <span class="text-muted fw-normal small ms-1">— AI reviewer will be grounded in this material</span>
                        </label>
                        <p class="text-muted small mb-2">
                            Provide the actual lesson material you taught. Choose one method:
                        </p>

                        {{-- Tab buttons --}}
                        <div class="d-flex gap-2 mb-3" id="contentTabBtns">
                            <button type="button" class="content-tab-btn active" data-tab="paste">
                                <i class="bi bi-clipboard-fill me-1"></i>Paste Text
                            </button>
                            <button type="button" class="content-tab-btn" data-tab="myfiles">
                                <i class="bi bi-folder2-open me-1"></i>My Files
                            </button>
                            <button type="button" class="content-tab-btn" data-tab="upload">
                                <i class="bi bi-cloud-upload me-1"></i>Upload File
                            </button>
                        </div>

                        {{-- Paste pane --}}
                        <div class="content-tab-pane active" id="paneTab-paste">
                            <textarea id="grpLessonPaste" class="form-control" rows="8"
                                placeholder="Paste your lesson notes, module content, presentation text, or any relevant material here…"
                                style="font-size:.87rem;resize:vertical;"></textarea>
                            <small class="text-muted d-block mt-1">
                                <i class="bi bi-info-circle me-1"></i>The AI uses this content plus the DepEd K-12 MATATAG curriculum to build a highly targeted reviewer.
                            </small>
                        </div>

                        {{-- My Files pane --}}
                        <div class="content-tab-pane" id="paneTab-myfiles">
                            <div class="d-flex gap-2 mb-2">
                                <input type="text" id="grpFileSearch" class="form-control form-control-sm" placeholder="Search files by name…">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnLoadFiles">
                                    <i class="bi bi-arrow-clockwise me-1"></i>Load
                                </button>
                            </div>
                            <div id="grpFilesList" class="border rounded p-2" style="max-height:200px;overflow-y:auto;background:#f8f9fa;">
                                <div class="text-muted small text-center py-3">Click <strong>Load</strong> to browse your files repository.</div>
                            </div>
                            <input type="hidden" id="grpSelectedFileId" value="">
                            <div id="grpSelectedFileName" class="small text-success mt-1" style="display:none;">
                                <i class="bi bi-check-circle me-1"></i><span id="grpSelectedFileNameText"></span>
                            </div>
                        </div>

                        {{-- Upload pane --}}
                        <div class="content-tab-pane" id="paneTab-upload">
                            <div class="border rounded p-4 text-center" style="border-style:dashed!important;background:#f8f9fa;" id="grpUploadZone">
                                <i class="bi bi-cloud-upload-fill text-muted" style="font-size:2rem;"></i>
                                <p class="text-muted small mb-2 mt-1">Drop a file here or click Browse</p>
                                <p class="text-muted" style="font-size:.72rem;">Supported: .txt, .pdf, .docx, .md — max 5 MB</p>
                                <input type="file" id="grpFileUpload" class="d-none" accept=".txt,.pdf,.doc,.docx,.md,.html">
                                <button type="button" class="btn btn-sm btn-outline-success" onclick="document.getElementById('grpFileUpload').click()">
                                    <i class="bi bi-folder-open me-1"></i>Browse
                                </button>
                            </div>
                            <div id="grpUploadPreview" class="mt-2 small text-success" style="display:none;">
                                <i class="bi bi-check-circle me-1"></i>
                                <span id="grpUploadFileName"></span>
                                <span class="text-muted ms-1" id="grpUploadFileSize"></span>
                                — <a href="#" id="grpUploadClear" class="text-danger">Remove</a>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-warning py-2 px-3 mb-0" style="font-size:.82rem;">
                        <i class="bi bi-lightbulb me-1"></i>
                        <strong>No lesson content?</strong> The AI will still generate a reviewer using the standard DepEd K-12 MATATAG curriculum — but lesson content produces far more relevant results.
                    </div>
                </div>

                {{-- Step 2: Generating --}}
                <div id="grpStep2" style="display:none;" class="text-center py-5 px-4">
                    <div class="spinner-border text-success mb-3" style="width:3.5rem;height:3.5rem;"></div>
                    <h5>Generating Group Reviewer…</h5>
                    <p class="text-muted" id="grpGeneratingFor"></p>
                    <p class="text-muted small">DeepSeek AI is working. This may take 20–45 seconds.</p>
                </div>

                {{-- Step 3: Result --}}
                <div id="grpStep3" style="display:none;" class="p-4">
                    <div class="alert alert-success d-flex gap-2 align-items-center mb-3">
                        <i class="bi bi-check-circle-fill flex-shrink-0" style="font-size:1.2rem;"></i>
                        <div>
                            <strong>Reviewer generated!</strong>
                            Automatically distributed to <strong id="grpReachedCount"></strong> student(s) on their mobile app.
                            You can edit and re-save below if needed.
                        </div>
                    </div>
                    <div class="d-flex gap-2 align-items-center mb-2 flex-wrap">
                        <span class="badge bg-success" id="grpResultFocusBadge"></span>
                        <span class="badge bg-secondary" id="grpResultTierBadge"></span>
                        <strong class="text-muted small" id="grpResultTitle"></strong>
                    </div>
                    <div id="grpReviewerPreview" class="mb-3"></div>
                    <label class="form-label fw-semibold small"><i class="bi bi-pencil me-1"></i>Edit &amp; Re-save (optional):</label>
                    <textarea id="grpReviewerEditBox" class="form-control" rows="10" style="font-size:.85rem;"></textarea>
                </div>

                {{-- Step 4: Done --}}
                <div id="grpStep4" style="display:none;" class="text-center py-5 px-4">
                    <i class="bi bi-people-fill text-success" style="font-size:3.5rem;"></i>
                    <h5 class="mt-3">Group Reviewer Distributed!</h5>
                    <p class="text-muted" id="grpDoneMessage">The reviewer has been saved and sent to all students in this group.</p>
                    <a href="{{ route('faculty.validate-ai-content') }}" class="btn btn-outline-success btn-sm me-2">
                        <i class="bi bi-shield-check me-1"></i>View All Reviews
                    </a>
                    <button type="button" class="btn btn-success btn-sm" id="btnGrpGenerateAnother">
                        <i class="bi bi-plus-circle me-1"></i>Generate Another Group Reviewer
                    </button>
                </div>
            </div>

            <div class="modal-footer" id="grpModalFooter">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="btnGrpCancel">Cancel</button>
                <button type="button" class="btn btn-success" id="btnGrpGenerate">
                    <i class="bi bi-robot me-1"></i> Generate Group Reviewer
                </button>
                <button type="button" class="btn btn-outline-success" id="btnGrpResave" style="display:none;">
                    <i class="bi bi-save me-1"></i> Re-save Edits
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    window.GENERATE_REVIEWER_URL       = '{{ route("faculty.generate-reviewer") }}';
    window.APPROVE_REVIEWER_URL        = '{{ route("faculty.approve-reviewer") }}';
    window.GENERATE_GROUP_REVIEWER_URL = '{{ route("faculty.generate-group-reviewer") }}';
    window.GET_FACULTY_FILES_URL       = '{{ route("faculty.get-faculty-files") }}';
    window.CSRF_TOKEN                  = '{{ csrf_token() }}';
</script>
<script src="{{ asset('js/proficiency-analyzer.js') }}"></script>
<script>
/* ═══════════════════════════════════════════════════════════════════════════
   GROUP REVIEWER MODAL — JavaScript
═══════════════════════════════════════════════════════════════════════════ */
(function () {
    'use strict';

    var grpState = {
        scheduleId: 0, studentIds: [], studentNames: [],
        tier: '', tierCss: '', focus: '', subject: '',
        avgLots: 0, avgHots: 0,
        reviewerId: null, contentTab: 'paste',
        uploadedText: '', uploadedName: '', selectedFileId: 0,
    };

    /* ── Open modal ─────────────────────────────────────────────────────── */
    document.querySelectorAll('.open-group-reviewer-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            grpState = {
                scheduleId   : parseInt(btn.dataset.schedule || '0'),
                studentIds   : JSON.parse(btn.dataset.studentIds   || '[]'),
                studentNames : JSON.parse(btn.dataset.studentNames || '[]'),
                tier         : btn.dataset.groupTier    || '',
                tierCss      : btn.dataset.groupTierCss || 'developing',
                focus        : btn.dataset.groupFocus   || 'BOTH',
                subject      : btn.dataset.subject      || '',
                avgLots      : parseFloat(btn.dataset.avgLots || '0'),
                avgHots      : parseFloat(btn.dataset.avgHots || '0'),
                reviewerId   : null, contentTab: 'paste',
                uploadedText : '', uploadedName: '', selectedFileId: 0,
            };

            /* Tier badge */
            var tb = document.getElementById('grpTierBadge');
            tb.textContent = grpState.tier;
            tb.className   = 'tier-badge tier-' + grpState.tierCss;

            /* Focus badge */
            var fb = document.getElementById('grpFocusBadge');
            fb.textContent = grpState.focus;
            fb.className   = 'badge ms-1 ' +
                (grpState.focus === 'LOTS' ? 'bg-info' :
                 grpState.focus === 'HOTS' ? 'bg-warning text-dark' : 'bg-secondary');

            document.getElementById('grpStudentCount').textContent = grpState.studentIds.length;
            document.getElementById('grpSubjectLabel').textContent = grpState.subject;
            document.getElementById('grpAvgLots').textContent      = grpState.avgLots + '%';
            document.getElementById('grpAvgHots').textContent      = grpState.avgHots + '%';

            /* Student chips */
            var chips = document.getElementById('grpStudentChips');
            chips.innerHTML = '';
            grpState.studentNames.forEach(function (name) {
                var chip = document.createElement('span');
                chip.className = 'group-student-chip';
                chip.innerHTML =
                    '<span class="group-student-avatar">' + esc(name.charAt(0).toUpperCase()) + '</span>' +
                    esc(name.length > 22 ? name.substr(0, 22) + '…' : name);
                chips.appendChild(chip);
            });

            grpShowStep(1);
            document.getElementById('grpTopic').value      = '';
            document.getElementById('grpLessonPaste').value = '';
            grpSwitchTab('paste');
            document.getElementById('grpSelectedFileName').style.display = 'none';
            document.getElementById('grpUploadPreview').style.display    = 'none';

            new bootstrap.Modal(document.getElementById('groupReviewerModal')).show();
        });
    });

    /* ── Tab switching ──────────────────────────────────────────────────── */
    document.querySelectorAll('.content-tab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () { grpSwitchTab(btn.dataset.tab); });
    });
    function grpSwitchTab(tab) {
        grpState.contentTab = tab;
        document.querySelectorAll('.content-tab-btn').forEach(function (b) {
            b.classList.toggle('active', b.dataset.tab === tab);
        });
        document.querySelectorAll('.content-tab-pane').forEach(function (p) {
            p.classList.toggle('active', p.id === 'paneTab-' + tab);
        });
    }

    /* ── Load My Files ──────────────────────────────────────────────────── */
    document.getElementById('btnLoadFiles').addEventListener('click', function () {
        var q    = document.getElementById('grpFileSearch').value.trim();
        var list = document.getElementById('grpFilesList');
        list.innerHTML = '<div class="text-center text-muted small py-2"><span class="spinner-border spinner-border-sm me-1"></span>Loading…</div>';

        fetch(window.GET_FACULTY_FILES_URL + (q ? '?q=' + encodeURIComponent(q) : ''), {
            headers: { 'X-CSRF-TOKEN': window.CSRF_TOKEN, 'Accept': 'application/json' }
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data.success || !data.files || data.files.length === 0) {
                list.innerHTML = '<div class="text-muted small text-center py-3">No files found.</div>';
                return;
            }
            list.innerHTML = '';
            data.files.forEach(function (f) {
                var row = document.createElement('div');
                row.className = 'd-flex align-items-center gap-2 px-2 py-1 rounded mb-1';
                row.style.cursor = 'pointer';
                row.innerHTML =
                    '<i class="bi bi-file-earmark-text text-muted"></i>' +
                    '<span class="flex-grow-1 small">' + esc(f.file_name) + '</span>' +
                    '<span class="text-muted" style="font-size:.7rem;">' + esc(f.folder_name || '') + '</span>';
                row.addEventListener('mouseenter', function () { row.style.background = '#f0fff4'; });
                row.addEventListener('mouseleave', function () { if (grpState.selectedFileId !== f.id) row.style.background = ''; });
                row.addEventListener('click', function () {
                    list.querySelectorAll('div').forEach(function (r) { r.style.background = ''; r.style.fontWeight = ''; });
                    row.style.background = '#d4edda';
                    row.style.fontWeight = '600';
                    grpState.selectedFileId = f.id;
                    document.getElementById('grpSelectedFileNameText').textContent = f.file_name;
                    document.getElementById('grpSelectedFileName').style.display = 'block';
                });
                list.appendChild(row);
            });
        })
        .catch(function () {
            list.innerHTML = '<div class="text-danger small text-center py-3">Failed to load files.</div>';
        });
    });

    /* ── File upload ────────────────────────────────────────────────────── */
    document.getElementById('grpFileUpload').addEventListener('change', function () {
        var file = this.files[0];
        if (!file) return;
        if (file.size > 5 * 1024 * 1024) { alert('Maximum file size is 5 MB.'); this.value = ''; return; }
        var reader = new FileReader();
        reader.onload = function (e) {
            grpState.uploadedText = e.target.result;
            grpState.uploadedName = file.name;
            document.getElementById('grpUploadFileName').textContent = file.name;
            document.getElementById('grpUploadFileSize').textContent = '(' + (file.size/1024).toFixed(1) + ' KB)';
            document.getElementById('grpUploadPreview').style.display = 'block';
        };
        reader.readAsText(file); // server handles binary extraction if needed
    });
    document.getElementById('grpUploadClear').addEventListener('click', function (e) {
        e.preventDefault();
        grpState.uploadedText = ''; grpState.uploadedName = '';
        document.getElementById('grpFileUpload').value = '';
        document.getElementById('grpUploadPreview').style.display = 'none';
    });

    /* ── Generate ───────────────────────────────────────────────────────── */
    document.getElementById('btnGrpGenerate').addEventListener('click', grpGenerate);
    function grpGenerate() {
        var lessonContent = '', lessonSource = grpState.contentTab, lessonFileId = 0;
        if (lessonSource === 'paste') {
            lessonContent = document.getElementById('grpLessonPaste').value.trim();
        } else if (lessonSource === 'myfiles') {
            lessonFileId  = grpState.selectedFileId;
        } else if (lessonSource === 'upload') {
            lessonContent = grpState.uploadedText;
        }

        grpShowStep(2);
        document.getElementById('grpGeneratingFor').textContent =
            'Creating reviewer for ' + grpState.studentIds.length + ' student(s) · ' +
            grpState.tier + ' tier · ' + grpState.focus + ' focus';

        fetch(window.GENERATE_GROUP_REVIEWER_URL, {
            method : 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
            body   : JSON.stringify({
                schedule_id   : grpState.scheduleId,
                student_ids   : grpState.studentIds,
                group_tier    : grpState.tier,
                group_focus   : grpState.focus,
                subject       : grpState.subject,
                topic         : document.getElementById('grpTopic').value.trim(),
                avg_lots      : grpState.avgLots,
                avg_hots      : grpState.avgHots,
                lesson_source : lessonSource,
                lesson_content: lessonContent,
                lesson_file_id: lessonFileId,
                _token        : window.CSRF_TOKEN,
            }),
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data.success) { alert('Error: ' + (data.message || 'Generation failed')); grpShowStep(1); return; }
            grpState.reviewerId = data.reviewer_id;
            document.getElementById('grpResultFocusBadge').textContent = data.focus  || grpState.focus;
            document.getElementById('grpResultTierBadge').textContent  = data.tier   || grpState.tier;
            document.getElementById('grpResultTitle').textContent      = data.title  || '';
            document.getElementById('grpReviewerPreview').textContent  = data.reviewer || '';
            document.getElementById('grpReviewerEditBox').value        = data.reviewer || '';
            document.getElementById('grpReachedCount').textContent     = data.students_reached || grpState.studentIds.length;
            grpShowStep(3);
        })
        .catch(function (err) { alert('Network error: ' + err.message); grpShowStep(1); });
    }

    /* ── Re-save edits ──────────────────────────────────────────────────── */
    document.getElementById('btnGrpResave').addEventListener('click', function () {
        var edited = document.getElementById('grpReviewerEditBox').value.trim();
        if (!edited || !grpState.reviewerId) return;
        document.getElementById('grpReviewerPreview').textContent = edited;
        fetch(window.APPROVE_REVIEWER_URL, {
            method : 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
            body   : JSON.stringify({ content_id: grpState.reviewerId, faculty_modified_content: edited, status: 'approved', _token: window.CSRF_TOKEN }),
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                document.getElementById('grpDoneMessage').textContent =
                    'Edits saved. Reviewer distributed to ' + grpState.studentIds.length + ' student(s).';
                grpShowStep(4);
            } else { alert('Save failed: ' + (data.message || 'Unknown error')); }
        })
        .catch(function () { alert('Network error while saving.'); });
    });

    /* ── Generate Another ───────────────────────────────────────────────── */
    document.getElementById('btnGrpGenerateAnother').addEventListener('click', function () { grpShowStep(1); });

    /* ── Step management ────────────────────────────────────────────────── */
    function grpShowStep(n) {
        [1,2,3,4].forEach(function (i) {
            var el = document.getElementById('grpStep' + i);
            if (el) el.style.display = (i === n) ? '' : 'none';
        });
        var btnGen    = document.getElementById('btnGrpGenerate');
        var btnResave = document.getElementById('btnGrpResave');
        var btnCancel = document.getElementById('btnGrpCancel');
        btnGen.style.display    = (n === 1) ? '' : 'none';
        btnResave.style.display = (n === 3) ? '' : 'none';
        btnCancel.textContent   = (n === 1 || n === 2) ? 'Cancel' : 'Close';
        btnGen.disabled         = (n === 2);
    }

    /* ── Utility ────────────────────────────────────────────────────────── */
    function esc(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
})();
</script>
@endsection