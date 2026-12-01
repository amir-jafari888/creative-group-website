import { gsap } from "gsap";

export default function navigation({ reducedMotion = false } = {}) {
  const header = document.querySelector(".site-header");
  const button = header?.querySelector(".menu-toggle");
  const menu = header?.querySelector("#mobile-nav");

  if (!header || !button || !menu) return () => {};

  const menuPlaceholder = document.createComment("mobile-nav");
  menu.before(menuPlaceholder);
  document.body.append(menu);

  const isRtl = getComputedStyle(document.documentElement).direction === "rtl";
  const revealClip = isRtl ? "inset(0 0 0 100%)" : "inset(0 100% 0 0)";
  const revealOffset = isRtl ? 22 : -22;
  const animatedItems = menu.querySelectorAll(".mobile-nav-link, .mobile-nav-cta, .mobile-language");
  const openLabel = button.dataset.openLabel || button.getAttribute("aria-label") || "";
  const closeLabel = button.dataset.closeLabel || openLabel;
  const backgroundContent = [
    document.querySelector("main"),
    document.querySelector(".site-footer")
  ].filter(Boolean);
  let previousOverflow = "";
  let previousInert = [];
  let timeline = null;
  let isOpen = false;

  const setExpanded = (expanded) => {
    button.setAttribute("aria-expanded", String(expanded));
    button.setAttribute("aria-label", expanded ? closeLabel : openLabel);
  };

  const lockBackground = () => {
    previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    previousInert = backgroundContent.map((element) => ({
      element,
      inert: element.inert
    }));
    backgroundContent.forEach((element) => { element.inert = true; });
    document.body.classList.add("nav-open");
  };

  const unlockBackground = () => {
    document.body.style.overflow = previousOverflow;
    previousInert.forEach(({ element, inert }) => { element.inert = inert; });
    previousInert = [];
    document.body.classList.remove("nav-open");
  };

  const finishClose = () => {
    menu.hidden = true;
    menu.inert = true;
    gsap.set([menu, ...animatedItems], { clearProps: "all" });
    menu.style.removeProperty("display");
  };

  if (!reducedMotion) {
    timeline = gsap.timeline({
      paused: true,
      onReverseComplete: finishClose
    });

    timeline.fromTo(
      menu,
      { autoAlpha: 0, clipPath: revealClip },
      {
        autoAlpha: 1,
        clipPath: "inset(0 0 0% 0)",
        duration: 0.42,
        ease: "power3.out"
      }
    );

    timeline.fromTo(
      animatedItems,
      { autoAlpha: 0, x: revealOffset, y: 12 },
      {
        autoAlpha: 1,
        x: 0,
        y: 0,
        duration: 0.38,
        stagger: 0.055,
        ease: "power2.out"
      },
      "-=0.16"
    );
  }

  const openMenu = () => {
    if (isOpen) return;
    isOpen = true;
    menu.hidden = false;
    menu.inert = false;
    menu.style.display = "flex";
    header.classList.add("is-menu-open");
    header.classList.remove("is-hidden");
    setExpanded(true);
    lockBackground();

    if (timeline) {
      timeline.play(0);
    } else {
      menu.style.opacity = "1";
      menu.style.visibility = "visible";
      menu.style.clipPath = "none";
      animatedItems.forEach((item) => {
        item.style.opacity = "1";
        item.style.visibility = "visible";
        item.style.transform = "none";
      });
    }
    menu.querySelector(".mobile-nav-link")?.focus({ preventScroll: true });
  };

  const closeMenu = (restoreFocus = false, immediate = false) => {
    if (!isOpen) return;
    isOpen = false;
    setExpanded(false);
    header.classList.remove("is-menu-open");
    unlockBackground();

    if (timeline && !immediate) {
      timeline.reverse();
    } else {
      timeline?.pause(0);
      finishClose();
    }

    if (restoreFocus && button.getClientRects().length) {
      button.focus({ preventScroll: true });
    }
  };

  const handleButtonClick = () => {
    if (isOpen) closeMenu();
    else openMenu();
  };

  const handleMenuClick = (event) => {
    if (event.target.closest("a")) closeMenu(false);
  };

  const handleMenuBackdropClick = (event) => {
    if (event.target === menu) closeMenu(true);
  };

  const handleKeydown = (event) => {
    if (!isOpen) return;

    if (event.key === "Escape") {
      event.preventDefault();
      closeMenu(true);
      return;
    }

    if (event.key !== "Tab") return;

    const focusable = [...menu.querySelectorAll('a[href],button:not([disabled])')]
      .filter((element) => !element.closest("[hidden]") && element.getClientRects().length > 0);

    if (!focusable.length) return;

    const first = focusable[0];
    const last = focusable[focusable.length - 1];

    if (event.shiftKey && (document.activeElement === first || document.activeElement === menu.querySelector(".mobile-nav-link"))) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  };

  const handleResize = () => {
    if (window.matchMedia("(min-width: 1010px)").matches && isOpen) {
      closeMenu(false, true);
    }
  };

  button.addEventListener("click", handleButtonClick);
  menu.addEventListener("click", handleMenuClick);
  menu.addEventListener("click", handleMenuBackdropClick);
  document.addEventListener("keydown", handleKeydown);
  window.addEventListener("resize", handleResize, { passive: true });

  setExpanded(false);
  menu.hidden = true;
  menu.inert = true;

  return () => {
    if (isOpen) closeMenu(false, true);
    button.removeEventListener("click", handleButtonClick);
    menu.removeEventListener("click", handleMenuClick);
    menu.removeEventListener("click", handleMenuBackdropClick);
    document.removeEventListener("keydown", handleKeydown);
    window.removeEventListener("resize", handleResize);
    timeline?.kill();
    finishClose();
    header.classList.remove("is-menu-open");
    setExpanded(false);
    menuPlaceholder.replaceWith(menu);
  };
}
