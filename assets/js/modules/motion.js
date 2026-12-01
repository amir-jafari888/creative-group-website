import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import Swiper from "swiper";
import { A11y, Keyboard, Navigation, Pagination } from "swiper/modules";
import "swiper/css";
import "swiper/css/navigation";
import "swiper/css/pagination";
import navigation from "./navigation.js";

gsap.registerPlugin(ScrollTrigger);

const media = gsap.matchMedia();
const isRtl = () => getComputedStyle(document.documentElement).direction === "rtl";
const entryDirection = () => isRtl() ? 1 : -1;

function initSlider(selector, prevSelector, nextSelector, paginationSelector, mobileSlides = 1.08, tabletSlides = 2) {
  const element = document.querySelector(selector);
  if (!element) return null;

  return new Swiper(element, {
    modules: [A11y, Keyboard, Navigation, Pagination],
    enabled: window.matchMedia("(max-width: 1009px)").matches,
    slidesPerView: mobileSlides,
    spaceBetween: 14,
    speed: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? 0 : 620,
    watchOverflow: true,
    grabCursor: true,
    resistanceRatio: 0.72,
    keyboard: { enabled: true, onlyInViewport: true },
    a11y: {
      enabled: true,
      prevSlideMessage: document.documentElement.lang === "en" ? "Previous slide" : "اسلاید قبلی",
      nextSlideMessage: document.documentElement.lang === "en" ? "Next slide" : "اسلاید بعدی"
    },
    navigation: {
      prevEl: document.querySelector(prevSelector),
      nextEl: document.querySelector(nextSelector)
    },
    pagination: {
      el: document.querySelector(paginationSelector),
      clickable: true
    },
    breakpoints: {
      601: { slidesPerView: tabletSlides, spaceBetween: 18 },
      1010: { enabled: false }
    }
  });
}

const sliders = [
  initSlider(".js-service-swiper", ".service-prev", ".service-next", ".service-pagination", 1.06, 2),
  initSlider(".js-process-swiper", ".process-prev", ".process-next", ".process-pagination", 1.08, 2)
].filter(Boolean);

function animatePageIntro({ isMobile, isTablet }) {
  const header = document.querySelector(".site-header");
  const hero = document.querySelector(".hero-copy, .inner-hero-grid");
  const visual = document.querySelector(".hero-visual");
  const title = hero?.querySelector("h1");
  const eyebrow = hero?.querySelector(".eyebrow");
  const description = hero?.querySelector(".hero-description, .inner-hero-aside");
  const actions = hero?.querySelector(".hero-actions, .text-link");

  const intro = gsap.timeline({ defaults: { ease: "power3.out" } });
  if (header) intro.fromTo(header, { yPercent: -100, autoAlpha: 0 }, { yPercent: 0, autoAlpha: 1, duration: .76, ease: "power3.out", clearProps: "transform,opacity,visibility" }, 0);
  if (eyebrow) intro.fromTo(eyebrow, { y: 12, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: .5, clearProps: "transform,opacity,visibility" }, .08);
  if (title) intro.fromTo(title, { y: isMobile ? 22 : 34, autoAlpha: 0, clipPath: "inset(0 0 18% 0)" }, { y: 0, autoAlpha: 1, clipPath: "inset(0 0 0% 0)", duration: .9, ease: "power3.out", clearProps: "transform,opacity,visibility,clipPath" }, .14);
  if (description) intro.fromTo(description, { y: 18, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: .65, clearProps: "transform,opacity,visibility" }, .36);
  if (actions) intro.fromTo(actions, { y: 12, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: .55, clearProps: "transform,opacity,visibility" }, .48);
  if (visual) intro.fromTo(visual, { scale: .94, autoAlpha: 0, rotate: isTablet ? 2 : 4 }, { scale: 1, autoAlpha: 1, rotate: 0, duration: 1.1, ease: "power2.out", clearProps: "transform,opacity,visibility" }, .12);
}

