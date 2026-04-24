(function () {
  function parsePageData() {
    var el = document.getElementById("dashboard-page-data");
    if (!el) return {};
    try {
      return JSON.parse(el.textContent || "{}");
    } catch (e) {
      console.error("Invalid dashboard page data:", e);
      return {};
    }
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  function buildPieChart(canvasId, sourceRows, valueKey, suffix) {
    var canvas = document.getElementById(canvasId);
    if (!canvas || !Array.isArray(sourceRows) || sourceRows.length === 0 || typeof Chart === "undefined") {
      return null;
    }

    var labels = sourceRows.map(function (row) { return row.label || "N/A"; });
    var values = sourceRows.map(function (row) { return Number(row[valueKey] || 0); });
    var ctx = canvas.getContext("2d");

    return new Chart(ctx, {
      type: "pie",
      data: {
        labels: labels,
        datasets: [{
          data: values,
          backgroundColor: [
            "#32418C", "#e91e63", "#FBD117", "#10b981", "#3b82f6",
            "#8b5cf6", "#f59e0b", "#ef4444", "#06b6d4", "#84cc16"
          ],
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: "right",
            labels: {
              boxWidth: 12,
              font: { size: 11 }
            }
          },
          tooltip: {
            callbacks: {
              label: function (context) {
                var label = context.label || "";
                var value = context.raw || 0;
                var total = context.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                var percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                return label + ": " + value + " " + suffix + " (" + percentage + "%)";
              }
            }
          }
        }
      }
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    var pageData = parsePageData();

    // Sort dropdown placeholder behavior.
    var sortSelect = document.getElementById("sortSelect");
    if (sortSelect) {
      sortSelect.addEventListener("change", function () {
        alert("Sorting by: " + this.value + ". This would reload the page with the appropriate sort parameter.");
      });
    }

    // Mobile collapsible sidebar.
    var menuToggle = document.getElementById("menuToggle");
    var sidebarOverlay = document.getElementById("sidebarOverlay");
    var appContainer = document.getElementById("appContainer");

    function toggleSidebar() {
      if (!appContainer) return;
      appContainer.classList.toggle("sidebar-active");
    }

    if (menuToggle) menuToggle.addEventListener("click", toggleSidebar);
    if (sidebarOverlay) sidebarOverlay.addEventListener("click", toggleSidebar);

    document.querySelectorAll(".sidebar-nav .nav-item").forEach(function (item) {
      item.addEventListener("click", function () {
        if (window.innerWidth <= 768) {
          setTimeout(toggleSidebar, 300);
        }
      });
    });

    var startX = 0;
    document.addEventListener("touchstart", function (e) {
      if (appContainer && appContainer.classList.contains("sidebar-active")) {
        startX = e.touches[0].clientX;
      }
    });
    document.addEventListener("touchend", function (e) {
      if (appContainer && appContainer.classList.contains("sidebar-active") && startX > 0) {
        var endX = e.changedTouches[0].clientX;
        if (endX - startX < -50) toggleSidebar();
        startX = 0;
      }
    });

    // Charts.
    window.loginChart = buildPieChart("loginChart", pageData.loginAnalytics || [], "login_count", "logins");
    buildPieChart("uploadChart", pageData.uploadAnalytics || [], "upload_count", "uploads");

    // Mobile viewport and sidebar height fixes.
    function setViewportHeight() {
      var vh = window.innerHeight * 0.01;
      document.documentElement.style.setProperty("--vh", vh + "px");
    }
    function adjustSidebarHeight() {
      var sidebar = document.getElementById("sidebar");
      if (!sidebar) return;
      if (window.innerWidth <= 768) {
        sidebar.style.height = "100dvh";
      } else {
        sidebar.style.removeProperty("height");
      }
    }
    setViewportHeight();
    adjustSidebarHeight();
    window.addEventListener("resize", setViewportHeight);
    window.addEventListener("resize", adjustSidebarHeight);

    // Dropdown behavior on mobile (toggle may be a <button> inside .header-user-dropdown).
    document.querySelectorAll('.app-header [data-bs-toggle="dropdown"]').forEach(function (toggle) {
      toggle.addEventListener("show.bs.dropdown", function () {
        if (window.innerWidth <= 768) {
          var parent = toggle.closest(".header-user-dropdown") || toggle.closest(".dropdown") || toggle.parentElement;
          var dropdownMenu = parent ? parent.querySelector(".dropdown-menu") : null;
          var rect = toggle.getBoundingClientRect();
          var viewportHeight = window.innerHeight;
          if (dropdownMenu && rect.bottom + dropdownMenu.offsetHeight > viewportHeight) {
            dropdownMenu.style.top = "auto";
            dropdownMenu.style.bottom = "100%";
            dropdownMenu.style.marginTop = "0";
            dropdownMenu.style.marginBottom = "0.5rem";
          }
        }
      });
      toggle.addEventListener("hide.bs.dropdown", function () {
        var parent = toggle.closest(".header-user-dropdown") || toggle.closest(".dropdown") || toggle.parentElement;
        var dropdownMenu = parent ? parent.querySelector(".dropdown-menu") : null;
        if (!dropdownMenu) return;
        dropdownMenu.style.top = "";
        dropdownMenu.style.bottom = "";
        dropdownMenu.style.marginTop = "";
        dropdownMenu.style.marginBottom = "";
      });
    });

    // Department logos filter.
    var departmentLogos = document.querySelectorAll(".department-logo-card");
    var schoolGroups = document.querySelectorAll(".school-group");
    schoolGroups.forEach(function (group) { group.style.display = "none"; });

    departmentLogos.forEach(function (logo) {
      logo.addEventListener("click", function () {
        var schoolData = this.getAttribute("data-school");
        departmentLogos.forEach(function (l) { l.classList.remove("active"); });
        this.classList.add("active");
        schoolGroups.forEach(function (group) { group.style.display = "none"; });

        var matchingGroup = null;
        schoolGroups.forEach(function (group) {
          var title = group.querySelector(".school-title h3");
          var schoolName = title ? title.textContent : "";
          if (schoolName && schoolName.indexOf(schoolData) !== -1) {
            matchingGroup = group;
          }
        });

        if (matchingGroup) {
          matchingGroup.style.display = "block";
          matchingGroup.scrollIntoView({ behavior: "smooth", block: "start" });
        }
      });
    });

    // Async analytics filter (Dean view).
    function fetchAnalytics(programId) {
      var url = window.location.pathname + "?ajax=1&program_id=" + encodeURIComponent(programId);
      fetch(url, { credentials: "same-origin" })
        .then(function (resp) { return resp.json(); })
        .then(function (json) {
          if (window.loginChart && json.login_analytics) {
            var labels = json.login_analytics.map(function (r) { return r.label || "N/A"; });
            var data = json.login_analytics.map(function (r) { return r.login_count || 0; });
            window.loginChart.data.labels = labels;
            window.loginChart.data.datasets[0].data = data;
            window.loginChart.update();
          }

          var tf = document.getElementById("topFacultyTable");
          if (tf && json.top_faculty_logins) {
            var tbody = tf.querySelector("tbody");
            if (!tbody) return;
            tbody.innerHTML = "";

            if (json.top_faculty_logins.length === 0) {
              tbody.innerHTML = '<tr><td colspan="3" class="text-center py-3"><div class="no-data"><i class="bi bi-graph-up"></i><p>No login data available</p></div></td></tr>';
            } else {
              json.top_faculty_logins.forEach(function (r) {
                var tr = document.createElement("tr");
                tr.innerHTML = "<td>" + escapeHtml(r.faculty_name || "") + "</td>" +
                               "<td>" + escapeHtml(r.program_name || "N/A") + "</td>" +
                               "<td>" + (r.login_count || 0) + "</td>";
                tbody.appendChild(tr);
              });
            }
          }

          var params = new URLSearchParams(window.location.search);
          params.set("program_id", programId);
          history.replaceState(null, "", window.location.pathname + "?" + params.toString());
        })
        .catch(function (err) {
          console.error("Analytics fetch error:", err);
        });
    }

    var progSelect = document.getElementById("program_id");
    if (progSelect) {
      progSelect.addEventListener("change", function () {
        fetchAnalytics(this.value);
      });
    }

    var rightProg = document.getElementById("right_program_id");
    if (rightProg) {
      rightProg.addEventListener("change", function () {
        fetchAnalytics(this.value);
      });
    }

    // Keep Login tab active when program filter is present.
    try {
      var params = new URLSearchParams(window.location.search);
      if (params.has("program_id")) {
        var loginsTabButton = document.querySelector("#logins-tab");
        if (loginsTabButton) {
          if (typeof bootstrap !== "undefined" && bootstrap.Tab) {
            var tab = new bootstrap.Tab(loginsTabButton);
            tab.show();
          } else {
            loginsTabButton.classList.add("active");
            var loginsPane = document.getElementById("logins");
            if (loginsPane) {
              loginsPane.classList.add("show", "active");
              setTimeout(function () {
                loginsPane.scrollIntoView({ behavior: "auto", block: "start" });
              }, 80);
            }
          }
        }
      }
    } catch (e) {
      // ignore URL parsing errors
    }
  });
})();

