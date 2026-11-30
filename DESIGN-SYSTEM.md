# Creative Technology Group — Design System

> Version: 1.0 — Color direction approved
> Status: Palette and system specification
> Branch: `redesign/modern-direction`
> Scope: Home, Services, About, Portfolio and Contact; Persian/RTL and English/LTR.
> Authority: This document supersedes the earlier dark/Champagne color proposal in `REDESIGN.md`. It does not authorize implementation changes by itself.

## 1. Design direction

**Light / Modern Technology / Multi-accent**

The interface uses a light, calm editorial canvas with a confident blue brand anchor. The four service disciplines receive their own controlled accent colors. The accents are identifiers and moments of emphasis, not four competing brand colors.

The visual result should feel like a multidisciplinary creative technology studio: clear, precise, contemporary and expressive without looking like a generic SaaS dashboard or a rainbow-colored agency template.

### Core principles

1. Blue is the primary brand signal and the main interactive color.
2. Neutral surfaces carry most of the interface; color is used intentionally.
3. Each discipline has a distinct accent, but all four share the same component, typography and layout rules.
4. Light mode is the default visual environment. Dark sections may be used selectively as contrast moments, not as the overall site canvas.
5. Color never replaces hierarchy, whitespace, typography or real content.
6. Do not invent work, clients, testimonials, metrics, awards or results to support the visual direction.

## 2. Color foundations

### 2.1 Core palette

| Token | Hex | Purpose |
|---|---|---|
| `--color-canvas` | `#F5F7FB` | Main page background |
| `--color-surface` | `#FFFFFF` | Cards, forms and primary content surfaces |
| `--color-surface-soft` | `#EDF2F8` | Quiet alternate surfaces and grouped content |
| `--color-surface-raised` | `#E4EBF5` | Selected/hovered neutral surface |
| `--color-ink` | `#111C2E` | Main text and high-emphasis foreground |
| `--color-text-secondary` | `#526176` | Supporting text |
| `--color-text-muted` | `#718096` | Metadata and low-emphasis labels |
| `--color-border` | `#DCE4EF` | Default borders and separators |
| `--color-border-strong` | `#C5D1E0` | Stronger boundaries and input outlines |
| `--color-brand` | `#2857D9` | Primary brand and interactive action |
| `--color-brand-hover` | `#2048BA` | Hover/pressed brand action |
| `--color-brand-soft` | `#E8EEFF` | Soft brand tint and selected state |
| `--color-on-brand` | `#FFFFFF` | Text/icons on primary brand fill |

### 2.2 Four discipline accents

Each discipline has a solid accent, a pale surface tint and a dark readable accent. Use the solid accent for short labels, small graphic details, icons and controlled highlights. Use the pale tint for a subtle section/card background. Use the dark accent for text when a stronger text contrast is needed.

| Discipline | Solid accent | Soft tint | Dark text accent | Mapping |
|---|---|---|---|---|
| Digital Development | `#315FEA` | `#E9EEFF` | `#2448B8` | Digital |
| Brand Identity & Graphic Design | `#C65A43` | `#FBEDE8` | `#963E2D` | Identity |
| Motion & Media | `#7952C8` | `#F1EBFC` | `#5B369F` | Motion |
| 3D / Spatial Design & AI | `#138477` | `#E5F4F1` | `#08665C` | Spatial |

Semantic token names:
- `--color-discipline-digital`, `--color-discipline-digital-soft`, `--color-discipline-digital-ink`
- `--color-discipline-identity`, `--color-discipline-identity-soft`, `--color-discipline-identity-ink`
- `--color-discipline-motion`, `--color-discipline-motion-soft`, `--color-discipline-motion-ink`
- `--color-discipline-spatial`, `--color-discipline-spatial-soft`, `--color-discipline-spatial-ink`

The Digital accent intentionally matches the primary blue family. Do not introduce a fifth independent accent for generic UI controls.

### 2.3 Selective dark surfaces

Dark sections are allowed as deliberate visual punctuation, such as a strong Hero or a closing CTA, but the site must remain light-first.

| Token | Hex | Purpose |
|---|---|---|
| `--color-dark-canvas` | `#111C2E` | Selective dark section |
| `--color-dark-surface` | `#192941` | Raised surface within dark section |
| `--color-dark-surface-raised` | `#223653` | Interactive surface within dark section |
| `--color-dark-text` | `#F7F9FC` | Main text on dark |
| `--color-dark-text-secondary` | `#C4CFDE` | Supporting text on dark |
| `--color-dark-border` | `#34465F` | Dividers on dark |

