<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ !empty($forcePasswordChange) ? 'Set new password' : 'Login' }} - LEARNOVA++ | IMNHS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
    <a href="{{ url('/') }}" class="back-to-landing">
        <i class="bi bi-arrow-left"></i>
        <span>Back to Main Page</span>
    </a>

    <div class="page-scale">
        <div class="login-container">
            <div class="login-card">
                <div class="brand-section">
                    <div class="logo-container">
                        <img src="{{ asset('images/learnovalogo.png') }}" alt="LEARNOVA++" class="brand-logo">
                        <div class="brand-text">
                            <h1 class="brand-title">LEARNOVA++</h1>
                            <p class="brand-subtitle">LMS With AI-Driven Insights</p>
                        </div>
                    </div>
                    <p class="brand-description">
                        @if(!empty($forcePasswordChange))
                            Set a new password
                        @else
                            Faculty &amp; Admin Access Portal
                        @endif
                    </p>
                </div>

                @if (session('status'))
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                @if(!empty($forcePasswordChange))
                    <p style="font-size: 0.9rem; color: #64748b; margin-bottom: 1rem;">
                        Verification happens on this page after you sign in. Use <strong>Sign out</strong> below to return to the normal login form.
                    </p>

                    <form method="POST" action="{{ route('logout') }}" class="login-form" style="margin-bottom: 1rem;">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary" style="width: 100%;">
                            <i class="bi bi-box-arrow-left"></i>
                            <span class="btn-text">Sign out (back to login)</span>
                        </button>
                    </form>

                    @if ($hasEmail)
                        <form method="POST" action="{{ route('password.force.send-otp') }}" class="login-form" style="margin-bottom: 1rem;">
                            @csrf
                            <p style="font-size: 0.9rem; color: #64748b; margin-bottom: 0.75rem;">
                                We will send a 6-digit code to <strong>{{ $maskedEmail }}</strong>
                            </p>
                            <button type="submit" class="btn btn-primary" style="width: 100%;">
                                <i class="bi bi-envelope"></i>
                                <span class="btn-text">Send verification code</span>
                            </button>
                        </form>
                    @else
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle"></i>
                            <span>No email on file. Contact your administrator to add an email before you can continue.</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.force.update') }}" class="login-form" id="forcePasswordForm">
                        @csrf
                        @method('PUT')

                        <div class="form-group">
                            <label for="otp" class="form-label">Verification code</label>
                            <div class="input-group">
                                <input
                                    type="text"
                                    id="otp"
                                    name="otp"
                                    class="form-input"
                                    placeholder="6-digit code from email"
                                    inputmode="numeric"
                                    pattern="[0-9]{6}"
                                    maxlength="6"
                                    autocomplete="one-time-code"
                                    value="{{ old('otp') }}"
                                    @disabled(!$hasEmail)
                                >
                                <i class="bi bi-shield-lock input-icon"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="password" class="form-label">New password</label>
                            <div class="input-group">
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-input"
                                    placeholder="At least 8 characters"
                                    required
                                    minlength="8"
                                    autocomplete="new-password"
                                    @disabled(!$hasEmail)
                                >
                                <i class="bi bi-lock input-icon"></i>
                                <button type="button" class="password-toggle" id="passwordToggle" title="Toggle password visibility">
                                    <i class="bi bi-eye" id="passwordIcon"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="password_confirmation" class="form-label">Confirm new password</label>
                            <div class="input-group">
                                <input
                                    type="password"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    class="form-input"
                                    placeholder="Repeat new password"
                                    required
                                    minlength="8"
                                    autocomplete="new-password"
                                    @disabled(!$hasEmail)
                                >
                                <i class="bi bi-lock input-icon"></i>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" id="submitBtn" @disabled(!$hasEmail)>
                            <i class="bi bi-check2-circle"></i>
                            <span class="btn-text">Save new password</span>
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('login') }}" class="login-form" id="loginForm">
                        @csrf
                        <div class="form-group">
                            <label for="login" class="form-label">Username or Email</label>
                            <div class="input-group">
                                <input
                                    type="text"
                                    id="login"
                                    name="login"
                                    class="form-input"
                                    placeholder="Enter your username or email"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    value="{{ old('login') }}"
                                >
                                <i class="bi bi-person input-icon"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-input"
                                    placeholder="Enter your password"
                                    required
                                    autocomplete="current-password"
                                >
                                <i class="bi bi-lock input-icon"></i>
                                <button type="button" class="password-toggle" id="passwordToggle" title="Toggle password visibility">
                                    <i class="bi bi-eye" id="passwordIcon"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" id="loginBtn">
                            <i class="bi bi-box-arrow-in-right"></i>
                            <span class="btn-text">Sign In</span>
                        </button>
                    </form>

                    <p class="text-center mt-3 mb-0" style="font-size: 0.9rem;">
                        <a href="{{ route('faculty.forgot-password') }}" style="color: #2563eb; text-decoration: none;">
                            Forgot password?
                        </a>
                    </p>
                @endif
            </div>
        </div>
    </div>

    <script>
        (function () {
            const passwordToggle = document.getElementById('passwordToggle');
            const passwordInput = document.getElementById('password');
            const passwordIcon = document.getElementById('passwordIcon');
            if (passwordToggle && passwordInput && passwordIcon) {
                passwordToggle.addEventListener('click', function() {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);

                    if (type === 'text') {
                        passwordIcon.classList.remove('bi-eye');
                        passwordIcon.classList.add('bi-eye-slash');
                        passwordToggle.setAttribute('title', 'Hide password');
                    } else {
                        passwordIcon.classList.remove('bi-eye-slash');
                        passwordIcon.classList.add('bi-eye');
                        passwordToggle.setAttribute('title', 'Show password');
                    }
                });
            }

            const loginForm = document.getElementById('loginForm');
            if (loginForm) {
                loginForm.addEventListener('submit', function() {
                    const loginBtn = document.getElementById('loginBtn');
                    if (loginBtn) {
                        loginBtn.classList.add('btn-loading');
                        loginBtn.disabled = true;
                        loginBtn.innerHTML = '';
                    }
                });
            }

            const forcePasswordForm = document.getElementById('forcePasswordForm');
            if (forcePasswordForm) {
                forcePasswordForm.addEventListener('submit', function() {
                    const submitBtn = document.getElementById('submitBtn');
                    if (submitBtn) {
                        submitBtn.classList.add('btn-loading');
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '';
                    }
                });
            }
        })();
    </script>
</body>
</html>
