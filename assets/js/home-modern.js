// assets/js/home-modern.js
document.addEventListener("DOMContentLoaded", () => {
  if (!document.body.classList.contains("page-home")) return;

  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const canHover = window.matchMedia("(hover: hover) and (pointer: fine)").matches;

  // ===== Reveal (blur -> clear) =====
  if (!reduceMotion) {
    const revealEls = Array.from(
      document.querySelectorAll(".home-hero__content, .section-header, .manga-card")
    );

    revealEls.forEach((el, idx) => {
      el.classList.add("reveal");
      el.style.setProperty("--reveal-delay", `${Math.min(idx * 45, 520)}ms`);
    });

    const io = new IntersectionObserver(
      (entries, obs) => {
        for (const e of entries) {
          if (!e.isIntersecting) continue;
          e.target.classList.add("is-visible");
          obs.unobserve(e.target);
        }
      },
      { threshold: 0.12, rootMargin: "0px 0px -10% 0px" }
    );

    revealEls.forEach((el) => io.observe(el));
  }

  // ===== Shimmer loading for thumbnails =====
  document.querySelectorAll(".manga-thumbnail img").forEach((img) => {
    const wrap = img.closest(".manga-thumbnail");
    if (!wrap) return;

    wrap.classList.add("img-loading");
    const done = () => wrap.classList.remove("img-loading");

    if (img.complete) done();
    else {
      img.addEventListener("load", done, { once: true });
      img.addEventListener("error", done, { once: true });
    }
  });

  // ===== 3D Tilt + shine on cards =====
  if (!reduceMotion && canHover) {
    const cards = Array.from(document.querySelectorAll(".manga-card"));
    const clamp = (v, a, b) => Math.max(a, Math.min(b, v));

    cards.forEach((card) => {
      let rect = null;
      let raf = 0;

      const updateRect = () => (rect = card.getBoundingClientRect());

      const onEnter = () => {
        updateRect();
        card.style.willChange = "transform";
      };

      const onLeave = () => {
        cancelAnimationFrame(raf);
        raf = 0;
        card.style.transform = "";
        card.style.setProperty("--mx", "50%");
        card.style.setProperty("--my", "30%");
        card.style.willChange = "";
      };

      const onMove = (ev) => {
        if (!rect) return;
        const x = ev.clientX - rect.left;
        const y = ev.clientY - rect.top;

        const px = clamp(x / rect.width, 0, 1);
        const py = clamp(y / rect.height, 0, 1);

        const rotY = (px - 0.5) * 10;     // -5..5
        const rotX = (0.5 - py) * 10;     // -5..5

        const mx = `${Math.round(px * 100)}%`;
        const my = `${Math.round(py * 100)}%`;

        if (!raf) {
          raf = requestAnimationFrame(() => {
            card.style.transform = `perspective(900px) rotateX(${rotX}deg) rotateY(${rotY}deg) translateY(-2px)`;
            card.style.setProperty("--mx", mx);
            card.style.setProperty("--my", my);
            raf = 0;
          });
        }
      };

      card.addEventListener("pointerenter", onEnter);
      card.addEventListener("pointerleave", onLeave);
      card.addEventListener("pointermove", onMove);
      window.addEventListener("resize", () => (rect = null), { passive: true });
      window.addEventListener("scroll", () => (rect = null), { passive: true });
    });
  }

  // ===== Magnetic button (CTA) =====
  if (!reduceMotion && canHover) {
    const magnets = Array.from(document.querySelectorAll(".magnetic"));
    magnets.forEach((btn) => {
      let rect = null;
      let raf = 0;

      const updateRect = () => (rect = btn.getBoundingClientRect());

      const onEnter = () => updateRect();
      const onLeave = () => {
        cancelAnimationFrame(raf);
        raf = 0;
        btn.style.transform = "";
      };

      const onMove = (ev) => {
        if (!rect) return;
        const x = (ev.clientX - rect.left) / rect.width - 0.5;
        const y = (ev.clientY - rect.top) / rect.height - 0.5;

        const tx = x * 10; // px
        const ty = y * 8;

        if (!raf) {
          raf = requestAnimationFrame(() => {
            btn.style.transform = `translate(${tx}px, ${ty}px)`;
            raf = 0;
          });
        }
      };

      btn.addEventListener("pointerenter", onEnter);
      btn.addEventListener("pointerleave", onLeave);
      btn.addEventListener("pointermove", onMove);
      window.addEventListener("resize", () => (rect = null), { passive: true });
      window.addEventListener("scroll", () => (rect = null), { passive: true });
    });
  }
      // ===== HERO SLIDER (stable) =====
  const slider = document.querySelector(".hero-slider");
  if (slider) {
    const slides = Array.from(slider.querySelectorAll(".hero-slide"));
    const dots = Array.from(slider.querySelectorAll(".hero-dot"));
    const interval = Number(slider.dataset.interval || 4500);

    let i = 0;
    let timer = null;

    const setActive = (idx) => {
      i = (idx + slides.length) % slides.length;
      slides.forEach((s, k) => s.classList.toggle("is-active", k === i));
      dots.forEach((d, k) => d.classList.toggle("is-active", k === i));
    };

    const next = () => setActive(i + 1);

    const stop = () => {
      if (timer) clearTimeout(timer);
      timer = null;
    };

    const schedule = () => {
      if (reduceMotion) return;
      stop();
      timer = setTimeout(() => {
        next();
        schedule();
      }, interval);
    };

    const start = () => {
      if (reduceMotion) return;
      if (document.hidden) return;
      schedule();
    };

    // Click dots
    dots.forEach((dot, idx) => {
      dot.addEventListener("click", () => {
        setActive(idx);
        start();
      });
    });

    // Resume when back to tab / focus
    document.addEventListener("visibilitychange", () => {
      if (document.hidden) stop();
      else start();
    });
    window.addEventListener("focus", start);
    window.addEventListener("blur", stop);

    slides.forEach((s, k) => {
      const img = s.querySelector("img");
      if (!img) return;
      if (k === 0) return;
      const pre = new Image();
      pre.src = img.src;
    });

    setActive(0);
    start();
  }


});
  // ===== Hero background follows pointer (colorful) =====
  if (!reduceMotion && canHover) {
    const hero = document.querySelector(".home-hero");
    if (hero) {
      hero.addEventListener("pointermove", (ev) => {
        const r = hero.getBoundingClientRect();
        const px = ((ev.clientX - r.left) / r.width) * 100;
        const py = ((ev.clientY - r.top) / r.height) * 100;
        hero.style.setProperty("--hx", `${px}%`);
        hero.style.setProperty("--hy", `${py}%`);
      });
    }
  }
