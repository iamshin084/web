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

    if (menuToggle) menuToggle.addEventListener("click", toggleSidebar);
    if (sidebarOverlay) {
      sidebarOverlay.addEventListener("click", function () {
        appContainer.classList.remove("sidebar-active");
        document.body.style.overflow = "";
      });
    }
  }

  function initUserDropdown() {
    var userDropdown = document.querySelector(".user-info.dropdown");
    if (!userDropdown) return;
    userDropdown.addEventListener("show.bs.dropdown", function () {
      if (window.innerWidth > 768) return;
      var dropdownMenu = this.querySelector(".dropdown-menu");
      if (!dropdownMenu) return;
      var rect = this.getBoundingClientRect();
      if (rect.bottom + dropdownMenu.offsetHeight > window.innerHeight) {
        dropdownMenu.style.top = "auto";
        dropdownMenu.style.bottom = "100%";
        dropdownMenu.style.marginTop = "0";
        dropdownMenu.style.marginBottom = "0.5rem";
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

  function initArchiveModal() {
    var archiveModalElement = document.getElementById("archiveModal");
    if (!archiveModalElement) return;

    var archiveModal = new bootstrap.Modal(archiveModalElement);
    var archiveFileId = document.getElementById("archiveFileId");
    var archiveForm = document.getElementById("archiveForm");
    var confirmArchiveBtn = document.getElementById("confirmArchiveBtn");

    document.querySelectorAll(".archive-trigger").forEach(function (button) {
      button.addEventListener("click", function () {
        if (archiveFileId) archiveFileId.value = this.dataset.fileId || "";
        archiveModal.show();
      });
    });

    if (confirmArchiveBtn && archiveForm) {
      confirmArchiveBtn.addEventListener("click", function () {
        archiveForm.submit();
      });
    }
  }

  function initSortForms() {
    var sortSelect = document.getElementById("sortForms");
    var formsGrid = document.getElementById("formsGrid");
    if (!sortSelect || !formsGrid) return;

    sortSelect.addEventListener("change", function () {
      var cards = Array.from(formsGrid.querySelectorAll(".form-card"));
      var mode = this.value;

      cards.sort(function (a, b) {
        var nameA = (a.dataset.name || "").toLowerCase();
        var nameB = (b.dataset.name || "").toLowerCase();
        var dateA = new Date(a.dataset.date || 0).getTime();
        var dateB = new Date(b.dataset.date || 0).getTime();

        if (mode === "name") return nameA.localeCompare(nameB);
        if (mode === "oldest") return dateA - dateB;
        return dateB - dateA;
      });

      cards.forEach(function (card) {
        formsGrid.appendChild(card);
      });
    });
  }

  function initAlertAutoDismiss() {
    document.querySelectorAll(".alert").forEach(function (alertEl) {
      setTimeout(function () {
        try {
          bootstrap.Alert.getOrCreateInstance(alertEl).close();
        } catch (_err) {
          // ignore
        }
      }, 5000);
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initMobileNav();
    initUserDropdown();
    initArchiveModal();
    initSortForms();
    initAlertAutoDismiss();
  });
})();
