<?php
$eventColumns = [
  'poster' => ['Poster', ''],
  'date' => ['Date', 'date-dmy'],
  'event' => ['Event', 'text'],
  'location' => ['Location', 'text'],
  'city' => ['City', 'text'],
];
$escapeEvent = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<div class="table-scroll release-table-scroll" role="region" aria-label="Events table" tabindex="0">
  <table class="events-table resizable-columns sortable" id="events-table">
    <thead><tr>
      <?php foreach ($eventColumns as $key => [$label, $sortType]): ?>
        <th scope="col" data-column-key="<?php echo $key; ?>"<?php if ($key === 'poster'): ?> data-table-photo-column<?php endif; ?><?php if ($sortType === ''): ?> class="sorttable_nosort release-icon-column" title="<?php echo $label; ?>" aria-label="<?php echo $label; ?>"<?php else: ?> data-sort-type="<?php echo $sortType; ?>"<?php endif; ?><?php if ($key === 'date'): ?> data-sort-default="desc"<?php endif; ?>><?php if ($sortType !== ''): ?><button type="button"><?php echo $label; ?></button><?php endif; ?></th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody>
      <?php foreach ($visibleEvents as $event): ?>
        <?php
        $url = '/event?a=' . rawurlencode($event['id']);
        $poster = is_file(__DIR__ . '/live_posters_small/' . $event['id'] . '.png') ? '/live_posters_small/' . rawurlencode($event['id']) . '.png' : null;
        [$day, $month, $eventYear] = explode('-', $event['date']);
        $name = trim($event['event']) !== '' ? $event['event'] : $event['artist'];
        ?>
        <tr>
          <td class="release-icon-column" data-table-photo><a href="<?php echo $url; ?>" aria-label="<?php echo $escapeEvent($name . ', ' . $event['date']); ?>">
            <?php if ($poster !== null): ?>
              <img src="<?php echo $escapeEvent($poster); ?>" width="16" height="16" alt="" loading="lazy">
            <?php else: ?>
              <svg class="entry-metadata-icon" aria-hidden="true"><use href="/icons.svg#calendar"></use></svg>
            <?php endif; ?>
          </a></td>
          <td><a href="<?php echo $url; ?>"><time datetime="<?php echo $escapeEvent("$eventYear-$month-$day"); ?>"><?php echo $escapeEvent($event['date']); ?></time></a></td>
          <td><a href="<?php echo $url; ?>" title="<?php echo $escapeEvent($name); ?>"><?php echo $escapeEvent($name); ?></a></td>
          <td><?php echo $escapeEvent($event['location']); ?></td>
          <td><?php echo $escapeEvent($event['city']); ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
