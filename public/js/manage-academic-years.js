(function () {
  function pageConfig() {
    var el = document.getElementById("manage-academic-years-page-data");
    if (!el) {
      return { semesterColumnExists: false, enrollmentColumnExists: false };
    }
    try {
      return JSON.parse(el.textContent || "{}");
    } catch (e) {
      console.warn("manage-academic-years: invalid page data", e);
      return { semesterColumnExists: false, enrollmentColumnExists: false };
    }
  }

  function formatDate(date) {
    var year = date.getFullYear();
    var month = String(date.getMonth() + 1).padStart(2, "0");
    var day = String(date.getDate()).padStart(2, "0");
    return year + "-" + month + "-" + day;
  }

  function getTodayString() {
    var today = new Date();
    today.setHours(0, 0, 0, 0);
    return formatDate(today);
  }

  function addDays(dateString, days) {
    var date = new Date(dateString + "T00:00:00");
    date.setDate(date.getDate() + days);
    return formatDate(date);
  }

  function initDateValidation() {
    var startDateInput = document.getElementById("start_date");
    var endDateInput = document.getElementById("end_date");
    var editStartDateInput = document.getElementById("edit_start_date");
    var editEndDateInput = document.getElementById("edit_end_date");
    var today = getTodayString();

    function updateCreateEndDateMin() {
      if (!startDateInput || !endDateInput) return;

      startDateInput.min = today;

      if (startDateInput.value) {
        var minEndDate = addDays(startDateInput.value, 80);
        endDateInput.min = minEndDate;

        if (endDateInput.value && endDateInput.value < minEndDate) {
          endDateInput.value = "";
        }
      } else {
        endDateInput.min = "";
      }
    }

    function updateEditEndDateMin() {
      if (!editStartDateInput || !editEndDateInput) return;

      editStartDateInput.min = today;

      if (editStartDateInput.value) {
        var minEndDate = addDays(editStartDateInput.value, 80);
        editEndDateInput.min = minEndDate;

        if (editEndDateInput.value && editEndDateInput.value < minEndDate) {
          editEndDateInput.value = "";
        }
      } else {
        editEndDateInput.min = "";
      }
    }

    if (startDateInput) {
      startDateInput.min = today;
      startDateInput.addEventListener("change", updateCreateEndDateMin);
      updateCreateEndDateMin();
    }

    if (editStartDateInput) {
      editStartDateInput.min = today;
      editStartDateInput.addEventListener("change", updateEditEndDateMin);
    }

    var createForm = startDateInput ? startDateInput.closest("form") : null;
    if (createForm && startDateInput && endDateInput) {
      createForm.addEventListener("submit", function (e) {
        var startDate = startDateInput.value;
        var endDate = endDateInput.value;

        if (!startDate || !endDate) return;

        if (startDate < today) {
          e.preventDefault();
          alert("Start date cannot be earlier than today.");
          startDateInput.focus();
          return;
        }

        var minEndDate = addDays(startDate, 80);
        if (endDate < minEndDate) {
          e.preventDefault();
          alert("End date must be at least 80 days after the start date.");
          endDateInput.focus();
        }
      });
    }

    var editForm = editStartDateInput ? editStartDateInput.closest("form") : null;
    if (editForm && editStartDateInput && editEndDateInput) {
      editForm.addEventListener("submit", function (e) {
        var startDate = editStartDateInput.value;
        var endDate = editEndDateInput.value;

        if (!startDate || !endDate) return;

        if (startDate < today) {
          e.preventDefault();
          alert("Start date cannot be earlier than today.");
          editStartDateInput.focus();
          return;
        }

        var minEndDate = addDays(startDate, 80);
        if (endDate < minEndDate) {
          e.preventDefault();
          alert("End date must be at least 80 days after the start date.");
          editEndDateInput.focus();
        }
      });
    }

    window.updateAcademicYearEditDateRules = function () {
      updateEditEndDateMin();
    };
  }

  function initMobileNav() {
    var menuToggle = document.getElementById("menuToggle");
    var sidebarOverlay = document.getElementById("sidebarOverlay");
    var appContainer = document.getElementById("appContainer");

    function toggleSidebar() {
      if (!appContainer) return;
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
      sidebarOverlay.addEventListener("click", function (e) {
        e.stopPropagation();
        toggleSidebar();
      });
    }

    document.querySelectorAll(".sidebar-nav .nav-item").forEach(function (item) {
      item.addEventListener("click", function () {
        if (window.innerWidth <= 768 && appContainer) {
          appContainer.classList.remove("sidebar-active");
          document.body.style.overflow = "";
        }
      });
    });

    window.addEventListener("resize", function () {
      if (window.innerWidth > 768 && appContainer) {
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

  window.editAcademicYear = function (ay) {
    var cfg = pageConfig();
    document.getElementById("edit_ay_id").value = ay.id;
    document.getElementById("edit_academic_year_display").value = ay.academic_year;
    document.getElementById("edit_grade_level_display").value = ay.grade_level_display || "All Grades";

    if (cfg.semesterColumnExists) {
      var semEl = document.getElementById("edit_semester_display");
      if (semEl) semEl.value = ay.semester || "1st Semester";
    }

    document.getElementById("edit_start_date").value = ay.start_date;
    document.getElementById("edit_end_date").value = ay.end_date;
    document.getElementById("edit_status").value = ay.status;

    if (cfg.enrollmentColumnExists) {
      var enEl = document.getElementById("edit_enrollment_open");
      if (enEl) enEl.checked = ay.enrollment_status === "Open";
    }

    if (typeof window.updateAcademicYearEditDateRules === "function") {
      window.updateAcademicYearEditDateRules();
    }

    new bootstrap.Modal(document.getElementById("editModal")).show();
  };

  window.showArchiveModal = function (ayId, academicYear, gradeLevel, semester) {
    document.getElementById("archive_ay_id").value = ayId;
    document.getElementById("archiveBody").textContent =
      "Are you sure you want to archive " + academicYear + " - " + gradeLevel + " - " + semester + "?";
    new bootstrap.Modal(document.getElementById("archiveModal")).show();
  };

  window.showRetrieveModal = function (ayId, academicYear, gradeLevel, semester) {
    document.getElementById("retrieve_ay_id").value = ayId;
    document.getElementById("retrieveBody").textContent =
      "Are you sure you want to retrieve " + academicYear + " - " + gradeLevel + " - " + semester + "?";
    new bootstrap.Modal(document.getElementById("retrieveModal")).show();
  };

  document.addEventListener("DOMContentLoaded", function () {
    initMobileNav();
    initUserDropdown();
    initDateValidation();
  });
})();