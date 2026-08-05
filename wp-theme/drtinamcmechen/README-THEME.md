# Dr. Tina McMechen — WordPress Theme (Milestone 1: Scaffold)

This is the WordPress block theme half of the migration (Phase 2). It is
built from the phase-1 static rebuild (`/index.html`, `/blog/*.html`,
`/assets/*` at the repo root) treating that static site as the visual
reference — see the repo root `README.md` and `CONTENT-TODO.md` for how that
content itself was recovered and where placeholders still stand.

## What's in this milestone

- `style.css` — required WP theme header (name/author/version/etc.) plus a
  short explanation of the architecture, so anyone opening the theme folder
  understands the approach before reading code.
- `theme.json` — global design tokens (color palette, font families, font
  sizes, layout widths, base element styles) for the native block editor.
- `functions.php` — theme bootstrap: `add_theme_support` flags, nav menu
  registration, and asset enqueueing. No markup lives here.
- `assets/css/main.css`, `assets/css/input.css` — the phase-1 Tailwind build,
  ported unchanged.
- `assets/js/main.js` — the phase-1 interaction JS (mobile nav, mega-menu,
  FAQ accordion, chapter flipbook, book modal, testimonial carousel), ported
  unchanged.
- `assets/images/*` — the phase-1 image assets, ported unchanged.
- `templates/index.html`, `parts/header.html`, `parts/footer.html` — the
  minimum block templates required for WordPress to recognize this as a
  valid, activatable block theme. **These are intentionally placeholder
  markup** (a bare site title + WP nav block in the header, a copyright line
  in the footer) — Milestone 2 replaces them with the real header (feather
  logo, "About"/"Books" hover mega-menus, full nav) and footer (link columns,
  social icons, inquiry channels) matching the static build exactly.

## CSS extraction strategy (the Milestone 1 decision)

The site's actual visual design — every spacing value, color, font pairing,
responsive breakpoint — already exists as working, tested Tailwind utility
classes in the phase-1 build. Two options were on the table:

1. **Re-implement the design as WordPress global styles / block supports**,
   dropping Tailwind entirely.
2. **Port the compiled Tailwind CSS as-is** and layer WordPress's editor
   tooling on top for the pieces that benefit from it (color palette,
   typography controls).

Option 2 was chosen. Reasons:

- Option 1 means re-deriving every visual decision from screenshots/markup
  and re-testing it — high risk of subtle drift from the client-approved
  design, which is exactly what "migration, not redesign" rules out.
- The Tailwind build is already verified against the live site (phase 1's
  Playwright visual-regression pass) — reusing it preserves that fidelity for
  free.
- Editors still get native color/typography pickers matching the brand,
  because `theme.json`'s palette and font families are hand-mirrored from the
  same tokens (`assets/css/input.css`'s `@theme` block). If a brand color or
  font ever changes, it's a two-place update: `input.css` (recompile
  `main.css`) and `theme.json`.

Concretely: `assets/css/main.css` is enqueued in `functions.php` and remains
the source of truth for layout/visual design across every template and part.
`theme.json` does not attempt to reproduce Tailwind's utility system — it
only exposes the brand's palette/type scale so the block editor's *native*
controls (not custom CSS) stay on-brand when an editor uses core blocks.

Trade-off, stated plainly: this theme is not a "pure" FSE theme that could
drop Tailwind and still look right — the Tailwind stylesheet is a real
dependency of every template. That's an intentional, documented choice to
protect design fidelity, not an oversight. If a future phase wants to migrate
off Tailwind, that is a separate, explicit project (re-deriving the design
system as theme.json block styles) — not something this migration attempts.

## Not yet in this milestone

Header/footer real markup (Milestone 2), homepage template + Gutenberg
content (Milestone 3), blog templates + contact form wiring + SEO/performance
(Milestone 4). See the main migration plan for the full milestone list.

## Installing this build for testing

Zip the `drtinamcmechen/` folder itself (so `style.css` is at the zip root
alongside `theme.json`, not nested one level deeper), then in wp-admin:
Appearance → Themes → Add New Theme → Upload Theme. After activating, go to
Appearance → Editor and confirm the homepage renders (placeholder header/
footer + an empty post list is expected at this milestone — there's no real
content wired in yet, that's Milestone 3).
