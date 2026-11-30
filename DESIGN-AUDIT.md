# Creative Technology Group — UI & Design System Audit

> Audit status: Source inspection completed; browser verification not performed.
> Branch: `redesign/modern-direction`
> Scope: Public PHP pages, homepage sections, shared shell, CSS architecture, typography, assets and motion hooks.
> This document records the current implementation. It is not the final replacement design system.

## 1. Executive summary

The site has a clear five-page structure and a recognizable dark/Champagne visual identity. It already uses reusable PHP partials, local font files, CSS custom properties, three responsive CSS groups and a GSAP-based motion module.

The main weakness is not a lack of styling. It is that the visual rules are only partially systematized. A small set of global tokens exists, but component rules, type scales, spacing scales, surface semantics, interactive states and responsive contracts are spread across many files. Several section styles are overridden again in the page-level responsive files.

Recommendation: complete the design-system specification before changing page markup or visual styling. Keep the PHP/Vite architecture and the current route, localization, form and accessibility behavior.

## 2. Route and page architecture

The site is a classic PHP multi-page website routed through the `page` query parameter in `index.php`.

Allowed public pages:
- `home`
- `services`
- `about`
- `portfolio`
- `contact`

Language is selected through `lang=fa|en`. The root document receives `lang` and `dir` values from the selected language. Persian is RTL; English is LTR. Page titles and descriptions are selected per page.

Shared shell:
- `partials/header.php`
- `partials/footer.php`
- `<main id="main-content">` contains the selected page.

The existing architecture must remain authoritative:
- PHP pages and partials render the public site.
- Vite bundles the JavaScript entry; it is not the page framework or router.
- CSS remains under `assets/css/`.
- JavaScript modules remain under `assets/js/`.
- Do not introduce React, Vue, Tailwind, a replacement router or a CSS framework.

## 3. Homepage section inventory

File: `pages/home.php`

The homepage includes these partials in this exact order:

| Order | Partial | Section / ID | Current purpose |
|---:|---|---|---|
| 1 | `partials/hero.php` | `.hero-section#top` | Studio proposition, supporting copy, contact CTA, services anchor, background image |
| 2 | `partials/services.php` | `.services-section#services` | Four capability areas and service lists |
| 3 | `partials/portfolio.php` | `.work-section#work` | Honest portfolio-in-preparation state |
| 4 | `partials/about.php` | `.about-section#about` | Studio philosophy and audiences |
| 5 | `partials/advantages.php` | `.advantages-section` | Three collaboration principles |
| 6 | `partials/process.php` | `.process-section` | Four-step collaboration process |
| 7 | `partials/contact.php` | `.contact-section#contact` | Final contact CTA |

The homepage does not currently include testimonials. `partials/testimonials.php` exists but is empty and is not required by `pages/home.php`. Do not add testimonial content or a testimonial section without verified material.

### Homepage content details

**Hero**
- Persian: «ایده‌های بزرگ، تجربه‌های ماندگار.»
- English: “Big ideas. Meaningful experiences.”
- Supporting copy explains the combination of brand identity, creative thinking and digital products.
- Primary action goes to Contact; secondary action anchors to Services.
- Background image is a remote Unsplash URL, not a project-owned image.
- Markup currently has no eyebrow element or hero index element, although some CSS/animation selectors anticipate such elements.

**Services**
- Digital development
- Brand identity & graphic design
- Motion & media
- 3D / spatial design & AI
- Each capability has a description, a service list and a link to the Services page.
- The artwork is currently CSS-generated; there are no local image assets in `assets/images/`.

**Portfolio**
- Explicitly states that verified work is being prepared.
- No project cards, client logos, metrics, testimonials or case-study results are currently published.
- Preserve this honesty. Do not fabricate work to make the section visually fuller.

**About**
- Explains the connection between creative thinking and technical craft.
- Includes three audience statements and a link to the About page.

**Advantages**
- Multidisciplinary perspective
- Problem-specific solutions
- Care for the complete experience

**Process**
- Discovery
- Direction
- Design & build
- Delivery

**Contact CTA**
- Directs users to the Contact page.
- This is a CTA section, not the actual message form.

## 4. Other public pages

### Services — `pages/services.php`

1. Introductory `.inner-hero`.
2. Four detailed service articles:
   - Digital development
   - Brand identity & graphic design
   - Motion & media
   - 3D, spatial design & AI
3. Contact CTA.

The detailed service page contains longer descriptions and service lists. Its taxonomy should stay aligned with the four capabilities shown on Home.

### About — `pages/about.php`

1. Introductory `.inner-hero`.
2. `.about-page-story`: studio approach and two explanatory paragraphs.
3. `.about-principles`: three principles.
4. Contact CTA.

