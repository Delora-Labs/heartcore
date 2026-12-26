/* HeartCore - progressive enhancement. The site is fully server-rendered and
   readable without this file; it adds the motion and the interaction.
   The page forbids script text made from strings (Trusted Types in the
   Content-Security-Policy header): build elements with createElement and
   properties, never with innerHTML. */
(function () {
  "use strict";

  var doc = document;
  var root = doc.documentElement;
  var body = doc.body;
  var each = function (list, fn) { Array.prototype.forEach.call(list, fn); };
  var mq = function (q) { return !!window.matchMedia && window.matchMedia(q).matches; };
  var hasIO = "IntersectionObserver" in window;

  /* Header: see-through over the home hero, solid once the page is scrolled.
     Every other page gets the solid bar from the server (is-solid in nav.php).
     A marker as tall as the first 80 px of the page reports when it leaves the
     screen, so nothing has to run while the page scrolls. */
  var header = doc.querySelector(".hc-header");
  if (header && !header.classList.contains("is-solid")) {
    if (hasIO) {
      var mark = doc.createElement("div");
      mark.setAttribute("aria-hidden", "true");
      mark.style.cssText = "position:absolute;top:0;left:0;width:1px;height:80px;pointer-events:none;visibility:hidden";
      body.insertBefore(mark, body.firstChild);
      new IntersectionObserver(function (entries) {
        var on = entries[entries.length - 1].isIntersecting;
        if (on) header.classList.remove("is-solid"); else header.classList.add("is-solid");
      }).observe(mark);
    } else {
      header.classList.add("is-solid");
    }
  }

  /* Mobile menu: a modal dialog. Focus moves into it on open and back to the burger
     on close, the rest of the page is inert while it is open, Escape closes it. */
  var burger = doc.querySelector("[data-burger]");
  var overlay = doc.querySelector("[data-mobile]");
  var closeBtn = doc.querySelector("[data-mobile-close]");
  var setInert = function (on) {
    each(body.children, function (el) {
      if (el === overlay || el.tagName === "SCRIPT") return;
      if (on) el.setAttribute("inert", ""); else el.removeAttribute("inert");
    });
  };
  var open = function () {
    if (!overlay) return;
    overlay.classList.add("is-open");
    root.style.overflow = "hidden"; // <html> is what scrolls (it has overflow-x: hidden)
    if (burger) burger.setAttribute("aria-expanded", "true");
    setInert(true);
    if (closeBtn) closeBtn.focus();
  };
  var close = function (quiet) {
    if (!overlay || !overlay.classList.contains("is-open")) return;
    overlay.classList.remove("is-open");
    root.style.overflow = "";
    if (burger) burger.setAttribute("aria-expanded", "false");
    setInert(false);
    if (burger && quiet !== true) burger.focus();
  };
  if (burger) burger.addEventListener("click", open);
  if (closeBtn) closeBtn.addEventListener("click", close);
  doc.addEventListener("keydown", function (e) { if (e.key === "Escape") close(); });
  /* Tab stays inside the open menu (for browsers without inert) */
  if (overlay) overlay.addEventListener("keydown", function (e) {
    if (e.key !== "Tab") return;
    var f = overlay.querySelectorAll("a[href], button");
    if (!f.length) return;
    var first = f[0], last = f[f.length - 1];
    if (e.shiftKey && doc.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
  });
  /* leaving the phone layout (rotation, resize) closes the menu */
  if (window.matchMedia) {
    var wide = window.matchMedia("(min-width: 1041px)");
    if (wide.addEventListener) wide.addEventListener("change", function () { if (wide.matches) close(); });
  }

  /* Desktop dropdown: CSS opens it on hover and on keyboard focus. Escape closes it
     without moving the pointer; it works again once pointer and focus have left. */
  var navItems = doc.querySelectorAll(".hc-nav__item");
  each(navItems, function (item) {
    item.addEventListener("mouseleave", function () {
      if (!item.contains(doc.activeElement)) item.classList.remove("is-dismissed");
    });
    item.addEventListener("focusout", function (e) {
      if (!item.contains(e.relatedTarget) && !item.matches(":hover")) item.classList.remove("is-dismissed");
    });
  });
  doc.addEventListener("keydown", function (e) {
    if (e.key !== "Escape") return;
    each(navItems, function (item) {
      if (!item.matches(":hover, :focus-within")) return;
      var link = item.querySelector(".hc-nav__link");
      if (link && item.contains(doc.activeElement)) link.focus();
      item.classList.add("is-dismissed");
    });
  });

  /* Back and Forward can bring a page back exactly as it was left: with the menu
     link that was clicked still focused, which would hold the dropdown open with
     the pointer nowhere near it, and on a phone with the menu still over the page.
     Start clean instead. */
  window.addEventListener("pageshow", function (e) {
    if (!e.persisted) return;
    close(true);
    var a = doc.activeElement;
    if (a && a !== body && a.closest && a.closest(".hc-nav__item, [data-mobile]")) a.blur();
    each(navItems, function (item) { item.classList.remove("is-dismissed"); });
  });

  /* Reveal on scroll. Until this runs everything is visible. The first report from
     the observer marks what is already on screen as shown, with no fade: the top of
     a page has to paint at once. Only then does .hc-js on <html> hide the blocks
     further down, and each fades in when a good part of it is on screen. */
  var faders = doc.querySelectorAll(".hc-fade");
  if (hasIO && faders.length) {
    var armed = false;
    var io = new IntersectionObserver(function (entries) {
      var vh = window.innerHeight;
      entries.forEach(function (en) {
        var el = en.target;
        var r = en.boundingClientRect;
        if (!armed) {
          if (r.height > 0 && r.top < vh && r.bottom > 0) { el.classList.add("is-visible"); io.unobserve(el); }
          return;
        }
        if (!en.isIntersecting) return;
        /* Wait for an eighth of the block, unless it is taller than the screen. The
           test is 0.1 and not the 0.12 of the threshold on purpose: a block that is
           exactly 12% on screen is reported as 0.1199999973 (the browser keeps the
           ratio in single precision), and the observer does not report again while
           the block stays in view, so it would never be shown. */
        if (en.intersectionRatio < 0.1 && r.height <= vh) return;
        io.unobserve(el);
        var d = parseInt(el.getAttribute("data-delay") || "0", 10);
        setTimeout(function () { el.classList.add("is-visible"); }, d);
      });
      if (!armed) { armed = true; root.classList.add("hc-js"); }
    }, { threshold: [0, 0.12] });
    each(faders, function (f) { io.observe(f); });
  }

  /* ── Video ───────────────────────────────────────────────
     No clip loads with Save-Data: the poster frame stays. The small muted loops
     also stay still with reduced motion; the home hero plays anyway (the client
     wants the landing clip moving). Clips pause while off screen. If the browser
     refuses to autoplay (iOS Low Power Mode, strict autoplay settings), the clip
     starts on the visitor's first tap, click or key press. */
  var allowVideo = !(navigator.connection && navigator.connection.saveData);
  var allowMotion = allowVideo && !mq("(prefers-reduced-motion: reduce)");

  var blocked = [];
  var onGesture = function () {
    ["touchend", "click", "keydown"].forEach(function (t) { doc.removeEventListener(t, onGesture, true); });
    var list = blocked; blocked = [];
    list.forEach(function (v) { if (v.hcVisible !== false) v.play(); });
  };
  var tryPlay = function (v) {
    var p = v.play();
    if (p && p.catch) p.catch(function (err) {
      if (!err || err.name !== "NotAllowedError" || blocked.indexOf(v) !== -1) return;
      if (!blocked.length) ["touchend", "click", "keydown"].forEach(function (t) { doc.addEventListener(t, onGesture, true); });
      blocked.push(v);
    });
  };

  var onScreen = null;
  if (allowVideo && hasIO) {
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
  var hero = doc.querySelector("[data-hero-video]");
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

  /* Muted loops in photo frames (hc_video). The poster is an image under the clip;
     the clip shows (is-live) once it really plays. */
  if (onScreen && allowMotion) {
    each(doc.querySelectorAll("video[data-autoplay]"), function (v) {
      v.addEventListener("playing", function () { v.classList.add("is-live"); });
      onScreen.observe(v);
    });
  }

  /* Reels: play with sound on click (user-started, so not gated by allowMotion).
     One at a time; back to the poster when finished. The clip takes the poster
     image that is already on screen as its own poster, so the frame is not empty
     while the file starts to load. Keyboard focus goes to the player while it is
     shown and back to the play button afterwards. */
  var reels = doc.querySelectorAll("[data-reel]");
  each(reels, function (card) {
    var v = card.querySelector("video");
    var btn = card.querySelector(".hc-reel__play");
    var img = card.querySelector("img");
    if (!v || !btn) return;
    btn.addEventListener("click", function () {
      if (img && !v.getAttribute("poster")) v.setAttribute("poster", img.currentSrc || img.src);
      card.classList.add("is-playing");
      v.controls = true;
      v.muted = false;
      tryPlay(v);
      v.setAttribute("tabindex", "0");
      v.focus();
    });
    v.addEventListener("play", function () {
      each(reels, function (other) {
        var ov = other.querySelector("video");
        if (other !== card && ov && !ov.paused) ov.pause();
      });
    });
    v.addEventListener("ended", function () {
      var hadFocus = doc.activeElement === v;
      card.classList.remove("is-playing");
      v.controls = false;
      v.removeAttribute("tabindex");
      v.load();
      if (hadFocus) btn.focus();
    });
  });

  /* Google map (hc_map): a heavy frame from another site. It is put in when its
     block comes within 200 px of the screen; until then, and if it never loads,
     the block shows the link to Google Maps. */
  var maps = doc.querySelectorAll("[data-map]");
  var loadMap = function (box) {
    var src = box.getAttribute("data-src");
    if (!src || box.hcMap) return;
    box.hcMap = true;
    var frame = doc.createElement("iframe");
    frame.title = box.getAttribute("data-title") || "Google mapa";
    frame.referrerPolicy = "no-referrer-when-downgrade";
    frame.addEventListener("load", function () { box.classList.add("is-loaded"); });
    frame.src = src;
    box.appendChild(frame);
  };
  if (maps.length) {
    if (hasIO) {
      var mapIO = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (!en.isIntersecting) return;
          mapIO.unobserve(en.target);
          loadMap(en.target);
        });
      }, { rootMargin: "200px 0px" });
      each(maps, function (m) { mapIO.observe(m); });
    } else {
      each(maps, loadMap);
    }
  }

  /* Contact form: the server sends the page again after a submit. Move focus to the
     first field with an error, or to the message that the form was sent or failed,
     so it is read out and in view. The address ends in "#forma" then, and a browser
     that scrolls to an anchor which cannot take focus itself drops the focus, often
     right after this script has run: it is put back, until the page has settled or
     the visitor does something. */
  var formFocus = doc.querySelector(".field [aria-invalid='true']") || doc.querySelector("[data-form-status]");
  if (formFocus) {
    var holdFocus = true;
    var releaseFocus = function () { holdFocus = false; };
    ["keydown", "pointerdown"].forEach(function (t) { doc.addEventListener(t, releaseFocus, true); });
    window.addEventListener("load", function () { setTimeout(releaseFocus, 1500); });
    formFocus.addEventListener("blur", function () {
      if (!holdFocus) return;
      setTimeout(function () { if (holdFocus && doc.activeElement === body) formFocus.focus(); }, 0);
    });
    formFocus.focus();
  }

  /* Contact form: studio segmented toggle (writes to hidden input) */
  var toggle = doc.querySelector("[data-studio-toggle]");
  if (toggle) {
    var hidden = doc.querySelector("[data-studio-input]");
    toggle.addEventListener("click", function (e) {
      var btn = e.target.closest("button[data-value]");
      if (!btn) return;
      e.preventDefault();
      each(toggle.querySelectorAll("button"), function (b) {
        b.classList.remove("is-on");
        b.setAttribute("aria-pressed", "false");
      });
      btn.classList.add("is-on");
      btn.setAttribute("aria-pressed", "true");
      if (hidden) hidden.value = btn.getAttribute("data-value");
    });
  }
})();
