@extends('layouts.admin')

@section('title', 'Manage Faculty Schedules - LEARNOVA++')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/manage-faculty-schedule.css') }}">
@endpush

@section('content')

                {{-- Page heading --}}
                <div class="page-header">
                    <div class="page-title">
                        <h2><i class="bi bi-calendar-week me-2"></i>Manage Faculty Schedules</h2>
                        <p>Generate and manage weekly teaching schedules for faculty members</p>
                    </div>
                    <div class="page-actions">
                        <a href="{{ route('admin.manage-faculty') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Faculty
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

                {{-- Generate Schedules Card --}}
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-gear-wide-connected"></i> Generate Schedules
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.manage-faculty-schedule') }}" class="row g-3 align-items-end">
                            @csrf
                            <input type="hidden" name="action" value="generate_schedules">
                            <div class="col-md-10">
                                <label class="form-label">Academic period</label>
                                <select name="academic_year_id" class="form-select" required @if(empty($academicYears)) disabled @endif>
                                    <option value="">Select school year and semester</option>
                                    @foreach($academicYears as $year)
                                        <option value="{{ (int)$year['id'] }}">{{ e($year['year_name']) }}</option>
                                    @endforeach
                                </select>
                                
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100" @if(empty($academicYears)) disabled @endif>
                                    <i class="bi bi-lightning-charge"></i> Generate
                                </button>
                            </div>
                        </form>
                        @if(empty($academicYears))
                            <div class="alert alert-warning mt-3 mb-0 py-2">
                                No academic year rows found. Add records under Manage Academic Years first.
                            </div>
                        @endif
                        <p class="info-tip mt-3 mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            This generates 40-hour weekly schedules for faculty (8 AM – 5 PM, Mon–Fri).
                            Existing generated slots for this same academic period are cleared first.
                        </p>
                    </div>
                </div>

                {{-- Faculty Weekly Schedules --}}
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-table"></i> Faculty Weekly Schedules
                    </div>
                    <div class="card-body p-0">
                        @if(empty($faculty_schedules))
                            <div class="empty-state">
                                <i class="bi bi-calendar-x"></i>
                                <h4>No Schedules Generated Yet</h4>
                                <p>Click "Generate" above to create faculty schedules based on active assignments.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="schedule-table">
                                    <thead>
                                        <tr>
                                            <th style="width:200px;">Faculty</th>
                                            <th>Monday</th>
                                            <th>Tuesday</th>
                                            <th>Wednesday</th>
                                            <th>Thursday</th>
                                            <th>Friday</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($faculty_schedules as $facultyName => $schedules)
                                        <tr>
                                            <td class="fw-semibold align-middle">{{ $facultyName }}</td>
                                            @foreach(['Monday','Tuesday','Wednesday','Thursday','Friday'] as $day)
                                                @php
                                                    $daySchedules = collect($schedules)->filter(fn($s) => ($s['day_of_week'] ?? '') === $day)->sortBy('start_time')->values();
                                                @endphp
                                                <td>
                                                    @forelse($daySchedules as $schedule)
                                                        <div class="schedule-card">
                                                            <div class="subject">{{ $schedule['subject'] ?? 'N/A' }}</div>
                                                            <div class="details">
                                                                {{ isset($schedule['start_time']) ? date('g:i A', strtotime($schedule['start_time'])) : '--:--' }}
                                                                –
                                                                {{ isset($schedule['end_time']) ? date('g:i A', strtotime($schedule['end_time'])) : '--:--' }}<br>
                                                                Section: {{ $schedule['section'] ?? 'N/A' }}<br>
                                                                Room: {{ $schedule['room'] ?? 'N/A' }}
                                                            </div>
                                                            <div class="actions">
                                                                <button class="btn btn-sm btn-outline-primary edit-schedule"
                                                                        data-schedule-id="{{ $schedule['schedule_id'] ?? '' }}"
                                                                        data-day="{{ $schedule['day_of_week'] ?? '' }}"
                                                                        data-start="{{ $schedule['start_time'] ?? '' }}"
                                                                        data-end="{{ $schedule['end_time'] ?? '' }}"
                                                                        data-room="{{ e($schedule['room'] ?? '') }}">
                                                                    <i class="bi bi-pencil"></i>
                                                                </button>
                                                                <a href="{{ route('admin.manage-faculty-schedule', ['delete_schedule' => $schedule['schedule_id'] ?? '']) }}"
                                                                   class="btn btn-sm btn-outline-danger btn-delete-schedule">
                                                                    <i class="bi bi-trash"></i>
                                                                </a>
                                                            </div>
                                                        </div>
                                                    @empty
                                                        <span class="text-muted small">—</span>
                                                    @endforelse
                                                </td>
                                            @endforeach
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

{{-- Edit Schedule Modal --}}
<div class="modal fade" id="editScheduleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Schedule Slot</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editScheduleForm">
                @csrf
                <input type="hidden" name="action"      value="update_schedule">
                <input type="hidden" name="schedule_id" id="edit_schedule_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Day of Week</label>
                        <select name="day_of_week" id="edit_day" class="form-select" required>
                            <option value="Monday">Monday</option>
                            <option value="Tuesday">Tuesday</option>
                            <option value="Wednesday">Wednesday</option>
                            <option value="Thursday">Thursday</option>
                            <option value="Friday">Friday</option>
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Start Time</label>
                            <input type="time" name="start_time" id="edit_start_time" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Time</label>
                            <input type="time" name="end_time" id="edit_end_time" class="form-control" required>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Room (optional)</label>
                        <select name="room" id="edit_room" class="form-select">
                            <option value="">— None —</option>
                            @foreach($rooms_catalog ?? [] as $rc)
                                @php
                                    $label = (string) ($rc['room_number'] ?? $rc['room_code'] ?? '');
                                    $bld = trim((string) ($rc['building'] ?? ''));
                                    if ($bld !== '') {
                                        $label .= ' · ' . $bld;
                                    }
                                @endphp
                                <option value="{{ e($rc['room_code'] ?? '') }}">{{ e($label) }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">From <a href="{{ route('admin.manage-rooms') }}">Manage Rooms</a>. Legacy values not in the list are kept when you save.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>window.MANAGE_FACULTY_SCHEDULE_URL = "{{ route('admin.manage-faculty-schedule') }}";</script>
@endsection

@push('scripts')
<script src="{{ asset('js/manage-faculty-schedule.js') }}"></script>
@endpush
