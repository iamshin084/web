@extends('layouts.admin')

@section('title', 'LEARNOVA++ | Admin Dashboard')

@section('app_container_class', 'dashboard-page')

@push('head_scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
@endpush

@section('dashboard_page_data')
<script type="application/json" id="dashboard-page-data">{!! json_encode([
    'profileEditUrl' => route('profile.edit'),
    'loginAnalytics' => array_values($login_analytics ?? []),
    'uploadAnalytics' => array_values($upload_analytics ?? []),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@section('content')
<style>
/* Additional Dashboard Styles */
.kpi-section {
    margin-bottom: 2rem;
}

.kpi-section-title {
    font-size: 1rem;
    font-weight: 600;
    color: var(--gray-600);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid var(--gray-200);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.kpi-section-title i {
    color: var(--primary);
    font-size: 1.1rem;
}

/* Analytics Tabs - Modern Styling */
.analytics-tabs .nav-link {
    color: #096C47;
    border: 2px solid #63B75D;
    padding: 0.6rem 1.2rem;
    font-weight: 500;
    border-radius: 30px;
    transition: all 0.2s;
}

.analytics-tabs .nav-link:hover {
    color: #63B75D;
    background: none;
}

.analytics-tabs .nav-link.active {
    color: #059e00ab;
    background: #096C47
    border: #00973aff;
}

/* Track Cards with Logo */
.track-card {
    background: white;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--gray-100);
    transition: all 0.3s;
}

.track-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-lg);
}

.track-header {
    padding: 1.25rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    border-bottom: 1px solid var(--gray-100);
}

.track-header.academic {
    background: linear-gradient(135deg, #e8f5ee 0%, #d1fae5 100%);
}

.track-header.techpro {
    background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
}

.track-logo {
    width: 48px;
    height: 48px;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 8px;
    box-shadow: var(--shadow-sm);
}

.track-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.track-title h3 {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
}

.track-title p {
    margin: 0.15rem 0 0;
    font-size: 0.7rem;
    color: var(--gray-500);
}

.track-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
    padding: 1rem 1.25rem;
}

.track-stat {
    text-align: center;
}

.track-stat-value {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--gray-800);
}

.track-stat-label {
    font-size: 0.6rem;
    color: var(--gray-500);
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

/* KPI Grid with Label */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.kpi-card {
    background: white;
    border-radius: 16px;
    padding: 1rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--gray-100);
    transition: all 0.2s;
}

.kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.kpi-icon {
    width: 44px;
    height: 44px;
    background: linear-gradient(135deg, #e8f5ee 0%, #d1fae5 100%);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    color: var(--primary);
}

.kpi-info {
    flex: 1;
}

.kpi-info h3 {
    font-size: 1.3rem;
    font-weight: 700;
    margin: 0;
    color: var(--gray-800);
}

.kpi-info p {
    margin: 0;
    font-size: 0.7rem;
    color: var(--gray-500);
}

/* Tracks Container */
.tracks-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
    margin-bottom: 2rem;
}

/* Responsive */
@media (max-width: 768px) {
    .tracks-container {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .track-stats {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .kpi-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.75rem;
    }
    
    .kpi-card {
        padding: 0.75rem;
    }
    
    .kpi-icon {
        width: 38px;
        height: 38px;
        font-size: 1rem;
    }
    
    .kpi-info h3 {
        font-size: 1rem;
    }
}
</style>

<div class="content-wrapper">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="page-title">
            <h2><i class="bi bi-speedometer2"></i> Admin Dashboard</h2>
            <p>Monitor institution performance and manage resources</p>
        </div>
        <div class="page-actions">
            @if($current_ay)
                <div class="academic-year-badge">
                    <i class="bi bi-calendar-check"></i>
                    <span>{{ $current_ay['academic_year'] }}</span>
                </div>
            @endif
        </div>
    </div>

    {{-- Academic Year Dropdown --}}
    <div class="academic-year-dropdown-section">
        <div class="dropdown">
            <button class="btn dropdown-toggle academic-year-btn" type="button" id="academicYearDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-calendar3 me-2"></i>
                @if($selected_academic_year)
                    Viewing: {{ $selected_academic_year['academic_year'] }}
                    @if($current_ay && $selected_academic_year['id'] == $current_ay['id'])
                        <span class="badge bg-success ms-2">Current</span>
                    @endif
                @else
                    Select Academic Year
                @endif
            </button>
            <ul class="dropdown-menu academic-year-menu" aria-labelledby="academicYearDropdown">
                @if($current_ay)
                    <li>
                        <a class="dropdown-item" href="{{ route('dashboard.admin', ['ay_id' => $current_ay['id']]) }}">
                            <strong>{{ $current_ay['academic_year'] }}</strong>
                            <span class="badge bg-success ms-2">Current</span>
                            <br><small class="text-muted">{{ date('M j, Y', strtotime($current_ay['start_date'])) }} - {{ date('M j, Y', strtotime($current_ay['end_date'])) }}</small>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                @endif
                @if($recent_ay_result && $recent_ay_result->num_rows > 0)
                    <li><h6 class="dropdown-header">Recent Years</h6></li>
                    @php $recent_ay_result->data_seek(0); @endphp
                    @while($recent_year = $recent_ay_result->fetch_assoc())
                        @if($current_ay && $recent_year['id'] == $current_ay['id']) @continue @endif
                        <li>
                            <a class="dropdown-item" href="{{ route('dashboard.admin', ['ay_id' => $recent_year['id']]) }}">
                                {{ $recent_year['academic_year'] }}
                                <span class="badge {{ $recent_year['status'] === 'Active' ? 'bg-success' : 'bg-secondary' }} ms-2">{{ $recent_year['status'] }}</span>
                                <br><small class="text-muted">{{ number_format($recent_year['file_count']) }} files</small>
                            </a>
                        </li>
                    @endwhile
                @endif
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item" href="{{ route('admin.manage-academic-years') }}">
                        <i class="bi bi-gear me-2"></i> Manage Academic Years
                    </a>
                </li>
            </ul>
        </div>
    </div>

    {{-- Academic & TechPro Tracks (with Logos) --}}
    <div class="tracks-container">
        <div class="track-card">
            <div class="track-header academic">
                <div class="track-logo">
                    <img src="{{ asset('images/ACADlogo.png') }}" alt="Academic Track">
                </div>
                <div class="track-title">
                    <h3>Academic Track</h3>
                    <p>College preparatory programs</p>
                </div>
            </div>
            <div class="track-stats">
                <div class="track-stat">
                    <div class="track-stat-value">{{ number_format($academic_stats['academic']['students'] ?? 0) }}</div>
                    <div class="track-stat-label">Students</div>
                </div>
                <div class="track-stat">
                    <div class="track-stat-value">{{ number_format($academic_stats['academic']['faculty'] ?? 0) }}</div>
                    <div class="track-stat-label">Faculty</div>
                </div>
                <div class="track-stat">
                    <div class="track-stat-value">{{ number_format($academic_stats['academic']['programs'] ?? 0) }}</div>
                    <div class="track-stat-label">Programs</div>
                </div>
                <div class="track-stat">
                    <div class="track-stat-value">{{ number_format($academic_stats['academic']['files'] ?? 0) }}</div>
                    <div class="track-stat-label">Files</div>
                </div>
            </div>
        </div>
        <div class="track-card">
            <div class="track-header techpro">
                <div class="track-logo">
                    <img src="{{ asset('images/TECHPROlogo.png') }}" alt="TechPro Track">
                </div>
                <div class="track-title">
                    <h3>TechPro Track</h3>
                    <p>Technical-vocational programs</p>
                </div>
            </div>
            <div class="track-stats">
                <div class="track-stat">
                    <div class="track-stat-value">{{ number_format($academic_stats['techpro']['students'] ?? 0) }}</div>
                    <div class="track-stat-label">Students</div>
                </div>
                <div class="track-stat">
                    <div class="track-stat-value">{{ number_format($academic_stats['techpro']['faculty'] ?? 0) }}</div>
                    <div class="track-stat-label">Faculty</div>
                </div>
                <div class="track-stat">
                    <div class="track-stat-value">{{ number_format($academic_stats['techpro']['programs'] ?? 0) }}</div>
                    <div class="track-stat-label">Programs</div>
                </div>
                <div class="track-stat">
                    <div class="track-stat-value">{{ number_format($academic_stats['techpro']['files'] ?? 0) }}</div>
                    <div class="track-stat-label">Files</div>
                </div>
            </div>
        </div>
    </div>

    {{-- KPI Section with Label --}}
    <div class="kpi-section">
        <div class="kpi-section-title">
            <i class="bi bi-graph-up"></i>
            Key Performance Indicators (KPI's)
        </div>
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon"><i class="bi bi-graph-up"></i></div>
                <div class="kpi-info">
                    <h3>{{ $dashboard_kpis['gross_enrollment_rate'] ?? 0 }}%</h3>
                    <p>Gross Enrollment Rate</p>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon"><i class="bi bi-activity"></i></div>
                <div class="kpi-info">
                    <h3>{{ $dashboard_kpis['cohort_survival_rate'] ?? 0 }}%</h3>
                    <p>Cohort Survival Rate</p>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon"><i class="bi bi-trophy"></i></div>
                <div class="kpi-info">
                    <h3>{{ $dashboard_kpis['nat_average'] ?? 0 }}%</h3>
                    <p>NAT Average</p>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon"><i class="bi bi-check-circle"></i></div>
                <div class="kpi-info">
                    <h3>{{ $dashboard_kpis['completion_rate'] ?? 0 }}%</h3>
                    <p>Completion Rate</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Two Column: Leaderboard & Top Faculty --}}
    <div class="two-col-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
        {{-- Top 5 Students Leaderboard --}}
        <div class="leaderboard-card" style="background: white; border-radius: 20px; padding: 1.25rem; box-shadow: var(--shadow-sm);">
            <div class="card-header" style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 2px solid var(--gray-100);">
                <i class="bi bi-trophy-fill" style="color: var(--primary); font-size: 1.3rem;"></i>
                <h4 style="margin: 0; font-size: 1rem; font-weight: 600;">Top 5 Students</h4>
            </div>
            @if(!empty($top_students))
                @foreach($top_students as $index => $student)
                    <div style="display: flex; align-items: center; gap: 0.75rem; padding: 0.6rem 0; border-bottom: 1px solid var(--gray-100);">
                        <div style="width: 30px; font-weight: 700; font-size: 1rem; 
                            @if($index == 0) color: #fbbf24;
                            @elseif($index == 1) color: #9ca3af;
                            @elseif($index == 2) color: #d97706;
                            @endif">
                            @if($index == 0) 🥇
                            @elseif($index == 1) 🥈
                            @elseif($index == 2) 🥉
                            @else #{{ $index + 1 }}
                            @endif
                        </div>
                        <div style="width: 36px; height: 36px; background: linear-gradient(135deg, #e8f5ee 0%, #d1fae5 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; color: var(--primary);">
                            {{ strtoupper(substr($student['first_name'] ?? 'S', 0, 1)) }}{{ strtoupper(substr($student['last_name'] ?? 'T', 0, 1)) }}
                        </div>
                        <div style="flex: 1;">
                            <div style="font-weight: 600; font-size: 0.85rem;">{{ $student['first_name'] ?? '' }} {{ $student['last_name'] ?? '' }}</div>
                            <div style="font-size: 0.65rem; color: var(--gray-400);">{{ $student['section_name'] ?? '' }} | Grade {{ $student['grade_level'] ?? '' }}</div>
                        </div>
                        <div style="font-weight: 700; font-size: 0.85rem; color: var(--primary);">{{ number_format($student['avg_quiz_score'] ?? 0, 1) }} pts</div>
                    </div>
                @endforeach
            @else
                <div class="empty-state"><i class="bi bi-emoji-frown"></i><p>No student data available</p></div>
            @endif
        </div>

        {{-- Top 5 Performing Faculty --}}
        <div class="top-faculty-card" style="background: white; border-radius: 20px; padding: 1.25rem; box-shadow: var(--shadow-sm);">
            <div class="card-header" style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 2px solid var(--gray-100);">
                <i class="bi bi-star-fill" style="color: var(--primary); font-size: 1.3rem;"></i>
                <h4 style="margin: 0; font-size: 1rem; font-weight: 600;">Top Performing Faculty</h4>
            </div>
            @if(!empty($top_faculty))
                @foreach($top_faculty as $index => $faculty)
                    <div style="display: flex; align-items: center; gap: 0.75rem; padding: 0.6rem 0; border-bottom: 1px solid var(--gray-100);">
                        <div style="width: 30px; font-weight: 700;">#{{ $index + 1 }}</div>
                        <div style="width: 36px; height: 36px; background: linear-gradient(135deg, #e8f5ee 0%, #d1fae5 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; color: var(--primary);">
                            {{ strtoupper(substr($faculty['faculty_name'] ?? 'F', 0, 1)) }}
                        </div>
                        <div style="flex: 1;">
                            <div style="font-weight: 600; font-size: 0.85rem;">{{ $faculty['faculty_name'] ?? '' }}</div>
                            <div style="font-size: 0.65rem; color: var(--gray-400);">{{ $faculty['total_uploads'] ?? 0 }} uploads · {{ $faculty['total_lessons'] ?? 0 }} lessons</div>
                        </div>
                        <div style="font-weight: 700; font-size: 0.85rem; color: var(--primary);">{{ $faculty['total_activity'] ?? 0 }} pts</div>
                    </div>
                @endforeach
            @else
                <div class="empty-state"><i class="bi bi-emoji-frown"></i><p>No faculty data available</p></div>
            @endif
        </div>
    </div>

    {{-- Analytics Section (Tabs) --}}
    <section class="analytics-section" style="margin-top: 0;">
        <ul class="nav nav-tabs analytics-tabs" id="analyticsTabs" role="tablist" style="border-bottom: none; gap: 0.5rem; margin-bottom: 1rem;">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="logins-tab" data-bs-toggle="tab" data-bs-target="#logins" type="button" role="tab">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Login Analytics
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="uploads-tab" data-bs-toggle="tab" data-bs-target="#uploads" type="button" role="tab">
                    <i class="bi bi-cloud-upload me-2"></i>Upload Analytics
                </button>
            </li>
        </ul>

        <div class="tab-content" id="analyticsTabContent">
            <div class="tab-pane fade show active" id="logins" role="tabpanel">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="chart-container" style="background: white; border-radius: 16px; padding: 1rem;">
                            <h4 class="chart-title mb-2" style="font-size: 0.9rem; font-weight: 600;">Logins by Program</h4>
                            <canvas id="loginChart" height="200"></canvas>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="chart-container" style="background: white; border-radius: 16px; padding: 1rem;">
                            <h4 class="chart-title mb-2" style="font-size: 0.9rem; font-weight: 600;">Top Departments</h4>
                            <div class="table-responsive">
                                <table class="analytics-table" style="width: 100%; font-size: 0.75rem;">
                                    <thead>
                                        <tr><th>Department/Program</th><th>Logins</th><th>Unique Faculty</th></tr>
                                    </thead>
                                    <tbody>
                                        @if(!empty($login_analytics))
                                            @foreach(array_slice($login_analytics, 0, 10) as $analytics)
                                                <tr><td>{{ $analytics['label'] ?? 'N/A' }}</td><td>{{ number_format($analytics['login_count'] ?? 0) }}</td><td>{{ number_format($analytics['unique_faculty_count'] ?? 0) }}</td></tr>
                                            @endforeach
                                        @else
                                            <tr><td colspan="3" class="text-center">No login data available</td></tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tab-pane fade" id="uploads" role="tabpanel">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="chart-container" style="background: white; border-radius: 16px; padding: 1rem;">
                            <h4 class="chart-title mb-2" style="font-size: 0.9rem; font-weight: 600;">Uploads by Program</h4>
                            <canvas id="uploadChart" height="200"></canvas>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="chart-container" style="background: white; border-radius: 16px; padding: 1rem;">
                            <h4 class="chart-title mb-2" style="font-size: 0.9rem; font-weight: 600;">Top Departments (Uploads)</h4>
                            <div class="table-responsive">
                                <table class="analytics-table" style="width: 100%; font-size: 0.75rem;">
                                    <thead><tr><th>Department/Program</th><th>Uploads</th><th>Unique Uploaders</th></tr></thead>
                                    <tbody>
                                        @if(!empty($upload_analytics))
                                            @foreach(array_slice($upload_analytics, 0, 10) as $analytics)
                                                <td><td>{{ $analytics['label'] ?? 'N/A' }}</td><td>{{ number_format($analytics['upload_count'] ?? 0) }}</td><td>{{ number_format($analytics['unique_uploaders_count'] ?? 0) }}</td></tr>
                                            @endforeach
                                        @else
                                            <tr><td colspan="3" class="text-center">No upload data available</td></tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Schools and Programs Section --}}
    <section class="schools-section" style="margin-top: 1.5rem;">
        @if($academic_year_exists && !empty($organized))
            @foreach($organized as $unique_key => $data)
                <div class="school-group" data-school="{{ $data['school_name'] }}">
                    <div class="school-header">
                        <div class="school-title">
                            <i class="bi bi-folder-fill"></i>
                            <h3>{{ $data['school_name'] }}</h3>
                        </div>
                    </div>
                    @if(!empty($data['programs']))
                        <div class="programs-grid">
                            @foreach($data['programs'] as $program)
                                <div class="program-card">
                                    <div class="program-header">
                                        <div class="program-title">
                                            <div class="program-icon-title">
                                                <div class="program-folder-icon"><i class="bi bi-folder-fill"></i></div>
                                                <h4>{{ $program['program_name'] }}</h4>
                                            </div>
                                            <div class="program-stats">
                                                <span class="file-count">{{ number_format($program['total_files']) }} Files</span>
                                                @if($program['recent_files'] > 0)
                                                    <span class="recent-badge">+{{ $program['recent_files'] }} Recent</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="program-actions">
                                        <a href="{{ url('/legacy/files/browse.php') }}?program_id={{ $program['program_id'] }}{{ $selected_ay_id ? '&ay_id=' . $selected_ay_id : '' }}" class="btn btn-outline-primary btn-sm">
                                            <i class="bi bi-folder2-open"></i> Browse
                                        </a>
                                        <a href="{{ route('admin.page', ['page' => 'upload']) }}?program_id={{ $program['program_id'] }}{{ $selected_ay_id ? '&ay_id=' . $selected_ay_id : '' }}" class="btn btn-primary btn-sm">
                                            <i class="bi bi-plus-circle"></i> Add File
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                            <div class="program-card add-program-card">
                                <div class="program-header">
                                    <div class="program-title">
                                        <div class="program-icon-title">
                                            <div class="program-folder-icon"><i class="bi bi-plus-circle"></i></div>
                                            <h4>Add Program</h4>
                                        </div>
                                    </div>
                                </div>
                                <div class="program-actions">
                                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addProgramModal" data-school-id="{{ $data['school_id'] }}">
                                        <i class="bi bi-plus"></i> Add Program
                                    </button>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="empty-state"><i class="bi bi-inbox"></i><h4>No Programs Found</h4><a href="{{ route('admin.page', ['page' => 'manage-programs']) }}?school={{ $data['school_id'] }}" class="btn btn-primary btn-sm">Add Program</a></div>
                    @endif
                </div>
            @endforeach
        @endif
    </section>
