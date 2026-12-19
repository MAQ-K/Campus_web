<?php
/* Project cards (design-system Card), used by Home and the Projects page. Needs $projects (from project_list()).
   The coloured top shows the project's number and ONE badge: done, overdue tasks, late, or the due date. */
$today = date('Y-m-d');
?>
<div class="home-grid">
  <?php foreach (array_values($projects) as $number => $project): ?>
    <?php
    $percent = $project['tasks'] ? (int) round($project['done'] / $project['tasks'] * 100) : 0;
    $late    = $project['status'] !== 'done' && $project['due_on'] && $project['due_on'] < $today;
    ?>
    <a class="cp-card" href="<?= e(url('/project?id=' . $project['id'])) ?>">
      <div class="cp-card-media">
        <span class="cp-card-code"><?= e(sprintf('%02d', $number + 1)) ?></span>
        <?php if ($project['status'] === 'done'): ?>
          <span class="cp-badge cp-badge-outline"><?= icon('check') ?>Done</span>
        <?php elseif ($project['late'] > 0): ?>
          <span class="cp-badge cp-badge-accent"><?= icon('alert') ?><?= e($project['late']) ?> overdue</span>
        <?php elseif ($late): ?>
          <span class="cp-badge cp-badge-accent"><?= icon('alert') ?>Late · <?= e(date('j M', strtotime($project['due_on']))) ?></span>
        <?php elseif ($project['due_on']): ?>
          <span class="cp-badge"><?= icon('clock') ?>Due <?= e(date('j M', strtotime($project['due_on']))) ?></span>
        <?php endif; ?>
      </div>
      <div class="cp-card-body">
        <h3 class="cp-card-title"><?= e($project['name']) ?></h3>
        <div class="cp-card-meta"><span><?= e(project_statuses()[$project['status']]) ?></span></div>
        <?php if ($project['tasks']): ?>
          <div class="cp-progress" role="progressbar" aria-label="Tasks done" aria-valuenow="<?= e($percent) ?>"
               aria-valuemin="0" aria-valuemax="100"><span style="width: <?= e($percent) ?>%"></span></div>
        <?php endif; ?>
        <div class="cp-card-meta">
          <span><?= icon('check') ?><?= $project['tasks'] ? e($project['done'] . ' of ' . $project['tasks'] . ' tasks done') : 'No tasks yet' ?></span>
        </div>
      </div>
    </a>
  <?php endforeach; ?>
</div>
