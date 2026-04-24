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

  function initAlertDismiss() {
    document.querySelectorAll(".alert-dismissible").forEach(function (alertEl) {
      setTimeout(function () {
        try {
          bootstrap.Alert.getOrCreateInstance(alertEl).close();
        } catch (_err) {
          // ignore
        }
      }, 4000);
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initMobileNav();
    initUserDropdown();
    initAlertDismiss();
  });
})();
