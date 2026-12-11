# Creative Technology Group — Design System

**Status:** Approved foundation  
**Visual direction:** Deep Navy · Creative · Balanced accents · Modern radius · Subtle glow · Mixed photography

## Principles
- Professional and trustworthy, with a creative visual voice.
- Navy surfaces establish hierarchy; blue is the primary interaction color; violet is a restrained supporting accent.
- Keep real photography natural. Do not apply a blue/purple tint to every image.
- Use glow only for selected calls to action and hero emphasis.
- Preserve the classic PHP + Vite architecture and the existing mobile/tablet/desktop CSS split.

## Color roles
- Page background: `--bg-primary` (#080F1E)
- Elevated background: `--bg-elevated` (#0B1528)
- Surface: `--bg-surface` (#101B30)
- Hover/active surfaces: `--bg-surface-hover`, `--bg-surface-active`
- Primary action: `--brand-primary-500` (#2563EB)
- Primary highlight: `--brand-primary-300` (#6397FF)
- Supporting creative accent: `--brand-secondary-500` (#9333EA)
- Text: `--text-primary`, `--text-secondary`, `--text-muted`
- Semantic feedback: `--status-success`, `--status-warning`, `--status-danger`, `--status-info`

Use semantic tokens rather than raw hex values in new component styles.

## Typography
- Persian: bundled Estedad.
- English UI/body: bundled Manrope.
- English display-only accent: bundled Cormorant Garamond.
- Base body size: 16px; keep body line-height around 1.75 for Persian readability.
- Keep headings responsive with `clamp()`; avoid fixed large headings on narrow screens.

## Spacing and layout
- Use the 4px spacing scale: `--space-1` through `--space-24`.
- Public content max width: 82rem (about 1312px).
- Existing responsive breakpoints remain authoritative: mobile ≤600px, tablet 601–1009px, desktop ≥1010px.
- Keep page-specific layout in the existing responsive CSS files.

## Shape, elevation and motion
- Radius: 8px small, 12px medium, 16px cards, 20px panels.
- Card shadow is restrained; avoid stacking shadows on every nested surface.
- Use `--glow-primary` and `--glow-secondary` sparingly.
- Motion defaults: 150ms fast, 200ms normal, 300ms slow.
- Respect `prefers-reduced-motion`.

## Components
- Buttons: 44px minimum height, 12px radius, clear primary/secondary/ghost hierarchy.
- Inputs: visible labels, 44px minimum height, clear focus ring, errors adjacent to the relevant field.
- Cards: surface background, subtle border, 16px radius.
- Status: never rely on color alone; pair color with text or an icon.
- Focus: visible 2px outline with offset.
- Touch targets should be at least 44×44px where practical.

## RTL/LTR
- Persian pages use RTL and Estedad; English pages use LTR and Manrope.
- Prefer logical properties (`margin-inline`, `padding-inline`, `inset-inline`) in new CSS.
- Do not mirror decorative imagery unless the asset itself requires it.

## Compatibility
`assets/css/design-system.css` is loaded after the existing responsive, auth and admin styles. It defines the new tokens and a compatibility layer for legacy variables/classes so existing pages can migrate incrementally without changing their markup.

When adding new UI, use the new semantic tokens directly. Do not add new champagne/charcoal palette values or hard-code colors in page styles.
