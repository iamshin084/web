document.addEventListener('DOMContentLoaded', function () {

    // Mobile sidebar toggle
    const menuToggle     = document.getElementById('menuToggle');
    const appContainer   = document.getElementById('appContainer');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    if (menuToggle)     menuToggle.addEventListener('click', () => appContainer.classList.toggle('sidebar-active'));
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', () => appContainer.classList.remove('sidebar-active'));
    window.addEventListener('resize', () => { if (window.innerWidth > 768) appContainer.classList.remove('sidebar-active'); });

    // Auto-dismiss flash alerts after 4 seconds
    document.querySelectorAll('.alert-dismissible').forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 4000);
    });

    // Archive modal
    const archiveModalEl = document.getElementById('archiveModal');
    if (archiveModalEl) {
        const archiveModal = new bootstrap.Modal(archiveModalEl);
        document.querySelectorAll('.archive-btn').forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                document.getElementById('fileName').textContent = this.dataset.fileName;
                document.getElementById('fileId').value = this.dataset.fileId;
                archiveModal.show();
            });
        });
    }
});
