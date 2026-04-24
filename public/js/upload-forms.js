(function () {
  function parsePrograms() {
    var node = document.getElementById("upload-forms-programs-data");
    if (!node || !node.textContent) return [];
    try {
      var data = JSON.parse(node.textContent);
      return Array.isArray(data) ? data : [];
    } catch (_err) {
      return [];
    }
  }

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
      menuToggle.addEventListener("click", toggleSidebar);
    }
    if (sidebarOverlay) {
      sidebarOverlay.addEventListener("click", function () {
        appContainer.classList.remove("sidebar-active");
        document.body.style.overflow = "";
      });
    }
  }

  function initDepartmentProgramFilter() {
    var departmentSelect = document.getElementById("department_id");
    var programSelect = document.getElementById("program_id");
    if (!departmentSelect || !programSelect) return;

    var allPrograms = parsePrograms();
    departmentSelect.addEventListener("change", function () {
      var selectedDepartment = this.value;
      programSelect.innerHTML = "";
      if (!selectedDepartment) {
        programSelect.disabled = true;
        programSelect.innerHTML = '<option value="">Select a Department First</option>';
        return;
      }

      programSelect.disabled = false;
      var defaultOption = document.createElement("option");
      defaultOption.value = "";
      defaultOption.textContent = "Select a Program";
      programSelect.appendChild(defaultOption);

      allPrograms
        .filter(function (program) { return String(program.school_id) === String(selectedDepartment); })
        .forEach(function (program) {
          var option = document.createElement("option");
          option.value = program.id;
          option.textContent = program.program_name;
          programSelect.appendChild(option);
        });
    });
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

  document.addEventListener("DOMContentLoaded", function () {
    initMobileNav();
    initDepartmentProgramFilter();
    initUserDropdown();
  });
})();
