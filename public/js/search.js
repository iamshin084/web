(function () {
  function pageData() {
    var el = document.getElementById("search-page-data");
    if (!el) return { archiveBaseUrl: "/admin/archive" };
    try { return JSON.parse(el.textContent || "{}"); } catch (_) { return { archiveBaseUrl: "/admin/archive" }; }
  }
  var cfg = pageData();

  function initMobileNav() {
    var menuToggle = document.getElementById("menuToggle");
    var appContainer = document.getElementById("appContainer");
    var sidebarOverlay = document.getElementById("sidebarOverlay");
    if (!appContainer) return;
    function toggleSidebar() {
      appContainer.classList.toggle("sidebar-active");
      document.body.style.overflow = appContainer.classList.contains("sidebar-active") ? "hidden" : "";
    }
    if (menuToggle) menuToggle.addEventListener("click", function () { toggleSidebar(); });
    if (sidebarOverlay) sidebarOverlay.addEventListener("click", function () { appContainer.classList.remove("sidebar-active"); document.body.style.overflow = ""; });
    window.addEventListener("resize", function () { if (window.innerWidth > 768) { appContainer.classList.remove("sidebar-active"); document.body.style.overflow = ""; } });
  }

  function initUserDropdown() {
    var userDropdown = document.querySelector(".user-info.dropdown");
    if (!userDropdown) return;
    userDropdown.addEventListener("show.bs.dropdown", function () {
      if (window.innerWidth <= 768) {
        var menu = this.querySelector(".dropdown-menu");
        var rect = this.getBoundingClientRect();
        if (menu && rect.bottom + menu.offsetHeight > window.innerHeight) {
          menu.style.top = "auto";
          menu.style.bottom = "100%";
          menu.style.marginTop = "0";
          menu.style.marginBottom = "0.5rem";
        }
      }
    });
    userDropdown.addEventListener("hide.bs.dropdown", function () {
      var menu = this.querySelector(".dropdown-menu");
      if (!menu) return;
      menu.style.top = "";
      menu.style.bottom = "";
      menu.style.marginTop = "";
      menu.style.marginBottom = "";
    });
  }

  function initArchiveModal() {
    var modalEl = document.getElementById("archiveModal");
    if (!modalEl) return;
    var archiveModal = new bootstrap.Modal(modalEl);
    var textEl = document.getElementById("archiveModalText");
    var confirm = document.getElementById("confirmArchive");
    document.querySelectorAll(".archive-btn").forEach(function (btn) {
      btn.addEventListener("click", function (e) {
        e.preventDefault();
        var fileName = this.dataset.fileName || "this file";
        var fileId = this.dataset.fileId || "";
        if (textEl) textEl.textContent = 'Are you sure you want to archive "' + fileName + '"?';
        if (confirm) confirm.href = cfg.archiveBaseUrl + "?id=" + fileId + "&type=files&status=archived";
        archiveModal.show();
      });
    });
  }

  function initAutoDismissAlerts() {
    document.querySelectorAll(".alert-dismissible").forEach(function (alert) {
      setTimeout(function () {
        var bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
        if (bsAlert) bsAlert.close();
      }, 4000);
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initMobileNav();
    initUserDropdown();
    initArchiveModal();
    initAutoDismissAlerts();
  });
})();
