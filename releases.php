<?php
$pageTitle = 'Silentlab - Releases';
$canonicalUrl = 'https://silentlab.net/releases';
$isReleasePage = $isReleasePage ?? false;
$releasesPath = __DIR__ . '/data/releases.json';
$releasesContent = file_get_contents($releasesPath);
if ($releasesContent === false) {
  error_log('Unable to read Silentlab releases from ' . $releasesPath);
  http_response_code(500);
  exit('Unable to load releases.');
}

try {
  $releasesData = json_decode($releasesContent, true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $error) {
  error_log('Unable to decode Silentlab releases: ' . $error->getMessage());
  http_response_code(500);
  exit('Unable to load releases.');
}

if (!is_array($releasesData) || !isset($releasesData['entries']) || !is_array($releasesData['entries'])) {
  error_log('Silentlab releases data has an invalid structure.');
  http_response_code(500);
  exit('Unable to load releases.');
}

foreach ($releasesData['entries'] as $entry) {
  if (!is_array($entry) ||
    !isset($entry['title'], $entry['cover'], $entry['url'], $entry['date'], $entry['format'],
      $entry['duration'], $entry['catalogue'], $entry['label'], $entry['tracks'], $entry['type']) ||
    !is_string($entry['title']) || !is_string($entry['cover']) || !is_string($entry['url']) ||
    !preg_match('~^/photos_disco/[a-z0-9_]+\.png$~', $entry['cover']) ||
    !filter_var($entry['url'], FILTER_VALIDATE_URL) || parse_url($entry['url'], PHP_URL_SCHEME) !== 'https' ||
    !is_string($entry['date']) || !preg_match('~^\d{4}-\d{2}-\d{2}$~D', $entry['date']) ||
    !is_string($entry['format']) || !is_string($entry['duration']) ||
    !is_string($entry['catalogue']) || !is_string($entry['label']) ||
    !in_array($entry['type'], ['physical', 'digital'], true) ||
    !is_array($entry['tracks']) || !array_is_list($entry['tracks']) || !$entry['tracks'] ||
    array_filter($entry['tracks'], static fn ($track) =>
      !is_array($track) || !isset($track['title'], $track['duration']) ||
      !is_string($track['title']) || trim($track['title']) === '' ||
      !is_string($track['duration']) || !preg_match('~^\d+:[0-5]\d$~D', $track['duration']))) {
    error_log('Silentlab releases data contains an invalid entry.');
    http_response_code(500);
    exit('Unable to load releases.');
  }
}

// Sort the discography by the original release date, newest first.
$releases = $releasesData['entries'];
usort($releases, static fn ($a, $b) => strcmp($b['date'], $a['date']));

function escapeRelease(string $value): string {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function renderReleaseMetadata(array $entry): void {
  $year = substr($entry['date'], 0, 4);
  $fields = [
    ['Catalogue number', 'hash', $entry['catalogue']],
    ['Format', 'tag', $entry['format']],
    ['Tracks', 'hash', (string) count($entry['tracks'])],
    ['Release year', 'calendar', $year],
    ['Duration', 'clock', $entry['duration']],
    ['Label', 'label', $entry['label']],
  ];
  ?>
  <dl class="release-metadata">
    <?php foreach ($fields as [$label, $icon, $value]): ?>
      <div><dt><svg class="entry-metadata-icon" aria-hidden="true"><use href="/icons.svg#<?php echo $icon; ?>"></use></svg><?php echo escapeRelease($label); ?></dt><dd><?php echo escapeRelease($value); ?></dd></div>
    <?php endforeach; ?>
  </dl>
  <?php
}

function renderReleaseSpotify(array $entry): void {
  ?>
  <p><a href="<?php echo escapeRelease($entry['url']); ?>" aria-label="Listen on Spotify"><svg class="entry-metadata-icon" aria-hidden="true"><use href="/icons.svg#spotify"></use></svg>Spotify <svg class="external-link-icon" aria-hidden="true" focusable="false"><use href="/icons.svg#external"></use></svg></a></p>
  <?php
}

function releaseUrl(array $entry): string {
  return '/release?a=' . rawurlencode(pathinfo($entry['cover'], PATHINFO_FILENAME));
}

$views = ['grid' => 'Grid', 'list' => 'List', 'table' => 'Table'];
$view = $_GET['view'] ?? 'grid';
$types = ['physical' => 'Physical', 'digital' => 'Digital', 'all' => 'All'];
$type = $_GET['type'] ?? 'all';
if (!is_string($view) || !isset($views[$view])) {
  http_response_code(400);
  exit('Invalid releases view.');
}
if (!is_string($type) || !isset($types[$type])) {
  http_response_code(400);
  $type = 'all';
}
function releaseOverviewUrl(string $view, string $type): string
{
  $query = [];
  if ($view !== 'grid') $query['view'] = $view;
  if ($type !== 'all') $query['type'] = $type;
  return '/releases' . ($query ? '?' . http_build_query($query) : '');
}
$viewOrder = array_keys($views);
$nextView = $isReleasePage ? 'grid' : $viewOrder[(array_search($view, $viewOrder, true) + 1) % count($viewOrder)];
$viewIcon = $isReleasePage ? 'grid' : $view;
$viewLabel = $isReleasePage ? 'Back to Grid view' : 'View: ' . $views[$view] . '. Switch to ' . $views[$nextView];
$visibleEntries = array_values(array_filter($releases, static fn ($entry) => $type === 'all' || $entry['type'] === $type));
$releaseCount = count($visibleEntries);
$release = null;
if ($isReleasePage) {
  $requestedId = $_GET['a'] ?? '';
  foreach ($releases as $index => $entry) {
    if (is_string($requestedId) && pathinfo($entry['cover'], PATHINFO_FILENAME) === $requestedId) {
      $release = $entry;
      $count = count($releases);
      $previous = $releases[($index - 1 + $count) % $count];
      $next = $releases[($index + 1) % $count];
      break;
    }
  }
  if ($release === null) {
    http_response_code(404);
    $pageTitle = 'Silentlab - Release not found';
    $canonicalUrl = 'https://silentlab.net/release';
  } else {
    $pageTitle = 'Silentlab - ' . $release['title'];
    $canonicalUrl = 'https://silentlab.net' . releaseUrl($release);
    $ogImage = 'https://silentlab.net' . $release['cover'];
    $pageDescription = $release['title'] . ' by Silentlab. Tracklist, release details and streaming.';
  }
} else {
  $canonicalUrl = 'https://silentlab.net' . releaseOverviewUrl($view, $type);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php require __DIR__ . '/head.php'; ?>
  <?php if (!$isReleasePage && $view === 'table'): ?><script src="/sort_table.js?v=<?php echo filemtime(__DIR__ . '/sort_table.js'); ?>" defer></script><?php endif; ?>
</head>
<body>
  <?php require __DIR__ . '/toc.php'; ?>

  <div class="top-line release-heading">
    <svg class="icons" aria-hidden="true"><use href="/icons.svg#lp"></use></svg>
    <h1><?php echo escapeRelease($isReleasePage ? ($release['title'] ?? 'Release not found') : 'Releases'); ?></h1>
    <a class="release-view" data-view-control href="<?php echo escapeRelease(releaseOverviewUrl($nextView, $type)); ?>" aria-label="<?php echo escapeRelease($viewLabel); ?>" title="<?php echo escapeRelease($viewLabel); ?>"><svg class="icons" aria-hidden="true"><use href="/icons.svg#view_<?php echo $viewIcon; ?>"></use></svg></a>
  </div>

  <main>
  <?php if ($isReleasePage): ?>
    <?php if ($release !== null): ?>
      <nav class="release-navigation" aria-label="Release navigation">
        <a href="<?php echo releaseUrl($previous); ?>" aria-label="Previous release" title="Show previous release"><svg class="icons" aria-hidden="true"><use href="/icons.svg#chevron_left"></use></svg></a>
        <a href="<?php echo releaseUrl($next); ?>" aria-label="Next release" title="Show next release"><svg class="icons" aria-hidden="true"><use href="/icons.svg#chevron_right"></use></svg></a>
      </nav>
      <article class="release-page colored">
        <div class="release-copy">
          <h2>Silentlab</h2>
          <p><?php echo escapeRelease($release['title']); ?></p>
        </div>
        <img class="release-full-cover" src="<?php echo escapeRelease($release['cover']); ?>" alt="<?php echo escapeRelease($release['title']); ?>" width="1018" height="1018">
        <?php renderReleaseMetadata($release); ?>
        <?php renderReleaseSpotify($release); ?>
        <section class="release-tracklist" aria-labelledby="tracklist-heading">
          <h2 id="tracklist-heading">Tracklist</h2>
          <ol>
            <?php foreach ($release['tracks'] as $track): ?>
              <li><?php echo escapeRelease($track['title']); ?> <?php echo escapeRelease($track['duration']); ?></li>
            <?php endforeach; ?>
          </ol>
        </section>
      </article>
    <?php else: ?>
      <section class="standard colored content-frame"><p>Release not found.</p><p><a href="/releases">Show releases</a></p></section>
    <?php endif; ?>
  <?php else: ?>
    <form class="release-filter padded colored" action="/releases" method="get" aria-label="Release type">
      <?php if ($view !== 'grid'): ?><input type="hidden" name="view" value="<?php echo $view; ?>"><?php endif; ?>
      <?php foreach ($types as $value => $label): ?>
        <label><input type="radio" name="type" value="<?php echo $value; ?>"<?php if ($type === $value) echo ' checked'; ?>> <?php echo $label; ?></label>
      <?php endforeach; ?>
      <noscript><button type="submit">Show releases</button></noscript>
    </form>
    <p class="release-count content-frame"><?php echo $releaseCount . ($releaseCount === 1 ? ' release' : ' releases'); ?></p>
    <?php if ($view === 'table'): ?>
      <?php require __DIR__ . '/releases-table.php'; ?>
    <?php else: ?>
    <div class="release-grid<?php if ($view === 'list') echo ' release-list'; ?>">
      <?php foreach ($visibleEntries as $entry): ?>
        <article class="release-card colored">
          <a class="release-cover" href="<?php echo releaseUrl($entry); ?>">
            <img src="<?php echo escapeRelease($entry['cover']); ?>" alt="<?php echo escapeRelease($entry['title']); ?>" width="1018" height="1018" loading="lazy">
          </a>
          <div class="release-copy">
            <h2><a href="<?php echo releaseUrl($entry); ?>"><?php echo escapeRelease($entry['title']); ?></a></h2>
            <p>Silentlab</p>
            <?php renderReleaseSpotify($entry); ?>
            <?php if ($view === 'list') renderReleaseMetadata($entry); ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($releaseCount === 0): ?><p class="padded content-frame">No releases found.</p><?php endif; ?>
  <?php endif; ?>
  </main>

  <?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
