<?php
/* The Project page: one long page, like the original Campus project page.
   1. The header band: name, status, dates, current phase, team pictures, progress, buttons.
   2. A side rail (a row of tabs on small screens) that jumps to each section and marks the one in view (app.js).
   3. Brief and Requirements (two boxes that open on click).
   4. The parts, each in its own file: plan + phases, timeline, tasks, materials, calendar.
   $form / $old / $error belong to an add form that failed: that form opens again with the message. */
$manage  = is_manager($me);
$id      = (int) $project['id'];
$done    = count(array_filter($tasks, fn ($t) => $t['status'] === 'done'));
$percent = $tasks ? (int) round($done / count($tasks) * 100) : 0;
$current = current_phase($phases);
$currentNumber = $current ? array_search($current['id'], array_column($phases, 'id')) + 1 : 0;
$late    = $project['due_on'] && $project['status'] !== 'done' && $project['due_on'] < date('Y-m-d');
$short   = fn (?string $date) => $date ? date('j M', strtotime($date)) : '…';
$met     = count(array_filter(array_column($requirements, 'is_done')));
$formData = ['form' => $form, 'old' => $old, 'error' => $error];   // handed to the part that owns the form

// The sections the rail jumps to: anchor => [label, icon]. Timeline only when there are phases to draw.
$sections = ['overview' => ['Overview', 'info'], 'plan' => ['Plan', 'map']]
    + ($phases ? ['timeline' => ['Timeline', 'gantt']] : [])
    + ['tasks' => ['Tasks', 'checklist'], 'materials' => ['Materials', 'folder'], 'calendar' => ['Calendar', 'calendar']];
?>
<header class="band" id="overview">
  <div>
    <nav class="band-crumb" aria-label="Breadcrumb"><a href="<?= e(url('/projects')) ?>">Projects</a><span aria-hidden="true">/</span><span><?= e($project['name']) ?></span></nav>
    <p class="band-kicker"><?= e(project_statuses()[$project['status']]) ?><?php if ($project['starts_on'] || $project['due_on']): ?> · <?= e($short($project['starts_on']) . ' – ' . $short($project['due_on'])) ?><?php endif; ?></p>
    <h1 class="band-title"><?= e($project['name']) ?></h1>
    <div class="band-meta">
      <?php if ($current): ?>
        <span class="cp-badge cp-badge-accent">Phase <?= e($currentNumber) ?> of <?= e(count($phases)) ?> · <?= e($current['name']) ?></span>
      <?php elseif ($phases): ?>
        <span class="cp-badge"><?= icon('check') ?>All phases done</span>
      <?php endif; ?>
      <?php if ($project['status'] === 'done'): ?>
        <span class="cp-badge"><?= icon('check') ?>Done</span>
      <?php elseif ($late): ?>
        <span class="cp-badge cp-badge-accent"><?= icon('alert') ?>Overdue · <?= e($short($project['due_on'])) ?></span>
      <?php elseif ($project['due_on']): ?>
        <span class="cp-badge"><?= icon('clock') ?>Due <?= e(date('j M Y', strtotime($project['due_on']))) ?></span>
      <?php endif; ?>
      <?php if ($team): ?>
        <span class="cp-avatars" role="img" aria-label="<?= e('Team: ' . implode(', ', array_column($team, 'name'))) ?>">
          <?php foreach ($team as $person): ?><?= avatar($person, 'cp-avatar-sm') ?><?php endforeach; ?>
        </span>
      <?php endif; ?>
    </div>
    <?php if ($manage): ?>
      <div class="band-actions">
        <a class="cp-btn cp-btn-primary" href="#add-task" data-open="add-task"><?= icon('plus') ?>New task</a>
        <a class="cp-btn cp-btn-secondary" href="<?= e(url('/project/edit?id=' . $id)) ?>"><?= icon('pencil') ?>Edit</a>
        <form class="inline" method="post" action="<?= e(url('/project/archive')) ?>"
              <?= $project['archived_at'] ? '' : 'data-confirm="Archive this project? It disappears from Home, and you can restore it later."' ?>>
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= e($id) ?>">
          <input type="hidden" name="archive" value="<?= $project['archived_at'] ? '0' : '1' ?>">
          <button class="cp-btn cp-btn-secondary" type="submit"><?= icon('archive') ?><?= $project['archived_at'] ? 'Restore' : 'Archive' ?></button>
        </form>
        <form class="inline" method="post" action="<?= e(url('/project/delete')) ?>" data-confirm="Delete this project with ALL its tasks, phases and materials? This cannot be undone.">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= e($id) ?>">
          <button class="cp-btn cp-btn-secondary" type="submit"><?= icon('trash') ?>Delete</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
  <div class="band-progress">
    <?php if ($tasks): ?>
      <div class="cp-progress" role="progressbar" aria-label="Tasks done" aria-valuenow="<?= e($percent) ?>"
           aria-valuemin="0" aria-valuemax="100"><span style="width: <?= e($percent) ?>%"></span></div>
      <span><?= e($percent) ?>% · <?= e($done) ?> of <?= e(count($tasks)) ?> tasks done</span>
    <?php else: ?>
      <span>No tasks yet</span>
    <?php endif; ?>
  </div>
