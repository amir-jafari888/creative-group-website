# Creative Technology Group — Design System

> Version: 1.2 — Teal system and experience layer
> Status: Tokens, page composition and motion source implemented; browser QA pending
> Branch: `redesign/modern-direction`
> Scope: Home, Services, About, Portfolio and Contact; Persian/RTL and English/LTR.
> Authority: This document supersedes the earlier dark/Champagne color proposal in `REDESIGN.md`. It does not authorize implementation changes by itself.

## 1. Design direction

**Light / Modern Technology / Teal-led balanced multi-accent**

The interface uses a light, calm, subtly green-tinted canvas with deep teal as the brand anchor. Coral, violet and amber support teal as balanced discipline accents. The accents are identifiers and moments of emphasis, not competing brand identities.

The visual result should feel like a multidisciplinary creative technology studio: clear, precise, contemporary and expressive without looking like a generic SaaS dashboard or a rainbow-colored agency template.

### Core principles

1. Deep teal is the primary brand signal and the main interactive color.
2. Neutral surfaces carry most of the interface; color is used intentionally.
3. Each discipline has a distinct accent, but all four share the same component, typography and layout rules.
4. Light mode is the default visual environment. Dark sections may be used selectively as contrast moments, not as the overall site canvas.
5. Color never replaces hierarchy, whitespace, typography or real content.
6. Do not invent work, clients, testimonials, metrics, awards or results to support the visual direction.

## 2. Color foundations

### 2.1 Core palette

| Token | Hex | Purpose |
|---|---|---|
| `--color-canvas` | `#F2F8F7` | Main page background; very light cool teal tint |
| `--color-surface` | `#FFFFFF` | Cards, forms and primary content surfaces |
| `--color-surface-soft` | `#E8F3F1` | Quiet alternate surfaces and grouped content |
| `--color-surface-raised` | `#DCEAE7` | Selected/hovered neutral surface |
| `--color-ink` | `#123C3D` | Main text and high-emphasis foreground |
| `--color-text-secondary` | `#526B70` | Supporting text |
| `--color-text-muted` | `#5E7478` | Metadata; verify actual size and weight in implementation |
| `--color-border` | `#D5E3E0` | Default borders and separators |
| `--color-border-strong` | `#B8CECA` | Stronger boundaries and input outlines |
| `--color-brand` | `#087E83` | Primary brand and interactive action |
| `--color-brand-hover` | `#086B70` | Hover/pressed brand action |
| `--color-brand-soft` | `#E1F1EF` | Soft brand tint and selected state |
| `--color-on-brand` | `#FFFFFF` | Text/icons on primary brand fill |

Contrast reference: `#087E83` against white is approximately 4.86:1 and against the canvas approximately 4.52:1. `#086B70` against white is approximately 6.27:1. Keep these exact pairings; do not lighten the primary teal for text-bearing controls.

### 2.2 Four discipline accents

The balanced accent system uses one primary teal family plus three complementary hues. Solid accents are for small graphic details, icons, short labels and controlled emphasis. Soft tints may support selected cards or section markers. Use the dark text accent for small text on light surfaces; never assume a saturated decorative fill is a safe text background.

| Discipline | Solid accent | Soft tint | Dark text accent | Mapping |
|---|---|---|---|---|
| Digital Development | `#087E83` | `#E1F1EF` | `#086B70` | Digital / core brand |
| Brand Identity & Graphic Design | `#C87962` | `#F8ECE7` | `#963E2D` | Identity / warm coral |
| Motion & Media | `#8A70C2` | `#F0EBFA` | `#5B3C96` | Motion / violet |
| 3D / Spatial Design & AI | `#B8873F` | `#F8F0DF` | `#80500C` | Spatial / warm amber |

Semantic token names:
- `--color-discipline-digital`, `--color-discipline-digital-soft`, `--color-discipline-digital-ink`
- `--color-discipline-identity`, `--color-discipline-identity-soft`, `--color-discipline-identity-ink`
- `--color-discipline-motion`, `--color-discipline-motion-soft`, `--color-discipline-motion-ink`
- `--color-discipline-spatial`, `--color-discipline-spatial-soft`, `--color-discipline-spatial-ink`

The Digital accent intentionally matches the primary teal family. Generic UI controls always use the brand teal, never a discipline-specific accent.

### 2.3 Selective dark surfaces

Dark sections are allowed as deliberate visual punctuation, such as a strong Hero or a closing CTA, but the site must remain light-first.

| Token | Hex | Purpose |
|---|---|---|
| `--color-dark-canvas` | `#123C3D` | Selective dark section |
| `--color-dark-surface` | `#174B4C` | Raised surface within dark section |
| `--color-dark-surface-raised` | `#20595A` | Interactive surface within dark section |
| `--color-dark-text` | `#F7FBFA` | Main text on dark |
| `--color-dark-text-secondary` | `#C6DAD7` | Supporting text on dark |
| `--color-dark-border` | `#376768` | Dividers on dark |

Do not reintroduce Champagne/gold as a default accent. The previous Champagne palette is retired for this redesign.

### 2.4 Status colors

| Role | Solid | Soft background |
|---|---|---|
| Success | `#16794B` | `#E7F5ED` |
| Warning | `#9A5B08` | `#FFF3DA` |
| Error | `#B42318` | `#FDEBE9` |
| Information | `#087E83` | `#E1F1EF` |

Status colors are reserved for actual status and feedback. They are not decorative brand accents.

### 2.5 Color usage ratios

