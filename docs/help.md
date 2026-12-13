# Contextual family tree — user guide

[Deutsch](help-de.md) · [README](../README.md)

## Compact view on a person page

Open the **Contextual family tree** tab on a person page. It loads when opened and
shows the root plus two ancestor generations. Zoom and fit are available; clicking
a person opens their individual page directly. **Open full chart** preserves the
same root family. There are no person popups, exports or settings in the compact
view. Administrators configure the tab using the ordinary webtrees tab settings.
The tab and chart permissions must both allow access.

## Start and choose a family

Open **Charts → Contextual family tree**, the person-box chart menu, or the
button on a family page. Choose a person and an accessible family. The family
selector shows both partners and the marriage year if visible; it follows the
original chronological order, with undated unions last. Families of both partners
are available. Changing the family can reveal further unions of the newly selected
couple without reloading Python.

For example, select a person with two unions, choose the second union, then
choose another union of that person's partner. The selected family is the root.
If the person has no complete accessible union, the biological family of origin
can be used and that person is marked as the focus child.

**Generations** counts ancestor generations above the root couple: selecting 2
shows the root plus two ancestor generations. One to six can be selected.

When the selected person is shown as the focus child below the root parents,
the enlarged glyph and caption identify that person. The popup offers **Use family
with partner as root** only when an accessible own family exists. With several own
families, choose the partner before switching. Without such a family, there is
no redundant action to reopen the same parental root.

## Read the chart and legend

Couples and their children are arranged by generation. Horizontal lifespan boxes
and union connections show the family context; repeated ancestors reveal pedigree
collapse. Open **Legend** for the original CFT colors, missing-date markings and
child codes, including early deaths and unknown dates. The chart supports male,
female, other and unknown sex; the terms use your webtrees language.

For example, a family with a child who died young and a child without dates has
different glyphs. Consult the legend rather than interpreting their size as a
precise lifespan. Estimated dates are layout aids, not changes to GEDCOM.
Recorded call names are passed to the original renderer; webtrees' asterisks are
removed from displayed names.

## Details and navigation

Click a person or child to see permitted events, dates, places, family context
and a link to the ordinary webtrees person page. Editing takes place there under
normal webtrees permissions. Double-click or use **As root** to change the root;
people with several families can first choose the family in the popup.

| Action | Mouse/touch | Keyboard, with chart/person focus |
|---|---|---|
| Details | Click/tap | Tab to a person, Enter or Space |
| Close details | Close or click outside | Escape |
| New root | Double-click / popup action | Shift+Enter on a person |
| Zoom | Wheel or pinch / buttons | + / − |
| Pan | Drag chart background | Arrow keys |
| Fit | Fit button | 0 |
| Full screen | Full-screen button | F |

Browser Back/Forward restores the selection with fresh permission checks.

## Privacy and configuration

Administrators enable the module and chart access in normal webtrees administration.
Tree, person, family, name and fact privacy settings apply. The module configuration sets chart defaults, the four module colors and whether
to show its family-page button. Signed-in users can open the gear dialog, apply
personal display settings or restore administrator defaults. Guests use the admin
defaults. Chart, legend and export share the selected palette and white background.
[Full settings guide](settings.md).

With **Show private relationships** enabled in the tree preferences, a private
child may appear as a neutral, anonymous glyph if webtrees permits that relationship
to be shown. It has no name, sex, dates, original identifier, popup or navigation.
It is placed after dated children, without disclosing its birth order. With the
preference disabled it is omitted. Protected relationship facts remain protected.
Private ancestors stop an ancestry branch. These placeholders do not assert a
biological parentage that the viewer is not entitled to see.

Compare the same family as visitor and member when checking privacy. More detail
may become available after signing in; this follows webtrees access rules.

## Export and print

Choose **Print**, then **Save as PDF** in the browser. The chart and optional
legend fit one page; A4 landscape is suggested. Disable the browser's own headers
and footers. Edge/Chrome PDF output has been checked for selectable text and
embedded fonts. No external conversion service is used.


Export **SVG** for a vector image or **PNG** at 1×, 2× or 4×. Choose whether to
include the legend. Export uses the full chart, not only the current zoomed area;
buttons and popups are excluded. The print view supports the browser's print/PDF
workflow. A dedicated vector-PDF exporter and JPEG are not module features.

## Install, upgrade and troubleshoot

Upload the complete module payload to `modules_v4/hh_contextual_family_tree`,
including `src`, `resources` with all runtime files and the root loader/version/
license files listed in the [README](../README.md#-installation). Do not upload
only `src` and `resources`, mix versions, or add stand-ins manually. Enable the
module and chart access, then reload the page after an upgrade.

The first chart loads the bundled Python runtime, so startup takes longer than
later family changes. Loading can be cancelled and retried. A missing page can
indicate an incomplete module upload or inaccessible family; check the selected
person and module access. If runtime startup is blocked, check WebAssembly and
same-origin worker/script permissions and the server error log. The module does
not require a CDN or Gramps installation. Low-powered hardware measurements remain
open in [#51](https://github.com/hartenthaler/hh_contextual_family_tree/issues/51).

Report problems with module/webtrees/browser versions, expected and actual
behavior and, if possible, a fictional GEDCOM reproduction. Avoid posting private
family data. Known popup ordering and unnamed-child investigations are tracked
in #52–#54; see the repository issues for current status.

## Choose place sources

In the administrator configuration or your personal gear dialog, choose GEDCOM
PLAC, the shared-place hierarchy at the event date, and/or its current hierarchy.
Choose a PLAC format from the webtrees default, full place, locality alone, or
locality with country name or ISO code. Shared-place hierarchies stay complete;
no historical hierarchy is inferred without a usable event date. These choices
apply to the places already shown with events in the person popup.
