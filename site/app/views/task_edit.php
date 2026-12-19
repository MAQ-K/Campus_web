<header class="page-head">
  <nav class="lead" aria-label="Breadcrumb"><a href="<?= e(url('/task?id=' . $task['id'])) ?>"><?= icon('left') ?>Back to the task</a></nav>
  <h1>Edit task</h1>
</header>
<section class="panel narrow">
  <?php if ($error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>
  <form class="form" method="post" action="<?= e(url('/task/update')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($task['id']) ?>">
    <?= render('task_fields', ['old' => $old, 'members' => $members, 'phases' => $phases]) ?>
    <div class="form-actions">
      <button class="cp-btn cp-btn-primary" type="submit">Save</button>
      <a class="cp-btn cp-btn-secondary" href="<?= e(url('/task?id=' . $task['id'])) ?>">Cancel</a>
    </div>
  </form>
</section>
