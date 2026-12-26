# ASTC — Academic Support & Training Center

Landing page for ASTC, backed by **Punjab Tianjin University of Technology (PTUT)**, Lahore.

The hero is a **scroll-scrubbed camera flight** through a six-stop isometric diorama world.
Scroll doesn't animate the page — it drives time on a pre-rendered camera move, the same
technique behind Apple's scroll-through product pages.

---

## Quick start

```bash
npm install
npm run dev      # http://localhost:3000
npm run build    # production build
```

## Deploying to Vercel

The repo is a stock Next.js App Router project — no custom build configuration.

1. Import the repo at [vercel.com/new](https://vercel.com/new).
2. Framework preset: **Next.js** (auto-detected). Build command and output directory
   need no changes.
3. Deploy. Every push to the default branch redeploys automatically.

No environment variables are required.

---

## How the scroll world works

| Stop | Scene | What it sells |
|------|-------|---------------|
| 1 | Arrival | ASTC exists; PTUT stands behind it |
| 2 | Three doors | Train · Intern · Build, in one frame |
| 3 | The lab | Build-first teaching |
| 4 | Internship bay | Paid and unpaid internships |
| 5 | Venture studio | Your own software and AI products |
| 6 | Launch | Certification against a deployed system |

Eleven clips make one continuous 88-second flight: six "dive" clips (one per scene) and
five "connector" clips that pull up out of one scene and descend into the next.

**The seam rule.** Each connector was generated locked to the *actual rendered frames* of
its neighbours — the last frame of the preceding dive as its first frame, the first frame
of the following dive as its last. Not the original stills. Every generation renders
slightly differently, so using a still produces a visible pop that no crossfade can hide.
All ten boundaries were verified at 22–34 dB PSNR with matching composition.

If you regenerate any clip, you must regenerate the connectors on either side of it
against the new boundary frames.

### Asset encoding

Clips are encoded for *scrubbing*, not streaming:

```
scale=1280:-2, crf 22, -g 8, +faststart, no audio     # desktop  (33 MB total)
scale=960:-2,  crf 24, -g 4                            # mobile   (20 MB total)
```

A short GOP keeps seeks cheap. The engine loads each clip as a **Blob** so seeking never
depends on the host supporting HTTP byte ranges — a host that doesn't pins
`video.seekable` to `[0,0]` and freezes the video on frame 0.

---

## Layout

```
app/
  layout.js        shell, metadata, fonts
  page.js          all page sections (generated — see below)
  ScrollWorld.js   'use client' — mounts the scrub engine, handles release
  globals.css      design tokens + all component styles (generated)
design/
  page-source.html the canonical source of the page — EDIT THIS
public/
  video/           11 desktop clips + 11 mobile clips
  posters/         6 scene posters + 6 mobile posters
  brand/           ASTC logo (transparent) + favicons
  vendor/          scroll-world scrub engine
```

### Editing the page

`app/page.js` and `app/globals.css` are **generated** from `design/page-source.html`.
Edit the HTML source, then regenerate:

```bash
python3 ../tools/build_next.py
```

The catalogue itself is generated too. `design/page-source.bak.html` is the pristine base;
running the full content pipeline rebuilds the page from it:

```bash
python3 ../tools/build_catalogue.py   # splices the 12 programs from content/programs.json
python3 ../tools/apply_edits.py       # applies the copy + style edits
python3 ../tools/build_next.py        # regenerates the Next.js app
```

`apply_edits.py` asserts every substitution matches exactly once, so if the page source
drifts it fails loudly rather than silently skipping an edit. To change course copy, edit
`content/programs.json` and re-run the pipeline.

The generator converts HTML to JSX mechanically (`class` → `className`, void-element
self-closing, comment syntax) and structurally validates the result — tag balance,
leftover attributes, unclosed void elements — before writing. If you'd rather work in
JSX directly, delete the generator and edit `app/page.js`; nothing depends on the
generator at build or run time.

---

## Two deliberate changes to the upstream engine

`public/vendor/scrub-engine.js` is [oso95/scroll-world](https://github.com/oso95/scroll-world)'s
engine with one modification, and the page adds one behaviour the engine lacks. Both are
worth knowing if you ever pull upstream again.

**1. Cross-origin fallback (in the engine).** Upstream fetches each clip as a Blob and, if
that fetch fails, gives up and leaves the poster in place. That fails silently when the
video host sends no `Access-Control-Allow-Origin` header. The patched loader falls back to
attaching the URL directly to the video element — media elements aren't subject to that
restriction, so as long as the host serves byte ranges, scrubbing still works. Same-origin
`/public` hosting never hits this path; it matters only if you move the video to a CDN.

**2. World release (in `ScrollWorld.js`).** The engine's stage, copy layer, topbar, sky and
route rail are all `position: fixed`, and upstream's template has nothing after the world
— `<div id="world">` is the entire body — so it never needs to let go. A real landing page
does. `ScrollWorld.js` toggles `.is-released` once the flight ends so those layers stop
floating over the sections below.

## Backend

Publishing persists to a real database and form submissions land in the admin
panel. **No npm dependencies were added** — the data layer is plain `fetch`
against Supabase's PostgREST API, and auth uses Web Crypto. That was a
deliberate call: nothing could be compiled or run locally while building this,
so every added package would have been an untested guess at an API surface.

### One-time setup (about five minutes)

**1. Create the database.** Make a free project at
[supabase.com](https://supabase.com). Open **SQL Editor → New query**, paste the
contents of `supabase/schema.sql`, and run it. It is idempotent, so re-running
is safe.

**2. Collect four values.** In Supabase, **Project Settings → API** gives the
project URL and the **`service_role`** key — the service key, *not* the anon
key. Then invent an admin passcode and generate a session secret:

```bash
openssl rand -base64 32
```

**3. Set them in Vercel.** Project → Settings → Environment Variables:

| Variable | Value |
|---|---|
| `SUPABASE_URL` | `https://xxxx.supabase.co` |
| `SUPABASE_SERVICE_KEY` | the `service_role` key |
| `ADMIN_PASSWORD` | your admin passcode |
| `SESSION_SECRET` | the generated random string |

Redeploy. `.env.example` carries the same list.

**4. Import the content.** Open `/admin`, sign in, press **Load starter data**.
That imports the twelve programs and the internship offers. It only fills tables
that are currently empty, so pressing it twice cannot duplicate or clobber
anything.

Until those variables are set, the admin panel shows exactly which ones are
missing rather than silently failing, and the public pages keep serving the
build-time seed.

### How it fits together

| Route | Method | Access |
|---|---|---|
| `/api/courses` | GET | public sees published; admin sees drafts too |
| `/api/courses` | POST | admin — upsert |
| `/api/courses/[id]` | DELETE | admin |
| `/api/internships` | GET · POST | same split |
| `/api/internships/[id]` | DELETE | admin |
| `/api/submissions` | GET | **admin only** — applicant PII |
| `/api/submissions` | POST | public — the two forms |
| `/api/submissions/[id]` | PATCH · DELETE | admin |
| `/api/seed` | POST | admin, one-shot |
| `/api/auth/login` · `logout` · `session` | POST · POST · GET | — |

**Pages render from the seed, then upgrade.** Server-rendered HTML comes from
the build-time seed, so the site works with JavaScript disabled and indexes
cleanly. The data layer then fetches the live published set and, if it differs,
tells the page to update. Publishing a course shows up without a rebuild; a
database outage degrades to slightly stale content rather than a blank page.

### Security notes

- **RLS is on with no public policies.** The tables are unreachable except
  through the service role key, which only ever exists server-side. `lib/db.js`
  throws if it is ever imported into a client component.
- **The passcode never reaches the browser.** It is compared server-side in
  constant time; the client only gets an httpOnly, `SameSite=Lax` session cookie
  signed with HMAC-SHA256. Sessions last 8 hours.
- **Form input is re-validated server-side.** Client-side checks are a
  convenience for the user, never a security boundary. Field lengths are capped
  so a form post cannot be used to stuff the table.
- **Submissions are never echoed back** to a public caller — the POST response
  contains only a reference id.
- `/admin` and `/api/*` send `X-Robots-Tag: noindex` and `Cache-Control: no-store`.

### Worth adding before heavy use

Rate limiting on `POST /api/submissions` (Vercel's firewall, or Upstash), CV file
upload via Supabase Storage, and an email notification on new submissions. The
last was descoped deliberately — you asked for applications to land in the admin
panel, and they do.

---

## Motion

Motion decisions were made against the frequency table in
[emilkowalski/skills](https://github.com/emilkowalski/skills)
(`review-animations/STANDARDS.md`), not by taste. The rule that drives all of
it: **the more often a user sees something, the less it should move.**

| Element | Frequency | Decision |
|---|---|---|
| Nav / footer link hover | tens/day | 150ms `ease` — 220ms read as sluggish |
| Card hover lift | tens/day | 150ms, `translateY(-3px)` only |
| Button press | constant | `scale(.975)`, 90ms |
| **Admin tab switch** | tens/day | **no entrance animation** — Operate mode; motion here reads as lag |
| Admin drawer | occasional | 300ms on the iOS drawer curve |
| Form step change | occasional | 240ms, directional |
| Card reveal on scroll | occasional | 460ms, marketing pages only |
| Page enter | occasional | 340ms, marketing pages only |

**Easing.** The built-in CSS easings are too weak to read as intentional, so
three named curves are used: `--ease` (strong ease-out, for entering and
exiting), `--ease-in-out` (on-screen movement), `--ease-drawer` (iOS drawer).
There is no `ease-in` anywhere — it starts slow and delays the exact moment
the user is watching.

**Only `transform` and `opacity` are animated.** They skip layout and paint and
run on the GPU. Note the scroll reveal deliberately does *not* use the upstream
`clip-path` recipe: `clip-path` would slice the neon glow off the card edges,
and that glow is the brand.

**Marketing vs task surfaces.** `<body data-motion="marketing">` gates entrance
motion. The forms and admin panel are task surfaces and deliberately get none —
a fade on every load of a tool you use daily is latency, not polish.

**Failure modes are covered.** Reveal styles are scoped to `.js` (set by an
inline script in `<head>`, before first paint), so without JavaScript
everything renders visible and static rather than invisible forever. Under
`prefers-reduced-motion` the reveal resolves to fully visible with no
transition.

---

### One CSS trap

The engine wraps all of its CSS in `@layer sw`. In the CSS cascade an **unlayered** rule
always beats a **layered** one regardless of specificity — so an ordinary
`*{margin:0;padding:0}` reset silently destroys the engine's entire box model, collapsing
the nav, topbar and tag pills, even though `.sw-nav__item` is far more specific than `*`.

`globals.css` therefore opens with `@layer base, sw;` and puts the reset in `base`.
**Don't remove that line**, and don't add an unlayered global reset.

---

## Content still to replace

Everything marked with an amber **PLACEHOLDER** badge on the page is unverified and needs
real copy. The badges are visible by default so nothing ships by accident — to hide them
without removing the content, add `class="hide-markers"` to `<body>`.

| Where | What's needed |
|-------|---------------|
| Admissions | Real destination for the "Apply for summer 2026" button |
| Contact | Real email and phone |

The course catalogue is **no longer placeholder**. All twelve programs — seven short
courses, two micro-certifications and three nano-degrees — carry their real descriptions,
module structures and durations from `AI_Updated_Course_Outlines.docx`, and the fee tiers
come from `Summer Courses Application 2026.docx`.

**Nothing on this page invents a fact about PTUT.** The backing bar, the four-week program
breakdown, the MD-file SDLC pipeline and the certification rubric are all taken from
verified sources. No placement rates, cohort numbers or testimonials were fabricated — if
you want social proof on the page, supply real figures and they'll be added.

---

## Credits

- Diorama scenes: Nano Banana Pro · camera flights: Veo 3.1 · assembly: ffmpeg
- Scroll engine: [oso95/scroll-world](https://github.com/oso95/scroll-world) (MIT)
- Design system: [ui-ux-pro-max](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill) (MIT)
