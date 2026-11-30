# CTG — Asset Request List

> Scope: visual assets for the public website redesign.
> Branch: `redesign/modern-direction`
> Rule: use only real, approved CTG work or properly licensed material. Do not fabricate client work, team members, testimonials, outcomes or portfolio previews.

## What is already handled without photography

- **Homepage hero:** a custom CSS-built capability constellation. No stock photograph is required.
- **Homepage service cards:** abstract CSS illustrations are intentional placeholders for the four disciplines, not representations of completed client work.
- **Portfolio empty state:** intentionally remains typographic and graphic until verified case studies are approved.
- **Process, principles, contact and footer:** typography, layout and CSS geometry are sufficient; photography is not required.

## Assets worth collecting before final visual QA

| Priority | Page / location | Asset needed | Suggested format | Target dimensions | Notes |
|---|---|---|---|---|---|
| High, when available | Portfolio index | Approved cover image for each real case study | WebP / AVIF | 1800×1200 or larger, 3:2 | One image per published project; only after content and publication permission are confirmed |
| High, when available | Case-study detail pages (future) | Project hero / key visual | WebP / AVIF | 2200×1400, 16:10 | Must show the actual delivered work, not a generic image |
| Medium | Services — Digital Development | Real product UI, responsive website or app screen | WebP / AVIF | 1600×1100, 4:3 | Mask private data; use approved screens only |
| Medium | Services — Brand Identity | Real logo/identity system or brand collateral | WebP / AVIF | 1600×1100, 4:3 | Show a coherent set of actual identity applications |
| Medium | Services — Motion & Media | Approved still from a real video or motion project | WebP / AVIF | 1600×1100, 4:3 | Optional short loop only if it adds information and remains lightweight |
| Medium | Services — 3D / Spatial / AI | Actual 3D render, spatial visualization or approved AI-assisted output | WebP / AVIF | 1600×1100, 4:3 | Label AI-assisted work honestly where relevant |
| Low / optional | About page | Genuine studio / process photograph | WebP / AVIF | 1800×1200, 3:2 | Only if a real, approved image exists; no synthetic team portrait |
| High | Social sharing / Open Graph | Brand-led social preview graphic | PNG / WebP | 1200×630 | Can be designed from the brand mark and approved typography; no project photo needed |

## Suggested file organization

- `assets/images/work/<project-slug>/cover.webp`
- `assets/images/services/digital.webp`
- `assets/images/services/identity.webp`
- `assets/images/services/motion.webp`
- `assets/images/services/spatial.webp`
- `assets/images/about/studio.webp`
- `assets/images/og/ctg-social-preview.png`

## Delivery requirements

1. Supply the original source or highest-quality export, not a screenshot of a compressed preview.
2. Confirm ownership, client approval and permission to publish.
3. Include a short factual description and meaningful alt text for informative images.
4. Prefer WebP or AVIF with a JPEG fallback only where needed; keep decorative graphics in CSS/SVG.
5. Provide a mobile crop when the focal point cannot survive a responsive crop.
6. Do not add images merely to fill empty space. The current CSS-built hero and portfolio empty state are intentional.

**Current blocker:** no approved portfolio or studio photography has been confirmed in the repository asset inventory. The public site therefore uses the custom CSS visual system until genuine assets are supplied.
