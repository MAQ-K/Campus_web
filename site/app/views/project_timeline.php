<?php
/* The timeline: one bar per phase between its start and end dates, a red line for today, and the project's
   due date. No chart library: each bar is a <span> placed with left: and width: in percent of the whole span.
   Example: a 100-day project, a phase from day 25 to day 49 -> left: 25%, width: 25%. */
$day       = 86400;                              // seconds in a day
$dated     = [];
$undated   = [];
foreach ($phases as $phase) {
    if ($phase['starts_on'] || $phase['ends_on']) {
        // Only one date given? Then the bar is that one day.
        $dated[] = $phase + ['from' => strtotime($phase['starts_on'] ?: $phase['ends_on']),
                            'to'   => strtotime($phase['ends_on'] ?: $phase['starts_on'])];
    } else {
        $undated[] = $phase['name'];
    }
}
?>
<section class="section" id="timeline" aria-labelledby="timeline-h">
  <div class="section-head">
    <div><h2 class="cp-h2" id="timeline-h">Timeline</h2><p>Each phase between its dates.</p></div>
  </div>
  <?php if (!$dated): ?>
    <div class="empty"><p>No dates yet. Give the phases start and end dates, and they show here as a timeline.</p></div>
  <?php else: ?>
    <?php
    // The chart runs from the earliest date to the latest (the project's own start and due dates count too).
    $min   = min(array_merge(array_column($dated, 'from'), $project['starts_on'] ? [strtotime($project['starts_on'])] : []));
    $max   = max(array_merge(array_column($dated, 'to'), $project['due_on'] ? [strtotime($project['due_on'])] : []));
    $span  = ($max - $min) / $day + 1;            // how many days are shown, both ends included
    $place = fn (int $time) => round(($time - $min) / $day / $span * 100, 2);   // a date -> % from the left
    $today = strtotime('today');
    $showToday = $today >= $min && $today <= $max;
    $months = [];                                 // the first day of each month inside the span, for the scale
    for ($m = strtotime(date('Y-m-01', $min)); $m <= $max; $m = strtotime('+1 month', $m)) {
        if ($m >= $min) {
            $months[] = $m;
        }
    }
    ?>
    <div class="timeline">
      <div class="tl-row tl-scale" aria-hidden="true">
        <span class="tl-name"><?= e(date('j M', $min) . ' – ' . date('j M Y', $max)) ?></span>
        <span class="tl-track">
          <?php foreach ($months as $m): ?><span class="tl-tick" style="left: <?= e($place($m)) ?>%"><?= e(date('M', $m)) ?></span><?php endforeach; ?>
        </span>
      </div>
      <?php foreach ($dated as $phase): ?>
        <div class="tl-row">
          <span class="tl-name"><?= e($phase['name']) ?><small><?= e(date('j M', $phase['from']) . ' – ' . date('j M', $phase['to'])) ?></small></span>
          <span class="tl-track">
            <span class="tl-bar tl-<?= e($phase['status']) ?>" title="<?= e($phase['name'] . ': ' . phase_statuses()[$phase['status']]) ?>"
                  style="left: <?= e($place($phase['from'])) ?>%; width: <?= e(max(1, round((($phase['to'] - $phase['from']) / $day + 1) / $span * 100, 2))) ?>%"><span class="cp-sr"><?= e(phase_statuses()[$phase['status']]) ?></span></span>
            <?php if ($showToday): ?><span class="tl-today" style="left: <?= e($place($today)) ?>%"></span><?php endif; ?>
          </span>
        </div>
      <?php endforeach; ?>
      <?php if ($showToday || $project['due_on']): ?>
        <div class="tl-row tl-legend" aria-hidden="true">
          <span class="tl-name"></span>
          <span class="tl-track">
            <?php if ($showToday): ?><span class="tl-mark" style="left: <?= e($place($today)) ?>%">Today</span><?php endif; ?>
            <?php if ($project['due_on']): ?><span class="tl-mark" style="left: <?= e($place(strtotime($project['due_on']))) ?>%">Due</span><?php endif; ?>
          </span>
        </div>
      <?php endif; ?>
    </div>
    <p class="muted small tl-keys">
      <span><i class="tl-key tl-not_started"></i>Not started</span>
      <span><i class="tl-key tl-in_progress"></i>In progress</span>
      <span><i class="tl-key tl-done"></i>Done</span>
    </p>
  <?php endif; ?>
  <?php if ($undated): ?>
    <p class="muted small">No dates yet: <?= e(implode(', ', $undated)) ?>.</p>
  <?php endif; ?>
</section>
