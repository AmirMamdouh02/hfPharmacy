(function () {
  "use strict";

  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  const S = window.Store || { i18n: {} };
  const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

  // ===== Toast =====
  function toast(message, ok = true, withCartLink = false) {
    const box = document.getElementById("toasts");
    if (!box || !message) return;
    const el = document.createElement("div");
    el.className = `toast align-items-center text-bg-${ok ? "success" : "danger"}`;
    el.setAttribute("role", "status");
    el.innerHTML = `<div class="d-flex"><div class="toast-body">
        <i class="bi bi-${ok ? "check-circle" : "exclamation-circle"}"></i> ${esc(message)}
        ${withCartLink ? `<a href="${esc(S.cartUrl)}" class="text-white fw-bold ms-2 text-decoration-underline">${esc(S.i18n.view_cart)}</a>` : ""}
      </div><button type="button" class="btn-close btn-close-white m-auto me-2" data-bs-dismiss="toast"></button></div>`;
    box.appendChild(el);
    const t = new bootstrap.Toast(el, { delay: 3500 });
    el.addEventListener("hidden.bs.toast", () => el.remove());
    t.show();
  }

  function setCartCount(count) {
    document.querySelectorAll("[data-cart-count]").forEach((b) => {
      b.textContent = count;
      b.classList.toggle("d-none", !count);
      b.classList.remove("bump");
      void b.offsetWidth;
      b.classList.add("bump");
    });
  }

  // ===== Add to cart (ajax, with fallback to normal form post if JS fails) =====
  document.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-add-to-cart]");
    if (!btn) return;
    e.preventDefault();

    const qtyInput = btn.dataset.qtyFrom ? document.querySelector(btn.dataset.qtyFrom) : null;
    const quantity = qtyInput ? Math.max(1, parseInt(qtyInput.value || "1", 10)) : 1;

    btn.classList.add("loading");
    try {
      const res = await fetch(S.cartAdd, {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": csrf },
        body: JSON.stringify({ product_id: Number(btn.dataset.addToCart), quantity }),
      });
      const data = await res.json();
      if (typeof data.count === "number") setCartCount(data.count);
      toast(data.message || (data.errors && Object.values(data.errors)[0][0]), !!data.ok, !!data.ok);
    } catch (err) {
      toast("Error", false);
    } finally {
      btn.classList.remove("loading");
    }
  });

  // ===== Quantity steppers =====
  document.querySelectorAll(".qty-stepper").forEach((wrap) => {
    const input = wrap.querySelector("input");
    const max = Number(wrap.dataset.max || input.max || 99);
    const min = Number(input.min || 1);
    let timer;
    const commit = () => {
      if (wrap.hasAttribute("data-autosubmit")) {
        clearTimeout(timer);
        timer = setTimeout(() => wrap.closest("form").submit(), 500);
      }
    };
    wrap.querySelectorAll("[data-step]").forEach((b) => b.addEventListener("click", () => {
      const v = Math.min(max, Math.max(min, (parseInt(input.value || "0", 10) || 0) + Number(b.dataset.step)));
      if (String(v) !== input.value) { input.value = v; commit(); }
    }));
    input.addEventListener("change", () => {
      input.value = Math.min(max, Math.max(min, parseInt(input.value || "0", 10) || min));
      commit();
    });
  });

  // ===== Product gallery thumbs =====
  document.querySelectorAll(".pd-thumb").forEach((t) => t.addEventListener("click", () => {
    const main = document.getElementById("pd-main-img");
    if (main) main.src = t.dataset.img;
    document.querySelectorAll(".pd-thumb").forEach((x) => x.classList.toggle("active", x === t));
  }));

  // ===== Search suggestions =====
  document.querySelectorAll("[data-suggest]").forEach((input) => {
    const box = input.parentElement.querySelector(".suggest-box");
    let timer, ctrl, active = -1;

    const hide = () => { box.classList.add("d-none"); active = -1; };
    const items = () => [...box.querySelectorAll(".sg-item")];

    input.addEventListener("input", () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) return hide();
      timer = setTimeout(async () => {
        ctrl?.abort();
        ctrl = new AbortController();
        try {
          const res = await fetch(`${input.dataset.suggest}?q=${encodeURIComponent(q)}`, { headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" }, signal: ctrl.signal });
          const data = await res.json();
          let html = "";
          if (data.categories.length) {
            html += data.categories.map((c) => `<a class="sg-item" href="${esc(c.url)}"><span class="sg-thumb"><i class="bi bi-grid"></i></span><span class="fw-semibold">${esc(c.name)}</span></a>`).join("");
          }
          html += data.products.map((p) => `
            <a class="sg-item" href="${esc(p.url)}">
              <span class="sg-thumb">${p.image ? `<img src="${esc(p.image)}" alt="">` : `<i class="bi ${esc(p.icon)}"></i>`}</span>
              <span class="flex-grow-1 min-w-0"><span class="d-block fw-semibold text-truncate">${esc(p.name)}</span><small class="text-muted">${esc(p.meta)}</small></span>
              <span class="small fw-bold text-nowrap ${p.in_stock ? "" : "text-muted"}">${p.in_stock ? esc(p.price) + " " + esc(S.i18n.currency) : esc(S.i18n.out)}</span>
            </a>`).join("");
          html = html || `<div class="p-3 text-muted small">${esc(S.i18n.no_results)}</div>`;
          html += `<a class="sg-all" href="${esc(input.form.action)}?q=${encodeURIComponent(q)}">${esc(S.i18n.see_all)} <i class="bi bi-search"></i></a>`;
          box.innerHTML = html;
          box.classList.remove("d-none");
          active = -1;
        } catch (e) { /* aborted */ }
      }, 220);
    });

    input.addEventListener("keydown", (e) => {
      const list = items();
      if (box.classList.contains("d-none") || !list.length) return;
      if (e.key === "ArrowDown" || e.key === "ArrowUp") {
        e.preventDefault();
        active = (active + (e.key === "ArrowDown" ? 1 : -1) + list.length) % list.length;
        list.forEach((el, i) => el.classList.toggle("active", i === active));
      } else if (e.key === "Enter" && active >= 0) {
        e.preventDefault();
        window.location = list[active].href;
      } else if (e.key === "Escape") {
        hide();
      }
    });

    document.addEventListener("click", (e) => { if (!input.parentElement.contains(e.target)) hide(); });
  });

  // ===== Wishlist hearts (ajax; guests go to sign-in) =====
  document.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-wishlist]");
    if (!btn) return;
    e.preventDefault();
    btn.classList.add("loading");
    try {
      const res = await fetch(btn.dataset.wishlist, {
        method: "POST",
        headers: { Accept: "application/json", "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest" },
      });
      const data = res.headers.get("content-type")?.includes("json") ? await res.json() : null;
      if (!data || !data.ok) {
        // ضيف (أو حساب موظف): نوديه صفحة الدخول
        toast(S.i18n.login_to_save, false);
        if (res.status === 401 || res.redirected) setTimeout(() => (window.location = S.loginUrl), 900);
        return;
      }
      document.querySelectorAll(`[data-wishlist="${CSS.escape(btn.dataset.wishlist)}"]`).forEach((b) => {
        b.classList.toggle("on", data.saved);
        b.setAttribute("aria-pressed", data.saved ? "true" : "false");
        const label = data.saved ? S.i18n.remove_wishlist : S.i18n.add_wishlist;
        b.setAttribute("aria-label", label);
        b.title = label;
        const icon = b.querySelector("i");
        if (icon) icon.className = `bi ${data.saved ? "bi-heart-fill" : "bi-heart"}`;
      });
      document.querySelectorAll("[data-wishlist-count]").forEach((c) => {
        c.textContent = data.count;
        c.classList.toggle("d-none", !data.count);
      });
      toast(data.message, true);
    } catch (err) {
      toast("Error", false);
    } finally {
      btn.classList.remove("loading");
    }
  });

  // ===== Rotating announcement bar =====
  const ann = document.querySelector("[data-announce]");
  if (ann) {
    const msgs = [...ann.children];
    let i = Math.max(0, msgs.findIndex((m) => m.classList.contains("on")));
    if (msgs.length > 1) setInterval(() => {
      msgs[i].classList.remove("on");
      i = (i + 1) % msgs.length;
      msgs[i].classList.add("on");
    }, 4500);
  }

  // ===== Header shadow + back-to-top + sticky buy bar =====
  const header = document.getElementById("storeHeader");
  const toTop = document.querySelector("[data-to-top]");
  const stickyBuy = document.querySelector("[data-sticky-buy]");
  const buyAnchor = document.querySelector(".pd-buy");
  const onScroll = () => {
    const y = window.scrollY;
    header?.classList.toggle("scrolled", y > 10);
    toTop?.classList.toggle("show", y > 600);
    if (stickyBuy && buyAnchor) stickyBuy.classList.toggle("show", buyAnchor.getBoundingClientRect().bottom < 0);
  };
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();
  toTop?.addEventListener("click", () => window.scrollTo({ top: 0 }));
  if (header) document.documentElement.style.setProperty("--header-h", header.offsetHeight + "px");

  // ===== Horizontal product scrollers =====
  document.querySelectorAll("[data-scroller]").forEach((wrap) => {
    const track = wrap.querySelector(".scroller-track");
    const nav = document.querySelector(`[data-scroller-nav="${wrap.dataset.scroller}"]`);
    if (!track || !nav) return;
    const [prev, next] = nav.querySelectorAll("button");
    const rtl = document.dir === "rtl";
    // في RTL الـ scrollLeft بيبقى سالب في المتصفحات الحديثة
    const update = () => {
      const max = track.scrollWidth - track.clientWidth;
      const pos = Math.abs(track.scrollLeft);
      prev.disabled = pos < 4;
      next.disabled = pos > max - 4;
    };
    const go = (dir) => track.scrollBy({ left: dir * track.clientWidth * 0.9 * (rtl ? -1 : 1), behavior: "smooth" });
    prev.addEventListener("click", () => go(-1));
    next.addEventListener("click", () => go(1));
    track.addEventListener("scroll", update, { passive: true });
    window.addEventListener("resize", update);
    update();
  });

  // ===== Copy link =====
  document.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-copy-link]");
    if (!btn) return;
    try {
      await navigator.clipboard.writeText(btn.dataset.copyLink || window.location.href);
      toast(S.i18n.link_copied, true);
    } catch (err) { /* clipboard blocked */ }
  });
})();