</div>

{{-- Add Program Modal --}}
<div class="modal fade" id="addProgramModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ $selected_ay_id ? route('dashboard.admin', ['ay_id' => (int) $selected_ay_id]) : route('dashboard.admin') }}">
                @csrf
                <input type="hidden" name="action" value="add_program">
                <input type="hidden" name="school_id" id="modal_school_id" value="">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Program</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Program Name</label>
                        <input type="text" class="form-control" name="program_name" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Program</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Recent Activity Logs --}}
    <div style="background: white; border-radius: 20px; padding: 1.25rem; box-shadow: var(--shadow-sm); margin-bottom: 2rem;">
        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 2px solid var(--gray-100);">
            <i class="bi bi-clock-history" style="color: var(--primary); font-size: 1.3rem;"></i>
            <h4 style="margin: 0; font-size: 1rem; font-weight: 600;">Recent Activity Logs</h4>
        </div>
        <div style="max-height: 400px; overflow-y: auto;">
            @if(!empty($recent_activities))
                @foreach(array_slice($recent_activities, 0, 10) as $activity)
                    <div style="display: flex; align-items: center; gap: 0.75rem; padding: 0.7rem 0; border-bottom: 1px solid var(--gray-100);">
                        <div style="width: 36px; height: 36px; background: #eef2ff; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="bi {{ $activity['icon'] ?? 'bi-box-arrow-in-right' }}" style="color: var(--primary);"></i>
                        </div>
                        <div style="flex: 1;">
                            <div style="font-size: 0.8rem; font-weight: 500;">{{ $activity['action'] ?? 'Activity' }}</div>
                            <div style="font-size: 0.65rem; color: var(--gray-400);">{{ $activity['user_name'] ?? 'System' }}</div>
                        </div>
                        <div style="font-size: 0.65rem; color: var(--gray-400);">
                            @if(isset($activity['created_at']))
                                {{ \Carbon\Carbon::parse($activity['created_at'])->diffForHumans() }}
                            @endif
                        </div>
                    </div>
                @endforeach
            @else
                <div class="empty-state"><i class="bi bi-activity"></i><p>No recent activities</p></div>
            @endif
        </div>
    </div>

