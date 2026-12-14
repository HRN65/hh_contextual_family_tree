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