No team biographies, founding date, client list or company statistics are present. Do not invent them.

### Portfolio — `pages/portfolio.php`

1. Introductory `.inner-hero`.
2. `.portfolio-empty`: a clear explanation that no projects are currently approved for public display.
3. Contact CTA.

The page is structured to accept future case studies, but there are no verified case studies to populate it yet.

### Contact — `pages/contact.php`

1. Introductory `.inner-hero`.
2. `.contact-page-content` with direct email and a project enquiry form.

The form has visible labels, name/email/subject/message fields, a CSRF token, a honeypot field and feedback states. The POST handling is in `index.php`, with CSRF verification, rate limiting, input validation and the existing ContactService. These behaviors are functional contracts and must not be removed or replaced by a decorative form.

## 5. Shared shell and interaction inventory

### Header
- Brand mark and wordmark.
- Primary navigation: Home, Services, Work, About, Contact.
- Language switch.
- Desktop project CTA.
- Mobile menu toggle and mobile navigation.
- Current-page indication through `aria-current`.
- Mobile menu has Escape handling, outside-click close and focus restoration on Escape.

### Footer
- Brand and short positioning line.
- Explore links.
- Contact route and direct email.
- Current year, language switch and copyright line.

### Global interaction contracts
- Route links and in-page anchors must continue to work.
- Language switching must preserve the current page.
- Mobile navigation must remain keyboard operable.
- All controls need visible focus and usable touch targets.
- The contact form must preserve its server-side protections and feedback states.

## 6. Current CSS architecture

Entry point: `assets/css/main.css`

Import order:
1. `setting.css`
2. `mobile/mobile.css` for max-width 600px
3. `tablet/tablet.css` for 601px–1009px
4. `desktop/desktop.css` for 1010px and above

Each responsive group imports separate files for header, hero, services, portfolio, about, advantages, process, contact, footer, motion, pages and home.

This organization matches the repository's three existing responsive ranges and should be preserved during the redesign.

### Main structural risk

Several section selectors are defined in both section-specific files and `home-*.css`. For example, Hero, Services, Portfolio, About, Advantages, Process and Contact have rules repeated or overridden in the home responsive files. The import order means later home rules can override earlier section rules.

This is not automatically a runtime bug, but it makes the cascade harder to reason about. A new system should establish one clear ownership rule:
- shared component/base behavior belongs in shared component styles;
- page composition belongs in page-specific styles;
- breakpoint adjustments should modify only the properties that genuinely change;
- avoid parallel definitions of the same component in unrelated files.

## 7. Existing design tokens and visual language

The current root tokens are defined in `assets/css/setting.css`.

### Existing color values

| Current token | Current value | Current use |
|---|---|---|
| `--color-obsidian` | `#0e0e10` | Main background |
| `--color-graphite` | `#171619` | Alternate section background |
| `--color-slate` | `#242225` | Additional dark surface |
| `--color-paper` | `#f3eee8` | Light text / foreground |
| `--color-champagne` | `#d7b89f` | Brand accent |
| `--color-champagne-hover` | `#e6c7ad` | Accent interaction |
| `--color-text-primary` | `#f3eee8` | Primary text |
| `--color-text-secondary` | `#c0b8b2` | Supporting text |
| `--color-text-muted` | `#8e8580` | Muted text |
| `--color-border-light` / `--color-border-dark` | `#393438` | Separators |

Other tokens include:
- `--font-sans`, `--font-persian`, `--font-display`
- `--text-xs`, `--text-sm`, `--text-base`
- `--section-space-y`
- `--container-width`
- `--radius-card`, `--radius-panel`
- `--ease-standard`
- `--z-header`

### Typography and font assets

Local font assets exist:
- Estedad: weights 400, 500, 600, 700
- Manrope: weights 400, 500, 600, 700
- Cormorant Garamond: weights 400, 500, 600

The CSS maps Estedad to Persian body copy, Manrope to Latin UI/body and Cormorant Garamond to the display role. The actual use of the display token should be confirmed before retaining it as a core role.

### Existing geometry

- Main container: `min(100% - 3rem, 82rem)`, approximately 1312px maximum at the current root size.
- Section vertical spacing uses a clamp-based token.
- Card and panel radii are 10px and 16px in the root tokens.
- Primary buttons use a pill radius, while many form controls and content panels use square or low-radius geometry.

### Design-system gaps

The current tokens do not yet provide a complete, explicit contract for:
- semantic surface roles and elevation levels;
- a consistent type scale for display, headings, body, labels and metadata;
- line-height and text-measure rules;
- a complete spacing scale;
- grid and responsive container rules;
- border, shadow and focus-ring roles;
- interaction states (default, hover, focus-visible, active, disabled, loading, error, success);
- reusable button, link, input, textarea, navigation, card, section-heading and feedback component variants;
- RTL/LTR behavior as part of component specifications.

