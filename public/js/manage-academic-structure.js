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

  function normalizeBuilding(b) {
    if (b == null) return "";
    return String(b).trim();
  }

  function initStructureRoomDropdowns() {
    var addSectionInput = document.querySelector('input[name="form_action"][value="add_section"]');
    if (!addSectionInput) return;
    var form = addSectionInput.closest("form");
    if (!form) return;
    var clusterSelect = form.querySelector('select[name="section_pick"]') || form.querySelector('select[name="cluster_id"]');
    var roomSel = document.getElementById("sectionRoomNumber");
    if (!clusterSelect || !roomSel) return;

    var catalog = window.__roomsCatalog || [];
    var clusters = window.__structureClusters || [];

    function getSchoolIdFromSelect() {
      var opt = clusterSelect.options[clusterSelect.selectedIndex];
      if (!opt) return 0;
      var fromData = parseInt(opt.getAttribute("data-school-id") || "0", 10);
      if (fromData) return fromData;
      var val = String(opt.value || "");
      if (val.indexOf("cluster:") === 0) {
        var cid = parseInt(val.replace("cluster:", ""), 10) || 0;
        for (var i = 0; i < clusters.length; i++) {
          if (Number(clusters[i].id) === cid) {
            return Number(clusters[i].school_id) || 0;
          }
        }
      }
      return 0;
    }

    function roomsForSchool(schoolId) {
      var sid = Number(schoolId) || 0;
      return catalog.filter(function (r) {
        return (Number(r.school_id) || 0) === sid;
      });
    }

    function formatRoomLabel(r) {
      var num = String(r.room_number || r.room_code || "");
      var b = normalizeBuilding(r.building);
      if (b === "") return num;
      return num + " · " + b;
    }

    function refillRoomSelect(rooms) {
      roomSel.innerHTML = "";
      if (!rooms.length) {
        var empty = document.createElement("option");
        empty.value = "";
        empty.textContent =
          catalog.length === 0
            ? "— Add rooms under Manage Rooms first —"
            : "— No rooms for this school (check Manage Rooms) —";
        roomSel.appendChild(empty);
        roomSel.disabled = true;
        return;
      }
      roomSel.disabled = false;
      var optNone = document.createElement("option");
      optNone.value = "";
      optNone.textContent = "— None —";
      roomSel.appendChild(optNone);
      var sorted = rooms.slice().sort(function (a, b) {
        var ba = normalizeBuilding(a.building);
        var bb = normalizeBuilding(b.building);
        if (ba !== bb) return ba.localeCompare(bb);
        return String(a.room_number || a.room_code || "").localeCompare(
          String(b.room_number || b.room_code || "")
        );
      });
      sorted.forEach(function (r) {
        var o = document.createElement("option");
        o.value = String(r.room_code || "");
        o.textContent = formatRoomLabel(r);
        roomSel.appendChild(o);
      });
    }

    function onClusterChange() {
      var val = String(clusterSelect.value || "").trim();
      if (!val) {
        roomSel.innerHTML = "";
        var o = document.createElement("option");
        o.value = "";
        o.textContent = "— Select program / strand first —";
        roomSel.appendChild(o);
        roomSel.disabled = true;
        return;
      }

      var schoolId = getSchoolIdFromSelect();
      var eff = Number(window.__effectiveSchoolId) || 0;
      var rooms = schoolId ? roomsForSchool(schoolId) : [];

      if (!rooms.length && catalog.length) {
        if (eff && eff !== schoolId) {
          rooms = roomsForSchool(eff);
        }
        if (!rooms.length) {
          rooms = catalog.slice();
        }
      }

      refillRoomSelect(rooms);
    }

    clusterSelect.addEventListener("change", onClusterChange);
    onClusterChange();
  }

  /**
   * Add cluster: enable Program dropdown when Grade level is chosen (data from shs_clusters page payload).
   * Fills options from window.__clusterProgramsBySchool without full page reload.
   */
  function initAddClusterProgramCascade() {
    var gradeSel = document.getElementById("addClusterGradeSchool");
    var progSel = document.getElementById("addClusterProgramId");
    if (!gradeSel || !progSel) return;

    var bySchool = window.__clusterProgramsBySchool || {};

    function refill() {
      var sid = parseInt(String(gradeSel.value || "0"), 10) || 0;
      var list = [];
      if (sid && bySchool[sid]) {
        list = bySchool[sid];
      } else if (sid && bySchool[String(sid)]) {
        list = bySchool[String(sid)];
      }

      var prev = progSel.value;
      progSel.innerHTML = "";
      var o0 = document.createElement("option");
      o0.value = "";
      o0.textContent = sid ? "— Select program —" : "— Select grade level first —";
      progSel.appendChild(o0);

      list.forEach(function (p) {
        var o = document.createElement("option");
        o.value = String(p.id);
        o.textContent = p.name || "";
        progSel.appendChild(o);
      });

      progSel.disabled = !sid;
      if (prev && progSel.querySelector('option[value="' + prev + '"]')) {
        progSel.value = prev;
      }

      if (window.history && window.history.replaceState) {
        try {
          var u = new URL(window.location.href);
          if (sid) {
            u.searchParams.set("gsid", String(sid));
          } else {
            u.searchParams.delete("gsid");
          }
          window.history.replaceState({}, "", u.toString());
        } catch (e) {}
      }
    }

    gradeSel.addEventListener("change", refill);
    refill();
  }

  /**
   * Add section: strand (cluster) already has grade_level 11|12|both.
   * Only show Grade 11/12 picker when strand is "both"; otherwise sync hidden field from cluster.
   */
  function initSectionGradeFromCluster() {
    var addSectionInput = document.querySelector('input[name="form_action"][value="add_section"]');
    if (!addSectionInput) return;
    var form = addSectionInput.closest("form");
    if (!form) return;
    var pickSel = form.querySelector('select[name="section_pick"]');
    var hidden = document.getElementById("sectionGradeHidden");
    var bothWrap = document.getElementById("sectionGradeBothWrap");
    var bothSelect = document.getElementById("sectionGradeBothSelect");
    var fromCluster = document.getElementById("sectionGradeFromCluster");
    if (!pickSel || !hidden || !bothWrap || !bothSelect || !fromCluster) return;

    function sync() {
      var opt = pickSel.options[pickSel.selectedIndex];
      var val = String(pickSel.value || "").trim();
      if (!opt || !val) {
        bothWrap.classList.add("d-none");
        fromCluster.classList.add("d-none");
        hidden.value = "11";
        return;
      }
      var cg = String(opt.getAttribute("data-cluster-grade") || "both").toLowerCase();
      if (cg === "11" || cg === "12") {
        bothWrap.classList.add("d-none");
        fromCluster.classList.remove("d-none");
        hidden.value = cg;
        fromCluster.textContent =
          cg === "11"
            ? "Grade follows this strand: Grade 11."
            : "Grade follows this strand: Grade 12.";
      } else {
        bothWrap.classList.remove("d-none");
        fromCluster.classList.add("d-none");
        hidden.value = bothSelect.value || "11";
      }
    }

    pickSel.addEventListener("change", sync);
    bothSelect.addEventListener("change", function () {
      hidden.value = bothSelect.value || "11";
    });
    sync();
  }

  /**
   * Seed defaults modal: fill Academic / TechPro selects from JSON by grade bucket (no full-page reload).
   */
  function initSeedDefaultsModal() {
    var modal = document.getElementById("seedDefaultsModal");
    var gradeSel = document.getElementById("seedModalGradeSchool");
    var hidden = document.getElementById("seedGradeSchoolHidden");
    var acadSel = document.getElementById("seedModalAcademicProgram");
    var techSel = document.getElementById("seedModalTechProgram");
    if (!modal || !gradeSel || !hidden || !acadSel || !techSel) return;

    var by = window.__seedProgramOptionsBySchool || {};
    var form = document.getElementById("seedDefaultsForm");
    var submitBtn = form ? form.querySelector('button[type="submit"]') : null;

    function packForSchool(sid) {
      var n = parseInt(String(sid), 10) || 0;
      return by[n] || by[String(n)] || { academic: [], tech: [] };
    }

    function fillPrograms(sid) {
      var n = parseInt(String(sid), 10) || 0;
      hidden.value = n ? String(n) : "";
      var pack = packForSchool(n);
      var ac = pack.academic || [];
      var tc = pack.tech || [];

      acadSel.innerHTML = "";
      if (!ac.length) {
        var o = document.createElement("option");
        o.value = "";
        o.textContent = "— No Academic program for this grade bucket —";
        acadSel.appendChild(o);
        acadSel.removeAttribute("required");
        if (submitBtn) submitBtn.disabled = true;
      } else {
        ac.forEach(function (p) {
          var opt = document.createElement("option");
          opt.value = String(p.id);
          opt.textContent = p.name || "";
          acadSel.appendChild(opt);
        });
        acadSel.setAttribute("required", "required");
        if (submitBtn) submitBtn.disabled = false;
      }

      techSel.innerHTML = "";
      var o0 = document.createElement("option");
      o0.value = "0";
      o0.textContent = "— None —";
      techSel.appendChild(o0);
      tc.forEach(function (p) {
        var opt = document.createElement("option");
        opt.value = String(p.id);
        opt.textContent = p.name || "";
        techSel.appendChild(opt);
      });
    }

    gradeSel.addEventListener("change", function () {
      fillPrograms(gradeSel.value);
    });

    modal.addEventListener("shown.bs.modal", function () {
      fillPrograms(gradeSel.value);
    });

    fillPrograms(gradeSel.value || window.__seedDefaultsInitialSchoolId || 0);
  }

  document.addEventListener("DOMContentLoaded", function () {
    initMobileNav();
    initUserDropdown();
    initSectionGradeFromCluster();
    initStructureRoomDropdowns();
    initAddClusterProgramCascade();
    initSeedDefaultsModal();
  });
})();

