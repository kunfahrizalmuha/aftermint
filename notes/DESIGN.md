# Aftermint design contract

THESIS
A life table for Solana tokens. The site reads like a survival study: a finding, the curve that proves it, and the
table under it. It refuses the category default, which is a neon dark trading dashboard full of tickers.

MODE / DEPTH
Read for the report pages (home, launchpad, daily, themes, methodology). Operate for the check tools (token,
wallet) and the cohort tables. Level 2, new product. Audience: Solana traders deciding what to buy, writers and
analysts who post market notes on X, launchpad watchers. Use: on phones while scrolling X, and on laptops while
writing.

ANCHORS
- Kaplan-Meier figures in clinical papers: step curve, censor ticks, and the "number at risk" row under the x axis.
- Actuarial life tables: dense numeric columns read left to right by age.
- Our World in Data: charts titled with the question they answer, a source line under every figure.

SCENE (light or dark)
A reader opens a shared link on a phone in daylight, or writes a newsletter on a laptop. Light is the default.
A composed dark theme follows the OS setting and a toggle, for night readers.

PALETTE (Restrained, one committed data color)
Neutrals at hue 255, chroma 0.004 to 0.014. Values in assets/css/app.css :root.
- bg            oklch(0.985 0.003 255)        dark oklch(0.17 0.010 255)
- surface       oklch(0.962 0.005 255)        dark oklch(0.205 0.012 255)
- raised        #ffffff                        dark oklch(0.235 0.013 255)
- border        oklch(0.90 0.008 255)         dark oklch(0.32 0.014 255)
- text          oklch(0.23 0.020 260)         dark oklch(0.95 0.006 255)
- text-muted    oklch(0.46 0.016 260)         dark oklch(0.74 0.012 255)
- action        = text (ink buttons, white label); links are text with an underline
- focus         oklch(0.55 0.16 255)          dark oklch(0.72 0.13 255)
- alive         oklch(0.58 0.15 152) marks, oklch(0.45 0.12 152) text      dark oklch(0.74 0.15 152)
- dead          oklch(0.72 0.010 260) marks
- graduated     oklch(0.52 0.16 300) flat, always with a label
- danger        oklch(0.55 0.20 27)
- series 1 to 8: the dataviz reference categorical palette (light and dark steps), fixed per launchpad
Accent rule: the alive green appears only where something is still trading. Nothing decorative is green.

TYPE
- Display: Red Hat Display 600 to 800, headlines and the hero figure only.
- UI and body: Red Hat Text 400, 500, 600. Body 16px/1.6, prose max 66ch.
- Data: Red Hat Mono 400 for addresses and hashes only.
- Scale 1.25 on report pages: 12, 13, 14, 16, 20, 25, 31, 39, 49 (hero figure 56 to 72).
- tabular-nums on every number column, axis tick and at-risk row. Proportional figures on the hero number.

SPACE
4px base: 4, 8, 12, 16, 24, 32, 48, 64, 96. Container 1180px. Side gutter 16 (phone), 24 (tablet), 32 (desktop).
Proximity before boxes: sections separate with space and one 1px rule, not cards.

RADIUS
Sharp: 4 controls and chips, 6 panels, 8 dialogs and toasts.

ELEVATION
Flat. 1px borders. Shadows only on the menu sheet, toasts and chart tooltips:
0 8px 24px oklch(0.2 0.02 260 / 0.12).

MOTION
Durations 120, 200, 320 ms. Ease out cubic-bezier(.2,.8,.2,1). Exits faster than entrances.
One authored moment: the survival curve draws from left to right on first view (700 ms). Loading uses a top
progress bar and skeleton blocks that match final heights. prefers-reduced-motion: no drawing, no shimmer.

SIGNATURE
The at-risk row: under every survival curve, a row of tabular counts of tokens still trading at each checkpoint,
like a clinical survival figure. Censor ticks mark tokens still alive when measured.

FIRST VIEW (home)
Left aligned. H1 is the live finding as a sentence with real numbers. Under it, one line of source and freshness.
Desktop: text column (5 of 12) with the half-life hero figure and three checkpoint figures; curve on the right
(7 of 12) with the at-risk row. Phone: finding, hero figure, curve, at-risk row (scrolls inside its own box).
The token check input sits in the header on every page.

ANTI-DEFAULTS
No dark neon, no glow, no gradient, no gradient text, no glass. No four KPI cards with invented deltas. No kicker
labels above headings. No emoji as icons. No centered hero. No green used for decoration. No mono as costume.
No number without its unit, range and source.

REVISION 1.1 (2026-12-05): livelier, easier to read
Feedback: the report pages read as monotone. The thesis stays (a survival study, not a neon trading screen); the
reading gets more help and more color with a job.
- Color strategy moves from Restrained to Committed. Launchpad series colors are identity everywhere (keys, card
  rings, bars). A fate ramp (four neutral steps from "died at once" to "lasted days", then alive green and a deep
  green for "$1,000 a day") drives the 100 token waffle. Tinted bands (--band) separate story sections.
- Cards are allowed where the content is a set of peers: finding cards (icon by kind plus a two-bar mini chart),
  live board cards, tool cards, docs quick start. Proximity and rules still separate report sections.
- Explain in place: glossary terms are dotted buttons with a popover; the curve marks the half-life point with a
  label; a three-step "how it works" strip sits under the first view.
- Operate mode pages: the live board (three columns on desktop, tabs on phones, chip filters, pause) and the Ask
  bubble (bottom right, ink pill; panel 390px on desktop, bottom sheet on phones; bot bubbles on the surface color,
  user bubbles in ink).
- Motion additions: pulsing ring on live dots, waffle squares fade in on first view, new live cards flash green
  once. All off under prefers-reduced-motion.
