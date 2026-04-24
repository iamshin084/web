/**
 * my-schedule.js
 * Handles schedule grid interactions and sidebar toggle.
 * All dynamic URLs/data set via window.* in the Blade @section('scripts').
 */

function showClassDetails(code, name, room, start, end, students, section, type, units) {
    var modal = document.getElementById('classDetailsModal');
    if (!modal) return;

    document.getElementById('modal_course_code').textContent = code;
    document.getElementById('modal_course_name').textContent = name;
    document.getElementById('modal_room').textContent = room || '—';
    document.getElementById('modal_type').textContent = type || 'Lecture';
    document.getElementById('modal_section').textContent = section || '—';
    document.getElementById('modal_students').textContent = (students || 0) + ' students';
    document.getElementById('modal_units').textContent = (units || 0) + ' unit(s)';

    var formatTime = function (time) {
        if (!time) return '';
        var parts = time.split(':');
        var hour  = parseInt(parts[0], 10);
        var min   = parts[1] || '00';
        var ampm  = hour >= 12 ? 'PM' : 'AM';
        var disp  = (hour % 12) || 12;
        return disp + ':' + min + ' ' + ampm;
    };

    document.getElementById('modal_time').textContent = formatTime(start) + ' – ' + formatTime(end);

    var bsModal = new bootstrap.Modal(modal);
    bsModal.show();
}

document.addEventListener('DOMContentLoaded', function () {
    var menuToggle    = document.getElementById('menuToggle');
    var appContainer  = document.getElementById('appContainer');
    var sidebarOverlay = document.getElementById('sidebarOverlay');

    if (menuToggle && appContainer) {
        menuToggle.addEventListener('click', function () {
            appContainer.classList.toggle('sidebar-active');
        });
    }

    if (sidebarOverlay && appContainer) {
        sidebarOverlay.addEventListener('click', function () {
            appContainer.classList.remove('sidebar-active');
        });
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth > 768 && appContainer) {
            appContainer.classList.remove('sidebar-active');
        }
    });
});
