@php
    $__authUser = auth()->user();
    $user_name = $user_name ?? ($__authUser->name ?? 'User');
    if (! isset($user_role) && $__authUser) {
        $user_role = match ((int) ($__authUser->account_type ?? 0)) {
            3 => 'Principal',
            1 => 'Administrator',
            default => 'Administrator',
        };
    }
    $user_role = $user_role ?? 'Administrator';
    $user_data = $user_data ?? ($__authUser ? $__authUser->getAttributes() : []);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LEARNOVA++ — Admin')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-layout.css') }}">
    @stack('styles')
    @stack('head_scripts')
</head>
<body class="admin-body @yield('body_class')">
<div class="app-container admin-shell @yield('app_container_class')" id="appContainer">
    <header class="app-header">
        <div class="header-content">
            <div class="header-left">
                <i class="bi bi-list menu-toggle me-3" id="menuToggle" role="button" tabindex="0" aria-label="Open menu"></i>
                <img src="{{ asset('images/learnovalogo.png') }}" alt="LEARNOVA" class="logo">
                <div class="logo-text">
                    <h1>LEARNOVA++ | IMINHS</h1>
                    <p>Admin Portal</p>
                </div>
            </div>
            <div class="header-center">
                <form action="{{ route('admin.search') }}" method="get" class="search-form">
                    <div class="search-input-group">
                        <i class="bi bi-search search-icon" aria-hidden="true"></i>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search files, programs..." class="search-input" autocomplete="off">
                    </div>
                    <button type="submit" class="btn btn-primary search-btn">Search</button>
                </form>
            </div>
            <div class="header-right">
                <div class="dropdown header-user-dropdown">
                    <button type="button" class="user-info" id="adminHeaderUserMenu" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" aria-controls="adminHeaderUserMenuList">
                        <div class="user-avatar">
                            @php
                                $__pp = $user_data['profile_picture'] ?? '';
                                $__ppPath = $__pp !== '' ? public_path('uploads/profile_pictures/' . $__pp) : '';
                            @endphp
                            @if ($__pp !== '' && $__ppPath !== '' && is_file($__ppPath))
                                <img src="{{ asset('uploads/profile_pictures/' . $__pp) }}" alt="" class="user-avatar-img">
                            @else
                                {{ strtoupper(substr($user_name, 0, 1)) }}
                            @endif
                        </div>
                        <div class="user-details">
                            <span class="user-name">{{ $user_name }}</span>
                            <span class="user-role">{{ $user_role }}</span>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" id="adminHeaderUserMenuList" aria-labelledby="adminHeaderUserMenu">
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#logoutModal">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </header>

    <div class="mobile-search-bar">
        <form action="{{ route('admin.search') }}" method="get" class="search-form">
            <div class="search-input-group">
                <i class="bi bi-search search-icon" aria-hidden="true"></i>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search files, programs..." class="search-input" autocomplete="off">
            </div>
        </form>
    </div>

    <div class="app-body">
        @include('partials.admin-sidebar')
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <main class="main-content">
            <div class="content-wrapper">
                @yield('content')
            </div>
        </main>
    </div>

    @stack('outside_container')

    @include('partials.admin-logout-modal')
</div>

@hasSection('dashboard_page_data')
    @yield('dashboard_page_data')
@else
<script type="application/json" id="dashboard-page-data">{!! json_encode([
    'profileEditUrl' => route('profile.edit'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/dashboard.js') }}"></script>
@stack('scripts')
</body>
</html>
