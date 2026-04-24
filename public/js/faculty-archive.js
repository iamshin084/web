document.addEventListener('DOMContentLoaded', function () {
    // Auto-dismiss flash alerts after 4 seconds
    document.querySelectorAll('.alert-dismissible').forEach(function (alert) {
        setTimeout(function () {
            var bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 4000);
    });

    // Retrieve confirm modal
    var retrieveModalEl = document.getElementById('retrieveModal');
    if (retrieveModalEl) {
        var retrieveModal = new bootstrap.Modal(retrieveModalEl);
        document.querySelectorAll('.retrieve-btn').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                var row = this.closest('tr');
                var name = row ? row.querySelector('td:first-child').textContent.trim() : 'this item';
                document.getElementById('retrieveModalText').textContent =
                    'Are you sure you want to retrieve "' + name + '"?';
                document.getElementById('confirmRetrieve').href = this.getAttribute('href');
                retrieveModal.show();
            });
        });
    }
});
