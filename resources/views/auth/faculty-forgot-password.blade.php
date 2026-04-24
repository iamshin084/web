<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Forgot password — Faculty | LEARNOVA++</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
    <a href="{{ route('login') }}" class="back-to-landing">
        <i class="bi bi-arrow-left"></i>
        <span>Back to login</span>
    </a>

    <div class="page-scale">
        <div class="login-container">
            <div class="login-card">
                <div class="brand-section">
                    <div class="logo-container">
                        <img src="{{ asset('images/learnovalogo.png') }}" alt="LEARNOVA++" class="brand-logo">
                        <div class="brand-text">
                            <h1 class="brand-title">LEARNOVA++</h1>
                            <p class="brand-subtitle">Faculty password reset</p>
                        </div>
                    </div>
                    <p class="brand-description">
                        @if ($step === 1)
                            Enter your registered email or mobile number. We will send a one-time code to your email.
                        @else
                            Enter the code from your email, then set a new password.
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

                @if ($step === 1)
                    <form method="POST" action="{{ route('faculty.forgot-password.send-otp') }}" class="login-form">
                        @csrf
                        <div class="form-group">
                            <label for="identifier" class="form-label">Email or mobile number</label>
                            <div class="input-group">
                                <input
                                    type="text"
                                    id="identifier"
                                    name="identifier"
                                    class="form-input"
                                    placeholder="Registered email or mobile (e.g. 09XXXXXXXXX)"
                                    required
                                    autocomplete="email"
                                    value="{{ old('identifier') }}"
                                    autofocus
                                >
                                <i class="bi bi-person-badge input-icon"></i>
                            </div>
                        </div>
                        <p style="font-size: 0.85rem; color: #64748b; margin: 0 0 1rem;">
                            The verification code is sent to your <strong>registered email</strong>. Mobile number is used only to find your account.
                        </p>
                        <button type="submit" class="btn btn-primary" id="sendOtpBtn">
                            <i class="bi bi-envelope"></i>
                            <span class="btn-text">Send verification code</span>
                        </button>
                    </form>
                @else
                    <p style="font-size: 0.9rem; color: #64748b; margin-bottom: 1rem;">
                        Code sent to <strong>{{ $maskedEmail !== '' ? $maskedEmail : 'your registered email' }}</strong>.
                        This code expires in <strong>{{ $otpTtlMinutes }} minutes</strong>. After that, use <strong>Resend code</strong> for a new one.
                    </p>

                    <div class="forgot-actions" role="group" aria-label="Verification code options">
                        <form method="POST" action="{{ route('faculty.forgot-password.resend') }}">
                            @csrf
                            <button type="submit" class="forgot-btn-resend">
                                <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                                <span>Resend code</span>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('faculty.forgot-password.cancel') }}" onsubmit="return confirm('Start over with a different email or phone?');">
                            @csrf
                            <button type="submit" class="forgot-btn-startover">
                                <i class="bi bi-arrow-left-circle" aria-hidden="true"></i>
                                <span>Start over</span>
                            </button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('faculty.forgot-password.complete') }}" class="login-form" id="resetForm">
                        @csrf
                        <div class="form-group">
                            <label for="otp" class="form-label">Verification code</label>
                            <div class="input-group">
                                <input
                                    type="text"
                                    id="otp"
                                    name="otp"
                                    class="form-input"
                                    placeholder="6-digit code"
                                    inputmode="numeric"
                                    pattern="[0-9]{6}"
                                    maxlength="6"
                                    autocomplete="one-time-code"
                                    value="{{ old('otp') }}"
                                    required
                                    autofocus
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
                                >
                                <i class="bi bi-lock input-icon"></i>
                                <button type="button" class="password-toggle" id="passwordToggle" title="Toggle password visibility" aria-label="Toggle password visibility">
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
                                >
                                <i class="bi bi-lock input-icon"></i>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary" id="resetSubmitBtn">
                            <i class="bi bi-check2-circle"></i>
                            <span class="btn-text">Reset password</span>
                        </button>
                    </form>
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
                passwordToggle.addEventListener('click', function () {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    if (type === 'text') {
                        passwordIcon.classList.remove('bi-eye');
                        passwordIcon.classList.add('bi-eye-slash');
                    } else {
                        passwordIcon.classList.remove('bi-eye-slash');
                        passwordIcon.classList.add('bi-eye');
                    }
                });
            }

            const sendOtpBtn = document.getElementById('sendOtpBtn');
            if (sendOtpBtn) {
                sendOtpBtn.closest('form')?.addEventListener('submit', function () {
                    sendOtpBtn.classList.add('btn-loading');
                    sendOtpBtn.disabled = true;
                    sendOtpBtn.innerHTML = '';
                });
            }

            const resetForm = document.getElementById('resetForm');
            const resetSubmitBtn = document.getElementById('resetSubmitBtn');
            if (resetForm && resetSubmitBtn) {
                resetForm.addEventListener('submit', function () {
                    resetSubmitBtn.classList.add('btn-loading');
                    resetSubmitBtn.disabled = true;
                    resetSubmitBtn.innerHTML = '';
                });
            }
        })();
    </script>
</body>
</html>
