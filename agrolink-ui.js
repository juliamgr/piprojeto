/* Agrolink — interações visuais. Não depende de script.js e falha em silêncio. */
(() => {
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const $ = s => document.querySelector(s);

  // Cabeçalho ganha sombra ao rolar; foto do hero desliza levemente
  const header = $(".site-header"), heroImg = $(".hero-image");
  const onScroll = () => {
    header?.classList.toggle("is-scrolled", scrollY > 12);
    if (heroImg && !reduce && scrollY < 800) heroImg.style.translate = `0 ${Math.round(scrollY * 0.05)}px`;
  };
  addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  // Avisos: espelha o #status (usado pelo script.js) como toast e anima a sacola
  const status = $("#status");
  if (status) {
    const stack = document.createElement("div");
    stack.className = "toast-stack";
    document.body.append(stack);
    new MutationObserver(() => {
      const msg = status.textContent.trim();
      if (!msg) return;
      const t = document.createElement("div");
      t.className = "toast";
      t.textContent = msg;
      stack.append(t);
      setTimeout(() => t.remove(), 3300);
      const bag = $("#open-cart");
      if (bag && /adicionado/i.test(msg)) {
        bag.classList.remove("bump");
        void bag.offsetWidth;
        bag.classList.add("bump");
      }
    }).observe(status, { childList: true, characterData: true, subtree: true });
  }

  // Quando a seção entra na tela: contadores e trajeto "da horta até você"
  const countUp = el => {
    const m = el.textContent.trim().match(/^([\d.,]+)(.*)$/);
    if (!m || reduce) return;
    const dec = m[1].includes(",") ? m[1].split(",")[1].length : 0;
    const end = parseFloat(m[1].replace(/\./g, "").replace(",", "."));
    const t0 = performance.now(), dur = 1400;
    const step = now => {
      const p = Math.min((now - t0) / dur, 1), v = end * (1 - Math.pow(1 - p, 3));
      el.textContent = v.toFixed(dec).replace(".", ",") + m[2];
      if (p < 1) requestAnimationFrame(step);
    };
    el.textContent = (0).toFixed(dec).replace(".", ",") + m[2];
    requestAnimationFrame(step);
  };
  const targets = [...document.querySelectorAll(".hero-proof strong, .impact-stats strong, .steps-grid")];
  if ("IntersectionObserver" in window) {
    const io = new IntersectionObserver(entries => entries.forEach(e => {
      if (!e.isIntersecting) return;
      io.unobserve(e.target);
      e.target.classList.contains("steps-grid") ? e.target.classList.add("in-view") : countUp(e.target);
    }), { threshold: 0.4 });
    targets.forEach(t => io.observe(t));
  } else {
    $(".steps-grid")?.classList.add("in-view");
  }

  // No celular, o seletor de município sai do cabeçalho e vai para junto do CEP
  const loc = $(".location-select"), actions = $(".header-actions"), locate = $(".catalog-locate");
  if (loc && actions && locate) {
    const mq = matchMedia("(max-width: 820px)");
    const place = () => mq.matches ? locate.append(loc) : actions.insertBefore(loc, actions.children[2] || null);
    mq.addEventListener("change", place);
    place();
  }

  addEventListener("keydown", e => { if (e.key === "Escape" && !$("#cart-layer")?.hidden) $("#close-cart")?.click(); });
})();
