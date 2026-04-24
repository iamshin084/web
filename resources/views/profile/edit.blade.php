<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Profile — LEARNOVA++</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
    :root {
      --primary:        #096C47;
      --primary-dark:   #2a5c40;
      --primary-darker: #102c26;
      --card:           #fff;
      --fg:             #1a1a1a;
      --muted:          #ececf0;
      --muted-fg:       #717182;
      --border:         rgba(50,65,140,0.1);
      --border-s:       #e5e5e5;
      --input-bg:       #f3f3f5;
      --accent:         #e9ebef;
      --accent-fg:      #3F7D58;
      --foreground:     #1a1a1a;
      --radius:         .625rem;
      --shadow:         0 1px 3px rgba(0,0,0,.08);
      --shadow-lg:      0 10px 30px rgba(0,0,0,.12);
      --gold:           #FBD117;
      --muted-foreground: #717182;
      --accent-foreground: #3F7D58;
    }
    *, *::before, *::after { box-sizing: border-box; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      background: var(--muted);
      color: var(--fg);
      margin: 0;
      padding: 0;
      min-height: 100vh;
    }
    .app-header {
      background: var(--primary);
      padding: .75rem 1.5rem;
      position: fixed;
      top: 0; left: 0; right: 0;
      z-index: 100;
      border-bottom: 1px solid rgba(255,255,255,.1);
    }
    .header-content { display: flex; align-items: center; justify-content: space-between; }
    .header-left { display: flex; align-items: center; gap: .875rem; }
    .logo { height: 3.5rem; width: 3.5rem; border-radius: .5rem; object-fit: cover; flex-shrink: 0; }
    .logo-text h1 { color: var(--gold); font-size: 1.375rem; font-weight: 700; margin: 0; line-height: 1.2; letter-spacing: -.01em; }
    .logo-text p  { color: rgba(255,255,255,.85); font-size: .8125rem; margin: 0; line-height: 1.3; }

    /* User info */
    .user-info {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.5rem 1rem;
        border-radius: var(--radius);
        background-color: rgba(255, 255, 255, 0.15);
        cursor: pointer;
        position: relative;
    }
    .user-info.dropdown:hover { background-color: rgba(255,255,255,0.25); }
    .user-avatar {
        width: 2rem;
        height: 2rem;
        border-radius: 50%;
        background-color: var(--gold);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #000000;
        font-weight: 500;
        font-size: 0.875rem;
    }

    .user-info .dropdown-item.text-danger {
      color: #dc3545 !important;
    }

    .user-info .dropdown-item.text-danger:hover {
      background-color: rgba(220, 53, 69, 0.1);
      color: #dc3545 !important;
    }
    .user-avatar img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
    .user-details { display: flex; flex-direction: column; }
    .u-name { font-size: 0.875rem; font-weight: 500; color: #fff; margin: 0; line-height: 1.2; }
    .u-role { font-size: 0.75rem; color: rgba(255,255,255,.85); margin: 0; line-height: 1.2; }
    .user-info.dropdown { position: relative; display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 1rem; border-radius: var(--radius); background-color: rgba(255, 255, 255, 0.15); cursor: pointer; transition: all 0.2s ease; }
    .user-info .dropdown-menu { border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow-lg); background-color: var(--card); margin-top: 0.5rem; }
    .user-info .dropdown-item { display: flex; align-items: center; padding: 0.625rem 1rem; color: var(--foreground); text-decoration: none; transition: all 0.2s; font-size: 0.875rem; }
    .user-info .dropdown-item:hover { background-color: var(--accent); color: var(--accent-foreground); }
    .user-info .dropdown-item i { font-size: 0.875rem; width: 1rem; text-align: center; margin-right: 0.5rem; }

    @media (min-width: 769px) {
        .user-info.dropdown::after { content: "▼"; font-size: 0.6rem; margin-left: 0.25rem; color: rgba(255,255,255,0.7); transition: transform 0.2s ease; }
        .user-info.dropdown.show::after { transform: rotate(180deg); }
        .user-info .dropdown-menu { position: absolute; top: 100%; right: 0; left: auto; margin-top: 0.5rem; }
    }

    @media (max-width: 480px) {
        .u-text { display: none; }
        .logo-text p { display: none; }
        .logo-text h1 { font-size: 1.1rem; }
        .user-info { padding: .375rem .625rem; }
    }
    .page-wrapper { padding-top: 88px; padding-bottom: 2.5rem; min-height: 100vh; display: flex; flex-direction: column; align-items: center; }
    .alerts-wrap { width: 100%; max-width: 860px; padding: 1rem 1rem 0; }
    .alert { border-radius: var(--radius); font-size: .875rem; padding: .75rem 1rem; border: none; display: flex; align-items: center; gap: .5rem; margin-bottom: .625rem; }
    .alert-success { background: #d1fae5; color: #065f46; }
    .alert-danger  { background: #fee2e2; color: #991b1b; }
    .profile-card { width: 100%; max-width: 860px; margin: 1rem 1rem 0; background: var(--card); border-radius: .875rem; box-shadow: var(--shadow-lg); overflow: hidden; }
    .profile-hero { background: linear-gradient(135deg, #3F7D58 0%, #102c26 100%); padding: 2.25rem 2rem 0; text-align: center; display: flex; flex-direction: column; align-items: center; }
    .hero-name { color: #fff; font-size: 1.375rem; font-weight: 700; margin: 0 0 .2rem; line-height: 1.25; }
    .hero-role { color: rgba(255,255,255,.82); font-size: .9375rem; margin: 0 0 1rem; }
    .avatar-shelf { position: relative; margin-bottom: -44px; z-index: 2; }
    .profile-avatar-large { width: 88px; height: 88px; border-radius: 50%; border: 4px solid #fff; background: var(--gold); display: flex; align-items: center; justify-content: center; color: #000; font-size: 2rem; font-weight: 700; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,.18); }
    .profile-avatar-large img { width: 100%; height: 100%; object-fit: cover; }
    .camera-btn { position: absolute; bottom: 2px; right: -2px; width: 28px; height: 28px; border-radius: 50%; background: var(--gold); color: #000; border: 2px solid #fff; display: flex; align-items: center; justify-content: center; font-size: .75rem; cursor: pointer; box-shadow: var(--shadow); transition: transform .2s; }
    .camera-btn:hover { transform: scale(1.12); }
    .avatar-spacer { height: 56px; }
    .profile-body { padding: 1.5rem 2rem 2rem; }
    @media (max-width: 600px) { .profile-body { padding: 1.25rem 1.25rem 1.5rem; } .profile-card { margin: .75rem .75rem 0; } }
    .section-title { font-size: 1rem; font-weight: 600; color: var(--primary); margin: 0 0 1.25rem; padding-bottom: .625rem; border-bottom: 2px solid var(--accent); }
    .field-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem 1.25rem; }
    @media (max-width: 700px) { .field-grid { grid-template-columns: repeat(2,1fr); } }
    @media (max-width: 440px) { .field-grid { grid-template-columns: 1fr; } }
    .field-group { display: flex; flex-direction: column; gap: .375rem; }
    .field-label { font-size: .7rem; font-weight: 700; color: var(--muted-fg); text-transform: uppercase; letter-spacing: .06em; }
    .field-value { background: var(--input-bg); border: 1px solid var(--border-s); border-radius: var(--radius); padding: .6rem .875rem; font-size: .9375rem; font-weight: 500; color: var(--fg); min-height: 2.625rem; display: flex; align-items: center; }
    .form-control { background: var(--input-bg); border: 1px solid var(--border-s); border-radius: var(--radius); padding: .6rem .875rem; font-size: .9375rem; width: 100%; color: var(--fg); transition: border-color .2s, box-shadow .2s; height: 2.625rem; }
    .form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(63,125,88,.12); background: #fff; }
    .form-control:disabled { background: #ebebeb; color: var(--muted-fg); cursor: not-allowed; }
    .pw-wrap { position: relative; }
    .pw-wrap .form-control { padding-right: 2.75rem; }
    .pw-toggle { position: absolute; right: .75rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--muted-fg); cursor: pointer; padding: 0; font-size: 1rem; display: flex; align-items: center; }
    .info-note { background: #e0f2fe; border-left: 4px solid #38bdf8; border-radius: var(--radius); padding: .75rem 1rem; font-size: .875rem; color: #0369a1; display: flex; align-items: flex-start; gap: .5rem; margin-top: 1.25rem; }
    .info-note i { color: #0284c7; flex-shrink: 0; margin-top: .1rem; }
    .admin-note { background: #f0f7f3; border-left: 4px solid var(--primary); border-radius: var(--radius); padding: .75rem 1rem; font-size: .875rem; color: var(--fg); display: flex; gap: .5rem; margin-bottom: 1.25rem; }
    .admin-note i { color: var(--primary); flex-shrink: 0; margin-top: .1rem; }
    .action-row { display: flex; justify-content: flex-end; gap: .75rem; margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border-s); flex-wrap: wrap; }

    .btn { display: inline-flex; align-items: center; gap: .4rem; padding: .55rem 1.375rem; font-size: .9rem; font-weight: 500; border-radius: var(--radius); border: 1px solid transparent; cursor: pointer; transition: all .2s; text-decoration: none; white-space: nowrap; line-height: 1.4; }
    .btn-primary { background-color: var(--primary); color: #ffffff; border: 1px solid var(--primary); }
    .btn-primary:hover { background-color: var(--primary-dark); color: #ffffff; text-decoration: none; }
    .btn-ghost { background-color: transparent; color: var(--muted-fg); border: 1px solid var(--border-s); }
    .btn-ghost:hover { background-color: var(--accent); color: var(--accent-fg); border-color: var(--accent); text-decoration: none; }
    .btn:focus, .btn:active {  color: inherit; }
    .btn-ghost:active, .btn-ghost:focus { background-color: var(--accent); color: var(--accent-fg) !important; border-color: var(--accent); }
    .btn-primary:active, .btn-primary:focus { background-color: var(--primary-dark); color: #ffffff !important; border-color: var(--primary-dark); }

    .status-badge { display: inline-flex; align-items: center; gap: .35rem; padding: .3rem .75rem; border-radius: 2rem; font-size: .8125rem; font-weight: 600; }
    .status-active   { background: #d1fae5; color: #065f46; }
    .status-inactive { background: #fee2e2; color: #991b1b; }

    .modal         { z-index: 1200 !important; }
    .modal-backdrop { z-index: 1199 !important; }
    .modal-content { border-radius: var(--radius); border: 1px solid var(--border-s); box-shadow: var(--shadow-lg); background: var(--card); }
    .modal-header { background: var(--primary); color: #fff; border-bottom: 1px solid rgba(255,255,255,.1); border-radius: var(--radius) var(--radius) 0 0; padding: 1rem 1.5rem; }
    .modal-title  { font-weight: 600; font-size: 1rem; margin: 0; color: #fff; display: flex; align-items: center; gap: .5rem; }
    .modal-body   { padding: 1.5rem; font-size: .9375rem; }
    .modal-footer { border-top: 1px solid var(--border-s); padding: 1rem 1.5rem; background: var(--muted); border-radius: 0 0 var(--radius) var(--radius); display: flex; gap: .5rem; justify-content: flex-end; }
    .btn-close { filter: invert(1); opacity: .8; }
    .btn-close:hover { opacity: 1; }

    .file-upload-area { border: 2px dashed var(--border-s); border-radius: var(--radius); padding: 2rem; text-align: center; background: var(--muted); cursor: pointer; transition: all .2s; }
    .file-upload-area:hover { border-color: var(--primary); background: #e8f5ef; }
    .file-upload-icon { font-size: 2rem; color: var(--muted-fg); margin-bottom: .625rem; }
    .preview-container { margin-top: 1rem; text-align: center; }
    .preview-image { max-width: 180px; max-height: 180px; border-radius: var(--radius); border: 1px solid var(--border-s); }
    </style>
</head>
<body>
    <header class="app-header">
      <div class="header-content">
        <div class="header-left">
          <img src="{{ asset('images/learnovalogo.png') }}" alt="LEARNOVA++" class="logo">
          <div class="logo-text">
            <h1>LEARNOVA++ | IMINHS</h1>
            <p>LMS with AI-Driven Insights</p>
          </div>
        </div>

        <div class="user-info dropdown" data-bs-toggle="dropdown" aria-expanded="false">
          <div class="user-avatar">
            @php
                $profilePicPath = $user->profile_picture ? public_path('uploads/profile_pictures/' . $user->profile_picture) : '';
                $hasProfilePic = $profilePicPath !== '' && file_exists($profilePicPath);
            @endphp
            @if($hasProfilePic)
              <img src="{{ asset('uploads/profile_pictures/' . $user->profile_picture) }}" alt="Profile">
            @else
              {{ $initials }}
            @endif
          </div>
          <div class="u-text">
            <div class="user-details">
              <p class="u-name">{{ $user->name }}</p>
              <p class="u-role">{{ $role_label }}</p>
            </div>
          </div>

          <ul class="dropdown-menu dropdown-menu-end">
            <li>
                <a class="dropdown-item" href="{{ route('profile.edit') }}">
                    <i class="bi bi-person"></i> Profile
                </a>
            </li>
            <li><hr class="dropdown-divider my-1"></li>
            <li>
                <a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#logoutModal">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </li>
          </ul>
        </div>
      </div>
    </header>

    <div class="page-wrapper">
      <div class="alerts-wrap">
        @if(session('success_message'))
          <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i>
            {{ session('success_message') }}
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
          </div>
        @endif
        @if(session('error_message'))
          <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i>
            {{ session('error_message') }}
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
          </div>
        @endif
      </div>

      <div class="profile-card">
        <div class="profile-hero">
          <p class="hero-name">{{ $user->name }}</p>
          <p class="hero-role">{{ $role_label }}</p>
          <div class="avatar-shelf">
            <div style="position:relative;display:inline-block;">
              <div class="profile-avatar-large">
                @if(isset($user->profile_picture) && $user->profile_picture && $user->profile_picture !== '' && file_exists(public_path('uploads/profile_pictures/' . $user->profile_picture)))
                  <img src="{{ asset('uploads/profile_pictures/' . $user->profile_picture) }}" alt="Profile">
                @else
                  {{ $initials }}
                @endif
              </div>
              @if($can_edit_picture)
                <button type="button" class="camera-btn"
                        data-bs-toggle="modal" data-bs-target="#profilePictureModal"
                        title="Change photo">
                  <i class="bi bi-camera-fill"></i>
                </button>
              @endif
            </div>
          </div>
        </div>
        <div class="avatar-spacer"></div>

        <div class="profile-body">
          @if($is_edit_mode && $current_is_admin)
            <h3 class="section-title">Edit Profile</h3>
            <form method="POST" action="{{ route('profile.update') }}">
              @csrf
              @method('PATCH')
              <input type="hidden" name="user_id" value="{{ $user_id }}">

              <div class="field-grid">
                <div class="field-group">
                  <label class="field-label" for="name">Full Name</label>
                  <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="field-group">
                  <label class="field-label" for="email">Email Address</label>
                  <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                </div>
                <div class="field-group">
                  <label class="field-label" for="mobile_phone">Phone Number</label>
                  <input type="tel" class="form-control" id="mobile_phone" name="mobile_phone" value="{{ old('mobile_phone', $mobile_phone) }}" placeholder="e.g. 09XXXXXXXXX" maxlength="20">
                </div>
                <div class="field-group">
                  <label class="field-label">Department / School</label>
                  <input type="text" class="form-control" value="{{ $school_name }}" disabled>
                </div>
                <div class="field-group">
                  <label class="field-label">Program</label>
                  <input type="text" class="form-control" value="{{ $current_program_name }}" disabled>
                </div>
                <div class="field-group">
                  <label class="field-label" for="password">New Password</label>
                  <div class="pw-wrap">
                    <input type="password" class="form-control" id="password" name="password" placeholder="Leave blank to keep current">
                    <button type="button" class="pw-toggle" onclick="togglePw('password',this)"><i class="bi bi-eye"></i></button>
                  </div>
                </div>
                <div class="field-group">
                  <label class="field-label" for="confirm_password">Confirm Password</label>
                  <div class="pw-wrap">
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm new password">
                    <button type="button" class="pw-toggle" onclick="togglePw('confirm_password',this)"><i class="bi bi-eye"></i></button>
                  </div>
                </div>
              </div>

              <div class="info-note">
                <i class="bi bi-info-circle-fill"></i>
                Update your name, contact details, or password. Leave password fields empty to keep your current password.
              </div>

              <div class="action-row">
                <a href="{{ route('profile.edit') }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Changes</button>
              </div>
            </form>
          @elseif($is_edit_mode)
            <h3 class="section-title">Edit Profile</h3>
            <form method="POST" action="{{ route('profile.update') }}">
              @csrf
              @method('PATCH')
              <input type="hidden" name="user_id" value="{{ $user_id }}">

              <div class="field-grid" style="margin-bottom:1.25rem;">
                <div class="field-group">
                  <span class="field-label">Full Name</span>
                  <div class="field-value">{{ $user->name }}</div>
                </div>
                <div class="field-group">
                  <span class="field-label">Department / School</span>
                  <div class="field-value">{{ $school_name }}</div>
                </div>
                <div class="field-group">
                  <span class="field-label">Program</span>
                  <div class="field-value">{{ $current_program_name }}</div>
                </div>
              </div>

              <div class="field-grid">
                <div class="field-group">
                  <label class="field-label" for="email_fac">Email Address</label>
                  <input type="email" class="form-control" id="email_fac" name="email"
                         value="{{ old('email', $user->email) }}" required>
                </div>
                <div class="field-group">
                  <label class="field-label" for="mobile_phone_fac">Phone Number</label>
                  <input type="tel" class="form-control" id="mobile_phone_fac" name="mobile_phone"
                         value="{{ old('mobile_phone', $mobile_phone) }}" placeholder="e.g. 09XXXXXXXXX" maxlength="20">
                </div>
              </div>

              <div class="info-note">
                <i class="bi bi-info-circle-fill"></i>
                You can update your email address and phone number. Other profile details are managed by the administrator.
              </div>

              <div class="action-row">
                <a href="{{ route('profile.edit') }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Changes</button>
              </div>
            </form>
          @else
            <h3 class="section-title">Basic Information</h3>

            <div class="field-grid">
              <div class="field-group">
                <span class="field-label">Full Name</span>
                <div class="field-value">{{ $user->name }}</div>
              </div>
              <div class="field-group">
                <span class="field-label">Email Address</span>
                <div class="field-value">{{ $user->email }}</div>
              </div>

              <div class="field-group">
                <span class="field-label">Phone Number</span>
                <div class="field-value">{{ $mobile_phone !== '' ? $mobile_phone : '—' }}</div>
              </div>

              @if(! $current_is_admin)
                <div class="field-group">
                  <span class="field-label">Department / School</span>
                  <div class="field-value">{{ $school_name }}</div>
                </div>
                <div class="field-group">
                  <span class="field-label">Program</span>
                  <div class="field-value">{{ $current_program_name }}</div>
                </div>
              @endif

              @if($current_is_admin && $has_status)
                <div class="field-group">
                  <span class="field-label">Status</span>
                  <div class="field-value">
                    <span class="status-badge {{ ($user_status === 'Active') ? 'status-active' : 'status-inactive' }}">
                      <i class="bi bi-circle-fill" style="font-size:.45rem;"></i>
                      {{ $user_status }}
                    </span>
                  </div>
                </div>
              @endif
            </div>

            <div class="info-note">
              <i class="bi bi-info-circle-fill"></i>
              @if($current_is_admin)
                Click <strong>Edit Profile</strong> to update your name, email, phone, or password.
              @else
                To change your email or phone, click <strong>Edit Profile</strong> below.
              @endif
            </div>

            <div class="action-row">
              <a href="{{ $current_is_admin ? route('dashboard') : route('dashboard.user') }}" class="btn btn-ghost">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
              </a>

              <a href="{{ route('profile.edit') }}?edit=1" class="btn btn-primary">
                <i class="bi bi-pencil"></i> Edit Profile
              </a>
            </div>
          @endif
        </div>
      </div>
    </div>

    @if($can_edit_picture)
      <div class="modal fade" id="profilePictureModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title"><i class="bi bi-camera"></i> Change Profile Picture</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <form id="profilePictureForm" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PATCH')
                <input type="hidden" name="user_id" value="{{ $user_id }}">

                <div class="file-upload-area" onclick="document.getElementById('profile_picture').click()">
                  <div class="file-upload-icon"><i class="bi bi-cloud-arrow-up"></i></div>
                  <h6 style="font-weight:600;margin:0 0 .25rem;">Click to upload a photo</h6>
                  <p class="text-muted mb-0" style="font-size:.8125rem;">JPG, PNG or GIF — max 2MB</p>
                  <input type="file" id="profile_picture" name="profile_picture" accept="image/*"
                         style="display:none;" onchange="previewImage(this)">
                </div>

                <div class="preview-container" id="previewContainer" style="display:none;">
                  <p style="font-size:.8125rem;color:var(--muted-fg);margin-bottom:.5rem;">Preview</p>
                  <img id="previewImg" class="preview-image" src="" alt="Preview">
                </div>
              </form>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-primary"
                      onclick="document.getElementById('profilePictureForm').submit()">
                <i class="bi bi-upload"></i> Upload Photo
              </button>
            </div>
          </div>
        </div>
      </div>
    @endif

    <div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-box-arrow-right"></i> Confirm Logout</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <p style="margin:0 0 .25rem;">Are you sure you want to log out?</p>
            <p class="text-muted" style="font-size:.875rem;margin:0;">You'll need to log in again to access the system.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">
              <i class="bi bi-x-circle"></i> Cancel
            </button>

            <form method="POST" action="{{ route('logout') }}" style="margin:0;">
              @csrf
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-box-arrow-right"></i> Logout
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function togglePw(id, btn) {
      const f = document.getElementById(id);
      const i = btn.querySelector('i');
      if (f.type === 'password') {
        f.type = 'text';
        i.classList.replace('bi-eye', 'bi-eye-slash');
      } else {
        f.type = 'password';
        i.classList.replace('bi-eye-slash', 'bi-eye');
      }
    }

    function previewImage(input) {
      const c   = document.getElementById('previewContainer');
      const img = document.getElementById('previewImg');
      if (input.files && input.files[0]) {
        const r = new FileReader();
        r.onload = e => { img.src = e.target.result; c.style.display = 'block'; };
        r.readAsDataURL(input.files[0]);
      } else {
        c.style.display = 'none';
      }
    }

    document.addEventListener('DOMContentLoaded', function () {
      const dd = document.querySelector('.user-info.dropdown');
      if (dd) {
        dd.addEventListener('show.bs.dropdown', () => dd.classList.add('show'));
        dd.addEventListener('hide.bs.dropdown', () => dd.classList.remove('show'));
      }
    });
    </script>
</body>
</html>
