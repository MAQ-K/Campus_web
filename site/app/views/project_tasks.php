<?php
/* Tasks in ONE COLUMN PER PERSON. Every team member gets a column (even with nothing yet), then anyone else
   who has a task here, then "Not assigned". Your own column comes first with a red outline; only there are
   tick buttons, because only the assigned person ticks a task (can_tick). A task's title opens its Task page. */
$manage = is_manager($me);
$id     = (int) $project['id'];
$done   = count(array_filter($tasks, fn ($t) => $t['status'] === 'done'));

// [person id => ['person' => ..., 'tasks' => [...]]]. 0 = not assigned.
$columns = [];
foreach ($team as $person) {
    $columns[(int) $person['id']] = ['person' => $person, 'tasks' => []];
}
foreach ($tasks as $task) {
    $key = (int) $task['assignee_id'];
    if (!isset($columns[$key])) {
        $columns[$key] = ['person' => $key ? ['id' => $key, 'name' => $task['assignee_name'], 'avatar' => $task['assignee_avatar']] : null,
                          'tasks'  => []];
    }
    $columns[$key]['tasks'][] = $task;
}
// Order: me first, then the others by name, "Not assigned" last.
uksort($columns, function ($a, $b) use ($me, $columns) {
    $rank = fn ($personId) => $personId === (int) $me['id'] ? 0 : ($personId === 0 ? 2 : 1);
    return [$rank($a), $columns[$a]['person']['name'] ?? ''] <=> [$rank($b), $columns[$b]['person']['name'] ?? ''];
});
?>
<section class="section" id="tasks" aria-labelledby="tasks-h">
  <div class="section-head">
    <div>
      <h2 class="cp-h2" id="tasks-h">Tasks</h2>
      <p><?= $tasks ? e("$done of " . count($tasks) . ' done · ') : '' ?>Everyone ticks their own tasks.</p>
    </div>
  </div>

  <?php if (!$columns): ?>
    <div class="empty"><p>No tasks yet.<?= $manage ? ' Add the first one below, or tick people on the team when you edit the project.' : '' ?></p></div>
  <?php else: ?>
    <div class="proj-people">
      <?php foreach ($columns as $personId => $column): ?>
        <?php $finished = count(array_filter($column['tasks'], fn ($t) => $t['status'] === 'done')); ?>
        <section class="cp-col proj-person<?= $personId === (int) $me['id'] ? ' is-me' : '' ?>"
                 aria-label="<?= e($column['person'] ? 'Tasks for ' . $column['person']['name'] : 'Tasks not assigned') ?>">
          <h3 class="cp-col-head">
            <?php if ($column['person']): ?>
              <?= avatar($column['person'], 'cp-avatar-sm') ?>
              <span class="proj-person-name"><?= e($column['person']['name']) ?><?= $personId === (int) $me['id'] ? ' (you)' : '' ?></span>
            <?php else: ?>
              <span class="proj-person-name">Not assigned</span>
            <?php endif; ?>
            <span class="cp-col-count"><?= $column['tasks'] ? e($finished . ' of ' . count($column['tasks']) . ' done') : 'Nothing yet' ?></span>
          </h3>
          <ul class="proj-todo">
            <?php foreach ($column['tasks'] as $task): ?>
              <?php $isDone = $task['status'] === 'done'; ?>
              <li class="cp-task<?= $isDone ? ' is-done' : '' ?>" id="task-<?= e($task['id']) ?>">
                <?php if (can_tick($me, $task)): ?>
                  <form class="inline" method="post" action="<?= e(url('/task/tick')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= e($task['id']) ?>">
                    <input type="hidden" name="status" value="<?= $isDone ? 'todo' : 'done' ?>">
                    <button class="proj-tick" type="submit" aria-label="<?= $isDone ? 'Mark not done' : 'Mark done' ?>: <?= e($task['title']) ?>"><?= icon($isDone ? 'circle-check' : 'circle') ?></button>
                  </form>
                <?php else: ?>
                  <span class="proj-tick"><?= icon($isDone ? 'circle-check' : 'circle') ?></span>
                <?php endif; ?>
                <div class="proj-todo-main">
                  <a class="cp-task-title" href="<?= e(url('/task?id=' . $task['id'])) ?>"><?= e($task['title']) ?><?= $isDone ? '<span class="cp-sr"> (done)</span>' : '' ?></a>
                  <div class="cp-task-meta">
                    <?php if ($task['priority'] === 'high'): ?><span class="cp-tag cp-tag-high">High</span><?php endif; ?>
                    <?php if ($task['phase_name']): ?><span><?= e($task['phase_name']) ?></span><?php endif; ?>
                    <?php if ($task['check_total']): ?><span title="Checklist"><?= icon('checklist') ?><?= e($task['check_done'] . '/' . $task['check_total']) ?></span><?php endif; ?>
                    <?php if ($task['due_at']): ?><?= due_label($task['due_at'], $isDone) ?><?php endif; ?>
                  </div>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
          <?php if ($manage): ?>
            <a class="cp-col-add" href="<?= e(url('/project?id=' . $id . '&assignee=' . $personId . '#add-task')) ?>"
               aria-label="<?= e($column['person'] ? 'New task for ' . $column['person']['name'] : 'New task, not assigned') ?>"><?= icon('plus') ?>New</a>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($manage): ?>
    <details class="panel narrow" id="add-task" <?= $form === 'task' ? 'open' : '' ?>>
      <summary>Add a task</summary>
      <?php if ($form === 'task' && $error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>
      <form class="form" method="post" action="<?= e(url('/task')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="project_id" value="<?= e($id) ?>">
        <?= render('task_fields', ['old' => $form === 'task' ? $old : [], 'members' => $members, 'phases' => $phases]) ?>
        <div class="form-actions"><button class="cp-btn cp-btn-primary" type="submit">Add task</button></div>
      </form>
    </details>
  <?php endif; ?>
</section>
