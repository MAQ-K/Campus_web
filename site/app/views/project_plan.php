<?php
/* Plan and phases. The plan is a row of steps joined by arrows (one per phase): done steps are marked,
   the current one is dark. Under it, one card per phase with its goal, dates, progress and tasks.
   Managers move a phase up or down, edit it, delete it (its tasks stay), and add new ones. */
$manage  = is_manager($me);
$id      = (int) $project['id'];
$dates   = fn (?string $from, ?string $to) => $from || $to
    ? ($from ? date('j M', strtotime($from)) : '…') . ' – ' . ($to ? date('j M', strtotime($to)) : '…') : '';
$byPhase = [];
foreach ($tasks as $task) {
    $byPhase[(int) $task['phase_id']][] = $task;
}
?>
<section class="section" id="plan" aria-labelledby="plan-h">
  <div class="section-head">
    <div><h2 class="cp-h2" id="plan-h">Project plan</h2><p>The route from start to the final demo, one step per phase.</p></div>
  </div>

  <?php if ($phases): ?>
    <div class="cp-plan">
      <div class="cp-plan-canvas">
        <?php foreach ($phases as $number => $phase): ?>
          <?php $state = $phase['status'] === 'done' ? 'Done' : ($current && $phase['id'] === $current['id'] ? 'Now' : 'Next'); ?>
          <div class="cp-node<?= $state === 'Done' ? ' is-done' : ($state === 'Now' ? ' is-current' : '') ?>">
            <span class="cp-node-step">Step <?= e($number + 1) ?> · <?= e($state) ?></span>
            <span class="cp-node-title"><?= e($phase['name']) ?></span>
            <span class="cp-node-sub"><?= e($dates($phase['starts_on'], $phase['ends_on'])
                ?: ($phase['task_total'] ? $phase['task_done'] . ' of ' . $phase['task_total'] . ' tasks' : 'No dates yet')) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="proj-phases" id="phases">
      <?php foreach ($phases as $number => $phase): ?>
        <?php
        $phaseTasks = $byPhase[(int) $phase['id']] ?? [];
        $phasePct   = $phase['task_total'] ? (int) round($phase['task_done'] / $phase['task_total'] * 100) : 0;
        $isCurrent  = $current && $phase['id'] === $current['id'];
        ?>
        <article class="cp-phase<?= $phase['status'] === 'done' ? ' is-done' : ($isCurrent ? ' is-current' : '') ?>" id="phase-<?= e($phase['id']) ?>">
          <div class="cp-phase-top">
            <span class="cp-phase-num">Phase <?= e($number + 1) ?></span>
            <?php if ($phase['status'] === 'done'): ?>
              <span class="cp-badge cp-badge-outline"><?= icon('check') ?>Done</span>
            <?php else: ?>
              <span class="cp-badge<?= $phase['status'] === 'in_progress' ? ' cp-badge-accent' : '' ?>"><?= e(phase_statuses()[$phase['status']]) ?></span>
            <?php endif; ?>
          </div>
          <h3 class="cp-phase-name"><?= e($phase['name']) ?></h3>
          <?php if ($phase['starts_on'] || $phase['ends_on']): ?><span class="cp-phase-dates"><?= e($dates($phase['starts_on'], $phase['ends_on'])) ?></span><?php endif; ?>
          <?php if ($phase['goal'] !== ''): ?><p class="proj-phase-goal"><?= linked($phase['goal']) ?></p><?php endif; ?>
          <?php if ($phase['task_total']): ?>
            <div class="cp-progress" role="progressbar" aria-label="<?= e($phase['name']) ?> progress" aria-valuenow="<?= e($phasePct) ?>"
                 aria-valuemin="0" aria-valuemax="100"><span style="width: <?= e($phasePct) ?>%"></span></div>
          <?php endif; ?>
          <?php if ($phaseTasks): ?>
            <ul class="cp-checklist">
              <?php foreach ($phaseTasks as $task): ?>
                <?php $isDone = $task['status'] === 'done'; ?>
                <li<?= $isDone ? ' class="is-done"' : '' ?>><?= icon($isDone ? 'circle-check' : 'circle') ?><a href="<?= e(url('/task?id=' . $task['id'])) ?>"><span class="cp-sr"><?= $isDone ? 'Done: ' : 'Not yet: ' ?></span><?= e($task['title']) ?></a></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <?php if ($manage): ?>
            <div class="proj-phase-actions">
              <a class="cp-btn cp-btn-ghost" href="<?= e(url('/project?id=' . $id . '&phase=' . $phase['id'] . '#add-task')) ?>"><?= icon('plus') ?>Task</a>
              <span>
                <?php foreach (['up' => ['Move up', $number > 0], 'down' => ['Move down', $number < count($phases) - 1]] as $direction => [$label, $show]): ?>
                  <?php if ($show): ?>
                    <form class="inline" method="post" action="<?= e(url('/phase/move')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= e($phase['id']) ?>">
                      <input type="hidden" name="dir" value="<?= e($direction) ?>">
                      <button class="cp-btn cp-btn-ghost cp-btn-round" type="submit" aria-label="<?= e($label . ': ' . $phase['name']) ?>" title="<?= e($label) ?>"><?= icon($direction) ?></button>
                    </form>
                  <?php endif; ?>
                <?php endforeach; ?>
                <a class="cp-btn cp-btn-ghost cp-btn-round" href="<?= e(url('/phase/edit?id=' . $phase['id'])) ?>" aria-label="<?= e('Edit ' . $phase['name']) ?>" title="Edit"><?= icon('pencil') ?></a>
                <form class="inline" method="post" action="<?= e(url('/phase/delete')) ?>" data-confirm="Delete this phase? Its tasks stay, with no phase.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= e($phase['id']) ?>">
                  <button class="cp-btn cp-btn-ghost cp-btn-round" type="submit" aria-label="<?= e('Delete ' . $phase['name']) ?>" title="Delete"><?= icon('trash') ?></button>
                </form>
              </span>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty" id="phases">
      <p><?= $manage ? 'No phases yet. Split the project into steps, like Requirements, Design, Build and Testing. Each phase has a goal and dates.'
                     : 'No phases yet. Once the owner or an admin plans them, they show up here.' ?></p>
    </div>
  <?php endif; ?>

  <?php if ($manage): ?>
    <details class="panel narrow" id="add-phase" <?= $form === 'phase' ? 'open' : '' ?>>
      <summary>Add a phase</summary>
      <?php if ($form === 'phase' && $error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>
      <form class="form" method="post" action="<?= e(url('/phase')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="project_id" value="<?= e($id) ?>">
        <?= render('phase_fields', ['old' => $form === 'phase' ? $old : []]) ?>
        <div class="form-actions"><button class="cp-btn cp-btn-primary" type="submit">Add phase</button></div>
      </form>
    </details>
  <?php endif; ?>
</section>
