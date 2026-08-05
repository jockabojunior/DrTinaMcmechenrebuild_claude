# Dr. Tina McMechen — WordPress Theme (Milestones 1–4: Complete)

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
- `parts/header.html`, `parts/footer.html` (Milestone 2) — the real header
  (feather logo, "About"/"Books" hover mega-menus, full nav, mobile menu) and
  footer (link columns, social icons, inquiry channels), ported verbatim
  from the static build.
- `templates/front-page.html` (Milestone 3) — the full single-page homepage:
  every section from the static build (hero, about, books + "Learn More"
  modal, why-this-book-matters, testimonial carousel, editions & specs,
  chapter-preview flipbook, media, awards, blog teaser, newsletter, FAQ
  accordion, contact) ported with zero copy changes.
- `templates/single.html`, `templates/index.html` (Milestone 4) — the blog
  post template and blog listing/archive template, built with real dynamic
  WordPress blocks (post title, terms, featured image, excerpt, content,
  query loop) rather than static markup, since these render actual post
  content instead of one fixed page.
- `import/blog-posts.xml` (Milestone 4) — a WordPress WXR file to import the
  3 recovered blog articles as real posts. See "Importing the blog posts"
  below.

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

## Milestone 4: remaining pages, contact form, SEO, performance

**Contact + newsletter forms are now real** (CONTENT-TODO.md #6, resolved
for the WordPress build — the phase-1 static repo is untouched and
intentionally still has no backend, since that's a static site with nowhere
to send email). Both forms submit via `fetch()` to
`wp-admin/admin-ajax.php`, handled by `drtinamcmechen_handle_form_submit()`
in `functions.php`, which emails the site owner with `wp_mail()`. No plugin,
no API keys, no credentials handed to anyone. Default recipient is
`tinamcmechen@gmail.com` (the address already published in the site's own
Contact section) — override by defining `DRTINAMCMECHEN_CONTACT_EMAIL` in
`wp-config.php` if a different inbox is wanted later. The exact same
"Thanks for reaching out!" confirmation UX is preserved on success; on
failure visitors see an honest message pointing to the direct email instead
of a silent failure.

One caveat worth flagging: `wp_mail()` depends on the host's mail
configuration. Many hosts block PHP's default `mail()` function or send from
it inconsistently, which is why lots of WP sites eventually add an SMTP
plugin (WP Mail SMTP, FluentSMTP, etc.) pointed at a real mail provider. This
wasn't set up here since it needs the client's actual hosting/email details —
worth testing once this is live, and adding an SMTP plugin if messages don't
arrive.

**Newsletter signups** also route through the same handler for now — since
there's no email marketing platform (Mailchimp, ConvertKit, etc.) chosen
yet, a signup currently just emails Dr. Tina so she can add the person to a
list herself. Swapping this for a real ESP integration is a good follow-up
once a platform is picked — that's a business decision (which service, plan,
API keys), not a code question, so it wasn't guessed at here.

**Blog posts**: the 3 recovered articles import as real WordPress posts via
`import/blog-posts.xml` (wp-admin → Tools → Import → WordPress → upload that
file). Each imports with its real title, date, category, and excerpt, and
the same "Full article coming soon" placeholder body already documented in
CONTENT-TODO.md #10 — nothing invented. After import, set each post's
featured image from Media Library (WordPress will try to auto-download them
from the URL in the file; if the site isn't live yet at import time that
step silently no-ops, so double-check it). The "X min read" label from the
static build didn't come across — that was a fixed number typed into static
HTML, not real data, and WordPress has no core block for it; add a reading-
time plugin or custom field later if it matters enough to maintain.

**SEO**: the exact meta description, Open Graph/Twitter tags, and JSON-LD
(Book+Person schema on the homepage, Article schema on posts) that were
hand-added to the static build's `<head>` are ported into `functions.php`
via `wp_head` — same values, nothing new invented. `rel=canonical` isn't
duplicated since WordPress core already outputs a correct one for every URL.
All of this automatically backs off if Yoast, Rank Math, or All in One SEO is
detected active, so installing one later won't create duplicate tags.

**Performance**: the hero background image gets `fetchpriority="high"` and a
`<link rel=preload>` (it's the largest-contentful-paint element on the
homepage); every other image on the page gets explicit `width`/`height`
(prevents layout shift while images load) and `loading="lazy"` (defers
loading until near-visible). `main.css`/`main.js` were already
minified/deferred as of Milestone 1.

## Installing this build for testing

Zip the `drtinamcmechen/` folder itself (so `style.css` is at the zip root
alongside `theme.json`, not nested one level deeper), then in wp-admin:
Appearance → Themes → Add New Theme → Upload Theme. After activating:

1. Go to Appearance → Editor and confirm the homepage renders.
2. Tools → Import → WordPress → upload `import/blog-posts.xml` to get the 3
   blog posts.
3. Settings → Reading: point "Posts page" at a page using the blog listing,
   or just confirm permalinks resolve to `/blog/` as expected for your host.
4. Test both forms (contact + newsletter) end to end and confirm the email
   arrives — see the `wp_mail()` caveat above if it doesn't.
5. Set each imported post's featured image if it didn't auto-download.
