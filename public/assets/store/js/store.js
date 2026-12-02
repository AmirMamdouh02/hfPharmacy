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
      if (data.ok) { window.StoreFx?.flyToCart(btn); window.StoreFx?.added(btn); }
      if (typeof data.count === "number") setTimeout(() => setCartCount(data.count), data.ok ? 650 : 0);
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
        b.classList.remove("pop");
        void b.offsetWidth;
        if (data.saved) b.classList.add("pop");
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

  // ===== قائمة المقارنة (لحد 4 منتجات؛ محفوظة في الجلسة فبتشتغل للزوار كمان) =====
  const cmpBar = document.querySelector("[data-compare-bar]");
  function paintCompare(items) {
    const ids = new Set(items.map((i) => String(i.id)));
    document.querySelectorAll("[data-compare]").forEach((b) => {
      const id = b.dataset.compare.match(/compare\/(\d+)/)?.[1];
      const on = ids.has(id);
      b.classList.toggle("on", on);
      b.setAttribute("aria-pressed", on ? "true" : "false");
    });
    if (!cmpBar) return;
    cmpBar.classList.toggle("d-none", !items.length);
    const slots = cmpBar.querySelectorAll(".cb-slot");
    slots.forEach((slot, i) => {
      const it = items[i];
      slot.classList.toggle("full", !!it);
      slot.title = it ? it.name : "";
      slot.innerHTML = it ? (it.image ? `<img src="${esc(it.image)}" alt="">` : `<i class="bi ${esc(it.icon)}"></i>`) : "";
    });
    const count = cmpBar.querySelector("[data-compare-count]");
    if (count) count.textContent = (S.i18n.compare_count || ":n").replace(":n", items.length);
    cmpBar.classList.remove("bump");
    void cmpBar.offsetWidth;
    cmpBar.classList.add("bump");
  }

  document.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-compare]");
    if (!btn) return;
    e.preventDefault();
    btn.classList.add("loading");
    try {
      const res = await fetch(btn.dataset.compare, {
        method: "POST",
        headers: { Accept: "application/json", "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest" },
      });
      const data = await res.json();
      if (data.items) paintCompare(data.items);
      toast(data.message, !!data.ok);
    } catch (err) {
      toast("Error", false);
    } finally {
      btn.classList.remove("loading");
    }
  });

  document.querySelector("[data-compare-clear]")?.addEventListener("click", async (e) => {
    const btn = e.currentTarget;
    try {
      await fetch(btn.dataset.compareClear, {
        method: "DELETE",
        headers: { Accept: "application/json", "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest" },
      });
      paintCompare([]);
    } catch (err) {
      toast("Error", false);
    }
  });

  // ===== عدّاد انتهاء العروض =====
  // data-format: "boxes" (أيام/ساعات/دقايق/ثواني في خانات)، "long" (2 يوم 05:12:09)، وغيره مختصر (05:12:09)
  const cds = [...document.querySelectorAll("[data-countdown]")];
  if (cds.length) {
    const pad = (n) => String(n).padStart(2, "0");
    const tick = () => {
      const now = Date.now();
      cds.forEach((el) => {
        const left = Math.max(0, Math.floor((Date.parse(el.dataset.countdown) - now) / 1000));
        const d = Math.floor(left / 86400), h = Math.floor((left % 86400) / 3600), m = Math.floor((left % 3600) / 60), s = left % 60;
        el.classList.toggle("ended", left === 0);
        if (el.dataset.format === "boxes") {
          const set = { d: pad(d), h: pad(h), m: pad(m), s: pad(s) };
          el.querySelectorAll("[data-cd]").forEach((b) => { b.textContent = set[b.dataset.cd]; });
          return;
        }
        if (left === 0) { el.textContent = S.i18n.offer_ended || ""; return; }
        const clock = `${pad(h)}:${pad(m)}:${pad(s)}`;
        const days = d > 0 ? esc((S.i18n.cd_days || ":n d").replace(":n", d)) + " " : "";
        el.innerHTML = `${days}<bdi dir="ltr">${clock}</bdi>`;
      });
    };
    tick();
    setInterval(tick, 1000);
  }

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

  // ==========================================================
  // Animations (كلها بتتلغي لو المستخدم مفعّل "تقليل الحركة")
  // ==========================================================
  const calm = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // ----- Scroll reveal: العناصر بتظهر بالتدريج وإنت نازل -----
  const REVEAL = [
    ".section-head", ".cat-tile", ".trust-item", ".need-chip", ".promo", ".how-step", ".brand-chip",
    ".faq .accordion-item", ".help-card", ".branch-box", ".product-grid > .product-card", ".deals-band",
    ".order-card", ".stat-card", ".co-step", ".cart-line", ".text-block", ".contact-card", ".rx-card",
    ".address-card", ".section-card", ".notif-row", ".pd-section", ".pd-tabs", ".cta-band", ".page-card",
    ".footer-perks .trust-item", ".acc-welcome", ".empty-card",
  ].join(",");
  if (!calm && "IntersectionObserver" in window) {
    const io = new IntersectionObserver((entries) => entries.forEach((en) => {
      if (en.isIntersecting) { en.target.classList.add("in"); io.unobserve(en.target); }
    }), { rootMargin: "0px 0px -8% 0px", threshold: 0.08 });
    const vh = window.innerHeight;
    document.querySelectorAll(REVEAL).forEach((el) => {
      if (el.closest(".mega, .offcanvas, .dropdown-menu, .scroller-track, .tab-pane:not(.active)")) return;
      // اللي ظاهر أصلًا أول ما الصفحة تفتح بيفضل زي ما هو (من غير أنيميشن)
      if (el.getBoundingClientRect().top < vh) return;
      // تأخير بسيط متدرج بين العناصر الأخوات (أقصى حد 0.4 ثانية)
      const idx = [...el.parentElement.children].indexOf(el);
      el.style.setProperty("--d", `${Math.min(idx, 8) * 0.05}s`);
      el.classList.add("reveal");
      io.observe(el);
    });
  }

  // ----- شريط التوصيل المجاني بيتملى -----
  document.querySelectorAll("[data-grow]").forEach((el) => setTimeout(() => el.classList.add("grown"), 250));

  // ----- خط التتبع في صفحة الطلب بيتلوّن لحد الخطوة الحالية -----
  document.querySelectorAll(".track").forEach((t) => {
    const steps = [...t.querySelectorAll(".track-step")];
    const cur = steps.findIndex((s) => s.classList.contains("current"));
    if (cur > 0) t.style.setProperty("--done", `${(cur / (steps.length - 1)) * 100}%`);
  });

  // ----- الأرقام في كروت الحساب بتعد من 0 -----
  if (!calm) document.querySelectorAll("[data-count]").forEach((el) => {
    const end = Number(el.dataset.count);
    if (!end) return;
    const t0 = performance.now();
    const tick = (t) => {
      const k = Math.min(1, (t - t0) / 900);
      el.textContent = Math.round(end * (1 - Math.pow(1 - k, 3)));
      if (k < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  });

  // ----- حذف منتج من السلة: يختفي بنعومة قبل ما الصفحة تتحدث -----
  document.querySelectorAll("[data-remove-line]").forEach((form) => form.addEventListener("submit", (e) => {
    const line = form.closest(".cart-line");
    if (calm || !line || form.dataset.going) return;
    e.preventDefault();
    form.dataset.going = "1";
    line.classList.add("removing");
    setTimeout(() => form.submit(), 280);
  }));

  // ----- "تطير" للسلة لما تضيف منتج -----
  window.StoreFx = {
    flyToCart(btn) {
      if (calm) return;
      const target = [...document.querySelectorAll("[data-cart-count]")].map((b) => b.parentElement)
        .find((el) => el.offsetParent !== null);
      if (!target) return;
      const card = btn.closest(".product-card") || document.querySelector(".pd-main");
      const img = card?.querySelector("img");
      const from = (card?.querySelector(".product-media, .pd-main") || btn).getBoundingClientRect();
      const to = target.getBoundingClientRect();
      const ghost = document.createElement("div");
      ghost.className = "fly-ghost";
      ghost.innerHTML = img ? `<img src="${esc(img.src)}" alt="">` : `<i class="bi bi-bag-plus"></i>`;
      ghost.style.left = `${from.left + from.width / 2 - 27}px`;
      ghost.style.top = `${from.top + from.height / 2 - 27}px`;
      document.body.appendChild(ghost);
      const dx = to.left + to.width / 2 - (from.left + from.width / 2);
      const dy = to.top + to.height / 2 - (from.top + from.height / 2);
      requestAnimationFrame(() => {
        ghost.style.transform = `translate(${dx}px, ${dy}px) scale(.25)`;
        ghost.style.opacity = ".3";
      });
      setTimeout(() => ghost.remove(), 800);
    },
    added(btn) {
      if (!btn.classList.contains("btn-add")) return;
      const icon = btn.querySelector("i");
      const old = icon?.className;
      btn.classList.add("added");
      if (icon) icon.className = "bi bi-check-lg";
      setTimeout(() => { btn.classList.remove("added"); if (icon) icon.className = old; }, 1400);
    },
  };

  // ===== Hero: العنوان اللي بيتغير + الحركة مع الماوس =====
  const hx = document.querySelector("[data-hx]");
  if (hx) {
    const rot = hx.querySelector("[data-rotator]");
    const words = rot ? [...rot.children] : [];
    if (!calm && words.length > 1) {
      let i = 0;
      setInterval(() => {
        if (document.hidden) return;
        const cur = words[i];
        i = (i + 1) % words.length;
        const next = words[i];
        cur.classList.remove("is-on");
        cur.classList.add("is-out");
        cur.setAttribute("aria-hidden", "true");
        next.classList.remove("is-out");
        next.classList.add("is-on");
        next.removeAttribute("aria-hidden");
        setTimeout(() => cur.classList.remove("is-out"), 700);
        // الخط الأحمر تحت الكلمة يترسم من جديد
        rot.classList.add("redraw");
        void rot.offsetWidth;
        rot.classList.remove("redraw");
      }, 3200);
    }

    // سبوت لايت خفيف بيمشي مع الماوس على الخلفية
    if (!calm && window.matchMedia("(pointer: fine)").matches) {
      let sraf = 0;
      hx.addEventListener("pointermove", (e) => {
        if (sraf) return;
        sraf = requestAnimationFrame(() => {
          sraf = 0;
          const r = hx.getBoundingClientRect();
          hx.style.setProperty("--sx", ((e.clientX - r.left) / r.width * 100).toFixed(1) + "%");
          hx.style.setProperty("--sy", ((e.clientY - r.top) / r.height * 100).toFixed(1) + "%");
        });
      });
    }

    // دِك العروض: بيتقلب لوحده، يقف لما الماوس/الفوكس عليه، والكارت اللي قدام بيميل مع الماوس
    const deck = hx.querySelector("[data-deck]");
    if (deck) {
      const cards = [...deck.querySelectorAll(".hx-card")];
      const dots = [...hx.querySelectorAll("[data-deck-go]")];
      const nav = dots[0]?.parentElement;
      const DUR = 5000;
      let order = cards.map((_, i) => i); // order[0] = الكارت اللي قدام
      let timer = 0, busy = false, hover = false;
      if (nav) nav.style.setProperty("--hx-dur", DUR / 1000 + "s");

      const paint = () => {
        order.forEach((ci, pos) => {
          const c = cards[ci];
          c.dataset.pos = String(Math.min(pos, 3));
          const front = pos === 0;
          c.inert = !front;
          c.toggleAttribute("aria-hidden", !front);
        });
        dots.forEach((d, i) => {
          const on = i === order[0];
          d.classList.toggle("is-on", on);
          d.toggleAttribute("aria-current", on);
          if (on) { const bar = d.firstElementChild; bar.style.animation = "none"; void bar.offsetWidth; bar.style.animation = ""; }
        });
      };
      const goTo = (target) => {
        if (busy || order[0] === target) return;
        busy = true;
        const front = cards[order[0]];
        front.classList.add("is-toss");
        setTimeout(() => {
          order = [target, ...order.filter((i) => i !== target)];
          front.classList.remove("is-toss");
          paint();
          busy = false;
        }, calm ? 0 : 380);
      };
      const next = () => goTo(order[1]);
      const play = () => {
        clearInterval(timer);
        if (calm || cards.length < 2) return;
        timer = setInterval(() => { if (!document.hidden && !hover && !hx.classList.contains("hx-paused")) next(); }, DUR);
      };
      dots.forEach((d) => d.addEventListener("click", () => { goTo(+d.dataset.deckGo); play(); }));
      const pause = (v) => { hover = v; nav?.classList.toggle("is-paused", v); };
      deck.addEventListener("pointerenter", () => pause(true));
      deck.addEventListener("focusin", () => pause(true));
      deck.addEventListener("focusout", () => pause(false));
      deck.addEventListener("pointerleave", () => {
        pause(false);
        const inner = cards[order[0]].querySelector(".hx-card-in");
        inner.style.setProperty("--tx", "0deg");
        inner.style.setProperty("--ty", "0deg");
      });
      if (!calm && window.matchMedia("(pointer: fine)").matches) {
        deck.addEventListener("pointermove", (e) => {
          const inner = cards[order[0]].querySelector(".hx-card-in");
          const r = inner.getBoundingClientRect();
          const x = (e.clientX - r.left) / r.width - 0.5;
          const y = (e.clientY - r.top) / r.height - 0.5;
          inner.style.setProperty("--tx", (x * 16).toFixed(2) + "deg");
          inner.style.setProperty("--ty", (y * -16).toFixed(2) + "deg");
          inner.style.setProperty("--gx", (100 - (x + 0.5) * 100).toFixed(1) + "%");
        });
      }
      // سحب بالصباع على الموبايل
      let sx0 = null;
      deck.addEventListener("touchstart", (e) => { sx0 = e.touches[0].clientX; }, { passive: true });
      deck.addEventListener("touchend", (e) => {
        if (sx0 === null) return;
        const dx = e.changedTouches[0].clientX - sx0;
        sx0 = null;
        if (Math.abs(dx) > 40) { next(); play(); }
      });
      play();
    }

    // parallax: الطبقات بتتحرك بعكس الماوس بدرجات مختلفة (--d في كل طبقة)
    const stage = hx.querySelector("[data-parallax]");
    if (!calm && stage && window.matchMedia("(pointer: fine)").matches) {
      let raf = 0;
      hx.addEventListener("pointermove", (e) => {
        if (raf) return;
        raf = requestAnimationFrame(() => {
          raf = 0;
          const r = hx.getBoundingClientRect();
          const x = ((e.clientX - r.left) / r.width - 0.5) * -2;
          const y = ((e.clientY - r.top) / r.height - 0.5) * -2;
          hx.style.setProperty("--mx", x.toFixed(3));
          hx.style.setProperty("--my", y.toFixed(3));
        });
      });
      hx.addEventListener("pointerleave", () => {
        hx.style.setProperty("--mx", "0");
        hx.style.setProperty("--my", "0");
      });
    }

    // الأنيميشن التقيلة بتقف لما الهيرو يبقى برا الشاشة (توفير بطارية)
    if ("IntersectionObserver" in window) {
      new IntersectionObserver(([en]) => hx.classList.toggle("hx-paused", !en.isIntersecting)).observe(hx);
    }
  }

  // ===== "اتشرى معاه": الإجمالي + إضافة المختار للسلة =====
  document.querySelectorAll("[data-together]").forEach((box) => {
    const boxes = [...box.querySelectorAll("input[type=checkbox]")];
    const sumEl = box.querySelector("[data-together-sum]");
    const btn = box.querySelector("[data-together-add]");
    const refresh = () => {
      const sum = boxes.filter((b) => b.checked).reduce((a, b) => a + Number(b.dataset.price), 0);
      sumEl.textContent = sum.toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      box.querySelectorAll(".together-item").forEach((l) => l.classList.toggle("off", !l.querySelector("input").checked));
    };
    boxes.forEach((b) => b.addEventListener("change", refresh));
    btn?.addEventListener("click", async () => {
      btn.classList.add("loading");
      let last = null;
      for (const b of boxes.filter((x) => x.checked)) {
        try {
          const res = await fetch(S.cartAdd, {
            method: "POST",
            headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": csrf },
            body: JSON.stringify({ product_id: Number(b.value), quantity: 1 }),
          });
          last = await res.json();
        } catch (err) { /* keep going */ }
      }
      btn.classList.remove("loading");
      if (last) {
        window.StoreFx?.flyToCart(btn);
        if (typeof last.count === "number") setCartCount(last.count);
        toast(last.ok ? S.i18n.view_cart : last.message, !!last.ok, !!last.ok);
      }
    });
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

// ===== معلومات الأدوية (openFDA): النشرة في صفحة المنتج + فحص تفاعلات السلة =====
(() => {
  const loadInto = async (el, url) => {
    if (!el || el.dataset.loaded) return;
    el.dataset.loaded = "1";
    try {
      const res = await fetch(url, { headers: { Accept: "text/html", "X-Requested-With": "XMLHttpRequest" }, credentials: "same-origin" });
      if (!res.ok) throw new Error(res.status);
      el.innerHTML = await res.text();
    } catch (e) {
      el.innerHTML = "";
      el.hidden = true;
    }
  };

  // النشرة: بتتحمّل أول ما العميل يفتح التاب
  const pane = document.querySelector("[data-leaflet-url]");
  const tab = document.getElementById("leaflet-tab");
  if (pane && tab) {
    tab.addEventListener("show.bs.tab", () => loadInto(pane, pane.dataset.leafletUrl));
  }
  if (tab && location.hash === "#leaflet") { tab.click(); }

  // السلة: فحص التفاعلات بعد تحميل الصفحة، ويتعاد لما السلة تتغيّر
  const box = document.querySelector("[data-interactions-url]");
  if (box) {
    const run = () => { delete box.dataset.loaded; box.hidden = false; loadInto(box, box.dataset.interactionsUrl); };
    run();
    let t;
    document.addEventListener("cart:changed", () => { clearTimeout(t); t = setTimeout(run, 600); });
  }
})();
