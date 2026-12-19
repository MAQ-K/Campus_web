<header class="page-head">
  <h1>Projects</h1>
  <p class="lead"><?= e($me['workspace_name']) ?> · <?= e(count($projects) === 1 ? '1 project' : count($projects) . ' projects') ?></p>
</header>

<?php if ($projects): ?>
  <?= render('project_cards', ['projects' => $projects]) ?>
<?php else: ?>
  <div class="empty"><p>No projects yet.<?= is_manager($me) ? ' Add the first one below.' : ' Once an admin adds one, it shows up here.' ?></p></div>
<?php endif; ?>

<?php if ($archived): ?>
  <section class="section" aria-labelledby="archived-h">
    <div class="section-head"><div><h2 class="cp-h2" id="archived-h">Archived</h2><p>Hidden from Home. Open one to restore it.</p></div></div>
    <ul class="item-list">
      <?php foreach ($archived as $project): ?>
        <li class="item-row">
          <span class="row-icon"><?= icon('archive') ?></span>
          <a class="item-main" href="<?= e(url('/project?id=' . $project['id'])) ?>">
            <strong><?= e($project['name']) ?></strong>
            <span class="item-meta"><span><?= e(project_statuses()[$project['status']]) ?></span><span><?= e($project['done'] . ' of ' . $project['tasks'] . ' tasks done') ?></span></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<?php if (is_manager($me)): ?>
  <details class="panel narrow" <?= $error ? 'open' : '' ?>>
    <summary>Add a project</summary>
    <?php if ($error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>
    <form class="form" method="post" action="<?= e(url('/projects')) ?>">
      <?= csrf_field() ?>
      <?= render('project_fields', ['old' => $old, 'members' => $members]) ?>
      <div class="form-actions"><button class="cp-btn cp-btn-primary" type="submit">Add project</button></div>
    </form>
  </details>
<?php endif; ?>
