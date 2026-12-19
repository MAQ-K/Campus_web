<header class="page-head">
  <nav class="lead" aria-label="Breadcrumb"><a href="<?= e(url('/project?id=' . $project['id'])) ?>"><?= icon('left') ?><?= e($project['name']) ?></a></nav>
  <h1>Edit project</h1>
</header>
<section class="panel narrow">
  <?php if ($error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>
  <form class="form" method="post" action="<?= e(url('/project/update')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($project['id']) ?>">
    <?= render('project_fields', ['old' => $old, 'members' => $members]) ?>
    <div class="form-actions">
      <button class="cp-btn cp-btn-primary" type="submit">Save</button>
      <a class="cp-btn cp-btn-secondary" href="<?= e(url('/project?id=' . $project['id'])) ?>">Cancel</a>
    </div>
  </form>
</section>
