<header class="page-head">
  <nav class="lead" aria-label="Breadcrumb"><a href="<?= e(url('/project?id=' . $phase['project_id'] . '#phases')) ?>"><?= icon('left') ?>Back to the project</a></nav>
  <h1>Edit phase</h1>
</header>
<section class="panel narrow">
  <?php if ($error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>
  <form class="form" method="post" action="<?= e(url('/phase/update')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($phase['id']) ?>">
    <?= render('phase_fields', ['old' => $old]) ?>
    <div class="form-actions">
      <button class="cp-btn cp-btn-primary" type="submit">Save</button>
      <a class="cp-btn cp-btn-secondary" href="<?= e(url('/project?id=' . $phase['project_id'] . '#phases')) ?>">Cancel</a>
    </div>
  </form>
</section>