function reveal(targets, trigger, options = {}) {
  if (!trigger || !targets) return;
  const elements = gsap.utils.toArray(targets).filter(Boolean);
  if (!elements.length) return;

  const { y = 24, x = 0, stagger = 0, duration = .72, start = "top 86%" } = options;
  gsap.fromTo(elements,
    { autoAlpha: 0, y, x },
    {
      autoAlpha: 1, y: 0, x: 0, duration, stagger, ease: "power3.out",
      clearProps: "transform,opacity,visibility",
      scrollTrigger: {
        trigger,
        start,
        toggleActions: "play none none reverse",
        invalidateOnRefresh: true
      }
    }
  );
}

function createScrollMotion({ isMobile, isTablet }) {
  const distance = isMobile ? 17 : isTablet ? 21 : 28;
  const side = entryDirection() * (isMobile ? 7 : 13);

  gsap.utils.toArray(".section-heading").forEach((heading) => {
    const titleBlock = heading.querySelector(":scope > div");
    const intro = heading.querySelector(":scope > .section-intro");
    reveal([titleBlock, intro], heading, { y: distance, x: side, stagger: .12, start: "top 88%" });
  });

  const groups = [
    [".service-item", ".service-list", { y: 24, stagger: .09, start: "top 84%" }],
    [".advantage-grid article", ".advantage-grid", { y: 20, stagger: .1, start: "top 86%" }],
    [".process-step", ".process-grid", { y: 22, stagger: .08, start: "top 86%" }],
    [".portfolio-feature", ".portfolio-feature", { y: 24, x: side, start: "top 88%" }],
    [".about-layout > *", ".about-layout", { y: 22, x: side, stagger: .14, start: "top 84%" }],
    [".about-page-grid > *", ".about-page-grid", { y: 22, x: side, stagger: .13, start: "top 86%" }],
    [".contact-page-grid > *", ".contact-page-grid", { y: 22, x: side, stagger: .12, start: "top 86%" }]
  ];
  groups.forEach(([selector, triggerSelector, options]) => {
    const trigger = document.querySelector(triggerSelector);
    reveal(selector, trigger, options);
  });
  gsap.utils.toArray(".detail-service").forEach((item) => {
    reveal(item, item, { y: 24, x: side * .5, start: "top 88%" });
  });

  gsap.utils.toArray(".section-heading .eyebrow-line, .contact-inner .eyebrow-line").forEach((line) => {
    const trigger = line.closest(".section-heading, .contact-inner");
    gsap.fromTo(line, { scaleX: 0, transformOrigin: isRtl() ? "right center" : "left center" }, {
      scaleX: 1, duration: .72, ease: "power2.out",
      scrollTrigger: { trigger, start: "top 88%", toggleActions: "play none none reverse" }
    });
  });

  const hero = document.querySelector(".hero-section");
  const heroVisual = document.querySelector(".hero-visual");
  if (hero && heroVisual && !isMobile) {
    gsap.to(heroVisual, {
      yPercent: 8, rotate: -2, ease: "none",
      scrollTrigger: { trigger: hero, start: "top top", end: "bottom top", scrub: .65, invalidateOnRefresh: true }
    });
  }

  const heroGrid = document.querySelector(".hero-grid-lines");
  if (hero && heroGrid && !isMobile) {
    gsap.fromTo(heroGrid, { scaleY: .35, autoAlpha: .2 }, {
      scaleY: 1, autoAlpha: .8, transformOrigin: "center top", ease: "none",
      scrollTrigger: { trigger: hero, start: "top top", end: "bottom top", scrub: .8 }
    });
  }

  const footer = document.querySelector(".footer-main");
  if (footer) reveal([".footer-brand", ...gsap.utils.toArray(".footer-column")], footer, { y: 18, stagger: .1, start: "top 94%" });
  const footerBottom = document.querySelector(".footer-bottom");
  if (footerBottom) reveal(footerBottom, footerBottom, { y: 10, duration: .5, start: "top 98%" });
}

