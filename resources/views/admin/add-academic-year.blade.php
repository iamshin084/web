@extends('layouts.admin')

@section('title', 'Add Academic Year - LEARNOVA++')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/add-academic-year.css') }}">
@endpush

@section('content')
                {{-- Page heading --}}
                <div class="page-header">
                    <div class="page-title">
                        <h2><i class="bi bi-calendar-plus me-2"></i>Add Academic Year</h2>
                        <p>Create new academic year records for SHS Grade 11 and Grade 12</p>
                    </div>
                    <div class="page-actions">
                        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Home
                        </a>
                    </div>
                </div>

                {{-- Alerts --}}
                @if(!empty($success_message))
                    <div class="alert alert-success alert-dismissible fade show alert-auto-dismiss" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>{{ $success_message }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if(!empty($error_message))
                    <div class="alert alert-danger alert-dismissible fade show alert-auto-dismiss" role="alert">
                        <i class="bi bi-exclamation-circle-fill me-2"></i>{{ $error_message }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                {{-- Add Academic Year Form --}}
                <div class="form-container">
                    <h3 class="form-title"><i class="bi bi-plus-circle"></i> Add New Academic Year</h3>
                    <form method="POST" action="{{ route('admin.add-academic-year') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="academic_year" class="form-label">Academic Year</label>
                            <select class="form-select" id="academic_year" name="academic_year" required>
                                <option value="">Select Academic Year</option>
                                @foreach($academic_years as $year)
                                    <option value="{{ $year }}" {{ ($old_post['academic_year'] ?? '') === $year ? 'selected' : '' }}>
                                        {{ $year }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text text-muted">Format: Start Year–End Year (e.g. 2025-2026)</div>
                        </div>

                        <div class="mb-3">
                            <label for="grade_level" class="form-label">Grade Level</label>
                            <select class="form-select" id="grade_level" name="grade_level" required>
                                <option value="">Select Grade Level</option>
                                @foreach($grade_levels as $value => $label)
                                    <option value="{{ $value }}" {{ ($old_post['grade_level'] ?? '') == $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="start_date" class="form-label">Start Date <span class="text-muted fw-normal">(Optional)</span></label>
                                <input type="date" class="form-control" id="start_date" name="start_date"
                                       value="{{ $old_post['start_date'] ?? '' }}">
                                <div class="form-text text-muted">Leave empty to default to August 1.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="end_date" class="form-label">End Date <span class="text-muted fw-normal">(Optional)</span></label>
                                <input type="date" class="form-control" id="end_date" name="end_date"
                                       value="{{ $old_post['end_date'] ?? '' }}">
                                <div class="form-text text-muted">Leave empty to default to July 31.</div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i> Add Academic Year
                        </button>
                    </form>
                </div>

                {{-- Existing Academic Years Table --}}
                <div class="table-container">
                    <h3 class="table-title"><i class="bi bi-calendar3"></i> Existing Academic Years</h3>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Academic Year</th>
                                    @if($grade_column_exists)
                                        <th>Grade Level</th>
                                    @endif
                                    <th>Date Range</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($existing_years as $row)
                                    <tr>
                                        <td>{{ $row['id'] }}</td>
                                        <td>
                                            <span class="academic-year-badge">
                                                <i class="bi bi-calendar-check"></i>
                                                {{ $row['academic_year'] }}
                                            </span>
                                        </td>
                                        @if($grade_column_exists)
                                        <td>
                                            @if(isset($row['grade_level']) && $row['grade_level'] !== '')
                                                <span class="grade-badge {{ $row['grade_level'] == '11' ? 'grade-11' : 'grade-12' }}">
                                                    {{ $row['grade_level'] == '11' ? 'Grade 11 (SHS)' : 'Grade 12 (SHS)' }}
                                                </span>
                                            @else
                                                <span class="text-muted">Not specified</span>
                                            @endif
                                        </td>
                                        @endif
                                        <td>
                                            @if(!empty($row['start_date']) && !empty($row['end_date']))
                                                <span class="date-range">
                                                    {{ date('M d, Y', strtotime($row['start_date'])) }}
                                                    –
                                                    {{ date('M d, Y', strtotime($row['end_date'])) }}
                                                </span>
                                            @else
                                                <span class="text-muted">Not set</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php $status = $row['status'] ?? 'Active'; @endphp
                                            <span class="badge {{ $status === 'Archived' ? 'bg-secondary' : 'bg-success' }}">
                                                {{ $status }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($status !== 'Archived')
                                                <button type="button"
                                                        class="btn btn-outline-secondary btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#archiveModal"
                                                        data-ay-id="{{ $row['id'] }}"
                                                        data-ay-name="{{ e($row['academic_year']) }}"
                                                        data-grade-level="{{ $grade_column_exists && isset($row['grade_level']) && $row['grade_level'] !== '' ? ($row['grade_level'] == '11' ? 'Grade 11 (SHS)' : 'Grade 12 (SHS)') : 'Not specified' }}">
                                                    <i class="bi bi-archive me-1"></i>Archive
                                                </button>
                                            @else
                                                <a href="{{ route('admin.add-academic-year', ['action' => 'retrieve', 'id' => $row['id']]) }}"
                                                   class="btn btn-outline-success btn-sm">
                                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Retrieve
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $grade_column_exists ? 6 : 5 }}" class="no-data">
                                            No academic years found. Add your first academic year above.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

{{-- Archive Confirmation Modal --}}
<div class="modal fade" id="archiveModal" tabindex="-1" aria-labelledby="archiveModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="archiveModalLabel">
                    <i class="bi bi-archive me-2"></i>Archive Academic Year
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to archive <strong id="archiveAyName"></strong> for <strong id="archiveGradeLevel"></strong>?</p>
                <p class="text-muted small">Archived academic years can be retrieved later.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmArchive" class="btn btn-primary">
                    <i class="bi bi-archive me-1"></i>Yes, Archive
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>window.ADD_ACADEMIC_YEAR_URL = "{{ route('admin.add-academic-year') }}";</script>
<script src="{{ asset('js/add-academic-year.js') }}"></script>
@endpush
