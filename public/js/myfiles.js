(function () {
  function pageData() {
    var el = document.getElementById("myfiles-page-data");
    if (!el) return { archiveBaseUrl: "/admin/archive" };
    try { return JSON.parse(el.textContent || "{}"); } catch (_) { return { archiveBaseUrl: "/admin/archive" }; }
  }
  var cfg = pageData();

  function initMobileNav() {
    var menuToggle = document.getElementById("menuToggle");
    var sidebarOverlay = document.getElementById("sidebarOverlay");
    var appContainer = document.getElementById("appContainer");
    if (!appContainer) return;
    function toggleSidebar() {
      appContainer.classList.toggle("sidebar-active");
      document.body.style.overflow = appContainer.classList.contains("sidebar-active") ? "hidden" : "";
    }
    if (menuToggle) menuToggle.addEventListener("click", function (e) { e.stopPropagation(); toggleSidebar(); });
    if (sidebarOverlay) sidebarOverlay.addEventListener("click", function (e) { e.stopPropagation(); toggleSidebar(); });
    document.querySelectorAll(".sidebar-nav .nav-item").forEach(function (item) {
      item.addEventListener("click", function () {
        if (window.innerWidth <= 768) {
          appContainer.classList.remove("sidebar-active");
          document.body.style.overflow = "";
        }
      });
    });
  }

  function initArchiveModal() {
    var archiveModalEl = document.getElementById("archiveModal");
    if (!archiveModalEl) return;
    var archiveModal = new bootstrap.Modal(archiveModalEl);
    var confirmArchiveBtn = document.getElementById("confirmArchive");
    var archiveModalText = document.getElementById("archiveModalText");
    document.querySelectorAll(".archive-btn").forEach(function (button) {
      button.addEventListener("click", function (e) {
        e.preventDefault();
        var fileId = this.getAttribute("data-file-id");
        var fileName = this.getAttribute("data-file-name") || "this file";
        archiveModalText.textContent = 'Are you sure you want to archive "' + fileName + '"?';
        confirmArchiveBtn.href = cfg.archiveBaseUrl + "?id=" + fileId + "&action=archive";
        archiveModal.show();
      });
    });
  }

  function initSchoolProgramFilter() {
    var school = document.getElementById("school_id");
    var program = document.getElementById("program_id");
    if (!school || !program) return;
    school.addEventListener("change", function () {
      var schoolId = this.value;
      Array.prototype.forEach.call(program.options, function (option) {
        if (!option.value) return;
        var dataSchool = option.getAttribute("data-school");
        option.hidden = !!schoolId && String(dataSchool) !== String(schoolId);
      });
      program.value = "";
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
        if (rect.bottom + dropdownMenu.offsetHeight > window.innerHeight) {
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

  document.addEventListener("DOMContentLoaded", function () {
    initMobileNav();
    initArchiveModal();
    initSchoolProgramFilter();
    initUserDropdown();
  });
})();
