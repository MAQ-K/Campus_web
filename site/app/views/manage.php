<?php /* The Manager dashboard (owner and admins): numbers, quick links, what needs attention, the team, notes. */ ?>
<header class="page-head">
  <h1>Manage</h1>
  <p class="lead">Only the owner and admins can see this page.</p>
</header>

<div class="manage-metrics">
  <div><div class="manage-metric"><?= e(count($dueSoon)) ?></div><span class="muted">due in 7 days</span></div>
  <div><div class="manage-metric<?= $overdue ? ' is-late' : '' ?>"><?= e(count($overdue)) ?></div><span class="muted">overdue</span></div>
  <div><div class="manage-metric"><?= e($activeToday) ?></div><span class="muted">active today</span></div>
</div>

<nav class="manage-actions" aria-label="Quick actions">
  <a class="manage-action" href="<?= e(url('/courses')) ?>"><?= icon('book') ?><strong>Add a course</strong><span>On the Courses page</span></a>
  <a class="manage-action" href="<?= e(url('/projects')) ?>"><?= icon('folder') ?><strong>Add a project</strong><span>On the Projects page</span></a>
  <a class="manage-action" href="<?= e(url('/members')) ?>"><?= icon('users') ?><strong>Invite someone</strong><span>On the Members page</span></a>
</nav>

<div class="manage-cols">
  <div class="manage-main">
    <section class="section">
      <h2 class="panel-title">Needs you: overdue</h2>
      <?= render('deadlines', ['deadlines' => $overdue]) ?>
    </section>

    <section class="section">
      <h2 class="panel-title">Needs you: tasks with nobody on them</h2>
      <?php if (!$unassigned): ?>
        <div class="empty"><p>None. Every open task has someone.</p></div>
      <?php else: ?>
        <ul class="item-list">
          <?php foreach ($unassigned as $task): ?>
            <li class="item-row">
              <a class="item-main" href="<?= e(url('/project?id=' . $task['project_id'])) ?>">
                <strong><?= e($task['title']) ?></strong><span class="item-meta"><span><?= e($task['project']) ?></span></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="section">
      <h2 class="panel-title">Needs you: empty courses</h2>
      <?php if (!$emptyCourses): ?>
        <div class="empty"><p>None. Every course has something in it.</p></div>
      <?php else: ?>
        <ul class="item-list">
          <?php foreach ($emptyCourses as $course): ?>
            <li class="item-row">
              <a class="item-main" href="<?= e(url('/course?id=' . $course['id'])) ?>">
                <strong><?= e($course['code']) ?> · <?= e($course['name']) ?></strong>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="section">
      <h2 class="panel-title">Team</h2>
      <div class="panel">
        <div class="table-wrap">
          <table class="table">
            <tr><th>Name</th><th>Open tasks</th><th>Done tasks</th><th>Last seen</th></tr>
            <?php foreach ($team as $member): ?>
              <tr>
                <td><div class="person"><?= avatar($member) ?><span><strong><?= e($member['name']) ?></strong><span class="small muted"><?= e(ucfirst($member['role'])) ?></span></span></div></td>
                <td><?= e($member['open_tasks']) ?></td>
                <td><?= e($member['done_tasks']) ?></td>
                <td class="muted"><?= $member['last_seen_at'] ? e(date('j M, H:i', strtotime($member['last_seen_at']))) : 'never' ?></td>
              </tr>
            <?php endforeach; ?>
          </table>
        </div>
      </div>
    </section>
  </div>

  <aside class="manage-side">
    <section class="panel">
      <h2 class="panel-title">Manager notes</h2>
      <form class="form" method="post" action="<?= e(url('/manage/note')) ?>">
        <?= csrf_field() ?>
        <label>New note <textarea name="body" rows="3" maxlength="500" required></textarea></label>
        <div class="form-actions"><button class="cp-btn cp-btn-primary" type="submit">Add note</button></div>
      </form>
      <?php if ($notes): ?>
        <ul class="manage-notes">
          <?php foreach ($notes as $note): ?>
            <li>
              <div>
                <p><?= linked($note['body']) ?></p>
                <span class="small muted"><?= e($note['author'] ?? 'former member') ?> · <?= e(date('j M', strtotime($note['created_at']))) ?></span>
              </div>
              <form class="inline" method="post" action="<?= e(url('/manage/note/delete')) ?>" data-confirm="Delete this note?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($note['id']) ?>">
                <button class="cp-btn cp-btn-ghost cp-btn-round is-danger" type="submit" aria-label="Delete this note"><?= icon('trash') ?></button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </aside>
</div>