<script>
    // Initialize charts
    const loginCtx = document.getElementById('loginChart')?.getContext('2d');
    const uploadCtx = document.getElementById('uploadChart')?.getContext('2d');
    
    const loginLabels = @json(array_column($login_analytics ?? [], 'label'));
    const loginData = @json(array_column($login_analytics ?? [], 'login_count'));
    const uploadLabels = @json(array_column($upload_analytics ?? [], 'label'));
    const uploadData = @json(array_column($upload_analytics ?? [], 'upload_count'));
    
    if (loginCtx && loginLabels.length) {
        new Chart(loginCtx, {
            type: 'bar',
            data: {
                labels: loginLabels.slice(0, 8),
                datasets: [{
                    label: 'Logins (30 days)',
                    data: loginData.slice(0, 8),
                    backgroundColor: '#63B75D',
                    hoverBackgroundColor: '#C6E872',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: { legend: { position: 'top' } }
            }
        });
    }
    
    if (uploadCtx && uploadLabels.length) {
        new Chart(uploadCtx, {
            type: 'bar',
            data: {
                labels: uploadLabels.slice(0, 8),
                datasets: [{
                    label: 'Uploads (30 days)',
                    data: uploadData.slice(0, 8),
                    backgroundColor: '#63B75D',
                    hoverBackgroundColor: '#C6E872',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: { legend: { position: 'top' } }
            }
        });
    }
    
    // Add Program Modal handler
    const addProgramModal = document.getElementById('addProgramModal');
    if (addProgramModal) {
        addProgramModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const schoolId = button.getAttribute('data-school-id');
            document.getElementById('modal_school_id').value = schoolId;
        });
    }
</script>
@endsection