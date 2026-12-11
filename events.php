<?php
$pageTitle = 'Silentlab - Events';
$view = $_GET['view'] ?? 'grid';
$views = ['grid' => 'Grid', 'details' => 'Details', 'table' => 'Table'];
if (!is_string($view) || !isset($views[$view])) {
  error_log('Invalid events archive view.');
  http_response_code(400);
  exit('Invalid events view.');
}
require_once __DIR__ . '/live-data.php';
$events = loadLiveEntries();
usort($events, fn(array $left, array $right): int => strcmp(liveEntrySortKey($right), liveEntrySortKey($left)));
$periods = ['all' => 'All', 'upcoming' => 'Upcoming', 'previous' => 'Previous'];
$period = $_GET['period'] ?? 'all';
if (!is_string($period) || !isset($periods[$period])) $period = 'all';
$today = (new DateTimeImmutable('today', new DateTimeZone('Europe/Oslo')))->format('Ymd');
$groups = ['upcoming' => [], 'previous' => []];
foreach ($events as $entry) {
  $date = substr(liveEntrySortKey($entry), 0, 8);
  $groups[$date >= $today ? 'upcoming' : 'previous'][] = $entry;
}
$groups['upcoming'] = array_reverse($groups['upcoming']);
$visibleEvents = $period === 'all' ? array_merge($groups['upcoming'], $groups['previous']) : $groups[$period];

function eventsArchiveUrl(string $view, string $period): string
{
  $query = [];
  if ($view !== 'grid') $query['view'] = $view;
  if ($period !== 'all') $query['period'] = $period;
  return '/events' . ($query ? '?' . http_build_query($query) : '');
}

$canonicalUrl = 'https://silentlab.net' . eventsArchiveUrl($view, $period);
$viewOrder = array_keys($views);
$nextView = $viewOrder[(array_search($view, $viewOrder, true) + 1) % count($viewOrder)];
$eventCount = count($visibleEvents);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php require __DIR__ . '/head.php'; ?>
  <?php if ($view === 'table'): ?><script src="/sort_table.js?v=<?php echo filemtime(__DIR__ . '/sort_table.js'); ?>" defer></script><?php endif; ?>
</head>

<body>
  <?php require __DIR__ . '/toc.php'; ?>
  <?php require __DIR__ . '/live_toc.php'; ?>

  <main>
  <form class="release-filter padded colored" action="/events" method="get" aria-label="Event period">
    <?php if ($view !== 'grid'): ?><input type="hidden" name="view" value="<?php echo $view; ?>"><?php endif; ?>
    <?php foreach ($periods as $option => $label): ?>
      <label><input type="radio" name="period" value="<?php echo $option; ?>"<?php if ($period === $option) echo ' checked'; ?>> <?php echo $label; ?></label>
    <?php endforeach; ?>
    <noscript><button type="submit">Show events</button></noscript>
  </form>
  <p class="release-count content-frame"><?php echo $eventCount . ($eventCount === 1 ? ' event' : ' events'); ?></p>
  <?php if ($view === 'table'): ?>
    <?php require __DIR__ . '/events-table.php'; ?>
  <?php else: ?>
  <div class="<?php echo $view === 'grid' ? 'live-grid' : 'live-details'; ?>">
    <?php foreach ($visibleEvents as $event): ?>
      <?php
      $posterPath = __DIR__ . '/live_posters_small/' . $event['id'] . '.png';
      $posterUrl = is_file($posterPath) ? '/live_posters_small/' . rawurlencode($event['id']) . '.png' : null;
      $eventName = trim($event['event']) !== '' ? $event['event'] : $event['artist'];
      ?>
      <article class="<?php echo $view === 'grid' ? 'live-card' : 'section-entry padded colored'; ?>">
        <a href="/event?a=<?php echo rawurlencode($event['id']); ?>">
          <?php if ($posterUrl !== null): ?>
            <img class="<?php echo $view === 'details' ? 'entry-cover entry-event-photo' : ''; ?>" src="<?php echo htmlspecialchars($posterUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($eventName . ' live poster', ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
          <?php else: ?>
            <span class="event-poster-placeholder" role="img" aria-label="Poster not available"><svg aria-hidden="true"><use href="/icons.svg#calendar"></use></svg></span>
          <?php endif; ?>
        </a>
        <div class="entry-text">
        <h2><a href="/event?a=<?php echo rawurlencode($event['id']); ?>"><?php echo htmlspecialchars($event['date'], ENT_QUOTES, 'UTF-8'); ?></a></h2>
        <?php if (trim($event['event']) !== ''): ?>
          <div><?php echo htmlspecialchars($event['event'], ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <div><?php echo htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8'); ?></div>
        <div><svg class="entry-metadata-icon" aria-hidden="true"><use href="/icons.svg#world"></use></svg> <?php echo htmlspecialchars($event['city'], ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php endif; ?>
  </main>

  <?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
