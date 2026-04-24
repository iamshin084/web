@extends('layouts.admin')

@section('title', 'Faculty activity logs - LEARNOVA++')

@section('content')
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1"><i class="bi bi-clock-history me-2"></i>Faculty activity logs</h1>
            <p class="text-muted small mb-0">Login and session events recorded from the faculty web portal (<code>faculty_logins</code>). Admin only.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-house"></i> Admin Home</a>
    </div>

    @if (!$has_faculty_logins)
        <div class="alert alert-warning">
            <i class="bi bi-info-circle me-1"></i>
            The <code>faculty_logins</code> table is not available yet. Activity will appear after faculty sign in on the web app.
        </div>
    @else
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.faculty-activity-logs') }}" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small mb-0">Faculty</label>
                        <select name="faculty_id" class="form-select form-select-sm">
                            <option value="0">All faculty</option>
                            @foreach ($faculty_list as $f)
                                <option value="{{ (int) $f['user_id'] }}" {{ $selected_faculty === (int) $f['user_id'] ? 'selected' : '' }}>
                                    {{ $f['name'] }} @if(!empty($f['program_name'])) — {{ $f['program_name'] }} @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-0">Login from</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $date_from }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-0">Login to</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $date_to }}">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel"></i> Apply</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                <span class="fw-semibold small">Log entries</span>
                @if ($logs_paginator)
                    <span class="text-muted small">{{ $logs_paginator->total() }} total</span>
                @endif
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Faculty</th>
                                <th>Activity</th>
                                <th>Logged in</th>
                                <th>Logged out</th>
                                <th>IP</th>
                                <th>User agent</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($logs_paginator ?? [] as $row)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $row['faculty_name'] ?? '—' }}</div>
                                        <div class="small text-muted">{{ $row['faculty_email'] ?? '' }}</div>
                                        <div class="small text-muted">faculty_id: {{ $row['faculty_id'] ?? '—' }}</div>
                                    </td>
                                    <td>{{ $row['activity'] ?? '—' }}</td>
                                    <td class="text-nowrap small">{{ $row['login_time'] ?? '—' }}</td>
                                    <td class="text-nowrap small">{{ $row['logout_time'] ?? '—' }}</td>
                                    <td class="small font-monospace">{{ $row['ip_address'] ?? '—' }}</td>
                                    <td class="small text-break" style="max-width: 220px;">{{ \Illuminate\Support\Str::limit((string) ($row['user_agent'] ?? ''), 120) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No activity logs match your filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($logs_paginator && $logs_paginator->hasPages())
                <div class="card-footer bg-white py-2">
                    {{ $logs_paginator->withQueryString()->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>

        <p class="text-muted small mt-3 mb-0">
            <i class="bi bi-shield-lock me-1"></i> Performance metrics and evaluations remain on <a href="{{ route('admin.teachers-performance') }}">Teachers Performance</a>.
        </p>
    @endif
</div>
@endsection
