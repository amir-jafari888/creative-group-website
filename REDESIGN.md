# Creative Technology Group — Modern Redesign

> Status: Public-page redesign implemented in source; runtime QA and asset handoff remain outstanding.
> Branch: `redesign/modern-direction`
> Base: `main`
> Scope: all public pages, Persian/English, RTL/LTR.

## 1. Approved direction

**Modern / Technology** — a confident digital studio identity built around the intersection of creative thinking and technical execution.

This is not a generic SaaS dashboard aesthetic. CTG is a multidisciplinary creative technology studio. The interface should feel precise, editorial and digitally capable, while retaining the existing warm, premium brand character.

### Core design idea

**Four disciplines, one connected system.**

The studio's four service areas — Digital Development, Brand Identity & Graphic Design, Motion & Media, and 3D / Spatial Design & AI — are presented as connected capabilities, not unrelated service cards. The visual language uses a modular grid, deliberate alignment, technical indexing and a restrained connection motif. Each page should reinforce the same idea without repeating the same layout.

## 2. Brand constraints to preserve

- Existing classic PHP pages and partials remain authoritative.
- Vite remains an asset bundler only.
- No React, Vue, Tailwind, new routing system or CSS framework.
- Preserve the existing CSS organization: shared settings plus mobile (<=600px), tablet (601–1009px), and desktop (>=1010px).
- Keep existing Estedad (Persian), Manrope (UI/body), and Cormorant Garamond (English display) font assets.
- Preserve Persian/English output and correct RTL/LTR behavior.
- Reuse existing GSAP and ScrollTrigger. No Lenis or new dependency.
- Preserve verified copy, working contact flow, navigation, language switch, metadata and accessibility behavior.
- Do not invent client logos, testimonials, awards, case studies, numbers or project outcomes.
- Use the approved light-first teal brand palette with balanced coral, violet and amber discipline accents defined in `DESIGN-SYSTEM.md`; the previous dark/Champagne palette is retired for this redesign.

## 3. Design system authority

The detailed and current design-system specification is maintained in [`DESIGN-SYSTEM.md`](./DESIGN-SYSTEM.md). It defines the approved light-first teal palette, balanced coral/violet/amber discipline accents, selective dark surfaces, semantic component color contracts, accessibility requirements and responsive/localization rules. That document supersedes all earlier color proposals in this file. Typography remains unchanged.

## 4. Page architecture and content direction

### Home

1. **Hero** — clear studio proposition, concise supporting statement, one primary contact action and a secondary route to capabilities. Use a strong typographic composition with a real, relevant visual or a deliberate code-drawn brand graphic; do not rely on an unrelated stock photograph.
2. **Capabilities system** — show the four disciplines as a connected system with distinct visual treatments and clear links to service details.
3. **Work / portfolio state** — keep the honest empty state until verified, approved case studies exist. Make the empty state intentional and useful, not a fake project showcase.
4. **Studio approach** — explain the intersection of creative and technical work with a different editorial composition.
5. **Why CTG** — concrete working principles, not unsupported superiority claims.
6. **Process** — discovery, direction, design/build, delivery; present as a clear sequence.
7. **Contact CTA** — direct route to the working contact page.

### Services

- One clear page introduction.
- Four substantial service disciplines, each with a concise value statement and its real service list.
- Distinguish the disciplines visually while keeping shared typography and layout rules.
- Avoid arbitrary decorative imagery that implies work CTG has not done.
- End with a direct project conversation CTA.

### About

- Explain who CTG is and how its disciplines connect.
- Lead with working philosophy and decision-making approach.
- Keep principles grounded in existing approved copy.
- Avoid fabricated team biographies, founding dates, client lists or company statistics.

### Portfolio

- Design a credible case-study index and a strong intentional empty state.
- Do not invent projects, images, results, clients or testimonials.
- Structure the page so real case studies can be added later without redesigning the page architecture.

### Contact

- Preserve the existing POST flow, CSRF validation, rate limiting, honeypot, validation and mail-service behavior.
- Improve form hierarchy, labels, field spacing, focus, error/success feedback and mobile usability.
- Keep direct email as a fallback.
- Do not turn the contact form into a decorative mockup.

