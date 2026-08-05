# Dr. Tina McMechen — Site Rebuild (Phase 1: Static)

This is a clean, maintainable static rebuild of the live site, produced as **phase 1** of the WordPress migration. It replaces the previous contents of this repo, which were a browser "Save Page As" snapshot plus a minified production JS/CSS bundle — not the original React source (there never was any source in this repo's history; see the migration assessment document from earlier in this project for the full finding).

Everything here was reconstructed from that snapshot: the rendered DOM (which contained the real, approved copy and — because the framework is Tailwind CSS — the exact styling as utility classes), the compiled CSS (confirming color/type tokens), and the original images. Nothing has been rewritten, summarized, or invented. Where the source genuinely didn't contain something (a truncated paragraph, a collapsed FAQ answer, an unrendered blog article body), it's marked clearly in the code and listed in `CONTENT-TODO.md` — never filled in with placeholder prose disguised as real content.

## What's here

```
index.html                  One-page site: Home, About, Books, Reviews, Editions,
                             Chapter Preview, Media, Awards, Blog teaser, Newsletter,
                             FAQ, Contact
blog/
  index.html                 Blog listing ("The Caregiver's Registry")
  5-crucial-legal-documents-to-locate.html
  good-daughter-trap.html
  involve-siblings-in-caregiving.html
assets/
  css/
    input.css                 Tailwind v4 source + brand design tokens (@theme)
    main.css                  Compiled, minified output (committed so the site works
                               without a build step — regenerate with `npm run build:css`)
  js/
    main.js                   Mobile nav, FAQ accordion, chapter-preview flipbook,
                               form submission handling (see notes below)
  images/                     Real photography from the live site, renamed descriptively
favicon.svg                  Recreated from the header's feather mark (same graphic, no
                             original favicon file existed in the source)
package.json                 Tailwind CLI build scripts
CONTENT-TODO.md              Every place this rebuild uses a flagged placeholder instead
                             of invented copy — read this before treating anything as final
```

## Why blog articles are separate pages, not just anchors

The rest of the site intentionally mirrors the original's single-page, anchor-scroll structure. The three "Caregiver's Registry" articles are the one deliberate exception — they're real pages with their own URLs under `/blog/`, per the structure decision made for this phase. That's additive (better SEO, shareable URLs, room to grow) and doesn't change any approved copy; the original never gave these articles distinct URLs, ever showing only teaser cards.

## Building the CSS

```bash
npm install
npm run build:css     # one-time build
npm run watch:css     # rebuild on save while editing
```

`assets/css/main.css` is committed, so the site renders correctly even without running the build — but if you edit any Tailwind class in the HTML or add new ones, re-run `build:css` before committing, or the new classes won't be in the compiled stylesheet.

## What's intentionally not wired up yet

- **Forms** (`#newsletter`, `#contact`) have no backend. The original posted straight to a Supabase project with no email notification path (see `CONTENT-TODO.md` #6). `main.js` intercepts submissions so they fail visibly and helpfully instead of silently going nowhere.
- **The custom CMS / admin panel** the live site used (a Supabase-backed content editor) is not reproduced here at all — that's the whole point of moving to WordPress. Content editing moves to native wp-admin/ACF in phase 2.
- **Three PDF downloads** referenced by the live CMS currently point to a public placeholder test file, not real documents — see `CONTENT-TODO.md` #4.

## Phase 2 — WordPress

Per the migration plan, the next step is converting this into an installable WordPress theme:

- Each `<section>` in `index.html` becomes an ACF flexible-content block, editable from wp-admin, instead of hand-edited HTML.
- The `/blog/` articles become native WordPress Posts.
- `assets/css/input.css`'s design tokens move into the theme's `theme.json` / build pipeline as-is — they don't need to change, they need to move.
- Contact Form 7 or WPForms replaces the two forms, with real email notifications this time.
- Yoast SEO or Rank Math takes over the meta description / OG / canonical tags already hand-written into each page here — that content transfers directly, just into a plugin's fields instead of raw `<head>` markup.
- `CONTENT-TODO.md` should be resolved (or explicitly deferred with the client's sign-off) before this phase starts, since several items affect what the ACF field schema needs to hold (e.g., is there a 3rd/4th testimonial field needed?).

See the earlier migration assessment document (`Dr-Tina-McMechen-WordPress-Migration-Assessment.md`, delivered separately) for the full architecture recommendation and open questions.
