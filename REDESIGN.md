# Creative Technology Group — Modern Redesign

> Status: Art direction approved; implementation not yet started.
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
- Keep the current dark/Champagne identity as the brand anchor; modernize its hierarchy and application rather than replacing it arbitrarily.

## 3. Design system v1

These are proposed implementation tokens, to be checked against actual contrast and browser rendering before release.

### Color roles

| Token | Proposed value | Role |
|---|---:|---|
| Obsidian | `#0B0D10` | Main canvas |
| Graphite | `#12171D` | Alternate section / navigation |
| Raised surface | `#1A222B` | Cards and interactive surfaces |
| Elevated surface | `#222D38` | Hover / active surface |
| Primary text | `#F4F1EC` | Main text |
| Secondary text | `#B7C0C8` | Supporting copy |
| Muted text | `#89939D` | Metadata only |
| Champagne | `#D7B89F` | Brand accent and primary highlights |
| Champagne hover | `#E6C7AD` | Hover/focus accent |
| Border | `rgba(226, 232, 240, .13)` | Quiet separators |

Rules:
- Champagne is a deliberate accent, not a background wash.
- Do not use gradients or glow as a substitute for composition.
- Avoid low-contrast muted text for essential information.
- Keep large surfaces mostly solid; use contrast, spacing and image crops for depth.

### Typography

- Persian display and body: Estedad.
- Latin UI/body: Manrope.
- English display accent only: Cormorant Garamond, sparingly.
- Headlines should be short, specific and responsive; avoid forced line breaks that create awkward wraps in either language.
- Body copy target: 16px minimum where practical, comfortable line-height, readable measure.
- Technical labels may use Manrope uppercase tracking, but must remain supplementary.

### Layout and geometry

- Desktop content max width: approximately 1320px.
- Use a consistent 12-column desktop grid, 8-column tablet grid and 4-column mobile grid.
- Use fluid spacing with CSS clamp; maintain generous section rhythm.
- Prefer square/low-radius geometry (4–12px) over excessive pill cards. Pills remain appropriate for compact actions only.
- Borders should define structure quietly; avoid boxing every content block.
- Every major section needs a distinct composition; do not repeat a three-card grid down the page.

### Interaction and motion

- Motion communicates hierarchy and state; it must not delay access to content.
- Reuse GSAP/ScrollTrigger already installed.
- Keep transitions short and restrained; avoid scroll-locking, pinned sequences and competing triggers.
- Respect `prefers-reduced-motion`.
- Controls need visible keyboard focus and minimum 44px touch targets.
- All interactions must work without hover and on touch screens.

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

1. Finalize the shared design tokens and global shell.
2. Redesign shared header, navigation and footer.
3. Redesign the home page and shared section primitives.
4. Redesign Services, About, Portfolio and Contact.
5. Refine responsive CSS for all three existing breakpoints.
6. Adjust only the motion needed by the new compositions.
7. Run build, functional, accessibility, localization and browser visual QA.

## 8. Current limitations / outstanding inputs

- The connected GitHub workflow can inspect and commit source files, but it does not provide a local PHP server or real browser in this session. Therefore browser screenshots, interactive QA and build execution must not be claimed until performed in an actual project runtime.
- The project's existing asset inventory should be reviewed before selecting or replacing hero imagery. Do not treat a generic stock image as CTG's own work.
- The UI/UX Pro Max skill's local Python search script and Taste Skill's Node/browser direction scripts require project runtime access; their generated recommendations have not been executed in this GitHub-only workflow. This document is the explicit, repository-constrained design proposal, not a claim that those scripts ran.