## 5. Responsive and localization requirements

- Test each page at 320px, 375px, 600px, 768px, 1009px, 1010px, 1280px and 1440px.
- Test both `fa/rtl` and `en/ltr`.
- Use logical CSS properties (`margin-inline`, `padding-inline`, `inset-inline`, etc.) for direction-aware layout.
- Check Persian punctuation, mixed Latin labels, numbers and arrow direction.
- No horizontal overflow, clipped headings or touch targets below 44px.
- Navigation, language switch, anchors and forms must remain functional at all widths.

## 6. Acceptance checklist

- [ ] All five pages share a coherent design system.
- [ ] All existing routes, navigation and language switching still work.
- [ ] Contact POST flow and all feedback states remain functional.
- [ ] No invented portfolio content or business proof.
- [ ] Contrast is checked for text and controls.
- [ ] Keyboard navigation and visible focus work.
- [ ] Reduced-motion preference is respected.
- [ ] Mobile, tablet and desktop are tested independently.
- [ ] RTL and LTR are tested independently.
- [ ] Vite production build succeeds.
- [ ] No console errors or broken asset requests.
- [ ] Visual QA is performed in a real browser before claiming completion.

## 7. Implementation sequence

1. [x] Preserve and apply the approved semantic design tokens and typography.
2. [x] Redesign the shared header, responsive navigation and footer styling.
3. [x] Recompose the home hero and all seven home sections.
4. [x] Redesign Services, About, Portfolio and Contact page templates.
5. [x] Add responsive layouts for the existing mobile, tablet and desktop ranges.
6. [x] Add focused GSAP motion and Swiper interactions, including reduced-motion handling.
7. [ ] Run Vite build, PHP checks, functional tests, accessibility checks, localization checks and real-browser visual QA.

## 8. Current limitations / outstanding inputs

- The connected GitHub workflow can inspect and commit source files, but it does not provide a local PHP server or real browser in this session. Therefore browser screenshots, interactive QA and build execution must not be claimed until performed in an actual project runtime.
- The project's existing asset inventory should be reviewed before selecting or replacing hero imagery. Do not treat a generic stock image as CTG's own work.
- The UI/UX Pro Max skill's local Python search script and Taste Skill's Node/browser direction scripts require project runtime access; their generated recommendations have not been executed in this GitHub-only workflow. This document is the explicit, repository-constrained design proposal, not a claim that those scripts ran.


## 9. Source implementation delivered

- `assets/css/experience.css` is loaded after the existing responsive CSS and theme layer. It provides the new editorial page compositions, responsive component layouts, interaction states and motion-safe fallbacks.
- `partials/hero.php` now uses a CSS-built capability constellation instead of an unverified stock hero photograph.
- Homepage services and process sections use Swiper on narrow viewports and return to grid layouts on desktop. Swiper was already present in `package.json`; no new runtime dependency was added.
- `assets/js/modules/motion.js` coordinates page intros, reversible scroll reveals, restrained hero parallax, card hover feedback, sticky-header state and the two Swiper instances. The existing mobile navigation behavior remains in place.
- All five existing public routes remain the page architecture: Home, Services, About, Portfolio and Contact. The process section is also directly reachable from the primary navigation.
- Contact form POST, CSRF, rate limiting, honeypot, validation and mail service are retained. The success message no longer claims database persistence.
- `ASSET-REQUESTS.md` records the real imagery needed later and distinguishes optional photography from the CSS visuals already implemented.

## 10. Backend roadmap alignment

The backend roadmap explicitly identifies authentication, RBAC, content CRUD, project requests, customer project areas, task management, conversations and admin operations as future work. These are not presented as live website capabilities in this redesign. Public pages are structured to accept future database-backed content without inventing login, project tracking or messaging interfaces that do not currently work.

## 11. Remaining verification

The source was edited through the GitHub workflow. A local PHP runtime, Vite build environment and interactive browser were not available in this session. Therefore no claim is made that the build, browser rendering, real form submission, slider interaction, contrast audit or RTL/LTR visual QA has passed. Those checks remain mandatory before release.
