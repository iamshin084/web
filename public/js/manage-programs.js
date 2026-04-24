(function () {
  function initMobileNav() {
    var menuToggle = document.getElementById("menuToggle");
    var sidebarOverlay = document.getElementById("sidebarOverlay");
    var appContainer = document.getElementById("appContainer");
    if (!appContainer) return;

    function toggleSidebar() {
      appContainer.classList.toggle("sidebar-active");
      document.body.style.overflow = appContainer.classList.contains("sidebar-active") ? "hidden" : "";
    }

    if (menuToggle) {
      menuToggle.addEventListener("click", function (e) {
        e.stopPropagation();
        toggleSidebar();
      });
    }

    if (sidebarOverlay) {
      sidebarOverlay.addEventListener("click", function () {
        toggleSidebar();
      });
    }

    document.querySelectorAll(".sidebar-nav .nav-item").forEach(function (item) {
      item.addEventListener("click", function () {
        if (window.innerWidth <= 768) {
          appContainer.classList.remove("sidebar-active");
          document.body.style.overflow = "";
        }
      });
    });

    window.addEventListener("resize", function () {
      if (window.innerWidth > 768) {
        appContainer.classList.remove("sidebar-active");
        document.body.style.overflow = "";
      }
    });
  }

  function initUserDropdown() {
    var userDropdown = document.querySelector(".user-info.dropdown");
    if (!userDropdown) return;
    userDropdown.addEventListener("show.bs.dropdown", function () {
      if (window.innerWidth <= 768) {
        var dropdownMenu = this.querySelector(".dropdown-menu");
        if (!dropdownMenu) return;
        var rect = this.getBoundingClientRect();
        var viewportHeight = window.innerHeight;
        if (rect.bottom + dropdownMenu.offsetHeight > viewportHeight) {
          dropdownMenu.style.top = "auto";
          dropdownMenu.style.bottom = "100%";
          dropdownMenu.style.marginTop = "0";
          dropdownMenu.style.marginBottom = "0.5rem";
        }
      }
    });
    userDropdown.addEventListener("hide.bs.dropdown", function () {
      var dropdownMenu = this.querySelector(".dropdown-menu");
      if (!dropdownMenu) return;
      dropdownMenu.style.top = "";
      dropdownMenu.style.bottom = "";
      dropdownMenu.style.marginTop = "";
      dropdownMenu.style.marginBottom = "";
    });
  }

  function initSubjectModals() {
    var editModalEl = document.getElementById("editSubjectModal");
    var deleteModalEl = document.getElementById("deleteSubjectModal");

    document.querySelectorAll(".edit-subject").forEach(function (btn) {
      btn.addEventListener("click", function () {
        document.getElementById("edit_subject_id").value = this.dataset.id;
        document.getElementById("edit_subject_code").value = this.dataset.code;
        document.getElementById("edit_subject_name").value = this.dataset.name;
        document.getElementById("edit_description").value = this.dataset.description || "";
        document.getElementById("edit_grade_level").value = this.dataset.grade;
        document.getElementById("edit_semester").value = this.dataset.semester;
        document.getElementById("edit_units").value = this.dataset.units;
        document.getElementById("edit_status").value = this.dataset.status;
        if (editModalEl) new bootstrap.Modal(editModalEl).show();
      });
    });

    document.querySelectorAll(".delete-subject").forEach(function (btn) {
      btn.addEventListener("click", function () {
        document.getElementById("delete_subject_id").value = this.dataset.id;
        document.getElementById("delete_subject_name").textContent = this.dataset.name;
        if (deleteModalEl) new bootstrap.Modal(deleteModalEl).show();
      });
    });
  }

  function initAutoDismissAlerts() {
    document.querySelectorAll(".alert").forEach(function (alertEl) {
      setTimeout(function () {
        var bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
        if (bsAlert) bsAlert.close();
      }, 5000);
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initMobileNav();
    initUserDropdown();
    initSubjectModals();
    initAutoDismissAlerts();
  });
})();