There are also raw color values repeated across responsive stylesheets. These should be migrated to semantic tokens during implementation rather than changed piecemeal.

## 8. Assets inventory

- `assets/images/` currently contains only `.gitkeep`.
- `assets/videos/` currently contains only `.gitkeep`.
- `assets/uploads/` contains its protection file and placeholder; no approved public design imagery was found in the directory listing.
- The homepage Hero references a remote Unsplash image.
- The four service illustrations are CSS-built shapes, not real project photography or case-study visuals.
- All three font families are stored locally.

Design implication: do not base the new art direction on a large inventory of proprietary photography or video that does not exist. Any future image sourcing or generation must be intentional, properly licensed and clearly distinguished from CTG's own completed work.

## 9. Motion and JavaScript inventory

Entry point: `assets/js/main.js`, which imports `modules/motion.js`.

The motion module:
- registers GSAP ScrollTrigger;
- uses GSAP matchMedia for mobile, tablet, desktop and reduced-motion conditions;
- animates the header, Hero image and Hero copy on page entry;
- reveals section headings, service items, portfolio feature, About content, advantages, process, contact and footer elements on scroll;
- applies a restrained Hero image parallax;
- delegates mobile navigation behavior to `modules/navigation.js`;
- reverts the GSAP context and removes event listeners on cleanup.

Notes:
- Reduced-motion is explicitly handled in JavaScript and CSS.
- Some selectors are prepared for elements not currently present in the PHP markup (for example, Hero eyebrow/index hooks). This should be reconciled when the visual system and page markup are redesigned.
- Motion should remain progressive enhancement: the page must be complete and readable without it.
- Do not add another motion library or smooth-scroll dependency.

## 10. Audit findings and priorities

### High priority
1. Define a complete semantic token system before styling individual pages.
2. Define shared component contracts and ownership across CSS files.
3. Reduce duplicated and conflicting selector definitions between section and home styles.
4. Preserve the exact route, locale, direction, navigation and contact-form contracts.
5. Keep the portfolio empty state truthful until approved projects exist.

### Medium priority
1. Normalize heading/body/metadata typography across Persian and English.
2. Define one responsive container/grid/spacing model for all pages.
3. Standardize button, link, form, focus and feedback states.
4. Review the Hero image strategy because the repository has no owned image library.
5. Reconcile unused or missing markup hooks in motion selectors.

### Validation required later
- PHP page rendering for all five routes.
- Vite production build.
- Both `fa/rtl` and `en/ltr`.
- Widths 320, 375, 600, 768, 1009, 1010, 1280 and 1440.
- Keyboard navigation, touch targets, focus visibility and reduced motion.
- Contact POST, CSRF, honeypot, rate limiting, validation and feedback states.
- Real browser screenshots, reverse scroll, resize/refresh behavior and console/network errors.

## 11. New design-system work: proposed deliverables

The replacement design system should be documented and implemented in layers, not as a list of colors alone.

1. **Foundations:** color roles, typography, spacing, grid, breakpoints, radii, borders, shadows, motion and z-index.
2. **Semantic tokens:** canvas, surface, elevated surface, primary/secondary text, muted text, accent, interactive, success, warning, error and focus.
3. **Component system:** buttons, text links, navigation, section headers, service items, editorial panels, forms, feedback messages and footer/header patterns.
4. **Layout patterns:** Hero, split introduction, capability system, work/empty state, editorial story, principles, process and contact CTA.
5. **Localization contract:** RTL/LTR behavior, logical properties, mixed-script labels, punctuation and directional icon behavior.
6. **Responsive contract:** explicit behavior for mobile, tablet and desktop, not just independent overrides.
7. **Motion contract:** entrance, reveal, hover and navigation motion with reduced-motion fallbacks.

The previously approved Modern / Technology art direction and the concept “Four disciplines, one connected system” remain a creative direction, not a substitute for the detailed system above. The token proposal in `REDESIGN.md` is not yet implemented and must be validated against the actual components and contrast requirements before it becomes the source of truth.

## 12. Verification limits

This audit is based on source files and repository structure on `redesign/modern-direction`. It does not claim a visual browser audit, PHP runtime test, Vite build or accessibility test. The Taste Skill's browser-based draw/inspect workflow and the UI/UX Pro Max local design-system search were not executed because this GitHub-only workflow does not provide the project's local Node/Python/browser runtime.

No public-page code or existing design tokens were changed as part of this audit.
