window.addEventListener("scroll", function () {
  const progress = document.querySelector(".scroll-progress");
  if (!progress) return;
  const st = document.documentElement.scrollTop;
  const sh = document.documentElement.scrollHeight - document.documentElement.clientHeight;
  progress.style.width = ((st / sh) * 100) + "%";
});

document.getElementById("backToTop")?.addEventListener("click", function (e) {
  e.preventDefault();
  window.scrollTo({ top: 0, behavior: "smooth" });
});

window.addEventListener("scroll", function () {
  const fab = document.querySelector(".fab");
  if (window.scrollY > 300) fab?.classList.add("visible");
  else fab?.classList.remove("visible");
});

const contactBtn = document.getElementById("contactBtn");
const contactModal = document.getElementById("contactModal");
const closeContact = document.getElementById("closeContactModal");
if (contactBtn && contactModal) {
  contactBtn.onclick = () => {
    contactModal.classList.add("active");
    document.body.style.overflow = "hidden";
  };
}
if (closeContact) {
  closeContact.onclick = () => {
    contactModal.classList.remove("active");
    document.body.style.overflow = "";
  };
}

const quickBtn = document.getElementById("quickLinksBtn");
const quickModal = document.getElementById("quickLinksModal");
const closeQuick = document.getElementById("closeQuickLinksModal");
if (quickBtn && quickModal) {
  quickBtn.onclick = () => {
    quickModal.classList.add("active");
    document.body.style.overflow = "hidden";
  };
}
if (closeQuick) {
  closeQuick.onclick = () => {
    quickModal.classList.remove("active");
    document.body.style.overflow = "";
  };
}

const resBtn = document.getElementById("resourcesBtn");
const resModal = document.getElementById("resourcesModal");
const closeRes = document.getElementById("closeResourcesModal");
if (resBtn && resModal) {
  resBtn.onclick = () => {
    resModal.classList.add("active");
    document.body.style.overflow = "hidden";
  };
}
if (closeRes) {
  closeRes.onclick = () => {
    resModal.classList.remove("active");
    document.body.style.overflow = "";
  };
}

document.querySelectorAll(".modal").forEach((m) => {
  m.addEventListener("click", function (e) {
    if (e.target === m) {
      m.classList.remove("active");
      document.body.style.overflow = "";
    }
  });
});

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") {
    document.querySelectorAll(".modal.active").forEach((m) => m.classList.remove("active"));
    document.body.style.overflow = "";
  }
});

const seasonBtnEl = document.getElementById("seasonBtn");
const seasonMenuEl = document.getElementById("seasonMenu");
if (seasonBtnEl && seasonMenuEl) {
  seasonBtnEl.addEventListener("click", (e) => {
    e.stopPropagation();
    seasonMenuEl.classList.toggle("active");
  });
  document.addEventListener("click", (e) => {
    if (!seasonBtnEl.contains(e.target) && !seasonMenuEl.contains(e.target)) {
      seasonMenuEl.classList.remove("active");
    }
  });
}

document.querySelectorAll(".season-option").forEach((opt) => {
  opt.addEventListener("click", function () {
    const season = this.getAttribute("data-season");
    document.body.classList.remove("spring", "summer", "autumn", "winter");
    if (season !== "normal") document.body.classList.add(season);
    if (seasonBtnEl) {
      seasonBtnEl.innerHTML = `<i class="bi bi-${season === "normal" ? "palette" : season === "spring" ? "flower1" : season === "summer" ? "sun" : season === "autumn" ? "tree" : "snow"}"></i>`;
    }
  });
});

window.viewAllAnnouncements = () => alert("Redirecting to announcements page...");

let previousModal = null;
document.querySelectorAll(".modal-link-item[data-modal]").forEach((item) => {
  item.addEventListener("click", function (e) {
    e.preventDefault();
    const targetId = this.getAttribute("data-modal");
    const target = document.getElementById(targetId);
    const currentModal = this.closest(".modal");
    if (target) {
      previousModal = currentModal;
      if (currentModal) currentModal.classList.remove("active");
      target.classList.add("active");
    }
  });
});

[
  "closeAboutModal",
  "closeSupportModal",
  "closePrivacyModal",
  "closeTermsModal",
  "closeUserGuideModal",
  "closeFaqModal",
  "closeAnnouncementsModal",
  "closeSystemStatusModal",
].forEach((id) => {
  const el = document.getElementById(id);
  if (el) {
    el.addEventListener("click", function () {
      el.closest(".modal").classList.remove("active");
      if (previousModal) {
        previousModal.classList.add("active");
        previousModal = null;
      } else {
        document.body.style.overflow = "";
      }
    });
  }
});

