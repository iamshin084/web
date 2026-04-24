@php $active_nav = 'my-schedule'; $show_create_folder = true; @endphp
@extends('layouts.faculty')

@section('title', 'My Schedule')

@section('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
<style>
* {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

:root {
    --primary: #10b981;
    --primary-dark: #059669;
    --primary-light: #d1fae5;
    --primary-soft: #a7f3d0;
    --secondary: #6366f1;
    --accent: #f59e0b;
    --gray-50: #f9fafb;
    --gray-100: #f3f4f6;
    --gray-200: #e5e7eb;
    --gray-300: #d1d5db;
    --gray-400: #9ca3af;
    --gray-500: #6b7280;
    --gray-600: #4b5563;
    --gray-700: #374151;
    --gray-800: #1f2937;
    --gray-900: #111827;
    --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

/* Modern Header */
.schedule-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.schedule-page-header h2 {
    font-size: 1.5rem;
    font-weight: 700;
    margin: 0;
    background: linear-gradient(135deg, var(--gray-800) 0%, var(--primary) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.schedule-page-header h2 i {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    font-size: 1.6rem;
}

.academic-badge {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: white;
    padding: 0.5rem 1.25rem;
    border-radius: 40px;
    font-size: 0.8rem;
    font-weight: 600;
    box-shadow: var(--shadow-sm);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.academic-badge i {
    font-size: 1rem;
}

/* Stats Cards */
.stats-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.stat-card {
    background: white;
    border-radius: 20px;
    padding: 0.85rem 1rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--gray-100);
    transition: all 0.3s;
    cursor: pointer;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
    border-color: var(--primary-light);
}

.stat-icon {
    width: 44px;
    height: 44px;
    background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary-soft) 100%);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    color: var(--primary);
}

.stat-info h3 {
    font-size: 1.4rem;
    font-weight: 700;
    margin: 0;
    color: var(--gray-800);
    line-height: 1.2;
}

.stat-info p {
    margin: 0;
    font-size: 0.7rem;
    color: var(--gray-500);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

/* View Toggle */
.view-toggle {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
    background: var(--gray-100);
    padding: 0.3rem;
    border-radius: 14px;
    width: fit-content;
}

.view-btn {
    padding: 0.5rem 1.2rem;
    border: none;
    background: transparent;
    border-radius: 11px;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--gray-500);
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.view-btn i {
    font-size: 1rem;
}

.view-btn.active {
    background: white;
    color: var(--primary);
    box-shadow: var(--shadow-sm);
}

/* Compact Timeline Grid */
.timeline-container {
    background: white;
    border-radius: 20px;
    overflow-x: auto;
    border: 1px solid var(--gray-100);
    box-shadow: var(--shadow-sm);
}

.timeline-grid {
    min-width: 750px;
}

.timeline-header {
    display: grid;
    grid-template-columns: 70px repeat(5, 1fr);
    background: var(--gray-50);
    border-bottom: 1px solid var(--gray-200);
}

.timeline-header-cell {
    padding: 0.75rem 0.3rem;
    font-weight: 600;
    font-size: 0.75rem;
    text-align: center;
    color: var(--gray-600);
    border-right: 1px solid var(--gray-200);
}

.timeline-row {
    display: grid;
    grid-template-columns: 70px repeat(5, 1fr);
    border-bottom: 1px solid var(--gray-100);
    min-height: 65px;
}

.timeline-row:hover {
    background: var(--gray-50);
}

.timeline-time {
    padding: 0.4rem;
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--gray-500);
    text-align: center;
    border-right: 1px solid var(--gray-200);
    background: var(--gray-50);
    display: flex;
    align-items: center;
    justify-content: center;
}

.timeline-cell {
    padding: 0.2rem;
    border-right: 1px solid var(--gray-100);
}

.class-event {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: white;
    border-radius: 10px;
    padding: 0.4rem 0.5rem;
    cursor: pointer;
    transition: all 0.2s;
    height: 100%;
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
}

.class-event:hover {
    transform: translateY(-1px);
    box-shadow: var(--shadow-md);
}

.event-code {
    font-size: 0.65rem;
    font-weight: 700;
    opacity: 0.9;
}

.event-name {
    font-size: 0.6rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    opacity: 0.85;
}

/* Compact Calendar */
.calendar-container {
    background: white;
    border-radius: 20px;
    padding: 0.75rem;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--gray-100);
}

#calendar {
    max-height: 550px;
}

.fc {
    --fc-border-color: var(--gray-200);
    --fc-button-bg-color: white;
    --fc-button-border-color: var(--gray-300);
    --fc-button-hover-bg-color: var(--gray-50);
    --fc-button-active-bg-color: var(--primary);
    --fc-button-active-border-color: var(--primary);
    --fc-today-bg-color: var(--primary-light);
    --fc-now-indicator-color: var(--primary);
    font-size: 0.8rem;
}

.fc .fc-toolbar {
    margin-bottom: 0.75rem !important;
}

.fc .fc-toolbar-title {
    font-size: 1rem !important;
    font-weight: 700 !important;
    color: var(--gray-700);
}

.fc .fc-button {
    padding: 0.3rem 0.7rem !important;
    font-size: 0.7rem !important;
    border-radius: 8px !important;
    background: white !important;
    border: 1px solid var(--gray-200) !important;
    color: var(--gray-600) !important;
    box-shadow: none !important;
}

.fc .fc-button:hover {
    background: var(--gray-50) !important;
    border-color: var(--primary) !important;
    color: var(--primary) !important;
}

.fc .fc-button-primary:not(:disabled).fc-button-active {
    background: var(--primary) !important;
    border-color: var(--primary) !important;
    color: white !important;
}

.fc .fc-col-header-cell {
    background: var(--gray-50);
    padding: 0.5rem 0;
}

.fc .fc-col-header-cell-cushion {
    font-weight: 600;
    font-size: 0.7rem;
    color: var(--gray-600);
}

.fc .fc-timegrid-slot-label-cushion {
    font-size: 0.65rem;
    font-weight: 500;
    color: var(--gray-400);
}

.fc-event {
    border-radius: 8px !important;
    padding: 2px 6px !important;
    font-size: 0.7rem !important;
    cursor: pointer;
}

.fc-event .fc-event-title {
    font-weight: 600;
}

/* Reminders List */
.reminders-list {
    margin-top: 0.75rem;
    background: white;
    border-radius: 16px;
    border: 1px solid var(--gray-100);
    overflow: hidden;
}

.reminder-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.6rem 0.8rem;
    border-bottom: 1px solid var(--gray-100);
    cursor: pointer;
    transition: background 0.2s;
}

