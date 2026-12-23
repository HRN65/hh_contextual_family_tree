# Place sources and time references (#60)

## Display contract

| Source | Time reference | Behaviour |
|---|---|---|
| GEDCOM PLAC | Recorded text | Follow the core display preference or the selected PLAC format. |
| Local _LOC | Event date | Read authorized local names and administrative parent links for the event interval. |
| Local _LOC | Today | Read the same local records for today; no GOV lookup. |
| GOV | Event date | Resolve public GOV objects for the whole event interval, locally on the server. |
| GOV | Today | Resolve public GOV objects for today. |

Existing `place_loc_historical` and `place_loc_current` preferences keep their local
meaning. New `place_gov_historical` and `place_gov_current` preferences default to off.
Administrators set defaults; signed-in users may override them. At least one source
remains selected (otherwise PLAC is restored). A local hierarchy never masquerades
as a GOV result. Each displayed row identifies its source and time reference.
Source/time notes appear in parentheses. Equal rows with the same validity interval
merge their source descriptions; rows
for different periods retain their separate validity. Full place text stays copyable.

An event year covers that whole year; a bounded range covers the whole range.
When a name or parent changes within it, display the resulting dated variants,
rather than selecting the first day or today's hierarchy. Validity is shown as
the core's localized date display for the interface language. Missing, invalid and
open dates (`BEF`, `AFT`, unbounded
`FROM`/`TO`) yield an explicit unknown historical result, never an implicit today
fallback. A selected today source remains clearly identified as today.

## Local _LOC

No Shared Places extension is required. Standard `PLAC/_LOC` and legacy event
`_LOC` references are supported. Authorized `NAME` and parent `_LOC` facts are
split at changes in their validity intervals. Applicable dated parent links take
precedence over undated fallbacks. Names prefer the interface language (ISO tag
or GEDCOM language name). Without a matching language, names without language or
date restrictions take precedence over other applicable fallbacks. Date restrictions
are always respected. Equally ranked names are joined with ` / ` at each location,
so `Lysjanka / Lyssjanka, Ukraine` has one shared hierarchy. An exact repeated name
is shown only once. Administrative parent alternatives are retained, not decided by
GEDCOM order. Parent `TYPE POLI` and unspecified TYPE are accepted; explicit
religious/other types are not mixed into this hierarchy.

Core record, name, fact and link restrictions apply at every node. The resolver
uses isolated core location objects and a reusable request cache, even when an
extension supplies its own location factory. Protected parents leave only an
authorized prefix; protected roots/names are omitted without placeholders or
identifiers. Cycles are dropped, and depth/visit/variant/text limits bound work.

## Optional GOV4Webtrees bridge

The provider is discovered only among enabled modules. No Hartenthaler module is
required. Without a usable provider, local sources continue and a selected GOV
source says it is unavailable. The GOV identifier must be explicitly present at
event `_GOV`, `PLAC/_GOV`, or in the authorized linked location's `_GOV` fact.
Several conflicting identifiers are treated as unavailable instead of choosing
one. There is no fuzzy place-name search, implicit mapping-table lookup or
silent PLAC/local substitution.

The starting object may also be a cemetery or building. Its parent hierarchy
contains settlements and political/administrative units. Parallel GOV
parents remain alternatives. Political administrative organizations (including
Regierungsbezirk, GOV type 46) are retained even though GOV4Webtrees groups them
as organizational rather than territorial units. Religious bodies, forestry
organizations are not added to that path. GOV confederations (type 71) are shown for
their period, for example Austria-Hungary, the German Confederation and the
Confederation of the Rhine (#71). Administrators can hide confederations by GOV
identifier; the default list contains the League of Nations (`object_320423`), the
United Nations (`object_1285561`) and the European Union (`object_1176980`). A place with a state and a confederation as separate parents
keeps both alternatives; a direct link that only repeats the path is omitted.
GOV4Webtrees supplies its interface-language/fallback settings and
public GOV-object cache. Local public GOV adjustments are marked. The bridge
disables substitutions of tree place names and internal record links and returns
plain text rather than provider HTML.

The optional adapter follows the public/protected GOV4Webtrees API inspected at
`3d37f758a964e0fdd93104f05ee17cc0ea2e3db4`. The small lookup adaptation credits
Richard Cissée under GPL-3.0-or-later. The provider must itself be compatible with
the installed webtrees version; a real installed-provider/server check remains
part of acceptance, especially on 2.3.0-dev.

## Deferred loading, cache and privacy

The main chart endpoint performs **no GOV queries**. A person popup requests its
GOV rows from the same-origin `cft-places` endpoint, which rereads the person,
families, links and event permissions under the current user. The client cannot
supply a GOV ID or event date. Responses are private/no-store; closing the popup
aborts its request. Genealogical popup data is not persisted in browser storage.

The server requests public GOV objects by public identifier only. Event dates
are used locally to select intervals; person names, XREFs and event dates are not
sent to GOV. GOV sees the server IP and technical request metadata. Public GOV
objects use the provider's cache; request-local lookup results are reused. The
adapter does not alter global provider settings: its cloned client has a 2-second
transfer timeout, 1-second connection timeout and a six-second lookup budget
(checked between operations). Bounds also cover cycles, 24 levels, 256 distinct
public objects, 64 variants and 80 popup events. An already-running network call
can extend the deadline by its timeout. Failure leaves the existing popup usable.
See [privacy notices](privacy-integration.md).

## PLAC formats and focused acceptance

PLAC alone supports locality, country name, ISO2/ISO3 and full/core formats.
Local/GOV hierarchies stay complete. A recognized country-only value also converts
to ISO; unknown/historical countries and missing country metadata retain the
recorded text. There is no valid-place-to-empty fallback. The originally reported
blank ISO output was not reproduced locally; the maintainer has now confirmed
correct PLAC/ISO output on the test server, including the Ennetach burial example.

Focused tests cover ISO output, local interval changes, language and parallel
parents, isolated cache reuse, restricted locations/links, deferred permissions,
missing dates/provider and safe popup insertion/abort on 2.2/2.3.0-dev. They do
not assert a live GOV lookup, installed-extension integration, production-server
performance or a broad browser/theme matrix. On the test server, check an old
event whose local hierarchy and GOV hierarchy differ, a date range crossing a
boundary, an undated event and PLAC ISO formats; repeat a popup with GOV disabled.

An additional offline contract probe runs the actual pinned `GovHierarchyUtils`
and interval models against synthetic public objects. It checks date splitting,
parallel administrative parents, religious exclusion and internal-link suppression;
it also checks a cemetery-to-country chain of six levels and cache reuse across dates.
The reduced public Wangen fixture checks the reported current path through the
Region Stuttgart and Regierungsbezirk Stuttgart to Baden-Württemberg and Germany.
The two Stuttgart entries are distinct GOV units, not an accidental duplication:
`object_394080` (Region) and `adm_369081` (Regierungsbezirk).
Its source hashes are in `tests/providers/gov-api-contract.json`. With `CFT_CORE`
pointing to the disposable 2.2 checkout, run:

```sh
php -d extension=pdo_sqlite tests/gov-provider-contract.php /path/to/vesta_gov4webtrees
```

This check uses no GOV network service and does not replace the installed-provider test.

## Comparison with Extended Family

The inspected Extended Family path calls Shared Places' `primaryPlaceAt()` and
`primaryPlace()`. Those resolve local shared-place data; they do not dynamically
retrieve a historical GOV hierarchy. CFT therefore needs the separate source/time
contract above. Extended Family was inspected for comparison and is unchanged
by #60; its independent place-display behaviour still needs its own assessment.
