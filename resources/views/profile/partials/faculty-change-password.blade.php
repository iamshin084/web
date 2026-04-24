{{-- OTP step — faculty only (parent view is edit-faculty). --}}
<div class="section-title" style="margin-top:2rem;">Set a New Password (Required) <span class="text-danger">*</span></div>
<p class="text-muted small mb-3" style="font-size:.8125rem;margin-top:-0.5rem;">
    Enter your new password twice, then click <strong>Save</strong>. We will email you a code; enter it to finish changing your password.
</p>

<div id="facultyPwdRequestError" class="alert alert-danger py-2 px-3 mb-3 d-none" role="alert" style="font-size:.875rem;"></div>

<div class="row g-3">
    <div class="col-md-6">
        <label class="field-label" for="faculty_new_password">New password</label>
        <div class="pw-wrap">
            <input type="password" class="form-control" id="faculty_new_password" name="faculty_new_password" autocomplete="new-password" minlength="8">
            <button type="button" class="pw-toggle" aria-label="Show password" onclick="togglePw('faculty_new_password', this)"><i class="bi bi-eye"></i></button>
        </div>
    </div>
    <div class="col-md-6">
        <label class="field-label" for="faculty_new_password_confirmation">Confirm new password</label>
        <div class="pw-wrap">
            <input type="password" class="form-control" id="faculty_new_password_confirmation" name="faculty_new_password_confirmation" autocomplete="new-password" minlength="8">
            <button type="button" class="pw-toggle" aria-label="Show password" onclick="togglePw('faculty_new_password_confirmation', this)"><i class="bi bi-eye"></i></button>
        </div>
    </div>
</div>

<div class="action-row" style="border-top:none;padding-top:0;margin-top:1rem;">
    <button type="button" class="btn btn-primary" id="facultyPwdSaveBtn" data-request-url="{{ route('faculty.change-password.request-otp') }}">
        <span class="faculty-pwd-btn-idle"><i class="bi bi-shield-lock"></i> Save</span>
        <span class="faculty-pwd-btn-loading d-none"><span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Sending code…</span>
    </button>
</div>

<div class="modal fade" id="facultyChangePasswordOtpModal" tabindex="-1" aria-labelledby="facultyChangePasswordOtpTitle" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="facultyChangePasswordOtpTitle"><i class="bi bi-envelope-check me-2"></i>Enter verification code</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3" id="facultyOtpHint">Enter the 6-digit code we sent to your email.</p>
                @error('otp')
                    <div class="alert alert-danger py-2 mb-3" style="font-size:.875rem;">{{ $message }}</div>
                @enderror
                <form method="POST" action="{{ route('faculty.change-password.verify') }}" id="facultyPwdVerifyForm">
                    @csrf
                    <div class="field-group mb-3">
                        <label class="field-label" for="faculty_otp_input">One-time code</label>
                        <input type="text" class="form-control text-center" id="faculty_otp_input" name="otp"
                               inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"
                               placeholder="000000" required value="{{ old('otp') }}">
                    </div>
                    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="facultyPwdResendBtn" data-resend-url="{{ route('faculty.change-password.resend-otp') }}">
                            <i class="bi bi-arrow-repeat"></i> Resend code
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i> Verify &amp; update password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const saveBtn = document.getElementById('facultyPwdSaveBtn');
    const errBox = document.getElementById('facultyPwdRequestError');
    const modalEl = document.getElementById('facultyChangePasswordOtpModal');
    const otpHint = document.getElementById('facultyOtpHint');
    const resendBtn = document.getElementById('facultyPwdResendBtn');

    function csrfToken() {
        const m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') : '';
    }

    function setLoading(loading) {
        if (!saveBtn) return;
        const idle = saveBtn.querySelector('.faculty-pwd-btn-idle');
        const load = saveBtn.querySelector('.faculty-pwd-btn-loading');
        saveBtn.disabled = !!loading;
        if (idle) idle.classList.toggle('d-none', !!loading);
        if (load) load.classList.toggle('d-none', !loading);
    }

    function showRequestError(msg) {
        if (!errBox) return;
        errBox.textContent = msg || 'Something went wrong.';
        errBox.classList.remove('d-none');
    }

    function hideRequestError() {
        if (!errBox) return;
        errBox.classList.add('d-none');
        errBox.textContent = '';
    }

    if (saveBtn) {
        saveBtn.addEventListener('click', async function () {
            hideRequestError();
            const pw = document.getElementById('faculty_new_password');
            const cf = document.getElementById('faculty_new_password_confirmation');
            if (!pw || !cf) return;
            if (!pw.value || pw.value.length < 8) {
                showRequestError('Please enter a new password of at least 8 characters.');
                return;
            }
            if (pw.value !== cf.value) {
                showRequestError('New password and confirmation do not match.');
                return;
            }

            setLoading(true);
            try {
                const res = await fetch(saveBtn.getAttribute('data-request-url'), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        password: pw.value,
                        password_confirmation: cf.value,
                    }),
                });
                const data = await res.json().catch(function () { return {}; });
                if (!res.ok) {
                    const msg = data.message || (data.errors && (Object.values(data.errors)[0] && Object.values(data.errors)[0][0])) || 'Could not send verification code.';
                    showRequestError(typeof msg === 'string' ? msg : 'Validation failed.');
                    return;
                }
                if (data.masked_email && otpHint) {
                    otpHint.textContent = 'Enter the 6-digit code sent to ' + data.masked_email + ' (expires in ' + (data.expires_in_minutes || 5) + ' minutes).';
                }
                if (window.bootstrap && modalEl) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
                const otpInput = document.getElementById('faculty_otp_input');
                if (otpInput) otpInput.focus();
            } catch (e) {
                showRequestError('Network error. Try again.');
            } finally {
                setLoading(false);
            }
        });
    }

    if (resendBtn) {
        resendBtn.addEventListener('click', async function () {
            resendBtn.disabled = true;
            try {
                const res = await fetch(resendBtn.getAttribute('data-resend-url'), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: '{}',
                });
                const data = await res.json().catch(function () { return {}; });
                if (otpHint) {
                    otpHint.textContent = res.ok && data.message
                        ? data.message
                        : (data.message || 'Could not resend. Try Save again from your profile.');
                }
            } finally {
                resendBtn.disabled = false;
            }
        });
    }

    @if(session('open_faculty_pwd_otp') || $errors->has('otp'))
    if (window.bootstrap && modalEl) {
        document.addEventListener('DOMContentLoaded', function () {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    }
    @endif
})();
</script>
