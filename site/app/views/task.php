<?php
/* The Task page: one task with its facts, description, checklist and comments.
   - Only the person it is assigned to ticks the task and its checklist lines (can_tick).
   - Managers edit and delete the task and add or remove checklist lines.
   - Everyone comments; a comment is deleted by its writer or a manager (can_delete_item). */
$manage = is_manager($me);
$mine   = can_tick($me, $task);
$isDone = $task['status'] === 'done';
$ticked = count(array_filter(array_column($checklist, 'is_done')));
?>
<header class="page-head">
  <nav class="lead" aria-label="Breadcrumb"><a href="<?= e(url('/project?id=' . $project['id'] . '#task-' . $task['id'])) ?>"><?= icon('left') ?><?= e($project['name']) ?> · Tasks</a></nav>
  <div class="head-row">
    <h1><?= e($task['title']) ?></h1>
    <div class="actions">
      <?php if ($mine): ?>
        <form class="inline" method="post" action="<?= e(url('/task/tick')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= e($task['id']) ?>">
          <input type="hidden" name="status" value="<?= $isDone ? 'todo' : 'done' ?>">
          <input type="hidden" name="back" value="task">
          <button class="cp-btn <?= $isDone ? 'cp-btn-secondary' : 'cp-btn-primary' ?>" type="submit"><?= icon($isDone ? 'circle' : 'circle-check') ?><?= $isDone ? 'Open it again' : 'Mark as done' ?></button>
        </form>
      <?php endif; ?>
      <?php if ($manage): ?>
        <a class="cp-btn cp-btn-secondary" href="<?= e(url('/task/edit?id=' . $task['id'])) ?>"><?= icon('pencil') ?>Edit</a>
        <form class="inline" method="post" action="<?= e(url('/task/delete')) ?>" data-confirm="Delete this task, its checklist and its comments?">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= e($task['id']) ?>">
          <button class="cp-btn cp-btn-secondary is-danger" type="submit"><?= icon('trash') ?>Delete</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
  <p class="muted small">Added by <?= e($task['author'] ?? 'a former member') ?></p>
</header>

<section class="panel">
  <dl class="facts">
    <div><dt>Status</dt><dd><?php if ($isDone): ?><span class="cp-badge cp-badge-outline"><?= icon('check') ?>Done</span><?php else: ?><span class="cp-badge">To do</span><?php endif; ?></dd></div>
    <div><dt>Priority</dt><dd><?php if ($task['priority'] === 'high'): ?><span class="cp-tag cp-tag-high">High</span><?php else: ?><?= e(task_priorities()[$task['priority']]) ?><?php endif; ?></dd></div>
    <div><dt>Assigned to</dt><dd><?= e($task['assignee_name'] ?? 'Nobody yet') ?><?= $mine ? ' (you)' : '' ?></dd></div>
    <div><dt>Due</dt><dd><?= $task['due_at'] ? due_label($task['due_at'], $isDone) : 'No due date' ?></dd></div>
    <div><dt>Phase</dt><dd><?= e($task['phase_name'] ?? 'No phase') ?></dd></div>
  </dl>
</section>

<section class="panel">
  <h2 class="panel-title">Description</h2>
  <?php if ($task['description'] !== ''): ?>
    <p class="prose"><?= linked($task['description']) ?></p>
  <?php else: ?>
    <p class="muted">Nothing written yet.<?php if ($manage): ?> <a href="<?= e(url('/task/edit?id=' . $task['id'])) ?>">Add a description</a>.<?php endif; ?></p>
  <?php endif; ?>
</section>

<section class="panel" id="checklist">
  <h2 class="panel-title">Checklist<?php if ($checklist): ?> <span class="cp-badge"><?= e($ticked . ' of ' . count($checklist)) ?></span><?php endif; ?></h2>
  <?php if ($checklist): ?>
    <ul class="cp-checklist proj-reqs">
      <?php foreach ($checklist as $check): ?>
        <?php $isTicked = (bool) $check['is_done']; ?>
        <li<?= $isTicked ? ' class="is-done"' : '' ?>>
          <?php if ($mine): ?>
            <form class="inline" method="post" action="<?= e(url('/check/toggle')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= e($check['id']) ?>">
              <input type="hidden" name="done" value="<?= $isTicked ? '0' : '1' ?>">
              <button class="proj-req-tick" type="submit" aria-label="<?= e(($isTicked ? 'Untick: ' : 'Tick: ') . $check['text']) ?>"><?= icon($isTicked ? 'circle-check' : 'circle') ?></button>
            </form>
          <?php else: ?>
            <?= icon($isTicked ? 'circle-check' : 'circle') ?>
          <?php endif; ?>
          <span class="proj-req-text"><span class="cp-sr"><?= $isTicked ? 'Done: ' : 'Not yet: ' ?></span><?= e($check['text']) ?></span>
          <?php if ($manage): ?>
            <form class="inline" method="post" action="<?= e(url('/check/delete')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= e($check['id']) ?>">
              <button class="proj-req-del" type="submit" aria-label="<?= e('Remove: ' . $check['text']) ?>" title="Remove"><?= icon('trash') ?></button>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p class="muted"><?= $manage ? 'Break the task into small steps that can be ticked off.' : 'No steps yet.' ?></p>
  <?php endif; ?>
  <?php if ($manage): ?>
    <form class="proj-req-add" method="post" action="<?= e(url('/check')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="task_id" value="<?= e($task['id']) ?>">
      <input class="cp-input" type="text" name="text" required maxlength="300" placeholder="Write the test cases" aria-label="New step">
      <button class="cp-btn cp-btn-secondary" type="submit"><?= icon('plus') ?>Add</button>
    </form>
  <?php endif; ?>
</section>

<section class="panel" id="comments">
  <h2 class="panel-title">Comments<?php if ($comments): ?> <span class="cp-badge"><?= e(count($comments)) ?></span><?php endif; ?></h2>
  <?php if ($comments): ?>
    <ul class="comment-list">
      <?php foreach ($comments as $comment): ?>
        <li class="comment" id="comment-<?= e($comment['id']) ?>">
          <?= avatar(['id' => $comment['created_by'], 'name' => $comment['name'], 'avatar' => $comment['avatar']]) ?>
          <div class="comment-main">
            <p class="comment-head"><strong><?= e($comment['name']) ?></strong> <span class="muted small"><?= e(date('j M, H:i', strtotime($comment['created_at']))) ?></span></p>
            <p class="prose"><?= linked($comment['body']) ?></p>
          </div>
          <?php if (can_delete_item($me, $comment)): ?>
            <form class="inline" method="post" action="<?= e(url('/comment/delete')) ?>" data-confirm="Delete this comment?">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= e($comment['id']) ?>">
              <button class="cp-btn cp-btn-ghost cp-btn-round" type="submit" aria-label="Delete this comment" title="Delete"><?= icon('trash') ?></button>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p class="muted">No comments yet. Ask a question or leave a tip for the others.</p>
  <?php endif; ?>
  <form class="form" method="post" action="<?= e(url('/comment')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="task_id" value="<?= e($task['id']) ?>">
    <label>Add a comment
      <textarea name="body" rows="3" maxlength="2000" required></textarea>
    </label>
    <div class="form-actions"><button class="cp-btn cp-btn-secondary" type="submit">Comment</button></div>
  </form>
</section>
