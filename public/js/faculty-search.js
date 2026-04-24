document.addEventListener('DOMContentLoaded', function () {
    // Auto-dismiss flash alerts after 4 seconds
    document.querySelectorAll('.alert-dismissible').forEach(function (alert) {
        setTimeout(function () {
            var bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 4000);
    });

    // Archive confirm modal
    var archiveModalEl = document.getElementById('archiveModal');
    if (archiveModalEl) {
        var archiveModal = new bootstrap.Modal(archiveModalEl);
        document.querySelectorAll('.archive-btn').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                document.getElementById('archiveModalText').textContent =
                    'Are you sure you want to archive "' + this.dataset.fileName + '"?';
                document.getElementById('confirmArchive').href =
                    '/archive?id=' + this.dataset.fileId + '&type=files&status=archived';
                archiveModal.show();
            });
        });
    }
});
