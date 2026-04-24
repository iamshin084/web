@extends('layouts.admin')

@section('title', 'Teachers Performance - LEARNOVA++')

@section('app_container_class', 'teachers-performance-page')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/teachers-performance.css') }}">
@endpush

@section('content')
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">Teachers Performance & Feedback</h2>
                        <p class="text-muted">View faculty performance metrics and student feedback summaries</p>
                    </div>
                    <div class="academic-year-badge">
                        <i class="bi bi-calendar-check"></i>
                        <span>Current A.Y.: {{ $current_ay_name }}</span>
                    </div>
                </div>
                <ul class="nav nav-tabs performance-tabs mb-4">
                    <li class="nav-item">
                        <a class="nav-link {{ $active_tab === 'performance' ? 'active' : '' }}" href="{{ route('admin.teachers-performance', ['tab' => 'performance', 'academic_year' => $selected_ay, 'semester' => $selected_semester, 'faculty_id' => $selected_faculty]) }}"><i class="bi bi-graph-up"></i> Performance Metrics</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $active_tab === 'feedback' ? 'active' : '' }}" href="{{ route('admin.teachers-performance', ['tab' => 'feedback', 'academic_year' => $selected_ay, 'semester' => $selected_semester, 'faculty_id' => $selected_faculty]) }}"><i class="bi bi-chat-dots"></i> Student OTE Feedback</a>
                    </li>
                </ul>
                @if($active_tab === 'feedback')
                    <div class="stats-grid">
                        <div class="stat-card"><div class="stat-icon"><i class="bi bi-star-fill"></i></div><p class="stat-value">{{ number_format($stats['avg_rating'], 1) }} ★</p><p class="stat-label">Overall Average Rating</p></div>
                        <div class="stat-card"><div class="stat-icon"><i class="bi bi-chat-dots"></i></div><p class="stat-value">{{ number_format($stats['total_feedback']) }}</p><p class="stat-label">Total Feedback Received</p></div>
                        <div class="stat-card"><div class="stat-icon"><i class="bi bi-person-badge"></i></div><p class="stat-value">{{ number_format($stats['total_faculty_evaluated']) }}</p><p class="stat-label">Faculty Evaluated</p></div>
                    </div>
                    <div class="filter-bar">
                        <form method="GET" class="row g-3 align-items-end">
                            <input type="hidden" name="tab" value="feedback">
                            <div class="col-md-5"><label class="form-label">Search by faculty name...</label><input type="text" name="search" class="form-control" placeholder="Search faculty..." value="{{ $search_term }}"></div>
                            <div class="col-md-5">
                                <label class="form-label">Filter by Faculty</label>
                                <select name="feedback_faculty_id" class="form-select">
                                    <option value="0">All Faculty</option>
                                    @foreach($faculty_feedback_list as $faculty)
                                        <option value="{{ (int) $faculty['faculty_id'] }}" {{ $selected_feedback_faculty === (int) $faculty['faculty_id'] ? 'selected' : '' }}>{{ $faculty['faculty_name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2"><button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Filter</button></div>
                        </form>
                    </div>
                    @if(empty($faculty_feedback_list))
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h4 class="mt-3">No Feedback Available</h4>
                            <p class="text-muted">No faculty feedback found matching your criteria.</p>
                            <a href="{{ route('admin.teachers-performance', ['tab' => 'feedback']) }}" class="btn btn-primary btn-sm mt-3">
                                <i class="bi bi-arrow-repeat"></i> Clear Filters
                            </a>
                        </div>
                    @else
                        <div class="performance-table">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead><tr><th>Faculty</th><th>Total Evaluations</th><th>Average Rating</th></tr></thead>
                                    <tbody>
                                    @foreach($faculty_feedback_list as $faculty)
                                        <tr><td>{{ $faculty['faculty_name'] }}</td><td>{{ (int) $faculty['total_evaluations'] }}</td><td>{{ number_format((float) $faculty['avg_rating'], 2) }}</td></tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                @else
                    <div class="stats-grid">
                        <div class="stat-card"><div class="stat-icon"><i class="bi bi-person-badge"></i></div><p class="stat-value">{{ number_format($stats['total_faculty_evaluated']) }}</p><p class="stat-label">Faculty Evaluated</p></div>
                        <div class="stat-card"><div class="stat-icon"><i class="bi bi-clipboard-check"></i></div><p class="stat-value">{{ number_format($stats['total_feedback']) }}</p><p class="stat-label">Total Evaluations</p></div>
                        <div class="stat-card"><div class="stat-icon"><i class="bi bi-star-fill"></i></div><p class="stat-value">{{ number_format($stats['avg_rating'], 2) }}</p><p class="stat-label">System Average Rating</p></div>
                        <div class="stat-card"><div class="stat-icon"><i class="bi bi-trophy"></i></div><p class="stat-value">{{ number_format($stats['highest_rating'], 2) }}</p><p class="stat-label">Highest Rating</p></div>
                    </div>
                    <div class="filter-bar">
                        <form method="GET" class="row g-3 align-items-end">
                            <input type="hidden" name="tab" value="performance">
                            <div class="col-md-3"><label class="form-label">Academic Year</label><select name="academic_year" class="form-select"><option value="">All Years</option>@foreach($academic_years as $ay)<option value="{{ (int) $ay['id'] }}" {{ $selected_ay === (int) $ay['id'] ? 'selected' : '' }}>{{ $ay['year_name'] }}</option>@endforeach</select></div>
                            <div class="col-md-3"><label class="form-label">Semester</label><select name="semester" class="form-select">@foreach($semesters as $value => $label)<option value="{{ $value }}" {{ $selected_semester === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
                            <div class="col-md-4"><label class="form-label">Faculty</label><select name="faculty_id" class="form-select"><option value="0">All Faculty</option>@foreach($faculty_list as $faculty)<option value="{{ (int) $faculty['user_id'] }}" {{ $selected_faculty === (int) $faculty['user_id'] ? 'selected' : '' }}>{{ $faculty['name'] }} ({{ $faculty['program_name'] ?? 'N/A' }})</option>@endforeach</select></div>
                            <div class="col-md-2">
                                <a href="{{ route('admin.teachers-performance', ['tab' => 'performance']) }}" class="btn btn-outline-secondary w-100">
                                    <i class="bi bi-arrow-repeat"></i> Reset
                                </a>
                            </div>
                        </form>
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-lg-6">
                            <div class="chart-container">
                                <h5><i class="bi bi-graph-up me-2"></i>Performance Trends (Last 6 Months)</h5>
                                <div class="chart-placeholder"></div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="chart-container">
                                <h5><i class="bi bi-bar-chart-steps me-2"></i>Criteria Performance Breakdown</h5>
                                <div class="chart-placeholder"></div>
                            </div>
                        </div>
                    </div>

                    @if(!empty($top_faculty))
                        <div class="chart-container mb-4">
                            <h5><i class="bi bi-trophy-fill me-2 text-warning"></i>Top 5 Performing Faculty</h5>
                            <div class="table-responsive">
                                <table class="table table-hover top-performers-table">
                                    <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Faculty Name</th>
                                        <th>Program</th>
                                        <th>Subject</th>
                                        <th>Weighted Score</th>
                                        <th>Grade</th>
                                        <th>Evaluations</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($top_faculty as $index => $faculty)
                                        <tr>
                                            <td class="rank-col">
                                                @if($index === 0)
                                                    <i class="bi bi-trophy-fill text-warning fs-5"></i>
                                                @elseif($index === 1)
                                                    <i class="bi bi-trophy text-secondary fs-5"></i>
                                                @elseif($index === 2)
                                                    <i class="bi bi-trophy text-bronze fs-5"></i>
                                                @else
                                                    #{{ $index + 1 }}
                                                @endif
                                            </td>
                                            <td>
                                                <strong>{{ $faculty['name'] }}</strong><br>
                                                <small class="text-muted">{{ $faculty['email'] }}</small>
                                            </td>
                                            <td>{{ $faculty['program_name'] }}</td>
                                            <td>{{ $faculty['subject_name'] }}</td>
                                            <td>
                                                <span class="fw-bold">{{ number_format((float) $faculty['weighted_score'], 2) }}</span>
                                                <div class="progress mt-1 weighted-progress">
                                                    <div class="progress-bar" style="width: {{ (((float) $faculty['weighted_score']) / 5) * 100 }}%; background-color: {{ $faculty['grade_color'] }};"></div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="grade-badge" style="background-color: {{ $faculty['grade_color'] }}20; color: {{ $faculty['grade_color'] }}; border: 1px solid {{ $faculty['grade_color'] }};">
                                                    {{ $faculty['grade'] }}
                                                </span>
                                                <div class="small mt-1">{{ $faculty['grade_label'] }}</div>
                                            </td>
                                            <td><span class="badge bg-info">{{ (int) $faculty['total_evaluations'] }} evaluations</span></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <div class="performance-table">
                        <div class="table-responsive">
                            <table class="table performance-main-table">
                                <thead>
                                <tr>
                                    <th>Faculty Name</th>
                                    <th>Program</th>
                                    <th>Subject</th>
                                    <th>Evaluations</th>
                                    <th>Avg Rating</th>
                                    <th>Weighted Score</th>
                                    <th>Grade</th>
                                    <th>Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($performance_paginator as $faculty)
                                    <tr>
                                        <td><strong>{{ $faculty['name'] }}</strong><br><small class="text-muted">{{ $faculty['email'] }}</small></td>
                                        <td>{{ $faculty['program_name'] }}</td>
                                        <td>{{ $faculty['subject_name'] }}</td>
                                        <td><span class="badge bg-secondary">{{ (int) $faculty['total_evaluations'] }}</span></td>
                                        <td><span class="rating-badge">{{ number_format((float) $faculty['avg_rating'], 2) }} / 5.00</span></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <strong>{{ number_format((float) $faculty['weighted_score'], 2) }}</strong>
                                                <div class="progress weighted-progress-main">
                                                    <div class="progress-bar" style="width: {{ (((float) $faculty['weighted_score']) / 5) * 100 }}%; background-color: {{ $faculty['grade_color'] }};"></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="grade-badge" style="background-color: {{ $faculty['grade_color'] }}20; color: {{ $faculty['grade_color'] }}; border: 1px solid {{ $faculty['grade_color'] }};">
                                                {{ $faculty['grade'] }}
                                            </span>
                                        </td>
                                        <td>
                                            <button
                                                class="btn btn-sm btn-outline-primary btn-view-details"
                                                type="button"
                                                data-bs-toggle="modal"
                                                data-bs-target="#facultyDetailsModal"
                                                data-user-id="{{ (int) $faculty['user_id'] }}"
                                                data-name="{{ e($faculty['name']) }}"
                                                data-email="{{ e($faculty['email']) }}"
                                                data-program="{{ e($faculty['program_name']) }}"
                                            >
                                                <i class="bi bi-eye"></i> View Details
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center text-muted py-4">No performance data found.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($performance_paginator->hasPages())
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 px-1 performance-pagination">
                                <div class="text-muted small">
                                    Showing {{ $performance_paginator->firstItem() ?? 0 }}–{{ $performance_paginator->lastItem() ?? 0 }} of {{ $performance_paginator->total() }} faculty
                                </div>
                                {{ $performance_paginator->withQueryString()->links('pagination::bootstrap-5') }}
                            </div>
                        @endif
                    </div>
                @endif

<div class="modal fade" id="facultyDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-lines-fill me-2"></i>Faculty details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <h6 class="mb-1" id="fdName">-</h6>
                    <div class="small text-muted" id="fdMeta">-</div>
                </div>

                <h6 class="text-primary mb-2"><i class="bi bi-star-half me-1"></i>Ratings &amp; evaluations (same filters as page)</h6>
                <div class="row g-2 mb-3" id="fdRatingRow">
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-light h-100">
                            <div class="small text-muted">Avg rating</div>
                            <div class="fw-bold" id="fdAvgRating">-</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-light h-100">
                            <div class="small text-muted">Evaluations</div>
                            <div class="fw-bold" id="fdEvalCount">-</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-light h-100">
                            <div class="small text-muted">Grade</div>
                            <div class="fw-bold" id="fdGradeBadge">-</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-light h-100">
                            <div class="small text-muted">Label</div>
                            <div class="small fw-semibold" id="fdGradeLabel">-</div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive mb-3 d-none" id="fdCriteriaWrap">
                    <h6 class="mb-2">Criteria averages</h6>
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light"><tr><th>Criteria</th><th>Category</th><th>Avg</th><th>#</th></tr></thead>
                        <tbody id="fdCriteriaBody"></tbody>
                    </table>
                </div>

                <div class="table-responsive mb-4">
                    <h6 class="mb-2">Submitted evaluations</h6>
                    <table class="table table-sm">
                        <thead>
                        <tr>
                            <th>Date</th>
                            <th>A.Y.</th>
                            <th>Term</th>
                            <th>Rating</th>
                            <th>Comments</th>
                        </tr>
                        </thead>
                        <tbody id="fdEvaluationsBody">
                        <tr><td colspan="5" class="text-muted text-center">No evaluation records for this filter.</td></tr>
                        </tbody>
                    </table>
                </div>

                <p class="small text-muted mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Login and session activity is available under <strong>Admin → Faculty activity logs</strong>.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" id="fdPrintBtn">
                    <i class="bi bi-printer me-1"></i> Print
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="teachers-performance-page-data">{!! json_encode([
    'faculty_activity_details' => $faculty_activity_details ?? [],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@push('scripts')
<script src="{{ asset('js/teachers-performance.js') }}"></script>
@endpush