@php
    $user_name           = $user_name       ?? 'Faculty';
    $profile_picture     = $profile_picture ?? null;
    $account_type        = $account_type    ?? 2;
    $user_role           = $user_role       ?? 'Faculty';
    $user_department     = $user_department ?? '';
    $active_nav          = $active_nav      ?? '';
    $selected_ay_id      = $selected_ay_id  ?? 0;
    $show_create_folder  = $show_create_folder ?? false;
    $np = explode(' ', trim($user_name));
    $initials = count($np) >= 2
        ? strtoupper(substr($np[0],0,1).substr($np[count($np)-1],0,1))
        : strtoupper(substr($user_name,0,2));
@endphp
@yield('before_html')
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LEARNOVA++') – LEARNOVA++</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ asset('css/faculty-layout.css') }}">
    @yield('styles')
</head>
<body>
<div class="app-container" id="appContainer">

    {{-- ===== HEADER ===== --}}
    <header class="app-header">
        <div class="header-content">
            <div class="header-left">
                <button class="menu-toggle" id="menuToggle"><i class="bi bi-list"></i></button>
                <img src="{{ asset('images/learnovalogo.png') }}" alt="LEARNOVA++" class="logo">
                <div class="logo-text">
                    <h1>LEARNOVA++</h1>
                    <p>LMS with AI-Driven Insights</p>
                </div>
            </div>
            <div class="header-center">
                @hasSection('header_center')
                    @yield('header_center')
                @else
                    <form action="{{ route('faculty.search') }}" method="get" class="search-form">
                        <div class="search-input-group">
                            <i class="bi bi-search search-icon"></i>
                            <input type="text" name="q" placeholder="Search files..." class="search-input" value="{{ request('q') }}">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Search</button>
                    </form>
                @endif
            </div>
            <div class="header-right">
                {{-- Toggle must be a <button>; menu must be a sibling. Putting data-bs-toggle on a <div> that wraps the menu breaks navigation on dropdown-item links (Bootstrap 5). --}}
                <div class="dropdown header-user-dropdown">
                    <button type="button" class="user-info" id="facultyHeaderUserMenu" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" aria-controls="facultyHeaderUserMenuList">
                        <div class="user-avatar">
                            @if (!empty($profile_picture))
                                <img src="{{ asset('uploads/profile_pictures/' . $profile_picture) }}" class="user-avatar-img" alt="Avatar">
                            @else
                                {{ $initials }}
                            @endif
                        </div>
                        <div class="user-details">
                            <p class="user-name">{{ $user_name }}</p>
                            <p class="user-role">
                                {{ $account_type == 2 ? 'Faculty' : $user_role . ($user_department ? ' – ' . $user_department : '') }}
                            </p>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" id="facultyHeaderUserMenuList" aria-labelledby="facultyHeaderUserMenu">
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item logout-item" href="#" data-bs-toggle="modal" data-bs-target="#logoutModal">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </header>

    <div class="app-body">
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        @include('partials.faculty-sidebar', array_merge(
            [
                'active_nav'         => $active_nav,
                'selected_ay_id'     => $selected_ay_id,
                'show_create_folder' => $show_create_folder,
            ],
            $sidebarExtras ?? []
        ))

        <main class="main-content">
            @yield('content')
        </main>
    </div>

    {{-- Page-specific modals --}}
    @yield('modals')

    {{-- Logout Modal (shared) --}}
    <div class="modal fade" id="logoutModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-box-arrow-right me-2"></i>Confirm Logout</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to log out of your account?</p>
                    <p class="text-muted small">You'll need to log in again to access the system.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Cancel
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-box-arrow-right me-1"></i>Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>{{-- /.app-container --}}

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
@yield('scripts')
</body>
</html>
