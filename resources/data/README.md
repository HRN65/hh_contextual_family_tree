# Country-name lookup

`country-codes.json` combines and lowercases the multilingual name keys of
`CountryRegionCodes2Char.json` and `CountryRegionCodes3Char.json` from
[hh_extended_family](https://github.com/hartenthaler/hh_extended_family/tree/main/resources/data).
That lookup was adapted via [GVExport](https://github.com/Neriderc/GVExport) from
[Stefan Gabos: world_countries](https://github.com/stefangabos/world_countries),
whose country data is derived from Wikipedia and published under
[CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).
The accompanying license is retained from upstream commit
`7edbb1e30ddc9b616ee07f76a3cad3af2416b618`.
The combined lookup is distributed under the same license. No external service
is contacted at runtime. Country names not present in the lookup are preserved.
