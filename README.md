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

Releases cycles through Grid (default), List and Table with one View control. List and Table use `?view=list` and `?view=table`.
Table uses 16px visuals and supports sortable, resizable columns. Physical,
Digital and All filters persist when switching views. Release records in `data/releases.json` include
cover artwork, label details, tracklists and official listening links.
Individual releases keep their `/release?a=...` URLs and have Previous/Next
arrows, metadata, a numbered tracklist and Spotify. Individual social previews
use the release's PNG cover. Unknown releases return 404.

Public section URLs are `/releases`, `/events`, `/videos` and `/lyrics`.
Events cycles Grid (default), List and Table through one View control. The
period filter is kept when switching views. Table uses 16px visuals and sortable,
resizable columns. Individual events have Previous/Next arrows and a route back
to Grid.
Legacy PHP section URLs redirect to clean URLs, preserving queries.
Individual event links use `/event?a=...`; old `/live.php` links redirect.
Known event setlists are stored in `data/live.json`; undocumented setlists
are omitted. Events without posters show a calendar placeholder. On phones,
release and event covers fill their available width. The front page retains
the label and Merch sections; social links are in the footer.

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
