/* HeartCore - progressive enhancement. The site is fully server-rendered;
   this only adds the motion/interaction the original prototype had. */
(function () {
  "use strict";

  /* Sticky header: transparent over a hero, solid after scroll. Pages without
     a hero opt in via data-solid-nav on <body>. */
  var header = document.querySelector(".hc-header");
  var body = document.body;
  if (header) {
    var alwaysSolid = body.hasAttribute("data-solid-nav");
    var onScroll = function () {
      if (alwaysSolid || window.scrollY > 80) header.classList.add("is-solid");
      else header.classList.remove("is-solid");
    };
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
  }

  /* Mobile menu */
  var burger = document.querySelector("[data-burger]");
  var overlay = document.querySelector("[data-mobile]");
  var closeBtn = document.querySelector("[data-mobile-close]");
  var open = function () { if (overlay) { overlay.classList.add("is-open"); body.style.overflow = "hidden"; } };
  var close = function () { if (overlay) { overlay.classList.remove("is-open"); body.style.overflow = ""; } };
  if (burger) burger.addEventListener("click", open);
  if (closeBtn) closeBtn.addEventListener("click", close);
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") close(); });

  /* Reveal-on-scroll */
  var faders = document.querySelectorAll(".hc-fade");
  if ("IntersectionObserver" in window && faders.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          var d = parseInt(en.target.getAttribute("data-delay") || "0", 10);
          setTimeout(function () { en.target.classList.add("is-visible"); }, d);
          io.unobserve(en.target);
        }
      });
    }, { threshold: 0.12 });
    faders.forEach(function (f) { io.observe(f); });
  } else {
    faders.forEach(function (f) { f.classList.add("is-visible"); });
  }

  /* ── Video ───────────────────────────────────────────────
     No clip loads with Save-Data: the poster frame stays. The small muted loops
     also stay still with reduced motion; the home hero plays anyway (the client
     wants the landing clip moving). Clips pause while off screen. If the browser
     refuses to autoplay (iOS Low Power Mode, strict autoplay settings), the clip
     starts on the visitor's first tap, click or key press. */
  var mq = function (q) { return window.matchMedia && window.matchMedia(q).matches; };
  var allowVideo = !(navigator.connection && navigator.connection.saveData);
  var allowMotion = allowVideo && !mq("(prefers-reduced-motion: reduce)");

  var blocked = [];
  var onGesture = function () {
    ["touchend", "click", "keydown"].forEach(function (t) { document.removeEventListener(t, onGesture, true); });
    var list = blocked; blocked = [];
    list.forEach(function (v) { if (v.hcVisible !== false) v.play(); });
  };
  var tryPlay = function (v) {
    var p = v.play();
    if (p && p.catch) p.catch(function (err) {
      if (!err || err.name !== "NotAllowedError" || blocked.indexOf(v) !== -1) return;
      if (!blocked.length) ["touchend", "click", "keydown"].forEach(function (t) { document.addEventListener(t, onGesture, true); });
      blocked.push(v);
    });
  };

  var onScreen = null;
  if (allowVideo && "IntersectionObserver" in window) {
    onScreen = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        var v = en.target;
        v.hcVisible = en.isIntersecting;
        if (en.isIntersecting) tryPlay(v);
        else v.pause();
      });
    }, { threshold: 0.2 });
  }

  /* Home hero: landscape 720p, 1080p on large or dense screens, vertical cut on
     portrait screens. Swaps on rotation. Fades in over the poster once playing. */
  var hero = document.querySelector("[data-hero-video]");
  if (hero && onScreen) {
    var heroSrc = function () {
      if (mq("(orientation: portrait)")) return hero.getAttribute("data-src-portrait");
      if (mq("(min-width: 1440px), (min-width: 960px) and (min-resolution: 1.5dppx)")) return hero.getAttribute("data-src-large");
      return hero.getAttribute("data-src");
    };
    var startHero = function () {
      var src = heroSrc();
      if (hero.getAttribute("src") === src) return;
      hero.classList.remove("is-playing");
      hero.setAttribute("src", src);
      tryPlay(hero);
    };
    hero.addEventListener("playing", function () { hero.classList.add("is-playing"); });
    hero.muted = true; // muted autoplay is allowed everywhere; set the property, not only the attribute
    startHero();
    onScreen.observe(hero);
    var portrait = window.matchMedia("(orientation: portrait)");
    if (portrait.addEventListener) portrait.addEventListener("change", startHero);
  }

  /* Muted loops in photo frames (hc_video) */
  if (onScreen && allowMotion) {
    document.querySelectorAll("video[data-autoplay]").forEach(function (v) { onScreen.observe(v); });
  }

  /* Reels: play with sound on click (user-started, so not gated by allowMotion).
     One at a time; back to the poster when finished. */
  var reels = document.querySelectorAll("[data-reel]");
  reels.forEach(function (card) {
    var v = card.querySelector("video");
    var btn = card.querySelector(".hc-reel__play");
    if (!v || !btn) return;
    btn.addEventListener("click", function () {
      card.classList.add("is-playing");
      v.controls = true;
      v.muted = false;
      tryPlay(v);
    });
    v.addEventListener("play", function () {
      reels.forEach(function (other) {
        var ov = other.querySelector("video");
        if (other !== card && ov && !ov.paused) ov.pause();
      });
    });
    v.addEventListener("ended", function () {
      card.classList.remove("is-playing");
      v.controls = false;
      v.load();
    });
  });

  /* Contact form: studio segmented toggle (writes to hidden input) */
  var toggle = document.querySelector("[data-studio-toggle]");
  if (toggle) {
    var hidden = document.querySelector("[data-studio-input]");
    toggle.addEventListener("click", function (e) {
      var btn = e.target.closest("button[data-value]");
      if (!btn) return;
      e.preventDefault();
      toggle.querySelectorAll("button").forEach(function (b) { b.classList.remove("is-on"); });
      btn.classList.add("is-on");
      if (hidden) hidden.value = btn.getAttribute("data-value");
    });
  }
})();