function createHoverMotion() {
  const cleanups = [];
  document.querySelectorAll(".service-item, .process-step").forEach((card) => {
    const art = card.querySelector(".service-art, .process-icon");
    const enter = () => {
      gsap.to(card, { y: -5, duration: .28, ease: "power2.out", overwrite: true });
      if (art) gsap.to(art, { scale: 1.045, rotate: 2, duration: .42, ease: "power2.out", overwrite: true });
    };
    const leave = () => {
      gsap.to(card, { y: 0, duration: .36, ease: "power2.out", overwrite: true });
      if (art) gsap.to(art, { scale: 1, rotate: 0, duration: .42, ease: "power2.out", overwrite: true });
    };
    card.addEventListener("pointerenter", enter);
    card.addEventListener("pointerleave", leave);
    cleanups.push(() => {
      card.removeEventListener("pointerenter", enter);
      card.removeEventListener("pointerleave", leave);
    });
  });
  return () => cleanups.forEach((cleanup) => cleanup());
}

function setupHeaderState() {
  const header = document.querySelector(".site-header");
  if (!header) return () => {};

  let lastScroll = window.scrollY;
  let lastDirection = 0;
  let directionalDistance = 0;

  const updateHeader = () => {
    const currentScroll = Math.max(0, window.scrollY);
    const delta = currentScroll - lastScroll;
    lastScroll = currentScroll;

    if (Math.abs(delta) < 1) return;

    const direction = Math.sign(delta);
    if (direction !== lastDirection) {
      lastDirection = direction;
      directionalDistance = 0;
    }
    directionalDistance += Math.abs(delta);

    if (currentScroll <= 24) {
      header.classList.remove("is-hidden", "is-scrolled");
      directionalDistance = 0;
      lastDirection = 0;
      return;
    }

    header.classList.add("is-scrolled");
    if (header.classList.contains("is-menu-open")) {
      header.classList.remove("is-hidden");
      directionalDistance = 0;
      return;
    }

    // Reveal immediately on any intentional upward movement.
    if (direction < 0) {
      header.classList.remove("is-hidden");
      directionalDistance = 0;
      return;
    }

    // Hide only after a small downward scroll threshold, away from the top.
    if (direction > 0 && directionalDistance >= 10 && currentScroll > 100) {
      header.classList.add("is-hidden");
      directionalDistance = 0;
    }
  };

  if (lastScroll > 32) header.classList.add("is-scrolled");
  window.addEventListener("scroll", updateHeader, { passive: true });

  return () => window.removeEventListener("scroll", updateHeader);
}

media.add(
  {
    isMobile: "(max-width: 600px)",
    isTablet: "(min-width: 601px) and (max-width: 1009px)",
    isDesktop: "(min-width: 1010px)",
    reduceMotion: "(prefers-reduced-motion: reduce)"
  },
  (context) => {
    const { isMobile, isTablet, reduceMotion } = context.conditions;
    const cleanupNavigation = navigation({ reducedMotion });
    const cleanupHeader = setupHeaderState();

    if (reduceMotion) {
      return () => {
        cleanupNavigation();
        cleanupHeader();
      };
    }

    const motionContext = gsap.context(() => {
      animatePageIntro({ isMobile, isTablet });
      createScrollMotion({ isMobile, isTablet });
    }, document.body);
    const cleanupHover = createHoverMotion();

    let active = true;
    const refresh = () => { if (active) ScrollTrigger.refresh(); };
    window.addEventListener("load", refresh, { once: true });
    document.fonts?.ready.then(refresh);

    return () => {
      active = false;
      window.removeEventListener("load", refresh);
      motionContext.revert();
      cleanupHover();
      cleanupNavigation();
      cleanupHeader();
    };
  }
);

