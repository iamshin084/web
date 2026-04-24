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

    if (menuToggle) menuToggle.addEventListener("click", function () { toggleSidebar(); });
    if (sidebarOverlay) sidebarOverlay.addEventListener("click", function () { toggleSidebar(); });
    document.querySelectorAll(".sidebar-nav .nav-item").forEach(function (item) {
      item.addEventListener("click", function () {
        if (window.innerWidth <= 768) {
          appContainer.classList.remove("sidebar-active");
          document.body.style.overflow = "";
        }
      });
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
    initUserDropdown();
    initFacultyDetailsModal();
  });

  function initFacultyDetailsModal() {
    var dataEl = document.getElementById("teachers-performance-page-data");
    var detailsByFaculty = {};
    if (dataEl) {
      try {
        var parsed = JSON.parse(dataEl.textContent || "{}");
        detailsByFaculty = parsed.faculty_activity_details || {};
      } catch (_e) {
        detailsByFaculty = {};
      }
    }

    function fmt(value) {
      if (!value) return "-";
      var d = new Date(String(value).replace(" ", "T"));
      if (isNaN(d.getTime())) return String(value);
      return d.toLocaleString();
    }

    function fmtDate(value) {
      if (!value) return "-";
      var d = new Date(String(value).replace(" ", "T"));
      if (isNaN(d.getTime())) return String(value);
      return d.toLocaleDateString();
    }

    function esc(s) {
      return String(s == null ? "" : s)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;");
    }

    var buttons = document.querySelectorAll(".btn-view-details");
    var nameEl = document.getElementById("fdName");
    var metaEl = document.getElementById("fdMeta");
    var evalBodyEl = document.getElementById("fdEvaluationsBody");
    var critWrap = document.getElementById("fdCriteriaWrap");
    var critBodyEl = document.getElementById("fdCriteriaBody");
    var fdAvgRating = document.getElementById("fdAvgRating");
    var fdEvalCount = document.getElementById("fdEvalCount");
    var fdGradeBadge = document.getElementById("fdGradeBadge");
    var fdGradeLabel = document.getElementById("fdGradeLabel");
    var printBtn = document.getElementById("fdPrintBtn");
    if (!buttons.length || !nameEl || !metaEl) return;

    buttons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var userId = String(this.getAttribute("data-user-id") || "");
        var name = this.getAttribute("data-name") || "Faculty";
        var email = this.getAttribute("data-email") || "";
        var program = this.getAttribute("data-program") || "";
        var detail = detailsByFaculty[userId] || {};

        nameEl.textContent = name;
        metaEl.textContent = [email, program].filter(Boolean).join(" | ") || "-";

        var rating = detail.rating || {};
        if (fdAvgRating) fdAvgRating.textContent = rating.avg_rating != null ? Number(rating.avg_rating).toFixed(2) + " / 5" : "-";
        if (fdEvalCount) fdEvalCount.textContent = rating.total_evaluations != null ? String(rating.total_evaluations) : "-";
        if (fdGradeBadge) {
          fdGradeBadge.textContent = rating.grade || "-";
          fdGradeBadge.style.color = rating.grade_color || "";
        }
        if (fdGradeLabel) fdGradeLabel.textContent = rating.grade_label || "-";

        var evals = Array.isArray(detail.evaluations) ? detail.evaluations : [];
        if (evalBodyEl) {
          if (!evals.length) {
            evalBodyEl.innerHTML =
              '<tr><td colspan="5" class="text-muted text-center">No evaluation records for this filter.</td></tr>';
          } else {
            evalBodyEl.innerHTML = "";
            evals.forEach(function (ev) {
              var tr = document.createElement("tr");
              tr.innerHTML =
                "<td>" +
                esc(fmtDate(ev.eval_date)) +
                "</td><td>" +
                esc(ev.academic_year || "-") +
                "</td><td>" +
                esc(ev.semester_label || "-") +
                "</td><td><strong>" +
                esc(ev.overall_rating != null ? Number(ev.overall_rating).toFixed(2) : "-") +
                "</strong></td><td>" +
                esc(ev.comments || "—") +
                "</td>";
              evalBodyEl.appendChild(tr);
            });
          }
        }

        var crit = Array.isArray(detail.criteria) ? detail.criteria : [];
        if (critWrap && critBodyEl) {
          if (!crit.length) {
            critWrap.classList.add("d-none");
            critBodyEl.innerHTML = "";
          } else {
            critWrap.classList.remove("d-none");
            critBodyEl.innerHTML = "";
            crit.forEach(function (c) {
              var tr = document.createElement("tr");
              tr.innerHTML =
                "<td>" +
                esc(c.criteria_name || "") +
                "</td><td>" +
                esc(c.category || "") +
                "</td><td>" +
                esc(c.avg_rating != null ? Number(c.avg_rating).toFixed(2) : "-") +
                "</td><td>" +
                esc(c.eval_count != null ? String(c.eval_count) : "") +
                "</td>";
              critBodyEl.appendChild(tr);
            });
          }
        }

        lastLoginEl.textContent = fmt(detail.last_login || null);
        lastLogoutEl.textContent = fmt(detail.last_logout || null);

        var items = Array.isArray(detail.recent_activities) ? detail.recent_activities : [];
        if (!items.length) {
          bodyEl.innerHTML =
            '<tr><td colspan="3" class="text-muted text-center">No rows in faculty_logins for this faculty.</td></tr>';
        } else {
          bodyEl.innerHTML = "";
          items.forEach(function (item) {
            var tr = document.createElement("tr");
            tr.innerHTML =
              "<td>" +
              esc(item.activity || "Login session") +
              "</td><td>" +
              esc(fmt(item.logged_in_at || null)) +
              "</td><td>" +
              esc(fmt(item.logged_out_at || null)) +
              "</td>";
            bodyEl.appendChild(tr);
          });
        }
      });
    });

    if (printBtn) {
      printBtn.addEventListener("click", function () {
        var now = new Date();

        var evalRows = "";
        if (evalBodyEl) {
          evalBodyEl.querySelectorAll("tr").forEach(function (tr) {
            var tds = tr.querySelectorAll("td");
            if (tds.length === 5) {
              evalRows +=
                "<tr><td>" +
                esc(tds[0].textContent) +
                "</td><td>" +
                esc(tds[1].textContent) +
                "</td><td>" +
                esc(tds[2].textContent) +
                "</td><td>" +
                esc(tds[3].textContent) +
                "</td><td>" +
                esc(tds[4].textContent) +
                "</td></tr>";
            } else if (tds.length === 1) {
              evalRows += '<tr><td colspan="5">' + esc(tds[0].textContent) + "</td></tr>";
            }
          });
        }
        if (evalRows === "") {
          evalRows = '<tr><td colspan="5">No evaluations.</td></tr>';
        }

        var critRows = "";
        if (critBodyEl && critWrap && !critWrap.classList.contains("d-none")) {
          critBodyEl.querySelectorAll("tr").forEach(function (tr) {
            var tds = tr.querySelectorAll("td");
            if (tds.length === 4) {
              critRows +=
                "<tr><td>" +
                esc(tds[0].textContent) +
                "</td><td>" +
                esc(tds[1].textContent) +
                "</td><td>" +
                esc(tds[2].textContent) +
                "</td><td>" +
                esc(tds[3].textContent) +
                "</td></tr>";
            }
          });
        }

        var printable = window.open("", "_blank", "width=900,height=700");
        if (!printable) return;
        var ratingBlock =
          "<p><strong>Avg rating:</strong> " +
          esc(fdAvgRating ? fdAvgRating.textContent : "") +
          " &nbsp;|&nbsp; <strong>Evaluations:</strong> " +
          esc(fdEvalCount ? fdEvalCount.textContent : "") +
          " &nbsp;|&nbsp; <strong>Grade:</strong> " +
          esc(fdGradeBadge ? fdGradeBadge.textContent : "") +
          " (" +
          esc(fdGradeLabel ? fdGradeLabel.textContent : "") +
          ")</p>";

        var critSection =
          critRows === ""
            ? ""
            : "<h3>Criteria averages</h3><table><thead><tr><th>Criteria</th><th>Category</th><th>Avg</th><th>#</th></tr></thead><tbody>" +
              critRows +
              "</tbody></table>";

        printable.document.write(
          "<!doctype html><html><head><meta charset='utf-8'><title>Faculty details</title>" +
            "<style>body{font-family:Arial,sans-serif;padding:24px;color:#222}h2{margin:0 0 6px}h3{margin:18px 0 8px;font-size:15px}p{margin:4px 0 10px}" +
            ".meta{color:#555;margin-bottom:14px}.grid{display:flex;gap:16px;margin-bottom:16px;flex-wrap:wrap}" +
            ".card{border:1px solid #ddd;border-radius:8px;padding:10px;flex:1;min-width:140px}.label{font-size:12px;color:#666}" +
            "table{width:100%;border-collapse:collapse;margin-top:8px}th,td{border:1px solid #ddd;padding:8px;text-align:left;font-size:13px}" +
            "th{background:#f4f4f4}@media print{body{padding:0}}</style></head><body>" +
            "<h2>Faculty details</h2>" +
            "<p class='meta'>Generated: " +
            esc(now.toLocaleString()) +
            "</p>" +
            "<p><strong>" +
            esc(nameEl.textContent) +
            "</strong></p>" +
            "<p class='meta'>" +
            esc(metaEl.textContent) +
            "</p>" +
            ratingBlock +
            critSection +
            "<h3>Submitted evaluations</h3>" +
            "<table><thead><tr><th>Date</th><th>A.Y.</th><th>Term</th><th>Rating</th><th>Comments</th></tr></thead><tbody>" +
            evalRows +
            "</tbody></table>" +
            "<p class='meta'>Faculty login/session activity: use Admin &rarr; Faculty activity logs.</p>" +
            "</body></html>"
        );
        printable.document.close();
        printable.focus();
        printable.print();
      });
    }
  }
})();
