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
      $entry['duration'], $entry['catalogue'], $entry['label'], $entry['tracks']) ||
    !is_string($entry['title']) || !is_string($entry['cover']) || !is_string($entry['url']) ||
    !preg_match('~^/photos_disco/[a-z0-9_]+\.png$~', $entry['cover']) ||
    !filter_var($entry['url'], FILTER_VALIDATE_URL) || parse_url($entry['url'], PHP_URL_SCHEME) !== 'https' ||
    !is_string($entry['date']) || !preg_match('~^\d{4}-\d{2}-\d{2}$~D', $entry['date']) ||
    !is_string($entry['format']) || !is_string($entry['duration']) ||
    !is_string($entry['catalogue']) || !is_string($entry['label']) ||
    !is_array($entry['tracks']) || !$entry['tracks'] ||
    array_filter($entry['tracks'], static fn ($track) => !is_string($track) || trim($track) === '')) {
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

function renderReleaseCredits(array $entry): void {
  [$year, $month, $day] = explode('-', $entry['date']);
  ?>
  <p class="release-facts"><time datetime="<?php echo escapeRelease($entry['date']); ?>"><?php echo "$day-$month-$year"; ?></time> · <?php echo escapeRelease($entry['format']); ?> · <?php echo escapeRelease($entry['duration']); ?></p>
  <ol class="release-tracks" aria-label="Tracklist">
    <?php foreach ($entry['tracks'] as $track): ?>
      <li><?php echo escapeRelease($track); ?></li>
    <?php endforeach; ?>
  </ol>
  <p class="release-label">Label: <a href="https://fuzzpop.no"><?php echo escapeRelease($entry['label']); ?></a> · <?php echo escapeRelease($entry['catalogue']); ?></p>
  <p class="release-listen"><a href="<?php echo escapeRelease($entry['url']); ?>">Listen on Spotify</a></p>
  <?php
}

$release = null;
if ($isReleasePage) {
  $requestedId = $_GET['a'] ?? '';
  foreach ($releases as $entry) {
    if (is_string($requestedId) && pathinfo($entry['cover'], PATHINFO_FILENAME) === $requestedId) {
      $release = $entry;
      break;
    }
  }
  if ($release === null) {
    http_response_code(404);
    $pageTitle = 'Silentlab - Release not found';
    $canonicalUrl = 'https://silentlab.net/release';
  } else {
    $pageTitle = 'Silentlab - ' . $release['title'];
    $canonicalUrl = 'https://silentlab.net/release?a=' . rawurlencode($requestedId);
    $ogImage = 'https://silentlab.net' . $release['cover'];
    $pageDescription = $release['title'] . ' by Silentlab. Tracklist, release details and streaming.';
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php require __DIR__ . '/head.php'; ?>
</head>

<body>
  <?php require __DIR__ . '/toc.php'; ?>

  <div class="top-line">
    <div class="images"><svg class="icons" aria-hidden="true"><use href="/icons.svg#lp"></use></svg></div>
    <h1><?php echo htmlspecialchars($isReleasePage ? ($release['title'] ?? 'Release not found') : 'Releases', ENT_QUOTES, 'UTF-8'); ?></h1>
    <div class="images"><svg class="icons" aria-hidden="true"><use href="/icons.svg#lp"></use></svg></div>
  </div>

  <?php if ($isReleasePage): ?>
    <article class="release-detail padded colored">
      <?php if ($release !== null): ?>
        <a class="release-cover-link" href="<?php echo htmlspecialchars($release['url'], ENT_QUOTES, 'UTF-8'); ?>" title="Spotify">
          <img src="<?php echo htmlspecialchars($release['cover'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($release['title'], ENT_QUOTES, 'UTF-8'); ?>">
        </a>
        <div class="release-copy release-detail-copy"><?php renderReleaseCredits($release); ?></div>
      <?php endif; ?>
      <p><a href="/releases">All releases</a></p>
    </article>
  <?php else: ?>
    <main class="discography">
      <?php foreach ($releases as $entry): ?>
        <?php $releaseUrl = '/release?a=' . rawurlencode(pathinfo($entry['cover'], PATHINFO_FILENAME)); ?>
        <article class="discography-entry">
          <a class="discography-art" href="<?php echo $releaseUrl; ?>">
            <img src="<?php echo escapeRelease($entry['cover']); ?>" alt="<?php echo escapeRelease($entry['title'] . ' cover'); ?>" width="1018" height="1018" loading="lazy">
          </a>
          <div class="release-copy">
            <h2><a href="<?php echo $releaseUrl; ?>"><?php echo escapeRelease($entry['title']); ?></a></h2>
            <?php renderReleaseCredits($entry); ?>
          </div>
        </article>
      <?php endforeach; ?>
    </main>
  <?php endif; ?>

  <?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