Do not reintroduce Champagne/gold as a default accent. The previous Champagne palette is retired for this redesign.

### 2.4 Status colors

| Role | Solid | Soft background |
|---|---|---|
| Success | `#16794B` | `#E7F5ED` |
| Warning | `#9A5B08` | `#FFF3DA` |
| Error | `#B42318` | `#FDEBE9` |
| Information | `#2857D9` | `#E8EEFF` |

Status colors are reserved for actual status and feedback. They are not decorative brand accents.

### 2.5 Color usage ratios

As a starting composition guide, not a rigid pixel calculation:
- 70–80% neutral light canvas and white surfaces.
- 10–20% text, dark contrast areas and structural borders.
- 5–10% combined brand and discipline accents.

The blue brand color should be the most recognizable accent. Discipline colors should appear only where they help users understand the four capabilities.

## 3. Typography — preserve existing system

Typography is approved and remains unchanged. Do not replace font files, family roles or the current Persian/English font mapping as part of the color redesign.

| Role | Font | Usage |
|---|---|---|
| Persian UI, body and headings | Estedad | All Persian content |
| Latin UI and body | Manrope | English body, labels, navigation and controls |
| English display accent | Cormorant Garamond | Selective editorial display moments only |

Existing local font assets and available weights remain:
- Estedad: 400, 500, 600, 700
- Manrope: 400, 500, 600, 700
- Cormorant Garamond: 400, 500, 600

Implementation should preserve the current font-face declarations and direction-aware body font selection. A separate typography refinement may adjust sizes and line heights only if needed for responsive consistency; it must not change the approved typefaces or their roles without explicit approval.

## 4. Layout and geometry

- Preserve the existing responsive ranges: Mobile up to 600px; Tablet 601–1009px; Desktop from 1010px.
- Target a maximum content width close to 1320px, aligned with the current 82rem container.
- Use a 12-column desktop, 8-column tablet and 4-column mobile layout logic where the composition benefits from a grid.
- Use CSS logical properties for RTL/LTR: `margin-inline`, `padding-inline`, `inset-inline`, `border-inline`, etc.
- Prefer a restrained radius system: 4px for compact controls, 8px for standard components, 12px for larger panels. Avoid turning every element into a pill.
- Keep touch targets at least 44px.
- Preserve generous, fluid section spacing and readable text measure.
- Avoid horizontal overflow at 320px.

## 5. Component color contracts

### Primary button
- Background: `--color-brand`
- Foreground: `--color-on-brand`
- Hover/pressed: `--color-brand-hover`
- Focus: visible 2px outline with sufficient offset; do not rely on color change alone.
- Disabled: muted neutral surface and readable muted foreground; no hover lift.

### Secondary button
- Background: transparent or `--color-surface`
- Foreground: `--color-ink`
- Border: `--color-border-strong`
- Hover: `--color-brand-soft` with brand foreground.

### Text links
- Default: `--color-brand` when used as an action, otherwise inherit text color.
- Hover: `--color-brand-hover` plus an underline or another non-color-only cue where appropriate.
- Focus-visible must be clearly visible.

### Cards and panels
- Default surface: `--color-surface`
- Quiet grouping: `--color-surface-soft`
- Border: `--color-border`
- Discipline cards may use their discipline soft tint sparingly; never use four saturated full-card fills side by side.

### Form controls
- Surface: white.
- Text: `--color-ink`.
- Placeholder: muted text, but never as the only label.
- Border: `--color-border-strong`.
- Focus: brand border plus a visible focus ring.
- Error/success feedback uses the semantic status tokens and includes text, not color alone.

### Section headings and metadata
- Headings use the approved font system and `--color-ink` on light surfaces.
- Eyebrows, indices and metadata use secondary/muted roles; discipline accent may identify a specific service section.
- Avoid applying accent color to long paragraphs.

## 6. Page-level color direction

### Home
- Light canvas is the default.
- Hero may use a dark navy contrast surface if the visual composition needs a strong opening; this is an intentional exception, not a return to dark-first styling.
- Capabilities use the four discipline accents consistently and in the same order on Home and Services.
- Portfolio empty state remains honest; use neutral surfaces and a restrained brand accent, not fake project imagery.
- About and process should rely on typography, grid and whitespace rather than additional decorative colors.
- Contact CTA may use a dark navy surface with white text and a single blue action.

