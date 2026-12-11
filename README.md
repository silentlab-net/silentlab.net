# Silentlab

Official website for the band Silentlab.

Navigation and Settings use the identical cross-site `site_ui.php`,
`site_ui.css` and `site_ui.js` components maintained from Pekosoft.
The TOC begins with Home, Previous page, Play and Next page. Settings includes
Background, off by default, using the existing photographic Sundays cover
configured in `data/site_ui.json`. Its state persists and Reset turns it off.

## Technology

- PHP pages and includes
- Plain JavaScript for page interactions
- CSS for responsive layout
- JSON records for Releases, Events and lyrics

Releases has its own page, linked from the main menu alongside Events,
Videos and Lyrics. The discography pairs covers with numbered tracklists, dates, formats, durations, Fuzz Pop catalogue numbers and official listening links from
`data/releases.json`. The fixed header uses the Silentlab logo as its home link.
The front page retains the label and Merch sections. Social links remain in
the footer.

Public section URLs are `/releases`, `/events`, `/videos` and `/lyrics`.
Events uses one page with Grid (default) and Details (`?view=details`).
Legacy PHP section URLs redirect to their clean equivalents, preserving queries.
Individual event links use `/event?a=...`; old `/live.php` links redirect.
Known setlists are stored with their event records in `data/live.json` and
displayed on the corresponding event pages. Undocumented song orders are not
inferred; events without a known setlist omit the section.
Events without a poster show a calendar placeholder.
Social previews use the PNG logo rendered from the current SVG artwork.
Each release cover opens `/release?a=...`, with the same release details, its artwork, Spotify
link and a link back to Releases. Individual social previews use the
release's PNG cover. Unknown releases return 404.

On phones, release covers, event posters and videos fill the page width.
Discography entries stack their cover above the details; the event grid uses one column.

Dark/Light mode uses the shared light palette for the page background,
header and sidebars, with the existing saved Settings choice. Palette variables
replace page inversion so raster images and bitmap backgrounds stay unfiltered;
counter-inversion with hue rotation can otherwise change saturated artwork.
Only monochrome external SVG logos are inverted in Light mode.

## Deployment

The standardized GitHub Actions workflow uploads runtime files using lftp
over SFTP after changes are pushed to `main`. It reads `.ftpignore` and
recovers changes since the last successful upload.
Configure `SFTP_HOST`, `SFTP_USERNAME`, `SFTP_PASSWORD`
and optional `SFTP_PORT` (22 by default). Existing `FTP_SERVER`,
`FTP_USERNAME` and `FTP_PASSWORD` secrets are accepted as
compatibility aliases. Verify their SFTP access and destination using the
read-only **check** mode before uploading. Full mode preserves remote-only files.
The workflow defines `SFTP_REMOTE_DIR` as `/home/flamenco/silentlab.net`.
The old destination variable and `SERVER_DIR` secret are not used.
Documentation, development tooling and source design files remain excluded.
Run `node --test .github/tests/deployment.cjs` for deployment tests.
See the shared [deployment procedure](../SITES.md#deployment).
