@extends('layouts.admin')

@section('title', 'Online Class Records | LEARNOVA++')

@section('app_container_class', 'online-class-records-page')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
        <div>
            <h1 class="h4 mb-1"><i class="bi bi-camera-video me-2"></i>Online Class Records</h1>
            <p class="text-muted mb-0 small">
                All meeting and recording links submitted by faculty for class schedules.
                @if (!empty($is_dean) && $is_dean)
                    <span class="text-body">(Filtered to your school.)</span>
                @endif
            </p>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Admin Home</a>
    </div>

    @if (!empty($success_message))
        <div class="alert alert-success alert-dismissible fade show">{{ $success_message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (!empty($error_message))
        <div class="alert alert-danger">{{ $error_message }}</div>
    @endif

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-semibold d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span><i class="bi bi-list-ul me-1"></i>All records</span>
            <form method="get" action="{{ route('admin.online-class-records') }}" class="row g-2 align-items-end flex-grow-1 justify-content-end" style="max-width: 42rem;">
                <div class="col-auto flex-grow-1" style="min-width: 10rem;">
                    <label class="form-label small mb-0 text-muted">Search</label>
                    <input type="search" name="q" class="form-control form-control-sm" placeholder="Faculty, subject, section, label, link…" value="{{ $ocr_search ?? '' }}" autocomplete="off">
                </div>
                <div class="col-auto">
                    <label class="form-label small mb-0 text-muted">Per page</label>
                    <select name="per_page" class="form-select form-select-sm" style="width: auto;">
                        @foreach ([10, 15, 25, 50] as $n)
                            <option value="{{ $n }}" {{ (int) ($ocr_per_page ?? 15) === $n ? 'selected' : '' }}>{{ $n }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i> Apply</button>
                    @if (!empty($ocr_search))
                        <a href="{{ route('admin.online-class-records') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                    @endif
                </div>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($records->total() === 0)
                <p class="text-muted p-3 mb-0">{{ !empty($ocr_search) ? 'No records match your search.' : 'No online class links yet.' }}</p>
            @else
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-bottom bg-light small text-muted">
                    <span>Showing {{ $records->firstItem() }}–{{ $records->lastItem() }} of {{ $records->total() }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Faculty</th>
                                <th>Subject</th>
                                <th>Section</th>
                                <th>Schedule</th>
                                <th>Label</th>
                                <th>Link</th>
                                <th>Added</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $r)
                                @php
                                    $st = $r['start_time'] ?? null;
                                    $timeLabel = $st ? \Carbon\Carbon::parse($st)->format('g:i A') : '';
                                @endphp
                                <tr>
                                    <td>{{ $r['faculty_name'] ?? '—' }}</td>
                                    <td>{{ $r['subject'] ?? '—' }}</td>
                                    <td>{{ $r['section'] ?? '—' }}</td>
                                    <td class="small">
                                        {{ $r['day_of_week'] ?? '—' }} {{ $timeLabel }}
                                        @if (!empty($r['room']))
                                            <div class="text-muted">{{ $r['room'] }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $r['title'] !== null && $r['title'] !== '' ? $r['title'] : '—' }}</td>
                                    <td class="small" style="max-width: 14rem;">
                                        <a href="{{ $r['link_url'] }}" target="_blank" rel="noopener noreferrer" class="text-break d-inline-block text-truncate" style="max-width: 100%;" title="{{ $r['link_url'] }}"><i class="bi bi-box-arrow-up-right me-1"></i>{{ \Illuminate\Support\Str::limit((string) ($r['link_url'] ?? ''), 36) }}</a>
                                    </td>
                                    <td class="small text-muted">{{ isset($r['created_at']) ? \Carbon\Carbon::parse($r['created_at'])->format('M j, Y g:i A') : '' }}</td>
                                    <td>
                                        <form method="post" action="{{ route('admin.online-class-records', request()->query()) }}" class="d-inline" onsubmit="return confirm('Delete this record?');">
                                            @csrf
                                            <input type="hidden" name="form_action" value="delete_record">
                                            <input type="hidden" name="record_id" value="{{ (int) ($r['id'] ?? 0) }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center px-3 py-3 border-top">
                    {{ $records->withQueryString()->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
