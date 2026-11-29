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

  // ===== Header search: order numbers / phone numbers go to orders, the rest to products =====
  const searchForm = select(".search-form[data-orders-url]");
  if (searchForm) {
    searchForm.addEventListener("submit", (e) => {
      const q = searchForm.q.value.trim();
      if (!q) { e.preventDefault(); return; }
      if (/^(hf-?)?\d{3,}$/i.test(q.replace(/[\s+]/g, ""))) searchForm.action = searchForm.dataset.ordersUrl;
    });
  }

  // ===== Mobile sidebar: tap outside closes it =====
  document.addEventListener("click", (e) => {
    if (window.innerWidth >= 1200 || !document.body.classList.contains("toggle-sidebar")) return;
    if (e.target.closest(".sidebar, .toggle-sidebar-btn")) return;
    document.body.classList.remove("toggle-sidebar");
  });

  // ==========================================================
  // Animations (off when the user prefers reduced motion)
  // ==========================================================
  const calm = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const main = select("#main");

  if (!calm && main) {
    const vh = window.innerHeight;
    const items = [...main.querySelectorAll(".card, .status-tabs, .stat-pill, .kpi-card, .alert")]
      .filter((el) => !el.parentElement.closest(".card"));

    // اللي ظاهر أول ما الصفحة تفتح: دخول متدرج (Web Animations — لو اتوقف الكارت بيفضل ظاهر)
    const above = items.filter((el) => el.getBoundingClientRect().top < vh);
    if (!document.hidden && el_animate_ok()) {
      above.forEach((el, i) => el.animate(
        [{ opacity: 0, transform: "translateY(16px)" }, { opacity: 1, transform: "none" }],
        { duration: 500, delay: Math.min(i, 10) * 60, easing: "cubic-bezier(.2,.8,.2,1)" }
      ));
    }

    // اللي تحت: يظهر وإنت نازل
    const below = items.filter((el) => !above.includes(el));
    if (below.length && "IntersectionObserver" in window) {
      const io = new IntersectionObserver((entries) => entries.forEach((en) => {
        if (en.isIntersecting) { en.target.classList.add("in"); io.unobserve(en.target); }
      }), { rootMargin: "0px 0px -6% 0px", threshold: 0.06 });
      below.forEach((el) => {
        const idx = [...el.parentElement.parentElement.children].indexOf(el.parentElement);
        el.style.setProperty("--d", `${Math.min(Math.max(idx, 0), 4) * 0.06}s`);
        el.classList.add("reveal");
        io.observe(el);
      });
    }

    // أرقام كروت الداشبورد بتعد من الصفر (الرقم الحقيقي بيفضل مكتوب لحد ما العد يبدأ)
    if (!document.hidden) {
      main.querySelectorAll(".info-card h6, .stat-pill .stat-value, .kpi-card .kpi-value").forEach((el) => {
        const text = el.textContent.trim();
        const m = text.match(/[\d.,]+/);
        if (!m) return;
        const end = Number(m[0].replace(/,/g, ""));
        if (!Number.isFinite(end) || end <= 0) return;
        const decimals = (m[0].split(".")[1] || "").length;
        const fmt = (v) => v.toLocaleString("en-US", { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        const t0 = performance.now();
        const tick = (t) => {
          const k = Math.min(1, (t - t0) / 1000);
          el.textContent = text.replace(m[0], fmt(end * (1 - Math.pow(1 - k, 3))));
          if (k < 1) requestAnimationFrame(tick); else el.textContent = text;
        };
        requestAnimationFrame(tick);
      });
    }
  }

  function el_animate_ok() { return typeof Element.prototype.animate === "function"; }

  // Shared ApexCharts defaults (font + direction)
  if (window.Apex) {
    const rtl = document.documentElement.dir === "rtl";
    window.Apex.chart = { fontFamily: rtl ? "Cairo, sans-serif" : "Nunito, sans-serif" };
  }
})();
