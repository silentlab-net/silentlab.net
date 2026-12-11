<nav class="top-line release-heading" aria-label="Events views">
  <svg class="icons" aria-hidden="true"><use href="/icons.svg#calendar"></use></svg>
  <h1>Events</h1>
  <a class="release-view" data-view-control href="<?php echo htmlspecialchars(eventsArchiveUrl($nextView, $period), ENT_QUOTES, 'UTF-8'); ?>" aria-label="View: <?php echo $views[$view]; ?>. Switch to <?php echo $views[$nextView]; ?>" title="View: <?php echo $views[$view]; ?>. Switch to <?php echo $views[$nextView]; ?>"><svg class="icons" aria-hidden="true"><use href="/icons.svg#view_<?php echo $view; ?>"></use></svg></a>
</nav>