</header>

<?php if ($project['archived_at']): ?>
  <p class="alert"><?= icon('archive') ?>This project is archived, so it is hidden from Home and the project cards.</p>
<?php endif; ?>

<nav class="proj-subnav proj-rail" aria-label="On this page" data-subnav>
  <ul class="cp-tabs">
    <?php foreach ($sections as $anchor => [$label, $iconName]): ?>
      <li><a class="cp-tab" href="#<?= e($anchor) ?>"><?= icon($iconName) ?><span><?= e($label) ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</nav>

<div class="proj-about">
  <details class="cp-disclosure">
    <summary>
      <span class="cp-disclosure-icon"><?= icon('bulb') ?></span>
      <span><span class="cp-disclosure-title">Brief</span><span class="cp-disclosure-hint"><?= $project['description'] !== '' ? 'What the project is and why' : 'No description yet' ?></span></span>
      <?= str_replace('cp-icon', 'cp-icon cp-disclosure-chev', icon('down')) ?>
    </summary>
    <div class="cp-disclosure-body">
      <?php if ($project['description'] !== ''): ?>
        <p class="prose"><?= linked($project['description']) ?></p>
      <?php else: ?>
        <p>Nothing written yet.<?php if ($manage): ?> <a href="<?= e(url('/project/edit?id=' . $id)) ?>">Add a description</a>.<?php endif; ?></p>
      <?php endif; ?>
    </div>
  </details>

  <details class="cp-disclosure" id="requirements">
    <summary>
      <span class="cp-disclosure-icon"><?= icon('checklist') ?></span>
      <span><span class="cp-disclosure-title">Project requirements</span><span class="cp-disclosure-hint"><?= $requirements ? e("$met of " . count($requirements) . ' met · what the project is graded on') : 'What the project is graded on' ?></span></span>
      <?= str_replace('cp-icon', 'cp-icon cp-disclosure-chev', icon('down')) ?>
    </summary>
    <div class="cp-disclosure-body">
      <?php if ($requirements): ?>
        <ul class="cp-checklist proj-reqs">
          <?php foreach ($requirements as $requirement): ?>
            <?php $isMet = (bool) $requirement['is_done']; ?>
            <li<?= $isMet ? ' class="is-done"' : '' ?>>
              <?php if ($manage): ?>
                <form class="inline" method="post" action="<?= e(url('/requirement/toggle')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= e($requirement['id']) ?>">
                  <input type="hidden" name="done" value="<?= $isMet ? '0' : '1' ?>">
                  <button class="proj-req-tick" type="submit" aria-label="<?= e(($isMet ? 'Mark not met: ' : 'Mark met: ') . $requirement['text']) ?>"><?= icon($isMet ? 'circle-check' : 'circle') ?></button>
                </form>
              <?php else: ?>
                <?= icon($isMet ? 'circle-check' : 'circle') ?>
              <?php endif; ?>
              <span class="proj-req-text"><span class="cp-sr"><?= $isMet ? 'Met: ' : 'Not yet: ' ?></span><?= e($requirement['text']) ?></span>
              <?php if ($manage): ?>
                <form class="inline" method="post" action="<?= e(url('/requirement/delete')) ?>" data-confirm="Remove this requirement?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= e($requirement['id']) ?>">
                  <button class="proj-req-del" type="submit" aria-label="<?= e('Remove: ' . $requirement['text']) ?>" title="Remove"><?= icon('trash') ?></button>
                </form>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p><?= $manage ? 'Add what the project is graded on, one line each, and tick them off as you go.' : 'No requirements written down yet.' ?></p>
      <?php endif; ?>
      <?php if ($manage): ?>
        <form class="proj-req-add" method="post" action="<?= e(url('/requirement')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="project_id" value="<?= e($id) ?>">
          <input class="cp-input" type="text" name="text" required maxlength="300" placeholder="REST API with documented endpoints" aria-label="New requirement">
          <button class="cp-btn cp-btn-secondary" type="submit"><?= icon('plus') ?>Add</button>
        </form>
      <?php endif; ?>
    </div>
  </details>
</div>

<?= render('project_plan', ['me' => $me, 'project' => $project, 'phases' => $phases, 'tasks' => $tasks, 'current' => $current] + $formData) ?>
<?php if ($phases): ?>
  <?= render('project_timeline', ['project' => $project, 'phases' => $phases]) ?>
<?php endif; ?>
<?= render('project_tasks', ['me' => $me, 'project' => $project, 'team' => $team, 'tasks' => $tasks,
                             'members' => $members, 'phases' => $phases] + $formData) ?>
<?= render('project_materials', ['me' => $me, 'project' => $project, 'materials' => $materials] + $formData) ?>
<?= render('project_calendar', ['project' => $project, 'calendar' => $calendar]) ?>
