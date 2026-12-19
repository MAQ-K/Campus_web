<?php
/* The month calendar: this project's task deadlines (and its own due date) on the days they fall.
   $calendar comes from project_calendar(): month, start and end of the grid (whole weeks), and days.
   The arrows load the page again with ?month=YYYY-MM. A day shows 3 entries, then "+N more". */
['month' => $month, 'start' => $start, 'end' => $end, 'days' => $days] = $calendar;
$id       = (int) $project['id'];
$today    = date('Y-m-d');
$monthUrl = fn (DateTime $m) => url('/project?id=' . $id . '&month=' . $m->format('Y-m') . '#calendar');
?>
<section class="section" id="calendar" aria-labelledby="calendar-h">
  <div class="section-head">
    <div><h2 class="cp-h2" id="calendar-h">Calendar</h2><p>Task deadlines in <?= e($month->format('F')) ?>.</p></div>
  </div>
  <div class="cp-cal">
    <div class="cp-cal-head">
      <h3 class="cp-cal-month"><?= e($month->format('F Y')) ?></h3>
      <div class="cp-cal-nav">
        <a class="cp-btn cp-btn-secondary" href="<?= e($monthUrl((clone $month)->modify('-1 month'))) ?>" aria-label="Previous month"><?= icon('left') ?></a>
        <a class="cp-btn cp-btn-secondary" href="<?= e($monthUrl((clone $month)->modify('+1 month'))) ?>" aria-label="Next month"><?= icon('right') ?></a>
      </div>
    </div>
    <ul class="cp-cal-grid">
      <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dayName): ?>
        <li class="cp-cal-dow" aria-hidden="true"><?= e($dayName) ?></li>
      <?php endforeach; ?>
      <?php for ($day = clone $start; $day < $end; $day->modify('+1 day')): ?>
        <?php
        $key     = $day->format('Y-m-d');
        $entries = $days[$key] ?? [];
        $outside = $day->format('m') !== $month->format('m');
        ?>
        <li class="cp-cal-day<?= $outside ? ' is-out' : '' ?><?= $key === $today ? ' is-today' : '' ?>" aria-label="<?= e($day->format('F j') . ($key === $today ? ', today' : '')) ?>">
          <span class="cp-cal-num"><?= e($day->format('j')) ?></span>
          <?php foreach (array_slice($entries, 0, 3) as $entry): ?>
            <?php
            $isDone = $entry['status'] === 'done';
            $class  = $isDone ? 'cp-event-done' : (strtotime($entry['due_at']) < time() ? 'cp-event-overdue' : 'cp-event-due');
            $href   = $entry['id'] ? url('/task?id=' . $entry['id']) : url('/project?id=' . $id . '#overview');
            ?>
            <a class="cp-event <?= $class ?>" href="<?= e($href) ?>" title="<?= e($entry['title']) ?>"><?= e($entry['title']) ?></a>
          <?php endforeach; ?>
          <?php if (count($entries) > 3): ?>
            <span class="cp-event cal-more">+<?= e(count($entries) - 3) ?> more</span>
          <?php endif; ?>
        </li>
      <?php endfor; ?>
    </ul>
    <div class="cp-cal-legend"><span><i class="is-today"></i>Today</span><span><i></i>Due</span><span><i class="is-overdue"></i>Overdue</span><span>✓ Done</span></div>
  </div>
</section>
