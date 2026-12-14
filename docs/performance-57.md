# Shared-place performance fix (#57)

## Observed failure and measured cause

On the affected server, a well-populated family tree loaded with two ancestor
generations but timed out at three. The browser's existing loading deadline is
30 seconds. Temporary diagnostics narrowed the delay to server-side shared-place
(`_LOC`) preparation, before Python startup or drawing.

The affected two-generation request took 27927.4 ms in the data endpoint, including
26619.9 ms for shared-place resolution (about 95 percent). One shared-place call
took 6959.7 ms. Ordinary PLAC formatting and links were not the main bottleneck.

The resolver previously created and discarded an isolated core CacheFactory for
every hierarchy node. This repeatedly discarded record, privacy and pending-change
caches. Core CacheFactory destruction can also trigger filesystem cache pruning;
that pruning is a possible contributor to individual outliers, not a separately
measured cause on the server.

## Final implementation

- Keep an isolated, request-local array cache and already authorized location
  facts for repeated hierarchy nodes. Negative lookups are cached too.
- The small `Privacy/RequestCache` adapter does not create its own filesystem
  adapter or trigger its cleanup; the file-cache interface delegates to the
  existing core cache.
- Continue selecting names and parents for each event date. Historical/current
  views are not collapsed into a date-independent result.
- Use core location objects for record and link checks, including targets visited
  inside fact privacy checks. Restore the original Registry cache and location
  factory in `finally`.
- Discard this private cache if the user or relevant access context changes.
  Nothing is retained across requests or stored as a genealogy snapshot.

The original renderer, calculation rules, generation counts and loading deadline
are unchanged. Temporary status counters, Server-Timing instrumentation and the
administrator log trace were removed after the successful server test.

## Validation and final server result

Small tests on webtrees 2.2 and 2.3.0-dev confirm unchanged place formatting,
historical hierarchy selection, privacy with an installed permissive location
factory, restoration of Registry state and administrator-to-guest invalidation.
A SQL counter confirms that repeated already-loaded historical/current hierarchy
views issue no further SQL queries. PHPStan and the package inventory also pass.

The maintainer then tested the originally affected couple on the actual server:
**six ancestor generations loaded successfully in 7.4 seconds**, with 6.18 seconds
in the data endpoint. The payload contained 415 persons and 254 popup families;
326 different identifiable persons occurred in the chart's hit regions. Shared-place
preparation took 2018.7 ms, with a longest individual call of 72.5 ms.

This confirms the reported failure is resolved in the tested case. It is not a
same-size benchmark: the earlier slow request used two generations, the successful
request used six, and the latter reused a warm browser worker. Broader scalability
and weak-hardware measurements remain tracked separately in #33 and #51.

## Why the data counters exceeded the visible chart

The temporary counters described the whole PeopleMap and prepared popup families,
not just the visible boxes. Reader/preprocessing use one additional helper
generation for layout anchors (`generations + 2` versus `generations + 1` visible
levels including the root couple), with children and associated families.
Repeated depictions of one person are also distinct from a unique-person count;
anonymous protected-child glyphs had no identifiable hit region. There is no
fixed factor of two. This explains the different counts without changing the
original layout or privacy rules.
