<?php
$releaseColumns = [
  'cover' => ['Cover', ''],
  'title' => ['Release', 'text'],
  'catalogue' => ['Catalogue number', 'text'],
  'format' => ['Format', 'text'],
  'tracks' => ['Tracks', 'number'],
  'date' => ['Release date', 'date-dmy'],
  'duration' => ['Duration', 'number'],
  'label' => ['Label', 'text'],
  'spotify' => ['Spotify', ''],
];
?>
<div class="table-scroll release-table-scroll" role="region" aria-label="Releases table" tabindex="0">
  <table class="release-table sortable resizable-columns" id="releases-table">
    <thead>
      <tr>
        <?php foreach ($releaseColumns as $key => [$label, $sortType]): ?>
          <th scope="col" data-column-key="<?php echo $key; ?>"<?php if ($key === 'cover'): ?> data-table-photo-column<?php endif; ?><?php if ($sortType === ''): ?> class="sorttable_nosort release-icon-column" title="<?php echo $label; ?>" aria-label="<?php echo $label; ?>"<?php else: ?> data-sort-type="<?php echo $sortType; ?>"<?php endif; ?><?php if ($key === 'date'): ?> data-sort-default="desc"<?php endif; ?>><?php if ($sortType !== ''): ?><button type="button"><?php echo $label; ?></button><?php endif; ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($visibleEntries as $entry): ?>
        <?php
        [$year, $month, $day] = explode('-', $entry['date']);
        [$minutes, $seconds] = explode(':', $entry['duration']);
        $trackCount = count($entry['tracks']);
        ?>
        <tr>
          <td class="release-icon-column" data-table-photo><a href="<?php echo releaseUrl($entry); ?>"><img src="<?php echo escapeRelease($entry['cover']); ?>" alt="<?php echo escapeRelease($entry['title'] . ' cover'); ?>" width="16" height="16" loading="lazy"></a></td>
          <td><a href="<?php echo releaseUrl($entry); ?>" title="<?php echo escapeRelease($entry['title']); ?>"><?php echo escapeRelease($entry['title']); ?></a></td>
          <td><?php echo escapeRelease($entry['catalogue']); ?></td>
          <td><?php echo escapeRelease($entry['format']); ?></td>
          <td><?php echo $trackCount; ?></td>
          <td><time datetime="<?php echo escapeRelease($entry['date']); ?>"><?php echo escapeRelease("$day-$month-$year"); ?></time></td>
          <td data-sort-value="<?php echo ((int) $minutes * 60) + (int) $seconds; ?>"><?php echo escapeRelease($entry['duration']); ?></td>
          <td><?php echo escapeRelease($entry['label']); ?></td>
          <td class="release-icon-column"><a href="<?php echo escapeRelease($entry['url']); ?>" aria-label="Listen on Spotify" title="Listen on Spotify"><svg class="entry-metadata-icon" aria-hidden="true"><use href="/icons.svg#spotify"></use></svg></a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
