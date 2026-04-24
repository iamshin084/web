@php
    $adminPage = request()->route('page');
    $isAdministrator = (isset($_SESSION['account_type']) && (int) $_SESSION['account_type'] === 1)
        || (auth()->check() && (int) (auth()->user()->account_type ?? 0) === 1);
@endphp
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3>Navigation</h3>
    </div>

    <nav class="sidebar-nav">
        <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-house"></i>
            <span>Home</span>
        </a>
      
        <a href="{{ route('admin.manage-academic-years') }}" class="nav-item {{ request()->routeIs('admin.manage-academic-years') ? 'active' : '' }}">
            <i class="bi bi-calendar3"></i>
            <span>Manage Academic Years</span>
        </a>
        <a href="{{ route('admin.create-faculty-account') }}" class="nav-item {{ request()->routeIs('admin.create-faculty-account') ? 'active' : '' }}">
            <i class="bi bi-person-plus"></i>
            <span>Create Account</span>
        </a>
        <a href="{{ route('admin.manage-faculty') }}" class="nav-item {{ request()->routeIs('admin.manage-faculty') ? 'active' : '' }}">
            <i class="bi bi-people"></i>
            <span>Manage Faculty Accounts</span>
        </a>
        <a href="{{ route('admin.faculty-assignments') }}" class="nav-item {{ request()->routeIs('admin.faculty-assignments') ? 'active' : '' }}">
            <i class="bi bi-link-45deg"></i>
            <span>Faculty Assignments</span>
        </a>
        <a href="{{ route('admin.manage-programs') }}" class="nav-item {{ request()->routeIs('admin.manage-programs') ? 'active' : '' }}">
            <i class="bi bi-book"></i>
            <span>Manage Programs</span>
        </a>
        <a href="{{ route('admin.manage-academic-structure') }}" class="nav-item {{ request()->routeIs('admin.manage-academic-structure') ? 'active' : '' }}">
            <i class="bi bi-diagram-3"></i>
            <span>SHS Structure (Cluster &amp; Section)</span>
        </a>
        <a href="{{ route('admin.manage-rooms') }}" class="nav-item {{ request()->routeIs('admin.manage-rooms') ? 'active' : '' }}">
            <i class="bi bi-door-open"></i>
            <span>Manage Rooms</span>
        </a>
        <a href="{{ route('admin.manage-students') }}" class="nav-item {{ request()->routeIs('admin.manage-students') ? 'active' : '' }}">
            <i class="bi bi-people"></i>
            <span>Manage Students</span>
        </a>
        <a href="{{ route('admin.manage-lesson-approvals') }}" class="nav-item {{ request()->routeIs('admin.manage-lesson-approvals') ? 'active' : '' }}">
            <i class="bi bi-journal-check"></i>
            <span>Lesson approvals</span>
        </a>
        <a href="{{ route('admin.teachers-performance') }}" class="nav-item {{ request()->routeIs('admin.teachers-performance') ? 'active' : '' }}">
            <i class="bi bi-graph-up"></i>
            <span>Teachers Performance</span>
        </a>
        <a href="{{ route('admin.faculty-activity-logs') }}" class="nav-item {{ request()->routeIs('admin.faculty-activity-logs') ? 'active' : '' }}">
            <i class="bi bi-clock-history"></i>
            <span>Faculty activity logs</span>
        </a>
        <a href="{{ route('admin.manage-faculty-schedule') }}" class="nav-item {{ request()->routeIs('admin.manage-faculty-schedule') ? 'active' : '' }}">
            <i class="bi bi-calendar3"></i>
            <span>Faculty Schedules</span>
        </a>
        <a href="{{ route('admin.myfiles') }}" class="nav-item {{ request()->routeIs('admin.myfiles') ? 'active' : '' }}">
            <i class="bi bi-file-text"></i>
            <span>Files</span>
        </a>
        <a href="{{ route('admin.view-forms') }}" class="nav-item {{ request()->routeIs('admin.view-forms') ? 'active' : '' }}">
            <i class="bi bi-files"></i>
            <span>View Forms</span>
        </a>
        <a href="{{ route('admin.archive') }}" class="nav-item {{ request()->routeIs('admin.archive') ? 'active' : '' }}">
            <i class="bi bi-archive"></i>
            <span>Archive</span>
        </a>
        @if ($isAdministrator)
        <a href="https://sites.google.com/deped.gov.ph/projectinstantino-mara"
   target="_blank"
   rel="noopener noreferrer"
   class="nav-item external-link">
    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none"
         stroke="currentColor" stroke-width="2" stroke-linecap="round"
         stroke-linejoin="round" viewBox="0 0 24 24">
        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
        <polyline points="15 3 21 3 21 9"/>
        <line x1="10" y1="14" x2="21" y2="3"/>
    </svg>
    <span>INO-MARA</span>
</a>
    @endif
    </nav>

    <div class="sidebar-divider"></div>

    <div class="sidebar-section fixed">
        <h4>Quick Actions</h4>
        <a href="{{ route('admin.upload') }}" class="nav-item {{ request()->routeIs('admin.upload') ? 'active' : '' }}">
            <i class="bi bi-upload"></i>
            <span>Upload Files</span>
        </a>
        @if (isset($_SESSION['account_type']) && in_array((int) $_SESSION['account_type'], [1, 3], true))
            <a href="{{ route('admin.upload-forms') }}?forms=1" class="nav-item {{ request()->routeIs('admin.upload-forms') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-plus"></i>
                <span>Upload Forms</span>
            </a>
        @endif

        <a href="{{ route('admin.search') }}" class="nav-item {{ request()->routeIs('admin.search') ? 'active' : '' }}">
            <i class="bi bi-search"></i>
            <span>Search</span>
        </a>
    </div>
</aside>
