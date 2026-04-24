@php
    $active = $active_nav ?? '';
    $ay = (int) ($selected_ay_id ?? 0);
    $ayParam = $ay > 0 ? '?ay_id=' . $ay : '';
    $aiOpen = in_array($active, ['ai-tutor', 'ai-checker', 'quiz-generator', 'proficiency', 'validate-ai', 'remedial', 'test-bank'], true);
@endphp
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header"><h3>Navigation</h3></div>

    <nav class="sidebar-nav">
        <a href="{{ route('faculty.user-dashboard') }}" class="nav-item {{ $active === 'home' ? 'active' : '' }}"><i class="bi bi-house"></i><span>Home</span></a>
        <a href="{{ route('faculty.my-schedule') }}" class="nav-item {{ $active === 'my-schedule' ? 'active' : '' }}"><i class="bi bi-calendar-week"></i><span>My Schedule</span></a>
        <a href="{{ route('faculty.manage-class') }}" class="nav-item {{ $active === 'manage-class' ? 'active' : '' }}"><i class="bi bi-people"></i><span>Manage Class</span></a>
        <a href="{{ route('faculty.online-class-records') }}" class="nav-item {{ $active === 'online-class-records' ? 'active' : '' }}"><i class="bi bi-camera-video"></i><span>Online Class Records</span></a>
        <a href="{{ route('faculty.content') }}" class="nav-item {{ $active === 'content' ? 'active' : '' }}"><i class="bi bi-journal-bookmark-fill"></i><span>Content Management</span></a>
        <a href="{{ route('faculty.submissions') }}" class="nav-item {{ $active === 'submissions' ? 'active' : '' }}"><i class="bi bi-inbox"></i><span>Submissions</span></a>
        <a href="{{ route('faculty.my-files', $ay > 0 ? ['ay_id' => $ay] : []) }}" class="nav-item {{ $active === 'myfiles' ? 'active' : '' }}"><i class="bi bi-file-text"></i><span>My Files</span></a>
        <a href="{{ route('faculty.view-forms') }}" class="nav-item {{ $active === 'view-forms' ? 'active' : '' }}"><i class="bi bi-files"></i><span>View Forms</span></a>
        <a href="{{ route('faculty.archive', $ay > 0 ? ['ay_id' => $ay] : []) }}" class="nav-item {{ $active === 'archive' ? 'active' : '' }}"><i class="bi bi-archive"></i><span>My Archive</span></a>

        <div class="sidebar-divider"></div>

        {{-- AI Tools (collapsible dropdown) --}}
        <div class="nav-group">
            <button class="nav-item nav-group-toggle {{ $aiOpen ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#facultyAiTools" aria-expanded="{{ $aiOpen ? 'true' : 'false' }}" aria-controls="facultyAiTools">
                <span class="nav-group-label"><i class="bi bi-stars"></i><span>AI Tools</span></span>
                <i class="bi bi-chevron-down nav-group-arrow"></i>
            </button>
            <div class="collapse nav-group-menu {{ $aiOpen ? 'show' : '' }}" id="facultyAiTools">
                <a href="{{ route('faculty.ai-tutor') }}" class="nav-item nav-subitem {{ $active === 'ai-tutor' ? 'active' : '' }}"><i class="bi bi-robot"></i><span>AI Tutor</span></a>
                <a href="{{ route('faculty.ai-checker') }}" class="nav-item nav-subitem {{ $active === 'ai-checker' ? 'active' : '' }}"><i class="bi bi-check-circle"></i><span>AI Checker</span></a>
                <a href="{{ route('faculty.quiz-generator') }}" class="nav-item nav-subitem {{ $active === 'quiz-generator' ? 'active' : '' }}"><i class="bi bi-magic"></i><span>Quiz Generator</span></a>
                <a href="{{ route('faculty.test-bank') }}" class="nav-item nav-subitem {{ $active === 'test-bank' ? 'active' : '' }}"><i class="bi bi-database"></i><span>Test Bank</span></a>
                <a href="{{ route('faculty.proficiency-analyzer') }}" class="nav-item nav-subitem {{ $active === 'proficiency' ? 'active' : '' }}"><i class="bi bi-graph-up-arrow"></i><span>Proficiency Analyzer</span></a>
                <a href="{{ route('faculty.validate-ai-content') }}" class="nav-item nav-subitem {{ $active === 'validate-ai' ? 'active' : '' }}"><i class="bi bi-hourglass-split"></i><span>AI queue (admin approves)</span></a>
                <a href="{{ route('faculty.faculty-remedial') }}" class="nav-item nav-subitem {{ $active === 'remedial' ? 'active' : '' }}"><i class="bi bi-journal-bookmark"></i><span>Remedial Portal</span></a>
            </div>
        </div>

        <div class="sidebar-divider"></div>

        {{-- Quick Actions (flat list, no dropdown) --}}
        <div class="sidebar-section-label">Quick Actions</div>
        @if(!empty($show_create_folder))
            <a href="#" class="nav-item {{ $active === 'create-folder' ? 'active' : '' }}" data-bs-toggle="modal" data-bs-target="#createFolderModal"><i class="bi bi-folder-plus"></i><span>Create Folder</span></a>
        @else
            <a href="{{ route('faculty.user-dashboard') }}#createFolder" class="nav-item {{ $active === 'create-folder' ? 'active' : '' }}"><i class="bi bi-folder-plus"></i><span>Create Folder</span></a>
        @endif
        <a href="{{ route('faculty.upload') }}" class="nav-item {{ $active === 'upload' ? 'active' : '' }}"><i class="bi bi-upload"></i><span>Upload Files</span></a>
        <a href="{{ route('faculty.search') }}" class="nav-item {{ $active === 'search' ? 'active' : '' }}"><i class="bi bi-search"></i><span>Search</span></a>
    </nav>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

