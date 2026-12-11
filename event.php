<?php
require_once __DIR__ . '/live-data.php';
$events = loadLiveEntries();
usort($events, fn(array $left, array $right): int => strcmp(liveEntrySortKey($left), liveEntrySortKey($right)));

$requestedId = $_GET['a'] ?? '';
$currentIndex = false;
if (is_string($requestedId) && preg_match('/\A[A-Za-z0-9_-]+\z/', $requestedId)) {
  $currentIndex = array_search($requestedId, array_column($events, 'id'), true);
}

$event = $currentIndex === false ? null : $events[$currentIndex];
$pageTitle = $event === null ? 'Silentlab - Event' : 'Silentlab - ' . $event['date'];
$canonicalUrl = $event === null
  ? 'https://silentlab.net/event'
  : 'https://silentlab.net/event?a=' . rawurlencode($event['id']);
$setlist = $event['setlist'] ?? null;
if ($event !== null && $setlist === null) {
  $setlistPath = __DIR__ . '/setlists/' . $event['id'] . '.txt';
  if (is_file($setlistPath)) {
    $setlist = file_get_contents($setlistPath);
    if ($setlist === false) {
      error_log('Unable to read live setlist ' . $setlistPath);
      http_response_code(500);
      exit('Unable to load setlist.');
    }
  }
}
if ($event === null) {
  http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php require __DIR__ . '/head.php'; ?>
</head>

<body>
  <?php require __DIR__ . '/toc.php'; ?>

  <?php if ($event === null): ?>
    <div class="top-line">
      <div class="images"><svg class="icons" aria-hidden="true"><use href="/icons.svg#calendar"></use></svg></div>
      <h1>Event not found</h1>
      <div class="images"><svg class="icons" aria-hidden="true"><use href="/icons.svg#calendar"></use></svg></div>
    </div>
  <?php else: ?>
    <?php
    $previousIndex = ($currentIndex - 1 + count($events)) % count($events);
    $nextIndex = ($currentIndex + 1) % count($events);
    $posterPath = __DIR__ . '/live_posters_small/' . $event['id'] . '.png';
    $posterUrl = is_file($posterPath) ? '/live_posters_small/' . rawurlencode($event['id']) . '.png' : null;
    ?>
    <div class="top-line release-heading">
      <svg class="icons" aria-hidden="true"><use href="/icons.svg#calendar"></use></svg>
      <h1><?php echo htmlspecialchars($event['date'], ENT_QUOTES, 'UTF-8'); ?></h1>
      <a class="release-view" data-view-control href="/events" aria-label="Back to Grid view" title="Back to Grid view"><svg class="icons" aria-hidden="true"><use href="/icons.svg#view_grid"></use></svg></a>
    </div>

    <nav class="release-navigation" aria-label="Event navigation">
      <a href="/event?a=<?php echo rawurlencode($events[$previousIndex]['id']); ?>" aria-label="Previous event" title="Show previous event"><svg class="icons" aria-hidden="true"><use href="/icons.svg#chevron_left"></use></svg></a>
      <a href="/event?a=<?php echo rawurlencode($events[$nextIndex]['id']); ?>" aria-label="Next event" title="Show next event"><svg class="icons" aria-hidden="true"><use href="/icons.svg#chevron_right"></use></svg></a>
    </nav>

    <article class="padded colored">
      <div class="live-detail-photo">
        <?php if ($posterUrl !== null): ?>
          <img src="<?php echo htmlspecialchars($posterUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((trim($event['event']) !== '' ? $event['event'] : 'Silentlab event') . ' poster', ENT_QUOTES, 'UTF-8'); ?>">
        <?php else: ?>
          <span class="event-poster-placeholder" role="img" aria-label="Poster not available"><svg aria-hidden="true"><use href="/icons.svg#calendar"></use></svg></span>
        <?php endif; ?>
      </div>
      <div class="entry-text">
        <?php if (trim($event['event']) !== ''): ?>
          <h2><?php echo htmlspecialchars($event['event'], ENT_QUOTES, 'UTF-8'); ?></h2>
        <?php endif; ?>
        <p><strong>Artist:</strong> <?php echo htmlspecialchars($event['artist'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>Location:</strong> <?php echo htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong><svg class="entry-metadata-icon" aria-hidden="true"><use href="/icons.svg#world"></use></svg> City:</strong> <?php echo htmlspecialchars($event['city'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php if (!empty($event['tracks'])): ?>
          <p><strong>Tracks:</strong> <?php echo htmlspecialchars($event['tracks'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if (!empty($event['facebook']) && filter_var($event['facebook'], FILTER_VALIDATE_URL)): ?>
          <p><a href="<?php echo htmlspecialchars($event['facebook'], ENT_QUOTES, 'UTF-8'); ?>">Facebook event</a></p>
        <?php endif; ?>
      </div>
    </article>

    <?php if ($setlist !== null): ?>
      <section class="padded colored content-frame">
        <h2>Setlist</h2>
        <div class="lyrics-text"><?php echo htmlspecialchars($setlist, ENT_QUOTES, 'UTF-8'); ?></div>
      </section>
    <?php endif; ?>
  <?php endif; ?>

  <?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