.reminder-item:hover {
    background: var(--gray-50);
}

.reminder-color {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    margin-right: 0.6rem;
}

.reminder-title {
    flex: 1;
    font-size: 0.8rem;
    font-weight: 500;
    color: var(--gray-700);
}

.reminder-date {
    font-size: 0.65rem;
    color: var(--gray-400);
    display: flex;
    align-items: center;
    gap: 0.3rem;
}

/* Mobile List */
.list-container {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.day-group {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    border: 1px solid var(--gray-100);
}

.day-header {
    background: var(--gray-50);
    padding: 0.75rem 1rem;
    font-weight: 600;
    font-size: 0.85rem;
    border-bottom: 1px solid var(--gray-200);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.mobile-class-card {
    border-left: 3px solid var(--primary);
    padding: 0.7rem;
    margin: 0.5rem;
    border-radius: 12px;
    background: white;
    cursor: pointer;
    transition: all 0.2s;
    box-shadow: var(--shadow-sm);
}

.mobile-class-card:hover {
    transform: translateX(4px);
}

.mobile-class-time {
    font-size: 0.65rem;
    color: var(--primary);
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.mobile-class-title {
    font-weight: 600;
    font-size: 0.8rem;
    color: var(--gray-700);
}

/* FAB Button */
.add-reminder-btn {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 52px;
    height: 52px;
    border-radius: 26px;
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: white;
    border: none;
    box-shadow: var(--shadow-lg);
    cursor: pointer;
    transition: all 0.3s;
    z-index: 100;
    display: flex;
    align-items: center;
    justify-content: center;
}

.add-reminder-btn:hover {
    transform: scale(1.05);
    box-shadow: var(--shadow-xl);
}

.add-reminder-btn i {
    font-size: 1.4rem;
}

/* Color Picker */
.color-picker {
    display: flex;
    gap: 0.5rem;
    margin-top: 0.5rem;
    flex-wrap: wrap;
}

.color-option {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.2s;
}

.color-option.selected {
    border-color: var(--gray-800);
    transform: scale(1.1);
    box-shadow: var(--shadow-sm);
}

/* Modal */
.modal-content {
    border-radius: 24px;
    border: none;
}

.modal-header {
    background: linear-gradient(135deg, var(--gray-50) 0%, white 100%);
    border-bottom: 1px solid var(--gray-200);
    padding: 1rem 1.25rem;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 2rem;
    background: white;
    border-radius: 20px;
}

.empty-state i {
    font-size: 3rem;
    color: var(--gray-300);
    margin-bottom: 0.75rem;
}

/* Responsive */
@media (max-width: 768px) {
    .stats-row {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.6rem;
    }
    
    .stat-card {
        padding: 0.6rem;
    }
    
    .stat-icon {
        width: 38px;
        height: 38px;
        font-size: 1.1rem;
    }
    
    .stat-info h3 {
        font-size: 1.2rem;
    }
    
    .view-toggle {
        width: 100%;
        justify-content: center;
    }
    
    .view-btn {
        flex: 1;
        justify-content: center;
        padding: 0.4rem 0.8rem;
        font-size: 0.7rem;
    }
    
    .timeline-container, .calendar-container {
        display: none;
    }
    
    .list-container {
        display: flex;
    }
    
    .add-reminder-btn {
        bottom: 20px;
        right: 20px;
        width: 48px;
        height: 48px;
    }
}

@media (min-width: 769px) {
    .timeline-container, .calendar-container {
        display: block;
    }
    
    .list-container {
        display: none;
    }
}
</style>
@endsection

@section('content')
<div class="content-wrapper">
    <div class="schedule-page-header">
        <h2>
            <i class="bi bi-calendar4-week"></i> My Schedule
        </h2>
        <div class="academic-badge">
            <i class="bi bi-calendar3"></i> {{ $academic_year_name ?? 'Current Academic Year' }}
        </div>
    </div>

    @if (!$no_schedule)
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-journal-bookmark-fill"></i></div>
            <div class="stat-info"><h3>{{ $total_classes }}</h3><p>Classes</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-building"></i></div>
            <div class="stat-info"><h3>{{ $total_rooms }}</h3><p>Rooms</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-info"><h3>{{ count($schedule_data) }}</h3><p>Sessions</p></div>
        </div>
        <div class="stat-card" onclick="openReminderModal()">
            <div class="stat-icon"><i class="bi bi-bell-fill"></i></div>
            <div class="stat-info"><h3 id="reminderCount">0</h3><p>Reminders</p></div>
        </div>
    </div>

    <div class="view-toggle">
        <button class="view-btn active" data-view="timeline"><i class="bi bi-grid-3x3-gap-fill"></i> Timeline</button>
        <button class="view-btn" data-view="calendar"><i class="bi bi-calendar3"></i> Calendar</button>
        <button class="view-btn" data-view="list"><i class="bi bi-list-ul"></i> List</button>
    </div>

    <!-- Timeline View -->
    <div class="timeline-container" id="timelineView">
        <div class="timeline-grid">
            <div class="timeline-header">
                <div class="timeline-header-cell"><i class="bi bi-clock"></i> Time</div>
                @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'] as $day)
                    <div class="timeline-header-cell">{{ substr($day, 0, 3) }}</div>
                @endforeach
            </div>
            <div class="timeline-body">
                @php $timeSlots = []; for ($h = 7; $h <= 20; $h++) $timeSlots[] = sprintf('%02d:00', $h); @endphp
                @foreach ($timeSlots as $slotTime)
                    <div class="timeline-row">
                        <div class="timeline-time">{{ \Carbon\Carbon::createFromFormat('H:i', $slotTime)->format('g:i A') }}</div>
                        @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'] as $day)
                            @php
                                $dayClasses = $schedule_by_day[$day] ?? [];
                                $slotClasses = array_filter($dayClasses, function ($c) use ($slotTime) {
                                    $start = $c['start_time'] ?? ''; $end = $c['end_time'] ?? '';
                                    if (!$start || !$end) return false;
                                    $slotStart = strtotime($slotTime); $slotEnd = $slotStart + 3600;
                                    $classStart = strtotime($start); $classEnd = strtotime($end);
                                    return $classStart < $slotEnd && $classEnd > $slotStart;
                                });
                            @endphp
                            <div class="timeline-cell">
                                @foreach ($slotClasses as $class)
                                    <div class="class-event" onclick='showClassDetails(@json($class))'>
                                        <div class="event-code">{{ $class['course_code'] ?? 'Class' }}</div>
                                        <div class="event-name">{{ Str::limit($class['course_name'] ?? '', 20) }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Calendar View -->
    <div class="calendar-container" id="calendarView" style="display: none;">
        <div id="calendar"></div>
        <div class="reminders-list" id="remindersList">
            <div class="p-3 text-center text-muted"><i class="bi bi-bell-slash"></i> No reminders yet</div>
        </div>
    </div>

    <!-- Mobile List View -->
    <div class="list-container" id="listView" style="display: none;">
        @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $day)
            @php $dayClasses = $schedule_by_day[$day] ?? []; @endphp
            @if (!empty($dayClasses))
                <div class="day-group">
                    <div class="day-header"><i class="bi bi-calendar-day"></i> {{ $day }}</div>
                    <div>
                        @foreach ($dayClasses as $class)
                            <div class="mobile-class-card" onclick='showClassDetails(@json($class))'>
                                <div class="mobile-class-time">
                                    <i class="bi bi-clock"></i>
                                    {{ isset($class['start_time']) ? \Carbon\Carbon::parse($class['start_time'])->format('g:i A') : '' }}
                                    – {{ isset($class['end_time']) ? \Carbon\Carbon::parse($class['end_time'])->format('g:i A') : '' }}
                                </div>
                                <div class="mobile-class-title">{{ $class['course_code'] ?? '' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </div>
    @endif

    @if ($no_schedule)
        <div class="empty-state">
            <i class="bi bi-calendar-x"></i>
            <h4>No Schedule Found</h4>
            <p class="text-muted">Your teaching schedule will appear here once set up</p>
        </div>
    @endif
</div>

<!-- FAB Button -->
<button class="add-reminder-btn" onclick="openReminderModal()">
    <i class="bi bi-plus-lg"></i>
</button>

<!-- Reminder Modal -->
<div class="modal fade reminder-modal" id="reminderModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-bell-fill me-2 text-primary"></i> Add Reminder</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Title</label>
                    <input type="text" class="form-control" id="reminderTitle" placeholder="e.g., Submit grades, Faculty meeting">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea class="form-control" id="reminderDesc" rows="2" placeholder="Additional notes..."></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Date</label>
                        <input type="date" class="form-control" id="reminderDate">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Time</label>
                        <input type="time" class="form-control" id="reminderTime">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Color</label>
                    <div class="color-picker">
                        <div class="color-option selected" style="background: #10b981" data-color="#10b981"></div>
                        <div class="color-option" style="background: #ef4444" data-color="#ef4444"></div>
                        <div class="color-option" style="background: #f59e0b" data-color="#f59e0b"></div>
                        <div class="color-option" style="background: #3b82f6" data-color="#3b82f6"></div>
                        <div class="color-option" style="background: #8b5cf6" data-color="#8b5cf6"></div>
                        <div class="color-option" style="background: #ec4899" data-color="#ec4899"></div>
                        <div class="color-option" style="background: #06b6d4" data-color="#06b6d4"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveReminder()"><i class="bi bi-check-lg"></i> Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Class Details Modal -->
<div class="modal fade" id="classDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle-fill text-primary me-2"></i> Class Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3"><label class="text-muted small">COURSE</label><div class="fw-bold" id="modal_course">—</div></div>
                <div class="mb-3"><label class="text-muted small">SCHEDULE</label><div class="fw-bold" id="modal_schedule">—</div></div>
                <div class="mb-3"><label class="text-muted small">ROOM</label><div class="fw-bold" id="modal_room">—</div></div>
                <div class="mb-3"><label class="text-muted small">STUDENTS</label><div class="fw-bold" id="modal_students">—</div></div>
                <div><label class="text-muted small">SECTION</label><div class="fw-bold" id="modal_section">—</div></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Create Folder Modal -->
<div class="modal fade" id="createFolderModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-folder-plus me-2 text-primary"></i> Create Folder</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('faculty.my-schedule') }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Program</label>
                        <select name="program_id" class="form-select" required>
                            <option value="">Select program...</option>
                            @foreach ($programs as $program)
                                <option value="{{ $program['id'] }}">{{ $program['program_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Folder Name</label>
                        <input type="text" name="folder_name" class="form-control" required maxlength="100">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_folder" class="btn btn-primary">Create</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script>
    let calendar = null;
    let selectedColor = '#10b981';
    let currentReminders = [];
    
    function showClassDetails(classData) {
        document.getElementById('modal_course').textContent = (classData.course_code || classData.code || '—') + ' — ' + (classData.course_name || classData.name || '');
        document.getElementById('modal_room').textContent = classData.room || '—';
        document.getElementById('modal_students').textContent = classData.student_count || classData.students || '—';
        document.getElementById('modal_section').textContent = classData.section || '—';
        
        if (classData.start_time || classData.start) {
            const start = classData.start_time || classData.start;
            const end = classData.end_time || classData.end;
            if (start && end) {
                const s = new Date('1970-01-01T' + start);
                const e = new Date('1970-01-01T' + end);
                document.getElementById('modal_schedule').textContent = 
                    s.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) + ' – ' + 
                    e.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
            }
        }
        new bootstrap.Modal(document.getElementById('classDetailsModal')).show();
    }
    
    async function loadReminders() {
        try {
            const response = await fetch('/faculty/reminders');
            const events = await response.json();
            currentReminders = events;
            
            if (calendar) {
                const classEvents = calendar.getEvents().filter(e => e.extendedProps.is_class);
                calendar.removeAllEvents();
                calendar.addEventSource(classEvents);
                calendar.addEventSource(events);
            }
            
            const remindersList = document.getElementById('remindersList');
            if (remindersList) {
                if (events.length > 0) {
                    remindersList.innerHTML = `
                        <div class="px-3 py-2 bg-light border-bottom"><strong><i class="bi bi-bell-fill me-1"></i> My Reminders</strong></div>
                        ${events.map(rem => `
                            <div class="reminder-item" onclick="editReminder(${rem.id})">
                                <div style="display: flex; align-items: center; flex: 1;">
                                    <div class="reminder-color" style="background: ${rem.color || '#10b981'}"></div>
                                    <div class="reminder-title">${escapeHtml(rem.title)}</div>
                                </div>
                                <div class="reminder-date"><i class="bi bi-calendar3"></i> ${new Date(rem.start).toLocaleDateString()}</div>
                            </div>
                        `).join('')}
                    `;
                } else {
                    remindersList.innerHTML = '<div class="p-3 text-center text-muted"><i class="bi bi-bell-slash"></i> No reminders yet. Tap + to add</div>';
                }
            }
            document.getElementById('reminderCount').textContent = events.length;
        } catch(e) { console.error(e); }
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function openReminderModal() {
        document.getElementById('reminderTitle').value = '';
        document.getElementById('reminderDesc').value = '';
        document.getElementById('reminderDate').value = new Date().toISOString().split('T')[0];
        document.getElementById('reminderTime').value = '';
        selectedColor = '#10b981';
        document.querySelectorAll('.color-option').forEach(opt => {
            opt.classList.remove('selected');
            if (opt.dataset.color === '#10b981') opt.classList.add('selected');
        });
        new bootstrap.Modal(document.getElementById('reminderModal')).show();
    }
    
    async function saveReminder() {
        const title = document.getElementById('reminderTitle').value.trim();
        if (!title) { alert('Please enter a title'); return; }
        
        const data = {
            title: title,
            description: document.getElementById('reminderDesc').value,
            reminder_date: document.getElementById('reminderDate').value,
            reminder_time: document.getElementById('reminderTime').value || null,
            color: selectedColor
        };
        
        try {
            const response = await fetch('/faculty/reminders', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify(data)
            });
            if (response.ok) {
                bootstrap.Modal.getInstance(document.getElementById('reminderModal')).hide();
                await loadReminders();
            }
        } catch(e) { console.error(e); }
    }
    
    async function editReminder(id) {
        // Optional: implement edit functionality
        alert('Edit reminder feature coming soon!');
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.color-option').forEach(opt => {
            opt.addEventListener('click', function() {
                document.querySelectorAll('.color-option').forEach(o => o.classList.remove('selected'));
                this.classList.add('selected');
                selectedColor = this.dataset.color;
            });
        });
        
        document.getElementById('reminderDate').valueAsDate = new Date();
        
        const calendarEl = document.getElementById('calendar');
        calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'timeGridWeek',
            headerToolbar: {
                left: 'prev,next',
                center: 'title',
                right: 'timeGridWeek'
            },
            slotMinTime: '07:00:00',
            slotMaxTime: '20:00:00',
            height: 450,
            nowIndicator: true,
            editable: false,
            selectable: true,
            eventClick: function(info) {
                if (info.event.extendedProps.is_class) {
                    showClassDetails(info.event.extendedProps.classData);
                } else {
                    editReminder(parseInt(info.event.id));
                }
            },
            select: function(info) {
                const dateStr = info.startStr.split('T')[0];
                const timeStr = info.startStr.split('T')[1]?.substring(0,5) || '';
                document.getElementById('reminderDate').value = dateStr;
                document.getElementById('reminderTime').value = timeStr;
                new bootstrap.Modal(document.getElementById('reminderModal')).show();
            }
        });
        calendar.render();
        
        // Add class schedule events
        const scheduleData = @json($schedule_data ?? []);
        const dayNumberMap = { 'Monday': 1, 'Tuesday': 2, 'Wednesday': 3, 'Thursday': 4, 'Friday': 5, 'Saturday': 6 };
        
        scheduleData.forEach(classItem => {
            calendar.addEvent({
                title: classItem.course_code || 'Class',
                daysOfWeek: [dayNumberMap[classItem.day_of_week] || 1],
                startTime: classItem.start_time || '08:00:00',
                endTime: classItem.end_time || '09:00:00',
                color: '#10b981',
                extendedProps: { is_class: true, classData: classItem }
            });
        });
        
        loadReminders();
        
        // View toggle
        const timelineView = document.getElementById('timelineView');
        const calendarView = document.getElementById('calendarView');
        const listView = document.getElementById('listView');
        const viewBtns = document.querySelectorAll('.view-btn');
        
        viewBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const view = this.dataset.view;
                viewBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                timelineView.style.display = 'none';
                calendarView.style.display = 'none';
                listView.style.display = 'none';
                if (view === 'timeline') timelineView.style.display = 'block';
                else if (view === 'calendar') calendarView.style.display = 'block';
                else if (view === 'list') listView.style.display = 'flex';
                if (view === 'calendar' && calendar) setTimeout(() => calendar.render(), 100);
            });
        });
        
        if (window.innerWidth < 768) {
            document.querySelector('.view-btn[data-view="list"]').click();
        }
    });
</script>
<script src="{{ asset('js/my-schedule.js') }}"></script>
@endsection