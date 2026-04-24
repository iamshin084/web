(function () {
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

  function initEditModal() {
    var dataEl = document.getElementById("faculty-assignments-page-data");
    if (!dataEl) return;
    var pageData = JSON.parse(dataEl.textContent || "{}");
    var programsData = pageData.programs_payload || [];
    var hasShs = !!pageData.has_shs;
    var shsOptionsUrl = pageData.shs_options_url || "";
    var gradingPeriodOptions = Array.isArray(pageData.grading_period_options) && pageData.grading_period_options.length
      ? pageData.grading_period_options
      : ["1st Semester", "2nd Semester", "3rd Semester + Summer Class"];

    function fillPrograms(selectEl, schoolId, selectedId) {
      selectEl.innerHTML = "";
      programsData
        .filter(function (p) {
          return String(p.school_id) === String(schoolId);
        })
        .forEach(function (p) {
          var o = document.createElement("option");
          o.value = p.id;
          o.textContent = p.program_name + " (" + p.school_name + ")";
          if (String(p.id) === String(selectedId)) o.selected = true;
          selectEl.appendChild(o);
        });
      if (!selectEl.options.length) {
        var o = document.createElement("option");
        o.value = "";
        o.textContent = "No programs for this school";
        selectEl.appendChild(o);
      }
    }

    var editSchool = document.getElementById("edit_school_id");
    var editProgram = document.getElementById("edit_program_id");
    var editYear = document.getElementById("edit_year_level");
    var editCluster = document.getElementById("edit_cluster_id");
    var editSection = document.getElementById("edit_section_id");
    var editSubject = document.getElementById("edit_subject_id");
    var editSectionText = document.getElementById("edit_section_text");
    var editSubjectText = document.getElementById("edit_subject_text");
    var editGrading = document.getElementById("edit_grading_period");

    function normalizeGrading(value) {
      var map = {
        "1st Grading": "1st Semester",
        "2nd Grading": "2nd Semester",
        "3rd Grading": "3rd Semester + Summer Class",
        "4th Grading": "3rd Semester + Summer Class",
        "Summer": "3rd Semester + Summer Class",
        "3rd Semester": "3rd Semester + Summer Class",
        "Summer Class": "3rd Semester + Summer Class"
      };
      return map[value] || value;
    }

    function fillGradingOptions(selectedValue) {
      if (!editGrading) return;
      var normalized = normalizeGrading(selectedValue || "");
      editGrading.innerHTML = "";
      gradingPeriodOptions.forEach(function (label, idx) {
        var o = document.createElement("option");
        o.value = label;
        o.textContent = label;
        if (label === normalized || (!normalized && idx === 0)) o.selected = true;
        editGrading.appendChild(o);
      });
    }

    function setSelectOptions(selectEl, placeholder, rows, mapLabel, selectedId) {
      if (!selectEl) return;
      selectEl.innerHTML = "";
      var first = document.createElement("option");
      first.value = "";
      first.textContent = placeholder;
      selectEl.appendChild(first);
      (rows || []).forEach(function (row) {
        var o = document.createElement("option");
        o.value = row.id;
        o.textContent = mapLabel(row);
        if (String(row.id) === String(selectedId)) o.selected = true;
        selectEl.appendChild(o);
      });
      selectEl.disabled = false;
    }

    function fetchJson(url) {
      return fetch(url, { credentials: "same-origin" }).then(function (r) {
        return r.json();
      });
    }

    function loadClassOptions(selectedClusterId, selectedSectionId, selectedSubjectId) {
      if (!hasShs || !shsOptionsUrl || !editSchool || !editProgram || !editYear) return;
      var schoolId = editSchool.value || "";
      var programId = editProgram.value || "";
      var year = editYear.value || "";

      if (!schoolId || !programId || !year) {
        setSelectOptions(editCluster, "Select cluster", [], function (r) { return r.cluster_name || ""; }, "");
        setSelectOptions(editSection, "Select section", [], function (r) { return r.section_name || ""; }, "");
        setSelectOptions(editSubject, "Select subject", [], function (r) { return r.subject_code || ""; }, "");
        return;
      }

      fetchJson(
        shsOptionsUrl +
          "?action=clusters&school_id=" +
          encodeURIComponent(schoolId) +
          "&program_id=" +
          encodeURIComponent(programId) +
          "&grade_level=" +
          encodeURIComponent(year)
      ).then(function (json) {
        setSelectOptions(
          editCluster,
          "Select cluster",
          json.clusters || [],
          function (c) {
            return (c.cluster_name || "Cluster") + (c.cluster_code ? " (" + c.cluster_code + ")" : "");
          },
          selectedClusterId
        );
      });

      fetchJson(
        shsOptionsUrl +
          "?action=subjects&program_id=" +
          encodeURIComponent(programId) +
          "&grade_level=" +
          encodeURIComponent(year)
      ).then(function (json) {
        setSelectOptions(
          editSubject,
          "Select subject",
          json.subjects || [],
          function (s) {
            return (s.subject_code || "") + " — " + (s.subject_name || "") + (s.semester ? " (" + s.semester + ")" : "");
          },
          selectedSubjectId
        );
        if (editSubjectText) {
          var subOpt = editSubject.options[editSubject.selectedIndex];
          editSubjectText.value = subOpt && subOpt.value !== "" ? subOpt.textContent : "";
        }
      });

      if (selectedClusterId) {
        fetchJson(shsOptionsUrl + "?action=sections&cluster_id=" + encodeURIComponent(selectedClusterId)).then(function (json) {
          setSelectOptions(
            editSection,
            "Select section",
            json.sections || [],
            function (s) {
              return (s.section_name || "Section") + (s.grade_level ? " (G" + s.grade_level + ")" : "");
            },
            selectedSectionId
          );
          if (editSectionText) {
            var secOpt = editSection.options[editSection.selectedIndex];
            editSectionText.value = secOpt && secOpt.value !== "" ? secOpt.textContent : "";
          }
        });
      } else {
        setSelectOptions(editSection, "Select section", [], function (s) { return s.section_name || ""; }, "");
      }
    }

    function loadSectionsByCluster(selectedSectionId) {
      if (!hasShs || !shsOptionsUrl || !editCluster) return;
      var clusterId = editCluster.value || "";
      if (!clusterId) {
        setSelectOptions(editSection, "Select section", [], function (s) { return s.section_name || ""; }, "");
        if (editSectionText) editSectionText.value = "";
        return;
      }
      fetchJson(shsOptionsUrl + "?action=sections&cluster_id=" + encodeURIComponent(clusterId)).then(function (json) {
        setSelectOptions(
          editSection,
          "Select section",
          json.sections || [],
          function (s) {
            return (s.section_name || "Section") + (s.grade_level ? " (G" + s.grade_level + ")" : "");
          },
          selectedSectionId
        );
        if (editSectionText) {
          var secOpt = editSection.options[editSection.selectedIndex];
          editSectionText.value = secOpt && secOpt.value !== "" ? secOpt.textContent : "";
        }
      });
    }

    if (editSchool && editProgram) {
      editSchool.addEventListener("change", function () {
        fillPrograms(editProgram, this.value, "");
        loadClassOptions("", "", "");
      });
    }
    if (editProgram) {
      editProgram.addEventListener("change", function () {
        loadClassOptions("", "", "");
      });
    }
    if (editYear) {
      editYear.addEventListener("change", function () {
        loadClassOptions("", "", "");
      });
    }
    if (editCluster) {
      editCluster.addEventListener("change", function () {
        loadSectionsByCluster("");
      });
    }
    if (editSection) {
      editSection.addEventListener("change", function () {
        if (!editSectionText) return;
        var secOpt = editSection.options[editSection.selectedIndex];
        editSectionText.value = secOpt && secOpt.value !== "" ? secOpt.textContent : "";
      });
    }
    if (editSubject) {
      editSubject.addEventListener("change", function () {
        if (!editSubjectText) return;
        var subOpt = editSubject.options[editSubject.selectedIndex];
        editSubjectText.value = subOpt && subOpt.value !== "" ? subOpt.textContent : "";
      });
    }

    document.querySelectorAll(".btn-edit").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var id = this.getAttribute("data-id");
        var faculty = this.getAttribute("data-faculty");
        var type = this.getAttribute("data-type");
        var schoolId = this.getAttribute("data-school-id") || "";
        var programId = this.getAttribute("data-program-id") || "";

        document.getElementById("edit_assignment_id").value = id;
        document.getElementById("edit_faculty_label").textContent = faculty;
        document.getElementById("edit_type_label").textContent = type;

        var fsp = document.getElementById("fields_school_program");
        var fc = document.getElementById("fields_class");
        var wrapP = document.getElementById("wrap_program");

        fsp.style.display = "block";
        editSchool.value = schoolId;
        wrapP.style.display = type === "dean" ? "none" : "block";
        editProgram.disabled = type === "dean";
        fillPrograms(editProgram, schoolId, programId);

        if (type === "class") {
          fc.style.display = "block";
          if (hasShs) {
            var yl = document.getElementById("edit_year_level");
            if (yl) yl.value = this.getAttribute("data-year") === "12" ? "12" : "11";
            var gp = this.getAttribute("data-grading") || "1st Grading";
            fillGradingOptions(gp);
            var ec = document.getElementById("edit_cluster_id");
            var es = document.getElementById("edit_section_id");
            var esu = document.getElementById("edit_subject_id");
            var clusterId = this.getAttribute("data-cluster-id") || "";
            var sectionId = this.getAttribute("data-section-id") || "";
            var subjectId = this.getAttribute("data-subject-id") || "";
            if (ec) ec.value = clusterId;
            if (es) es.value = sectionId;
            if (esu) esu.value = subjectId;
            loadClassOptions(clusterId, sectionId, subjectId);
          } else {
            var leg = document.getElementById("edit_year_legacy");
            if (leg) leg.value = this.getAttribute("data-year") || "";
          }
          var secTxt = document.getElementById("edit_section_text") || document.getElementById("edit_section_text_legacy");
          var subTxt = document.getElementById("edit_subject_text") || document.getElementById("edit_subject_text_legacy");
          if (secTxt) secTxt.value = this.getAttribute("data-section") || "";
          if (subTxt) subTxt.value = this.getAttribute("data-subject") || "";
        } else {
          fc.style.display = "none";
        }
      });
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initMobileNav();
    initUserDropdown();
    initEditModal();
  });
})();
