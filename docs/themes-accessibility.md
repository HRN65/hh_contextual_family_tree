# Themes, dark mode and accessibility (#28)

## Display decisions

The chart is a white sheet in every theme. The viewport outside the current SVG
is also white, so zoom/pan does not expose a dark drawing background. Original
renderer colors and source SVG paths remain unchanged; exports and printing still
use the same chart/legend palette. Controls, popovers, legend panel and preference
dialogs follow the surrounding webtrees theme.

The interactive paper uses a fixed blue focus/hover outline with more than 3:1
contrast against white. Its width is compensated for the viewer's CSS scale:
`vector-effect` alone does not compensate an external CSS transform. The outline
therefore remains three screen pixels wide. Tab navigation pans an off-screen
focused person into view without changing the selected zoom. The compact person
tab uses the same viewport behavior.

SVG drawing direction is isolated as LTR to preserve the original geometry and
text-anchor positions on RTL pages; surrounding controls retain the page's RTL
layout. The legend wraps according to the actual viewer width, including a narrow
container inside a wide page. Export labels and long popup place/name text wrap
instead of forcing horizontal overflow. Coarse-pointer HTML buttons have a minimum
44px target; dense original child glyphs may still require zoom.

Person triggers expose expanded state and the controlled popup. Popovers are
explicitly modeless dialogs. Escape and their close action restore focus to the
trigger. Preference dialogs retain the core Bootstrap focus handling. Secondary
buttons use theme foreground/background variables for legible normal/hover/active
states; these overrides are scoped to CFT rather than other webtrees modules.

## Targeted evidence

[Recorded results](reports/themes-accessibility-2026-12-14.json) cover Clouds,
Colors, F.A.B., Minimal, webtrees and Xenea using the real local 2.2/2.3 CSS and
Bootstrap files, each in light/dark mode at 360px. Body/button text contrasts,
white paper, legend bounds and absence of horizontal overflow are checked.
Additional small cases cover real Tab/Enter/Escape navigation, off-screen focus,
RTL SVG text positions, long popover text, preference-dialog focus return,
a constrained container, 44px touch buttons, touch pan and pinch.

The test uses production JavaScript but a synthetic SVG and no Worker/Pyodide or
live webtrees server. Reduced-motion mode avoids sampling colors mid-transition;
remote fonts/decorative images are not fetched. This is not a full WCAG audit,
physical mobile-device test, screen-reader certification or a guarantee for
arbitrary administrator colors.

For a manual check, open the real chart and compact tab in the selected theme,
use Tab/Enter/Escape, zoom/pan before focusing another person, open long person
details and preferences, and repeat on a touch device. Preserve the white chart
when changing the surrounding page color scheme.


## Extension-theme popup colors (#63, 15 December 2026)

The maintainer reports pale text on a white popup in a dark JustLight/JustBlack
setup. The plain released JustLight/JustBlack 2.4.0 CSS did not reproduce that
mismatch in the local DOM setup; the exact installed theme/options combination
has not been captured. A controlled case with a dark body and unchanged light
Bootstrap background variables reproduces the reported contrast failure.

The popup now samples the actual body foreground and the first nontransparent
body/html background when it opens. Those two values are scoped to that popup;
its Bootstrap body/header/arrow variables use the same pair. This avoids combining
an extension's light text with a stale white Bootstrap surface. The white chart
canvas is not sampled or changed. Themes with complete Bootstrap variables also
work through the CSS fallback. Text and links continue to use their existing safe
DOM construction; no genealogy or theme data is sent anywhere.

`tests/browser/popover-themes.cjs` runs just six small cases: the two actual CSS
palettes with each local core's Bootstrap (2.2 and 2.3.0-dev), and one intentionally
inconsistent dark-body/Bootstrap-variable case per core. It opens the production
popup. Text, header, title/place links and the close button have measured contrast
of at least 4.5:1 after the fix; the chart remains white. This is not a full theme,
WCAG or live-server certification. The maintainer confirmed the fix on the affected server on 15 December 2026:
the popup now has a dark background and is clearly readable.

Theme source: [JustCarmen/webtrees-theme-justlight, release 2.4.0](https://github.com/JustCarmen/webtrees-theme-justlight/tree/dbf58f1a3d73948e6fd8b18fe49f5387bddad177).
For local reproduction, put that release's `resources/css/justlight.min.css` and
`justblack.min.css` under ignored `build/issue63/` as `justlight-2.4.0.min.css` and
`justblack-2.4.0.min.css`, or set `CFT_THEME_DIR` to a directory with those names.
The stylesheet copies are test inputs only and are not shipped or added to Git.
The [recorded report](reports/popover-contrast-2026-12-15.json) contains the source
pin, stylesheet checksums and before/after values. No additional Pyodide startup
or server-side test matrix was run.
