(function () {
  "use strict";

  const select = (el, all = false) => {
    el = el.trim();
    return all ? [...document.querySelectorAll(el)] : document.querySelector(el);
  };

  const on = (type, el, listener, all = false) => {
    const target = select(el, all);
    if (!target) return;
    if (all) target.forEach(e => e.addEventListener(type, listener));
    else target.addEventListener(type, listener);
  };

  // Sidebar toggle
  on("click", ".toggle-sidebar-btn", () => document.body.classList.toggle("toggle-sidebar"));

  // Mobile search bar toggle
  on("click", ".search-bar-toggle", (e) => {
    e.preventDefault();
    select(".search-bar").classList.toggle("search-bar-show");
  });

  // Back to top
  const backToTop = select(".back-to-top");
  if (backToTop) {
    const toggle = () => backToTop.classList.toggle("active", window.scrollY > 100);
    window.addEventListener("load", toggle);
    document.addEventListener("scroll", toggle);
    backToTop.addEventListener("click", (e) => {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
  }

  // ===== Alerts bell: refresh every minute =====
  const alertsEl = select("#alerts");
  if (alertsEl) {
    const i18n = JSON.parse(alertsEl.dataset.i18n || "{}");
    const badge = select("#alerts-badge");
    const menu = select("#alerts-menu");
    const baseTitle = document.title.replace(/^\(\d+\)\s*/, "");
    const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

    const render = (data) => {
      badge.textContent = data.count;
      badge.dataset.urgent = data.urgent;
      badge.classList.toggle("d-none", data.count === 0);
      badge.classList.toggle("bg-danger", data.urgent > 0);
      badge.classList.toggle("pulse", data.urgent > 0);
      badge.classList.toggle("bg-primary", data.urgent === 0);
      document.title = data.urgent > 0 ? `(${data.urgent}) ${baseTitle}` : baseTitle;

      const header = data.count ? i18n.header.replace(":count", data.count) : i18n.empty;
      menu.innerHTML = `<li class="dropdown-header">${esc(header)}</li>` + data.items.map((a) => `
        <li><hr class="dropdown-divider"></li>
        <li><a class="notification-item ${a.urgent ? "urgent" : ""}" href="${esc(a.url)}">
          <i class="bi ${esc(a.icon)} text-${esc(a.color)}"></i>
          <div><h4>${esc(a.text)}</h4>${a.sub ? `<p>${esc(a.sub)}</p>` : ""}</div>
        </a></li>`).join("");
    };

    const refresh = async () => {
      if (document.hidden) return;
      try {
        // X-Requested-With: علشان Laravel ما يعتبرش الطلب ده "آخر صفحة" (back() بيرجعلها)
        const res = await fetch(alertsEl.dataset.url, { headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" }, credentials: "same-origin" });
        if (res.ok) render(await res.json());
      } catch (e) { /* offline: keep the last state */ }
    };

    const initialUrgent = Number(badge.dataset.urgent || 0);
    if (initialUrgent > 0) document.title = `(${initialUrgent}) ${baseTitle}`;
    setInterval(refresh, 60000);
    document.addEventListener("visibilitychange", () => { if (!document.hidden) refresh(); });
  }

  // Shared ApexCharts defaults (font + direction)
  if (window.Apex) {
    const rtl = document.documentElement.dir === "rtl";
    window.Apex.chart = { fontFamily: rtl ? "Cairo, sans-serif" : "Nunito, sans-serif" };
  }
})();
