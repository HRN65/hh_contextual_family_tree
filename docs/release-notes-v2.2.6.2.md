This release improves chart loading, runtime troubleshooting and family-data handling.

- **Chart loading:** Faster shared-place processing prevents timeouts in well-filled ancestor trees while preserving historical place names and privacy checks.
- **Chromium startup:** Fix chart start behind proxies that compress responses.
- **Troubleshooting:** Startup failures identify the affected phase. Administrators can check runtime files, response headers and Python startup without using family data.
- **Parent–child links:** Disproven links are excluded from biological ancestry. Challenged links remain visible with a notice in the person popup.
- **Dark themes:** Person-detail popups remain readable in JustLight/JustBlack and other dark palettes.

The Chromium fix still awaits confirmation on the originally affected hosting (#62).
