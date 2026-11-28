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

  // Shared ApexCharts defaults (font + direction)
  if (window.Apex) {
    const rtl = document.documentElement.dir === "rtl";
    window.Apex.chart = { fontFamily: rtl ? "Cairo, sans-serif" : "Nunito, sans-serif" };
  }
})();
