document.addEventListener('DOMContentLoaded', function () {
    // Auto-dismiss flash alerts after 4 seconds
    document.querySelectorAll('.alert-dismissible').forEach(function (alert) {
        setTimeout(function () {
            var bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 4000);
    });

    // Admin: department → program filter
    var deptSelect = document.getElementById('department_id');
    var progSelect = document.getElementById('program_id');
    if (deptSelect && progSelect) {
        var progOptions = progSelect.querySelectorAll('option[data-school]');
        deptSelect.addEventListener('change', function () {
            var sel = this.value;
            progSelect.disabled = !sel;
            progSelect.value = '';
            progOptions.forEach(function (opt) {
                opt.style.display = (!sel || opt.getAttribute('data-school') === sel) ? '' : 'none';
            });
        });
    }
});
