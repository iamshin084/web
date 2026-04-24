function changeAcademicYear(ayId) {
    const currentUrl = new URL(window.location.href);
    if (ayId) {
        currentUrl.searchParams.set('ay_id', ayId);
    } else {
        currentUrl.searchParams.delete('ay_id');
    }
    window.location.href = currentUrl.toString();
}

document.addEventListener('DOMContentLoaded', function () {
    const menuToggle = document.getElementById('menuToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const appContainer = document.querySelector('.app-container');

    if (menuToggle && sidebarOverlay) {
        menuToggle.addEventListener('click', function () {
            appContainer.classList.toggle('sidebar-active');
        });

        sidebarOverlay.addEventListener('click', function () {
            appContainer.classList.remove('sidebar-active');
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 768) {
                appContainer.classList.remove('sidebar-active');
            }
        });
    }

    const logoutLink = document.querySelector('.logout-btn');
    if (logoutLink) {
        logoutLink.setAttribute('href', '#');
        logoutLink.setAttribute('data-bs-toggle', 'modal');
        logoutLink.setAttribute('data-bs-target', '#logoutModal');
    }

    const userDropdown = document.querySelector('.user-info.dropdown');
    if (userDropdown) {
        userDropdown.addEventListener('show.bs.dropdown', function () {
            if (window.innerWidth <= 768) {
                const dropdownMenu = this.querySelector('.dropdown-menu');
                const rect = this.getBoundingClientRect();
                const viewportHeight = window.innerHeight;
                if (rect.bottom + dropdownMenu.offsetHeight > viewportHeight) {
                    dropdownMenu.style.top = 'auto';
                    dropdownMenu.style.bottom = '100%';
                    dropdownMenu.style.marginTop = '0';
                    dropdownMenu.style.marginBottom = '0.5rem';
                }
            }
        });

        userDropdown.addEventListener('hide.bs.dropdown', function () {
            const dropdownMenu = this.querySelector('.dropdown-menu');
            dropdownMenu.style.top = '';
            dropdownMenu.style.bottom = '';
            dropdownMenu.style.marginTop = '';
            dropdownMenu.style.marginBottom = '';
        });
    }

    if (window.REQUIRE_PASSWORD_CHANGE) {
        var firstModal = new bootstrap.Modal(document.getElementById('firstChangeModal'));
        firstModal.show();

        document.getElementById('fp_submit').addEventListener('click', function () {
            var newPass = document.getElementById('fp_new').value;
            var confirmPass = document.getElementById('fp_confirm').value;
            var err = document.getElementById('fp_error');
            err.textContent = '';
            if (newPass.length < 8) { err.textContent = 'Password must be at least 8 characters.'; return; }
            if (newPass !== confirmPass) { err.textContent = 'Passwords do not match.'; return; }

            var fd = new FormData();
            fd.append('new_password', newPass);

            fetch(window.FIRST_CHANGE_PASSWORD_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: fd
            })
                .then(resp => resp.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        err.textContent = data.message || 'Failed to change password.';
                    }
                }).catch(() => {
                    err.textContent = 'Request failed.';
                });
        });
    }

    // ── Phase F1: auto-refresh the "Now" chip on today's class cards every 60s.
    // Cards already render with .is-now from PHP; we just re-evaluate based on
    // each card's data-start / data-end so the chip appears/disappears as time moves.
    (function tickNowChip() {
        var cards = document.querySelectorAll('.fd-today-card');
        if (!cards.length) return;
        function evaluate() {
            var now = new Date();
            var hh = String(now.getHours()).padStart(2, '0');
            var mm = String(now.getMinutes()).padStart(2, '0');
            var ss = String(now.getSeconds()).padStart(2, '0');
            var current = hh + ':' + mm + ':' + ss;
            cards.forEach(function (card) {
                var s = card.getAttribute('data-start');
                var e = card.getAttribute('data-end');
                if (!s || !e) return;
                var isNow = (s <= current && current < e);
                card.classList.toggle('is-now', isNow);
                var chip = card.querySelector('.fd-live-chip');
                if (isNow && !chip) {
                    var span = document.createElement('span');
                    span.className = 'fd-live-chip';
                    span.textContent = 'Now';
                    var time = card.querySelector('.fd-time');
                    if (time) time.appendChild(document.createTextNode(' '));
                    if (time) time.appendChild(span);
                } else if (!isNow && chip) {
                    chip.remove();
                }
            });
        }
        evaluate();
        setInterval(evaluate, 60000);
    })();
});