### Services
- Use a consistent light page canvas.
- Assign each of the four service disciplines its own accent and soft tint.
- Keep shared structure consistent while varying composition and supporting graphics.
- Do not use the four accents as unrelated page themes.

### About
- Primarily neutral light surfaces.
- Use blue for the central brand/approach emphasis.
- Avoid introducing discipline colors unless the content explicitly references a discipline.

### Portfolio
- Neutral and editorial.
- Empty state must remain truthful and visually intentional.
- No invented case studies, client marks, metrics or imagery.

### Contact
- Light surfaces for form usability.
- Clear contrast between field backgrounds, borders, labels and feedback.
- Blue primary action; semantic colors only for actual validation states.
- Preserve direct email fallback and all existing server-side protections.

## 7. Accessibility and contrast requirements

- All normal text must meet WCAG 2.2 AA contrast (at least 4.5:1); large text must meet at least 3:1.
- Essential UI boundaries and control indicators must meet at least 3:1 against adjacent colors.
- Do not place muted text, long body copy or small metadata directly on saturated discipline colors unless the measured contrast passes.
- For text on solid accent fills, use the corresponding foreground only after checking contrast in the actual implementation.
- Never communicate service category, error, success or selection by color alone. Pair color with labels, icons, shape or text.
- Focus-visible must be distinct on both light and dark surfaces.
- Check contrast in both Persian and English rendered font sizes and weights.
- Verify all final color pairings with an automated contrast checker and manual browser inspection before release.

## 8. Localization and responsive behavior

- Keep the same semantic palette in RTL and LTR.
- Use logical CSS properties; do not hardcode left/right for layout direction.
- Directional arrows and motion origins must follow document direction.
- Mixed Persian/Latin labels and numbers must remain legible.
- Test widths: 320, 375, 600, 768, 1009, 1010, 1280 and 1440px.
- Test all five pages in `fa/rtl` and `en/ltr`.

## 9. Motion and interaction

- Keep GSAP and ScrollTrigger; do not add another animation library.
- Motion should reinforce hierarchy and state, never delay access to content.
- Hover states must have equivalent focus and touch behavior.
- Avoid animating large saturated color washes or flashing between discipline accents.
- Respect `prefers-reduced-motion`.
- Keep all content readable and usable if JavaScript or animation is unavailable.

## 10. CSS implementation mapping

The future implementation should map the specification into semantic custom properties in `assets/css/setting.css`, then migrate component styles to those tokens.

Suggested CSS variable names:
- Core: `--color-canvas`, `--color-surface`, `--color-surface-soft`, `--color-surface-raised`, `--color-ink`, `--color-text-secondary`, `--color-text-muted`, `--color-border`, `--color-border-strong`.
- Brand: `--color-brand`, `--color-brand-hover`, `--color-brand-soft`, `--color-on-brand`.
- Discipline: `--color-discipline-{digital|identity|motion|spatial}`, with matching `-soft` and `-ink` tokens.
- Dark surfaces: `--color-dark-canvas`, `--color-dark-surface`, `--color-dark-surface-raised`, `--color-dark-text`, `--color-dark-text-secondary`, `--color-dark-border`.
- Status: `--color-success`, `--color-success-soft`, `--color-warning`, `--color-warning-soft`, `--color-error`, `--color-error-soft`, `--color-info`, `--color-info-soft`.

Do not keep the old Champagne variables as aliases after migration. Update all consuming selectors and remove obsolete hard-coded color literals systematically. Do not perform a blind global find-and-replace: each old color occurrence must be mapped according to its semantic role and actual background context.

## 11. Implementation sequence

1. Approve this palette specification.
2. Implement semantic color tokens in `setting.css` while preserving font declarations and typography roles.
3. Migrate shared primitives: body, shell, buttons, links, header, footer, form controls and focus states.
4. Migrate homepage section colors and discipline identifiers.
5. Migrate Services, About, Portfolio and Contact.
6. Remove obsolete Champagne/dark-first overrides and duplicate color declarations.
7. Verify contrast, RTL/LTR, responsive widths, reduced motion and contact form states.
8. Run Vite build and real-browser visual QA before marking the redesign complete.

## 12. Current implementation status

This document defines the intended palette and component contracts. It does not claim that the CSS has already been migrated.

The approved typography and existing PHP/Vite/GSAP architecture are preserved. Runtime rendering, contrast measurements and browser screenshots remain required validation tasks because source-only GitHub editing does not provide the project's local PHP/browser runtime.