As a starting composition guide, not a rigid pixel calculation:
- 70–80% neutral light canvas and white surfaces.
- 10–20% text, dark contrast areas and structural borders.
- 5–10% combined brand and discipline accents.

Teal is the most recognizable accent. Coral, violet and amber should appear in balanced, limited doses to distinguish the four capabilities; avoid giving all four equal visual weight in every section.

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
- Background: `--color-brand` (`#087E83`)
- Foreground: `--color-on-brand` (`#FFFFFF`)
- Hover/pressed: `--color-brand-hover` (`#086B70`)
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
- Use teal for the central brand/approach emphasis.
- Avoid introducing discipline colors unless the content explicitly references a discipline.

### Portfolio
- Neutral and editorial.
- Empty state must remain truthful and visually intentional.
- No invented case studies, client marks, metrics or imagery.

### Contact
- Light surfaces for form usability.
- Clear contrast between field backgrounds, borders, labels and feedback.
- Teal primary action; semantic colors only for actual validation states.
- Preserve direct email fallback and all existing server-side protections.

## 7. Accessibility and contrast requirements

- All normal text must meet WCAG 2.2 AA contrast (at least 4.5:1); large text must meet at least 3:1.
- Essential UI boundaries and control indicators must meet at least 3:1 against adjacent colors.
- Do not place muted text, long body copy or small metadata directly on saturated discipline colors unless the measured contrast passes.
- Teal `#087E83` with white text is approximately 4.86:1 on white context and 4.52:1 against the slightly tinted canvas; use the darker hover teal `#086B70` when extra contrast margin is needed.
- Coral `#C87962`, violet `#8A70C2` and amber `#B8873F` are decorative fills, not small-text colors. Use their dark text-accent tokens on light surfaces.
- Contrast ratios for the documented dark text accents against white are approximately: teal 6.27:1, coral 6.95:1, violet 8.30:1, amber 6.84:1. Recheck with the final rendered colors and actual backgrounds.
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

- Keep GSAP and ScrollTrigger; use the already-installed Swiper dependency only for narrow-screen card sequences.
- Use short page-intro timelines, reversible section reveals and limited scrubbed parallax only where they reinforce the composition.
- Scroll reveals should play on forward entry and reverse when the user scrolls back above the trigger; do not force scroll snapping or hijack native scrolling.
- Hover feedback is limited to actionable cards, visual art and controls. Keyboard focus must remain visible and touch users must not depend on hover.
- Avoid animating large saturated color washes, excessive blur, continuous GPU-heavy loops or flashing between discipline accents.
- Respect `prefers-reduced-motion` by skipping nonessential GSAP motion while retaining content and functional navigation.
- Keep all content readable and usable if JavaScript or animation is unavailable.

## 10. CSS implementation mapping

The semantic palette is implemented in `assets/css/setting.css`. The `assets/css/theme.css` layer applies the approved palette after legacy responsive styles. The new `assets/css/experience.css` layer is loaded last and owns the redesigned page compositions, responsive card layouts, interaction states and reduced-motion CSS fallback. Legacy variable names remain temporarily as compatibility aliases because existing component styles still reference them; remove those aliases after each legacy selector has been migrated to semantic tokens.

Suggested CSS variable names:
- Core: `--color-canvas`, `--color-surface`, `--color-surface-soft`, `--color-surface-raised`, `--color-ink`, `--color-text-secondary`, `--color-text-muted`, `--color-border`, `--color-border-strong`.
- Brand: `--color-brand`, `--color-brand-hover`, `--color-brand-soft`, `--color-on-brand`.
- Discipline: `--color-discipline-digital`, `--color-discipline-identity`, `--color-discipline-motion`, `--color-discipline-spatial`, each with `-soft` and `-ink` variants.
- Dark surfaces: `--color-dark-canvas`, `--color-dark-surface`, `--color-dark-surface-raised`, `--color-dark-text`, `--color-dark-text-secondary`, `--color-dark-border`.
- Status: `--color-success`, `--color-success-soft`, `--color-warning`, `--color-warning-soft`, `--color-error`, `--color-error-soft`, `--color-info`, `--color-info-soft`.

Do not keep the old Champagne variables as aliases after migration. Update all consuming selectors and remove obsolete hard-coded color literals systematically. Do not perform a blind global find-and-replace: each old color occurrence must be mapped according to its semantic role and actual background context.

## 11. Implementation sequence

1. Palette direction selected: light teal with balanced complementary accents.
2. Implement semantic color tokens in `setting.css` while preserving font declarations and typography roles.
3. Migrate shared primitives: body, shell, buttons, links, header, footer, form controls and focus states.
4. Migrate homepage section colors and discipline identifiers.
5. Migrate Services, About, Portfolio and Contact.
6. Remove obsolete Champagne/dark-first overrides and duplicate color declarations.
7. Verify contrast, RTL/LTR, responsive widths, reduced motion and contact form states.
8. Run Vite build and real-browser visual QA before marking the redesign complete.

## 12. Current implementation status

The semantic tokens, shared shell, homepage composition, all four secondary pages, responsive Swiper markup, GSAP motion system and asset request list have been committed to the redesign branch. Existing PHP routes, bilingual output, typography, Vite entry point, contact POST protections and PHP architecture were preserved. No unimplemented backend roadmap feature is represented as a working public capability.

Source-level redesign implementation is committed. Browser rendering, visual inspection, runtime contrast verification, keyboard and touch checks, actual form submission, PHP validation and the Vite production build remain outstanding because this GitHub-only workflow does not provide the project's local PHP/browser runtime. Do not mark the redesign release-ready until those checks pass.
